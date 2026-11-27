<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Session;

/**
 * 购物车（会话存储）。
 *
 * 每行记录商品、周期、配置项、主机信息与报价快照，结算时按行生成订单项。
 */
class CartService
{
    private const KEY = 'fubi_cart';

    /**
     * @param array $item product_id/cycle/qty/config_options/custom_fields/host/password/amount/price/months/name
     */
    public function add(array $item): string
    {
        $productId = (int) ($item['product_id'] ?? 0);
        if ($productId <= 0) {
            throw new \RuntimeException('商品不存在');
        }
        $config = $this->normalizeMap($item['config_options'] ?? []);
        $custom = $this->normalizeMap($item['custom_fields'] ?? []);

        $row = [
            'key'            => $this->key($productId, (string) ($item['cycle'] ?? ''), $config, (string) ($item['host'] ?? '')),
            'product_id'     => $productId,
            'name'           => (string) ($item['name'] ?? ''),
            'cycle'          => (string) ($item['cycle'] ?? 'monthly'),
            'months'         => max(1, (int) ($item['months'] ?? 1)),
            'qty'            => max(1, min(20, (int) ($item['qty'] ?? 1))),
            'price'          => number_format((float) ($item['price'] ?? 0), 2, '.', ''),
            'unit_total'     => number_format((float) ($item['unit_total'] ?? 0), 2, '.', ''),
            'config_options' => $config,
            'config_summary' => $this->normalizeSummary($item['config_summary'] ?? []),
            'custom_fields'  => $custom,
            'host'           => (string) ($item['host'] ?? ''),
            'password'       => (string) ($item['password'] ?? ''),
            'source'         => (string) ($item['source'] ?? ''),
            'added_at'       => date('Y-m-d H:i:s'),
        ];

        $cart = $this->all();
        if (isset($cart[$row['key']])) {
            $cart[$row['key']]['qty'] = min(20, (int) $cart[$row['key']]['qty'] + $row['qty']);
            $cart[$row['key']]['added_at'] = $row['added_at'];
        } else {
            $cart[$row['key']] = $row;
        }
        Session::set(self::KEY, $cart);
        return $row['key'];
    }

    /**
     * @return array<string,array>
     */
    public function all(): array
    {
        $cart = Session::get(self::KEY, []);
        return is_array($cart) ? $cart : [];
    }

    public function count(): int
    {
        $n = 0;
        foreach ($this->all() as $row) {
            $n += max(1, (int) ($row['qty'] ?? 1));
        }
        return $n;
    }

    public function total(): string
    {
        $total = 0.0;
        foreach ($this->all() as $row) {
            $total += (float) ($row['unit_total'] ?? 0) * max(1, (int) ($row['qty'] ?? 1));
        }
        return number_format($total, 2, '.', '');
    }

    public function updateQty(string $key, int $qty): void
    {
        $cart = $this->all();
        if (!isset($cart[$key])) {
            return;
        }
        $qty = max(1, min(20, $qty));
        $cart[$key]['qty'] = $qty;
        Session::set(self::KEY, $cart);
    }

    public function remove(string $key): void
    {
        $cart = $this->all();
        unset($cart[$key]);
        Session::set(self::KEY, $cart);
    }

    public function clear(): void
    {
        Session::delete(self::KEY);
    }

    /**
     * 转成下单用的 items 结构。
     *
     * @return array<int,array>
     */
    public function toOrderItems(): array
    {
        $items = [];
        foreach ($this->all() as $row) {
            $qty   = max(1, (int) ($row['qty'] ?? 1));
            $total = (float) ($row['unit_total'] ?? 0) * $qty;
            $items[] = [
                'product_id'     => (int) $row['product_id'],
                'name'           => (string) $row['name'],
                'cycle'          => (string) $row['cycle'],
                'months'         => (int) $row['months'],
                'qty'            => $qty,
                'price'          => (string) $row['price'],
                'amount'         => number_format($total, 2, '.', ''),
                'renew_amount'   => number_format($total, 2, '.', ''),
                'config_options' => $row['config_options'],
                'custom_fields'  => $row['custom_fields'],
                'host'           => $row['host'],
                'password'       => $row['password'],
            ];
        }
        return $items;
    }

    private function key(int $productId, string $cycle, array $config, string $host): string
    {
        return substr(md5($productId . '|' . $cycle . '|' . json_encode($config) . '|' . $host), 0, 16);
    }

    private function normalizeMap($value): array
    {
        if (!is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $k => $v) {
            if (is_scalar($v)) {
                $out[(string) $k] = (string) $v;
            }
        }
        ksort($out);
        return $out;
    }

    /**
     * @return array<int,array{label:string,value:string}>
     */
    private function normalizeSummary($value): array
    {
        if (!is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            $val   = trim((string) ($row['value'] ?? ''));
            if ('' === $label && '' === $val) {
                continue;
            }
            $out[] = ['label' => $label, 'value' => $val];
        }
        return $out;
    }
}
