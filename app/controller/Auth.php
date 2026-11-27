<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use think\Response;

class Auth extends BaseController
{
    public function login(): Response
    {
        $next = $this->auth->safeNext((string) $this->request->request('next', ''));

        if ($this->auth->user()) {
            return redirect_to($next);
        }

        $error       = '';
        $codeError   = '';
        $phoneError  = '';
        $loginEmail  = '';
        $codeEmail   = '';
        $phoneValue  = '';
        $initialTab  = 'email';
        $sms         = app(\app\service\SmsService::class);
        $limiter     = app(\app\service\RateLimiter::class);
        $wechat      = app(\app\service\WechatService::class);
        $wechatError = trim((string) $this->request->get('wechat_error', ''));
        $emailLoginEnabled = '1' === setting( 'email_login_enabled', '1' );
        $phoneLoginEnabled = $sms->phoneLoginEnabled();
        $refCode = trim( (string) ( $this->request->get( 'ref', '' ) ?: $this->request->post( 'ref', '' ) ) );
        if ( '' !== $refCode ) {
            session( 'referral_code', $refCode );
        }

        if ($this->request->isPost()) {
            $mode = (string) $this->request->post('mode', '');
            if ('code' === $mode) {
                $initialTab = 'code';
                if (!$emailLoginEnabled) {
                    $codeError = '邮箱验证码登录暂未开放。';
                } elseif (!$this->auth->verifyCsrf()) {
                    $codeError = '安全校验失败,请刷新页面重试。';
                } else {
                    $codeEmail = trim((string) $this->request->post('email', ''));
                    $emailCode = trim((string) $this->request->post('email_code', ''));
                    $throttle  = $limiter->hit('login-code:ip:' . $this->request->ip(), 10, 600);
                    if (!$throttle['allowed']) {
                        $codeError = '尝试过于频繁，请 ' . $limiter->retryText($throttle['retry']) . '后再试。';
                    } else {
                        try {
                            $user = $this->auth->loginByEmailCode($codeEmail, $emailCode);
                            $this->auth->loginSession($user);
                            return redirect_to($next);
                        } catch (\RuntimeException $e) {
                            $codeError = $e->getMessage();
                        }
                    }
                }
            } elseif ('phone' === $mode) {
                $initialTab = 'phone';
                if (!$this->auth->verifyCsrf()) {
                    $phoneError = '安全校验失败,请刷新页面重试。';
                } elseif (!$sms->phoneLoginEnabled()) {
                    $phoneError = '手机号登录暂未开放。';
                } else {
                    $phoneValue = trim((string) $this->request->post('phone', ''));
                    $phoneCode  = trim((string) $this->request->post('phone_code', ''));
                    $throttle   = $limiter->hit('login-phone:ip:' . $this->request->ip(), 10, 600);
                    if (!$throttle['allowed']) {
                        $phoneError = '尝试过于频繁，请 ' . $limiter->retryText($throttle['retry']) . '后再试。';
                    } else {
                        try {
                            $user = $this->auth->loginByPhoneCode($phoneValue, $phoneCode);
                            $this->auth->loginSession($user);
                            return redirect_to($next);
                        } catch (\RuntimeException $e) {
                            $phoneError = $e->getMessage();
                        }
                    }
                }
            } elseif (!$this->auth->verifyCsrf()) {
                $error = '安全校验失败,请刷新页面重试。';
            } else {
                $loginEmail = trim((string) $this->request->post('email', ''));
                $password   = (string) $this->request->post('password', '');
                $isPhoneAccount = \app\service\SmsService::isValidPhone( \app\service\SmsService::normalizePhone( $loginEmail ) );
                if ( $isPhoneAccount && ! $phoneLoginEnabled ) {
                    $error = '手机号登录暂未开放。';
                } elseif ( ! $isPhoneAccount && ! $emailLoginEnabled ) {
                    $error = '邮箱登录暂未开放。';
                } else {
                    // 服务端限流：同 IP 与同账号分别计数，清 Cookie 也无法绕过。
                    $ipHit   = $limiter->hit('login:ip:' . $this->request->ip(), 20, 600);
                    $userHit = $limiter->hit('login:user:' . mb_strtolower($loginEmail), 10, 600);
                    if (!$ipHit['allowed'] || !$userHit['allowed']) {
                        $retry = max($ipHit['retry'], $userHit['retry']);
                        $error = '登录尝试次数过多，请 ' . $limiter->retryText($retry) . '后再试。';
                    } else {
                        try {
                            $user = $this->auth->loginByPassword($loginEmail, $password);
                            $limiter->clear('login:user:' . mb_strtolower($loginEmail));
                            $this->auth->loginSession($user);
                            return redirect_to($next);
                        } catch (\RuntimeException $e) {
                            $error = '邮箱或密码不正确。';
                        }
                    }
                }
            }
        }

        if ( ( 'email' === $initialTab || 'code' === $initialTab ) && ! $emailLoginEnabled ) {
            $initialTab = $phoneLoginEnabled ? 'phone' : '';
        } elseif ( 'phone' === $initialTab && ! $phoneLoginEnabled ) {
            $initialTab = $emailLoginEnabled ? 'email' : '';
        }

        $content = view_render('login', [
            'error'         => $error,
            'code_error'    => $codeError,
            'phone_error'   => $phoneError,
            'next'          => $next,
            'email'         => $loginEmail,
            'code_email'    => $codeEmail,
            'phone_value'    => $phoneValue,
            'phone_enabled'      => $phoneLoginEnabled,
            'email_login_enabled'=> $emailLoginEnabled,
            'login_tab'          => $initialTab,
            'wechat_enabled'     => $wechat->enabled() && $wechat->isConfigured(),
            'wechat_error'       => $wechatError,
        ]);
        $registerContent = view_render('register', [
            'error'         => '',
            'phone_error'   => '',
            'next'          => $next,
            'email'         => '',
            'phone_value'   => '',
            'phone_enabled' => $sms->phoneRegisterEnabled(),
            'email_register_enabled' => $emailRegOn = '1' === setting( 'email_register_enabled', '1' ),
            'register_tab'  => $emailRegOn ? 'email' : ( $sms->phoneRegisterEnabled() ? 'phone' : '' ),
        ]);
        return response(view_auth('登录', $content, [
            'initial_tab'      => $initialTab,
            'mode'             => 'login',
            'register_content' => $registerContent,
        ]));
    }

    public function register(): Response
    {
        $next = $this->auth->safeNext((string) $this->request->request('next', ''));
        if ($this->auth->user()) {
            return redirect_to($next);
        }

        $error      = '';
        $phoneError = '';
        $email      = '';
        $phoneValue = '';
        $initialTab = 'email';
        $sms        = app(\app\service\SmsService::class);
        $emailRegEnabled = '1' === setting( 'email_register_enabled', '1' );
        $phoneRegEnabled = $sms->phoneRegisterEnabled();
        $refCode = trim( (string) ( $this->request->get( 'ref', '' ) ?: $this->request->post( 'ref', '' ) ) );
        if ( '' !== $refCode ) {
            session( 'referral_code', $refCode );
        }
        $referrerId = app( \app\service\ReferralService::class )->resolveId( (string) session( 'referral_code', '' ) );

        if ($this->request->isPost()) {
            if (!$this->auth->verifyCsrf()) {
                $error = '安全校验失败,请刷新页面重试。';
            } elseif ('phone' === (string) $this->request->post('mode', '')) {
                $initialTab = 'phone';
                if (!$sms->phoneRegisterEnabled()) {
                    $phoneError = '手机号注册暂未开放。';
                } else {
                    $phoneValue = trim((string) $this->request->post('phone', ''));
                    $res = $this->auth->registerByPhone(
                        $phoneValue,
                        (string) $this->request->post('phone_code', ''),
                        (string) $this->request->post('password', ''),
                        (string) $this->request->post('password2', ''),
                        !empty($this->request->post('agree')),
                        (string) $this->request->post('email', ''),
                        $referrerId
                    );
                    if ($res['ok']) {
                        session( 'referral_code', null );
                        $this->auth->loginSession($res['user']);
                        return redirect_to($next);
                    }
                    $phoneError = (string) $res['error'];
                }
            } elseif ( ! $emailRegEnabled ) {
                $error = '邮箱注册暂未开放。';
            } else {
                $email = trim((string) $this->request->post('email', ''));
                $res   = $this->auth->register(
                    $email,
                    (string) $this->request->post('password', ''),
                    (string) $this->request->post('password2', ''),
                    !empty($this->request->post('agree')),
                    (string) $this->request->post('email_code', ''),
                    $referrerId
                );
                if ($res['ok']) {
                    session( 'referral_code', null );
                    $this->auth->loginSession($res['user']);
                    return redirect_to($next);
                }
                $error = (string) $res['error'];
            }
        }

        if ( 'email' === $initialTab && ! $emailRegEnabled ) {
            $initialTab = $phoneRegEnabled ? 'phone' : '';
        } elseif ( 'phone' === $initialTab && ! $phoneRegEnabled ) {
            $initialTab = $emailRegEnabled ? 'email' : '';
        }

        $content = view_render('register', [
            'error'         => $error,
            'phone_error'   => $phoneError,
            'next'          => $next,
            'email'         => $email,
            'phone_value'   => $phoneValue,
            'phone_enabled' => $phoneRegEnabled,
            'email_register_enabled' => $emailRegEnabled,
            'register_tab'  => $initialTab,
        ]);
        $wechat = app(\app\service\WechatService::class);
        $emailLoginEnabled = '1' === setting( 'email_login_enabled', '1' );
        $phoneLoginEnabled = $sms->phoneLoginEnabled();
        $loginContent = view_render('login', [
            'error'          => '',
            'code_error'     => '',
            'phone_error'    => '',
            'next'           => $next,
            'email'          => '',
            'code_email'     => '',
            'phone_value'    => '',
            'phone_enabled'  => $phoneLoginEnabled,
            'email_login_enabled' => $emailLoginEnabled,
            'login_tab'      => $emailLoginEnabled ? 'email' : ( $phoneLoginEnabled ? 'phone' : '' ),
            'wechat_enabled' => $wechat->enabled() && $wechat->isConfigured(),
            'wechat_error'   => '',
        ]);
        return response(view_auth('注册', $loginContent, [
            'initial_tab'      => $initialTab,
            'mode'             => 'register',
            'register_content' => $content,
        ]));
    }

    public function forgotPassword(): Response
    {
        if ($this->auth->user()) {
            return redirect_to('');
        }

        $error   = '';
        $email   = '';
        $success = false;
        if ($this->request->isPost()) {
            if (!$this->auth->verifyCsrf()) {
                $error = '安全校验失败,请刷新页面后重试。';
            } else {
                $email     = trim((string) $this->request->post('email', ''));
                $code      = trim((string) $this->request->post('email_code', ''));
                $password  = (string) $this->request->post('password', '');
                $password2 = (string) $this->request->post('password2', '');
                $res       = $this->auth->resetPassword($email, $code, $password, $password2);
                if ($res['ok']) {
                    $success = true;
                } else {
                    $error = (string) $res['error'];
                }
            }
        }

        $content = view_render('forgot-password', [
            'error'   => $error,
            'email'   => $email,
            'success' => $success,
        ]);
        return response(view_auth('重置密码', $content, [
            'initial_tab' => 'email',
            'ribbon_text' => '登录',
            'ribbon_url'  => fubi_url('login'),
        ]));
    }

    /**
     * 微信登录入口。
     *
     * - 开放平台模式：直接跳 qrconnect，PC 上会显示二维码；
     * - 公众号模式：微信内直接授权；PC 上公众号授权页会提示「请在微信中打开」，
     *   因此 PC 改为展示二维码，手机扫码授权后由电脑轮询完成登录。
     */
    public function wechat(): Response
    {
        $svc  = app(\app\service\WechatService::class);
        $next = $this->auth->safeNext((string) $this->request->get('next', ''));
        if (!$svc->enabled()) {
            return redirect_to('login?wechat_error=' . rawurlencode('微信登录暂未开启，请在后台「微信登录设置」中开启。'));
        }
        if (!$svc->isConfigured()) {
            return redirect_to('login?wechat_error=' . rawurlencode('微信登录配置不完整，请在后台填写 AppID 与 AppSecret。'));
        }
        $mode = $svc->mode();
        $bind = (int) $this->request->get('bind', 0) === 1 && $this->auth->user();

        $refCode = trim( (string) $this->request->get( 'ref', '' ) );
        if ( '' !== $refCode ) {
            session( 'referral_code', $refCode );
        }
        $referrerId = app( \app\service\ReferralService::class )->resolveId( (string) session( 'referral_code', '' ) );

        $state = bin2hex(random_bytes(16));
        session('wechat_state', $state);
        session('wechat_mode', $mode);
        session('wechat_next', $next);
        session('wechat_bind', $bind ? 1 : 0);

        try {
            $url = $svc->authorizeUrl($svc->callbackUrl(), $state, $mode);
        } catch (\Throwable $e) {
            return redirect_to('login?wechat_error=' . rawurlencode($e->getMessage()));
        }

        $ua       = strtolower((string) $this->request->header('user-agent', ''));
        $inWechat = false !== strpos($ua, 'micromessenger');

        // 公众号网页授权只能在微信内打开，PC 上用二维码 + 轮询完成登录。
        if ('mp' === $mode && !$inWechat) {
            \think\facade\Cache::set('wechat_ticket_' . $state, [
                'bind' => $bind ? 1 : 0,
                'next' => $next,
                'referrer_id' => $referrerId,
            ], 600);

            $content = view_render('wechat-qr', [
                'url'   => $url,
                'state' => $state,
                'bind'  => $bind,
            ]);
            return response(view_render('site-layout', [
                'pageTitle' => '微信扫码登录',
                'content'   => $content,
            ]));
        }

        return redirect($url);
    }

    private function wechatNeedsBind( array $user ): bool
    {
        return '' === trim( (string) ( $user['email'] ?? '' ) )
            && '' === trim( (string) ( $user['phone'] ?? '' ) );
    }

    /**
     * PC 端轮询扫码结果。
     */
    public function wechatStatus(): Response
    {
        $state = trim((string) $this->request->get('state', ''));
        if ('' === $state) {
            return json(['status' => 'error', 'message' => '缺少状态参数']);
        }
        $key    = 'wechat_ticket_result_' . $state;
        $result = \think\facade\Cache::get($key);
        if (!is_array($result)) {
            if (!is_array(\think\facade\Cache::get('wechat_ticket_' . $state))) {
                return json(['status' => 'error', 'message' => '二维码已过期，请刷新页面重新扫码']);
            }
            return json(['status' => 'pending']);
        }
        \think\facade\Cache::delete($key);
        \think\facade\Cache::delete('wechat_ticket_' . $state);

        if (!empty($result['error'])) {
            return json(['status' => 'error', 'message' => (string) $result['error']]);
        }

        if (!empty($result['bind'])) {
            $current = $this->auth->user();
            if (!$current) {
                return json(['status' => 'error', 'message' => '登录状态已失效，请重新登录后绑定']);
            }
            app(\app\service\WechatService::class)->bind(
                (int) $current['id'],
                (string) ($result['mode'] ?? 'mp'),
                (string) ($result['openid'] ?? ''),
                (string) ($result['unionid'] ?? ''),
                (string) ($result['nickname'] ?? ''),
                (string) ($result['avatar'] ?? '')
            );
            account_flash('success', '微信已绑定。');
            return json(['status' => 'ok', 'redirect' => fubi_url('account/security')]);
        }

        $user = \app\model\User::find((int) ($result['uid'] ?? 0));
        if (!$user) {
            return json(['status' => 'error', 'message' => '账号不存在']);
        }
        $this->auth->loginSession($user->toArray());
        $next = (string) ($result['next'] ?? '');
        if ( $this->wechatNeedsBind( $user->toArray() ) ) {
            account_flash( 'warning', '请绑定手机号或邮箱，便于找回账号和接收通知。' );
            return json(['status' => 'ok', 'redirect' => fubi_url('account/security?bind=1')]);
        }
        return json(['status' => 'ok', 'redirect' => fubi_url($next)]);
    }

    /**
     * 微信授权回调：换取 openid，登录或绑定。
     */
    public function wechatCallback(): Response
    {
        $svc   = app(\app\service\WechatService::class);
        $code  = trim((string) $this->request->get('code', ''));
        $state = trim((string) $this->request->get('state', ''));
        if ('' === $code || '' === $state) {
            return redirect_to('login?wechat_error=' . rawurlencode('微信授权参数不完整，请重试。'));
        }

        // PC 扫码：state 对应一个待授权票据，结果写回缓存供电脑轮询。
        $ticket = \think\facade\Cache::get('wechat_ticket_' . $state);
        $isTicket = is_array($ticket);

        if (!$isTicket) {
            $expected = (string) session('wechat_state', '');
            if ('' === $expected || !hash_equals($expected, $state)) {
                return redirect_to('login?wechat_error=' . rawurlencode('微信登录状态已失效，请重新扫码。'));
            }
            session('wechat_state', null);
        }

        $mode = (string) session('wechat_mode', '') ?: $svc->mode();
        $next = $isTicket ? (string) ($ticket['next'] ?? '') : (string) session('wechat_next', '');
        $bind = $isTicket ? !empty($ticket['bind']) : 1 === (int) session('wechat_bind', 0);
        $referrerId = $isTicket
            ? (int) ( $ticket['referrer_id'] ?? 0 )
            : app( \app\service\ReferralService::class )->resolveId( (string) session( 'referral_code', '' ) );
        if (!$isTicket) {
            session('wechat_mode', null);
            session('wechat_next', null);
            session('wechat_bind', null);
        }

        $token = $svc->exchange($code, $mode);
        if (empty($token['ok'])) {
            $msg = (string) ($token['msg'] ?? '微信授权失败');
            if ($isTicket) {
                \think\facade\Cache::set('wechat_ticket_result_' . $state, ['error' => $msg], 600);
                return response(view_render('wechat-done', ['ok' => false, 'message' => $msg]));
            }
            return redirect_to('login?wechat_error=' . rawurlencode($msg));
        }
        $profile = $svc->userInfo((string) $token['access_token'], (string) $token['openid']);

        if ($isTicket) {
            $payload = [
                'mode'     => $mode,
                'openid'   => (string) $token['openid'],
                'unionid'  => (string) ($token['unionid'] ?? ($profile['unionid'] ?? '')),
                'nickname' => (string) ($profile['nickname'] ?? ''),
                'avatar'   => (string) ($profile['avatar'] ?? ''),
                'next'     => $next,
                'bind'     => $bind ? 1 : 0,
            ];
            if (!$bind) {
                $res = $svc->resolveUser($mode, $token, $profile, $referrerId);
                if (empty($res['ok'])) {
                    $payload = ['error' => (string) ($res['msg'] ?? '微信登录失败')];
                } else {
                    $payload['uid'] = (int) $res['user']['id'];
                }
            }
            \think\facade\Cache::set('wechat_ticket_result_' . $state, $payload, 600);
            return response(view_render('wechat-done', [
                'ok'      => empty($payload['error']),
                'message' => (string) ($payload['error'] ?? '授权成功'),
            ]));
        }

        if ($bind) {
            $current = $this->auth->user();
            if ($current) {
                $svc->bind(
                    (int) $current['id'],
                    $mode,
                    (string) $token['openid'],
                    (string) ($token['unionid'] ?? ''),
                    (string) ($profile['nickname'] ?? ''),
                    (string) ($profile['avatar'] ?? '')
                );
                account_flash('success', '微信已绑定。');
                return redirect_to('account/security');
            }
        }

        $res = $svc->resolveUser($mode, $token, $profile, $referrerId);
        if (empty($res['ok'])) {
            return redirect_to('login?wechat_error=' . rawurlencode((string) ($res['msg'] ?? '微信登录失败')));
        }
        $this->auth->loginSession($res['user']);
        if ( $this->wechatNeedsBind( $res['user'] ) ) {
            account_flash( 'warning', '请绑定手机号或邮箱，便于找回账号和接收通知。' );
            return redirect_to('account/security?bind=1');
        }
        return redirect_to($next);
    }

    public function logout(): Response
    {
        $this->auth->logout();
        return redirect_to('');
    }
}
