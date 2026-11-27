<?php
declare(strict_types=1);

namespace app\service\payment;

/**
 * 支付宝当面付（alipay.trade.precreate）。
 *
 * 使用应用私钥 RSA2 签名，回调使用支付宝公钥验签。
 */
class AlipayF2FGateway
{
    private const GATEWAY = 'https://openapi.alipay.com/gateway.do';

    public function __construct(private array $config)
    {
    }

    public function enabled(): bool
    {
        return !empty($this->config['enabled'])
            && '' !== (string) ($this->config['app_id'] ?? '')
            && '' !== (string) ($this->config['private_key'] ?? '')
            && '' !== (string) ($this->config['public_key'] ?? '');
    }

    /**
     * 预下单，返回二维码内容。
     *
     * @return array{ok:bool,qr?:string,msg?:string}
     */
    public function precreate(string $outTradeNo, float $amount, string $subject, string $notifyUrl): array
    {
        $biz = [
            'out_trade_no' => $outTradeNo,
            'total_amount' => number_format($amount, 2, '.', ''),
            'subject'      => mb_substr($subject, 0, 120),
            'timeout_express' => '30m',
        ];

        $res = $this->request('alipay.trade.precreate', $biz, $notifyUrl);
        $node = $res['alipay_trade_precreate_response'] ?? [];
        if ('10000' !== (string) ($node['code'] ?? '')) {
            return ['ok' => false, 'msg' => (string) ($node['sub_msg'] ?? ($node['msg'] ?? '支付宝下单失败'))];
        }
        return ['ok' => true, 'qr' => (string) ($node['qr_code'] ?? '')];
    }

    /**
     * 查询交易状态，用于二维码页面轮询。
     *
     * @return array{paid:bool,status:string,trade_no:string,msg:string}
     */
    public function query(string $outTradeNo): array
    {
        $res  = $this->request('alipay.trade.query', ['out_trade_no' => $outTradeNo], '');
        $node = $res['alipay_trade_query_response'] ?? [];
        $status = (string) ($node['trade_status'] ?? '');
        return [
            'paid'     => in_array($status, ['TRADE_SUCCESS', 'TRADE_FINISHED'], true),
            'status'   => $status,
            'trade_no' => (string) ($node['trade_no'] ?? ''),
            'msg'      => (string) ($node['sub_msg'] ?? ($node['msg'] ?? '')),
        ];
    }

    /**
     * 校验异步通知签名与金额。
     */
    public function verifyNotify(array $post, float $expectAmount): bool
    {
        $sign = (string) ($post['sign'] ?? '');
        if ('' === $sign) {
            return false;
        }
        $type = (string) ($post['sign_type'] ?? 'RSA2');
        unset($post['sign'], $post['sign_type']);
        $ok = $this->rsaVerify($this->sortedQuery($post), $sign, $type);
        if (!$ok) {
            return false;
        }
        $status = (string) ($post['trade_status'] ?? '');
        if (!in_array($status, ['TRADE_SUCCESS', 'TRADE_FINISHED'], true)) {
            return false;
        }
        return abs((float) ($post['total_amount'] ?? 0) - $expectAmount) < 0.01;
    }

    /**
     * 通用请求。
     */
    private function request(string $method, array $biz, string $notifyUrl): array
    {
        $params = [
            'app_id'      => (string) $this->config['app_id'],
            'method'      => $method,
            'format'      => 'JSON',
            'charset'     => 'utf-8',
            'sign_type'   => 'RSA2',
            'timestamp'   => date('Y-m-d H:i:s'),
            'version'     => '1.0',
            'biz_content' => json_encode($biz, JSON_UNESCAPED_UNICODE),
        ];
        if ('' !== $notifyUrl) {
            $params['notify_url'] = $notifyUrl;
        }
        $params['sign'] = $this->rsaSign($this->sortedQuery($params));

        $ch = curl_init(self::GATEWAY);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($params),
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $body = curl_exec($ch);
        curl_close($ch);

        if (false === $body) {
            return [];
        }
        $data = json_decode((string) $body, true);
        return is_array($data) ? $data : [];
    }

    private function sortedQuery(array $params): string
    {
        unset($params['sign']);
        ksort($params);
        $pairs = [];
        foreach ($params as $k => $v) {
            if ('' === (string) $v) {
                continue;
            }
            $pairs[] = $k . '=' . $v;
        }
        return implode('&', $pairs);
    }

    private function rsaSign(string $content): string
    {
        $key = openssl_pkey_get_private($this->normalizePem((string) $this->config['private_key'], 'PRIVATE'));
        if (!$key) {
            throw new \RuntimeException('支付宝应用私钥格式不正确');
        }
        $sign = '';
        openssl_sign($content, $sign, $key, OPENSSL_ALGO_SHA256);
        return base64_encode($sign);
    }

    private function rsaVerify(string $content, string $sign, string $type): bool
    {
        $key = openssl_pkey_get_public($this->normalizePem((string) $this->config['public_key'], 'PUBLIC'));
        if (!$key) {
            return false;
        }
        $algo = 'RSA' === strtoupper($type) ? OPENSSL_ALGO_SHA1 : OPENSSL_ALGO_SHA256;
        return 1 === openssl_verify($content, base64_decode($sign), $key, $algo);
    }

    /**
     * 支持直接粘贴纯 base64 密钥，自动补 PEM 头尾。
     */
    private function normalizePem(string $key, string $kind): string
    {
        $key = trim($key);
        if ('' === $key) {
            return '';
        }
        if (false !== strpos($key, '-----BEGIN')) {
            return $key;
        }
        $body = chunk_split(preg_replace('/\s+/', '', $key), 64, "\n");
        $label = 'PRIVATE' === $kind ? 'RSA PRIVATE KEY' : 'PUBLIC KEY';
        return "-----BEGIN {$label}-----\n{$body}-----END {$label}-----\n";
    }
}
