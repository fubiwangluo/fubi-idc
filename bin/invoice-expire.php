<?php
declare(strict_types=1);

/**
 * 自动取消超时未支付账单。
 *
 * 运行：php bin/invoice-expire.php
 * 建议 crontab 每 30 分钟执行一次。
 */

require dirname(__DIR__) . '/vendor/autoload.php';

$app = new think\App();
$app->initialize();

if ('1' !== (string) setting('invoice_expire_enabled', '0')) {
    exit(0);
}
$hours = max(1, (int) setting('invoice_expire_hours', '72'));
$count = app(\app\service\BillingService::class)->expireUnpaidInvoices($hours);
$line = '[' . date('Y-m-d H:i:s') . '] cancelled=' . $count . ' hours=' . $hours;
@file_put_contents(dirname(__DIR__) . '/storage/invoice-expire.log', $line . "\n", FILE_APPEND);
echo $line . "\n";
