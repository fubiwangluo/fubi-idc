<?php
declare(strict_types=1);

namespace app\service;

use app\model\User;
use think\facade\Db;

/**
 * 微信登录：公众号网页授权（mp）与开放平台扫码（open）。
 *
 * 两种模式最终都通过 /sns/oauth2/access_token 换取 openid，
 * 再按 openid 找到已绑定用户或自动注册。
 */
class WechatService
{
    public function __construct(
        private SettingService $settings,
        private CryptoService $crypto
    ) {
    }

    public function enabled(): bool
    {
        return '1' === $this->settings->get('wechat_enabled', '0');
    }

    public function mode(): string
    {
        $mode = strtolower($this->settings->get('wechat_mode', 'mp'));
        return in_array($mode, ['mp', 'open'], true) ? $mode : 'mp';
    }

    public function autoRegister(): bool
    {
        return '1' === $this->settings->get('wechat_auto_register', '1');
    }

    /**
     * @return array{appid:string,secret:string,scope:string}|null
     */
    public function config(string $mode = ''): ?array
    {
        $mode = '' !== $mode ? $mode : $this->mode();
        if ('open' === $mode) {
            $appid  = $this->settings->get('wechat_open_appid', '');
            $secret = $this->crypto->decrypt($this->settings->get('wechat_open_secret', ''));
            $scope  = 'snsapi_login';
        } else {
            $appid  = $this->settings->get('wechat_mp_appid', '');
            $secret = $this->crypto->decrypt($this->settings->get('wechat_mp_secret', ''));
            $scope  = $this->settings->get('wechat_mp_scope', 'snsapi_userinfo');
            if (!in_array($scope, ['snsapi_base', 'snsapi_userinfo'], true)) {
                $scope = 'snsapi_userinfo';
            }
        }
        if ('' === $appid || '' === $secret) {
            return null;
        }
        return ['appid' => $appid, 'secret' => $secret, 'scope' => $scope];
    }

    public function isConfigured(string $mode = ''): bool
    {
        return null !== $this->config($mode);
    }

    public function callbackUrl(): string
    {
        return fubi_url('auth/wechat/callback');
    }

    public function authorizeUrl(string $redirect, string $state, string $mode = ''): string
    {
        $config = $this->config($mode);
        if (!$config) {
            throw new \RuntimeException('微信登录未配置 AppID / AppSecret');
        }
        $mode = '' !== $mode ? $mode : $this->mode();
        $base = 'open' === $mode
            ? 'https://open.weixin.qq.com/connect/qrconnect'
            : 'https://open.weixin.qq.com/connect/oauth2/authorize';
        return $base . '?' . http_build_query([
            'appid'         => $config['appid'],
            'redirect_uri'  => $redirect,
            'response_type' => 'code',
            'scope'         => $config['scope'],
            'state'         => $state,
        ]) . '#wechat_redirect';
    }

    /**
     * @return array{ok:bool,msg:string,openid:string,unionid:string,access_token:string}
     */
    public function exchange(string $code, string $mode = ''): array
    {
        $config = $this->config($mode);
        if (!$config) {
            return ['ok' => false, 'msg' => '微信登录未配置', 'openid' => '', 'unionid' => '', 'access_token' => ''];
        }
        $url = 'https://api.weixin.qq.com/sns/oauth2/access_token?' . http_build_query([
            'appid'      => $config['appid'],
            'secret'     => $config['secret'],
            'code'       => $code,
            'grant_type' => 'authorization_code',
        ]);
        $json = $this->getJson($url);
        if (!is_array($json)) {
            return ['ok' => false, 'msg' => '微信接口返回异常', 'openid' => '', 'unionid' => '', 'access_token' => ''];
        }
        if (!empty($json['errcode'])) {
            return [
                'ok'           => false,
                'msg'          => '微信授权失败：' . (string) ($json['errmsg'] ?? $json['errcode']),
                'openid'       => '',
                'unionid'      => '',
                'access_token' => '',
            ];
        }
        $openid = (string) ($json['openid'] ?? '');
        if ('' === $openid) {
            return ['ok' => false, 'msg' => '微信未返回 openid', 'openid' => '', 'unionid' => '', 'access_token' => ''];
        }
        return [
            'ok'           => true,
            'msg'          => '',
            'openid'       => $openid,
            'unionid'      => (string) ($json['unionid'] ?? ''),
            'access_token' => (string) ($json['access_token'] ?? ''),
        ];
    }

    /**
     * @return array{nickname:string,avatar:string,unionid:string}
     */
    public function userInfo(string $accessToken, string $openid): array
    {
        if ('' === $accessToken || '' === $openid) {
            return ['nickname' => '', 'avatar' => '', 'unionid' => ''];
        }
        $json = $this->getJson('https://api.weixin.qq.com/sns/userinfo?' . http_build_query([
            'access_token' => $accessToken,
            'openid'       => $openid,
            'lang'         => 'zh_CN',
        ]));
        if (!is_array($json) || !empty($json['errcode'])) {
            return ['nickname' => '', 'avatar' => '', 'unionid' => ''];
        }
        return [
            'nickname' => (string) ($json['nickname'] ?? ''),
            'avatar'   => (string) ($json['headimgurl'] ?? ''),
            'unionid'  => (string) ($json['unionid'] ?? ''),
        ];
    }

    public function binding(string $mode, string $openid): ?array
    {
        $row = Db::name('wechat_bindings')->where('app_type', $mode)->where('openid', $openid)->find();
        return $row ?: null;
    }

    public function userBinding(int $userId): ?array
    {
        $row = Db::name('wechat_bindings')->where('user_id', $userId)->order('id', 'desc')->find();
        return $row ?: null;
    }

    public function bind(int $userId, string $mode, string $openid, string $unionid, string $nickname, string $avatar): void
    {
        Db::name('wechat_bindings')->where('user_id', $userId)->where('app_type', $mode)->delete();
        Db::name('wechat_bindings')->where('app_type', $mode)->where('openid', $openid)->delete();
        Db::name('wechat_bindings')->insert([
            'user_id'    => $userId,
            'app_type'   => $mode,
            'openid'     => mb_substr($openid, 0, 128),
            'unionid'    => mb_substr($unionid, 0, 128),
            'nickname'   => mb_substr($nickname, 0, 100),
            'avatar'     => mb_substr($avatar, 0, 255),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function unbind(int $userId): void
    {
        Db::name('wechat_bindings')->where('user_id', $userId)->delete();
    }

    /**
     * 根据微信身份找到用户；未绑定且允许自动注册时创建账号。
     *
     * @param array{openid:string,unionid:string} $token
     * @param array{nickname:string,avatar:string,unionid:string} $profile
     * @return array{ok:bool,msg:string,user?:array}
     */
    public function resolveUser(string $mode, array $token, array $profile, int $referrerId = 0): array
    {
        $openid = (string) ($token['openid'] ?? '');
        $binding = $this->binding($mode, $openid);
        if ($binding) {
            $user = User::find((int) $binding['user_id']);
            if (!$user) {
                Db::name('wechat_bindings')->where('id', (int) $binding['id'])->delete();
            } else {
                $nickname = (string) ($profile['nickname'] ?? '');
                if ('' !== $nickname) {
                    Db::name('wechat_bindings')->where('id', (int) $binding['id'])->update([
                        'nickname'   => mb_substr($nickname, 0, 100),
                        'avatar'     => mb_substr((string) ($profile['avatar'] ?? ''), 0, 255),
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
                }
                return ['ok' => true, 'msg' => '', 'user' => $user->toArray()];
            }
        }

        if (!$this->autoRegister()) {
            return ['ok' => false, 'msg' => '该微信尚未绑定账号，请先用账号密码登录，然后在安全中心绑定微信。'];
        }

        $nickname = trim((string) ($profile['nickname'] ?? ''));
        try {
            $user = User::create([
                'email'         => '',
                'password_hash' => password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT),
                'display_name'  => '' !== $nickname ? mb_substr($nickname, 0, 30) : '微信用户',
                'balance'       => '0.00',
                'role'          => 'customer',
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'msg' => '微信登录创建账号失败，请稍后重试。'];
        }

        $refSvc  = app(ReferralService::class);
        $refCode = $refSvc->newCode();
        User::where('id', (int) $user->id)->update(['referral_code' => $refCode]);
        if ($referrerId > 0) {
            $refSvc->bind((int) $user->id, $referrerId);
        }

        $this->bind(
            (int) $user->id,
            $mode,
            $openid,
            (string) ($token['unionid'] ?? ($profile['unionid'] ?? '')),
            $nickname,
            (string) ($profile['avatar'] ?? '')
        );
        return ['ok' => true, 'msg' => '', 'user' => $user->toArray()];
    }

    /**
     * @return array|false
     */
    private function getJson(string $url)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $err  = curl_error($ch);
        curl_close($ch);
        if (false === $body) {
            return false;
        }
        $json = json_decode((string) $body, true);
        return is_array($json) ? $json : false;
    }
}
