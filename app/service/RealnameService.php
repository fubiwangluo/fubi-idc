<?php
declare(strict_types=1);

namespace app\service;

use app\model\RealnameVerification;
use think\facade\Cache;

/**
 * 实名认证提交与审核。
 */
class RealnameService
{
    public function __construct(
        private CryptoService $crypto,
        private AttachmentService $attachments,
        private NotificationService $notifications,
        private BaiduRealnameService $baidu,
        private PluginService $plugins
    ) {
    }

    public function record(int $uid): ?array
    {
        $row = RealnameVerification::where('user_id', $uid)->order('id', 'desc')->find();
        return $row ? $row->toArray() : null;
    }

    public function status(int $uid): string
    {
        $row = $this->record($uid);
        return $row ? (string) $row['status'] : 'none';
    }

    public function statusLabel(string $status): string
    {
        $map = ['none' => '未认证', 'pending' => '待审核', 'approved' => '已认证', 'rejected' => '已驳回'];
        return $map[$status] ?? $status;
    }

    public function maskId(string $encrypted): string
    {
        $id  = $this->crypto->decrypt($encrypted, 'realname');
        $len = mb_strlen($id);
        if ($len <= 8) {
            return str_repeat('*', max(0, $len));
        }
        return mb_substr($id, 0, 4) . str_repeat('*', max(0, $len - 8)) . mb_substr($id, -4);
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function submit(int $uid, array $data, $frontFile, $backFile, $faceFile = null): array
    {
        $status = $this->status($uid);
        if (in_array($status, ['pending', 'approved'], true)) {
            return ['ok' => false, 'error' => '当前实名状态无需重复提交。'];
        }

        $type        = (string) ($data['type'] ?? 'personal');
        $realName    = trim((string) ($data['real_name'] ?? ''));
        $idType      = (string) ($data['id_type'] ?? 'id_card');
        $phone       = trim((string) ($data['phone'] ?? ''));
        $companyName = trim((string) ($data['company_name'] ?? ''));
        $idNumber    = trim((string) ($data['id_number'] ?? ''));

        if (!in_array($type, ['personal', 'enterprise'], true)) {
            $type = 'personal';
        }
        if (!in_array($idType, ['id_card', 'passport'], true)) {
            $idType = 'id_card';
        }
        if (mb_strlen($realName) < 2 || mb_strlen($realName) > 50) {
            return ['ok' => false, 'error' => '请填写真实姓名(2-50 字)。'];
        }
        if (mb_strlen($idNumber) < 6 || mb_strlen($idNumber) > 30) {
            return ['ok' => false, 'error' => '请填写正确的证件号码。'];
        }
        if (!preg_match('/^[0-9+\-\s]{6,20}$/', $phone)) {
            return ['ok' => false, 'error' => '请填写正确的手机号。'];
        }
        if ('enterprise' === $type && '' === $companyName) {
            return ['ok' => false, 'error' => '企业实名请填写企业名称。'];
        }
        if ('enterprise' !== $type) {
            $companyName = '';
        }

        $activeProvider = $this->plugins->firstEnabled('realname');

        // 支付宝芝麻信用：提交姓名/身份证号后生成扫码认证，不采集人脸照片。
        if ('alipay' === $activeProvider) {
            if ('personal' !== $type || 'id_card' !== $idType) {
                return ['ok' => false, 'error' => '支付宝芝麻信用目前仅支持个人身份证实名。'];
            }
            $alipay = app(AlipayRealnameService::class);
            if (!$alipay->isReady()) {
                return ['ok' => false, 'error' => '支付宝实名认证未配置完成，请联系管理员。'];
            }
            try {
                $init = $alipay->initialize($realName, $idNumber);
            } catch (\Throwable $e) {
                return ['ok' => false, 'error' => '支付宝实名认证发起失败：' . $e->getMessage()];
            }
            RealnameVerification::create([
                'user_id'       => $uid,
                'type'          => 'personal',
                'real_name'     => $realName,
                'id_type'       => 'id_card',
                'id_number'     => $this->crypto->encrypt($idNumber, 'realname'),
                'phone'         => $phone,
                'company_name'  => '',
                'id_front'      => '',
                'id_back'       => '',
                'face_image'    => '',
                'verify_score'  => '0.00',
                'verify_source' => 'alipay',
                'certify_id'    => (string) $init['certify_id'],
                'verify_detail' => (string) json_encode([
                    'provider'       => 'alipay',
                    'certify_id'     => (string) $init['certify_id'],
                    'outer_order_no' => (string) $init['outer_order_no'],
                ], JSON_UNESCAPED_UNICODE),
                'status'        => 'pending',
                'reject_reason' => '',
                'reviewed_at'   => null,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
            return [
                'ok'            => true,
                'auto_approved' => false,
                'status'        => 'pending',
                'reason'        => '请使用支付宝扫码完成认证',
                'alipay'        => true,
            ];
        }

        // 证件照非必填：人脸实名认证只用姓名、证件号与人脸照片。
        $frontPath = '';
        if ($frontFile instanceof \think\File) {
            $front = $this->attachments->saveRealnameFile($frontFile, $uid, 'front');
            if (!$front['ok']) {
                return ['ok' => false, 'error' => (string) $front['error']];
            }
            $frontPath = (string) $front['path'];
        }
        $backPath = '';
        if ($backFile instanceof \think\File) {
            $back = $this->attachments->saveRealnameFile($backFile, $uid, 'back');
            if (!$back['ok']) {
                return ['ok' => false, 'error' => (string) $back['error']];
            }
            $backPath = (string) $back['path'];
        }

        $detail   = [];
        $facePath = '';
        if ($faceFile instanceof \think\File) {
            $face = $this->attachments->saveRealnameFile($faceFile, $uid, 'face');
            if (!$face['ok']) {
                return ['ok' => false, 'error' => (string) $face['error']];
            }
            $facePath = (string) $face['path'];
        } else {
            // 扫码拍摄：照片已由手机端上传，按 token 取回。
            $token = trim((string) ($data['face_token'] ?? ''));
            if ('' !== $token) {
                $facePath = (string) app(FaceCaptureService::class)->consume($token, $uid);
            }
        }

        // 百度人脸实名认证（后台开启后生效）
        $status       = 'pending';
        $reason       = '';
        $score        = 0.0;
        $source       = '';
        $autoApproved = false;

        $providerNames = ['baidu' => '百度智能云', 'aliyun' => '阿里云', 'tencent' => '腾讯云'];
        $plugin = '' !== $activeProvider && !in_array($activeProvider, ['baidu', 'alipay', 'aliyun', 'tencent'], true)
            ? $this->plugins->make('realname', $activeProvider)
            : null;

        if ($plugin) {
            $pluginReady = false;
            try {
                $pluginReady = $plugin->isConfigured();
            } catch (\Throwable $e) {
                $pluginReady = false;
            }
            if (!$pluginReady) {
                $status = 'pending';
                $reason = '当前实名插件未配置完成，转人工审核。';
            } elseif ('' === $facePath) {
                return ['ok' => false, 'error' => '请拍摄或上传人脸照片。'];
            } else {
                try {
                    $result = $plugin->verify($realName, $idNumber, $this->fileToBase64($facePath));
                    $score  = (float) ($result['score'] ?? 0);
                    $source = (string) ($result['source'] ?? '');
                    $detail = (array) ($result['detail'] ?? []);
                    if (empty($result['ok'])) {
                        $status = 'pending';
                        $reason = '自动核验未完成，转人工审核：' . (string) ($result['msg'] ?? '接口异常');
                    } elseif (!empty($result['passed'])) {
                        $status       = 'approved';
                        $autoApproved = true;
                    } else {
                        $status = 'rejected';
                        $reason = (string) ($result['msg'] ?? '实名核验未通过');
                    }
                } catch (\Throwable $e) {
                    $status = 'pending';
                    $reason = '自动核验异常，转人工审核：' . $e->getMessage();
                }
            }
        } elseif ($this->baidu->isReady() && 'baidu' !== $this->baidu->provider()) {
            // 其他服务商尚未接入自动核验，转人工审核，不影响用户提交。
            $status = 'pending';
            $reason = '当前服务商为' . ($providerNames[$this->baidu->provider()] ?? $this->baidu->provider()) . '，自动核验未接入，转人工审核。';
        } elseif ($this->baidu->isReady()) {
            if ('' === $facePath) {
                return ['ok' => false, 'error' => '请拍摄或上传人脸照片。'];
            }
            try {
                $result = $this->baidu->verify($realName, $idNumber, $this->fileToBase64($facePath));

                $score  = (float) $result['score'];
                $source = (string) ($result['source'] ?? '');
                $detail = (array) ($result['detail'] ?? []);
                if (empty($result['ok'])) {
                    // 接口层面的失败（无权限、额度超限、照片无法解析等）不是用户填错，转人工审核。
                    $status = 'pending';
                    $reason = '自动核验未完成，转人工审核：' . (string) $result['msg'];
                } elseif (!empty($result['passed'])) {
                    $status       = 'approved';
                    $autoApproved = true;
                } else {
                    $status = 'rejected';
                    $reason = (string) $result['msg'];
                }
            } catch (\Throwable $e) {
                // 接口异常不阻断提交，转为人工审核。
                $status = 'pending';
                $reason = '自动核验异常，转人工审核：' . $e->getMessage();
            }
        }

        RealnameVerification::create([
            'user_id'      => $uid,
            'type'         => $type,
            'real_name'    => $realName,
            'id_type'      => $idType,
            'id_number'    => $this->crypto->encrypt($idNumber, 'realname'),
            'phone'        => $phone,
            'company_name' => $companyName,
            'id_front'     => $frontPath,
            'id_back'      => $backPath,
            'face_image'   => $facePath,
            'verify_score' => number_format($score, 2, '.', ''),
            'verify_source'=> $source,
            'verify_detail'=> '' === $source ? '' : (string) json_encode($detail, JSON_UNESCAPED_UNICODE),
            'status'       => $status,
            'reject_reason'=> $reason,
            'reviewed_at'  => $autoApproved ? date('Y-m-d H:i:s') : null,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        return ['ok' => true, 'auto_approved' => $autoApproved, 'status' => $status, 'reason' => $reason];
    }

    /**
     * 当前用户待完成的支付宝认证记录。
     */
    public function pendingAlipay(int $uid): ?array
    {
        $row = RealnameVerification::where('user_id', $uid)
            ->where('status', 'pending')
            ->where('verify_source', 'alipay')
            ->where('certify_id', '<>', '')
            ->order('id', 'desc')
            ->find();
        return $row ? $row->toArray() : null;
    }

    /**
     * 轮询支付宝认证结果；通过后直接更新本地实名状态。
     *
     * @return array{status:string,message:string}
     */
    public function refreshAlipay(int $uid): array
    {
        $record = $this->pendingAlipay($uid);
        if (!$record) {
            $status = $this->status($uid);
            return ['status' => 'none' === $status ? 'none' : $status, 'message' => '没有待完成的支付宝认证'];
        }
        $certifyId = (string) $record['certify_id'];
        try {
            $res = app(AlipayRealnameService::class)->query($certifyId);
        } catch (\Throwable $e) {
            return ['status' => 'pending', 'message' => '等待支付宝认证完成'];
        }

        $passed = strtoupper((string) ($res['passed'] ?? ''));
        $state  = strtoupper((string) ($res['state'] ?? $res['status'] ?? ''));
        $message = (string) ($res['sub_msg'] ?? $res['msg'] ?? '');
        $detail = [
            'provider'   => 'alipay',
            'certify_id' => $certifyId,
            'passed'     => $passed,
            'state'      => $state,
            'message'    => $message,
        ];

        if ('T' === $passed) {
            RealnameVerification::where('id', (int) $record['id'])->update([
                'status'        => 'approved',
                'verify_score'  => '100.00',
                'verify_source' => 'alipay',
                'verify_detail' => (string) json_encode($detail, JSON_UNESCAPED_UNICODE),
                'reject_reason' => '',
                'reviewed_at'   => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
            return ['status' => 'approved', 'message' => '支付宝认证已通过'];
        }

        if ('F' === $passed && in_array($state, ['FAILED', 'CLOSED', 'CERTIFY_FAILED', 'REJECTED'], true)) {
            $reason = '' !== $message ? $message : '支付宝认证未通过';
            RealnameVerification::where('id', (int) $record['id'])->update([
                'status'        => 'rejected',
                'verify_source' => 'alipay',
                'verify_detail' => (string) json_encode($detail, JSON_UNESCAPED_UNICODE),
                'reject_reason' => mb_substr($reason, 0, 200),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);
            return ['status' => 'rejected', 'message' => $reason];
        }

        RealnameVerification::where('id', (int) $record['id'])->update([
            'verify_detail' => (string) json_encode($detail, JSON_UNESCAPED_UNICODE),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        return ['status' => 'pending', 'message' => '等待支付宝认证完成'];
    }

    /**
     * 删除待完成的支付宝认证，允许用户重新发起。
     */
    public function resetAlipay(int $uid): bool
    {
        $count = RealnameVerification::where('user_id', $uid)
            ->where('status', 'pending')
            ->where('verify_source', 'alipay')
            ->delete();
        return $count > 0;
    }

    /**
     * 读取本地证件照片转 base64，供百度人脸核验使用。
     *
     * 百度接口对 base64 图片有体积限制，这里先等比压到长边 1280px 的 JPEG。
     */
    private function fileToBase64(string $relativePath): string
    {
        $base = rtrim((string) config('fubi.storage.realname'), '/');
        $file = $base . '/' . preg_replace('#^realname/#', '', $relativePath);
        if (!is_file($file)) {
            throw new \RuntimeException('人脸照片读取失败');
        }

        $raw = (string) file_get_contents($file);
        if (strlen($raw) > 1.5 * 1024 * 1024) {
            $scaled = $this->shrinkToJpeg($raw);
            if (null !== $scaled) {
                $raw = $scaled;
            }
        }
        return base64_encode($raw);
    }

    private function shrinkToJpeg(string $raw): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }
        $img = @imagecreatefromstring($raw);
        if (!$img) {
            return null;
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $max = 1280;
        if ($w > $max || $h > $max) {
            $scale = $max / max($w, $h);
            $nw    = max(1, (int) round($w * $scale));
            $nh    = max(1, (int) round($h * $scale));
            $dst   = imagecreatetruecolor($nw, $nh);
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $dst;
        }
        ob_start();
        imagejpeg($img, null, 85);
        $out = (string) ob_get_clean();
        imagedestroy($img);
        return '' !== $out ? $out : null;
    }

    /**
     * H5 意愿核身：生成流程并返回百度页面地址。
     *
     * @return array{ok:bool,error?:string,url?:string,token?:string}
     */
    public function startH5(int $uid, string $name, string $idCard, string $phone, string $type): array
    {
        $status = $this->status($uid);
        if (in_array($status, ['pending', 'approved'], true)) {
            return ['ok' => false, 'error' => '当前实名状态无需重复提交。'];
        }
        $name   = trim($name);
        $idCard = trim($idCard);

        // 方案为「指定用户身份核验」时才需要预先上报证件信息；
        // 「用户自主填写」由用户在百度 H5 页面自己录入，这里不传。
        $assigned = 'assigned' === $this->baidu->idMode();
        if ($assigned) {
            if (mb_strlen($name) < 2 || mb_strlen($name) > 50) {
                return ['ok' => false, 'error' => '请填写真实姓名(2-50 字)。'];
            }
            if (mb_strlen($idCard) < 6 || mb_strlen($idCard) > 30) {
                return ['ok' => false, 'error' => '请填写正确的证件号码。'];
            }
        }

        if ('baidu' !== $this->baidu->provider()) {
            return ['ok' => false, 'error' => '当前实名服务商不支持 H5 意愿核身。'];
        }

        try {
            $vt = $this->baidu->h5GenerateToken();
            if ($assigned) {
                $this->baidu->h5SubmitIdcard($vt, $name, $idCard);
            }
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        Cache::set('rn_h5_' . $vt, [
            'uid'    => $uid,
            'name'   => $name,
            'id_no'  => $idCard,
            'phone'  => $phone,
            'type'   => $type,
            'at'     => time(),
            'done'   => false,
        ], 7200);

        return [
            'ok'    => true,
            'token' => $vt,
            'url'   => $this->baidu->h5PageUrl(
                $vt,
                fubi_url('realname/h5/done?state=success&token=' . $vt),
                fubi_url('realname/h5/done?state=failed&token=' . $vt)
            ),
        ];
    }

    /**
     * H5 意愿核身：查询结果，通过/失败时落库。
     *
     * @return array{state:string,msg:string,score?:float,auto_approved?:bool}
     */
    public function pollH5(string $token): array
    {
        $row = Cache::get('rn_h5_' . $token);
        if (!is_array($row)) {
            return ['state' => 'expired', 'msg' => '核身流程已过期，请重新发起。'];
        }
        if (!empty($row['done'])) {
            return ['state' => 'done', 'msg' => '已完成'];
        }

        try {
            $res = $this->baidu->h5Query($token);
        } catch (\Throwable $e) {
            return ['state' => 'pending', 'msg' => '查询中：' . $e->getMessage()];
        }

        if ('pending' === $res['state']) {
            return ['state' => 'pending', 'msg' => $res['msg']];
        }

        $uid  = (int) $row['uid'];
        $pass = 'passed' === $res['state'];

        // 用户自主填写时，姓名与证件号从百度返回结果里取。
        $name   = (string) ($res['name'] ?? '');
        $idNo   = (string) ($res['id_no'] ?? '');
        if ('' === $name) {
            $name = (string) $row['name'];
        }
        if ('' === $idNo) {
            $idNo = (string) $row['id_no'];
        }
        if ('' === $name || '' === $idNo) {
            $name = '' !== $name ? $name : '待补充';
            $idNo = '' !== $idNo ? $idNo : '待补充';
        }

        RealnameVerification::create([
            'user_id'       => $uid,
            'type'          => in_array($row['type'] ?? 'personal', ['personal', 'enterprise'], true) ? $row['type'] : 'personal',
            'real_name'     => $name,
            'id_type'       => 'id_card',
            'id_number'     => $this->crypto->encrypt($idNo, 'realname'),
            'phone'         => (string) $row['phone'],
            'company_name'  => '',
            'id_front'      => '',
            'id_back'       => '',
            'face_image'    => '',
            'verify_score'  => number_format((float) $res['score'], 2, '.', ''),
            'verify_source' => 'h5',
            'verify_detail' => (string) json_encode([
                'h5' => [
                    'ok'       => true,
                    'passed'   => $pass,
                    'score'    => (float) $res['score'],
                    'liveness' => (float) $res['liveness'],
                    'will'     => (string) $res['will_status'],
                    'asr'      => (string) $res['asr'],
                    'msg'      => (string) $res['msg'],
                ],
            ], JSON_UNESCAPED_UNICODE),
            'status'        => $pass ? 'approved' : 'rejected',
            'reject_reason' => $pass ? '' : (string) $res['msg'],
            'reviewed_at'   => $pass ? date('Y-m-d H:i:s') : null,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        $row['done'] = true;
        Cache::set('rn_h5_' . $token, $row, 7200);

        return [
            'state'         => $pass ? 'passed' : 'failed',
            'msg'           => (string) $res['msg'],
            'score'         => (float) $res['score'],
            'auto_approved' => $pass,
        ];
    }

    public function review(array $row, int $staffId, string $status, string $reason): void
    {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            throw new \RuntimeException('请选择审核结果。');
        }
        if ('rejected' === $status && '' === trim($reason)) {
            throw new \RuntimeException('驳回时请填写原因。');
        }
        RealnameVerification::where('id', (int) $row['id'])->update([
            'status'        => $status,
            'reject_reason' => 'rejected' === $status ? trim($reason) : '',
            'reviewed_by'   => $staffId,
            'reviewed_at'   => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $this->notifications->realnameResult($row, $status, $reason);
    }

    public function all(): array
    {
        return RealnameVerification::alias('r')
            ->field('r.*, u.display_name, u.email')
            ->leftJoin('users u', 'u.id = r.user_id')
            ->orderRaw("FIELD(r.status,'pending','rejected','approved')")
            ->order('r.id', 'desc')
            ->limit(200)
            ->select()
            ->toArray();
    }

    public function findWithUser(int $id): ?array
    {
        $row = RealnameVerification::alias('r')
            ->field('r.*, u.display_name, u.email')
            ->leftJoin('users u', 'u.id = r.user_id')
            ->where('r.id', $id)
            ->find();
        if (!$row) {
            return null;
        }
        $data                    = $row->toArray();
        $data['id_number_plain'] = $this->crypto->decrypt((string) $data['id_number'], 'realname');
        return $data;
    }
}
