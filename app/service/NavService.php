<?php
declare(strict_types=1);

namespace app\service;

/**
 * 前台导航菜单设置。
 *
 * 存储为 settings.front_nav_items 的 JSON 数组，后台可增删和排序。
 */
class NavService
{
    public const KEY = 'front_nav_items';

    public function defaults(): array
    {
        return [
            ['label' => '首页', 'url' => '/', 'badge' => ''],
            ['label' => '产品与服务', 'url' => 'product', 'badge' => ''],
            ['label' => '最新活动', 'url' => 'activity', 'badge' => 'HOT'],
        ];
    }

    /**
     * @return array<int,array{label:string,url:string,badge:string}>
     */
    public function items(): array
    {
        $raw = (string) app(SettingService::class)->get(self::KEY, '');
        if ('' === $raw) {
            return $this->defaults();
        }
        $rows = json_decode($raw, true);
        if (!is_array($rows) || !$rows) {
            return $this->defaults();
        }
        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            if ('' === $label) {
                continue;
            }
            $out[] = [
                'label' => mb_substr($label, 0, 30),
                'url'   => mb_substr(trim((string) ($row['url'] ?? '')), 0, 255),
                'badge' => mb_substr(trim((string) ($row['badge'] ?? '')), 0, 20),
            ];
        }
        return $out ?: $this->defaults();
    }

    /**
     * @param array<int,array> $rows
     */
    public function save(array $rows): void
    {
        $clean = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            if ('' === $label) {
                continue;
            }
            $clean[] = [
                'label' => mb_substr($label, 0, 30),
                'url'   => mb_substr(trim((string) ($row['url'] ?? '')), 0, 255),
                'badge' => mb_substr(trim((string) ($row['badge'] ?? '')), 0, 20),
            ];
        }
        app(SettingService::class)->set(self::KEY, json_encode($clean, JSON_UNESCAPED_UNICODE));
    }
}
