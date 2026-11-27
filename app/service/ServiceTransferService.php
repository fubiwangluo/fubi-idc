<?php
declare(strict_types=1);

namespace app\service;

use app\model\Service;
use app\model\User;
use think\facade\Db;

/**
 * 服务过户：客户发起，后台审核后变更服务归属。
 */
class ServiceTransferService
{
    public function __construct(
        private BillingService $billing,
        private NotificationService $notifications,
        private RbacService $rbac
    ) {
    }

    public function statuses(): array
    {
        return [
            'pending'   => '待审核',
            'approved'  => '已过户',
            'rejected'  => '已驳回',
            'cancelled' => '已取消',
        ];
    }

    public function statusLabel(string $status): string
    {
        return $this->statuses()[$status] ?? $status;
    }

    public function find(int $id): ?array
    {
        $row = Db::name('service_transfers')->where('id', $id)->find();
        return $row ?: null;
    }

    public function pendingForService(int $serviceId): ?array
    {
        $row = Db::name('service_transfers')
            ->where('service_id', $serviceId)
            ->where('status', 'pending')
            ->order('id', 'desc')
            ->find();
        return $row ?: null;
    }

    /**
     * @return array<int,array>
     */
    public function userList(int $uid): array
    {
        $rows = Db::name('service_transfers')->alias('t')
            ->field('t.*, s.name AS service_name, u.display_name AS to_name, u.email AS to_email')
            ->leftJoin('services s', 's.id = t.service_id')
            ->leftJoin('users u', 'u.id = t.to_user_id')
            ->where(function ($query) use ($uid) {
                $query->where('t.from_user_id', $uid)->whereOr('t.to_user_id', $uid);
            })
            ->order('t.id', 'desc')
            ->limit(50)
            ->select()
            ->toArray();
        foreach ($rows as &$row) {
            $row['status_label'] = $this->statusLabel((string) $row['status']);
        }
        unset($row);
        return $rows;
    }

    /**
     * @return array<int,array>
     */
    public function forService(int $serviceId): array
    {
        return Db::name('service_transfers')->where('service_id', $serviceId)->order('id', 'desc')->limit(20)->select()->toArray();
    }

    /**
     * @return array{ok:bool,error?:string,id?:int}
     */
    public function request(int $uid, int $serviceId, string $target, string $reason): array
    {
        $service = $this->billing->getService($serviceId);
        if (!$service || (int) $service['user_id'] !== $uid) {
            return ['ok' => false, 'error' => '服务不存在。'];
        }
        if ('active' !== (string) $service['status']) {
            return ['ok' => false, 'error' => '只有已开通的服务可以申请过户。'];
        }
        if ($this->pendingForService($serviceId)) {
            return ['ok' => false, 'error' => '该服务已有待审核的过户申请。'];
        }
        if ('approved' !== app(RealnameService::class)->status($uid)) {
            return ['ok' => false, 'error' => '请先完成实名认证后再申请过户。'];
        }

        $target = trim($target);
        if ('' === $target) {
            return ['ok' => false, 'error' => '请填写接收方邮箱或手机号。'];
        }
        $phone = SmsService::normalizePhone($target);
        $targetUser = null;
        if (SmsService::isValidPhone($phone)) {
            $targetUser = User::where('phone', $phone)->find();
        }
        if (!$targetUser && filter_var($target, FILTER_VALIDATE_EMAIL)) {
            $targetUser = User::where('email', mb_strtolower($target))->find();
        }
        if (!$targetUser) {
            return ['ok' => false, 'error' => '接收方账号不存在，请确认邮箱或手机号。'];
        }
        $toId = (int) $targetUser['id'];
        if ($toId === $uid) {
            return ['ok' => false, 'error' => '不能过户给自己。'];
        }
        if ('approved' !== app(RealnameService::class)->status($toId)) {
            return ['ok' => false, 'error' => '接收方需要先完成实名认证。'];
        }

        $reason = mb_substr(trim($reason), 0, 255);
        $id = (int) Db::name('service_transfers')->insertGetId([
            'number'       => 'ST' . date('YmdHis') . random_int(1000, 9999),
            'service_id'   => $serviceId,
            'from_user_id' => $uid,
            'to_user_id'   => $toId,
            'reason'       => $reason,
            'status'       => 'pending',
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        try {
            $this->notifications->transferRequested($service, $targetUser->toArray());
        } catch (\Throwable $e) {
            \think\facade\Log::warning('过户申请通知失败: ' . $e->getMessage());
        }
        return ['ok' => true, 'id' => $id];
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function cancel(int $uid, int $id): array
    {
        $row = Db::name('service_transfers')->where('id', $id)->where('from_user_id', $uid)->find();
        if (!$row || 'pending' !== (string) $row['status']) {
            return ['ok' => false, 'error' => '只有待审核的过户申请可以取消。'];
        }
        Db::name('service_transfers')->where('id', $id)->update([
            'status'     => 'cancelled',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true];
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function approve(int $adminId, int $id, string $note): array
    {
        $note = mb_substr(trim($note), 0, 255);
        try {
            Db::transaction(function () use ($adminId, $id, $note) {
                $row = Db::name('service_transfers')->where('id', $id)->lock(true)->find();
                if (!$row || 'pending' !== (string) $row['status']) {
                    throw new \RuntimeException('过户申请不存在或已处理。');
                }
                $service = Db::name('services')->where('id', (int) $row['service_id'])->lock(true)->find();
                if (!$service) {
                    throw new \RuntimeException('服务不存在。');
                }
                if ((int) $service['user_id'] !== (int) $row['from_user_id']) {
                    throw new \RuntimeException('服务归属已变化，请刷新后重试。');
                }
                if ('terminated' === (string) $service['status']) {
                    throw new \RuntimeException('已删除的服务不能过户。');
                }
                Db::name('services')->where('id', (int) $service['id'])->update([
                    'user_id'    => (int) $row['to_user_id'],
                    'auto_renew' => 0,
                ]);
                Db::name('service_transfers')->where('id', $id)->update([
                    'status'      => 'approved',
                    'admin_id'    => $adminId,
                    'admin_note'  => $note,
                    'reviewed_at' => date('Y-m-d H:i:s'),
                    'updated_at'  => date('Y-m-d H:i:s'),
                ]);
            });
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }

        $row = $this->find($id);
        if ($row) {
            $service = $this->billing->getService((int) $row['service_id']);
            $from = User::find((int) $row['from_user_id']);
            $to = User::find((int) $row['to_user_id']);
            if ($service && $from && $to) {
                try {
                    $this->notifications->transferResult($service, $from->toArray(), $to->toArray(), true, $note);
                } catch (\Throwable $e) {
                    \think\facade\Log::warning('过户结果通知失败: ' . $e->getMessage());
                }
            }
            $this->rbac->log('service.transfer.approve', 'service', (int) $row['service_id'], 'to=' . (int) $row['to_user_id']);
        }
        return ['ok' => true];
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function reject(int $adminId, int $id, string $note): array
    {
        $note = trim($note);
        if ('' === $note) {
            return ['ok' => false, 'error' => '请填写驳回原因。'];
        }
        $row = $this->find($id);
        if (!$row || 'pending' !== (string) $row['status']) {
            return ['ok' => false, 'error' => '过户申请不存在或已处理。'];
        }
        Db::name('service_transfers')->where('id', $id)->update([
            'status'      => 'rejected',
            'admin_id'    => $adminId,
            'admin_note'  => mb_substr($note, 0, 255),
            'reviewed_at' => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        $service = $this->billing->getService((int) $row['service_id']);
        $from = User::find((int) $row['from_user_id']);
        $to = User::find((int) $row['to_user_id']);
        if ($service && $from && $to) {
            try {
                $this->notifications->transferResult($service, $from->toArray(), $to->toArray(), false, $note);
            } catch (\Throwable $e) {
                \think\facade\Log::warning('过户结果通知失败: ' . $e->getMessage());
            }
        }
        $this->rbac->log('service.transfer.reject', 'service', (int) $row['service_id'], mb_substr($note, 0, 100));
        return ['ok' => true];
    }

    /**
     * 后台列表。
     *
     * @return array<int,array>
     */
    public function adminList(string $status = ''): array
    {
        $query = Db::name('service_transfers')->alias('t')
            ->field('t.*, s.name AS service_name, f.display_name AS from_name, f.email AS from_email, u.display_name AS to_name, u.email AS to_email')
            ->leftJoin('services s', 's.id = t.service_id')
            ->leftJoin('users f', 'f.id = t.from_user_id')
            ->leftJoin('users u', 'u.id = t.to_user_id');
        if (in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true)) {
            $query->where('t.status', $status);
        }
        return $query->orderRaw("FIELD(t.status,'pending','approved','rejected','cancelled')")
            ->order('t.id', 'desc')
            ->limit(200)
            ->select()
            ->toArray();
    }
}
