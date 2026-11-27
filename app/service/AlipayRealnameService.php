<?php
declare(strict_types=1);

namespace app\service;

use app\service\realname\AlipayZhimaClient;

/**
 * 支付宝芝麻信用实名认证。
 *
 * 用户提交姓名、身份证号后生成支付宝扫码认证地址，扫码完成后由前端轮询查询结果。
 */
class AlipayRealnameService
{
    public function __construct(
        private SettingService $settings,
        private CryptoService $crypto,
        private PluginService $plugins
    ) {
    }

    public function provider(): string
    {
        return 'alipay';
    }

    public function enabled(): bool
    {
        return '1' === $this->settings->get('realname_enabled', '0')
            && 'alipay' === $this->settings->get('realname_provider', 'baidu')
            && $this->plugins->isEnabled('realname', 'alipay');
    }

    public function isConfigured(): bool
    {
        return '' !== $this->appId()
            && '' !== $this->privateKey()
            && '' !== $this->publicKey();
    }

    public function isReady(): bool
    {
        return $this->enabled() && $this->isConfigured();
    }

    /**
     * @return array{app_id:string,private_key_set:bool,public_key:string,gateway:string,biz_code:string,sign_type:string}
     */
    public function settings(): array
    {
        return [
            'app_id'          => $this->appId(),
            'private_key_set' => '' !== $this->privateKey(),
            'public_key'      => $this->publicKey(),
            'gateway'         => $this->gateway(),
            'biz_code'        => $this->bizCode(),
            'sign_type'       => $this->signType(),
        ];
    }

    public function newOrderNo(): string
    {
        return 'RN' . date('YmdHis') . random_int(1000, 9999);
    }

    /**
     * @return array{certify_id:string,outer_order_no:string}
     */
    public function initialize(string $realName, string $idCard): array
    {
        return $this->client()->initialize(
            $this->newOrderNo(),
            $realName,
            $idCard,
            'IDENTITY_CARD',
            $this->bizCode()
        );
    }

    public function certifyUrl(string $certifyId): string
    {
        return $this->client()->certifyUrl($certifyId);
    }

    /**
     * @return array<string,mixed>
     */
    public function query(string $certifyId): array
    {
        return $this->client()->query($certifyId);
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public function probe(): array
    {
        if ('' === $this->appId()) {
            return ['ok' => false, 'message' => '请填写支付宝 AppID。'];
        }
        if ('' === $this->privateKey()) {
            return ['ok' => false, 'message' => '请填写支付宝应用私钥。'];
        }
        if ('' === $this->publicKey()) {
            return ['ok' => false, 'message' => '请填写支付宝公钥。'];
        }
        try {
            return $this->client()->probe();
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private function client(): AlipayZhimaClient
    {
        return new AlipayZhimaClient([
            'app_id'      => $this->appId(),
            'private_key' => $this->privateKey(),
            'public_key'  => $this->publicKey(),
            'gateway'     => $this->gateway(),
            'sign_type'   => $this->signType(),
            'return_url'  => fubi_url('account/realname'),
        ]);
    }

    private function appId(): string
    {
        return trim((string) $this->settings->get('realname_alipay_app_id', ''));
    }

    private function privateKey(): string
    {
        return trim($this->crypto->decrypt(
            (string) $this->settings->get('realname_alipay_private_key', ''),
            'realname_alipay'
        ));
    }

    private function publicKey(): string
    {
        return trim((string) $this->settings->get('realname_alipay_public_key', ''));
    }

    private function gateway(): string
    {
        $gateway = trim((string) $this->settings->get('realname_alipay_gateway', 'https://openapi.alipay.com/gateway.do'));
        return '' !== $gateway ? $gateway : 'https://openapi.alipay.com/gateway.do';
    }

    private function bizCode(): string
    {
        $code = (string) $this->settings->get('realname_alipay_biz_code', 'SMART_FACE');
        return in_array($code, ['SMART_FACE', 'FACE', 'CERT_PHOTO', 'CERT_PHOTO_FACE'], true) ? $code : 'SMART_FACE';
    }

    private function signType(): string
    {
        return 'RSA' === strtoupper((string) $this->settings->get('realname_alipay_sign_type', 'RSA2')) ? 'RSA' : 'RSA2';
    }
}
