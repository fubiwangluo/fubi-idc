<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Db;

/**
 * 服务端限流（数据库计数，跨会话/跨进程生效）。
 *
 * 用于登录、验证码发送等场景，避免只靠 Session 计数被清 Cookie 绕过。
 */
class RateLimiter
{
    /**
     * 记录一次命中并判断是否超限。
     *
     * @return array{allowed:bool,hits:int,retry:int}
     */
    public function hit(string $bucket, int $max, int $windowSeconds): array
    {
        $bucket = mb_substr($bucket, 0, 120);
        $now    = time();
        $nowStr = date('Y-m-d H:i:s', $now);
        $reset  = date('Y-m-d H:i:s', $now + max(1, $windowSeconds));

        try {
            Db::execute(
                'INSERT INTO `fa_throttles` (`bucket`, `hits`, `reset_at`, `updated_at`) VALUES (?, 1, ?, ?) '
                . 'ON DUPLICATE KEY UPDATE '
                . '`hits` = IF(`reset_at` <= ?, 1, `hits` + 1), '
                . '`reset_at` = IF(`reset_at` <= ?, VALUES(`reset_at`), `reset_at`), '
                . '`updated_at` = VALUES(`updated_at`)',
                [$bucket, $reset, $nowStr, $nowStr, $nowStr]
            );
            $row = Db::name('throttles')->where('bucket', $bucket)->find();
        } catch (\Throwable $e) {
            // 限流表不可用时放行，避免因基础设施问题阻断登录。
            return ['allowed' => true, 'hits' => 0, 'retry' => 0];
        }

        // 低概率清理过期计数，避免限流表无限增长。
        if (1 === random_int(1, 200)) {
            try {
                Db::name('throttles')->where('reset_at', '<', date('Y-m-d H:i:s', $now - 86400))->delete();
            } catch (\Throwable $e) {
                // 忽略清理失败。
            }
        }

        $hits     = (int) ($row['hits'] ?? 1);
        $resetAt  = strtotime((string) ($row['reset_at'] ?? '')) ?: ($now + $windowSeconds);
        $retry    = max(0, $resetAt - $now);
        return [
            'allowed' => $hits <= $max,
            'hits'    => $hits,
            'retry'   => $retry,
        ];
    }

    /**
     * 成功后清除计数。
     */
    public function clear(string $bucket): void
    {
        try {
            Db::name('throttles')->where('bucket', mb_substr($bucket, 0, 120))->delete();
        } catch (\Throwable $e) {
            // 忽略
        }
    }

    public function retryText(int $seconds): string
    {
        if ($seconds <= 60) {
            return max(1, $seconds) . ' 秒';
        }
        return (int) ceil($seconds / 60) . ' 分钟';
    }
}
