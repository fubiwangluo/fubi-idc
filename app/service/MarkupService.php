<?php
declare(strict_types=1);

namespace app\service;

/**
 * 上游成本到本地售价的加价规则。
 *
 * 优先级：商品 > 分组 > 供应商。
 * 加价方式：
 * - percent：售价 = 成本 * (1 + value / 100)
 * - fixed：售价 = 成本 + value
 */
class MarkupService
{
    public function monthlyCost(float $cyclePrice, int $months): float
    {
        $months = max(1, $months);
        return $cyclePrice / $months;
    }

    public function apply(float $base, string $type, float $value): float
    {
        if ($base <= 0) {
            return 0.0;
        }
        if ('fixed' === $type) {
            return max(0.0, $base + $value);
        }
        return max(0.0, $base * (1 + $value / 100));
    }

    /**
     * 解析生效的加价规则。
     *
     * @return array{type:string,value:float}
     */
    public function resolve(array $product, array $supplier, ?array $group = null, bool $renew = false): array
    {
        $pType  = $renew ? (string) ($product['renew_markup_type'] ?? '') : (string) ($product['markup_type'] ?? '');
        $pValue = $renew ? (float) ($product['renew_markup_value'] ?? 0) : (float) ($product['markup_value'] ?? 0);
        if ('' !== $pType) {
            return ['type' => $pType, 'value' => $pValue];
        }

        $gType  = $renew ? (string) ($group['renew_markup_type'] ?? '') : (string) ($group['markup_type'] ?? '');
        $gValue = $renew ? (float) ($group['renew_markup_value'] ?? 0) : (float) ($group['markup_value'] ?? 0);
        if ($group && '' !== $gType) {
            return ['type' => $gType, 'value' => $gValue];
        }

        $sType  = $renew ? (string) ($supplier['renew_markup_type'] ?? 'percent') : (string) ($supplier['markup_type'] ?? 'percent');
        $sValue = $renew ? (float) ($supplier['renew_markup_value'] ?? 0) : (float) ($supplier['markup_value'] ?? 0);
        if ('' === $sType) {
            $sType = 'percent';
        }
        return ['type' => $sType, 'value' => $sValue];
    }

    /**
     * 计算本地月售价与周期总价。
     *
     * 月价按 2 位小数展示，周期总价按未四舍五入的月价计算，
     * 避免“月价 × 周期”产生几毛钱误差。
     *
     * @return array{monthly:string,total:string}
     */
    public function quote(
        float $upstreamCyclePrice,
        int $months,
        array $product,
        array $supplier,
        ?array $group = null,
        bool $renew = false
    ): array {
        $months = max(1, $months);
        $rate   = (float) ($supplier['rate'] ?? 1);
        if ($rate <= 0) {
            $rate = 1.0;
        }
        $base   = $this->monthlyCost($upstreamCyclePrice, $months) * $rate;
        $rule   = $this->resolve($product, $supplier, $group, $renew);
        $raw    = $this->apply($base, $rule['type'], $rule['value']);

        $monthly = round($raw, 2);
        $total   = round($raw * $months, 2);
        if ($raw > 0 && $monthly < 0.01) {
            $monthly = 0.01;
        }
        if ($raw > 0 && $total < 0.01) {
            $total = 0.01;
        }
        return [
            'monthly' => number_format($monthly, 2, '.', ''),
            'total'   => number_format($total, 2, '.', ''),
        ];
    }

    /**
     * 计算本地月售价。
     */
    public function price(
        float $upstreamCyclePrice,
        int $months,
        array $product,
        array $supplier,
        ?array $group = null,
        bool $renew = false
    ): string {
        return $this->quote($upstreamCyclePrice, $months, $product, $supplier, $group, $renew)['monthly'];
    }

    public function describe(string $type, float $value): string
    {
        return 'fixed' === $type
            ? '固定加价 ¥' . number_format($value, 2)
            : '加价 ' . rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') . '%';
    }
}
