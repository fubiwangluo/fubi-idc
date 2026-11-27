<?php
declare(strict_types=1);

/**
 * 服务到期生命周期任务：提醒、暂停、终止、上游动作重试。
 *
 * 运行：php bin/service-lifecycle.php
 * 建议 crontab 每 5 分钟执行一次。
 */

require dirname(__DIR__) . '/vendor/autoload.php';

$app = new think\App();
$app->initialize();

$svc = app(\app\service\ServiceLifecycleService::class);
$stats = $svc->run();

$line = '[' . date('Y-m-d H:i:s') . '] reminded=' . $stats['reminded']
    . ' suspended=' . $stats['suspended']
    . ' terminated=' . $stats['terminated']
    . ' retried=' . $stats['retried'];
@file_put_contents(dirname(__DIR__) . '/storage/service-lifecycle.log', $line . "\n", FILE_APPEND);
echo $line . "\n";
