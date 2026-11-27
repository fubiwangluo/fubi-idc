<?php
declare(strict_types=1);

namespace app\service;

use app\model\Invoice;
use app\model\Service;
use think\facade\Db;
use think\facade\Log;

/**
 * 订单、账单、余额与服务生命周期。
 */
class BillingService
{
    public function __construct(private ProvisioningService $provisioning)
    {
    }

    public function money($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    public function balance(int $uid): string
    {
        $value = Db::name('users')->where('id', $uid)->value('balance');
        return $this->money($value ?: 0);
    }

    public function addCredit(int $uid, float $amount, string $type, string $desc, int $relId = 0): bool
    {
        if (!$uid || 0.0 === $amount) {
            return false;
        }
        return Db::transaction(function () use ($uid, $amount, $type, $desc, $relId) {
            $row = Db::name('users')->where('id', $uid)->lock(true)->find();
            if (!$row) {
                return false;
            }
            $new = (float) $row['balance'] + $amount;
            if ($new < 0) {
                return false;
            }
            Db::name('users')->where('id', $uid)->update(['balance' => $this->money($new)]);
            Db::name('credits')->insert([
                'user_id'     => $uid,
                'amount'      => $this->money(abs($amount)),
                'direction'   => $amount > 0 ? 'in' : 'out',
                'type'        => $type,
                'description' => $desc,
                'rel_id'      => $relId,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            return true;
        });
    }

    public function makeNumber(string $prefix): string
    {
        return $prefix . date('YmdHis') . random_int(1000, 9999);
    }

    public function createOrder(int $uid, array $items, array $args = []): array
    {
        if (!$uid) {
            throw new \RuntimeException('请先登录');
        }
        if (empty($items)) {
            throw new \RuntimeException('订单为空');
        }
        // 限制单用户未支付账单数量，避免用大量未支付订单占用库存、刷单据。
        $unpaid = (int) \app\model\Invoice::where('user_id', $uid)->where('status', 'unpaid')->count();
        if ($unpaid >= 10) {
            throw new \RuntimeException('待支付账单过多，请先完成支付或取消已有账单后再下单。');
        }
        // 上游周期名（annually/semiannually…）统一成本地周期键，避免后续续费取错周期。
        foreach ($items as $k => $it) {
            $rawCycle = (string) ($it['cycle'] ?? 'monthly');
            $cycle    = $this->normalizeCycle($rawCycle);
            $items[$k]['cycle'] = $cycle;
            if (empty($it['months'])) {
                $items[$k]['months'] = $this->cycleMonths($cycle);
            }
        }
        // 记录下单时的成本快照，便于后续财务导出做毛利分析。
        foreach ($items as $k => $it) {
            $pid = (int) ($it['product_id'] ?? 0);
            if ($pid <= 0) {
                continue;
            }
            $product = \app\model\Product::find($pid);
            if ($product) {
                $cost = (float) $product['cost'];
                $qty  = max(1, (int) ($it['qty'] ?? 1));
                $items[$k]['cost'] = number_format($cost, 2, '.', '');
                $items[$k]['cost_total'] = number_format($cost * $qty, 2, '.', '');
            }
        }

        $total = 0.0;
        foreach ($items as $it) {
            $total += (float) ($it['amount'] ?? 0);
        }
        $total = $this->money($total);
        $type  = (string) ($args['type'] ?? 'new');
        $sid   = (int) ($args['service_id'] ?? 0);
        $supplierId = (int) ($args['supplier_id'] ?? 0);
        $couponCode = strtoupper(trim((string) ($args['coupon_code'] ?? '')));
        $productIds = [];
        $orderCycles = [];
        foreach ($items as $it) {
            $pid = (int) ($it['product_id'] ?? 0);
            if ($pid > 0) {
                $productIds[] = $pid;
            }
            $cycle = (string) ($it['cycle'] ?? '');
            if ('' !== $cycle) {
                $orderCycles[] = $cycle;
            }
        }
        $orderCycles = array_values(array_unique($orderCycles));
        if (!$supplierId && !empty($items[0]['product_id'])) {
            $supplierId = (int) \app\model\Product::where('id', (int) $items[0]['product_id'])->value('supplier_id');
        }

        return Db::transaction(function () use ($uid, $items, $type, $sid, $total, $supplierId, $couponCode, $productIds, $orderCycles) {
            $coupon   = null;
            $discount = 0.0;
            $finalTotal = $total;
            if ('' !== $couponCode) {
                $check = app(CouponService::class)->validate($couponCode, $uid, (float) $total, $productIds, true, $orderCycles);
                if (empty($check['ok'])) {
                    throw new \RuntimeException((string) ($check['message'] ?? '优惠码不可用'));
                }
                $coupon     = $check['coupon'];
                $discount   = (float) $check['discount'];
                $finalTotal = (float) $check['total'];

                // 续费价格模式：same=首购折后价作为续费价，original=续费恢复原价。
                $renewMode = (string) ($coupon['renew_mode'] ?? 'original');
                $keys = array_keys($items);
                $lastKey = end($keys);
                $remaining = $discount;
                foreach ($items as $k => $it) {
                    $orig = (float) ($it['amount'] ?? 0);
                    if ('same' === $renewMode) {
                        $alloc = $k === $lastKey
                            ? $remaining
                            : round($discount * ($orig / max(0.01, (float) $total)), 2);
                        $alloc = min($alloc, $orig);
                        $remaining = round($remaining - $alloc, 2);
                        $items[$k]['renew_amount'] = number_format(max(0, $orig - $alloc), 2, '.', '');
                    } else {
                        $items[$k]['renew_amount'] = number_format($orig, 2, '.', '');
                    }
                }
            }
            if ('new' === $type) {
                $this->consumeStock($items);
            }
            $orderNumber   = $this->makeNumber('OD');
            $invoiceNumber = $this->makeNumber('IV');
            $orderId = Db::name('orders')->insertGetId([
                'number'     => $orderNumber,
                'user_id'    => $uid,
                'supplier_id'=> $supplierId,
                'coupon_id'  => $coupon ? (int) $coupon['id'] : 0,
                'coupon_code'=> $coupon ? (string) $coupon['code'] : '',
                'type'       => $type,
                'status'     => 'unpaid',
                'amount'     => $finalTotal,
                'discount'   => $discount,
                'gateway'    => '',
                'service_id' => $sid,
                'items'      => json_encode($items, JSON_UNESCAPED_UNICODE),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $invoiceId = Db::name('invoices')->insertGetId([
                'number'     => $invoiceNumber,
                'order_id'   => $orderId,
                'user_id'    => $uid,
                'supplier_id'=> $supplierId,
                'coupon_id'  => $coupon ? (int) $coupon['id'] : 0,
                'coupon_code'=> $coupon ? (string) $coupon['code'] : '',
                'type'       => $type,
                'service_id' => $sid,
                'subtotal'   => $total,
                'credit'     => '0.00',
                'total'      => $finalTotal,
                'discount'   => $discount,
                'status'     => 'unpaid',
                'gateway'    => '',
                'stock_reserved' => 'new' === $type ? 1 : 0,
                'due_at'     => date('Y-m-d H:i:s', time() + 3 * 86400),
                'items'      => json_encode($items, JSON_UNESCAPED_UNICODE),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            if ($coupon && $discount > 0) {
                app(CouponService::class)->recordUsage($coupon, $uid, (int) $orderId, (int) $invoiceId, (float) $total, $discount);
            }
            return ['order_id' => (int) $orderId, 'order_number' => $orderNumber, 'invoice_id' => (int) $invoiceId, 'invoice_number' => $invoiceNumber, 'amount' => $finalTotal, 'discount' => $discount];
        });
    }

    public function getInvoice(int $id): ?array
    {
        $row = Invoice::find($id);
        if (!$row) {
            return null;
        }
        $data          = $row->toArray();
        $data['items'] = json_decode((string) $data['items'], true) ?: [];
        return $data;
    }

    public function payInvoice(int $invoiceId, string $gateway = 'balance'): array
    {
        $result = Db::transaction(function () use ($invoiceId, $gateway) {
            $inv = Db::name('invoices')->where('id', $invoiceId)->lock(true)->find();
            if (!$inv) {
                throw new \RuntimeException('账单不存在');
            }
            if ('paid' === $inv['status']) {
                throw new \RuntimeException('账单已支付');
            }
            $total = $this->money($inv['total']);
            if ('balance' === $gateway) {
                $user = Db::name('users')->where('id', (int) $inv['user_id'])->lock(true)->find();
                if (!$user) {
                    throw new \RuntimeException('用户不存在');
                }
                if ((float) $user['balance'] < (float) $total) {
                    throw new \RuntimeException('余额不足,请先充值');
                }
                if ((float) $total > 0) {
                    Db::name('users')->where('id', (int) $inv['user_id'])->update([
                        'balance' => $this->money((float) $user['balance'] - (float) $total),
                    ]);
                    Db::name('credits')->insert([
                        'user_id'     => (int) $inv['user_id'],
                        'amount'      => $total,
                        'direction'   => 'out',
                        'type'        => 'payment',
                        'description' => '账单支付',
                        'rel_id'      => $invoiceId,
                        'created_at'  => date('Y-m-d H:i:s'),
                    ]);
                }
            }

            Db::name('invoices')->where('id', $invoiceId)->update([
                'status'   => 'paid',
                'gateway'  => $gateway,
                'paid_at'  => date('Y-m-d H:i:s'),
            ]);
            if ((int) $inv['order_id']) {
                Db::name('orders')->where('id', (int) $inv['order_id'])->update([
                    'status'  => 'paid',
                    'gateway' => $gateway,
                    'paid_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $inv['status']  = 'paid';
            $inv['gateway'] = $gateway;
            $inv['items']   = json_decode((string) $inv['items'], true) ?: [];
            return ['invoice' => $inv, 'invoice_id' => $invoiceId];
        });

        try {
            $this->onInvoicePaid($result['invoice']);
        } catch (\Throwable $e) {
            Log::error('账单支付后处理失败: invoice=' . $invoiceId . ' ' . $e->getMessage());
        }

        return ['invoice_id' => $invoiceId, 'status' => 'paid'];
    }

    /**
     * 第三方支付回调后标记账单已支付（不扣余额）。
     *
     * @return bool 是否本次真正完成支付（重复回调返回 false）
     */
    public function markInvoicePaid(int $invoiceId, string $gateway, string $tradeNo = ''): bool
    {
        $result = Db::transaction(function () use ($invoiceId, $gateway) {
            $inv = Db::name('invoices')->where('id', $invoiceId)->lock(true)->find();
            if (!$inv || 'paid' === $inv['status']) {
                return null;
            }
            Db::name('invoices')->where('id', $invoiceId)->update([
                'status'  => 'paid',
                'gateway' => $gateway,
                'paid_at' => date('Y-m-d H:i:s'),
            ]);
            if ((int) $inv['order_id']) {
                Db::name('orders')->where('id', (int) $inv['order_id'])->update([
                    'status'  => 'paid',
                    'gateway' => $gateway,
                    'paid_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $inv['status'] = 'paid';
            $inv['items']  = json_decode((string) $inv['items'], true) ?: [];
            return $inv;
        });

        if (null === $result) {
            return false;
        }
        try {
            $this->onInvoicePaid($result);
        } catch (\Throwable $e) {
            Log::error('账单支付后处理失败: invoice=' . $invoiceId . ' ' . $e->getMessage());
        }
        return true;
    }

    /**
     * 下单时扣减库存（stock=-1 表示不限库存）。
     */
    private function consumeStock(array $items): void
    {
        foreach ($items as $item) {
            $pid = (int) ($item['product_id'] ?? 0);
            $qty = max(1, (int) ($item['qty'] ?? 1));
            if ($pid <= 0) {
                continue;
            }
            $product = Db::name('products')->where('id', $pid)->lock(true)->find();
            if (!$product) {
                continue;
            }
            $stock = (int) ($product['stock'] ?? -1);
            if ($stock < 0) {
                continue;
            }
            if ($stock < $qty) {
                throw new \RuntimeException('商品库存不足：' . (string) $product['name']);
            }
            Db::name('products')->where('id', $pid)->update(['stock' => $stock - $qty]);
        }
    }

    /**
     * 取消未支付账单并回补库存。
     */
    public function cancelInvoice(int $invoiceId, string $reason = ''): bool
    {
        return Db::transaction(function () use ($invoiceId, $reason) {
            $inv = Db::name('invoices')->where('id', $invoiceId)->lock(true)->find();
            if (!$inv || 'unpaid' !== (string) $inv['status']) {
                return false;
            }
            Db::name('invoices')->where('id', $invoiceId)->update(['status' => 'cancelled']);
            if ((int) $inv['order_id'] > 0) {
                Db::name('orders')->where('id', (int) $inv['order_id'])->where('status', 'unpaid')->update(['status' => 'cancelled']);
            }
            if (!empty($inv['coupon_id'])) {
                $usage = Db::name('coupon_usages')->where('invoice_id', $invoiceId)->find();
                if ($usage) {
                    Db::name('coupon_usages')->where('id', (int) $usage['id'])->delete();
                    Db::name('coupons')->where('id', (int) $usage['coupon_id'])->where('used_count', '>', 0)->dec('used_count')->update();
                }
            }
            if (!empty($inv['stock_reserved']) && 'new' === (string) $inv['type']) {
                $items = json_decode((string) ($inv['items'] ?? ''), true);
                if (is_array($items)) {
                    foreach ($items as $item) {
                        $pid = (int) ($item['product_id'] ?? 0);
                        $qty = max(1, (int) ($item['qty'] ?? 1));
                        if ($pid <= 0) {
                            continue;
                        }
                        $product = Db::name('products')->where('id', $pid)->lock(true)->find();
                        if ($product && (int) $product['stock'] >= 0) {
                            Db::name('products')->where('id', $pid)->inc('stock', $qty)->update();
                        }
                    }
                }
            }
            return true;
        });
    }

    /**
     * 自动取消超时未支付账单。
     */
    public function expireUnpaidInvoices(int $hours): int
    {
        $deadline = date('Y-m-d H:i:s', time() - max(1, $hours) * 3600);
        $rows = Db::name('invoices')
            ->where('status', 'unpaid')
            ->where('created_at', '<=', $deadline)
            ->limit(200)
            ->select()
            ->toArray();
        $count = 0;
        foreach ($rows as $row) {
            try {
                if ($this->cancelInvoice((int) $row['id'], '超时未支付自动取消')) {
                    $count++;
                }
            } catch (\Throwable $e) {
                Log::warning('自动取消账单失败: invoice=' . (int) $row['id'] . ' ' . $e->getMessage());
            }
        }
        return $count;
    }

    public function onInvoicePaid(array $inv): void
    {
        try {
            app(ReferralService::class)->rewardInvoice($inv);
        } catch (\Throwable $e) {
            Log::error('推介佣金结算失败: invoice=' . (int) ($inv['id'] ?? 0) . ' ' . $e->getMessage());
        }

        if ('renew' === $inv['type']) {
            $months = 0;
            $cycle  = '';
            foreach ((array) $inv['items'] as $it) {
                $months += (int) ($it['months'] ?? 0);
                if ('' === $cycle) {
                    $cycle = (string) ($it['cycle'] ?? '');
                }
            }
            $sid = (int) $inv['service_id'];
            if ($sid && $months > 0) {
                $this->extendService($sid, $months);
                $this->provisioning->renewUpstream($sid, $months, $cycle);
            }
            return;
        }

        // 一个账单可能包含多个商品（购物车结算），逐个商品、逐个数量创建服务。
        foreach ((array) $inv['items'] as $item) {
            $qty = max(1, (int) ($item['qty'] ?? 1));
            for ($i = 0; $i < $qty; $i++) {
                $sid = $this->createServiceFromInvoice($inv, $item);
                if ($sid) {
                    $this->provisioning->provision($sid);
                }
            }
        }
    }

    public function createServiceFromInvoice(array $inv, ?array $item = null): int
    {
        if (empty($inv['items'])) {
            return 0;
        }
        $item    = $item ?? $inv['items'][0];
        $product = \app\model\Product::find((int) ($item['product_id'] ?? 0));
        if (!$product) {
            return 0;
        }
        $months = (int) ($item['months'] ?? 1);
        $qty    = max(1, (int) ($item['qty'] ?? 1));
        $unit   = (float) ($item['renew_amount'] ?? $item['amount'] ?? 0) / $qty;
        $now    = time();
        $due    = $this->addMonths($now, $months);

        return (int) Service::create([
            'user_id'          => (int) $inv['user_id'],
            'product_id'       => (int) $product['id'],
            'supplier_id'      => (int) $product['supplier_id'],
            'upstream_id'      => (string) $product['upstream_id'],
            'upstream_host_id' => '',
            'name'             => $product['name'] . ' · ' . $this->cycleName((string) ($item['cycle'] ?? 'monthly')),
            'status'           => 'pending',
            'cycle'            => (string) ($item['cycle'] ?? 'monthly'),
            'sync_status'      => 'pending',
            'last_sync_at'     => null,
            'username'         => (string) ($item['host'] ?? ''),
            'password'         => (string) ($item['password'] ?? ''),
            'config_options'   => json_encode((array) ($item['config_options'] ?? []), JSON_UNESCAPED_UNICODE),
            'config_snapshot'  => json_encode($this->configSnapshot($product->toArray(), $item), JSON_UNESCAPED_UNICODE),
            'custom_fields'    => json_encode((array) ($item['custom_fields'] ?? []), JSON_UNESCAPED_UNICODE),
            'amount'           => $this->money($unit),
            'first_amount'     => $this->money($unit),
            'reg_at'           => date('Y-m-d H:i:s', $now),
            'due_at'           => date('Y-m-d H:i:s', $due),
            'order_id'         => (int) $inv['order_id'],
            'invoice_id'       => (int) $inv['id'],
            'created_at'       => date('Y-m-d H:i:s'),
        ])->id;
    }

    /**
     * 下单时把「实际选择的配置」固化成快照，之后列表/详情直接读这里。
     *
     * @return array<int,array{label:string,value:string}>
     */
    public function configSnapshot(array $product, array $item): array
    {
        $rows = [
            ['label' => '计费周期', 'value' => $this->cycleName((string) ($item['cycle'] ?? 'monthly'))],
        ];
        $chosen = (array) ($item['config_options'] ?? []);
        if ($chosen) {
            foreach (app(ProductSyncService::class)->describeConfig((int) ($product['id'] ?? 0), $chosen) as $row) {
                if ('' !== (string) ($row['label'] ?? '') && '' !== (string) ($row['value'] ?? '')) {
                    $rows[] = ['label' => (string) $row['label'], 'value' => (string) $row['value']];
                }
            }
        }
        return $rows;
    }

    public function addMonths(int $ts, int $months): int
    {
        return strtotime('+' . max(1, $months) . ' months', $ts);
    }

    public function getService(int $id): ?array
    {
        $row = Service::find($id);
        return $row ? $row->toArray() : null;
    }

    public function extendService(int $sid, int $months): bool
    {
        $svc = $this->getService($sid);
        if (!$svc) {
            return false;
        }
        $base   = max(time(), strtotime((string) $svc['due_at']) ?: time());
        $due    = date('Y-m-d H:i:s', $this->addMonths($base, $months));
        $status = 'suspended' === $svc['status'] ? 'active' : $svc['status'];
        Service::where('id', $sid)->update(['due_at' => $due, 'status' => $status]);
        app(ServiceLifecycleService::class)->markRenewed($sid);
        return true;
    }

    public function createRenewal(int $sid, string $cycle, int $uid): array
    {
        $svc = $this->getService($sid);
        if (!$svc) {
            throw new \RuntimeException('服务不存在');
        }
        if (!$uid || (int) $svc['user_id'] !== $uid) {
            throw new \RuntimeException('无权操作该服务');
        }
        if (!in_array($svc['status'], ['active', 'suspended'], true)) {
            throw new \RuntimeException('当前服务状态不支持续费');
        }
        $cycles = $this->cycles();
        $cycle  = ($cycle && isset($cycles[$cycle])) ? $cycle : (string) $svc['cycle'];
        if ((int) ($svc['supplier_id'] ?? 0) > 0 && (int) ($svc['product_id'] ?? 0) > 0) {
            $product = \app\model\Product::find((int) $svc['product_id']);
            $purchase = $product ? json_decode((string) $product['purchase_options'], true) : null;
            $supported = [];
            if (is_array($purchase) && is_array($purchase['cycles'] ?? null)) {
                foreach ($purchase['cycles'] as $c) {
                    $supported[] = (string) ($c['billingcycle'] ?? '');
                }
            }
            if ($supported && in_array((string) $svc['cycle'], $supported, true)) {
                $cycle = (string) $svc['cycle'];
            } else {
                $upCycle = $product ? (string) $product['upstream_cycle'] : '';
                if ('' !== $upCycle && isset($cycles[$upCycle])) {
                    $cycle = $upCycle;
                }
            }
        }
        $months = $this->cycleMonths($cycle);
        $baseMonths = $this->cycleMonths((string) $svc['cycle']);
        $monthly    = (float) $svc['amount'] / max(1, $baseMonths);
        $amount     = $this->money($monthly * $months);
        $quote = app(ResellerService::class)->applyQuote($uid, (int) $svc['product_id'], $cycle, 1, [
            'months'           => $months,
            'local_unit_total' => $amount,
            'local_total'      => $amount,
            'local_monthly'    => $monthly,
        ]);
        $monthly = (float) ($quote['local_monthly'] ?? $monthly);
        $amount  = $this->money((float) ($quote['local_total'] ?? $amount));

        return $this->createOrder($uid, [[
            'product_id'   => (int) $svc['product_id'],
            'name'         => $svc['name'],
            'cycle'        => $cycle,
            'months'       => $months,
            'qty'          => 1,
            'price'        => $this->money($monthly),
            'amount'       => $amount,
            'renew_amount' => $amount,
            'service_id'   => $sid,
        ]], ['type' => 'renew', 'service_id' => $sid, 'supplier_id' => (int) $svc['supplier_id']]);
    }

    public function userServices(int $uid): array
    {
        return Service::where('user_id', $uid)->order('id', 'desc')->select()->toArray();
    }

    public function userInvoices(int $uid): array
    {
        return Invoice::where('user_id', $uid)->order('id', 'desc')->limit(200)->select()->toArray();
    }

    public function userOrders(int $uid): array
    {
        return \app\model\Order::where('user_id', $uid)->order('id', 'desc')->limit(200)->select()->toArray();
    }

    public function cycles(): array
    {
        return [
            'monthly'      => ['月付', 1],
            'quarterly'    => ['季付', 3],
            'semiannual'   => ['半年付', 6],
            'annual'       => ['年付', 12],
            'biennial'     => ['两年付', 24],
            'triennial'    => ['三年付', 36],
            'quinquennial' => ['五年付', 60],
            'decennial'    => ['十年付', 120],
        ];
    }

    /**
     * 上游常用周期名归一化到本地周期键。
     */
    public function normalizeCycle(string $cycle): string
    {
        $c = strtolower(trim($cycle));
        $map = [
            'month'          => 'monthly',
            'monthly'        => 'monthly',
            'quarter'        => 'quarterly',
            'quarterly'      => 'quarterly',
            'semiannually'   => 'semiannual',
            'semi-annually'  => 'semiannual',
            'semi_annually'  => 'semiannual',
            'semiannual'     => 'semiannual',
            'annually'       => 'annual',
            'yearly'         => 'annual',
            'annual'         => 'annual',
            'biennially'     => 'biennial',
            'biennial'       => 'biennial',
            'triennially'    => 'triennial',
            'triennial'      => 'triennial',
            'quinquennially' => 'quinquennial',
            'quinquennial'   => 'quinquennial',
            'decennially'    => 'decennial',
            'tenly'          => 'decennial',
            'decennial'      => 'decennial',
            'onetime'        => 'monthly',
            'free'           => 'monthly',
        ];
        return $map[$c] ?? $c;
    }

    public function cycleMonths(string $cycle): int
    {
        $c = $this->cycles();
        $key = $this->normalizeCycle($cycle);
        return isset($c[$key]) ? (int) $c[$key][1] : 1;
    }

    public function cycleName(string $cycle): string
    {
        $c = $this->cycles();
        $key = $this->normalizeCycle($cycle);
        return isset($c[$key]) ? $c[$key][0] : $cycle;
    }
}
