<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Cache;

/**
 * 人脸照片扫码采集。
 *
 * 桌面端打开实名页时生成一次性 token 并展示二维码；用户用手机扫码后
 * 在手机上调起摄像头拍摄，照片落到服务端，桌面端轮询拿到结果后随表单提交。
 */
class FaceCaptureService
{
    private const TTL = 900;

    public function __construct(private AttachmentService $attachments)
    {
    }

    private function key(string $token): string
    {
        return 'rn_face_' . $token;
    }

    /**
     * @return array{token:string,url:string,expires_in:int}
     */
    public function create(int $uid): array
    {
        $token = bin2hex(random_bytes(16));
        Cache::set($this->key($token), [
            'uid'    => $uid,
            'status' => 'pending',
            'path'   => '',
            'at'     => time(),
        ], self::TTL);

        return [
            'token'      => $token,
            'url'        => fubi_url('realname/face/' . $token),
            'expires_in' => self::TTL,
        ];
    }

    /**
     * @return array{uid:int,status:string,path:string,at:int}|null
     */
    public function find(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        $row = Cache::get($this->key($token));
        return is_array($row) ? $row : null;
    }

    /**
     * 手机端上传照片。
     *
     * @return array{ok:bool,error?:string,path?:string}
     */
    public function upload(string $token, $file): array
    {
        $row = $this->find($token);
        if (!$row) {
            return ['ok' => false, 'error' => '二维码已过期，请在电脑上刷新页面重新获取。'];
        }
        $saved = $this->attachments->saveRealnameFile($file, (int) $row['uid'], 'face');
        if (!$saved['ok']) {
            return $saved;
        }
        $row['status'] = 'done';
        $row['path']   = (string) $saved['path'];
        Cache::set($this->key($token), $row, self::TTL);

        return ['ok' => true, 'path' => (string) $saved['path']];
    }

    /** 桌面端提交时取走照片，token 一次性。 */
    public function consume(string $token, int $uid): ?string
    {
        $row = $this->find($token);
        if (!$row || (int) $row['uid'] !== $uid || 'done' !== $row['status'] || '' === (string) $row['path']) {
            return null;
        }
        Cache::delete($this->key($token));
        return (string) $row['path'];
    }

    /** 桌面端预览用的照片路径，不消费 token。 */
    public function preview(string $token, int $uid): ?string
    {
        $row = $this->find($token);
        if (!$row || (int) $row['uid'] !== $uid || 'done' !== $row['status']) {
            return null;
        }
        return (string) $row['path'];
    }
}
