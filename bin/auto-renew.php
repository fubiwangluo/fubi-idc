<?php
declare(strict_types=1);

/**
 * 到期自动续费任务。
 *
 * 规则：auto_renew=1、状态为已开通、到期时间在 3 天内，
 * 且没有待支付的续费账单时，用账户余额自动续费并同步上游。
 *
 * 运行：php bin/auto-renew.php
 * 建议 crontab 每小时执行一次。
 */

require dirname(__DIR__) . '/vendor/autoload.php';

$app = new think\App();
$app->initialize();

use app\model\Invoice;
use app\model\Service;
use app\service\BillingService;
use think\facade\Db;

$logFile = dirname(__DIR__) . '/storage/auto-renew.log';
$log = static function (string $msg) use ($logFile): void {
    @file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND);
};

$billing = app(BillingService::class);
$now     = time();
$deadline = date('Y-m-d H:i:s', $now + 3 * 86400);

$rows = Service::where('auto_renew', 1)
    ->where('status', 'active')
    ->where('due_at', '<>', null)
    ->where('due_at', '<=', $deadline)
    ->where('due_at', '>', date('Y-m-d H:i:s', $now - 7 * 86400))
    ->select();

$done = 0;
$skip = 0;
$fail = 0;

foreach ($rows as $svc) {
    $a   = $svc->toArray();
    $sid = (int) $a['id'];
    $uid = (int) $a['user_id'];

    // 已有待支付的续费账单则跳过，避免重复生成。
    $pending = Invoice::where('service_id', $sid)
        ->where('type', 'renew')
        ->where('status', 'unpaid')
        ->count();
    if ($pending > 0) {
        $skip++;
        continue;
    }

    $iid = 0;
    $oid = 0;
    try {
        $order = $billing->createRenewal($sid, (string) $a['cycle'], $uid);
        $iid   = (int) $order['invoice_id'];
        $oid   = (int) ($order['order_id'] ?? 0);
        $total = (float) $order['amount'];
        $balance = (float) Db::name('users')->where('id', $uid)->value('balance');

        if ($balance < $total) {
            // 余额不足时不要留下未支付账单，否则下次任务会误判为「已有待支付账单」。
            Invoice::where('id', $iid)->delete();
            if ($oid > 0) { \app\model\Order::where('id', $oid)->delete(); }
            $iid = 0;
            $skip++;
            $log("余额不足跳过 #{$sid} {$a['name']}：需要 ¥{$total}，余额 ¥{$balance}");
            continue;
        }

        $billing->payInvoice($iid, 'balance');
        $done++;
        $log("自动续费成功 #{$sid} {$a['name']}：¥{$total}（账单 #{$iid}）");
    } catch (\Throwable $e) {
        $fail++;
        if ($iid > 0 && 'unpaid' === (string) Invoice::where('id', $iid)->value('status')) {
            Invoice::where('id', $iid)->delete();
            if ($oid > 0) { \app\model\Order::where('id', $oid)->delete(); }
        }
        $log("自动续费失败 #{$sid} {$a['name']}：" . $e->getMessage());
    }
}

$log("任务结束：成功 {$done}，跳过 {$skip}，失败 {$fail}");
echo "auto-renew done: ok={$done} skip={$skip} fail={$fail}\n";
