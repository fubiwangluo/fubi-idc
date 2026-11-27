<?php
declare(strict_types=1);

/**
 * 服务监控：安装完成提醒 + 指标告警检查。
 *
 * 运行：php bin/service-monitor.php
 * 建议 crontab 每 5 分钟执行一次。
 */

require dirname(__DIR__) . '/vendor/autoload.php';

$app = new think\App();
$app->initialize();

use app\service\ServiceMonitorService;

$svc = app(ServiceMonitorService::class);
$installed = $svc->markInstalled();
$stats = $svc->runAll();

$line = sprintf(
    '[%s] installed_done=%d checked=%d alerts=%d failed=%d',
    date('Y-m-d H:i:s'),
    $installed,
    $stats['checked'],
    $stats['alerts'],
    $stats['failed']
);
@file_put_contents(dirname(__DIR__) . '/storage/service-monitor.log', $line . "\n", FILE_APPEND | LOCK_EX);
echo $line . "\n";
