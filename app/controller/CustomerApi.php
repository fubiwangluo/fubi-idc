<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\model\Invoice;
use app\model\Product;
use app\model\Service;
use app\service\ApiKeyService;
use app\service\BillingService;
use app\service\PaymentService;
use app\service\ProductSyncService;
use app\service\RealnameService;
use app\service\ResellerService;
use think\Response;

/**
 * 客户 API v1（API Key 鉴权）。
 */
class CustomerApi extends BaseController
{
    private function input(): array
    {
        $data = $this->request->post();
        if (empty($data)) {
            $json = json_decode((string) $this->request->getContent(), true);
            if (is_array($json)) {
                $data = $json;
            }
        }
        return $data;
    }

    private function ok(array $data = [], string $message = ''): Response
    {
        return json(['ok' => true, 'message' => $message, 'data' => $data]);
    }

    private function fail(string $message, int $code = 400, array $extra = []): Response
    {
        return json(array_merge(['ok' => false, 'message' => $message], $extra), $code);
    }

    private function user(): array
    {
        return $this->auth->user() ?: [];
    }

    public function me(): Response
    {
        $user = $this->user();
        $level = app(ResellerService::class)->levelForUser((int) $user['id']);
        return $this->ok([
            'user' => [
                'id'           => (int) $user['id'],
                'email'        => (string) ($user['email'] ?? ''),
                'phone'        => (string) ($user['phone'] ?? ''),
                'display_name' => (string) ($user['display_name'] ?? ''),
            ],
            'balance' => balance((int) $user['id']),
            'reseller_level' => $level ? ['id' => (int) $level['id'], 'name' => (string) $level['name'], 'discount' => (float) $level['discount']] : null,
            'realname_status' => app(RealnameService::class)->status((int) $user['id']),
        ]);
    }

    public function products(): Response
    {
        $rows = Product::where('enabled', 1)
            ->field('id,name,cat,flag,label,badge,badge_type,description,price,unit,specs')
            ->order('sort', 'asc')->order('id', 'asc')->select()->toArray();
        $rows = app(ResellerService::class)->applyCatalog((int) $this->user()['id'], $rows);
        return $this->ok(['list' => $rows, 'cycles' => cycles()]);
    }

    public function product(int $id): Response
    {
        $row = Product::where('id', $id)->where('enabled', 1)->find();
        if (!$row) {
            return $this->fail('商品不存在', 404);
        }
        $product = $row->toArray();
        foreach (['cost', 'upstream_price', 'upstream_id', 'supplier_id', 'purchase_options', 'raw', 'description_html', 'price_locked', 'markup_type', 'markup_value'] as $secret) {
            unset($product[$secret]);
        }
        $product = app(ResellerService::class)->applyProduct((int) $this->user()['id'], $product);
        $options = [];
        try {
            $options = app(ProductSyncService::class)->purchaseOptions($id);
            if (isset($options['options']) && is_array($options['options'])) {
                foreach ($options['options'] as &$option) {
                    if (!is_array($option)) {
                        continue;
                    }
                    unset($option['per_unit']);
                    if (!empty($option['subs']) && is_array($option['subs'])) {
                        foreach ($option['subs'] as &$sub) {
                            if (is_array($sub)) {
                                unset($sub['pricing']);
                            }
                        }
                        unset($sub);
                    }
                }
                unset($option);
            }
            if (!empty($options['cycles']) && is_array($options['cycles'])) {
                $options['cycles'] = app(ResellerService::class)->applyCycles((int) $this->user()['id'], $id, $options['cycles']);
            }
        } catch (\Throwable $e) {
            $options = [];
        }
        return $this->ok(['product' => $product, 'options' => $options, 'cycles' => cycles()]);
    }

    public function orders(): Response
    {
        $rows = app(BillingService::class)->userOrders((int) $this->user()['id']);
        foreach ($rows as &$row) {
            $items = json_decode((string) ($row['items'] ?? ''), true);
            $items = is_array($items) ? $items : [];
            foreach ($items as &$item) {
                unset($item['cost'], $item['cost_total']);
            }
            unset($item);
            $row['items'] = $items;
            unset($row['supplier_id'], $row['upstream_order_id'], $row['upstream_invoice_id'], $row['upstream_status'], $row['sync_error']);
        }
        unset($row);
        return $this->ok(['list' => $rows]);
    }

    public function order(int $id): Response
    {
        $row = \app\model\Order::where('id', $id)->where('user_id', (int) $this->user()['id'])->find();
        if (!$row) {
            return $this->fail('订单不存在', 404);
        }
        $data = $row->toArray();
        $items = json_decode((string) ($data['items'] ?? ''), true);
        $data['items'] = is_array($items) ? $items : [];
        foreach ($data['items'] as &$item) {
            unset($item['cost'], $item['cost_total']);
        }
        unset($item);
        unset($data['supplier_id'], $data['upstream_order_id'], $data['upstream_invoice_id'], $data['upstream_status'], $data['sync_error']);
        return $this->ok(['order' => $data]);
    }

    public function createOrder(): Response
    {
        $u = $this->user();
        $in = $this->input();
        $limiter = app(\app\service\RateLimiter::class);
        $hit = $limiter->hit('order:uid:' . (int) $u['id'], 10, 3600);
        if (!$hit['allowed']) {
            return $this->fail('下单过于频繁，请 ' . $limiter->retryText($hit['retry']) . '后再试。', 429);
        }
        $pid = (int) ($in['product_id'] ?? 0);
        $cycle = app(BillingService::class)->normalizeCycle((string) ($in['cycle'] ?? 'monthly'));
        if (!isset(cycles()[$cycle])) {
            $cycle = 'monthly';
        }
        $qty = max(1, min(20, (int) ($in['qty'] ?? 1)));
        $row = Product::where('id', $pid)->where('enabled', 1)->find();
        if (!$row) {
            return $this->fail('商品不存在');
        }
        if (0 === (int) $row['stock']) {
            return $this->fail('该商品已售罄');
        }
        if ('approved' !== app(RealnameService::class)->status((int) $u['id'])) {
            return $this->fail('请先完成实名认证后再下单', 403);
        }
        $purchase = json_decode((string) ($row['purchase_options'] ?? ''), true);
        $purchase = is_array($purchase) ? $purchase : [];
        $available = is_array($purchase['cycles'] ?? null) ? $purchase['cycles'] : [];
        $selected = null;
        foreach ($available as $c) {
            if ((string) ($c['billingcycle'] ?? '') === $cycle) {
                $selected = $c;
                break;
            }
        }
        if (!$selected && $available) {
            $selected = $available[0];
            $cycle = (string) ($selected['billingcycle'] ?? $cycle);
        }
        if ($selected) {
            $months = max(1, (int) ($selected['months'] ?? 1));
            $monthly = (float) ($selected['local_monthly'] ?? $row['price']);
            $cycleTotal = (float) ($selected['local_total'] ?? 0);
            if ($cycleTotal <= 0) {
                $cycleTotal = $monthly * $months;
            }
        } else {
            if ((int) $row['supplier_id'] > 0 && '' !== (string) $row['upstream_cycle']) {
                $upCycle = (string) $row['upstream_cycle'];
                if (!isset(cycles()[$upCycle])) {
                    return $this->fail('该商品计费周期暂不支持');
                }
                $cycle = $upCycle;
            }
            $months = cycle_months($cycle);
            $monthly = (float) $row['price'];
            $cycleTotal = (float) ($row['cycle_price'] ?? 0);
            if ($cycleTotal <= 0) {
                $cycleTotal = $monthly * $months;
            }
        }
        $configOptions = [];
        foreach ((array) ($in['config_options'] ?? []) as $key => $value) {
            if (is_scalar($value) && '' !== (string) $value) {
                $configOptions[(string) $key] = (string) $value;
            }
        }
        $customFields = [];
        foreach ((array) ($in['custom_fields'] ?? []) as $key => $value) {
            if (is_scalar($value) && '' !== (string) $value) {
                $customFields[(string) $key] = (string) $value;
            }
        }
        $host = trim((string) ($in['host'] ?? ''));
        $password = (string) ($in['password'] ?? '');
        $configOptions = app(ProductSyncService::class)->normalizeConfig($pid, $configOptions);
        $hostRule = is_array($purchase['host'] ?? null) ? $purchase['host'] : [];
        if ('1' === (string) ($hostRule['show'] ?? '0') && '' === $host) {
            return $this->fail('请填写主机名');
        }
        if (!empty($purchase['password']) && '' === $password) {
            return $this->fail('请填写主机密码');
        }
        $quote = app(ProductSyncService::class)->quote($pid, $cycle, $configOptions, $customFields, $host, $password, $qty);
        if (!empty($quote['ok'])) {
            $quote = app(ResellerService::class)->applyQuote((int) $u['id'], $pid, (string) ($quote['cycle'] ?? $cycle), $qty, $quote);
            $cycle = (string) ($quote['cycle'] ?? $cycle);
            $months = (int) ($quote['months'] ?? $months);
            $monthly = (float) ($quote['local_monthly'] ?? $monthly);
            $amount = money((float) ($quote['local_total'] ?? 0));
        } else {
            $amount = money($cycleTotal * $qty);
        }
        try {
            $order = app(BillingService::class)->createOrder((int) $u['id'], [[
                'product_id' => $pid, 'name' => $row['name'], 'cycle' => $cycle, 'months' => $months,
                'qty' => $qty, 'price' => money($monthly), 'amount' => $amount, 'renew_amount' => $amount,
                'config_options' => $configOptions, 'custom_fields' => $customFields, 'host' => $host, 'password' => $password,
            ]], ['type' => 'new', 'coupon_code' => (string) ($in['coupon_code'] ?? '')]);
        } catch (\Throwable $e) {
            return $this->fail($e->getMessage());
        }
        return $this->ok($order, '订单已创建');
    }

    public function invoices(): Response
    {
        $rows = app(BillingService::class)->userInvoices((int) $this->user()['id']);
        foreach ($rows as &$row) {
            $items = json_decode((string) ($row['items'] ?? ''), true);
            $items = is_array($items) ? $items : [];
            foreach ($items as &$item) {
                unset($item['cost'], $item['cost_total']);
            }
            unset($item);
            $row['items'] = $items;
            unset($row['supplier_id'], $row['upstream_order_id'], $row['upstream_invoice_id'], $row['upstream_status'], $row['sync_error'], $row['stock_reserved']);
        }
        unset($row);
        return $this->ok(['list' => $rows]);
    }

    public function invoice(int $id): Response
    {
        $inv = Invoice::where('id', $id)->where('user_id', (int) $this->user()['id'])->find();
        if (!$inv) {
            return $this->fail('账单不存在', 404);
        }
        $data = $inv->toArray();
        $items = json_decode((string) ($data['items'] ?? ''), true);
        $data['items'] = is_array($items) ? $items : [];
        foreach ($data['items'] as &$item) {
            unset($item['cost'], $item['cost_total']);
        }
        unset($item);
        unset($data['supplier_id'], $data['upstream_order_id'], $data['upstream_invoice_id'], $data['upstream_status'], $data['sync_error'], $data['stock_reserved']);
        return $this->ok(['invoice' => $data]);
    }

    public function invoicePayInfo(int $id): Response
    {
        $inv = Invoice::where('id', $id)->where('user_id', (int) $this->user()['id'])->find();
        if (!$inv) {
            return $this->fail('账单不存在', 404);
        }
        $payment = app(PaymentService::class);
        $methods = [];
        foreach ($payment->methods() as $key => $label) {
            $methods[] = ['key' => (string) $key, 'label' => (string) $label];
        }
        return $this->ok([
            'invoice' => ['id' => (int) $inv['id'], 'number' => (string) $inv['number'], 'total' => (float) $inv['total'], 'status' => (string) $inv['status']],
            'methods' => $methods,
            'balance' => balance((int) $this->user()['id']),
        ]);
    }

    public function invoicePay(int $id): Response
    {
        $inv = app(BillingService::class)->getInvoice($id);
        if (!$inv || (int) $inv['user_id'] !== (int) $this->user()['id']) {
            return $this->fail('账单不存在', 404);
        }
        if ('paid' === (string) $inv['status']) {
            return $this->ok(['paid' => true], '账单已支付');
        }
        $method = (string) ($this->input()['method'] ?? 'balance');
        try {
            $res = app(PaymentService::class)->startInvoicePayment($inv, $method);
        } catch (\Throwable $e) {
            return $this->fail($e->getMessage());
        }
        if ('paid' === ($res['type'] ?? '')) {
            return $this->ok(['paid' => true], (string) ($res['msg'] ?? '支付成功'));
        }
        if ('redirect' === ($res['type'] ?? '')) {
            return $this->ok(['type' => 'redirect', 'url' => (string) $res['url']]);
        }
        if ('qr' === ($res['type'] ?? '')) {
            return $this->ok(['type' => 'qr', 'qr' => (string) $res['qr'], 'number' => (string) $inv['number']]);
        }
        return $this->fail((string) ($res['msg'] ?? '支付发起失败'));
    }

    public function services(): Response
    {
        $rows = app(BillingService::class)->userServices((int) $this->user()['id']);
        foreach ($rows as &$row) {
            unset($row['password'], $row['host_snapshot'], $row['supplier_id'], $row['upstream_id'], $row['upstream_host_id'], $row['upstream_order_id'], $row['upstream_invoice_id'], $row['sync_status'], $row['sync_action'], $row['sync_error'], $row['last_sync_at'], $row['notes']);
        }
        unset($row);
        return $this->ok(['list' => $rows]);
    }

    public function service(int $id): Response
    {
        $row = Service::where('id', $id)->where('user_id', (int) $this->user()['id'])->find();
        if (!$row) {
            return $this->fail('服务不存在', 404);
        }
        $data = $row->toArray();
        unset($data['host_snapshot'], $data['supplier_id'], $data['upstream_id'], $data['upstream_host_id'], $data['upstream_order_id'], $data['upstream_invoice_id'], $data['sync_status'], $data['sync_action'], $data['sync_error'], $data['last_sync_at'], $data['notes']);
        $config = json_decode((string) ($data['config_options'] ?? ''), true);
        $data['config_options'] = is_array($config) ? $config : [];
        $data['has_password'] = '' !== (string) ($data['password'] ?? '');
        if ('1' !== (string) $this->request->get('credentials', '0')) {
            unset($data['password']);
        }
        return $this->ok(['service' => $data]);
    }

    public function serviceRenew(int $id): Response
    {
        $in = $this->input();
        try {
            $res = app(BillingService::class)->createRenewal($id, (string) ($in['cycle'] ?? ''), (int) $this->user()['id']);
        } catch (\Throwable $e) {
            return $this->fail($e->getMessage());
        }
        return $this->ok($res, '续费账单已生成');
    }

    public function apiKeys(): Response
    {
        $rows = app(ApiKeyService::class)->list((int) $this->user()['id']);
        foreach ($rows as &$row) {
            unset($row['key_hash']);
        }
        unset($row);
        return $this->ok(['list' => $rows]);
    }
}
