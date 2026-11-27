<?php
declare(strict_types=1);

namespace app\service;

use app\model\Article;
use think\facade\Db;

/**
 * 最新活动：列表、详情与后台维护。
 *
 * 活动沿用 fa_articles 的 activity 分类，额外使用
 * activity_status / activity_badge / activity_time 三个字段。
 */
class ActivityService
{
    public const CATEGORY = 'activity';

    public function statuses(): array
    {
        return [
            'ongoing'  => '进行中',
            'upcoming' => '活动预告',
            'ended'    => '已结束',
            'longterm' => '长期有效',
        ];
    }

    public function tabs(): array
    {
        return [
            'all'      => '全部活动',
            'ongoing'  => '正在进行',
            'upcoming' => '活动预告',
            'ended'    => '已结束',
        ];
    }

    public function statusLabel(string $status): string
    {
        return $this->statuses()[$status] ?? $status;
    }

    public function list(string $status = ''): array
    {
        $query = Article::where('category', self::CATEGORY)->whereNotNull('published_at');
        if ('' !== $status && isset($this->statuses()[$status])) {
            $query->where('activity_status', $status);
        }
        $rows = $query->order('published_at', 'desc')->order('id', 'desc')->select()->toArray();
        foreach ($rows as &$row) {
            $row = $this->decorate($row);
        }
        return $rows;
    }

    public function latest(int $limit = 3): array
    {
        $rows = Article::where('category', self::CATEGORY)
            ->whereNotNull('published_at')
            ->orderRaw("FIELD(activity_status,'ongoing','upcoming','longterm','ended')")
            ->order('published_at', 'desc')
            ->limit($limit)
            ->select()
            ->toArray();
        foreach ($rows as &$row) {
            $row = $this->decorate($row);
        }
        return $rows;
    }

    public function find(int $id): ?array
    {
        $row = Article::where('id', $id)->where('category', self::CATEGORY)->find();
        return $row ? $this->decorate($row->toArray()) : null;
    }

    public function decorate(array $row): array
    {
        $row['cover_url']   = $this->coverUrl((string) ($row['cover'] ?? ''));
        $row['summary']     = trim((string) ($row['excerpt'] ?? ''));
        if ('' === $row['summary']) {
            $row['summary'] = mb_substr(trim(strip_tags((string) ($row['content'] ?? ''))), 0, 80);
        }
        $row['status_label'] = $this->statusLabel((string) ($row['activity_status'] ?? 'ongoing'));
        $row['detail_url']   = fubi_url('activity/' . (int) $row['id']);

        // 倒计时：优先取结束时间，未开始时取开始时间。
        $now = time();
        $start = !empty($row['activity_starts_at'] ?? null) ? strtotime((string) $row['activity_starts_at']) : null;
        $end   = !empty($row['activity_ends_at'] ?? null) ? strtotime((string) $row['activity_ends_at']) : null;
        $row['countdown_at'] = null;
        $row['countdown_label'] = '';
        if ($end && $end > $now) {
            $row['countdown_at'] = date('c', $end);
            $row['countdown_label'] = '距结束';
        } elseif ($start && $start > $now) {
            $row['countdown_at'] = date('c', $start);
            $row['countdown_label'] = '距开始';
        } elseif ($end && $end <= $now) {
            $row['countdown_label'] = '已结束';
        }
        return $row;
    }

    public function coverUrl(string $cover): string
    {
        $cover = trim($cover);
        if ('' === $cover) {
            return asset('images/sky/news-1.jpg');
        }
        if (preg_match('#^https?://#i', $cover)) {
            return $cover;
        }
        if (0 === strpos($cover, 'assets/') || 0 === strpos($cover, 'uploads/')) {
            return fubi_url($cover);
        }
        return asset('images/sky/' . ltrim($cover, '/'));
    }

    public function adminList(): array
    {
        $rows = Article::where('category', self::CATEGORY)->order('published_at', 'desc')->order('id', 'desc')->select()->toArray();
        foreach ($rows as &$row) {
            $row = $this->decorate($row);
        }
        return $rows;
    }

    /**
     * @return array{ok:bool,error?:string,id?:int}
     */
    public function save(?int $id, array $data, $coverFile = null): array
    {
        $title  = trim((string) ($data['title'] ?? ''));
        $status = (string) ($data['activity_status'] ?? 'ongoing');
        $badge  = trim((string) ($data['activity_badge'] ?? ''));
        $time   = trim((string) ($data['activity_time'] ?? ''));
        $startsAt = trim((string) ($data['activity_starts_at'] ?? ''));
        $endsAt   = trim((string) ($data['activity_ends_at'] ?? ''));
        $cover  = trim((string) ($data['cover'] ?? ''));
        $text   = trim((string) ($data['content'] ?? ''));
        $date   = trim((string) ($data['published_at'] ?? ''));

        if ('' === $title || mb_strlen($title) > 255) {
            return ['ok' => false, 'error' => '请填写活动标题（255 字以内）。'];
        }
        if (!isset($this->statuses()[$status])) {
            $status = 'ongoing';
        }
        if (mb_strlen($badge) > 40) {
            return ['ok' => false, 'error' => '角标不能超过 40 字。'];
        }
        if (mb_strlen($time) > 100) {
            return ['ok' => false, 'error' => '活动时间不能超过 100 字。'];
        }
        $startsTs = '' !== $startsAt ? strtotime($startsAt) : null;
        $endsTs   = '' !== $endsAt ? strtotime($endsAt) : null;
        if ('' !== $startsAt && false === $startsTs) {
            return ['ok' => false, 'error' => '活动开始时间格式不正确。'];
        }
        if ('' !== $endsAt && false === $endsTs) {
            return ['ok' => false, 'error' => '活动结束时间格式不正确。'];
        }
        if ($startsTs && $endsTs && $endsTs <= $startsTs) {
            return ['ok' => false, 'error' => '活动结束时间必须晚于开始时间。'];
        }
        if ($coverFile) {
            $up = $this->saveCover($coverFile);
            if (!$up['ok']) {
                return ['ok' => false, 'error' => (string) $up['error']];
            }
            $cover = (string) $up['path'];
        }

        $publishedAt = '' !== $date ? date('Y-m-d H:i:s', strtotime($date)) : date('Y-m-d H:i:s');
        $payload = [
            'title'           => $title,
            'excerpt'         => mb_substr(trim((string) ($data['excerpt'] ?? '')), 0, 500),
            'content'         => $text,
            'cover'           => $cover,
            'activity_status' => $status,
            'activity_badge'  => $badge,
            'activity_time'   => $time,
            'activity_starts_at' => $startsTs ? date('Y-m-d H:i:s', $startsTs) : null,
            'activity_ends_at'   => $endsTs ? date('Y-m-d H:i:s', $endsTs) : null,
            'published_at'    => $publishedAt,
        ];

        if ($id) {
            $row = Article::where('id', $id)->where('category', self::CATEGORY)->find();
            if (!$row) {
                return ['ok' => false, 'error' => '活动不存在。'];
            }
            $oldCover = (string) $row['cover'];
            Article::where('id', $id)->update($payload);
            if ($cover !== $oldCover) {
                $this->deleteUploadedCover($oldCover);
            }
            return ['ok' => true, 'id' => $id];
        }

        $payload['category'] = self::CATEGORY;
        $payload['is_top']   = 0;
        // fa_articles.source_id 有唯一索引，新建活动需要分配一个不冲突的来源 ID。
        $payload['source_id'] = (int) Db::name('articles')->max('source_id') + 1;
        try {
            $newId = (int) Article::create($payload)->id;
        } catch (\Throwable $e) {
            // 并发创建时重试一次，避免唯一索引冲突。
            $payload['source_id'] = (int) Db::name('articles')->max('source_id') + 1;
            $newId = (int) Article::create($payload)->id;
        }
        return ['ok' => true, 'id' => $newId];
    }

    /**
     * @return array{ok:bool,error?:string,path?:string}
     */
    public function saveCover($file): array
    {
        if (!$file instanceof \think\File || !$file->isValid()) {
            return ['ok' => false, 'error' => '请选择有效的封面图片。'];
        }
        if ((int) $file->getSize() > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => '封面图片不能超过 5MB。'];
        }
        $ext = strtolower((string) $file->getOriginalExtension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return ['ok' => false, 'error' => '封面仅支持 JPG / PNG / WebP / GIF。'];
        }
        $dir = root_path() . 'public/uploads/activities';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'error' => '封面目录创建失败。'];
        }
        $name = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        try {
            $file->move($dir, $name);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => '封面保存失败。'];
        }
        return ['ok' => true, 'path' => 'uploads/activities/' . $name];
    }

    public function delete(int $id): bool
    {
        $row = Article::where('id', $id)->where('category', self::CATEGORY)->find();
        if (!$row) {
            return false;
        }
        $this->deleteUploadedCover((string) $row['cover']);
        Article::where('id', $id)->delete();
        return true;
    }

    private function deleteUploadedCover(string $cover): void
    {
        if (0 !== strpos($cover, 'uploads/activities/')) {
            return;
        }
        $path = root_path() . 'public/' . $cover;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function stats(): array
    {
        $rows = Db::name('articles')->where('category', self::CATEGORY)->field('activity_status,COUNT(*) AS c')->group('activity_status')->select()->toArray();
        $out  = ['all' => 0, 'ongoing' => 0, 'upcoming' => 0, 'ended' => 0, 'longterm' => 0];
        foreach ($rows as $row) {
            $out[$row['activity_status']] = (int) $row['c'];
            $out['all'] += (int) $row['c'];
        }
        return $out;
    }
}
