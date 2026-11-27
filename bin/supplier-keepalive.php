<?php
declare(strict_types=1);

/**
 * 上游连接保活 & 登录令牌刷新。
 *
 * 财务/V10 的登录接口返回的 JWT 有效期固定 2 小时，失效后上游返回
 * 「请登陆后再试」。3.8.0 插件是每次请求前重新登录；本系统缓存令牌并
 * 提前刷新，本任务再定时保活一次，做到：
 * - 令牌始终处于有效期内，避免长时间空闲后第一次调用失败；
 * - 上游不可达/凭证被重置时写日志，后台供应商卡片显示明确提示。
 *
 * 注意：「API 管理 → 验证并查看」只是上游客户端身份校验后显示密钥，
 * 不是限期调用开关；只有上游重置/关闭 API 时才需要人工更新密钥。
 *
 * 运行：/www/server/php/82/bin/php bin/supplier-keepalive.php
 * 建议 crontab 每 20 分钟执行一次。
 */

require dirname(__DIR__) . '/vendor/autoload.php';

$app = new think\App();
$app->initialize();

use app\model\Supplier;
use app\service\MofangService;
use app\service\upstream\BaseClient;

$logFile = dirname(__DIR__) . '/storage/supplier-keepalive.log';

$suppliers = Supplier::where('enabled', 1)->select()->toArray();
if (!$suppliers) {
    @file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . "] 没有启用的供应商，跳过。\n", FILE_APPEND);
    exit(0);
}

$mark = static function (string $name, int $id, bool $ok, string $msg) use ($logFile): void {
    Supplier::where('id', $id)->update([
        'health_ok'  => $ok ? 1 : 0,
        'health_msg' => mb_substr($msg, 0, 480),
        'health_at'  => date('Y-m-d H:i:s'),
    ]);
    @file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] ' . $name . ' ' . $msg . "\n", FILE_APPEND);
};

foreach ($suppliers as $supplier) {
    $name = (string) ($supplier['name'] ?? ('#' . $supplier['id']));
    $msg  = '';
    $ok   = false;
    // 上游偶发抖动较常见，失败后重试一次再判定，避免把瞬时超时记成故障。
    for ($attempt = 1; $attempt <= 2; $attempt++) {
        try {
            $client = MofangService::makeClient($supplier);
            // 强制重新鉴权，确保令牌处于新鲜状态；鉴权成功即说明 API 密钥验证有效。
            $client->auth(true);
            // 再轻量请求一次商品接口，确认业务接口可用。
            $res = $client->call('GET', 'api/product/list', ['limit' => 1]);
            if (!empty($res['ok'])) {
                $ok  = true;
                $msg = '正常';
                break;
            }
            $raw = (string) ($res['msg'] ?? '未知错误');
            if (preg_match('/timeout|timed out|超时/i', $raw)) {
                // 鉴权已通过，只是商品接口慢，不当作密钥失效。
                $ok  = true;
                $msg = '鉴权正常；商品接口超时（上游响应较慢，可稍后重试）';
                break;
            }
            $msg = '检查失败：' . BaseClient::friendlyError($raw);
        } catch (\Throwable $e) {
            $msg = '异常：' . BaseClient::friendlyError($e->getMessage());
        }
        if ($attempt < 2) {
            sleep(2);
        }
    }
    $mark($name, (int) $supplier['id'], $ok, $msg);
}
