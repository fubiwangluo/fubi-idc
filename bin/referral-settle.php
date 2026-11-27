<?php
declare(strict_types=1);

/**
 * 推介佣金冻结期结算。
 *
 * 运行：php bin/referral-settle.php
 * 建议 crontab 每 30 分钟执行一次。
 */

require dirname(__DIR__) . '/vendor/autoload.php';

$app = new think\App();
$app->initialize();

$count = app(\app\service\ReferralService::class)->settlePending();
$line = '[' . date('Y-m-d H:i:s') . '] settled=' . $count;
@file_put_contents(dirname(__DIR__) . '/storage/referral-settle.log', $line . "\n", FILE_APPEND);
echo $line . "\n";
