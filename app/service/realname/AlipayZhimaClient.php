<?php
declare(strict_types=1);

namespace app\service\realname;

/**
 * 支付宝芝麻信用实名认证客户端。
 *
 * 只实现身份认证初始化、扫码地址生成、认证结果查询三个接口：
 * - alipay.user.certify.open.initialize
 * - alipay.user.certify.open.certify
 * - alipay.user.certify.open.query
 *
 * 使用应用私钥 RSA2 签名，并用支付宝公钥校验响应签名。
 */
class AlipayZhimaClient
{
    private string $appId;
    private string $privateKey;
    private string $publicKey;
    private string $gateway;
    private string $signType;
    private string $returnUrl;

    /**
     * @param array{app_id:string,private_key:string,public_key:string,gateway?:string,sign_type?:string,return_url?:string} $config
     */
    public function __construct(array $config)
    {
        $this->appId      = trim((string) ($config['app_id'] ?? ''));
        $this->privateKey = trim((string) ($config['private_key'] ?? ''));
        $this->publicKey  = trim((string) ($config['public_key'] ?? ''));
        $this->gateway    = trim((string) ($config['gateway'] ?? 'https://openapi.alipay.com/gateway.do'));
        $this->signType   = 'RSA' === strtoupper((string) ($config['sign_type'] ?? 'RSA2')) ? 'RSA' : 'RSA2';
        $this->returnUrl  = trim((string) ($config['return_url'] ?? ''));

        if ('' === $this->appId) {
            throw new \InvalidArgumentException('支付宝 AppID 不能为空');
        }
        if ('' === $this->privateKey) {
            throw new \InvalidArgumentException('支付宝应用私钥不能为空');
        }
        if ('' === $this->publicKey) {
            throw new \InvalidArgumentException('支付宝公钥不能为空');
        }
        if (!preg_match('#^https?://#i', $this->gateway)) {
            throw new \InvalidArgumentException('支付宝网关地址不正确');
        }
    }

    /**
     * 初始化身份认证，返回 certify_id。
     *
     * @return array{certify_id:string,outer_order_no:string}
     */
    public function initialize(string $outerOrderNo, string $realName, string $idCard, string $certType = 'IDENTITY_CARD', string $bizCode = 'SMART_FACE'): array
    {
        $data = $this->execute('alipay.user.certify.open.initialize', [
            'outer_order_no' => $outerOrderNo,
            'biz_code'       => $bizCode,
            'identity_param' => [
                'identity_type' => 'CERT_INFO',
                'cert_type'     => $certType,
                'cert_name'     => $realName,
                'cert_no'       => $idCard,
            ],
            'merchant_config' => [
                'return_url' => $this->returnUrl,
            ],
        ]);

        $certifyId = (string) ($data['certify_id'] ?? '');
        if ('' === $certifyId) {
            throw new \RuntimeException('支付宝未返回认证流水号');
        }
        return ['certify_id' => $certifyId, 'outer_order_no' => $outerOrderNo];
    }

    /**
     * 生成用户扫码地址。
     */
    public function certifyUrl(string $certifyId): string
    {
        if ('' === $certifyId) {
            throw new \InvalidArgumentException('认证流水号不能为空');
        }
        $params = $this->buildParams('alipay.user.certify.open.certify', [
            'certify_id' => $certifyId,
        ]);
        if ('' !== $this->returnUrl) {
            $params['return_url'] = $this->returnUrl;
        }
        $params['sign'] = $this->sign($params);
        return $this->gateway . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * 查询认证结果。
     *
     * @return array<string,mixed>
     */
    public function query(string $certifyId): array
    {
        if ('' === $certifyId) {
            throw new \InvalidArgumentException('认证流水号不能为空');
        }
        return $this->execute('alipay.user.certify.open.query', [
            'certify_id' => $certifyId,
        ]);
    }

    /**
     * 校验配置中的密钥格式，不发起网络请求。
     *
     * @return array{ok:bool,message:string}
     */
    public function probe(): array
    {
        try {
            $this->privateKeyResource();
            $this->publicKeyResource();
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
        return ['ok' => true, 'message' => '支付宝 AppID 与密钥格式校验通过。'];
    }

    /**
     * @param array<string,mixed> $bizContent
     * @return array<string,mixed>
     */
    private function execute(string $method, array $bizContent): array
    {
        $params = $this->buildParams($method, $bizContent);
        $params['sign'] = $this->sign($params);
        $raw = $this->post($this->gateway . '?charset=UTF-8', $params);
        return $this->parseResponse($raw, $method);
    }

    /**
     * @param array<string,mixed> $bizContent
     * @return array<string,string>
     */
    protected function buildParams(string $method, array $bizContent): array
    {
        return [
            'app_id'      => $this->appId,
            'method'      => $method,
            'format'      => 'json',
            'charset'     => 'UTF-8',
            'sign_type'   => $this->signType,
            'timestamp'   => date('Y-m-d H:i:s'),
            'version'     => '1.0',
            'biz_content' => (string) json_encode($bizContent, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    /**
     * @param array<string,string> $params
     */
    protected function sign(array $params): string
    {
        unset($params['sign']);
        ksort($params);
        $pairs = [];
        foreach ($params as $key => $value) {
            $value = (string) $value;
            if ('' === $value) {
                continue;
            }
            $pairs[] = $key . '=' . $value;
        }
        $content = implode('&', $pairs);
        $key = $this->privateKeyResource();
        $algo = 'RSA' === $this->signType ? OPENSSL_ALGO_SHA1 : OPENSSL_ALGO_SHA256;
        if (!openssl_sign($content, $signature, $key, $algo)) {
            throw new \RuntimeException('支付宝请求签名失败');
        }
        return base64_encode($signature);
    }

    /**
     * @param array<string,mixed> $params
     */
    private function post(string $url, array $params): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded;charset=UTF-8'],
        ]);
        $raw = curl_exec($ch);
        if (false === $raw) {
            $message = curl_error($ch);
            curl_close($ch);
            throw new \RuntimeException('支付宝接口请求失败：' . $message);
        }
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException('支付宝接口 HTTP 状态异常：' . $status);
        }
        return $raw;
    }

    /**
     * @return array<string,mixed>
     */
    private function parseResponse(string $raw, string $method): array
    {
        $json = json_decode($raw, true);
        if (!is_array($json)) {
            throw new \RuntimeException('支付宝返回数据解析失败');
        }
        $node = str_replace('.', '_', $method) . '_response';
        if (!isset($json[$node])) {
            if (isset($json['error_response'])) {
                $node = 'error_response';
            } else {
                throw new \RuntimeException('支付宝返回数据缺少业务节点');
            }
        }
        $this->verifyResponse($raw, $json, $node);
        $data = $json[$node];
        if (!is_array($data)) {
            throw new \RuntimeException('支付宝返回业务数据格式不正确');
        }
        if ('10000' !== (string) ($data['code'] ?? '')) {
            $message = (string) ($data['sub_msg'] ?? $data['msg'] ?? '支付宝接口返回失败');
            throw new \RuntimeException($message);
        }
        return $data;
    }

    /**
     * @param array<string,mixed> $json
     */
    protected function verifyResponse(string $raw, array $json, string $node): void
    {
        $sign = (string) ($json['sign'] ?? '');
        if ('' === $sign) {
            throw new \RuntimeException('支付宝返回数据缺少签名');
        }
        $nodePos = strpos($raw, '"' . $node . '"');
        $start   = false === $nodePos ? false : strpos($raw, '{', $nodePos);
        $signPos = strrpos($raw, '"alipay_cert_sn"');
        if (false === $signPos) {
            $signPos = strrpos($raw, '"sign"');
        }
        if (false === $start || false === $signPos || $signPos <= $start) {
            throw new \RuntimeException('支付宝返回数据签名内容不完整');
        }
        $signData = substr($raw, $start, $signPos - 1 - $start);
        if (!$this->verify($signData, $sign)) {
            $alt = str_replace('\\/', '/', $signData);
            if (!$this->verify($alt, $sign)) {
                throw new \RuntimeException('支付宝返回数据验签失败');
            }
        }
    }

    protected function verify(string $data, string $sign): bool
    {
        $public = $this->publicKeyResource();
        $algo = 'RSA' === $this->signType ? OPENSSL_ALGO_SHA1 : OPENSSL_ALGO_SHA256;
        $result = openssl_verify($data, base64_decode($sign, true) ?: '', $public, $algo);
        return 1 === $result;
    }

    /**
     * @return resource|\OpenSSLAsymmetricKey
     */
    private function privateKeyResource()
    {
        $raw = $this->privateKey;
        $candidates = [];
        if (str_contains($raw, 'BEGIN')) {
            $candidates[] = $raw;
        } else {
            $body = chunk_split(preg_replace('/\s+/', '', $raw) ?? '', 64, "\n");
            $candidates[] = "-----BEGIN PRIVATE KEY-----\n" . $body . "-----END PRIVATE KEY-----";
            $candidates[] = "-----BEGIN RSA PRIVATE KEY-----\n" . $body . "-----END RSA PRIVATE KEY-----";
        }
        foreach ($candidates as $candidate) {
            $key = openssl_pkey_get_private($candidate);
            if (false !== $key) {
                return $key;
            }
        }
        throw new \RuntimeException('支付宝应用私钥格式不正确');
    }

    /**
     * @return resource|\OpenSSLAsymmetricKey
     */
    private function publicKeyResource()
    {
        $raw = $this->publicKey;
        $candidates = [];
        if (str_contains($raw, 'BEGIN')) {
            $candidates[] = $raw;
        } else {
            $body = chunk_split(preg_replace('/\s+/', '', $raw) ?? '', 64, "\n");
            $candidates[] = "-----BEGIN PUBLIC KEY-----\n" . $body . "-----END PUBLIC KEY-----";
            $candidates[] = "-----BEGIN RSA PUBLIC KEY-----\n" . $body . "-----END RSA PUBLIC KEY-----";
        }
        foreach ($candidates as $candidate) {
            $key = openssl_pkey_get_public($candidate);
            if (false !== $key) {
                return $key;
            }
        }
        throw new \RuntimeException('支付宝公钥格式不正确');
    }
}
