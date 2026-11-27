<?php
declare(strict_types=1);

namespace app\service;

use app\model\Product;
use think\facade\Db;

/**
 * 代理等级与阶梯价。
 *
 * 价格优先级：
 * 1. 数量阶梯价（等级专属优先，其次通用）
 * 2. 商品等级固定价
 * 3. 等级折扣比例
 * 4. 普通售价
 */
class ResellerService
{
    public function levels(bool $enabledOnly = false): array
    {
        $query = Db::name('reseller_levels')->order('sort', 'asc')->order('id', 'asc');
        if ($enabledOnly) {
            $query->where('status', 1);
        }
        return $query->select()->toArray();
    }

    public function findLevel(int $id): ?array
    {
        $row = Db::name('reseller_levels')->where('id', $id)->find();
        return $row ?: null;
    }

    public function levelForUser(int $uid): ?array
    {
        if ($uid <= 0) {
            return null;
        }
        $levelId = (int) Db::name('users')->where('id', $uid)->value('reseller_level_id');
        if ($levelId <= 0) {
            return null;
        }
        $level = $this->findLevel($levelId);
        return $level && 1 === (int) $level['status'] ? $level : null;
    }

    public function setUserLevel(int $uid, int $levelId): bool
    {
        if ($levelId > 0 && !$this->findLevel($levelId)) {
            return false;
        }
        return 1 === Db::name('users')->where('id', $uid)->update(['reseller_level_id' => $levelId]);
    }

    /**
     * 对一次报价应用代理价。
     *
     * @param array<string,mixed> $quote
     * @return array<string,mixed>
     */
    public function applyQuote(int $uid, int $productId, string $cycle, int $qty, array $quote, array $product = []): array
    {
        $level = $this->levelForUser($uid);
        if (!$level) {
            $quote['price_source'] = 'base';
            $quote['reseller_level'] = null;
            return $quote;
        }
        $qty = max(1, min(20, $qty));
        $months = max(1, (int) ($quote['months'] ?? cycle_months($cycle)));
        $baseUnit = (float) ($quote['local_unit_total'] ?? 0);
        if ($baseUnit <= 0) {
            $baseUnit = (float) ($quote['local_total'] ?? 0) / $qty;
        }
        $baseMonthly = (float) ($quote['local_monthly'] ?? ($baseUnit / $months));

        $unit = null;
        $source = '';

        $tier = Db::name('product_qty_tiers')
            ->where('product_id', $productId)
            ->where('cycle', $cycle)
            ->where('enabled', 1)
            ->where('min_qty', '<=', $qty)
            ->whereIn('level_id', [(int) $level['id'], 0])
            ->orderRaw('level_id DESC, min_qty DESC')
            ->find();
        if ($tier) {
            $unit = (float) $tier['price'];
            $source = 'tier';
        }

        if (null === $unit) {
            $fixed = Db::name('product_level_prices')
                ->where('product_id', $productId)
                ->where('level_id', (int) $level['id'])
                ->where('cycle', $cycle)
                ->where('enabled', 1)
                ->find();
            if ($fixed) {
                $unit = (float) $fixed['price'];
                $source = 'level_price';
            }
        }

        if (null === $unit) {
            $rate = max(0.0, min(100.0, (float) $level['discount'])) / 100;
            $unit = $baseUnit * $rate;
            $baseMonthly = $baseMonthly * $rate;
            $source = 'level_discount';
        }

        $unit = round(max(0, $unit), 2);
        $quote['local_unit_total'] = number_format($unit, 2, '.', '');
        $quote['local_total'] = number_format($unit * $qty, 2, '.', '');
        $quote['local_monthly'] = number_format($unit / $months, 2, '.', '');
        $quote['price_source'] = $source;
        $quote['reseller_level'] = [
            'id'       => (int) $level['id'],
            'name'     => (string) $level['name'],
            'discount' => (float) $level['discount'],
        ];
        return $quote;
    }

    /**
     * 对购买弹窗的周期列表应用代理价。
     *
     * @param array<int,array> $cycles
     * @return array<int,array>
     */
    public function applyCycles(int $uid, int $productId, array $cycles): array
    {
        foreach ($cycles as &$cycle) {
            $billingCycle = (string) ($cycle['billingcycle'] ?? '');
            $months = max(1, (int) ($cycle['months'] ?? cycle_months($billingCycle)));
            $unit = (float) ($cycle['local_total'] ?? 0);
            $quote = $this->applyQuote($uid, $productId, $billingCycle, 1, [
                'months'           => $months,
                'local_unit_total' => $unit,
                'local_total'      => $unit,
                'local_monthly'    => $months > 0 ? $unit / $months : $unit,
            ]);
            $cycle['local_total'] = $quote['local_total'];
            $cycle['local_monthly'] = $quote['local_monthly'];
            $cycle['price_source'] = $quote['price_source'];
        }
        unset($cycle);
        return $cycles;
    }

    /**
     * 商品卡片/列表月价应用代理价。
     */
    public function applyProduct(int $uid, array $product): array
    {
        $level = $this->levelForUser($uid);
        if (!$level) {
            return $product;
        }
        $cycle = (string) ($product['upstream_cycle'] ?? '') ?: 'monthly';
        $months = max(1, cycle_months($cycle));
        $baseMonthly = (float) ($product['price'] ?? 0);
        $quote = $this->applyQuote($uid, (int) ($product['id'] ?? 0), $cycle, 1, [
            'months'           => $months,
            'local_unit_total' => $baseMonthly * $months,
            'local_total'      => $baseMonthly * $months,
            'local_monthly'    => $baseMonthly,
        ], $product);
        $product['price'] = $quote['local_monthly'];
        $product['price_source'] = $quote['price_source'];
        $product['reseller_level'] = $quote['reseller_level'];
        return $product;
    }

    /**
     * @param array<int,array> $products
     * @return array<int,array>
     */
    public function applyCatalog(int $uid, array $products): array
    {
        foreach ($products as &$product) {
            $product = $this->applyProduct($uid, $product);
        }
        unset($product);
        return $products;
    }

    /**
     * 递归应用分组树里的商品价格。
     *
     * @param array<int,array> $groups
     * @return array<int,array>
     */
    public function applyGroupedCatalog(int $uid, array $groups): array
    {
        foreach ($groups as &$group) {
            if (!empty($group['products']) && is_array($group['products'])) {
                $group['products'] = $this->applyCatalog($uid, $group['products']);
            }
            if (!empty($group['all_products']) && is_array($group['all_products'])) {
                $group['all_products'] = $this->applyCatalog($uid, $group['all_products']);
            }
            if (!empty($group['children']) && is_array($group['children'])) {
                $group['children'] = $this->applyGroupedCatalog($uid, $group['children']);
            }
        }
        unset($group);
        return $groups;
    }

    /**
     * @param array<string,mixed> $data
     * @return array{ok:bool,error?:string,id?:int}
     */
    public function saveLevel(array $data, int $id = 0): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        $code = strtolower(trim((string) ($data['code'] ?? '')));
        $discount = (float) ($data['discount'] ?? 100);
        $description = mb_substr(trim((string) ($data['description'] ?? '')), 0, 255);
        $sort = (int) ($data['sort'] ?? 0);
        $status = !empty($data['status']) ? 1 : 0;
        if ('' === $name || mb_strlen($name) > 60) {
            return ['ok' => false, 'error' => '等级名称不能为空且不超过 60 字。'];
        }
        if (!preg_match('/^[a-z0-9_]{2,40}$/', $code)) {
            return ['ok' => false, 'error' => '等级标识只能包含小写字母、数字和下划线。'];
        }
        if ($discount <= 0 || $discount > 100) {
            return ['ok' => false, 'error' => '折扣比例需在 0-100 之间，100 表示原价。'];
        }
        $exists = Db::name('reseller_levels')->where('code', $code)->where('id', '<>', $id)->value('id');
        if ($exists) {
            return ['ok' => false, 'error' => '等级标识已存在。'];
        }
        $now = date('Y-m-d H:i:s');
        if ($id > 0) {
            Db::name('reseller_levels')->where('id', $id)->update([
                'name' => $name, 'code' => $code, 'discount' => number_format($discount, 2, '.', ''),
                'description' => $description, 'status' => $status, 'sort' => $sort, 'updated_at' => $now,
            ]);
            return ['ok' => true, 'id' => $id];
        }
        $newId = (int) Db::name('reseller_levels')->insertGetId([
            'name' => $name, 'code' => $code, 'discount' => number_format($discount, 2, '.', ''),
            'description' => $description, 'status' => $status, 'sort' => $sort,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        return ['ok' => true, 'id' => $newId];
    }

    public function deleteLevel(int $id): bool
    {
        if (!$this->findLevel($id)) {
            return false;
        }
        Db::transaction(function () use ($id) {
            Db::name('users')->where('reseller_level_id', $id)->update(['reseller_level_id' => 0]);
            Db::name('product_level_prices')->where('level_id', $id)->delete();
            Db::name('product_qty_tiers')->where('level_id', $id)->delete();
            Db::name('reseller_levels')->where('id', $id)->delete();
        });
        return true;
    }

    /**
     * @return array<int,array>
     */
    public function levelPrices(int $productId): array
    {
        return Db::name('product_level_prices')->where('product_id', $productId)->select()->toArray();
    }

    /**
     * @param array<int,array<string,string>> $prices levelId => [cycle => price]
     */
    public function saveLevelPrices(int $productId, array $prices): void
    {
        $now = date('Y-m-d H:i:s');
        Db::transaction(function () use ($productId, $prices, $now) {
            foreach ($prices as $levelId => $cycles) {
                $levelId = (int) $levelId;
                if ($levelId <= 0) {
                    continue;
                }
                foreach ((array) $cycles as $cycle => $price) {
                    $cycle = (string) $cycle;
                    $price = round((float) $price, 2);
                    $where = ['product_id' => $productId, 'level_id' => $levelId, 'cycle' => $cycle];
                    if ($price <= 0) {
                        Db::name('product_level_prices')->where($where)->delete();
                        continue;
                    }
                    $exists = Db::name('product_level_prices')->where($where)->find();
                    if ($exists) {
                        Db::name('product_level_prices')->where('id', (int) $exists['id'])->update([
                            'price' => number_format($price, 2, '.', ''), 'enabled' => 1, 'updated_at' => $now,
                        ]);
                    } else {
                        Db::name('product_level_prices')->insert($where + [
                            'price' => number_format($price, 2, '.', ''), 'enabled' => 1,
                            'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }
                }
            }
        });
    }

    /**
     * @return array<int,array>
     */
    public function qtyTiers(int $productId): array
    {
        return Db::name('product_qty_tiers')->alias('t')
            ->field('t.*, l.name AS level_name')
            ->leftJoin('reseller_levels l', 'l.id = t.level_id')
            ->where('t.product_id', $productId)
            ->order('t.level_id', 'asc')
            ->order('t.cycle', 'asc')
            ->order('t.min_qty', 'asc')
            ->select()
            ->toArray();
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function saveQtyTier(array $data): array
    {
        $productId = (int) ($data['product_id'] ?? 0);
        $levelId = (int) ($data['level_id'] ?? 0);
        $cycle = (string) ($data['cycle'] ?? '');
        $minQty = max(2, (int) ($data['min_qty'] ?? 2));
        $price = round((float) ($data['price'] ?? 0), 2);
        if (!$productId || !Product::find($productId)) {
            return ['ok' => false, 'error' => '商品不存在。'];
        }
        if ($levelId > 0 && !$this->findLevel($levelId)) {
            return ['ok' => false, 'error' => '代理等级不存在。'];
        }
        if ('' === $cycle || !isset(cycles()[$cycle])) {
            return ['ok' => false, 'error' => '计费周期不正确。'];
        }
        if ($price <= 0) {
            return ['ok' => false, 'error' => '阶梯单价必须大于 0。'];
        }
        $now = date('Y-m-d H:i:s');
        Db::name('product_qty_tiers')->insert([
            'product_id' => $productId, 'level_id' => $levelId, 'cycle' => $cycle,
            'min_qty' => $minQty, 'price' => number_format($price, 2, '.', ''),
            'enabled' => 1, 'created_at' => $now, 'updated_at' => $now,
        ]);
        return ['ok' => true];
    }

    public function deleteQtyTier(int $id): bool
    {
        return Db::name('product_qty_tiers')->where('id', $id)->delete() > 0;
    }
}
