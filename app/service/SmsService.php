<?php
declare(strict_types=1);

namespace app\service;

use app\model\SmsCode;
use app\model\User;

/**
 * 短信验证码与手机号认证。
 *
 * 支持三种通道：
 * - aliyun：阿里云短信（SendSms，RPC 签名）
 * - http：自定义 HTTP 网关，POST/GET 提交 phone/code/sign/template
 * - debug：不发短信，验证码写入 storage/sms-debug.log（本地联调用）
 */
class SmsService
{
    public function __construct(
        private SettingService $settings,
        private CryptoService $crypto,
        private RateLimiter $limiter,
        private PluginService $plugins
    ) {
    }

    public static function purposes(): array
    {
        return [
            'register' => '注册',
            'login'    => '登录',
            'reset'    => '重置密码',
            'bind'     => '绑定手机',
        ];
    }

    /**
     * 规范化中国大陆手机号（去空格/横线，兼容 +86 前缀）。
     */
    public static function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s\-()]/', '', trim($phone)) ?? '';
        if (0 === strpos($phone, '+86')) {
            $phone = substr($phone, 3);
        } elseif (0 === strpos($phone, '86') && 13 === strlen($phone)) {
            $phone = substr($phone, 2);
        }
        return $phone;
    }

    public static function isValidPhone(string $phone): bool
    {
        return 1 === preg_match('/^1[3-9]\d{9}$/', self::normalizePhone($phone));
    }

    private function setting(string $key, string $default = ''): string
    {
        return $this->settings->get($key, $default);
    }

    public function enabled(): bool
    {
        return '1' === $this->setting('sms_enabled', '0') && '' !== $this->provider();
    }

    public function provider(): string
    {
        return strtolower($this->plugins->firstEnabled('sms'));
    }

    public function isConfigured(): bool
    {
        if (!$this->enabled()) {
            return false;
        }
        $provider = $this->provider();
        if ('' === $provider) {
            return false;
        }
        if ('debug' === $provider) {
            return true;
        }
        if ('aliyun' === $provider) {
            return '' !== $this->setting('sms_ak') && '' !== $this->crypto->decrypt($this->setting('sms_sk'))
                && '' !== $this->setting('sms_sign') && '' !== $this->setting('sms_template_code');
        }
        if ('chuanglan' === $provider) {
            return '' !== $this->setting('sms_cl_account')
                && '' !== $this->crypto->decrypt($this->setting('sms_cl_password'))
                && '' !== $this->setting('sms_cl_template');
        }
        if ('http' !== $provider) {
            try {
                $plugin = $this->plugins->make('sms', $provider);
                return $plugin && $plugin->isConfigured();
            } catch (\Throwable $e) {
                return false;
            }
        }
        return '' !== $this->setting('sms_http_url');
    }

    public function phoneLoginEnabled(): bool
    {
        return $this->enabled() && '1' === $this->setting('phone_login_enabled', '0');
    }

    public function phoneRegisterEnabled(): bool
    {
        return $this->enabled() && '1' === $this->setting('phone_register_enabled', '0');
    }

    /**
     * @return array{ok:bool,message:string,cooldown?:int,debug_code?:string}
     */
    public function sendCode(string $phone, string $purpose): array
    {
        $phone    = self::normalizePhone($phone);
        $purpose  = trim($purpose);
        $purposes = self::purposes();
        if (!self::isValidPhone($phone)) {
            return ['ok' => false, 'message' => '请输入正确的手机号。'];
        }
        if (!isset($purposes[$purpose])) {
            return ['ok' => false, 'message' => '验证码用途不正确。'];
        }
        if (!$this->enabled()) {
            return ['ok' => false, 'message' => '短信服务未开启，请联系客服。'];
        }
        if (!$this->isConfigured()) {
            return ['ok' => false, 'message' => '短信服务未配置完成，请联系管理员。'];
        }

        $exists = User::where('phone', $phone)->value('id') !== null;
        if ('register' === $purpose && $exists) {
            // 不暴露号码是否已注册，统一提示验证码已发送（实际不发送）。
            return ['ok' => true, 'message' => '如果该手机号可用，验证码已发送。', 'cooldown' => 60];
        }
        if (in_array($purpose, ['login', 'reset'], true) && !$exists) {
            return ['ok' => true, 'message' => '如果该手机号可用，验证码已发送。', 'cooldown' => 60];
        }
        if ('bind' === $purpose && $exists) {
            return ['ok' => false, 'message' => '该手机号已被其他账号绑定。'];
        }

        // 频率限制：同号码 60 秒、每小时 5 条；同 IP 每小时 20 条。
        $ip  = (string) request()->ip();
        $now = time();
        $last = SmsCode::where('phone', $phone)->where('purpose', $purpose)->order('id', 'desc')->find();
        if ($last) {
            $wait = 60 - ($now - strtotime((string) $last['created_at']));
            if ($wait > 0) {
                return ['ok' => false, 'message' => '请 ' . $wait . ' 秒后再获取验证码。'];
            }
        }
        $hourCount = SmsCode::where('phone', $phone)->where('purpose', $purpose)
            ->where('created_at', '>=', date('Y-m-d H:i:s', $now - 3600))->count();
        if ($hourCount >= 5) {
            return ['ok' => false, 'message' => '验证码获取过于频繁，请稍后再试。'];
        }
        if ('' !== $ip) {
            $ipHit = $this->limiter->hit('sms:ip:' . $ip, 20, 3600);
            if (!$ipHit['allowed']) {
                return ['ok' => false, 'message' => '请求过于频繁，请 ' . $this->limiter->retryText($ipHit['retry']) . '后再试。'];
            }
        }

        $code = (string) random_int(100000, 999999);
        SmsCode::where('phone', $phone)->where('purpose', $purpose)
            ->where(function ($query) {
                $query->where('expires_at', '<', date('Y-m-d H:i:s'))
                    ->whereOr('created_at', '<', date('Y-m-d H:i:s', time() - 3600));
            })->delete();
        SmsCode::create([
            'phone'      => $phone,
            'purpose'    => $purpose,
            'code_hash'  => password_hash($code, PASSWORD_BCRYPT),
            'expires_at' => date('Y-m-d H:i:s', $now + 600),
            'attempts'   => 0,
            'ip'         => substr($ip, 0, 45),
            'created_at' => date('Y-m-d H:i:s', $now),
        ]);

        if ('debug' === $this->provider() || '1' === $this->setting('sms_debug', '0')) {
            $this->debugLog($phone, $purpose, $code);
            return [
                'ok'         => true,
                'message'    => '调试模式：验证码已写入 storage/sms-debug.log。',
                'cooldown'   => 60,
                'debug_code' => config('fubi.debug') ? $code : null,
            ];
        }

        try {
            $this->deliver($phone, $code, $purpose);
        } catch (\Throwable $e) {
            SmsCode::where('phone', $phone)->where('purpose', $purpose)->delete();
            return ['ok' => false, 'message' => '短信发送失败：' . $e->getMessage()];
        }

        return ['ok' => true, 'message' => '验证码已发送，请查收短信。', 'cooldown' => 60];
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public function verifyCode(string $phone, string $purpose, string $code): array
    {
        $phone = self::normalizePhone($phone);
        $code  = trim($code);
        if ('' === $code) {
            return ['ok' => false, 'message' => '请输入短信验证码。'];
        }
        $row = SmsCode::where('phone', $phone)->where('purpose', trim($purpose))
            ->where('expires_at', '>', date('Y-m-d H:i:s'))
            ->order('id', 'desc')->find();
        if (!$row) {
            return ['ok' => false, 'message' => '验证码已过期，请重新获取。'];
        }
        if ((int) $row['attempts'] >= 5) {
            return ['ok' => false, 'message' => '验证码尝试次数过多，请重新获取。'];
        }
        $attempts = (int) $row['attempts'] + 1;
        SmsCode::where('id', (int) $row['id'])->update(['attempts' => $attempts]);
        if (!password_verify($code, (string) $row['code_hash'])) {
            $left = 5 - $attempts;
            return [
                'ok'      => false,
                'message' => $left > 0 ? '验证码不正确，还可尝试 ' . $left . ' 次。' : '验证码尝试次数过多，请重新获取。',
            ];
        }
        SmsCode::where('id', (int) $row['id'])->delete();
        return ['ok' => true, 'message' => '验证通过'];
    }

    private function debugLog(string $phone, string $purpose, string $code): void
    {
        $dir = (string) config('fubi.storage.root');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $line = sprintf(
            "[%s] phone=%s purpose=%s code=%s ip=%s\n",
            date('Y-m-d H:i:s'),
            $phone,
            $purpose,
            $code,
            request()->ip() ?: ''
        );
        @file_put_contents($dir . '/sms-debug.log', $line, FILE_APPEND | LOCK_EX);
    }

    private function deliver(string $phone, string $code, string $purpose): void
    {
        $provider = $this->provider();
        if ('' === $provider) {
            throw new \RuntimeException('短信接口未启用');
        }
        if ('aliyun' === $provider) {
            $this->sendAliyun($phone, $code);
            return;
        }
        if ('chuanglan' === $provider) {
            $this->sendChuanglan($phone, $code);
            return;
        }
        if ('http' === $provider) {
            $this->sendHttp($phone, $code);
            return;
        }
        $plugin = $this->plugins->make('sms', $provider);
        if (!$plugin) {
            throw new \RuntimeException('短信插件加载失败');
        }
        $plugin->send($phone, $code, $purpose);
    }

    /**
     * 发送通知类短信（非验证码）。失败返回 false，不抛异常，避免影响主流程。
     *
     * @return array{ok:bool,message:string}
     */
    public function sendNotice(string $phone, string $content): array
    {
        $phone = self::normalizePhone($phone);
        $content = trim($content);
        if (!self::isValidPhone($phone)) {
            return ['ok' => false, 'message' => '手机号格式不正确'];
        }
        if ('' === $content) {
            return ['ok' => false, 'message' => '短信内容为空'];
        }
        if (!$this->enabled() || !$this->isConfigured()) {
            return ['ok' => false, 'message' => '短信服务未启用或未配置'];
        }
        // 同一号码每天最多 10 条通知短信，避免异常循环造成短信轰炸。
        $hit = $this->limiter->hit('sms-notice:phone:' . $phone, 10, 86400);
        if (!$hit['allowed']) {
            return ['ok' => false, 'message' => '该号码今日通知短信已达上限'];
        }

        $provider = $this->provider();
        try {
            if ('debug' === $provider) {
                $this->debugLog($phone, 'notice', $content);
                return ['ok' => true, 'message' => '调试模式：通知内容已写入日志'];
            }
            if ('chuanglan' === $provider) {
                $sign = $this->setting('sms_sign');
                $template = $this->setting('sms_notify_template', '【{sign}】{content}');
                $message = strtr($template, ['{sign}' => $sign, '{content}' => $content]);
                $this->sendChuanglan($phone, '', $message);
                return ['ok' => true, 'message' => '已发送'];
            }
            if ('http' === $provider) {
                $this->sendHttp($phone, '', ['content' => $content, 'type' => 'notice']);
                return ['ok' => true, 'message' => '已发送'];
            }
            if ('aliyun' === $provider) {
                $template = $this->setting('sms_notify_template_code');
                if ('' === $template) {
                    return ['ok' => false, 'message' => '未配置通知短信模板 Code'];
                }
                $this->sendAliyun($phone, '', $template, json_encode(['content' => $content], JSON_UNESCAPED_UNICODE));
                return ['ok' => true, 'message' => '已发送'];
            }
            return ['ok' => false, 'message' => '当前短信插件不支持通知短信'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    private function sendAliyun(string $phone, string $code, string $templateCode = '', string $templateParam = ''): void
    {
        $ak       = $this->setting('sms_ak');
        $sk       = $this->crypto->decrypt($this->setting('sms_sk'));
        $sign     = $this->setting('sms_sign');
        $template = '' !== $templateCode ? $templateCode : $this->setting('sms_template_code');
        if ('' === $ak || '' === $sk || '' === $sign || '' === $template) {
            throw new \RuntimeException('阿里云短信参数不完整');
        }
        $param = '' !== $templateParam ? $templateParam : $this->setting('sms_template_param', '{"code":"{code}"}');
        $param = str_replace('{code}', $code, $param);
        if ('' === trim($param)) {
            $param = json_encode(['code' => $code], JSON_UNESCAPED_UNICODE);
        }

        $params = [
            'AccessKeyId'      => $ak,
            'Action'           => 'SendSms',
            'Format'           => 'JSON',
            'PhoneNumbers'     => $phone,
            'RegionId'         => 'cn-hangzhou',
            'SignName'         => $sign,
            'SignatureMethod'  => 'HMAC-SHA1',
            'SignatureNonce'   => bin2hex(random_bytes(12)),
            'SignatureVersion' => '1.0',
            'TemplateCode'     => $template,
            'TemplateParam'    => $param,
            'Timestamp'        => gmdate('Y-m-d\TH:i:s\Z'),
            'Version'          => '2017-05-25',
        ];
        ksort($params);
        $pairs = [];
        foreach ($params as $k => $v) {
            $pairs[] = $this->percentEncode($k) . '=' . $this->percentEncode((string) $v);
        }
        $canonical   = implode('&', $pairs);
        $stringToSign = 'GET&' . $this->percentEncode('/') . '&' . $this->percentEncode($canonical);
        $signature    = base64_encode(hash_hmac('sha1', $stringToSign, $sk . '&', true));
        $url          = 'https://dysmsapi.aliyuncs.com/?Signature=' . $this->percentEncode($signature) . '&' . $canonical;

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
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (false === $body) {
            throw new \RuntimeException('无法连接短信网关：' . $err);
        }
        $json = json_decode((string) $body, true);
        if (!is_array($json)) {
            throw new \RuntimeException('短信网关返回异常（HTTP ' . $http . '）');
        }
        if ('OK' !== (string) ($json['Code'] ?? '')) {
            throw new \RuntimeException((string) ($json['Message'] ?? ('错误码 ' . ($json['Code'] ?? ''))));
        }
    }

    /**
     * 创蓝云智（253.com）短信。
     *
     * 默认调用 https://smssh1.253.com/msg/send/json：
     * POST JSON {account,password,msg,phone,report}，返回 {code:"0",msg:"ok",...}。
     * 老账号若使用 HttpBatchSendSM 文本接口，把地址改成
     * https://smssh1.253.com/msg/HttpBatchSendSM 即可，本方法会解析文本结果。
     */
    private function sendChuanglan(string $phone, string $code, string $message = ''): void
    {
        $account = $this->setting('sms_cl_account');
        $pass    = $this->crypto->decrypt($this->setting('sms_cl_password'));
        if ('' === $account || '' === $pass) {
            throw new \RuntimeException('创蓝云智账号或密码未配置');
        }
        if ('' !== $message) {
            $msg = $message;
        } else {
            $template = $this->setting('sms_cl_template', '【{sign}】您的验证码是{code}，{expires}分钟内有效，请勿泄露。');
            $sign     = $this->setting('sms_sign');
            $msg      = strtr($template, [
                '{code}'    => $code,
                '{sign}'    => $sign,
                '{expires}' => '10',
            ]);
        }
        if ('' === trim($msg)) {
            throw new \RuntimeException('创蓝短信内容为空');
        }

        $url = trim($this->setting('sms_cl_url', 'https://smssh1.253.com/msg/send/json'));
        if ('' === $url) {
            $url = 'https://smssh1.253.com/msg/send/json';
        }

        $ch = curl_init($url);
        if (false !== stripos($url, 'HttpBatchSendSM')) {
            // 旧版文本接口：form 表单提交，返回 "时间,结果码\n消息ID"。
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => http_build_query([
                    'account'    => $account,
                    'pswd'       => $pass,
                    'mobile'     => $phone,
                    'msg'        => $msg,
                    'needstatus' => 'true',
                ]),
            ]);
        } else {
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT        => 20,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode([
                    'account'  => $account,
                    'password' => $pass,
                    'msg'      => $msg,
                    'phone'    => $phone,
                    'report'   => 'true',
                ], JSON_UNESCAPED_UNICODE),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json; charset=utf-8', 'Accept: application/json'],
            ]);
        }

        $body = curl_exec($ch);
        $err  = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (false === $body) {
            throw new \RuntimeException('无法连接创蓝短信网关：' . $err);
        }
        if ($http < 200 || $http >= 300) {
            throw new \RuntimeException('创蓝短信网关返回 HTTP ' . $http);
        }

        $text = trim((string) $body);
        $json = json_decode($text, true);
        if (is_array($json)) {
            $code2 = (string) ($json['code'] ?? '');
            if ('0' !== $code2 && '200' !== $code2) {
                throw new \RuntimeException((string) ($json['msg'] ?? ('错误码 ' . $code2)));
            }
            return;
        }

        // 文本结果：第一行 "yyyyMMddHHmmss,结果码"，结果码 0 表示成功。
        $firstLine = strtok($text, "\r\n") ?: $text;
        $parts     = explode(',', $firstLine);
        $result    = trim((string) ($parts[1] ?? ''));
        if ('0' !== $result) {
            throw new \RuntimeException('创蓝短信发送失败（结果码 ' . ($result !== '' ? $result : $text) . '）');
        }
    }

    private function sendHttp(string $phone, string $code, array $extra = []): void
    {
        $url = $this->setting('sms_http_url');
        if ('' === $url) {
            throw new \RuntimeException('短信网关地址未配置');
        }
        $payload = array_merge([
            'phone'      => $phone,
            'code'       => $code,
            'sign'       => $this->setting('sms_sign'),
            'template'   => $this->setting('sms_template_code'),
            'expires_in' => 600,
        ], $extra);
        $method = strtoupper($this->setting('sms_http_method', 'POST')) === 'GET' ? 'GET' : 'POST';
        $target = $url;
        $ch     = curl_init();
        $opts   = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ];
        if ('GET' === $method) {
            $target .= (false === strpos($target, '?') ? '?' : '&') . http_build_query($payload);
        } else {
            $opts[CURLOPT_POST]       = true;
            $opts[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE);
            $opts[CURLOPT_HTTPHEADER] = ['Accept: application/json', 'Content-Type: application/json'];
        }
        curl_setopt($ch, CURLOPT_URL, $target);
        curl_setopt_array($ch, $opts);
        $body = curl_exec($ch);
        $err  = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (false === $body) {
            throw new \RuntimeException('无法连接短信网关：' . $err);
        }
        if ($http < 200 || $http >= 300) {
            throw new \RuntimeException('短信网关返回 HTTP ' . $http);
        }
    }

    private function percentEncode(string $value): string
    {
        return str_replace(['+', '*', '%7E'], ['%20', '%2A', '~'], rawurlencode($value));
    }
}
