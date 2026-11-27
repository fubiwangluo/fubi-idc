<?php
declare(strict_types=1);

namespace app\service;

use app\model\Tutorial;
use think\File;

/**
 * 教程中心：教程内容、封面与附件。
 *
 * 封面保存在 public/uploads/tutorials（公开图片）；
 * 附件保存在 storage/tutorials（受保护，只能通过下载路由读取）。
 */
class TutorialService
{
    private const COVER_EXT = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
    ];

    private const FILE_EXT = [
        'pdf'  => 'application/pdf',
        'zip'  => 'application/zip',
        'rar'  => 'application/vnd.rar',
        '7z'   => 'application/x-7z-compressed',
        'txt'  => 'text/plain',
        'doc'  => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls'  => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt'  => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'mp4'  => 'video/mp4',
        'mov'  => 'video/quicktime',
        'webm' => 'video/webm',
    ];

    public function publicList(string $category = '', string $q = '', int $limit = 200): array
    {
        $query = Tutorial::where('enabled', 1);
        if ('' !== trim($category)) {
            $query->where('category', trim($category));
        }
        if ('' !== trim($q)) {
            $like = '%' . trim($q) . '%';
            $query->where(function ($query) use ($like) {
                $query->where('title', 'like', $like)
                    ->whereOr('summary', 'like', $like)
                    ->whereOr('content', 'like', $like);
            });
        }
        return $query->order('sort', 'asc')->order('id', 'desc')->limit($limit)->select()->toArray();
    }

    /**
     * 分类及数量（只统计已启用教程）。
     *
     * @return array<int,array{name:string,count:int}>
     */
    public function categories(): array
    {
        $rows = Tutorial::where('enabled', 1)
            ->field('category, COUNT(*) AS total')
            ->group('category')
            ->order('category', 'asc')
            ->select()
            ->toArray();
        $out = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row['category'] ?? ''));
            if ('' === $name) {
                $name = '通用教程';
            }
            $out[] = ['name' => $name, 'count' => (int) ($row['total'] ?? 0)];
        }
        return $out;
    }

    public function find(int $id, bool $onlyEnabled = true): ?array
    {
        $query = Tutorial::where('id', $id);
        if ($onlyEnabled) {
            $query->where('enabled', 1);
        }
        $row = $query->find();
        return $row ? $row->toArray() : null;
    }

    public function adminList(string $q = ''): array
    {
        $query = Tutorial::order('sort', 'asc')->order('id', 'desc');
        if ('' !== trim($q)) {
            $like = '%' . trim($q) . '%';
            $query->where('title', 'like', $like)->whereOr('category', 'like', $like);
        }
        return $query->limit(500)->select()->toArray();
    }

    public function incrementViews(int $id): void
    {
        try {
            Tutorial::where('id', $id)->inc('views')->update();
        } catch (\Throwable $e) {
            // 浏览量失败不影响阅读。
        }
    }

    /**
     * 新建或更新教程。$cover / $file 为上传文件（可为 null，表示不修改）。
     *
     * @return array{ok:bool,error?:string,id?:int}
     */
    public function save(?int $id, array $data, ?File $cover = null, ?File $file = null): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        if ('' === $title || mb_strlen($title) > 190) {
            return ['ok' => false, 'error' => '请填写教程标题（190 字以内）。'];
        }
        $category = mb_substr(trim((string) ($data['category'] ?? '')), 0, 60);
        $summary  = trim((string) ($data['summary'] ?? ''));
        $content  = (string) ($data['content'] ?? '');
        $sort     = (int) ($data['sort'] ?? 0);
        $enabled  = !empty($data['enabled']) ? 1 : 0;

        $row = $id ? Tutorial::find($id) : null;
        if ($id && !$row) {
            return ['ok' => false, 'error' => '教程不存在。'];
        }

        $payload = [
            'title'      => $title,
            'category'   => $category,
            'summary'    => $summary,
            'content'    => $content,
            'sort'       => $sort,
            'enabled'    => $enabled,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($cover && $cover->isValid()) {
            $stored = $this->storeCover($cover);
            if (!$stored['ok']) {
                return ['ok' => false, 'error' => $stored['error']];
            }
            $payload['cover'] = $stored['path'];
        }
        if ($file && $file->isValid()) {
            $stored = $this->storeAttachment($file);
            if (!$stored['ok']) {
                return ['ok' => false, 'error' => $stored['error']];
            }
            $payload['file_path'] = $stored['path'];
            $payload['file_name'] = $stored['name'];
            $payload['file_size'] = $stored['size'];
            $payload['file_type'] = $stored['ext'];
        }

        if ($id) {
            $old = $row->toArray();
            Tutorial::where('id', $id)->update($payload);
            if (isset($payload['cover']) && !empty($old['cover'])) {
                $this->removePublicFile((string) $old['cover']);
            }
            if (isset($payload['file_path']) && !empty($old['file_path'])) {
                $this->removeStorageFile((string) $old['file_path']);
            }
            return ['ok' => true, 'id' => $id];
        }

        $payload['created_at'] = date('Y-m-d H:i:s');
        $new = Tutorial::create($payload);
        return ['ok' => true, 'id' => (int) $new->id];
    }

    public function delete(int $id): bool
    {
        $row = Tutorial::find($id);
        if (!$row) {
            return false;
        }
        $data = $row->toArray();
        Tutorial::where('id', $id)->delete();
        if (!empty($data['cover'])) {
            $this->removePublicFile((string) $data['cover']);
        }
        if (!empty($data['file_path'])) {
            $this->removeStorageFile((string) $data['file_path']);
        }
        return true;
    }

    /**
     * @return array{path:string,name:string}|null
     */
    public function downloadFile(int $id): ?array
    {
        $row = Tutorial::where('id', $id)->where('enabled', 1)->find();
        if (!$row) {
            return null;
        }
        $relative = ltrim((string) $row['file_path'], '/');
        if ('' === $relative || 0 !== strpos($relative, 'tutorials/')) {
            return null;
        }
        $path = rtrim((string) config('fubi.storage.root'), '/\\') . DIRECTORY_SEPARATOR . $relative;
        if (!is_file($path)) {
            return null;
        }
        return [
            'path' => $path,
            'name' => (string) ($row['file_name'] ?: basename($path)),
        ];
    }

    public static function coverUrl(string $cover): string
    {
        $cover = trim($cover);
        if ('' === $cover) {
            return '';
        }
        if (preg_match('#^https?://#i', $cover)) {
            return $cover;
        }
        return fubi_url(ltrim($cover, '/'));
    }

    /**
     * @return array{ok:bool,path?:string,error?:string}
     */
    private function storeCover(File $file): array
    {
        $ext = strtolower((string) $file->getOriginalExtension());
        if (!isset(self::COVER_EXT[$ext])) {
            return ['ok' => false, 'error' => '封面只支持 jpg / png / webp / gif。'];
        }
        if ((int) $file->getSize() > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => '封面不能超过 5MB。'];
        }
        $dir = root_path() . 'public/uploads/tutorials';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'error' => '封面目录创建失败。'];
        }
        $name = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        try {
            $file->move($dir, $name);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => '封面上传失败：' . $e->getMessage()];
        }
        return ['ok' => true, 'path' => 'uploads/tutorials/' . $name];
    }

    /**
     * @return array{ok:bool,path?:string,name?:string,size?:int,ext?:string,error?:string}
     */
    private function storeAttachment(File $file): array
    {
        $ext = strtolower((string) $file->getOriginalExtension());
        if (!isset(self::FILE_EXT[$ext])) {
            return ['ok' => false, 'error' => '附件类型不支持，可用：pdf/zip/rar/7z/doc/docx/xls/xlsx/ppt/pptx/txt/mp4/mov/webm。'];
        }
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > 200 * 1024 * 1024) {
            return ['ok' => false, 'error' => '附件大小需在 200MB 以内。'];
        }
        $dir = rtrim((string) config('fubi.storage.root'), '/\\') . DIRECTORY_SEPARATOR . 'tutorials';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'error' => '附件目录创建失败。'];
        }
        $name = date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $orig = (string) $file->getOriginalName();
        try {
            $file->move($dir, $name);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => '附件上传失败：' . $e->getMessage()];
        }
        return [
            'ok'   => true,
            'path' => 'tutorials/' . $name,
            'name' => mb_substr($orig !== '' ? $orig : $name, 0, 190),
            'size' => $size,
            'ext'  => $ext,
        ];
    }

    private function removePublicFile(string $relative): void
    {
        $relative = ltrim($relative, '/');
        if (0 !== strpos($relative, 'uploads/tutorials/')) {
            return;
        }
        $path = root_path() . 'public/' . $relative;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function removeStorageFile(string $relative): void
    {
        $relative = ltrim($relative, '/');
        if (0 !== strpos($relative, 'tutorials/')) {
            return;
        }
        $path = rtrim((string) config('fubi.storage.root'), '/\\') . DIRECTORY_SEPARATOR . $relative;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
