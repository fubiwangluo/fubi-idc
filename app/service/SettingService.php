<?php
declare(strict_types=1);

namespace app\service;

use app\model\Setting;

/**
 * 站点设置读写。
 */
class SettingService
{
    private ?array $cache = null;

    public function all(): array
    {
        if (null === $this->cache) {
            $this->cache = [];
            try {
                $this->cache = Setting::column('v', 'k');
            } catch (\Throwable $e) {
                $this->cache = [];
            }
        }
        return $this->cache;
    }

    public function get(string $key, string $default = ''): string
    {
        $all = $this->all();
        return array_key_exists($key, $all) ? (string) $all[$key] : $default;
    }

    public function set(string $key, string $value): void
    {
        Setting::where('k', $key)->delete();
        Setting::create(['k' => $key, 'v' => $value]);
        if (null !== $this->cache) {
            $this->cache[$key] = $value;
        }
    }

    /**
     * 邮件设置直接从数据库读取，避免保存后当前请求读到旧缓存。
     */
    public function mailSettings(): array
    {
        $rows = [];
        try {
            $rows = Setting::where('k', 'like', 'mail%')->column('v', 'k');
        } catch (\Throwable $e) {
            $rows = [];
        }
        return $rows;
    }

    public function mailSetting(string $key, string $default = ''): string
    {
        $settings = $this->mailSettings();
        return array_key_exists($key, $settings) ? (string) $settings[$key] : $default;
    }

    public function brand(): string
    {
        return $this->get('brand_name', (string) config('fubi.site.name'));
    }
}
