<?php
declare(strict_types=1);

namespace app\service;

use app\model\Service;
use app\model\Supplier;
use app\model\User;
use think\facade\Log;

/**
 * 服务到期生命周期：到期提醒、暂停、终止与上游动作重试。
 *
 * 本地到期时间是准绳；上游暂停/删除动作失败时记录 sync_error 并重试。
 */
class ServiceLifecycleService
{
    public function enabled(): bool
    {
        return '1' === (string) setting('service_lifecycle_enabled', '0');
    }

    public function remindDays(): array
    {
        $raw = (string) setting('service_remind_days', '7,3,1');
        $days = [];
        foreach (explode(',', $raw) as $part) {
            $n = (int) trim($part);
            if ($n > 0 && !in_array($n, $days, true)) {
                $days[] = $n;
            }
        }
        sort($days);
        return $days;
    }

    public function suspendDays(): int
    {
        return max(0, (int) setting('service_suspend_days', '3'));
    }

    public function terminateDays(): int
    {
        return max(0, (int) setting('service_terminate_days', '7'));
    }

    /**
     * @return array{reminded:int,suspended:int,terminated:int,retried:int,failed:int}
     */
    public function run(): array
    {
        $stats = ['reminded' => 0, 'suspended' => 0, 'terminated' => 0, 'retried' => 0, 'failed' => 0];
        if (!$this->enabled()) {
            return $stats;
        }
        $stats['reminded']   = $this->handleReminders();
        $stats['suspended']  = $this->handleSuspensions();
        $stats['terminated'] = $this->handleTerminations();
        $stats['retried']    = $this->retryPending();
        return $stats;
    }

    public function handleReminders(): int
    {
        $days = $this->remindDays();
        if (!$days) {
            return 0;
        }
        $now = time();
        $max = max($days);
        $rows = Service::where('status', 'active')
            ->where('due_at', '<>', null)
            ->where('due_at', '>', date('Y-m-d H:i:s', $now))
            ->where('due_at', '<=', date('Y-m-d H:i:s', $now + $max * 86400))
            ->limit(500)
            ->select();
        $sent = 0;
        foreach ($rows as $row) {
            $svc = $row->toArray();
            $due = strtotime((string) $svc['due_at']);
            if (!$due) {
                continue;
            }
            $daysLeft = max(0, (int) ceil(($due - $now) / 86400));
            $stage = 0;
            foreach ($days as $i => $d) {
                if ($daysLeft <= $d) {
                    $stage = $i + 1;
                    break;
                }
            }
            if ($stage <= (int) $svc['remind_stage']) {
                continue;
            }
            $this->notifyRenewal($svc, $daysLeft);
            Service::where('id', (int) $svc['id'])->update(['remind_stage' => $stage]);
            $sent++;
        }
        return $sent;
    }

    public function handleSuspensions(): int
    {
        if ('1' !== (string) setting('service_auto_suspend', '1')) {
            return 0;
        }
        $deadline = date('Y-m-d H:i:s', time() - $this->suspendDays() * 86400);
        $rows = Service::where('status', 'active')
            ->where('due_at', '<>', null)
            ->where('due_at', '<=', $deadline)
            ->limit(200)
            ->select();
        $count = 0;
        foreach ($rows as $row) {
            $svc = $row->toArray();
            $reason = '到期未续费';
            Service::where('id', (int) $svc['id'])->update([
                'status'        => 'suspended',
                'suspend_at'    => date('Y-m-d H:i:s'),
                'suspend_reason'=> $reason,
                'sync_action'   => 'suspend',
                'sync_status'   => 'pending',
                'last_sync_at'  => date('Y-m-d H:i:s'),
            ]);
            $svc['status'] = 'suspended';
            $this->applyUpstream($svc, 'suspend');
            $this->notifySuspended($svc, $reason);
            $count++;
        }
        return $count;
    }

    public function handleTerminations(): int
    {
        if ('1' !== (string) setting('service_auto_terminate', '1')) {
            return 0;
        }
        $deadline = date('Y-m-d H:i:s', time() - $this->terminateDays() * 86400);
        $rows = Service::where('status', 'suspended')
            ->where('suspend_at', '<>', null)
            ->where('suspend_at', '<=', $deadline)
            ->limit(200)
            ->select();
        $count = 0;
        foreach ($rows as $row) {
            $svc = $row->toArray();
            Service::where('id', (int) $svc['id'])->update([
                'status'        => 'terminated',
                'terminate_at'  => date('Y-m-d H:i:s'),
                'sync_action'   => 'terminate',
                'sync_status'   => 'pending',
                'last_sync_at'  => date('Y-m-d H:i:s'),
            ]);
            $svc['status'] = 'terminated';
            $this->applyUpstream($svc, 'terminate');
            $this->notifyTerminated($svc);
            $count++;
        }
        return $count;
    }

    public function retryPending(): int
    {
        $rows = Service::whereIn('sync_status', ['failed', 'pending'])
            ->whereIn('sync_action', ['suspend', 'unsuspend', 'terminate'])
            ->where('last_sync_at', '<=', date('Y-m-d H:i:s', time() - 300))
            ->limit(50)
            ->select();
        $count = 0;
        foreach ($rows as $row) {
            $svc = $row->toArray();
            if ($this->applyUpstream($svc, (string) $svc['sync_action'])) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * 续费成功后重置生命周期状态，并安排上游解除暂停。
     */
    public function markRenewed(int $sid): void
    {
        $svc = Service::find($sid);
        if (!$svc) {
            return;
        }
        $row = $svc->toArray();
        $needsUnsuspend = '' !== (string) ($row['suspend_at'] ?? '')
            || 'suspended' === (string) $row['status']
            || 'suspend' === (string) ($row['sync_action'] ?? '');
        Service::where('id', $sid)->update([
            'suspend_at'     => null,
            'suspend_reason' => '',
            'terminate_at'   => null,
            'remind_stage'   => 0,
            'sync_action'    => $needsUnsuspend ? 'unsuspend' : '',
            'sync_status'    => $needsUnsuspend ? 'pending' : 'synced',
            'last_sync_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    public function applyUpstream(array $svc, string $action): bool
    {
        $sid = (int) ($svc['id'] ?? 0);
        $supplierId = (int) ($svc['supplier_id'] ?? 0);
        $hostId = (string) ($svc['upstream_host_id'] ?? '');

        // 手动服务或没有上游主机 ID：只改本地状态。
        if ($supplierId <= 0 || '' === $hostId) {
            Service::where('id', $sid)->update([
                'sync_status'  => 'synced',
                'sync_error'   => '',
                'sync_action'  => '',
                'last_sync_at' => date('Y-m-d H:i:s'),
            ]);
            return true;
        }

        $supplier = Supplier::find($supplierId);
        if (!$supplier) {
            Service::where('id', $sid)->update([
                'sync_status'  => 'failed',
                'sync_error'   => '供应商不存在',
                'last_sync_at' => date('Y-m-d H:i:s'),
            ]);
            return false;
        }

        try {
            app(ProvisioningService::class)->action($supplier->toArray(), $svc, $action);
            Service::where('id', $sid)->update([
                'sync_status'  => 'synced',
                'sync_error'   => '',
                'sync_action'  => '',
                'last_sync_at' => date('Y-m-d H:i:s'),
            ]);
            return true;
        } catch (\Throwable $e) {
            $msg = mb_substr($e->getMessage(), 0, 500);
            Service::where('id', $sid)->update([
                'sync_status'  => 'failed',
                'sync_error'   => $msg,
                'sync_action'  => $action,
                'last_sync_at' => date('Y-m-d H:i:s'),
            ]);
            Log::warning('服务生命周期上游动作失败: service=' . $sid . ' action=' . $action . ' ' . $msg);
            return false;
        }
    }

    private function notifyRenewal(array $svc, int $daysLeft): void
    {
        $title = '服务即将到期提醒';
        $text = '您的服务「' . (string) $svc['name'] . '」将于 ' . (string) $svc['due_at']
            . ' 到期，剩余约 ' . $daysLeft . ' 天。请及时续费，避免服务被暂停。';
        $link = fubi_url('account/services/' . (int) $svc['id']);
        $this->notify((int) $svc['user_id'], $title, $text, $link);
    }

    private function notifySuspended(array $svc, string $reason): void
    {
        $title = '服务已暂停';
        $text = '您的服务「' . (string) $svc['name'] . '」因' . $reason
            . '已暂停。续费成功后会自动恢复，如有疑问请提交工单。';
        $link = fubi_url('account/services/' . (int) $svc['id']);
        $this->notify((int) $svc['user_id'], $title, $text, $link);
    }

    private function notifyTerminated(array $svc): void
    {
        $title = '服务已终止';
        $text = '您的服务「' . (string) $svc['name'] . '」因长期未续费已被终止，数据将无法恢复。';
        $link = fubi_url('account/services/' . (int) $svc['id']);
        $this->notify((int) $svc['user_id'], $title, $text, $link);
    }

    private function notify(int $uid, string $title, string $text, string $link): void
    {
        try {
            $notify = app(NotificationService::class);
            $notify->notifyUser($uid, 'service', $title, $text, $link);
            if ('1' === (string) setting('service_remind_mail', '1')) {
                $user = User::find($uid);
                $email = trim((string) ($user['email'] ?? ''));
                if ('' !== $email) {
                    $html = $notify->wrap($title, '<p style="margin:0 0 10px;font-size:14px;line-height:1.9">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p>');
                    $notify->notifyMail($email, $title, $html);
                }
            }
            if ('1' === (string) setting('service_remind_sms', '0')) {
                $user = User::find($uid);
                $phone = trim((string) ($user['phone'] ?? ''));
                if ('' !== $phone) {
                    app(SmsService::class)->sendNotice($phone, $text);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('服务到期通知失败: user=' . $uid . ' ' . $e->getMessage());
        }
    }
}
