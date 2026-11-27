<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Cache;

/**
 * 百度智能云 · 人脸实名认证 V3。
 *
 * 校验姓名 + 身份证号 + 人脸照片是否与权威数据源一致。
 * POST https://aip.baidubce.com/rest/2.0/face/v3/person/verify
 * 鉴权：https://aip.baidubce.com/oauth/2.0/token
 */
class BaiduRealnameService
{
    private const TOKEN_URL = 'https://aip.baidubce.com/oauth/2.0/token';
    private const VERIFY    = 'https://aip.baidubce.com/rest/2.0/face/v3/person/verify';
    private const MINGJING  = 'https://aip.baidubce.com/rest/2.0/face/v4/mingjing/verify';
    private const H5_GENERATE = 'https://aip.baidubce.com/rpc/2.0/brain/solution/faceprint/verifyToken/generate';
    private const H5_IDCARD   = 'https://aip.baidubce.com/rpc/2.0/brain/solution/faceprint/idcard/submit';
    private const H5_RESULT   = 'https://aip.baidubce.com/rpc/2.0/brain/solution/faceprint/result/detail';
    private const H5_PAGE     = 'https://brain.baidu.com/face/print/';

    /** 接口/额度/鉴权层面的错误：不是用户填错，应转人工审核而非驳回。 */
    private const CONFIG_ERRORS = [4, 6, 17, 18, 100, 110, 216101, 282103];

    /** 常见错误码说明，便于后台看原因。 */
    private const ERRORS = [
        4 => '请求量超限：免费额度已用尽或未开通付费',
        6 => '无权限使用该接口：请在百度智能云控制台为该应用勾选对应的人脸实名认证接口',
        17 => '日调用量超限',
        18 => 'QPS 超限',
        100 => 'access_token 无效',
        110 => 'access_token 过期',
        216015 => '参数不合法',
        216101 => '缺少必要参数',
        216202 => '照片过大',
        216203 => '照片过小',
        216400 => '图片解析失败',
        216401 => '图片中没有人脸',
        216402 => '未检测到人脸',
        222202 => '图片中没有人脸',
        222203 => '无法解析人脸',
        222022 => '身份证号格式错误',
        222025 => '姓名与身份证号不匹配',
        222351 => '姓名格式错误',
        222352 => '身份证号校验失败',
        222360 => '库中无此号，请到户籍所在地核验',
        282103 => '权限不足，请检查是否已购买该接口',
    ];

    public function __construct(private SettingService $settings, private PluginService $plugins, private CryptoService $crypto)
    {
    }

    public function enabled(): bool
    {
        $v = (string) $this->settings->get('realname_enabled', '');
        if ('' === $v) {
            // 兼容旧配置：原先只有百度一个开关。
            $v = (string) $this->settings->get('realname_baidu_enabled', '0');
        }
        return '1' === $v && $this->plugins->isEnabled('realname', $this->provider());
    }

    /** 核验接口：v4 = 意愿核身（权威库）接口，v3 = 人脸实名认证 V3，h5 = 意愿核身 H5 方案。 */
    public function mode(): string
    {
        $mode = (string) $this->settings->get('realname_baidu_mode', 'v4');
        return in_array($mode, ['v3', 'v4', 'h5'], true) ? $mode : 'v4';
    }

    public function planId(): int
    {
        return (int) $this->settings->get('realname_baidu_plan_id', '0');
    }

    /** 意愿核验问题；留空表示不覆盖方案配置（由百度方案自身决定）。 */
    public function willText(): string
    {
        return trim((string) $this->settings->get('realname_baidu_will_text', ''));
    }

    public function willAnswer(): string
    {
        return trim((string) $this->settings->get('realname_baidu_will_answer', ''));
    }

    /** 身份信息录入方式：self = 用户在 H5 页面自主填写/OCR，assigned = 后台预先上报。 */
    public function idMode(): string
    {
        $v = (string) $this->settings->get('realname_baidu_id_mode', 'self');
        return 'assigned' === $v ? 'assigned' : 'self';
    }

    public function threshold(): float
    {
        $v = (float) $this->settings->get('realname_baidu_threshold', '80');
        return $v > 0 ? $v : 80.0;
    }

    /** 当前使用的实名服务商：baidu | aliyun | tencent。 */
    public function provider(): string
    {
        $p = (string) $this->settings->get('realname_provider', 'baidu');
        return in_array($p, ['baidu', 'alipay', 'aliyun', 'tencent'], true) ? $p : 'baidu';
    }

    /** 当前服务商是否已具备可用凭证（用于决定是否走自动核验）。 */
    public function isReady(): bool
    {
        if (!$this->enabled()) {
            return false;
        }
        switch ($this->provider()) {
            case 'aliyun':
                return '' !== (string) $this->settings->get('realname_aliyun_ak')
                    && '' !== (string) $this->settings->get('realname_aliyun_sk');
            case 'tencent':
                return '' !== (string) $this->settings->get('realname_tencent_sid')
                    && '' !== (string) $this->settings->get('realname_tencent_skey');
            default:
                return '' !== (string) $this->settings->get('realname_baidu_ak')
                    && '' !== (string) $this->settings->get('realname_baidu_sk');
        }
    }

    public function baiduEnabled(): bool
    {
        return '1' === $this->settings->get('realname_baidu_enabled', '0');
    }

    public function settings(): array
    {
        return [
            'enabled'  => $this->enabled(),
            'provider' => $this->provider(),
            'baidu'    => [
                'enabled'     => $this->baiduEnabled(),
                'ak'          => (string) $this->settings->get('realname_baidu_ak'),
                'sk_set'      => '' !== (string) $this->settings->get('realname_baidu_sk'),
                'threshold'   => $this->threshold(),
                'mode'        => $this->mode(),
                'plan_id'     => $this->planId(),
                'id_mode'     => $this->idMode(),
                'will_text'   => $this->willText(),
                'will_answer' => $this->willAnswer(),
            ],
            'alipay'   => [
                'app_id'          => (string) $this->settings->get('realname_alipay_app_id'),
                'private_key_set' => '' !== (string) $this->settings->get('realname_alipay_private_key'),
                'public_key'      => (string) $this->settings->get('realname_alipay_public_key'),
                'gateway'         => (string) $this->settings->get('realname_alipay_gateway', 'https://openapi.alipay.com/gateway.do'),
                'biz_code'        => (string) $this->settings->get('realname_alipay_biz_code', 'SMART_FACE'),
                'sign_type'       => (string) $this->settings->get('realname_alipay_sign_type', 'RSA2'),
            ],
            'aliyun'   => [
                'ak'       => (string) $this->settings->get('realname_aliyun_ak'),
                'sk_set'   => '' !== (string) $this->settings->get('realname_aliyun_sk'),
                'scene'    => (string) $this->settings->get('realname_aliyun_scene'),
                'endpoint' => (string) $this->settings->get('realname_aliyun_endpoint', 'cloudauth.aliyuncs.com'),
            ],
            'tencent'  => [
                'sid'      => (string) $this->settings->get('realname_tencent_sid'),
                'skey_set' => '' !== (string) $this->settings->get('realname_tencent_skey'),
                'region'   => (string) $this->settings->get('realname_tencent_region', 'ap-guangzhou'),
                'rule'     => (string) $this->settings->get('realname_tencent_rule'),
                'endpoint' => (string) $this->settings->get('realname_tencent_endpoint', 'faceid.tencentcloudapi.com'),
            ],
        ];
    }

    public function save(array $data): void
    {
        $this->settings->set('realname_enabled', !empty($data['enabled']) ? '1' : '0');

        $provider = (string) ($data['provider'] ?? 'baidu');
        $provider = in_array($provider, ['baidu', 'alipay', 'aliyun', 'tencent'], true) ? $provider : 'baidu';
        $this->settings->set('realname_provider', $provider);

        // 百度
        if (array_key_exists('baidu_enabled', $data)) {
            $this->settings->set('realname_baidu_enabled', !empty($data['baidu_enabled']) ? '1' : '0');
        }
        $mode = (string) ($data['mode'] ?? '');
        $this->settings->set('realname_baidu_mode', in_array($mode, ['v3', 'v4', 'h5'], true) ? $mode : 'v4');
        $this->settings->set('realname_baidu_ak', trim((string) ($data['ak'] ?? '')));
        $sk = trim((string) ($data['sk'] ?? ''));
        if ('' !== $sk) {
            $this->settings->set('realname_baidu_sk', $sk);
        }
        $threshold = (float) ($data['threshold'] ?? 80);
        $threshold = max(50.0, min(100.0, $threshold > 0 ? $threshold : 80));
        $this->settings->set('realname_baidu_threshold', (string) $threshold);
        $this->settings->set('realname_baidu_plan_id', (string) max(0, (int) ($data['plan_id'] ?? 0)));
        $idMode = (string) ($data['id_mode'] ?? 'self');
        $this->settings->set('realname_baidu_id_mode', 'assigned' === $idMode ? 'assigned' : 'self');
        $this->settings->set('realname_baidu_will_text', mb_substr(trim((string) ($data['will_text'] ?? '')), 0, 150));
        $this->settings->set('realname_baidu_will_answer', mb_substr(trim((string) ($data['will_answer'] ?? '')), 0, 10));

        // 支付宝芝麻信用
        if (array_key_exists('alipay_app_id', $data)) {
            $this->settings->set('realname_alipay_app_id', trim((string) $data['alipay_app_id']));
        }
        $alipayPrivate = trim((string) ($data['alipay_private_key'] ?? ''));
        if ('' !== $alipayPrivate) {
            $this->settings->set('realname_alipay_private_key', $this->crypto->encrypt($alipayPrivate, 'realname_alipay'));
        }
        if (array_key_exists('alipay_public_key', $data)) {
            $this->settings->set('realname_alipay_public_key', trim((string) $data['alipay_public_key']));
        }
        if (array_key_exists('alipay_gateway', $data)) {
            $gateway = trim((string) $data['alipay_gateway']);
            $this->settings->set('realname_alipay_gateway', filter_var($gateway, FILTER_VALIDATE_URL) ? $gateway : 'https://openapi.alipay.com/gateway.do');
        }
        if (array_key_exists('alipay_biz_code', $data)) {
            $bizCode = (string) $data['alipay_biz_code'];
            $this->settings->set('realname_alipay_biz_code', in_array($bizCode, ['SMART_FACE', 'FACE', 'CERT_PHOTO', 'CERT_PHOTO_FACE'], true) ? $bizCode : 'SMART_FACE');
        }
        if (array_key_exists('alipay_sign_type', $data)) {
            $this->settings->set('realname_alipay_sign_type', 'RSA' === strtoupper((string) $data['alipay_sign_type']) ? 'RSA' : 'RSA2');
        }

        // 阿里云（未提交的字段保持原值，避免切换服务商时互相覆盖）
        if (array_key_exists('aliyun_ak', $data)) {
            $this->settings->set('realname_aliyun_ak', trim((string) $data['aliyun_ak']));
        }
        $aliSk = trim((string) ($data['aliyun_sk'] ?? ''));
        if ('' !== $aliSk) {
            $this->settings->set('realname_aliyun_sk', $aliSk);
        }
        if (array_key_exists('aliyun_scene', $data)) {
            $this->settings->set('realname_aliyun_scene', trim((string) $data['aliyun_scene']));
        }
        if (array_key_exists('aliyun_endpoint', $data)) {
            $this->settings->set('realname_aliyun_endpoint', trim((string) $data['aliyun_endpoint']) ?: 'cloudauth.aliyuncs.com');
        }

        // 腾讯云
        if (array_key_exists('tencent_sid', $data)) {
            $this->settings->set('realname_tencent_sid', trim((string) $data['tencent_sid']));
        }
        $txSk = trim((string) ($data['tencent_skey'] ?? ''));
        if ('' !== $txSk) {
            $this->settings->set('realname_tencent_skey', $txSk);
        }
        if (array_key_exists('tencent_region', $data)) {
            $this->settings->set('realname_tencent_region', trim((string) $data['tencent_region']) ?: 'ap-guangzhou');
        }
        if (array_key_exists('tencent_rule', $data)) {
            $this->settings->set('realname_tencent_rule', trim((string) $data['tencent_rule']));
        }
        if (array_key_exists('tencent_endpoint', $data)) {
            $this->settings->set('realname_tencent_endpoint', trim((string) $data['tencent_endpoint']) ?: 'faceid.tencentcloudapi.com');
        }

        Cache::delete($this->tokenCacheKey());

        // 与接口插件状态保持一致。
        $enabled = '1' === $this->settings->get('realname_enabled', '0');
        if ($enabled) {
            if (in_array($provider, ['baidu', 'alipay'], true)) {
                $this->plugins->activate('realname', $provider);
            }
        } else {
            foreach ($this->plugins->enabledCodes('realname') as $code) {
                $this->plugins->toggle('realname', $code);
            }
        }
    }

    private function tokenCacheKey(): string
    {
        return 'baidu_face_token_' . md5($this->settings->get('realname_baidu_ak') . '|' . $this->settings->get('realname_baidu_sk'));
    }

    public function accessToken(bool $force = false): string
    {
        $ak = $this->settings->get('realname_baidu_ak');
        $sk = $this->settings->get('realname_baidu_sk');
        if ('' === $ak || '' === $sk) {
            throw new \RuntimeException('未配置百度云 API Key / Secret Key');
        }
        if (!$force) {
            $cached = (string) Cache::get($this->tokenCacheKey(), '');
            if ('' !== $cached) {
                return $cached;
            }
        }
        $res = $this->http(self::TOKEN_URL, [
            'grant_type'    => 'client_credentials',
            'client_id'     => $ak,
            'client_secret' => $sk,
        ], [], 'POST', false);
        $token = (string) ($res['access_token'] ?? '');
        if ('' === $token) {
            $msg = (string) ($res['error_description'] ?? ($res['error'] ?? '获取 access_token 失败'));
            throw new \RuntimeException('百度鉴权失败:' . $msg);
        }
        $ttl = (int) ($res['expires_in'] ?? 2592000);
        Cache::set($this->tokenCacheKey(), $token, max(600, $ttl - 3600));
        return $token;
    }

    /**
     * 人脸实名认证：按后台选择的接口核验。
     *
     * @param string $imageBase64 纯 base64（不要带 data: 前缀）
     * @return array{ok:bool,passed:bool,score:float,msg:string,source:string,detail:array,raw:array}
     */
    public function verify(string $name, string $idCard, string $imageBase64): array
    {
        $mode = $this->mode();
        $res  = 'v4' === $mode
            ? $this->verifyV4($name, $idCard, $imageBase64)
            : $this->verifyV3($name, $idCard, $imageBase64);

        return [
            'ok'     => !empty($res['ok']),
            'passed' => !empty($res['passed']),
            'score'  => (float) $res['score'],
            'msg'    => (string) $res['msg'],
            'source' => $mode,
            'detail' => [
                $mode => [
                    'ok'     => !empty($res['ok']),
                    'passed' => !empty($res['passed']),
                    'score'  => (float) $res['score'],
                    'msg'    => (string) $res['msg'],
                ],
            ],
            'raw'    => $res['raw'] ?? [],
        ];
    }

    /**
     * 人脸实名认证 V3。
     *
     * @return array{ok:bool,passed:bool,score:float,msg:string,raw:array}
     */
    public function verifyV3(string $name, string $idCard, string $imageBase64): array
    {
        $token = $this->accessToken();
        $res   = $this->http(self::VERIFY . '?access_token=' . urlencode($token), [
            'image'            => $imageBase64,
            'image_type'       => 'BASE64',
            'id_card_number'   => $idCard,
            'name'             => $name,
            'quality_control'  => 'NORMAL',
            'liveness_control' => 'NORMAL',
        ], [], 'POST', true);

        return $this->judge($res);
    }

    /**
     * 人脸实名认证 V4（意愿核身·权威库）。
     *
     * @return array{ok:bool,passed:bool,score:float,msg:string,source:string,code:int,raw:array}
     */
    public function verifyV4(string $name, string $idCard, string $imageBase64): array
    {
        $token = $this->accessToken();
        $res   = $this->http(self::MINGJING . '?access_token=' . urlencode($token), [
            'image'            => $imageBase64,
            'image_type'       => 'BASE64',
            'id_card_number'   => $idCard,
            'name'             => $name,
            'quality_control'  => 'LOW',
            'liveness_control' => 'NORMAL',
            'spoofing_control' => 'NORMAL',
        ], [], 'POST', true);

        $out           = $this->judgeV4($res);
        $out['source'] = 'v4';
        $out['code']   = (int) ($res['error_code'] ?? 0);
        return $out;
    }

    /**
     * V4 返回：result.score 相似度，result.verify_status 0 正常 / 1 姓名与证件号不匹配 / 2 数据源查无。
     */
    private function judgeV4(array $res): array
    {
        $code = (int) ($res['error_code'] ?? -1);
        if (0 !== $code) {
            $msg = self::ERRORS[$code] ?? (string) ($res['error_msg'] ?? '核验失败');
            return [
                'ok'     => !in_array($code, self::CONFIG_ERRORS, true),
                'passed' => false,
                'score'  => 0.0,
                'msg'    => $msg . '（' . $code . '）',
                'raw'    => $res,
            ];
        }

        $status = (int) ($res['result']['verify_status'] ?? -1);
        $score  = (float) ($res['result']['score'] ?? 0);
        if (0 !== $status) {
            $map = [
                1 => '证件号与姓名不匹配，或该证件不存在，请核对后重新提交',
                2 => '权威数据源查无此信息，请核对证件信息',
            ];
            return [
                'ok'     => true,
                'passed' => false,
                'score'  => $score,
                'msg'    => $map[$status] ?? '认证未通过',
                'raw'    => $res,
            ];
        }

        $passed = $score >= $this->threshold();
        return [
            'ok'     => true,
            'passed' => $passed,
            'score'  => $score,
            'msg'    => $passed
                ? '核验通过，相似度 ' . number_format($score, 2)
                : '人脸与权威库照片不一致（相似度 ' . number_format($score, 2) . '，阈值 ' . $this->threshold() . '）',
            'raw'    => $res,
        ];
    }

    private function judge(array $res): array
    {
        $code = (int) ($res['error_code'] ?? -1);
        if (0 !== $code) {
            $msg = self::ERRORS[$code] ?? (string) ($res['error_msg'] ?? '核验失败');
            return [
                'ok'     => !in_array($code, self::CONFIG_ERRORS, true),
                'passed' => false,
                'score'  => 0.0,
                'msg'    => $msg . '（' . $code . '）',
                'raw'    => $res,
            ];
        }

        $score  = (float) ($res['result']['score'] ?? 0);
        $passed = $score >= $this->threshold();
        return [
            'ok'     => true,
            'passed' => $passed,
            'score'  => $score,
            'msg'    => $passed
                ? '核验通过，相似度 ' . number_format($score, 2)
                : '人脸与权威库照片不一致（相似度 ' . number_format($score, 2) . '，阈值 ' . $this->threshold() . '）',
            'raw'    => $res,
        ];
    }

    /**
     * H5 意愿核身第一步：获取 verify_token（2 小时有效）。
     */
    public function h5GenerateToken(): string
    {
        $planId = $this->planId();
        if ($planId <= 0) {
            throw new \RuntimeException('未配置 H5 方案 ID，请在后台实名认证设置里填写。');
        }
        $token = $this->accessToken();
        $body  = ['plan_id' => $planId];

        // 留空则不传，使用方案里配置的意愿核验文案。
        $willText = $this->willText();
        if ('' !== $willText) {
            $will = ['verify_text' => $willText, 'spd' => '7', 'pit' => '6', 'vol' => '8'];
            $answer = $this->willAnswer();
            if ('' !== $answer) {
                $will['verify_answer'] = $answer;
            }
            $body['will_verify'] = $will;
        }

        $res = $this->http(self::H5_GENERATE . '?access_token=' . urlencode($token), $body, [], 'POST', true);

        $vt = (string) ($res['result']['verify_token'] ?? '');
        if ('' === $vt) {
            throw new \RuntimeException('获取 verify_token 失败：' . (string) ($res['message'] ?? ($res['error_msg'] ?? '未知错误')));
        }
        return $vt;
    }

    /**
     * H5 意愿核身第二步：上报指定用户证件信息（方案为「指定用户身份核验」时）。
     */
    public function h5SubmitIdcard(string $verifyToken, string $name, string $idCard): void
    {
        $token = $this->accessToken();
        $res   = $this->http(self::H5_IDCARD . '?access_token=' . urlencode($token), [
            'verify_token'     => $verifyToken,
            'id_name'          => $name,
            'id_no'            => $idCard,
            'certificate_type' => 0,
        ], [], 'POST', true);

        if (empty($res['success'])) {
            throw new \RuntimeException('上报证件信息失败：' . (string) ($res['message'] ?? ($res['error_msg'] ?? '未知错误')));
        }
    }

    /** H5 用户端页面地址。 */
    public function h5PageUrl(string $verifyToken, string $successUrl, string $failedUrl): string
    {
        return self::H5_PAGE . '?' . http_build_query([
            'token'      => $verifyToken,
            'successUrl' => $successUrl,
            'failedUrl'  => $failedUrl,
        ]);
    }

    /**
     * H5 意愿核身第三步：查询结果。
     *
     * @return array{state:string,score:float,liveness:float,will_status:string,asr:string,msg:string,raw:array}
     *         state: pending | passed | failed
     */
    public function h5Query(string $verifyToken): array
    {
        $token = $this->accessToken();
        $res   = $this->http(self::H5_RESULT . '?access_token=' . urlencode($token), [
            'verify_token' => $verifyToken,
        ], [], 'POST', true);

        $code = (int) ($res['code'] ?? 0);
        $msg  = (string) ($res['message'] ?? ($res['error_msg'] ?? ''));

        if (empty($res['success'])) {
            if (283450 === $code) {
                return ['state' => 'pending', 'score' => 0.0, 'liveness' => 0.0, 'will_status' => '', 'asr' => '', 'msg' => '等待手机完成核身', 'raw' => $res];
            }
            if (in_array($code, [18, 17, 4], true)) {
                return ['state' => 'pending', 'score' => 0.0, 'liveness' => 0.0, 'will_status' => '', 'asr' => '', 'msg' => '接口繁忙，稍后重试', 'raw' => $res];
            }
            return ['state' => 'failed', 'score' => 0.0, 'liveness' => 0.0, 'will_status' => '', 'asr' => '', 'msg' => '' !== $msg ? $msg : '认证未通过', 'raw' => $res];
        }

        return $this->judgeH5($res);
    }

    /**
     * 解析 H5 方案查询结果。
     *
     * @return array{state:string,score:float,liveness:float,will_status:string,asr:string,msg:string,raw:array}
     */
    private function judgeH5(array $res): array
    {
        $result = (array) ($res['result'] ?? []);
        $verify = (array) ($result['verify_result'] ?? []);
        $will   = (array) ($result['will_verify'] ?? []);
        $multi  = (array) ($result['multi_will_verify'] ?? []);
        $score  = (float) ($verify['score'] ?? 0);
        $live   = (float) ($verify['liveness_score'] ?? 0);

        // 方案未开启意愿核验时，结果里没有 will_verify，此时不参与判定。
        $willStatus = (string) ($will['verify_status'] ?? '');
        $hasWill    = '' !== $willStatus;
        if (!$hasWill && isset($multi['verify_status'])) {
            $willStatus = (string) $multi['verify_status'];
            $hasWill    = '' !== $willStatus;
        }
        $willOk = !$hasWill || '0' === $willStatus;

        // 方案为「仅活体检测」时 score 为 0，此时只判活体。
        $needScore = $score > 0;
        $scoreOk   = !$needScore || $score >= $this->threshold();
        $passed    = $willOk && $scoreOk;

        if ($passed) {
            $msg = $needScore
                ? '核身通过（相似度 ' . number_format($score, 2) . '）'
                : '核身通过（活体检测）';
        } elseif (!$willOk) {
            $asr = (string) ($will['asr_result'] ?? '');
            $msg = '意愿核验未通过' . ('' !== $asr ? '（识别到：' . $asr . '）' : '');
        } else {
            $msg = '人脸与权威库照片不一致（相似度 ' . number_format($score, 2) . '，阈值 ' . $this->threshold() . '）';
        }

        return [
            'state'       => $passed ? 'passed' : 'failed',
            'score'       => $score,
            'liveness'    => $live,
            'will_status' => $willStatus,
            'asr'         => (string) ($will['asr_result'] ?? ''),
            'msg'         => $msg,
            'raw'         => $res,
        ];
    }

    /**
     * 接口连通性诊断：鉴权 + 接口权限。
     *
     * @return array<int,array{key:string,name:string,status:string,msg:string}>
     */
    public function probe(): array
    {
        $out = [];

        // 1x1 PNG：有权限时会返回「无人脸」，无权限才返回 6
        $tiny = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

        try {
            $token = $this->accessToken(true);
        } catch (\Throwable $e) {
            return [[
                'key'    => 'token',
                'name'   => '鉴权（access_token）',
                'status' => 'fail',
                'msg'    => $e->getMessage(),
            ]];
        }

        $targets = [
            ['key' => 'v4', 'name' => '人脸实名认证 V4（权威库）', 'url' => self::MINGJING],
            ['key' => 'verify', 'name' => '人脸实名认证 V3', 'url' => self::VERIFY],
        ];
        foreach ($targets as $t) {
            try {
                $res  = $this->http($t['url'] . '?access_token=' . urlencode($token), [
                    'image'          => $tiny,
                    'image_type'     => 'BASE64',
                    'id_card_number' => '110101199003074768',
                    'name'           => '张三',
                ], [], 'POST', true);
                $code = (int) ($res['error_code'] ?? -1);
                if (6 === $code || 282103 === $code) {
                    $out[] = ['key' => $t['key'], 'name' => $t['name'], 'status' => 'denied', 'msg' => '未开通：需账号完成企业认证后在应用里勾选'];
                } elseif (0 === $code) {
                    $out[] = ['key' => $t['key'], 'name' => $t['name'], 'status' => 'ok', 'msg' => '可用'];
                } else {
                    $out[] = ['key' => $t['key'], 'name' => $t['name'], 'status' => 'ok', 'msg' => '可用（返回 ' . $code . '：' . (self::ERRORS[$code] ?? (string) ($res['error_msg'] ?? '')) . '）'];
                }
            } catch (\Throwable $e) {
                $out[] = ['key' => $t['key'], 'name' => $t['name'], 'status' => 'fail', 'msg' => $e->getMessage()];
            }
        }

        return $out;
    }

    /**
     * @param array<int,string> $headers
     */
    private function http(string $url, array $body, array $headers = [], string $method = 'POST', bool $json = true): array
    {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CUSTOMREQUEST  => $method,
        ];
        if ('GET' === strtoupper($method)) {
            if ($body) {
                $opts[CURLOPT_URL] = $url . (false === strpos($url, '?') ? '?' : '&') . http_build_query($body);
            }
        } elseif ($json) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
        } else {
            $opts[CURLOPT_POSTFIELDS] = http_build_query($body);
        }

        // Content-Type 只能出现一次：重复的 Content-Type 会被百度网关直接 302。
        $headers = array_values(array_filter($headers, static function ($h) {
            return 0 !== stripos(trim((string) $h), 'content-type:');
        }));
        if (!in_array(strtoupper($method), ['GET', 'HEAD'], true)) {
            $headers[] = $json ? 'Content-Type: application/json' : 'Content-Type: application/x-www-form-urlencoded';
        }
        $opts[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $opts);
        $content = curl_exec($ch);
        $err     = curl_error($ch);
        curl_close($ch);

        if (false === $content) {
            throw new \RuntimeException('无法连接百度云:' . $err);
        }
        $data = json_decode((string) $content, true);
        if (!is_array($data)) {
            throw new \RuntimeException('百度云返回异常:' . mb_substr((string) $content, 0, 120));
        }
        return $data;
    }
}
