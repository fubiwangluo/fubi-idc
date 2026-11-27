<?php
declare(strict_types=1);

namespace app\service;

use app\model\Product;
use app\model\ProductGroup;
use app\model\Supplier;
use think\facade\Cache;
use think\facade\Db;

/**
 * 上游商品、分组同步与本地定价。
 */
class ProductSyncService
{
    public function __construct(private MarkupService $markup)
    {
    }

    /**
     * 同步供应商的分组与商品。
     *
     * @param array $supplier 供应商行
     * @param array $options  groups_only / products_only / limit / disable_missing
     * @return array{groups:int,added:int,updated:int,missing:int,skipped:int,currency:string,errors:array}
     */
    public function syncSupplier(array $supplier, array $options = []): array
    {
        $client  = new MofangService($supplier);
        $stats   = ['groups' => 0, 'added' => 0, 'updated' => 0, 'missing' => 0, 'skipped' => 0, 'currency' => (string) ($supplier['currency'] ?? 'CNY'), 'errors' => []];
        $groupId = [];

        if (empty($options['products_only']) && (int) ($supplier['sync_groups'] ?? 1) === 1) {
            try {
                $groups = $client->groups();
            } catch (\Throwable $e) {
                $groups = [];
                $stats['errors'][] = '分组同步失败:' . \app\service\upstream\BaseClient::friendlyError($e->getMessage());
            }
            foreach ($groups as $g) {
                $row = $this->upsertGroup($supplier, $g);
                $groupId[(string) $g['upstream_group_id']] = (int) $row['id'];
                $stats['groups']++;
            }
            $this->saveGroupNames((int) $supplier['id'], $groups);
        }

        if (!empty($options['groups_only'])) {
            Supplier::where('id', (int) $supplier['id'])->update(['last_sync_at' => date('Y-m-d H:i:s')]);
            return $stats;
        }

        // 已存在的分组映射（即使本次未同步分组，也用于商品归类）。
        foreach (ProductGroup::where('supplier_id', (int) $supplier['id'])->select()->toArray() as $g) {
            $groupId[(string) $g['upstream_group_id']] = (int) $g['id'];
        }

        try {
            $products = $client->driver()->products();
        } catch (\Throwable $e) {
            $stats['errors'][] = '商品同步失败:' . \app\service\upstream\BaseClient::friendlyError($e->getMessage());
            return $stats;
        }

        if (!empty($options['limit'])) {
            $products = array_slice($products, 0, (int) $options['limit']);
        }

        $seen = [];
        foreach ($products as $p) {
            $seen[(string) $p['upstream_id']] = true;
            try {
                $res = $this->upsertProduct($supplier, $p, $groupId[(string) $p['upstream_group_id']] ?? 0);
                if ('added' === $res) {
                    $stats['added']++;
                } elseif ('updated' === $res) {
                    $stats['updated']++;
                } else {
                    $stats['skipped']++;
                }
            } catch (\Throwable $e) {
                $stats['errors'][] = '商品 ' . ($p['name'] ?? $p['upstream_id']) . ' 同步失败:' . $e->getMessage();
            }
        }

        if (empty($options['limit']) && $seen) {
            $missing = Product::where('supplier_id', (int) $supplier['id'])
                ->where('upstream_id', '<>', '')
                ->whereNotIn('upstream_id', array_keys($seen))
                ->where('sync_status', '<>', 'manual')
                ->select()
                ->toArray();
            foreach ($missing as $m) {
                $update = ['sync_status' => 'missing'];
                if (!empty($options['disable_missing'])) {
                    $update['enabled'] = 0;
                }
                Product::where('id', (int) $m['id'])->update($update);
                $stats['missing']++;
            }
        }

        Supplier::where('id', (int) $supplier['id'])->update(['last_sync_at' => date('Y-m-d H:i:s')]);
        return $stats;
    }

    private function upsertGroup(array $supplier, array $group): array
    {
        $upid = (string) $group['upstream_group_id'];
        $name = trim((string) ($group['name'] ?? '')) ?: ('分组 ' . $upid);
        $row  = ProductGroup::where('supplier_id', (int) $supplier['id'])
            ->where('upstream_group_id', $upid)
            ->find();
        if ($row) {
            $row->save(['name' => $name]);
            return $row->toArray();
        }
        $created = ProductGroup::create([
            'supplier_id'       => (int) $supplier['id'],
            'upstream_group_id' => $upid,
            'name'              => $name,
            'local_name'        => $name,
            'cat'               => 'ecs',
            'parent_id'         => 0,
            'sort'              => 0,
            'enabled'           => 1,
            'is_custom'         => 0,
            'markup_type'       => '',
            'markup_value'      => 0,
            'renew_markup_type' => '',
            'renew_markup_value'=> 0,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
        return $created->toArray();
    }

    private function saveGroupNames(int $supplierId, array $groups): void
    {
        $existing = json_decode((string) (Supplier::where('id', $supplierId)->value('group_names') ?? ''), true);
        if (!is_array($existing) || array_is_list($existing)) {
            $existing = [];
        }
        $names = [];
        foreach ($existing as $gid => $name) {
            if (preg_match('/^g?(\d+)$/', (string) $gid, $m) && '' !== trim((string) $name)) {
                $names['g' . $m[1]] = (string) $name;
            }
        }
        foreach ($groups as $g) {
            $gid  = (string) ($g['upstream_group_id'] ?? '');
            $name = trim((string) ($g['name'] ?? ''));
            if ('' === $gid) {
                continue;
            }
            // 上游返回「分组 N」时不覆盖管理员手动填写的名称。
            if ('' !== $name && !preg_match('/^分组\s*\d+$/u', $name)) {
                $names['g' . $gid] = $name;
            } elseif (!isset($names['g' . $gid])) {
                $names['g' . $gid] = '' !== $name ? $name : ('分组 ' . $gid);
            }
        }
        Supplier::where('id', $supplierId)->update([
            'group_names' => json_encode($names, JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * @return string added|updated|skipped
     */
    private function upsertProduct(array $supplier, array $p, int $localGroupId, array $override = [], ?bool $enabled = null): string
    {
        $upid   = (string) $p['upstream_id'];
        $months = (new MofangService($supplier))->driver()->cycleMonths((string) $p['cycle']);
        $group  = $localGroupId > 0 ? ProductGroup::find($localGroupId)?->toArray() : null;

        $existing = Product::where('supplier_id', (int) $supplier['id'])
            ->where('upstream_id', $upid)
            ->find();
        $product = $existing ? $existing->toArray() : [];

        // 上架时指定的加价规则优先，并写入商品以便后续按此价格展示。
        if (isset($override['markup_type'])) {
            $product['markup_type']  = (string) $override['markup_type'];
            $product['markup_value'] = (float) ($override['markup_value'] ?? 0);
        }

        $quote = $this->markup->quote(
            (float) $p['cost'],
            $months,
            $product,
            $supplier,
            $group,
            false
        );
        $price = $quote['monthly'];

        $groupCat = (string) ($group['cat'] ?? '');
        $oldCat   = (string) ($product['cat'] ?? '');
        if ('' === $oldCat || '' !== $groupCat) {
            $cat = '' !== $groupCat ? $groupCat : ($oldCat ?: 'ecs');
        } else {
            $cat = $oldCat;
        }

        $base = [
            'name'                => (string) $p['name'],
            // 描述严格使用上游原文：description 为纯文本全文，description_html 保留原始 HTML。
            'description'         => $p['description'] ?? '',
            'description_html'    => $p['raw_description'] ?? '',
            'specs'               => $this->specsFromDescription((string) ($p['raw_description'] ?? '')),
            'cat'                 => $cat,
            'group_id'            => $localGroupId,
            'upstream_group_id'   => (string) $p['upstream_group_id'],
            'upstream_price'      => number_format((float) $p['cost'], 2, '.', ''),
            'upstream_currency'   => (string) ($supplier['currency'] ?? 'CNY'),
            'upstream_cycle'      => (string) $p['cycle'],
            'upstream_pay_type'   => (string) $p['pay_type'],
            'cost'                => number_format((float) $this->markup->monthlyCost((float) $p['cost'], $months) * (float) ($supplier['rate'] ?? 1), 2, '.', ''),
            'cycle_price'         => $quote['total'],
            'prices'              => json_encode($p['prices'] ?? [], JSON_UNESCAPED_UNICODE),
            'stock'               => (int) ($p['stock'] ?? -1),
            'sync_status'         => 'synced',
            'raw'                 => mb_substr((string) json_encode($p['raw'] ?? [], JSON_UNESCAPED_UNICODE), 0, 60000),
            'synced_at'           => date('Y-m-d H:i:s'),
        ];

        if (isset($override['markup_type'])) {
            $base['markup_type']  = (string) $override['markup_type'];
            $base['markup_value'] = number_format((float) ($override['markup_value'] ?? 0), 2, '.', '');
        }
        if (null !== $enabled) {
            $base['enabled'] = $enabled ? 1 : 0;
        }

        if ($existing) {
            if ((int) ($existing['price_locked'] ?? 0) !== 1) {
                $base['price'] = $price;
                $base['cycle_price'] = $quote['total'];
                $base['unit']  = '元/月起';
            } else {
                unset($base['cycle_price']);
            }
            Product::where('id', (int) $existing['id'])->update($base);
            return 'updated';
        }

        Product::create(array_merge($base, [
            'supplier_id'      => (int) $supplier['id'],
            'upstream_id'      => $upid,
            'flag'             => '',
            'label'            => '',
            'badge'            => '',
            'badge_type'       => '',
            'price'            => $price,
            'price_label'      => '',
            'unit'             => '元/月起',
            'specs'            => $this->specsFromDescription((string) ($p['raw_description'] ?? '')),
            'sort'             => 0,
            'enabled'          => (int) ($base['enabled'] ?? 0),
            'price_basis'      => '',
            'markup_type'      => (string) ($override['markup_type'] ?? ''),
            'markup_value'     => number_format((float) ($override['markup_value'] ?? 0), 2, '.', ''),
            'renew_markup_type'=> '',
            'renew_markup_value' => 0,
            'price_locked'     => 0,
            'created_at'       => date('Y-m-d H:i:s'),
        ]));
        return 'added';
    }

    /**
     * 只导入选中的商品（上架流程），并写入本次选择的加价规则。
     *
     * @param array<int,array> $payloads 上游商品原始结构（同 products() 返回项）
     * @param array<string,int> $groupMap 上游分组 ID => 本地分组 ID
     * @return array{added:int,updated:int}
     */
    public function importProducts(array $supplier, array $payloads, array $groupMap, array $markup, bool $enabled = true): array
    {
        $added = 0;
        $updated = 0;
        foreach ($payloads as $p) {
            $gid  = (string) ($p['upstream_group_id'] ?? '');
            $lid  = (int) ($groupMap[$gid] ?? 0);
            $res  = $this->upsertProduct($supplier, $p, $lid, $markup, $enabled);
            if ('added' === $res) {
                $added++;
            } else {
                $updated++;
            }
        }
        return ['added' => $added, 'updated' => $updated];
    }

    private function specsFromDescription(string $description): string
    {
        $text  = \app\service\upstream\BaseClient::stripHtmlText($description, 2000);
        $lines = preg_split('/[·\n]+/u', $text) ?: [];
        $lines = array_map('trim', $lines);
        $lines = array_filter($lines, static function ($line) {
            if ('' === $line || mb_strlen($line) > 200) {
                return false;
            }
            // 过滤 CSS / HTML 残留与使用限制，限制信息不当作规格。
            if (preg_match('/[{};]|list-style|margin-|text-decoration|color:|display:|padding|border/i', $line)) {
                return false;
            }
            if (preg_match('/^(禁止|点我测速|测速|测试|测速IP|测试IP)\s*[：:]/u', $line)) {
                return false;
            }
            return (bool) preg_match('/核|内存|硬盘|磁盘|带宽|宽带|流量|防御|IP|CPU|GB|MB|Mbps|SSD|HDD|线路|操作系统|系统|端口|G\b/i', $line);
        });
        return implode(',', array_slice(array_values(array_unique($lines)), 0, 10));
    }

    /**
     * 新建本地自定义分组。
     */
    public function createCustomGroup(array $data): array
    {
        $name = trim((string) ($data['local_name'] ?? ''));
        if ('' === $name) {
            throw new \RuntimeException('请填写分组名称');
        }
        $parentId = $this->validGroupParent(0, (int) ($data['parent_id'] ?? 0));
        $row = ProductGroup::create([
            'supplier_id'       => 0,
            'upstream_group_id' => '',
            'name'              => $name,
            'local_name'        => $name,
            'description'       => (string) ($data['description'] ?? ''),
            'cat'               => (string) ($data['cat'] ?? 'featured'),
            'parent_id'         => $parentId,
            'sort'              => (int) ($data['sort'] ?? 0),
            'enabled'           => isset($data['enabled']) ? (int) $data['enabled'] : 1,
            'is_custom'         => 1,
            'markup_type'       => '',
            'markup_value'      => 0,
            'renew_markup_type' => '',
            'renew_markup_value'=> 0,
            'created_at'        => date('Y-m-d H:i:s'),
        ]);
        return $row->toArray();
    }

    /**
     * 只允许两级分组：父级必须是顶级分组，且不能选自己或自己的子分组。
     */
    private function validGroupParent(int $selfId, int $parentId): int
    {
        if ($parentId <= 0) {
            return 0;
        }
        if ($parentId === $selfId) {
            throw new \RuntimeException('分组不能作为自己的上级');
        }
        $parent = ProductGroup::find($parentId);
        if (!$parent) {
            throw new \RuntimeException('上级分组不存在');
        }
        if ((int) $parent['parent_id'] !== 0) {
            throw new \RuntimeException('最多支持两级分组，上级必须是一级分组');
        }
        if ($selfId > 0) {
            $hasChildren = ProductGroup::where('parent_id', $selfId)->count();
            if ($hasChildren > 0) {
                throw new \RuntimeException('该分组下还有二级分组，不能再设为二级分组');
            }
        }
        return $parentId;
    }

    public function updateGroup(int $id, array $data): array
    {
        $group = ProductGroup::find($id);
        if (!$group) {
            throw new \RuntimeException('分组不存在');
        }
        $update = [];
        foreach (['local_name', 'cat', 'markup_type', 'renew_markup_type', 'description'] as $k) {
            if (array_key_exists($k, $data)) {
                $update[$k] = (string) $data[$k];
            }
        }
        if (array_key_exists('parent_id', $data)) {
            $update['parent_id'] = $this->validGroupParent($id, (int) $data['parent_id']);
        }
        foreach (['sort', 'enabled'] as $k) {
            if (array_key_exists($k, $data)) {
                $update[$k] = (int) $data[$k];
            }
        }
        foreach (['markup_value', 'renew_markup_value'] as $k) {
            if (array_key_exists($k, $data)) {
                $update[$k] = number_format((float) $data[$k], 2, '.', '');
            }
        }
        if ($update) {
            ProductGroup::where('id', $id)->update($update);
        }
        if (!empty($data['apply_products'])) {
            $this->recalcGroup($id);
        }
        return ProductGroup::find($id)->toArray();
    }

    public function deleteGroup(int $id, bool $force = false): void
    {
        $group = ProductGroup::find($id);
        if (!$group) {
            return;
        }
        if ((int) $group['is_custom'] !== 1 && !$force) {
            throw new \RuntimeException('上游同步分组不能删除，只能停用');
        }
        Product::where('group_id', $id)->update(['group_id' => 0]);
        ProductGroup::where('id', $id)->delete();
    }

    /**
     * 按分组当前规则重算售价。
     */
    public function recalcGroup(int $groupId): int
    {
        $group = ProductGroup::find($groupId);
        if (!$group) {
            return 0;
        }
        $supplier = Supplier::find((int) $group['supplier_id']);
        $supplier = $supplier ? $supplier->toArray() : [];
        $count    = 0;
        foreach (Product::where('group_id', $groupId)->select()->toArray() as $product) {
            $this->recalcProduct($product, $supplier, $group->toArray());
            $count++;
        }
        return $count;
    }

    public function recalcSupplier(int $supplierId): int
    {
        $supplier = Supplier::find($supplierId);
        if (!$supplier) {
            return 0;
        }
        $supplier = $supplier->toArray();
        $groups   = [];
        foreach (ProductGroup::where('supplier_id', $supplierId)->select()->toArray() as $g) {
            $groups[(int) $g['id']] = $g;
        }
        $count = 0;
        foreach (Product::where('supplier_id', $supplierId)->select()->toArray() as $product) {
            $this->recalcProduct($product, $supplier, $groups[(int) $product['group_id']] ?? null);
            $count++;
        }
        return $count;
    }

    /**
     * 同步单个商品的购买选项（周期、配置项、主机名/密码规则）。
     *
     * @return array{cycles:array,options:array,host:array,password:array,custom_fields:array,allow_qty:array,currency_id:int}
     */
    public function syncProductConfig(array $product, array $supplier, bool $force = false): array
    {
        $row = Product::find((int) ($product['id'] ?? 0));
        if (!$row) {
            return [];
        }
        $rowArr = $row->toArray();

        if (!$force && !empty($rowArr['purchase_options']) && !empty($rowArr['config_synced_at'])) {
            $ts = strtotime((string) $rowArr['config_synced_at']);
            if ($ts && $ts > time() - 600) {
                $cached = json_decode((string) $rowArr['purchase_options'], true);
                if (is_array($cached)) {
                    return $cached;
                }
            }
        }

        $client = new MofangService($supplier);
        try {
            $options = $client->configOptions((string) $rowArr['upstream_id'], (string) $rowArr['upstream_cycle']);
        } catch (\Throwable $e) {
            return [];
        }
        if (!$options) {
            return [];
        }

        $group = (int) $rowArr['group_id'] > 0 ? ProductGroup::find((int) $rowArr['group_id'])?->toArray() : null;
        $months = (new MofangService($supplier))->driver()->cycleMonths((string) $rowArr['upstream_cycle']);
        if (empty($options['cycles'])) {
            $options['cycles'][] = [
                'billingcycle' => (string) $rowArr['upstream_cycle'],
                'label'        => (new MofangService($supplier))->driver()->cycleLabel((string) $rowArr['upstream_cycle']),
                'months'       => $months,
                'price'        => (float) $rowArr['upstream_price'],
                'setup_fee'    => 0,
            ];
        }
        foreach ($options['cycles'] as &$cycle) {
            $m     = max(1, (int) ($cycle['months'] ?? 1));
            $quote = $this->markup->quote((float) ($cycle['price'] ?? 0), $m, $rowArr, $supplier, $group, false);
            $cycle['local_monthly'] = $quote['monthly'];
            $cycle['local_total']   = $quote['total'];
        }
        unset($cycle);

        Product::where('id', (int) $rowArr['id'])->update([
            'purchase_options' => json_encode($options, JSON_UNESCAPED_UNICODE),
            'config_synced_at' => date('Y-m-d H:i:s'),
        ]);
        return $options;
    }

    /**
     * 前台购买弹窗使用：读取商品与供应商后同步购买选项。
     */
    public function purchaseOptions(int $productId, bool $force = false): array
    {
        $product = Product::find($productId);
        if (!$product) {
            return [];
        }
        $productArr = $product->toArray();
        if ((int) ($productArr['supplier_id'] ?? 0) <= 0) {
            return $this->localPurchaseOptions($productArr);
        }
        $supplier   = Supplier::find((int) $productArr['supplier_id']);
        if (!$supplier) {
            return [];
        }
        return $this->syncProductConfig($productArr, $supplier->toArray(), $force);
    }

    /**
     * 本地商品的购买选项：读取商品保存的周期价，没有则按月价生成常用周期。
     */
    private function localPurchaseOptions(array $product): array
    {
        $purchase = json_decode((string) ($product['purchase_options'] ?? ''), true);
        $purchase = is_array($purchase) ? $purchase : [];
        $cycles   = is_array($purchase['cycles'] ?? null) ? $purchase['cycles'] : [];
        $base     = (float) ($product['price'] ?? 0);
        $default  = (string) ($product['upstream_cycle'] ?? '') ?: 'monthly';
        $cycleMap = cycles();

        if (!$cycles) {
            foreach (['monthly', 'quarterly', 'semiannual', 'annual'] as $key) {
                $meta   = $cycleMap[$key] ?? [$key, 1];
                $months = max(1, (int) ($meta[1] ?? 1));
                $total  = ($key === $default && (float) ($product['cycle_price'] ?? 0) > 0)
                    ? (float) $product['cycle_price']
                    : $base * $months;
                $cycles[] = [
                    'billingcycle' => $key,
                    'label'        => (string) ($meta[0] ?? $key),
                    'months'       => $months,
                    'price'        => 0,
                    'local_monthly'=> number_format($total / $months, 2, '.', ''),
                    'local_total'  => number_format($total, 2, '.', ''),
                ];
            }
        } else {
            foreach ($cycles as &$cycle) {
                $months = max(1, (int) ($cycle['months'] ?? ($cycleMap[(string) ($cycle['billingcycle'] ?? '')][1] ?? 1)));
                $total  = (float) ($cycle['local_total'] ?? 0);
                if ($total <= 0) {
                    $total = (float) ($cycle['local_monthly'] ?? 0) * $months;
                }
                if ($total <= 0) {
                    $total = $base * $months;
                }
                $cycle['months']        = $months;
                $cycle['label']         = (string) ($cycle['label'] ?? ($cycleMap[(string) ($cycle['billingcycle'] ?? '')][0] ?? ''));
                $cycle['local_monthly'] = number_format($total / $months, 2, '.', '');
                $cycle['local_total']   = number_format($total, 2, '.', '');
            }
            unset($cycle);
        }

        $purchase['cycles'] = $cycles;
        $purchase['options'] = is_array($purchase['options'] ?? null) ? $purchase['options'] : [];
        $purchase['host'] = is_array($purchase['host'] ?? null) ? $purchase['host'] : ['show' => '0'];
        $purchase['password'] = !empty($purchase['password']);
        return $purchase;
    }

    /**
     * 实时询价：按当前周期和配置向上游取价，再套用本地加价规则。
     *
     * @return array{ok:bool,source:string,cycle:string,months:int,qty:int,upstream_total:float,local_monthly:string,local_unit_total:string,local_total:string}
     */
    /**
     * 把配置项 ID 解析成「名称 => 值」，用于购物车与订单展示。
     *
     * @return array<int,array{label:string,value:string}>
     */
    public function describeConfig(int $productId, array $configOptions): array
    {
        if (!$configOptions) {
            return [];
        }
        $product = Product::find($productId);
        if (!$product) {
            return [];
        }
        $purchase = json_decode((string) $product['purchase_options'], true);
        $options  = is_array($purchase) ? (array) ($purchase['options'] ?? []) : [];

        $out = [];
        foreach ($options as $opt) {
            $id = (string) ($opt['id'] ?? '');
            if ('' === $id || !array_key_exists($id, $configOptions)) {
                continue;
            }
            $raw   = (string) $configOptions[$id];
            $label = (string) ($opt['name'] ?? '');
            $value = $raw;

            if ('quantity' === ($opt['kind'] ?? '')) {
                $unit  = (string) ($opt['unit'] ?? '');
                $value = $raw . $unit;
            } elseif (!empty($opt['subs'])) {
                foreach ($opt['subs'] as $sub) {
                    if ((string) ($sub['id'] ?? '') === $raw) {
                        $value = (string) ($sub['name'] ?? $raw);
                        if (!empty($sub['group'])) {
                            $value = $sub['group'] . ' ' . $value;
                        }
                        break;
                    }
                }
            }

            $out[] = ['label' => $label, 'value' => $value];
        }

        // 未匹配到的配置项按原值展示，避免丢失。
        foreach ($configOptions as $id => $value) {
            $known = false;
            foreach ($options as $opt) {
                if ((string) ($opt['id'] ?? '') === (string) $id) {
                    $known = true;
                    break;
                }
            }
            if (!$known && '' !== (string) $value) {
                $out[] = ['label' => '配置 ' . $id, 'value' => (string) $value];
            }
        }
        return $out;
    }

    /**
     * 本地商品报价：不依赖上游，按商品保存的周期价计算。
     *
     * @return array{ok:bool,source:string,cycle:string,months:int,qty:int,local_monthly:string,local_unit_total:string,local_total:string}
     */
    private function quoteLocal(array $productArr, string $cycle, int $qty): array
    {
        $cycle  = '' !== $cycle ? $cycle : ((string) ($productArr['upstream_cycle'] ?? '') ?: 'monthly');
        $months = max(1, app(BillingService::class)->cycleMonths($cycle));
        $qty    = max(1, min(20, $qty));
        $purchase = json_decode((string) ($productArr['purchase_options'] ?? ''), true);
        $selected = null;
        foreach ((array) ($purchase['cycles'] ?? []) as $c) {
            if ((string) ($c['billingcycle'] ?? '') === $cycle) {
                $selected = $c;
                break;
            }
        }
        $unit = 0.0;
        if (is_array($selected)) {
            $months = max(1, (int) ($selected['months'] ?? $months));
            $unit   = (float) ($selected['local_total'] ?? 0);
            if ($unit <= 0) {
                $unit = (float) ($selected['local_monthly'] ?? 0) * $months;
            }
            if ($unit <= 0) {
                $unit = (float) ($selected['price'] ?? 0) * $months;
            }
        }
        if ($unit <= 0) {
            $defaultCycle = (string) ($productArr['upstream_cycle'] ?? '') ?: 'monthly';
            if ($cycle === $defaultCycle) {
                $unit = (float) ($productArr['cycle_price'] ?? 0);
            }
            if ($unit <= 0) {
                $unit = (float) ($productArr['price'] ?? 0) * $months;
            }
        }
        $unit = max(0.0, $unit);
        return [
            'ok'               => true,
            'source'           => 'local',
            'cycle'            => $cycle,
            'months'           => $months,
            'qty'              => $qty,
            'local_monthly'    => number_format($unit / $months, 2, '.', ''),
            'local_unit_total' => number_format($unit, 2, '.', ''),
            'local_total'      => number_format($unit * $qty, 2, '.', ''),
        ];
    }

    public function quote(
        int $productId,
        string $cycle,
        array $configOptions,
        array $customFields,
        string $host,
        string $password,
        int $qty = 1
    ): array {
        $product = Product::find($productId);
        if (!$product) {
            return ['ok' => false, 'source' => 'none', 'msg' => '商品不存在'];
        }
        $productArr = $product->toArray();
        if ((int) ($productArr['supplier_id'] ?? 0) <= 0) {
            return $this->quoteLocal($productArr, $cycle, $qty);
        }
        $supplier   = Supplier::find((int) $productArr['supplier_id']);
        if (!$supplier) {
            return ['ok' => false, 'source' => 'none', 'msg' => '供应商不存在'];
        }
        $supplierArr = $supplier->toArray();
        $cycle       = '' !== $cycle ? $cycle : (string) $productArr['upstream_cycle'];
        $months      = max(1, app(BillingService::class)->cycleMonths($cycle));
        $qty         = max(1, min(20, $qty));

        // 主机名/密码不影响价格，不参与缓存键，避免每次随机主机名导致缓存失效。
        $configOptions = $this->normalizeConfigOptions($productArr, $configOptions);
        $cacheKey = 'product_quote_v2_' . $productId . '_' . md5($cycle . '|' . json_encode($configOptions) . '|' . $qty);
        $cached   = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $group = (int) $productArr['group_id'] > 0 ? ProductGroup::find((int) $productArr['group_id'])?->toArray() : null;

        // 上游询价失败后短时间跳过，避免每次改配置都等上游超时。
        $skipKey = 'product_quote_skip_' . (int) $productArr['supplier_id'];
        if (!Cache::get($skipKey)) {
            $up = (new MofangService($supplierArr))->quote(
                (string) $productArr['upstream_id'],
                $cycle,
                $configOptions,
                ['host' => $host, 'password' => $password, 'currency_id' => 1]
            );
            if (!empty($up['ok'])) {
                $q      = $this->markup->quote((float) $up['upstream_total'], $months, $productArr, $supplierArr, $group, false);
                $result = [
                    'ok'               => true,
                    'source'           => 'upstream',
                    'cycle'            => $cycle,
                    'months'           => $months,
                    'qty'              => $qty,
                    'upstream_total'   => (float) $up['upstream_total'],
                    'local_monthly'    => $q['monthly'],
                    'local_unit_total' => $q['total'],
                    'local_total'      => number_format((float) $q['total'] * $qty, 2, '.', ''),
                ];
                Cache::set($cacheKey, $result, 300);
                return $result;
            }
            Cache::set($skipKey, 1, 120);
        }

        $purchase = json_decode((string) ($productArr['purchase_options'] ?? ''), true);
        $selected = null;
        foreach ((array) ($purchase['cycles'] ?? []) as $c) {
            if ((string) ($c['billingcycle'] ?? '') === $cycle) {
                $selected = $c;
                break;
            }
        }
        if ($selected) {
            // 配置项加价（IP 数量、数据盘等）按「每周期」叠加到售价。
            $addon       = $this->optionAddonUpstream($purchase, $configOptions);
            $upstreamUnit = (float) ($selected['price'] ?? 0) + $addon * $months;
            $locked       = (int) ($productArr['price_locked'] ?? 0) === 1;

            if ($locked || $addon <= 0) {
                $unitTotal = (float) ($selected['local_total'] ?? 0);
                if ($addon > 0) {
                    $rate = (float) ($supplierArr['rate'] ?? 1) ?: 1.0;
                    $unitTotal += $addon * $months * $rate;
                }
                $result = [
                    'ok'               => true,
                    'source'           => 'stored',
                    'cycle'            => $cycle,
                    'months'           => $months,
                    'qty'              => $qty,
                    'upstream_total'   => number_format($upstreamUnit, 2, '.', ''),
                    'local_monthly'    => number_format($unitTotal / $months, 2, '.', ''),
                    'local_unit_total' => number_format($unitTotal, 2, '.', ''),
                    'local_total'      => number_format($unitTotal * $qty, 2, '.', ''),
                ];
                Cache::set($cacheKey, $result, 300);
                return $result;
            }

            $q = $this->markup->quote($upstreamUnit, $months, $productArr, $supplierArr, $group, false);
            $result = [
                'ok'               => true,
                'source'           => 'stored',
                'cycle'            => $cycle,
                'months'           => $months,
                'qty'              => $qty,
                'upstream_total'   => number_format($upstreamUnit, 2, '.', ''),
                'local_monthly'    => $q['monthly'],
                'local_unit_total' => $q['total'],
                'local_total'      => number_format((float) $q['total'] * $qty, 2, '.', ''),
            ];
            Cache::set($cacheKey, $result, 300);
            return $result;
        }

        $unitTotal = (float) ($productArr['cycle_price'] ?? 0);
        if ($unitTotal <= 0) {
            $unitTotal = (float) $productArr['price'] * $months;
        }
        return [
            'ok'               => true,
            'source'           => 'stored',
            'cycle'            => $cycle,
            'months'           => $months,
            'qty'              => $qty,
            'upstream_total'   => (float) ($productArr['upstream_price'] ?? 0),
            'local_monthly'    => (string) $productArr['price'],
            'local_unit_total' => number_format($unitTotal, 2, '.', ''),
            'local_total'      => number_format($unitTotal * $qty, 2, '.', ''),
        ];
    }


    /**
     * 按商品购买选项校验并归一化配置值：
     * - 数量型配置限制在 min/max 之间，并按 step 取整；
     * - 单选/分组型配置只保留合法子项，非法值回落到默认项。
     */
    public function normalizeConfigOptions(array $product, array $configOptions): array
    {
        if (!$configOptions) {
            return [];
        }
        $purchase = json_decode((string) ($product['purchase_options'] ?? ''), true);
        $options  = is_array($purchase) ? (array) ($purchase['options'] ?? []) : [];
        if (!$options) {
            return $configOptions;
        }

        $out = [];
        foreach ($options as $opt) {
            $id = (string) ($opt['id'] ?? '');
            if ('' === $id || !array_key_exists($id, $configOptions)) {
                continue;
            }
            $raw = is_scalar($configOptions[$id]) ? trim((string) $configOptions[$id]) : '';

            // 多数据盘：值是磁盘对象数组（JSON），逐个匹配上游档位。
            if ('disks' === (string) ($opt['kind'] ?? '')) {
                $value   = $configOptions[$id];
                $decoded = is_string($value) ? json_decode($value, true) : $value;
                $decoded = is_array($decoded) ? $decoded : [];
                $allowed = [];
                foreach ((array) ($opt['subs'] ?? []) as $sub) {
                    $obj = json_decode((string) ($sub['id'] ?? ''), true);
                    if (is_array($obj)) {
                        $allowed[self::diskKey($obj)] = true;
                    }
                }
                $disks = [];
                $max   = max(1, (int) ($opt['max'] ?? 16));
                foreach ($decoded as $disk) {
                    if (!is_array($disk)) {
                        continue;
                    }
                    if (!isset($allowed[self::diskKey($disk)])) {
                        continue;
                    }
                    $disks[] = [
                        'size'          => (int) ($disk['size'] ?? 0),
                        'disk_type'     => (string) ($disk['disk_type'] ?? ''),
                        'disk_limit_id' => (int) ($disk['disk_limit_id'] ?? 0),
                    ];
                    if (count($disks) >= $max) {
                        break;
                    }
                }
                if ($disks) {
                    $out[$id] = json_encode($disks, JSON_UNESCAPED_UNICODE);
                }
                continue;
            }

            if ('quantity' === (string) ($opt['kind'] ?? '')) {
                $min    = (float) ($opt['min'] ?? 0);
                $max    = (float) ($opt['max'] ?? 0);
                $step   = max(0.01, (float) ($opt['step'] ?? 1));
                $number = is_numeric($raw) ? (float) $raw : $min;
                if ($max > 0) {
                    $number = min($number, $max);
                }
                $number = max($number, $min);
                if ($step > 0) {
                    $number = $min + floor(($number - $min) / $step + 0.00001) * $step;
                }
                $out[$id] = rtrim(rtrim(number_format($number, 2, '.', ''), '0'), '.');
                continue;
            }

            $subs = (array) ($opt['subs'] ?? []);
            if (!$subs) {
                $out[$id] = $raw;
                continue;
            }
            $allowed = array_map(static fn ($s) => (string) ($s['id'] ?? ''), $subs);
            if (!in_array($raw, $allowed, true)) {
                $raw = (string) ($opt['default'] ?? $allowed[0]);
            }
            $out[$id] = $raw;
        }

        // 保留未声明的字段（部分上游自定义项），交由上游自行校验。
        foreach ($configOptions as $id => $value) {
            if (!isset($out[$id]) && is_scalar($value) && '' !== (string) $value) {
                $out[$id] = (string) $value;
            }
        }
        return $out;
    }

    /**
     * 供下单/加购复用：按商品声明的范围校验配置值。
     */
    public function normalizeConfig(int $productId, array $configOptions): array
    {
        $product = Product::find($productId);
        return $product ? $this->normalizeConfigOptions($product->toArray(), $configOptions) : $configOptions;
    }

    /**
     * 磁盘档位的唯一键。
     */
    private static function diskKey(array $disk): string
    {
        return (int) ($disk['size'] ?? 0) . '|' . strtolower((string) ($disk['disk_type'] ?? '')) . '|' . (int) ($disk['disk_limit_id'] ?? 0);
    }

    /**
     * 计算所选配置项的上游加价（每月）。
     * select / grouped 取子项 pricing，quantity 取 per_unit × 数量。
     */
    private function optionAddonUpstream(array $purchase, array $configOptions): float
    {
        if (!$configOptions) {
            return 0.0;
        }
        $total = 0.0;
        $recommendSelected = '' !== (string) ($configOptions['recommend_config_id'] ?? '');
        foreach ((array) ($purchase['options'] ?? []) as $opt) {
            $fid = (string) ($opt['id'] ?? '');
            if ('' === $fid || !array_key_exists($fid, $configOptions)) {
                continue;
            }
            // 套餐已包含 CPU/内存/系统盘等，选中套餐后不再叠加自定义配置加价。
            if ($recommendSelected && 'custom' === (string) ($opt['mode'] ?? '')) {
                continue;
            }
            $value = (string) $configOptions[$fid];

            if ('disks' === (string) ($opt['kind'] ?? '')) {
                $decoded = json_decode($value, true);
                $decoded = is_array($decoded) ? $decoded : [];
                $priceOf = [];
                foreach ((array) ($opt['subs'] ?? []) as $sub) {
                    $obj = json_decode((string) ($sub['id'] ?? ''), true);
                    if (is_array($obj)) {
                        $priceOf[self::diskKey($obj)] = (float) ($sub['pricing'] ?? 0);
                    }
                }
                foreach ($decoded as $disk) {
                    if (is_array($disk)) {
                        $total += $priceOf[self::diskKey($disk)] ?? 0.0;
                    }
                }
                continue;
            }

            if ('quantity' === (string) ($opt['kind'] ?? '')) {
                $total += (float) ($opt['per_unit'] ?? 0) * max(0.0, (float) $value);
                continue;
            }

            foreach ((array) ($opt['subs'] ?? []) as $sub) {
                if ((string) ($sub['id'] ?? '') === $value) {
                    $total += (float) ($sub['pricing'] ?? 0);
                    break;
                }
            }
        }
        return $total;
    }

    public function recalcProduct(array $product, array $supplier, ?array $group): void
    {
        if ((int) ($product['price_locked'] ?? 0) === 1) {
            return;
        }
        $cycle  = (string) ($product['upstream_cycle'] ?? 'monthly');
        $months = (new MofangService($supplier))->driver()->cycleMonths($cycle);
        $quote  = $this->markup->quote((float) ($product['upstream_price'] ?? 0), $months, $product, $supplier, $group, false);
        Product::where('id', (int) $product['id'])->update([
            'price'       => $quote['monthly'],
            'cycle_price' => $quote['total'],
            'unit'        => '元/月起',
        ]);
    }

    /**
     * 后台直接编辑商品。传 price 表示手动锁价；传 markup 表示按规则重算。
     */
    /**
     * 后台新增自营商品（不绑定上游），描述由后台填写。
     */
    public function createProduct(array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ('' === $name) {
            throw new \RuntimeException('请填写商品名称');
        }
        $price = (float) ($data['price'] ?? 0);
        $row   = Product::create([
            'name'             => $name,
            'description'      => (string) ($data['description'] ?? ''),
            'description_html' => '',
            'cat'              => (string) ($data['cat'] ?? 'featured'),
            'group_id'         => (int) ($data['group_id'] ?? 0),
            'upstream_group_id'=> '',
            'supplier_id'      => 0,
            'upstream_id'      => '',
            'flag'             => (string) ($data['flag'] ?? ''),
            'label'            => (string) ($data['label'] ?? ''),
            'badge'            => (string) ($data['badge'] ?? ''),
            'badge_type'       => '',
            'price'            => number_format($price, 2, '.', ''),
            'cycle_price'      => number_format($price, 2, '.', ''),
            'price_label'      => (string) ($data['price_label'] ?? ''),
            'cost'             => '0.00',
            'unit'             => (string) ($data['unit'] ?? '元/月起'),
            'specs'            => (string) ($data['specs'] ?? ''),
            'sort'             => (int) ($data['sort'] ?? 0),
            'enabled'          => (int) ($data['enabled'] ?? 0),
            'price_basis'      => '',
            'markup_type'      => (string) ($override['markup_type'] ?? ''),
            'markup_value'     => number_format((float) ($override['markup_value'] ?? 0), 2, '.', ''),
            'renew_markup_type'=> '',
            'renew_markup_value' => 0,
            'price_locked'     => 1,
            'stock'            => -1,
            'sync_status'      => 'manual',
            'created_at'       => date('Y-m-d H:i:s'),
        ]);
        return $row->toArray();
    }

    /**
     * 从上游重新拉取商品描述与规格（保留本地售价与上下架状态）。
     */
    public function refreshFromUpstream(int $id): array
    {
        $product = Product::find($id);
        if (!$product) {
            throw new \RuntimeException('商品不存在');
        }
        $data = $product->toArray();
        if ((int) $data['supplier_id'] <= 0 || '' === (string) $data['upstream_id']) {
            throw new \RuntimeException('自营商品没有上游来源，无法自动获取描述');
        }
        $supplier = Supplier::find((int) $data['supplier_id']);
        if (!$supplier) {
            throw new \RuntimeException('供应商不存在');
        }
        $client = new MofangService($supplier->toArray());
        $list   = $client->driver()->products();
        foreach ($list as $item) {
            if ((string) $item['upstream_id'] !== (string) $data['upstream_id']) {
                continue;
            }
            Product::where('id', $id)->update([
                'name'             => (string) $item['name'],
                'description'      => $item['description'] ?? '',
                'description_html' => $item['raw_description'] ?? '',
                'specs'            => $this->specsFromDescription((string) ($item['raw_description'] ?? '')),
            ]);
            return Product::find($id)->toArray();
        }
        throw new \RuntimeException('上游未找到该商品，可能已下架');
    }

    /**
     * 有二级分组的一级分组不能直接挂商品，必须选到具体的二级分组。
     */
    public function assertAssignableGroup(int $groupId): void
    {
        if ($groupId <= 0) {
            return;
        }
        $group = ProductGroup::find($groupId);
        if (!$group) {
            throw new \RuntimeException('商品分组不存在');
        }
        if (ProductGroup::where('parent_id', $groupId)->count() > 0) {
            $name = trim((string) ($group['local_name'] ?? '')) ?: (string) ($group['name'] ?? '');
            throw new \RuntimeException('「' . $name . '」下还有二级分组，请选择具体的二级分组');
        }
    }

    public function updateProduct(int $id, array $data): array
    {
        $product = Product::find($id);
        if (!$product) {
            throw new \RuntimeException('商品不存在');
        }
        $update = [];
        foreach (['name', 'cat', 'unit', 'price_label', 'specs', 'description', 'flag', 'label', 'badge'] as $k) {
            if (array_key_exists($k, $data)) {
                $update[$k] = (string) $data[$k];
            }
        }
        if (array_key_exists('group_id', $data)) {
            $this->assertAssignableGroup((int) $data['group_id']);
        }
        foreach (['enabled', 'sort', 'group_id', 'price_locked', 'desc_lines', 'show_specs'] as $k) {
            if (array_key_exists($k, $data)) {
                $update[$k] = (int) $data[$k];
            }
        }
        foreach (['markup_value', 'renew_markup_value'] as $k) {
            if (array_key_exists($k, $data)) {
                $update[$k] = number_format((float) $data[$k], 2, '.', '');
            }
        }
        foreach (['markup_type', 'renew_markup_type', 'price_basis'] as $k) {
            if (array_key_exists($k, $data)) {
                $update[$k] = (string) $data[$k];
            }
        }
        if (array_key_exists('price', $data) && '' !== (string) $data['price']) {
            $months = app(BillingService::class)->cycleMonths((string) ($product['upstream_cycle'] ?? 'monthly'));
            $update['price'] = number_format((float) $data['price'], 2, '.', '');
            $update['cycle_price'] = number_format(round((float) $data['price'] * $months, 2), 2, '.', '');
            $update['price_locked'] = 1;
        }
        if (array_key_exists('markup_type', $data) && '' !== (string) $data['markup_type']) {
            $update['price_locked'] = 0;
        }
        if ($update) {
            Product::where('id', $id)->update($update);
        }
        $fresh    = Product::find($id)->toArray();
        $supplier = Supplier::find((int) $fresh['supplier_id']);
        $supplier = $supplier ? $supplier->toArray() : [];
        $group    = (int) $fresh['group_id'] > 0 ? ProductGroup::find((int) $fresh['group_id'])?->toArray() : null;
        if ((int) $fresh['price_locked'] !== 1 && (isset($update['markup_type']) || isset($update['markup_value']))) {
            $this->recalcProduct($fresh, $supplier, $group);
        }
        return Product::find($id)->toArray();
    }

    /**
     * 批量上架/下架、批量加价、批量归组。
     *
     * @param int[] $ids
     */
    public function batch(array $ids, array $data): int
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return 0;
        }
        $update = [];
        if (array_key_exists('enabled', $data)) {
            $update['enabled'] = (int) $data['enabled'];
        }
        if (array_key_exists('group_id', $data)) {
            $this->assertAssignableGroup((int) $data['group_id']);
            $update['group_id'] = (int) $data['group_id'];
        }
        if (array_key_exists('markup_type', $data) && '' !== (string) $data['markup_type']) {
            $update['markup_type']  = (string) $data['markup_type'];
            $update['markup_value'] = number_format((float) ($data['markup_value'] ?? 0), 2, '.', '');
            $update['price_locked'] = 0;
        }
        if (array_key_exists('desc_lines', $data) && '' !== (string) $data['desc_lines']) {
            $update['desc_lines'] = max(1, min(12, (int) $data['desc_lines']));
        }
        if (array_key_exists('show_specs', $data) && '' !== (string) $data['show_specs']) {
            $update['show_specs'] = (int) $data['show_specs'] ? 1 : 0;
        }
        if (array_key_exists('cat', $data) && '' !== (string) $data['cat']) {
            $update['cat'] = (string) $data['cat'];
        }
        if (!empty($data['name_prefix'])) {
            foreach ($ids as $id) {
                $name = (string) Product::where('id', $id)->value('name');
                if ('' !== $name && 0 !== strpos($name, (string) $data['name_prefix'])) {
                    Product::where('id', $id)->update(['name' => (string) $data['name_prefix'] . $name]);
                }
            }
        }
        if ($update) {
            Product::whereIn('id', $ids)->update($update);
        }
        if (isset($update['markup_type'])) {
            foreach ($ids as $id) {
                $p = Product::find($id);
                if (!$p) {
                    continue;
                }
                $pArr     = $p->toArray();
                $supplier = Supplier::find((int) $pArr['supplier_id']);
                $supplier = $supplier ? $supplier->toArray() : [];
                $group    = (int) $pArr['group_id'] > 0 ? ProductGroup::find((int) $pArr['group_id'])?->toArray() : null;
                $this->recalcProduct($pArr, $supplier, $group);
            }
        }
        return count($ids);
    }

    /**
     * 给分组树补充商品数量。
     */
    public function groupsWithCounts(?int $supplierId = null): array
    {
        $query = ProductGroup::order('sort', 'asc')->order('id', 'asc');
        if (null !== $supplierId) {
            $query->where(function ($q) use ($supplierId) {
                $q->where('supplier_id', $supplierId)->whereOr('supplier_id', 0);
            });
        }
        $groups = $query->select()->toArray();
        $counts = Db::name('products')->field('group_id, COUNT(*) AS total')->group('group_id')->select()->toArray();
        $map    = [];
        foreach ($counts as $c) {
            $map[(int) $c['group_id']] = (int) $c['total'];
        }
        foreach ($groups as &$g) {
            $g['product_count'] = $map[(int) $g['id']] ?? 0;
        }
        return $groups;
    }
}
