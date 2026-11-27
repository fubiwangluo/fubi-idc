<?php
declare(strict_types=1);

namespace app\service;

use app\model\User;
use think\facade\Session;

/**
 * 客户认证、会话与 CSRF。
 */
class AuthService
{
    private bool $loaded = false;
    private ?array $current = null;

    public function __construct(private MailService $mail)
    {
    }

    public function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    /**
     * 兼容旧站导入账号的 $wp$bcrypt(sha384-HMAC) 哈希；登录成功后立即升级为标准 bcrypt。
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        $hash = (string) $hash;
        if (0 === strpos($hash, '$wp')) {
            $inner = substr($hash, 3);
            $pre   = base64_encode(hash_hmac('sha384', trim($password), 'wp-sha384', true));
            return password_verify($pre, $inner);
        }
        return password_verify($password, $hash);
    }

    public function passwordNeedsUpgrade(string $hash): bool
    {
        return 0 === strpos((string) $hash, '$wp');
    }

    public function user(): ?array
    {
        if ($this->loaded) {
            return $this->current;
        }
        $this->loaded = true;
        $uid          = (int) Session::get('uid', 0);
        if (!$uid) {
            return null;
        }
        $row = User::find($uid);
        if (!$row) {
            Session::delete('uid');
            Session::delete('session_version');
            return null;
        }
        $user    = $row->toArray();
        $version = (int) ($user['session_version'] ?? 0);
        if ($version !== (int) Session::get('session_version', 0)) {
            Session::delete('uid');
            Session::delete('session_version');
            return null;
        }
        $this->current = $user;
        return $this->current;
    }

    public function loginSession(array $user): void
    {
        Session::regenerate(true);
        Session::set('uid', (int) $user['id']);
        Session::set('session_version', (int) ($user['session_version'] ?? 0));
        $this->loaded  = false;
        $this->current = null;
    }

    public function logout(): void
    {
        Session::clear();
        Session::destroy();
        $this->loaded  = false;
        $this->current = null;
    }

    public function isAdmin(?array $user = null): bool
    {
        $user = $user ?: $this->user();
        return $user && 'admin' === $user['role'];
    }

    public function bumpSessionVersion(int $uid): void
    {
        User::where('id', $uid)->inc('session_version')->update();
        $version = (int) User::where('id', $uid)->value('session_version');
        Session::set('session_version', $version);
        $this->loaded  = false;
        $this->current = null;
    }

    public function csrfToken(): string
    {
        $token = (string) Session::get('csrf', '');
        if ('' === $token) {
            $token = bin2hex(random_bytes(16));
            Session::set('csrf', $token);
        }
        return $token;
    }

    public function verifyCsrf(?string $token = null): bool
    {
        if (null === $token) {
            $token = (string) request()->header('X-CSRF-Token', (string) request()->post('_csrf', ''));
        }
        $known = (string) Session::get('csrf', '');
        return '' !== $token && '' !== $known && hash_equals($known, $token);
    }

    /**
     * 仅允许站内相对路径，防止开放跳转。
     */
    public function safeNext(string $next): string
    {
        $next = trim($next);
        if ('' === $next || '/' !== $next[0] || 0 === strpos($next, '//')) {
            return '';
        }
        return ltrim($next, '/');
    }

    /**
     * @return array{ok:bool,error?:string,user?:array}
     */
    public function register(
        string $email,
        string $password,
        string $password2,
        bool $agree,
        string $emailCode = '',
        int $referrerId = 0
    ): array {
        $email = mb_strtolower(trim($email));

        if ('' === $email) {
            return ['ok' => false, 'error' => '请填写邮箱地址。'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => '邮箱格式不正确。'];
        }
        $len = mb_strlen($password);
        if ($len < 8 || $len > 72) {
            return ['ok' => false, 'error' => '密码长度需为 8-72 位。'];
        }
        if (!hash_equals($password, $password2)) {
            return ['ok' => false, 'error' => '两次输入的密码不一致。'];
        }
        if (!$agree) {
            return ['ok' => false, 'error' => '请先阅读并同意服务协议和隐私政策。'];
        }
        if ('' === trim($emailCode)) {
            return ['ok' => false, 'error' => '请先获取并填写邮箱验证码。'];
        }
        $check = $this->mail->verifyEmailCode($email, 'register', $emailCode);
        if (!$check['ok']) {
            return ['ok' => false, 'error' => $check['message']];
        }
        if (User::where('email', $email)->value('id')) {
            return ['ok' => false, 'error' => '该邮箱已被注册。'];
        }

        $display = $this->displayNameFromEmail($email);
        try {
            $user = User::create([
                'email'         => $email,
                'password_hash' => $this->hashPassword($password),
                'display_name'  => $display,
                'balance'       => '0.00',
                'role'          => 'customer',
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => '该邮箱已被注册。'];
        }

        $refSvc = app(ReferralService::class);
        $refCode = $refSvc->newCode();
        User::where('id', (int) $user->id)->update(['referral_code' => $refCode]);
        if ($referrerId > 0) {
            $refSvc->bind((int) $user->id, $referrerId);
        }
        app(LegalService::class)->recordConsent((int) $user->id, 'register');

        return [
            'ok'   => true,
            'user' => [
                'id'              => (int) $user->id,
                'session_version' => 0,
                'email'           => $email,
                'display_name'    => $display,
                'role'            => 'customer',
                'referral_code'   => $refCode,
            ],
        ];
    }

    private function displayNameFromEmail(string $email): string
    {
        $local = trim((string) strstr($email, '@', true));
        if ('' === $local) {
            $local = '用户';
        }
        return mb_substr($local, 0, 30);
    }

    /**
     * @throws \RuntimeException
     */
    public function loginByPassword(string $account, string $password): array
    {
        $account = mb_strtolower(trim($account));
        $row     = '' !== $account ? User::where('email', $account)->find() : null;
        if (!$row && '' !== $account) {
            // 兼容手机号 + 密码登录。
            $phone = SmsService::normalizePhone($account);
            if (SmsService::isValidPhone($phone)) {
                $row = User::where('phone', $phone)->find();
            }
        }
        if (!$row || !$this->verifyPassword($password, (string) $row['password_hash'])) {
            throw new \RuntimeException('邮箱或密码不正确。');
        }
        if ($this->passwordNeedsUpgrade((string) $row['password_hash'])) {
            User::where('id', (int) $row['id'])->update(['password_hash' => $this->hashPassword($password)]);
        }
        return $row->toArray();
    }

    /**
     * 手机号 + 短信验证码登录。
     *
     * @throws \RuntimeException
     */
    public function loginByPhoneCode(string $phone, string $code): array
    {
        $phone = SmsService::normalizePhone($phone);
        if (!SmsService::isValidPhone($phone)) {
            throw new \RuntimeException('请输入正确的手机号。');
        }
        $check = app(SmsService::class)->verifyCode($phone, 'login', $code);
        if (!$check['ok']) {
            throw new \RuntimeException($check['message']);
        }
        $row = User::where('phone', $phone)->find();
        if (!$row) {
            throw new \RuntimeException('该手机号尚未注册,请先注册。');
        }
        return $row->toArray();
    }

    /**
     * 手机号注册（邮箱可选）。
     *
     * @return array{ok:bool,error?:string,user?:array}
     */
    public function registerByPhone(
        string $phone,
        string $code,
        string $password,
        string $password2,
        bool $agree,
        string $email = '',
        int $referrerId = 0
    ): array {
        $phone = SmsService::normalizePhone($phone);
        $email = mb_strtolower(trim($email));

        if (!SmsService::isValidPhone($phone)) {
            return ['ok' => false, 'error' => '请输入正确的手机号。'];
        }
        if (!$agree) {
            return ['ok' => false, 'error' => '请先阅读并同意服务协议和隐私政策。'];
        }
        $len = mb_strlen($password);
        if ($len < 8 || $len > 72) {
            return ['ok' => false, 'error' => '密码长度需为 8-72 位。'];
        }
        if (!hash_equals($password, $password2)) {
            return ['ok' => false, 'error' => '两次输入的密码不一致。'];
        }
        if ('' !== $email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => '邮箱格式不正确。'];
        }
        if ('' === trim($code)) {
            return ['ok' => false, 'error' => '请先获取并填写短信验证码。'];
        }
        $check = app(SmsService::class)->verifyCode($phone, 'register', $code);
        if (!$check['ok']) {
            return ['ok' => false, 'error' => $check['message']];
        }

        if (User::where('phone', $phone)->value('id')) {
            return ['ok' => false, 'error' => '该手机号已注册，请直接登录。'];
        }
        if ('' !== $email && User::where('email', $email)->value('id')) {
            return ['ok' => false, 'error' => '该邮箱已被注册。'];
        }

        $display = '用户' . substr($phone, -4);
        try {
            $user = User::create([
                'email'             => $email,
                'phone'             => $phone,
                'phone_verified_at' => date('Y-m-d H:i:s'),
                'password_hash'     => $this->hashPassword($password),
                'display_name'      => $display,
                'balance'           => '0.00',
                'role'              => 'customer',
                'created_at'        => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => '注册失败，请稍后重试。'];
        }

        $refSvc = app(ReferralService::class);
        $refCode = $refSvc->newCode();
        User::where('id', (int) $user->id)->update(['referral_code' => $refCode]);
        if ($referrerId > 0) {
            $refSvc->bind((int) $user->id, $referrerId);
        }
        app(LegalService::class)->recordConsent((int) $user->id, 'register');

        return [
            'ok'   => true,
            'user' => [
                'id'              => (int) $user->id,
                'session_version' => 0,
                'email'           => $email,
                'phone'           => $phone,
                'display_name'    => $display,
                'role'            => 'customer',
                'referral_code'   => $refCode,
            ],
        ];
    }

    /**
     * 绑定/更换手机号。
     *
     * @return array{ok:bool,error?:string}
     */
    /**
     * 绑定/更换登录邮箱。
     *
     * @return array{ok:bool,error?:string}
     */
    public function bindEmail(array $user, string $email, string $code): array
    {
        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => '邮箱格式不正确。'];
        }
        if ('' !== (string) ($user['email'] ?? '')) {
            return ['ok' => false, 'error' => '当前账号已绑定邮箱。'];
        }
        $exists = User::where('email', $email)->where('id', '<>', (int) $user['id'])->value('id');
        if ($exists) {
            return ['ok' => false, 'error' => '该邮箱已被其他账号使用。'];
        }
        $check = $this->mail->verifyEmailCode($email, 'bind', $code);
        if (!$check['ok']) {
            return ['ok' => false, 'error' => $check['message']];
        }
        $update = ['email' => $email];
        if ('' === (string) ($user['display_name'] ?? '')) {
            $update['display_name'] = $this->displayNameFromEmail($email);
        }
        User::where('id', (int) $user['id'])->update($update);
        return ['ok' => true];
    }

    public function bindPhone(array $user, string $phone, string $code): array
    {
        $phone = SmsService::normalizePhone($phone);
        if (!SmsService::isValidPhone($phone)) {
            return ['ok' => false, 'error' => '请输入正确的手机号。'];
        }
        $check = app(SmsService::class)->verifyCode($phone, 'bind', $code);
        if (!$check['ok']) {
            return ['ok' => false, 'error' => $check['message']];
        }
        $exists = User::where('phone', $phone)->where('id', '<>', (int) $user['id'])->value('id');
        if ($exists) {
            return ['ok' => false, 'error' => '该手机号已被其他账号绑定。'];
        }
        User::where('id', (int) $user['id'])->update([
            'phone'             => $phone,
            'phone_verified_at' => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true];
    }

    /**
     * 解绑手机号（需当前密码确认）。
     *
     * @return array{ok:bool,error?:string}
     */
    public function unbindPhone(array $user, string $password): array
    {
        if (!$this->verifyPassword($password, (string) $user['password_hash'])) {
            return ['ok' => false, 'error' => '密码不正确。'];
        }
        if ('' === trim((string) ($user['email'] ?? ''))) {
            return ['ok' => false, 'error' => '未绑定邮箱时不能解绑手机号，请先绑定邮箱。'];
        }
        User::where('id', (int) $user['id'])->update(['phone' => null, 'phone_verified_at' => null]);
        return ['ok' => true];
    }

    /**
     * @throws \RuntimeException
     */
    public function loginByEmailCode(string $email, string $code): array
    {
        $check = $this->mail->verifyEmailCode($email, 'login', $code);
        if (!$check['ok']) {
            throw new \RuntimeException($check['message']);
        }
        $row = User::where('email', $email)->find();
        if (!$row) {
            throw new \RuntimeException('该邮箱尚未注册,请先注册。');
        }
        return $row->toArray();
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function resetPassword(string $email, string $code, string $password, string $password2): array
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => '请输入有效的邮箱地址。'];
        }
        if (mb_strlen($password) < 8 || mb_strlen($password) > 72) {
            return ['ok' => false, 'error' => '新密码长度需为 8-72 位。'];
        }
        if (!hash_equals($password, $password2)) {
            return ['ok' => false, 'error' => '两次输入的新密码不一致。'];
        }
        if ('' === trim($code)) {
            return ['ok' => false, 'error' => '请输入邮箱验证码。'];
        }
        $check = $this->mail->verifyEmailCode($email, 'reset', $code);
        if (!$check['ok']) {
            return ['ok' => false, 'error' => $check['message']];
        }
        $uid = (int) User::where('email', $email)->value('id');
        if (!$uid) {
            return ['ok' => false, 'error' => '该邮箱尚未注册,请先注册。'];
        }
        User::where('id', $uid)->update(['password_hash' => $this->hashPassword($password)]);
        $this->bumpSessionVersion($uid);
        return ['ok' => true];
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function changePassword(array $user, string $current, string $new, string $confirm): array
    {
        if (!$this->verifyPassword($current, (string) $user['password_hash'])) {
            return ['ok' => false, 'error' => '当前密码不正确。'];
        }
        if (mb_strlen($new) < 8 || mb_strlen($new) > 72) {
            return ['ok' => false, 'error' => '新密码长度需为 8-72 位。'];
        }
        if (!hash_equals($new, $confirm)) {
            return ['ok' => false, 'error' => '两次输入的新密码不一致。'];
        }
        User::where('id', (int) $user['id'])->update(['password_hash' => $this->hashPassword($new)]);
        $this->bumpSessionVersion((int) $user['id']);
        return ['ok' => true];
    }
}
