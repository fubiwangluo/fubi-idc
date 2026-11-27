<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Db;

/**
 * 优惠码：校验、折扣计算、使用记录与后台维护。
 */
class CouponService
{
    /**
     * @param array<int,int> $productIds
     * @return array{ok:bool,message?:string,coupon?:array,discount?:float,total?:float}
     */
    public function validate(string $code, int $uid, float $amount, array $productIds = [], bool $lock = false, array $cycles = []): array
    {
        $code = strtoupper(trim($code));
        if ('' === $code) {
            return ['ok' => false, 'message' => '请输入优惠码。'];
        }
        $query = Db::name('coupons')->where('code', $code)->where('status', 1);
        if ($lock) {
            $query->lock(true);
        }
        $coupon = $query->find();
        if (!$coupon) {
            return ['ok' => false, 'message' => '优惠码不存在或已停用。'];
        }
        $now = date('Y-m-d H:i:s');
        if (!empty($coupon['starts_at']) && $now < (string) $coupon['starts_at']) {
            return ['ok' => false, 'message' => '优惠码尚未开始使用。'];
        }
        if (!empty($coupon['ends_at']) && $now > (string) $coupon['ends_at']) {
            return ['ok' => false, 'message' => '优惠码已过期。'];
        }
        if ((int) $coupon['total_limit'] > 0 && (int) $coupon['used_count'] >= (int) $coupon['total_limit']) {
            return ['ok' => false, 'message' => '优惠码使用次数已用完。'];
        }
        if ((int) $coupon['per_user_limit'] > 0) {
            $used = Db::name('coupon_usages')->where('coupon_id', (int) $coupon['id'])->where('user_id', $uid)->count();
            if ($used >= (int) $coupon['per_user_limit']) {
                return ['ok' => false, 'message' => '你已使用过该优惠码。'];
            }
        }
        if ($amount < (float) $coupon['min_amount']) {
            return ['ok' => false, 'message' => '订单金额未达到优惠码使用门槛。'];
        }
        $allowed = $this->productIds($coupon);
        if ($allowed) {
            if (!$productIds) {
                return ['ok' => false, 'message' => '优惠码不适用于当前商品。'];
            }
            foreach ($productIds as $pid) {
                if (!in_array((int) $pid, $allowed, true)) {
                    return ['ok' => false, 'message' => '优惠码不适用于当前商品。'];
                }
            }
        }
        $allowedCycles = $this->cycles($coupon);
        if ($allowedCycles) {
            if (!$cycles) {
                return ['ok' => false, 'message' => '优惠码仅适用于指定计费周期。'];
            }
            foreach ($cycles as $cycle) {
                if (!in_array((string) $cycle, $allowedCycles, true)) {
                    return ['ok' => false, 'message' => '优惠码不适用于当前计费周期。'];
                }
            }
        }

        $discount = 'percent' === (string) $coupon['type']
            ? $amount * (float) $coupon['value'] / 100
            : (float) $coupon['value'];
        if ('percent' === (string) $coupon['type'] && (float) $coupon['max_discount'] > 0) {
            $discount = min($discount, (float) $coupon['max_discount']);
        }
        $discount = round(min($discount, $amount), 2);
        if ($discount <= 0) {
            return ['ok' => false, 'message' => '优惠码折扣金额为 0。'];
        }

        return [
            'ok'       => true,
            'coupon'   => $coupon,
            'discount' => $discount,
            'total'    => round(max(0, $amount - $discount), 2),
        ];
    }

    public function recordUsage(array $coupon, int $uid, int $orderId, int $invoiceId, float $amount, float $discount): void
    {
        Db::name('coupon_usages')->insert([
            'coupon_id'  => (int) $coupon['id'],
            'user_id'    => $uid,
            'order_id'   => $orderId,
            'invoice_id' => $invoiceId,
            'amount'     => number_format($amount, 2, '.', ''),
            'discount'   => number_format($discount, 2, '.', ''),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        Db::name('coupons')->where('id', (int) $coupon['id'])->inc('used_count')->update();
    }

    /**
     * @return array<int,int>
     */
    public function productIds(array $coupon): array
    {
        $raw = json_decode((string) ($coupon['product_ids'] ?? ''), true);
        if (!is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[] = $id;
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * @return array<int,string>
     */
    public function cycles(array $coupon): array
    {
        $raw = json_decode((string) ($coupon['cycles'] ?? ''), true);
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        $valid = array_keys(cycles());
        foreach ($raw as $cycle) {
            $cycle = (string) $cycle;
            if (in_array($cycle, $valid, true)) {
                $out[] = $cycle;
            }
        }
        return array_values(array_unique($out));
    }

    public function adminList(string $q = ''): array
    {
        $query = Db::name('coupons');
        if ('' !== trim($q)) {
            $like = '%' . trim($q) . '%';
            $query->where(function ($query) use ($like) {
                $query->where('code', 'like', $like)->whereOr('name', 'like', $like);
            });
        }
        return $query->order('id', 'desc')->limit(200)->select()->toArray();
    }

    public function adminFind(int $id): ?array
    {
        $row = Db::name('coupons')->where('id', $id)->find();
        return $row ?: null;
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function adminSave(array $input, int $id = 0): array
    {
        $code = strtoupper(trim((string) ($input['code'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));
        $type = (string) ($input['type'] ?? 'fixed');
        $renewMode = (string) ($input['renew_mode'] ?? 'original');
        $value = round((float) ($input['value'] ?? 0), 2);
        $minAmount = max(0, round((float) ($input['min_amount'] ?? 0), 2));
        $maxDiscount = max(0, round((float) ($input['max_discount'] ?? 0), 2));
        $totalLimit = max(0, (int) ($input['total_limit'] ?? 0));
        $perUser = max(0, (int) ($input['per_user_limit'] ?? 1));
        $starts = trim((string) ($input['starts_at'] ?? ''));
        $ends = trim((string) ($input['ends_at'] ?? ''));
        $status = !empty($input['status']) ? 1 : 0;
        $cycleList = [];
        $validCycles = array_keys(cycles());
        foreach ((array) ($input['cycles'] ?? []) as $cycle) {
            $cycle = (string) $cycle;
            if (in_array($cycle, $validCycles, true)) {
                $cycleList[] = $cycle;
            }
        }
        $cycleList = array_values(array_unique($cycleList));

        if ('' === $code || !preg_match('/^[A-Z0-9_-]{2,40}$/', $code)) {
            return ['ok' => false, 'error' => '优惠码需为 2-40 位字母、数字、下划线或短横线。'];
        }
        if (!in_array($type, ['fixed', 'percent'], true)) {
            return ['ok' => false, 'error' => '优惠类型不正确。'];
        }
        if (!in_array($renewMode, ['original', 'same'], true)) {
            $renewMode = 'original';
        }
        if ($value <= 0) {
            return ['ok' => false, 'error' => '优惠金额或比例必须大于 0。'];
        }
        if ('percent' === $type && $value > 100) {
            return ['ok' => false, 'error' => '百分比折扣不能超过 100%。'];
        }
        if ('' !== $starts && false === strtotime($starts)) {
            return ['ok' => false, 'error' => '开始时间格式不正确。'];
        }
        if ('' !== $ends && false === strtotime($ends)) {
            return ['ok' => false, 'error' => '结束时间格式不正确。'];
        }
        if ('' !== $starts && '' !== $ends && strtotime($starts) > strtotime($ends)) {
            return ['ok' => false, 'error' => '开始时间不能晚于结束时间。'];
        }
        $exists = Db::name('coupons')->where('code', $code)->where('id', '<>', $id)->value('id');
        if ($exists) {
            return ['ok' => false, 'error' => '优惠码已存在。'];
        }

        $ids = [];
        foreach (explode(',', (string) ($input['product_ids'] ?? '')) as $part) {
            $pid = (int) trim($part);
            if ($pid > 0) {
                $ids[] = $pid;
            }
        }
        $ids = array_values(array_unique($ids));

        $data = [
            'code'          => $code,
            'name'          => mb_substr($name, 0, 100),
            'type'          => $type,
            'renew_mode'    => $renewMode,
            'value'         => number_format($value, 2, '.', ''),
            'min_amount'    => number_format($minAmount, 2, '.', ''),
            'max_discount'  => number_format($maxDiscount, 2, '.', ''),
            'total_limit'   => $totalLimit,
            'per_user_limit'=> $perUser,
            'starts_at'     => '' !== $starts ? date('Y-m-d H:i:s', strtotime($starts)) : null,
            'ends_at'       => '' !== $ends ? date('Y-m-d H:i:s', strtotime($ends)) : null,
            'product_ids'   => json_encode($ids, JSON_UNESCAPED_UNICODE),
            'cycles'        => json_encode($cycleList, JSON_UNESCAPED_UNICODE),
            'status'        => $status,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];
        if ($id > 0) {
            Db::name('coupons')->where('id', $id)->update($data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            Db::name('coupons')->insert($data);
        }
        return ['ok' => true];
    }

    public function adminToggle(int $id): void
    {
        $status = (int) Db::name('coupons')->where('id', $id)->value('status');
        Db::name('coupons')->where('id', $id)->update(['status' => $status ? 0 : 1, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function adminDelete(int $id): array
    {
        $used = (int) Db::name('coupons')->where('id', $id)->value('used_count');
        if ($used > 0) {
            return ['ok' => false, 'error' => '该优惠码已有使用记录，不能删除，请改为停用。'];
        }
        Db::name('coupons')->where('id', $id)->delete();
        return ['ok' => true];
    }
}
