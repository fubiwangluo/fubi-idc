<?php
declare(strict_types=1);

namespace app\service;

use app\model\Article;
use app\model\Download;

/**
 * 文档中心：网站资讯、网站公告与资源下载。
 *
 * 资讯/公告复用 fa_articles（category=news / announcement），
 * 资源文件保存在 storage/downloads，只能通过下载路由读取。
 */
class ContentService
{
    public const TYPES = [
        'news'         => ['label' => '网站资讯', 'category' => 'news', 'desc' => '首页「新闻资讯」栏目与资讯详情页。'],
        'announcement' => ['label' => '网站公告', 'category' => 'announcement', 'desc' => '首页「网站公告」栏目与公告详情页。'],
    ];

    public function typeInfo(string $type): array
    {
        $type = strtolower(trim($type));
        if (!isset(self::TYPES[$type])) {
            throw new \RuntimeException('不支持的文档类型');
        }
        return self::TYPES[$type] + ['type' => $type];
    }

    /**
     * @return array<int,array>
     */
    public function articles(string $type, string $q = '', int $limit = 300): array
    {
        $info  = $this->typeInfo($type);
        $query = Article::where('category', $info['category'])
            ->order('is_top', 'desc')
            ->order('published_at', 'desc')
            ->order('id', 'desc');
        if ('' !== trim($q)) {
            $query->where('title', 'like', '%' . trim($q) . '%');
        }
        return $query->limit($limit)->select()->toArray();
    }

    public function findArticle(string $type, int $id): ?array
    {
        $info = $this->typeInfo($type);
        $row  = Article::where('id', $id)->where('category', $info['category'])->find();
        return $row ? $row->toArray() : null;
    }

    /**
     * 前台资讯/公告详情（不限类型）。
     */
    public function article(int $id): ?array
    {
        $row = Article::where('id', $id)->whereIn('category', ['news', 'announcement'])->find();
        return $row ? $row->toArray() : null;
    }

    /**
     * @return array{ok:bool,error?:string,id?:int}
     */
    public function saveArticle(string $type, ?int $id, array $data, $coverFile = null): array
    {
        $info  = $this->typeInfo($type);
        $title = trim((string) ($data['title'] ?? ''));
        if ('' === $title) {
            return ['ok' => false, 'error' => '请填写标题。'];
        }

        $content = (string) ($data['content'] ?? '');
        $excerpt = trim((string) ($data['excerpt'] ?? ''));
        if ('' === $excerpt) {
            $excerpt = mb_substr(trim((string) preg_replace('/\s+/u', ' ', strip_tags($content))), 0, 180);
        }

        $published = trim((string) ($data['published_at'] ?? ''));
        $published = '' !== $published ? date('Y-m-d H:i:s', strtotime($published) ?: time()) : date('Y-m-d H:i:s');

        $cover = trim((string) ($data['cover'] ?? ''));
        if ($coverFile instanceof \think\File && $coverFile->isValid()) {
            $up = $this->saveCover($coverFile);
            if (!$up['ok']) {
                return ['ok' => false, 'error' => (string) $up['error']];
            }
            $cover = (string) $up['path'];
        }

        $payload = [
            'title'        => mb_substr($title, 0, 255),
            'excerpt'      => mb_substr($excerpt, 0, 500),
            'content'      => $content,
            'category'     => $info['category'],
            'cover'        => $cover,
            'published_at' => $published,
            'is_top'       => !empty($data['is_top']) ? 1 : 0,
        ];

        if ($id) {
            $row = Article::where('id', $id)->where('category', $info['category'])->find();
            if (!$row) {
                return ['ok' => false, 'error' => '内容不存在。'];
            }
            $oldCover = (string) $row['cover'];
            if ($oldCover !== $cover && 0 === strpos($oldCover, 'uploads/news/')) {
                $this->deletePublicFile($oldCover);
            }
            Article::where('id', $id)->update($payload);
            return ['ok' => true, 'id' => $id];
        }

        $payload['source_id'] = (int) Article::max('source_id') + 1;
        $payload['slug']      = $info['category'] . '-' . time() . '-' . bin2hex(random_bytes(4));
        $row                  = Article::create($payload);
        return ['ok' => true, 'id' => (int) $row['id']];
    }

    public function deleteArticle(string $type, int $id): bool
    {
        $info = $this->typeInfo($type);
        $row  = Article::where('id', $id)->where('category', $info['category'])->find();
        if (!$row) {
            return false;
        }
        $cover = (string) $row['cover'];
        if (0 === strpos($cover, 'uploads/news/')) {
            $this->deletePublicFile($cover);
        }
        Article::where('id', $id)->delete();
        return true;
    }

    // -----------------------------------------------------------------------
    // 资源下载
    // -----------------------------------------------------------------------

    /**
     * @return array<int,array>
     */
    public function downloads(string $q = '', int $limit = 300): array
    {
        $query = Download::order('sort', 'asc')->order('id', 'desc');
        if ('' !== trim($q)) {
            $query->where('title', 'like', '%' . trim($q) . '%');
        }
        return $query->limit($limit)->select()->toArray();
    }

    /**
     * 前台可下载资源。
     *
     * @return array<int,array>
     */
    public function publicDownloads(int $limit = 200): array
    {
        return Download::where('enabled', 1)
            ->order('sort', 'asc')
            ->order('published_at', 'desc')
            ->order('id', 'desc')
            ->limit($limit)
            ->select()
            ->toArray();
    }

    public function findDownload(int $id): ?array
    {
        $row = Download::find($id);
        return $row ? $row->toArray() : null;
    }

    /**
     * @return array{ok:bool,error?:string,id?:int}
     */
    public function saveDownload(?int $id, array $data, $file = null): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        if ('' === $title) {
            return ['ok' => false, 'error' => '请填写资源名称。'];
        }

        $row  = $id ? Download::find($id) : null;
        if ($id && !$row) {
            return ['ok' => false, 'error' => '资源不存在。'];
        }

        $filePath = $row ? (string) $row['file_path'] : '';
        $fileName = $row ? (string) $row['file_name'] : '';
        $fileSize = $row ? (int) $row['file_size'] : 0;

        if ($file instanceof \think\File && $file->isValid()) {
            $up = $this->saveDownloadFile($file);
            if (!$up['ok']) {
                return ['ok' => false, 'error' => (string) $up['error']];
            }
            if ('' !== $filePath) {
                $this->deleteStorageFile($filePath);
            }
            $filePath = (string) $up['path'];
            $fileName = (string) $up['name'];
            $fileSize = (int) $up['size'];
        } elseif (!$row) {
            return ['ok' => false, 'error' => '请上传资源文件。'];
        }

        $published = trim((string) ($data['published_at'] ?? ''));
        $published = '' !== $published ? date('Y-m-d H:i:s', strtotime($published) ?: time()) : date('Y-m-d H:i:s');

        $payload = [
            'title'        => mb_substr($title, 0, 190),
            'category'     => mb_substr(trim((string) ($data['category'] ?? '')), 0, 60),
            'description'  => (string) ($data['description'] ?? ''),
            'file_path'    => $filePath,
            'file_name'    => mb_substr($fileName, 0, 190),
            'file_size'    => $fileSize,
            'sort'         => (int) ($data['sort'] ?? 0),
            'enabled'      => !empty($data['enabled']) ? 1 : 0,
            'published_at' => $published,
            'updated_at'   => date('Y-m-d H:i:s'),
        ];

        if ($row) {
            Download::where('id', $id)->update($payload);
            return ['ok' => true, 'id' => $id];
        }
        $payload['downloads']  = 0;
        $payload['created_at'] = date('Y-m-d H:i:s');
        $created = Download::create($payload);
        return ['ok' => true, 'id' => (int) $created['id']];
    }

    public function deleteDownload(int $id): bool
    {
        $row = Download::find($id);
        if (!$row) {
            return false;
        }
        $this->deleteStorageFile((string) $row['file_path']);
        Download::where('id', $id)->delete();
        return true;
    }

    /**
     * 读取可下载文件并累加下载次数。
     *
     * @return array{path:string,name:string,size:int,row:array}|null
     */
    public function downloadFile(int $id): ?array
    {
        $row = Download::where('id', $id)->where('enabled', 1)->find();
        if (!$row) {
            return null;
        }
        $relative = ltrim((string) $row['file_path'], '/');
        if ('' === $relative || 0 !== strpos($relative, 'downloads/')) {
            return null;
        }
        $base = realpath(root_path() . 'storage/downloads');
        $path = realpath(root_path() . 'storage/' . $relative);
        if (!$base || !$path || 0 !== strpos($path, $base . DIRECTORY_SEPARATOR) || !is_file($path)) {
            return null;
        }
        Download::where('id', $id)->inc('downloads')->update();
        return [
            'path' => $path,
            'name' => (string) $row['file_name'] ?: basename($path),
            'size' => (int) $row['file_size'],
            'row'  => $row->toArray(),
        ];
    }

    public static function sizeLabel(int $bytes): string
    {
        if ($bytes <= 0) {
            return '—';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i     = 0;
        $value = (float) $bytes;
        while ($value >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') . ' ' . $units[$i];
    }

    // -----------------------------------------------------------------------
    // 文件处理
    // -----------------------------------------------------------------------

    /**
     * @return array{ok:bool,error?:string,path?:string}
     */
    private function saveCover(\think\File $file): array
    {
        if ((int) $file->getSize() > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => '封面不能超过 5MB。'];
        }
        $ext = strtolower((string) $file->getOriginalExtension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return ['ok' => false, 'error' => '封面仅支持 JPG / PNG / WebP / GIF。'];
        }
        $dir = root_path() . 'public/uploads/news';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'error' => '封面目录创建失败。'];
        }
        $name = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        try {
            $file->move($dir, $name);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => '封面保存失败。'];
        }
        return ['ok' => true, 'path' => 'uploads/news/' . $name];
    }

    /**
     * @return array{ok:bool,error?:string,path?:string,name?:string,size?:int}
     */
    private function saveDownloadFile(\think\File $file): array
    {
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > 50 * 1024 * 1024) {
            return ['ok' => false, 'error' => '资源文件不能超过 50MB。'];
        }
        $ext = strtolower((string) $file->getOriginalExtension());
        $allowed = ['zip', 'rar', '7z', 'tar', 'gz', 'tgz', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'md', 'iso', 'img', 'apk', 'exe'];
        if (!in_array($ext, $allowed, true)) {
            return ['ok' => false, 'error' => '不支持的资源类型，请上传压缩包、文档或镜像文件。'];
        }
        $dir = root_path() . 'storage/downloads';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'error' => '资源目录创建失败。'];
        }
        $name = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        try {
            $file->move($dir, $name);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => '资源文件保存失败。'];
        }
        return [
            'ok'   => true,
            'path' => 'downloads/' . $name,
            'name' => basename((string) $file->getOriginalName()) ?: $name,
            'size' => $size,
        ];
    }

    private function deletePublicFile(string $path): void
    {
        $abs = root_path() . 'public/' . ltrim($path, '/');
        if (is_file($abs)) {
            @unlink($abs);
        }
    }

    private function deleteStorageFile(string $path): void
    {
        if (0 !== strpos($path, 'downloads/')) {
            return;
        }
        $abs = root_path() . 'storage/' . ltrim($path, '/');
        if (is_file($abs)) {
            @unlink($abs);
        }
    }
}
