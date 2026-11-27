<?php
declare(strict_types=1);

namespace app\service\payment;

/**
 * 易支付（通用聚合支付）。
 *
 * 提交：{api}/submit.php
 * 回调：以 pid、trade_no、out_trade_no、type、money、trade_status、sign、sign_type 为准。
 * 签名：除 sign、sign_type 外按参数名 ASCII 升序拼接 k=v&... 末尾直接接 key，MD5 后小写。
 */
class EpayGateway
{
    public function __construct(private array $config)
    {
    }

    public function enabled(): bool
    {
        return !empty($this->config['enabled'])
            && '' !== (string) ($this->config['api'] ?? '')
            && '' !== (string) ($this->config['pid'] ?? '')
            && '' !== (string) ($this->config['key'] ?? '');
    }

    public function types(): array
    {
        $raw = (string) ($this->config['types'] ?? 'alipay,wxpay');
        $map = ['alipay' => '支付宝', 'wxpay' => '微信支付', 'qqpay' => 'QQ 钱包', 'usdt' => 'USDT'];
        $out = [];
        foreach (explode(',', $raw) as $t) {
            $t = trim($t);
            if (isset($map[$t])) {
                $out[$t] = $map[$t];
            }
        }
        return $out ?: ['alipay' => '支付宝'];
    }

    /**
     * 生成跳转支付地址。
     */
    public function payUrl(string $outTradeNo, float $amount, string $type, string $name, string $notifyUrl, string $returnUrl): string
    {
        $params = [
            'pid'          => (string) $this->config['pid'],
            'type'         => $type,
            'out_trade_no' => $outTradeNo,
            'notify_url'   => $notifyUrl,
            'return_url'   => $returnUrl,
            'name'         => mb_substr($name, 0, 60),
            'money'        => number_format($amount, 2, '.', ''),
        ];
        $params['sign']      = $this->sign($params);
        $params['sign_type'] = 'MD5';

        $api = rtrim((string) $this->config['api'], '/');
        if (!preg_match('#/submit\.php$#', $api)) {
            $api .= '/submit.php';
        }
        return $api . '?' . http_build_query($params);
    }

    public function verify(array $post): bool
    {
        $sign = (string) ($post['sign'] ?? '');
        if ('' === $sign) {
            return false;
        }
        unset($post['sign'], $post['sign_type']);
        return hash_equals($this->sign($post), strtolower($sign));
    }

    private function sign(array $params): string
    {
        unset($params['sign'], $params['sign_type']);
        ksort($params);
        $pairs = [];
        foreach ($params as $k => $v) {
            if (is_array($v) || '' === (string) $v) {
                continue;
            }
            $pairs[] = $k . '=' . $v;
        }
        return md5(implode('&', $pairs) . (string) $this->config['key']);
    }
}
