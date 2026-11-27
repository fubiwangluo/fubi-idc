<?php
declare(strict_types=1);

namespace app\service;

use app\model\Article;
use app\model\Product;
use app\model\ProductGroup;

/**
 * 商品、文档与站点导航等公开数据。
 */
class CatalogService
{
    public function categories(): array
    {
        return [
            'ecs'      => '云服务器',
            'physical' => '物理机',
            'cdn'      => 'CDN',
            'kvm'      => '挂机宝',
        ];
    }

    public function shortCategories(): array
    {
        return $this->categories();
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

    public function cycleMonths(string $cycle): int
    {
        $c = $this->cycles();
        return isset($c[$cycle]) ? (int) $c[$cycle][1] : 1;
    }

    public function cycleName(string $cycle): string
    {
        $c = $this->cycles();
        return isset($c[$cycle]) ? $c[$cycle][0] : $cycle;
    }

    public function statusLabel(string $status): string
    {
        $map = [
            'unpaid'     => '待支付',
            'paid'       => '已支付',
            'cancelled'  => '已取消',
            'refunded'   => '已退款',
            'approved'   => '已通过',
            'rejected'   => '已驳回',
            'processing' => '处理中',
            'resolved'   => '已解决',
            'closed'     => '已关闭',
            'new'        => '待处理',
            'pending'    => '待开通',
            'active'     => '已开通',
            'suspended'  => '已暂停',
            'terminated' => '已删除',
        ];
        return $map[$status] ?? $status;
    }

    /**
     * 把逗号分隔的规格转换成「标签 => 值」行。
     */
    public function specRows(array $specs): array
    {
        $rows  = [];
        $extra = [];

        foreach ($specs as $raw) {
            $s = trim((string) $raw);
            if ('' === $s) {
                continue;
            }

            if (preg_match('/防御|ddos/i', $s)) {
                $label = '防御能力';
            } elseif (preg_match('/ssd|hdd|硬盘|磁盘/i', $s)) {
                $label = '系统硬盘';
            } elseif (preg_match('/(带宽|mbps|大带宽|\d+\s*M\b)/iu', $s)) {
                $label = '带宽配置';
            } elseif (preg_match('/核/u', $s)) {
                $label = '核心配置';
            } elseif (preg_match('/\bE[3-7]\b|epyc|至强|处理器|cpu/i', $s)) {
                $label = '处理器';
            } elseif (preg_match('/^\s*\d+(\.\d+)?\s*G(B)?(\s|$)/i', $s)) {
                $label = '内存配置';
            } elseif (preg_match('/ip/i', $s)) {
                $label = 'IP 地址';
            } elseif (preg_match('/线路|独享|优化|bgp|cn2/i', $s)) {
                $label = '网络线路';
            } else {
                $label = '';
            }

            if ('' === $label) {
                $extra[] = $s;
                continue;
            }
            $rows[$label][] = $s;
        }

        $out = [];
        foreach ($rows as $label => $values) {
            $out[] = ['label' => $label, 'value' => implode(' / ', array_unique($values))];
        }
        if ($extra) {
            $out[] = ['label' => '产品特性', 'value' => implode(' · ', array_unique($extra))];
        }
        return $out;
    }

    /**
     * 按本地商品分组聚合已上架商品。
     *
     * @param int  $limitPerGroup 每组最多展示数量，0 表示不限
     * @param bool $includeDisabledGroups 商品详情直链时允许显示已停用分组
     * @return array<int,array{key:string,id:int,name:string,cat:string,sort:int,products:array}>
     */
    public function groupedProducts(int $limitPerGroup = 0, bool $includeDisabledGroups = false): array
    {
        $products = Product::where('enabled', 1)
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        $groupQuery = ProductGroup::order('sort', 'asc')->order('id', 'asc');
        if (!$includeDisabledGroups) {
            $groupQuery->where('enabled', 1);
        }
        $groupRows = $groupQuery->select()->toArray();
        $groupMap  = [];
        foreach ($groupRows as $g) {
            $groupMap[(int) $g['id']] = $g;
        }

        $buckets = [];
        foreach ($products as $p) {
            $gid = (int) ($p['group_id'] ?? 0);
            if ($gid > 0) {
                if (!isset($groupMap[$gid])) {
                    continue;
                }
                $g    = $groupMap[$gid];
                $key  = 'g' . $gid;
                $name = trim((string) $g['local_name']) ?: (string) $g['name'];
                $cat  = (string) ($g['cat'] ?: 'ecs');
                $sort = (int) $g['sort'];
            } else {
                $gid  = 0;
                $key  = 'other';
                $name = '其他商品';
                $cat  = '';
                $sort = 99999;
            }
            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'key'      => $key,
                    'id'       => $gid,
                    'name'     => $name,
                    'cat'      => $cat,
                    'sort'     => $sort,
                    'products' => [],
                ];
            }
            if ($limitPerGroup <= 0 || count($buckets[$key]['products']) < $limitPerGroup) {
                $p['group_key']  = $key;
                $p['group_name'] = $name;
                $buckets[$key]['products'][] = $p;
            }
        }

        $list = array_values($buckets);
        usort($list, static fn ($a, $b) => $a['sort'] <=> $b['sort'] ?: strcmp($a['key'], $b['key']));
        return $list;
    }

    /**
     * 产品页数据：在售商品与分组。
     *
     * @return array{products:array,product_groups:array}
     */
    public function productCatalog(): array
    {
        return [
            'products'       => Product::where('enabled', 1)->order('sort', 'asc')->order('id', 'asc')->select()->toArray(),
            'product_groups' => $this->groupedProductsTree(),
        ];
    }

    /**
     * 两级分组树：一级分组 -> 二级分组 -> 商品。
     *
     * 没有二级分组时，一级分组直接挂商品；父级被停用/删除的子分组会提升为一级，
     * 未分组或分组已失效的商品统一归到「其他商品」。
     *
     * @return array<int,array>
     */
    public function groupedProductsTree(): array
    {
        $products = Product::where('enabled', 1)
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();
        $groups = ProductGroup::where('enabled', 1)
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        $byId = [];
        foreach ($groups as $g) {
            $byId[(int) $g['id']] = $g;
        }
        $prodByGroup = [];
        foreach ($products as $p) {
            $prodByGroup[(int) ($p['group_id'] ?? 0)][] = $p;
        }

        $childrenMap = [];
        foreach ($groups as $g) {
            $pid = (int) $g['parent_id'];
            if ($pid > 0 && isset($byId[$pid])) {
                $childrenMap[$pid][] = $g;
            }
        }

        $out = [];
        foreach ($groups as $g) {
            $pid = (int) $g['parent_id'];
            // 只处理一级分组；父级失效的子分组会走下面的「提升为一级」逻辑。
            if ($pid > 0 && isset($byId[$pid])) {
                continue;
            }
            $gid  = (int) $g['id'];
            $node = $this->groupNode($g);
            $node['products'] = $prodByGroup[$gid] ?? [];
            foreach ($node['products'] as &$p) {
                $p['group_name'] = $node['name'];
            }
            unset($p);

            $node['children'] = [];
            $all = $node['products'];
            foreach ($childrenMap[$gid] ?? [] as $child) {
                $cid     = (int) $child['id'];
                $cnode   = $this->groupNode($child);
                $cnode['products'] = $prodByGroup[$cid] ?? [];
                foreach ($cnode['products'] as &$cp) {
                    $cp['group_name'] = $cnode['name'];
                }
                unset($cp);
                $node['children'][] = $cnode;
                $all = array_merge($all, $cnode['products']);
            }
            $node['all_products'] = $all;
            $out[] = $node;
        }

        // 未分组 / 分组已停用的商品。
        $other = $prodByGroup[0] ?? [];
        foreach ($prodByGroup as $gid => $rows) {
            if ($gid > 0 && !isset($byId[$gid])) {
                $other = array_merge($other, $rows);
            }
        }
        if ($other) {
            foreach ($other as &$op) {
                $op['group_name'] = $op['group_name'] ?? '其他商品';
            }
            unset($op);
            $out[] = [
                'key'          => 'other',
                'id'           => 0,
                'name'         => '其他商品',
                'description'  => '',
                'cat'          => '',
                'sort'         => 99999,
                'products'     => $other,
                'children'     => [],
                'all_products' => $other,
            ];
        }

        usort($out, static fn ($a, $b) => $a['sort'] <=> $b['sort'] ?: strcmp((string) $a['key'], (string) $b['key']));
        return $out;
    }

    /**
     * @return array{key:string,id:int,name:string,description:string,cat:string,sort:int}
     */
    private function groupNode(array $g): array
    {
        $name = trim((string) ($g['local_name'] ?? '')) ?: (string) ($g['name'] ?? '');
        return [
            'key'         => 'g' . (int) $g['id'],
            'id'          => (int) $g['id'],
            'name'        => $name,
            'description' => (string) ($g['description'] ?? ''),
            'cat'         => (string) (($g['cat'] ?? '') ?: 'ecs'),
            'sort'        => (int) ($g['sort'] ?? 0),
        ];
    }

    /**
     * 全站商品搜索（跨分组），按名称与描述匹配。
     *
     * @return array<int,array>
     */
    public function searchProducts(string $q, int $limit = 120): array
    {
        $q = trim($q);
        if ('' === $q) {
            return [];
        }
        $like = '%' . $q . '%';
        $rows = Product::alias('p')
            ->field('p.*, g.local_name AS group_name')
            ->leftJoin('product_groups g', 'g.id = p.group_id')
            ->where('p.enabled', 1)
            ->where(function ($query) use ($like) {
                $query->where('p.name', 'like', $like)->whereOr('p.description', 'like', $like);
            })
            ->order('p.sort', 'asc')
            ->order('p.id', 'asc')
            ->limit($limit)
            ->select()
            ->toArray();
        foreach ($rows as &$row) {
            $row['group_name'] = (string) ( $row['group_name'] ?? '' ) ?: '未分组';
        }
        return $rows;
    }

}
