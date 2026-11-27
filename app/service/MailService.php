<?php
declare(strict_types=1);

namespace app\service;

use app\model\EmailCode;
use app\model\User;
use think\facade\Db;

/**
 * SMTP 发信与邮箱验证码。
 */
class MailService
{
    public function __construct(
        private SettingService $settings,
        private CryptoService $crypto
    ) {
    }

    public static function defaultCodeBody(): string
    {
        return '<div style="max-width:520px;margin:0 auto;padding:28px 20px;background:#f7f8fa;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,\'PingFang SC\',\'Microsoft YaHei\',sans-serif;color:#1d2129;">'
            . '<div style="background:#fff;border:1px solid #e5e6eb;border-radius:10px;padding:28px;">'
            . '<div style="font-size:20px;font-weight:700;margin-bottom:18px;">{brand}</div>'
            . '<p style="margin:0 0 12px;font-size:14px;line-height:1.8;">您好,您正在{brand}进行{purpose},验证码为:</p>'
            . '<div style="margin:18px 0;font-size:32px;line-height:1.2;font-weight:700;letter-spacing:8px;color:#165DFF;">{code}</div>'
            . '<p style="margin:0;color:#86909c;font-size:12px;line-height:1.8;">验证码 {expires} 分钟内有效。如非本人操作,请忽略本邮件。</p>'
            . '</div></div>';
    }

    public static function purposes(): array
    {
        return [
            'register' => '注册',
            'login'    => '登录',
            'reset'    => '重置密码',
            'bind'     => '绑定邮箱',
        ];
    }

    public function isConfigured(): bool
    {
        $host = $this->settings->mailSetting('mail_host');
        $from = $this->settings->mailSetting('mail_from');
        $user = $this->settings->mailSetting('mail_user');
        $pass = $this->crypto->decrypt($this->settings->mailSetting('mail_pass'));
        if ('' === $host || '' === $from) {
            return false;
        }
        if ('' !== $user && '' === $pass) {
            return false;
        }
        return true;
    }

    /**
     * 发送一封 HTML 邮件。
     */
    public function send(string $to, string $subject, string $html, string $text = ''): void
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('收件邮箱格式不正确。');
        }
        if (!$this->isConfigured()) {
            throw new \RuntimeException('邮件服务未配置完成,请先在后台配置 SMTP。');
        }

        $root = root_path() . 'extend/phpmailer/src/';
        require_once $root . 'Exception.php';
        require_once $root . 'PHPMailer.php';
        require_once $root . 'SMTP.php';

        $host   = $this->settings->mailSetting('mail_host');
        $port   = (int) $this->settings->mailSetting('mail_port', '465');
        $secure = $this->settings->mailSetting('mail_secure', 'ssl');
        $user   = $this->settings->mailSetting('mail_user');
        $pass   = $this->crypto->decrypt($this->settings->mailSetting('mail_pass'));
        $from   = $this->settings->mailSetting('mail_from');
        $name   = $this->settings->mailSetting('mail_from_name', $this->settings->brand());

        $mailer = new \PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mailer->isSMTP();
            $mailer->Host        = $host;
            $mailer->Port        = $port > 0 ? $port : 465;
            $mailer->SMTPAuth    = ('' !== $user);
            $mailer->Username    = $user;
            $mailer->Password    = $pass;
            $mailer->SMTPAutoTLS = ('none' !== $secure);
            if ('ssl' === $secure) {
                $mailer->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            } elseif ('tls' === $secure) {
                $mailer->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mailer->SMTPSecure = '';
            }
            $mailer->Timeout  = 20;
            $mailer->CharSet  = 'UTF-8';
            $mailer->Encoding = 'base64';
            $mailer->isHTML(true);
            $mailer->setFrom($from, $name);
            $mailer->addAddress($to);
            $mailer->Subject = $subject;
            $mailer->Body    = $html;
            $mailer->AltBody = '' !== $text ? $text : trim($this->stripHtml($html));
            $mailer->send();
        } catch (\PHPMailer\PHPMailer\Exception $e) {
            throw new \RuntimeException('邮件发送失败:' . $mailer->ErrorInfo);
        } catch (\Throwable $e) {
            throw new \RuntimeException('邮件发送失败:' . $e->getMessage());
        }
    }

    public function stripHtml(string $html): string
    {
        $text = preg_replace('/<br\s*\/?>/i', "\n", $html);
        $text = preg_replace('/<\/(p|div|h[1-6]|li)>/i', "\n", (string) $text);
        return html_entity_decode(strip_tags((string) $text), ENT_QUOTES, 'UTF-8');
    }

    /**
     * @return array{0:string,1:string}
     */
    public function codeTemplate(string $purpose, string $code, int $expires = 10): array
    {
        $purposeLabel = self::purposes()[$purpose] ?? $purpose;
        $brand        = $this->settings->brand();
        $subject      = $this->settings->mailSetting('mail_code_subject', '【{brand}】{purpose}验证码');
        $body         = $this->settings->mailSetting('mail_code_body', '');
        if ('' === trim($body)) {
            $body = self::defaultCodeBody();
        }
        $replace = [
            '{brand}'   => $brand,
            '{code}'    => $code,
            '{purpose}' => $purposeLabel,
            '{expires}' => (string) $expires,
        ];
        $subject = strtr($subject, $replace);
        $html    = strtr($body, $replace);
        if (false === strpos($html, '<')) {
            $html = '<div style="font-family:Arial,\'Microsoft YaHei\',sans-serif;font-size:14px;line-height:1.8;color:#1d2129">'
                . nl2br(htmlspecialchars($html, ENT_QUOTES, 'UTF-8')) . '</div>';
        }
        return [$subject, $html];
    }

    public function debugLog(string $email, string $purpose, string $code): void
    {
        $dir = (string) config('fubi.storage.root');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf(
            "[%s] email=%s purpose=%s code=%s ip=%s\n",
            date('Y-m-d H:i:s'),
            $email,
            $purpose,
            $code,
            request()->ip() ?: ''
        );
        @file_put_contents($dir . '/mail-debug.log', $line, FILE_APPEND | LOCK_EX);
    }

    /**
     * @return array{ok:bool,message:string,cooldown?:int,debug_code?:string}
     */
    public function sendEmailCode(string $email, string $purpose): array
    {
        $email    = trim($email);
        $purpose  = trim($purpose);
        $purposes = self::purposes();
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => '邮箱格式不正确。'];
        }
        if (!isset($purposes[$purpose])) {
            return ['ok' => false, 'message' => '验证码用途不正确。'];
        }

        $exists = User::where('email', $email)->value('id') !== null;
        if (in_array($purpose, ['register', 'bind'], true) && $exists) {
            return ['ok' => false, 'message' => 'register' === $purpose ? '该邮箱已被注册,请直接登录。' : '该邮箱已被其他账号使用。'];
        }
        if (in_array($purpose, ['login', 'reset'], true) && !$exists) {
            // 不暴露邮箱是否注册，统一返回已发送（实际不发送）。
            return ['ok' => true, 'message' => '如果该邮箱已注册，验证码已发送。', 'cooldown' => 60];
        }

        // 同 IP 每小时最多 20 次，防止被用于轰炸他人邮箱。
        $ip = (string) request()->ip();
        if ('' !== $ip) {
            $hit = app(RateLimiter::class)->hit('mail-code:ip:' . $ip, 20, 3600);
            if (!$hit['allowed']) {
                return [
                    'ok'      => false,
                    'message' => '请求过于频繁，请 ' . app(RateLimiter::class)->retryText($hit['retry']) . '后再试。',
                ];
            }
        }

        $last = EmailCode::where('email', $email)
            ->where('purpose', $purpose)
            ->order('id', 'desc')
            ->find();
        if ($last) {
            $secondsAgo = time() - strtotime((string) $last['created_at']);
            $wait       = 60 - $secondsAgo;
            if ($wait > 0) {
                return ['ok' => false, 'message' => '请 ' . $wait . ' 秒后再获取验证码。'];
            }
        }

        $hourCount = EmailCode::where('email', $email)
            ->where('purpose', $purpose)
            ->where('created_at', '>=', date('Y-m-d H:i:s', time() - 3600))
            ->count();
        if ($hourCount >= 5) {
            return ['ok' => false, 'message' => '验证码获取过于频繁,请稍后再试。'];
        }

        $code = (string) random_int(100000, 999999);
        EmailCode::where('email', $email)
            ->where('purpose', $purpose)
            ->where(function ($query) {
                $query->where('expires_at', '<', date('Y-m-d H:i:s'))
                    ->whereOr('created_at', '<', date('Y-m-d H:i:s', time() - 3600));
            })
            ->delete();

        EmailCode::create([
            'email'      => $email,
            'purpose'    => $purpose,
            'code_hash'  => password_hash($code, PASSWORD_BCRYPT),
            'expires_at' => date('Y-m-d H:i:s', time() + 600),
            'attempts'   => 0,
            'ip'         => substr((string) request()->ip(), 0, 45),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if ('1' === $this->settings->mailSetting('mail_debug', '0')) {
            $this->debugLog($email, $purpose, $code);
            return [
                'ok'         => true,
                'message'    => '调试模式:验证码已写入 storage/mail-debug.log。',
                'cooldown'   => 60,
                'debug_code' => config('fubi.debug') ? $code : null,
            ];
        }

        try {
            [$subject, $html] = $this->codeTemplate($purpose, $code, 10);
            $this->send($email, $subject, $html);
        } catch (\Throwable $e) {
            EmailCode::where('email', $email)->where('purpose', $purpose)->delete();
            return ['ok' => false, 'message' => '验证码发送失败,请稍后重试或联系管理员。'];
        }

        return ['ok' => true, 'message' => '验证码已发送,请查收邮件。', 'cooldown' => 60];
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public function verifyEmailCode(string $email, string $purpose, string $code): array
    {
        $email   = trim($email);
        $purpose = trim($purpose);
        $code    = trim($code);
        if ('' === $code) {
            return ['ok' => false, 'message' => '请输入邮箱验证码。'];
        }

        $row = EmailCode::where('email', $email)
            ->where('purpose', $purpose)
            ->where('expires_at', '>', date('Y-m-d H:i:s'))
            ->order('id', 'desc')
            ->find();
        if (!$row) {
            return ['ok' => false, 'message' => '验证码已过期,请重新获取。'];
        }
        if ((int) $row['attempts'] >= 5) {
            return ['ok' => false, 'message' => '验证码尝试次数过多,请重新获取。'];
        }

        $attempts = (int) $row['attempts'] + 1;
        EmailCode::where('id', (int) $row['id'])->update(['attempts' => $attempts]);

        if (!password_verify($code, (string) $row['code_hash'])) {
            $left = 5 - $attempts;
            return [
                'ok'      => false,
                'message' => $left > 0 ? '验证码不正确,还可尝试 ' . $left . ' 次。' : '验证码尝试次数过多,请重新获取。',
            ];
        }

        EmailCode::where('email', $email)->where('purpose', $purpose)->delete();
        return ['ok' => true, 'message' => '验证码正确。'];
    }
}
