<?php
declare(strict_types=1);

namespace app\service;

use app\model\TicketAttachment;
use app\model\RealnameVerification;

/**
 * 工单附件与实名证件文件。
 *
 * 文件保存在 storage/ 下的非公开目录，只能通过鉴权路由读取。
 */
class AttachmentService
{
    public function ticketTypes(): array
    {
        return [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
            'text/plain' => 'txt',
            'application/zip' => 'zip',
            'application/x-zip-compressed' => 'zip',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        ];
    }

    /**
     * @param \think\File[] $files
     * @return array{ok:bool,error?:string,count?:int}
     */
    public function saveTicket(int $ticketId, int $messageId, string $uploaderType, int $uploaderId, array $files): array
    {
        if (empty($files)) {
            return ['ok' => true, 'count' => 0];
        }
        $allowed = $this->ticketTypes();
        $maxEach = 10 * 1024 * 1024;
        $maxNum  = 5;
        $saved   = 0;

        $dir = rtrim((string) config('fubi.storage.tickets'), '/') . '/' . $ticketId;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'error' => '附件目录创建失败。'];
        }

        foreach ($files as $file) {
            if ($saved >= $maxNum) {
                break;
            }
            if (!$file instanceof \think\File) {
                return ['ok' => false, 'error' => '附件对象无效。'];
            }
            if (!$file->isValid()) {
                return ['ok' => false, 'error' => '附件上传无效，请重试。'];
            }
            $size = (int) $file->getSize();
            $name = (string) $file->getOriginalName();
            if ($size <= 0 || $size > $maxEach) {
                return ['ok' => false, 'error' => '单个附件不能超过 10MB。'];
            }

            // 不依赖 finfo 扩展：按扩展名映射，图片再用 getimagesize 校验真实类型。
            $ext     = strtolower((string) $file->getOriginalExtension());
            $extMap  = array_flip($allowed);
            if (!isset($extMap[$ext])) {
                return ['ok' => false, 'error' => '不支持的附件类型:' . $name];
            }
            $mime = (string) $extMap[$ext];
            if (str_starts_with($mime, 'image/')) {
                $info = @getimagesize($file->getPathname());
                if (!is_array($info) || empty($info['mime']) || !isset($allowed[$info['mime']])) {
                    return ['ok' => false, 'error' => '不支持的图片文件:' . $name];
                }
                $mime = (string) $info['mime'];
            }

            $stored = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
            try {
                $file->move($dir, $stored);
            } catch (\Throwable $e) {
                return ['ok' => false, 'error' => '附件保存失败。'];
            }

            TicketAttachment::create([
                'ticket_id'     => $ticketId,
                'message_id'    => $messageId,
                'uploader_type' => $uploaderType,
                'uploader_id'   => $uploaderId,
                'name'          => mb_substr($name, 0, 190),
                'path'          => 'tickets/' . $ticketId . '/' . $stored,
                'mime'          => $mime,
                'size'          => $size,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
            $saved++;
        }

        return ['ok' => true, 'count' => $saved];
    }

    public function ticketAttachments(int $ticketId): array
    {
        $grouped = [];
        foreach (TicketAttachment::where('ticket_id', $ticketId)->order('id', 'asc')->select()->toArray() as $row) {
            $grouped[(int) $row['message_id']][] = $row;
        }
        return $grouped;
    }

    /**
     * @return array{content:string,mime:string,name:string,size:int}
     */
    public function ticketFile(int $attachmentId, int $ticketId): array
    {
        $row = TicketAttachment::where('id', $attachmentId)->where('ticket_id', $ticketId)->find();
        if (!$row) {
            throw new \RuntimeException('附件不存在');
        }
        $base = realpath((string) config('fubi.storage.root'));
        $path = realpath((string) config('fubi.storage.root') . '/' . $row['path']);
        if (!$base || !$path || 0 !== strpos($path, $base) || !is_file($path)) {
            throw new \RuntimeException('附件不存在');
        }
        return [
            'content' => (string) file_get_contents($path),
            'mime'    => (string) ($row['mime'] ?: 'application/octet-stream'),
            'name'    => (string) $row['name'],
            'size'    => (int) filesize($path),
        ];
    }

    /**
     * @return array{content:string,mime:string}
     */
    public function realnameFile(int $id, string $side): array
    {
        $row = RealnameVerification::find($id);
        if (!$row) {
            throw new \RuntimeException('实名资料不存在');
        }
        if ('front' === $side) {
            $rel = (string) $row['id_front'];
        } elseif ('back' === $side) {
            $rel = (string) $row['id_back'];
        } elseif ('face' === $side) {
            $rel = (string) $row['face_image'];
        } else {
            $rel = '';
        }
        $base = realpath((string) config('fubi.storage.root') . '/realname');
        $path = '' !== $rel ? realpath((string) config('fubi.storage.root') . '/' . $rel) : false;
        if (!$base || !$path || 0 !== strpos($path, $base) || !is_file($path)) {
            throw new \RuntimeException('证件照片不存在');
        }
        $extMap = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $ext    = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return [
            'content' => (string) file_get_contents($path),
            'mime'    => $extMap[$ext] ?? 'application/octet-stream',
        ];
    }

    /**
     * 按相对路径读取实名照片（realname/{uid}/xxx.jpg）。
     *
     * @return array{content:string,mime:string}
     */
    public function realnamePathFile(string $relativePath): array
    {
        $base = realpath((string) config('fubi.storage.root') . '/realname');
        $path = '' !== $relativePath ? realpath((string) config('fubi.storage.root') . '/' . $relativePath) : false;
        if (!$base || !$path || 0 !== strpos($path, $base) || !is_file($path)) {
            throw new \RuntimeException('照片不存在');
        }
        $extMap = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $ext    = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return [
            'content' => (string) file_get_contents($path),
            'mime'    => $extMap[$ext] ?? 'application/octet-stream',
        ];
    }

    /**
     * @return array{ok:bool,error?:string,path?:string}
     */
    public function saveRealnameFile($file, int $uid, string $side): array
    {
        if (!$file instanceof \think\File || !$file->isValid()) {
            return ['ok' => false, 'error' => '请上传证件' . ('front' === $side ? '正面' : '反面') . '照片。'];
        }
        if ((int) $file->getSize() > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => '证件照片不能超过 5MB。'];
        }
        $exts = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $ext  = strtolower((string) $file->getOriginalExtension());
        if (!isset($exts[$ext])) {
            return ['ok' => false, 'error' => '证件照片仅支持 JPG / PNG / WebP。'];
        }
        $dir = rtrim((string) config('fubi.storage.realname'), '/') . '/' . $uid;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'error' => '证件照片保存失败,请联系客服。'];
        }
        $name = $side . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        try {
            $file->move($dir, $name);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => '证件照片保存失败,请联系客服。'];
        }
        return ['ok' => true, 'path' => 'realname/' . $uid . '/' . $name];
    }

    public function sizeLabel(int $size): string
    {
        if ($size >= 1048576) {
            return number_format($size / 1048576, 1) . ' MB';
        }
        if ($size >= 1024) {
            return number_format($size / 1024, 1) . ' KB';
        }
        return $size . ' B';
    }

    public function url(string $scope, int $ticketId, int $attachmentId): string
    {
        $prefix = 'admin' === $scope ? 'admin/tickets/' : 'account/tickets/';
        return fubi_url($prefix . $ticketId . '/attachment/' . $attachmentId);
    }
}
