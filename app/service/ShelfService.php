<?php
declare(strict_types=1);

namespace app\service;

use app\model\Product;
use app\model\ProductGroup;
use think\facade\Cache;

/**
 * 商品上架：先从上游拉取目录（只读，不落库），用户勾选后再导入本地。
 */
class ShelfService
{
    private const TTL = 900;

    public function __construct(
        private ProductSyncService $sync,
        private MarkupService $markup
    ) {
    }

    private function cacheKey(int $supplierId): string
    {
        return 'shelf_pull_' . $supplierId;
    }

    private function scrapeKey(int $supplierId): string
    {
        return 'shelf_scrape_groups_' . $supplierId;
    }

    /**
     * 读取购物车页面分组名称（缓存 6 小时）。
     *
     * @return array{first:array<int,string>,second:array<int,array{fid:int,name:string}>,names:array<int,string>,children:array,at:int,requests:int}|null
     */
    public function scrapedGroups(array $supplier, bool $fresh = false): ?array
    {
        $sid = (int) ($supplier['id'] ?? 0);
        if ($sid <= 0) {
            return null;
        }
        if (!$fresh) {
            $cached = Cache::get($this->scrapeKey($sid));
            if (is_array($cached)) {
                return $cached;
            }
        }
        try {
            $data = app(CartScraperService::class)->scrapeGroups((string) ($supplier['api'] ?? ''));
        } catch (\Throwable $e) {
            return null;
        }
        Cache::set($this->scrapeKey($sid), $data, 6 * 3600);
        return $data;
    }

    /**
     * 供应商手动保存的分组名称映射（gid => 名称）。
     *
     * @return array<string,string>
     */
    public function savedGroupNames(array $supplier): array
    {
        $raw = (string) ($supplier['group_names'] ?? '');
        $arr = json_decode($raw, true);
        if (!is_array($arr) || array_is_list($arr)) {
            // 旧版本保存的是纯名称列表，无法还原 gid，直接忽略。
            return [];
        }
        $out = [];
        foreach ($arr as $gid => $name) {
            $gid  = trim((string) $gid);
            $name = trim((string) $name);
            if ('' === $gid || '' === $name) {
                continue;
            }
            // 统一使用 g{id} 作为键，避免 PHP 把纯数字键转成整数导致错位。
            if (preg_match('/^g?(\d+)$/', $gid, $m)) {
                $out[$m[1]] = $name;
            }
        }
        return $out;
    }

    /**
     * 用保存的名称覆盖目录分组名。
     */
    private function applySavedNames(array $groups, array $names): array
    {
        if (!$names) {
            return $groups;
        }
        foreach ($groups as &$g) {
            $gid = (string) ($g['upstream_group_id'] ?? '');
            if ('' !== $gid && isset($names[$gid])) {
                $g['name'] = (string) $names[$gid];
            }
        }
        unset($g);
        return $groups;
    }

    /**
     * 保存分组名称后同步更新已缓存的目录。
     */
    public function applySavedNamesToCache(int $supplierId, array $names): void
    {
        $cached = Cache::get($this->cacheKey($supplierId));
        if (!is_array($cached)) {
            return;
        }
        $cached['groups'] = $this->applySavedNames((array) ($cached['groups'] ?? []), $names);
        Cache::set($this->cacheKey($supplierId), $cached, self::TTL);
    }

    /**
     * 手动爬取分组：抓取后同步更新已拉取目录里的分组名称。
     *
     * @return array{names:int,requests:int,at:int}
     */
    public function refreshScrapedGroups(array $supplier): array
    {
        $sid  = (int) ($supplier['id'] ?? 0);
        $data = app(CartScraperService::class)->scrapeGroups((string) ($supplier['api'] ?? ''));
        Cache::set($this->scrapeKey($sid), $data, 6 * 3600);

        // 同步更新已缓存的拉取目录，避免还要重新拉一次。
        $cached = Cache::get($this->cacheKey($sid));
        if (is_array($cached)) {
            $cached['groups'] = $this->applyScrapedNames((array) ($cached['groups'] ?? []), $data);
            Cache::set($this->cacheKey($sid), $cached, self::TTL);
        }

        return ['names' => count($data['names'] ?? []), 'requests' => (int) ($data['requests'] ?? 0), 'at' => (int) ($data['at'] ?? time())];
    }

    /**
     * 把抓取到的真实分组名称应用到目录分组上。
     */
    private function applyScrapedNames(array $groups, ?array $scrape): array
    {
        if (!$scrape || empty($scrape['names'])) {
            return $groups;
        }
        foreach ($groups as &$g) {
            $gid = (string) ($g['upstream_group_id'] ?? '');
            if ('' === $gid || !isset($scrape['names'][(int) $gid])) {
                continue;
            }
            $fid               = (int) ($scrape['second'][(int) $gid]['fid'] ?? 0);
            $g['api_name']     = (string) ($g['name'] ?? '');
            $g['name']         = (string) $scrape['names'][(int) $gid];
            $g['parent_fid']   = $fid;
            $g['parent_name']  = (string) ($scrape['first'][$fid] ?? '');
        }
        unset($g);
        return $groups;
    }

    /** 读取已缓存的目录（不发请求）。 */
    public function cached(int $supplierId): ?array
    {
        $row = Cache::get($this->cacheKey($supplierId));
        if (!is_array($row)) {
            return null;
        }
        $row['cached'] = true;
        return $row;
    }

    /**
     * 拉取上游目录（缓存 15 分钟），并标注本地是否已上架。
     *
     * @return array{supplier:int,at:int,cached:bool,groups:array,total:int,on_shelf:int}
     */
    public function pull(array $supplier, bool $fresh = false): array
    {
        $sid = (int) $supplier['id'];
        if (!$fresh) {
            $cached = Cache::get($this->cacheKey($sid));
            if (is_array($cached)) {
                $cached['cached'] = true;
                return $cached;
            }
        }

        $mofang  = new MofangService($supplier);
        $groups  = $mofang->groups();
        $products = $mofang->products()['list'] ?? [];

        $local = Product::where('supplier_id', $sid)->column('upstream_id');
        $localSet = [];
        foreach ($local as $upid) {
            $localSet[(string) $upid] = true;
        }

        $rate = (float) ($supplier['rate'] ?? 1);
        if ($rate <= 0) {
            $rate = 1.0;
        }

        $buckets = [];
        foreach ($groups as $g) {
            $gid = (string) ($g['upstream_group_id'] ?? '');
            $buckets[$gid] = [
                'upstream_group_id' => $gid,
                'name'              => (string) ($g['name'] ?? '未命名分组'),
                'products'          => [],
            ];
        }
        // 财务 API 常只返回「分组 1」这类名称，自动从购物车页面补真实名称。
        $generic = true;
        foreach ($buckets as $bucket) {
            if (!preg_match('/^分组\s*\d+$/u', trim((string) ($bucket['name'] ?? '')))) {
                $generic = false;
                break;
            }
        }
        $scrape = $this->scrapedGroups($supplier, false);
        if (null === $scrape && $generic) {
            $scrape = $this->scrapedGroups($supplier, true);
        }
        if ($scrape) {
            $named = $this->applyScrapedNames(array_values($buckets), $scrape);
            $buckets = [];
            foreach ($named as $row) {
                $buckets[(string) ($row['upstream_group_id'] ?? '')] = $row;
            }
        }

        $ungrouped = ['upstream_group_id' => '', 'name' => '未分组', 'products' => []];

        // 上游购物车页面能看到的商品视为「上游已上架」，其余为隐藏/下架。
        $visibleIds = is_array($scrape['visible_ids'] ?? null) && $scrape['visible_ids'] ? $scrape['visible_ids'] : null;

        $onShelf = 0;
        foreach ($products as $p) {
            $gid  = (string) ($p['upstream_group_id'] ?? '');
            $cost = (float) ($p['cost'] ?? 0);
            $item = [
                'upstream_id'      => (string) $p['upstream_id'],
                'name'             => (string) $p['name'],
                'cost'             => $cost,
                'cost_local'       => round($cost * $rate, 2),
                'cycle'            => (string) ($p['cycle'] ?? 'monthly'),
                'cycle_label'      => (string) ($p['cycle_label'] ?? ''),
                'stock'            => (int) ($p['stock'] ?? -1),
                'on_shelf'         => isset($localSet[(string) $p['upstream_id']]),
                'upstream_visible' => null === $visibleIds ? null : isset($visibleIds[(int) $p['upstream_id']]),
            ];
            if ($item['on_shelf']) {
                $onShelf++;
            }
            if ('' !== $gid && isset($buckets[$gid])) {
                $buckets[$gid]['products'][] = $item;
            } else {
                $ungrouped['products'][] = $item;
            }
        }

        // 不同站点/主题下 API 的 gid 与购物车 gid 未必一致，
        // 对仍显示「分组 N」的分组按商品 pid 重叠度反查名称。
        if ($scrape) {
            $buckets = $this->applyScrapedByOverlap($buckets, $scrape);
        }

        // 手动保存的分组名称优先级最高，用于上游隐藏或抓取失败的站点。
        $savedNames = $this->savedGroupNames($supplier);
        if ($savedNames) {
            $named = $this->applySavedNames(array_values($buckets), $savedNames);
            $buckets = [];
            foreach ($named as $row) {
                $buckets[(string) ($row['upstream_group_id'] ?? '')] = $row;
            }
        }

        $namedGroups = array_values(array_filter($buckets, static fn ($g) => !empty($g['products'])));
        $unnamed     = [];
        foreach ($namedGroups as $g) {
            if (preg_match('/^分组\s*\d+$/u', trim((string) ($g['name'] ?? '')))) {
                $unnamed[] = (string) ($g['upstream_group_id'] ?? '');
            }
        }

        $out = [
            'supplier'       => $sid,
            'at'             => time(),
            'cached'         => false,
            'groups'         => $namedGroups,
            'ungrouped'      => $ungrouped['products'] ? [$ungrouped] : [],
            'total'          => count($products),
            'on_shelf'       => $onShelf,
            'unnamed_groups' => $unnamed,
            'scrape_failed'  => null === $scrape && $unnamed,
        ];

        Cache::set($this->cacheKey($sid), $out, self::TTL);
        return $out;
    }

    /**
     * 用商品 pid 重叠度把购物车分组名称映射到 API 分组（兼容 gid 命名空间不一致的站点）。
     */
    private function applyScrapedByOverlap(array $buckets, array $scrape): array
    {
        $visible = $scrape['visible'] ?? [];
        $names   = $scrape['names'] ?? [];
        $second  = $scrape['second'] ?? [];
        $first   = $scrape['first'] ?? [];
        if (!$visible || !$names) {
            return $buckets;
        }

        $pidToGid = [];
        foreach ($visible as $sgid => $pids) {
            if (!is_array($pids)) {
                continue;
            }
            foreach ($pids as $pid) {
                $pidToGid[(int) $pid] = (int) $sgid;
            }
        }
        if (!$pidToGid) {
            return $buckets;
        }

        foreach ($buckets as &$g) {
            if (!preg_match('/^分组\s*\d+$/u', trim((string) ($g['name'] ?? '')))) {
                continue;
            }
            $scores = [];
            foreach ((array) ($g['products'] ?? []) as $p) {
                $pid = (int) ($p['upstream_id'] ?? 0);
                if ($pid > 0 && isset($pidToGid[$pid])) {
                    $sgid = $pidToGid[$pid];
                    $scores[$sgid] = ($scores[$sgid] ?? 0) + 1;
                }
            }
            if (!$scores) {
                continue;
            }
            arsort($scores);
            $bestGid = (int) array_key_first($scores);
            if ($bestGid <= 0 || !isset($names[$bestGid])) {
                continue;
            }
            $fid = (int) ($second[$bestGid]['fid'] ?? 0);
            $g['api_name']    = (string) ($g['name'] ?? '');
            $g['name']        = (string) $names[$bestGid];
            $g['parent_fid']  = $fid;
            $g['parent_name'] = (string) ($first[$fid] ?? '');
            $g['name_matched_by'] = 'product';
        }
        unset($g);
        return $buckets;
    }

    /**
     * 上架选中商品。
     *
     * @param array<int,string> $upstreamIds
     * @param array<string,string> $groupNames 上游分组 ID => 本地分组名称（可改名）
     * @param array<string,string> $groupCats 上游分组 ID => 分类
     * @return array{added:int,updated:int,groups:int}
     */
    public function publish(array $supplier, array $upstreamIds, array $groupIds, array $groupNames, string $markupType, float $markupValue): array
    {
        $upstreamIds = array_values(array_unique(array_filter(array_map('strval', $upstreamIds))));
        if (!$upstreamIds) {
            throw new \RuntimeException('请先勾选要上架的商品。');
        }

        $catalog = $this->pull($supplier);
        $byId    = [];
        foreach (array_merge($catalog['groups'], $catalog['ungrouped'] ?? []) as $g) {
            foreach ($g['products'] as $p) {
                $byId[(string) $p['upstream_id']] = ['product' => $p, 'group' => $g];
            }
        }

        $picked   = [];
        $groupMap = [];
        $usedGroups = [];
        foreach ($upstreamIds as $upid) {
            if (!isset($byId[$upid])) {
                continue;
            }
            $picked[] = $upid;
            $gid = (string) $byId[$upid]['group']['upstream_group_id'];
            if ('' !== $gid) {
                $usedGroups[$gid] = (string) $byId[$upid]['group']['name'];
            }
        }

        // 归组：优先用用户选择的现有分组，其次复用同上游分组，最后新建
        foreach ($usedGroups as $gid => $defaultName) {
            $pickedGroup = (int) ($groupIds[$gid] ?? 0);
            if ($pickedGroup > 0) {
                $exists = ProductGroup::find($pickedGroup);
                if ($exists) {
                    if (ProductGroup::where('parent_id', $pickedGroup)->count() > 0) {
                        $name = trim((string) ($exists['local_name'] ?? '')) ?: (string) ($exists['name'] ?? '');
                        throw new \RuntimeException('「' . $name . '」下还有二级分组，请选择具体的二级分组再上架');
                    }
                    $groupMap[$gid] = $pickedGroup;
                    continue;
                }
            }

            $local = ProductGroup::where('supplier_id', (int) $supplier['id'])
                ->where('upstream_group_id', $gid)
                ->find();
            if ($local) {
                $groupMap[$gid] = (int) $local['id'];
                continue;
            }
            $userName = trim((string) ($groupNames[$gid] ?? ''));
            $name     = '' !== $userName ? $userName : $defaultName;
            $parentId = 0;

            // 有购物车分组结构时，按「一级 / 二级」建立本地两级分组。
            $scrape = $this->scrapedGroups($supplier);
            if ($scrape && isset($scrape['second'][(int) $gid])) {
                $fid        = (int) ($scrape['second'][(int) $gid]['fid'] ?? 0);
                $parentName = trim((string) ($scrape['first'][$fid] ?? ''));
                $childName  = trim((string) ($scrape['second'][(int) $gid]['name'] ?? ''));
                if ('' !== $parentName) {
                    $parentKey = 'f' . $fid;
                    $parent    = ProductGroup::where('supplier_id', (int) $supplier['id'])
                        ->where('upstream_group_id', $parentKey)
                        ->find();
                    if (!$parent) {
                        $parent = ProductGroup::create([
                            'supplier_id'       => (int) $supplier['id'],
                            'upstream_group_id' => $parentKey,
                            'name'              => $parentName,
                            'local_name'        => $parentName,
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
                    }
                    $parentId = (int) $parent['id'];
                    // 抓取到的二级名称只在用户未手动填写时使用。
                    if ('' !== $childName && '' === $userName) {
                        $name = $childName;
                    }
                }
            }

            $row  = ProductGroup::create([
                'supplier_id'       => (int) $supplier['id'],
                'upstream_group_id' => $gid,
                'name'              => $defaultName,
                'local_name'        => $name,
                'cat'               => 'ecs',
                'parent_id'         => $parentId,
                'sort'              => 0,
                'enabled'           => 1,
                'is_custom'         => 0,
                'markup_type'       => '',
                'markup_value'      => 0,
                'renew_markup_type' => '',
                'renew_markup_value'=> 0,
                'created_at'        => date('Y-m-d H:i:s'),
            ]);
            $groupMap[$gid] = (int) $row['id'];
        }

        // 只把选中的商品交给导入器
        $payloads = [];
        $all      = [];
        try {
            $all = (new MofangService($supplier))->products()['list'] ?? [];
        } catch (\Throwable $e) {
            $all = [];
        }
        foreach ($all as $p) {
            if (in_array((string) $p['upstream_id'], $picked, true)) {
                $payloads[] = $p;
            }
        }
        // API 不可用时，退回到已拉取目录里的商品数据（含页面抓取结果）。
        if (!$payloads) {
            foreach (array_merge($catalog['groups'] ?? [], $catalog['ungrouped'] ?? []) as $grp) {
                foreach ($grp['products'] as $item) {
                    if (!in_array((string) ($item['upstream_id'] ?? ''), $picked, true)) {
                        continue;
                    }
                    $payloads[] = [
                        'upstream_id'         => (string) $item['upstream_id'],
                        'upstream_group_id'   => (string) ($grp['upstream_group_id'] ?? ''),
                        'name'                => (string) ($item['name'] ?? ''),
                        'description'         => (string) ($item['description'] ?? ''),
                        'raw_description'     => (string) ($item['raw_description'] ?? ''),
                        'cost'                => (float) ($item['cost'] ?? 0),
                        'sale_price'          => 0,
                        'cycle'               => (string) ($item['cycle'] ?? 'monthly'),
                        'cycle_label'         => (string) ($item['cycle_label'] ?? ''),
                        'pay_type'            => '',
                        'stock'               => (int) ($item['stock'] ?? -1),
                        'stock_control'       => 0,
                        'module'              => '',
                        'mode'                => '',
                        'prices'              => [(string) ($item['cycle'] ?? 'monthly') => (float) ($item['cost'] ?? 0)],
                        'raw'                 => (array) ($item['raw'] ?? []),
                    ];
                }
            }
        }

        $res = $this->sync->importProducts(
            $supplier,
            $payloads,
            $groupMap,
            ['markup_type' => 'fixed' === $markupType ? 'fixed' : 'percent', 'markup_value' => $markupValue],
            true
        );

        // 更新缓存里的「已上架」标记，避免整份目录重新拉取。
        $key    = $this->cacheKey((int) $supplier['id']);
        $cached = Cache::get($key);
        if (is_array($cached)) {
            $pickedMap = array_fill_keys($picked, true);
            $onShelf   = 0;
            foreach (array_merge($cached['groups'] ?? [], $cached['ungrouped'] ?? []) as &$grp) {
                foreach ($grp['products'] as &$item) {
                    if (isset($pickedMap[(string) $item['upstream_id']])) {
                        $item['on_shelf'] = true;
                    }
                    if (!empty($item['on_shelf'])) {
                        $onShelf++;
                    }
                }
                unset($item);
            }
            unset($grp);
            $cached['on_shelf'] = $onShelf;
            Cache::set($key, $cached, self::TTL);
        }

        return ['added' => $res['added'], 'updated' => $res['updated'], 'groups' => count($groupMap)];
    }
}
