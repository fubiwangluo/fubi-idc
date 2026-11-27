<?php
declare(strict_types=1);

namespace app\service;

use app\model\Department;
use app\model\Staff;
use app\model\Ticket;
use app\model\TicketMessage;
use app\model\TicketTransfer;

/**
 * 工单：客户提交、员工回复、转让、状态流转与数据范围。
 */
class TicketService
{
    public function __construct(
        private NotificationService $notifications,
        private AttachmentService $attachments
    ) {
    }

    public function types(): array
    {
        return ['presale' => '售前', 'tech' => '技术', 'billing' => '财务', 'abuse' => '风控', 'complaint' => '投诉'];
    }

    public function statuses(): array
    {
        return [
            'new'              => '待处理',
            'assigned'         => '已指派',
            'processing'       => '处理中',
            'waiting_customer' => '等待客户',
            'resolved'         => '已解决',
            'closed'           => '已关闭',
            'reopened'         => '已重新打开',
        ];
    }

    public function priorities(): array
    {
        return ['low' => '低', 'normal' => '普通', 'high' => '高', 'urgent' => '紧急'];
    }

    public function dataScopes(): array
    {
        return [
            'all'                 => '全部数据',
            'department'          => '本部门',
            'department_children' => '本部门及下级',
            'self'                => '仅本人',
            'assigned'            => '仅被指派',
        ];
    }

    public function typeLabel(string $type): string
    {
        return $this->types()[$type] ?? $type;
    }

    public function statusLabel(string $status): string
    {
        return $this->statuses()[$status] ?? $status;
    }

    public function priorityLabel(string $priority): string
    {
        return $this->priorities()[$priority] ?? $priority;
    }

    public function badgeClass(string $status): string
    {
        $map = [
            'active' => 'success', 'paid' => 'success', 'approved' => 'success',
            'pending' => 'warning', 'unpaid' => 'warning', 'new' => 'warning',
            'assigned' => 'info', 'processing' => 'info', 'waiting_customer' => 'warning',
            'reopened' => 'danger', 'suspended' => 'danger', 'rejected' => 'danger',
            'cancelled' => 'secondary', 'terminated' => 'secondary', 'closed' => 'secondary',
            'resolved' => 'success', 'low' => 'secondary', 'normal' => 'info',
            'high' => 'warning', 'urgent' => 'danger',
            'ongoing' => 'success', 'longterm' => 'success',
            'upcoming' => 'warning', 'ended' => 'secondary',
        ];
        return $map[$status] ?? 'secondary';
    }

    /**
     * 可选择的处理部门。
     *
     * @return array<int,array{id:int,name:string,code:string}>
     */
    public function departments(): array
    {
        return Department::where('status', 1)->order('sort', 'asc')->order('id', 'asc')->field('id,name,code')->select()->toArray();
    }

    public function departmentId(string $type): int
    {
        $map  = ['presale' => 'presale', 'tech' => 'tech', 'billing' => 'finance', 'abuse' => 'risk', 'complaint' => 'risk'];
        $code = $map[$type] ?? 'tech';
        return (int) Department::where('code', $code)->value('id');
    }

    /**
     * @return array{id:int,warning?:string}
     */
    public function create(int $uid, array $data, array $files = []): array
    {
        $subject   = trim((string) ($data['subject'] ?? ''));
        $content   = trim((string) ($data['content'] ?? ''));
        $type      = (string) ($data['type'] ?? 'tech');
        $priority  = (string) ($data['priority'] ?? 'normal');
        $serviceId = (int) ($data['service_id'] ?? 0);
        $departmentId = (int) ($data['department_id'] ?? 0);

        if (!isset($this->types()[$type])) {
            $type = 'tech';
        }
        if (!isset($this->priorities()[$priority])) {
            $priority = 'normal';
        }
        if ('' === $subject || mb_strlen($subject) > 190) {
            throw new \RuntimeException('请填写工单主题(190 字以内)。');
        }
        if ('' === $content || mb_strlen($content) > 10000) {
            throw new \RuntimeException('请填写问题描述(10000 字以内)。');
        }
        // 防灌水：限制开单频率与未关闭工单数量。
        $limiter = app(RateLimiter::class);
        $hit = $limiter->hit('ticket:uid:' . $uid, 10, 3600);
        if (!$hit['allowed']) {
            throw new \RuntimeException('提交工单过于频繁，请 ' . $limiter->retryText($hit['retry']) . '后再试。');
        }
        $open = Ticket::where('user_id', $uid)->whereNotIn('status', ['resolved', 'closed'])->count();
        if ($open >= 10) {
            throw new \RuntimeException('未关闭的工单过多，请先处理已有工单后再提交。');
        }
        if ($serviceId > 0) {
            // 只能关联本人名下的产品/服务。
            $owned = \app\model\Service::where('id', $serviceId)->where('user_id', $uid)->value('id');
            if (!$owned) {
                $serviceId = 0;
            }
        }
        if ($departmentId > 0) {
            $validDept = Department::where('id', $departmentId)->where('status', 1)->value('id');
            if (!$validDept) {
                $departmentId = 0;
            }
        }

        $number = $this->makeNumber('TK');
        $ticket = Ticket::create([
            'number'        => $number,
            'user_id'       => $uid,
            'type'          => $type,
            'priority'      => $priority,
            'status'        => 'new',
            'department_id' => $departmentId > 0 ? $departmentId : $this->departmentId($type),
            'assignee_id'   => 0,
            'subject'       => $subject,
            'content'       => $content,
            'service_id'    => $serviceId,
            'source'        => 'web',
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        $tid = (int) $ticket->id;

        $message = TicketMessage::create([
            'ticket_id'   => $tid,
            'sender_type' => 'customer',
            'sender_id'   => $uid,
            'content'     => $content,
            'is_internal' => 0,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        $warning = '';
        if ($files) {
            $up = $this->attachments->saveTicket($tid, (int) $message->id, 'customer', $uid, $files);
            if (!$up['ok']) {
                $warning = '工单已提交,但附件上传失败:' . ($up['error'] ?? '');
            }
        }

        $user = \app\model\User::find($uid);
        $this->notifications->ticketCreated(
            ['id' => $tid, 'number' => $number, 'subject' => $subject, 'user_id' => $uid],
            $user ? $user->toArray() : []
        );

        return ['id' => $tid, 'warning' => $warning];
    }

    public function makeNumber(string $prefix): string
    {
        return $prefix . date('YmdHis') . random_int(1000, 9999);
    }

    public function userTickets(int $uid): array
    {
        return Ticket::where('user_id', $uid)->order('id', 'desc')->limit(100)->select()->toArray();
    }

    public function getForUser(int $uid, int $id): ?array
    {
        $row = Ticket::where('id', $id)->where('user_id', $uid)->find();
        return $row ? $row->toArray() : null;
    }

    /**
     * 工单关联的产品/服务信息（附带状态）。
     *
     * @return array{id:int,name:string,status:string,status_label:string}|null
     */
    public function relatedService(?int $serviceId, int $userId = 0): ?array
    {
        $serviceId = (int) $serviceId;
        if ($serviceId <= 0) {
            return null;
        }
        $query = \app\model\Service::where('id', $serviceId);
        if ($userId > 0) {
            $query->where('user_id', $userId);
        }
        $row = $query->find();
        if (!$row) {
            return null;
        }
        $data = $row->toArray();
        return [
            'id'           => (int) $data['id'],
            'name'         => (string) ($data['name'] ?? ('服务 #' . $serviceId)),
            'status'       => (string) ($data['status'] ?? ''),
            'status_label' => function_exists('status_label') ? (string) status_label((string) ($data['status'] ?? '')) : (string) ($data['status'] ?? ''),
            'due_at'       => (string) ($data['due_at'] ?? ''),
        ];
    }

    /**
     * 工单关联产品的完整配置（后台客服使用）。
     *
     * @return array<string,mixed>|null
     */
    public function adminServiceDetail(int $serviceId, bool $withCredential = false): ?array
    {
        if ($serviceId <= 0) {
            return null;
        }
        $row = \app\model\Service::alias('s')
            ->field('s.*, p.name AS product_name, sup.name AS supplier_name')
            ->leftJoin('products p', 'p.id = s.product_id')
            ->leftJoin('suppliers sup', 'sup.id = s.supplier_id')
            ->where('s.id', $serviceId)
            ->find();
        if (!$row) {
            return null;
        }
        $data = $row->toArray();

        $configRows = [];
        $snapshot   = json_decode((string) ($data['config_snapshot'] ?? ''), true);
        if (is_array($snapshot) && $snapshot) {
            foreach ($snapshot as $item) {
                if (is_array($item) && '' !== (string) ($item['label'] ?? '')) {
                    $configRows[] = [
                        'label' => (string) $item['label'],
                        'value' => (string) ($item['value'] ?? ''),
                    ];
                }
            }
        }
        if (!$configRows) {
            $options = json_decode((string) ($data['config_options'] ?? ''), true);
            if (is_array($options) && $options) {
                try {
                    foreach (app(ProductSyncService::class)->describeConfig((int) ($data['product_id'] ?? 0), $options) as $item) {
                        if ('' !== (string) ($item['label'] ?? '')) {
                            $configRows[] = ['label' => (string) $item['label'], 'value' => (string) ($item['value'] ?? '')];
                        }
                    }
                } catch (\Throwable $e) {
                    // 描述失败不影响其它信息展示。
                }
            }
        }

        $customFields = [];
        $custom       = json_decode((string) ($data['custom_fields'] ?? ''), true);
        if (is_array($custom)) {
            foreach ($custom as $key => $value) {
                if (is_scalar($value) && '' !== (string) $value) {
                    $customFields[] = ['label' => (string) $key, 'value' => (string) $value];
                }
            }
        }

        $password = (string) ($data['password'] ?? '');

        return [
            'id'               => (int) $data['id'],
            'name'             => (string) ($data['name'] ?? ''),
            'status'           => (string) ($data['status'] ?? ''),
            'status_label'     => function_exists('status_label') ? (string) status_label((string) ($data['status'] ?? '')) : (string) ($data['status'] ?? ''),
            'product_name'     => (string) ($data['product_name'] ?? ''),
            'supplier_name'    => (string) ($data['supplier_name'] ?? ''),
            'ip'               => (string) ($data['ip'] ?? ''),
            'username'         => (string) ($data['username'] ?? ''),
            'password'         => $withCredential ? $password : '',
            'password_masked'  => '' !== $password ? str_repeat('•', min(12, max(6, strlen($password)))) : '',
            'has_password'     => '' !== $password,
            'cycle_label'      => (string) ($data['cycle'] ?? ''),
            'amount'           => (string) ($data['amount'] ?? '0.00'),
            'due_at'           => (string) ($data['due_at'] ?? ''),
            'reg_at'           => (string) ($data['reg_at'] ?? ''),
            'upstream_host_id' => (string) ($data['upstream_host_id'] ?? ''),
            'notes'            => (string) ($data['notes'] ?? ''),
            'config_rows'      => $configRows,
            'custom_fields'    => $customFields,
        ];
    }

    public function messages(int $ticketId, bool $includeInternal = false): array
    {
        $query = TicketMessage::where('ticket_id', $ticketId);
        if (!$includeInternal) {
            $query->where('is_internal', 0);
        }
        return $query->order('id', 'asc')->select()->toArray();
    }

    public function adminMessages(int $ticketId): array
    {
        $rows = TicketMessage::alias('m')
            ->field('m.*, COALESCE(s.display_name, u.display_name) AS sender_name')
            ->leftJoin('staff s', "m.sender_type = 'staff' AND s.id = m.sender_id")
            ->leftJoin('users u', "m.sender_type = 'customer' AND u.id = m.sender_id")
            ->where('m.ticket_id', $ticketId)
            ->order('m.id', 'asc')
            ->select()
            ->toArray();
        return $rows;
    }

    public function replyCustomer(int $uid, int $ticketId, string $content, array $files = []): array
    {
        $ticket = $this->getForUser($uid, $ticketId);
        if (!$ticket) {
            throw new \RuntimeException('工单不存在。');
        }
        $content = trim($content);
        if ('' === $content) {
            throw new \RuntimeException('回复内容不能为空。');
        }
        if (mb_strlen($content) > 10000) {
            throw new \RuntimeException('回复内容不能超过 10000 字。');
        }
        $limiter = app(RateLimiter::class);
        $hit = $limiter->hit('ticket-reply:uid:' . $uid, 30, 600);
        if (!$hit['allowed']) {
            throw new \RuntimeException('回复过于频繁，请 ' . $limiter->retryText($hit['retry']) . '后再试。');
        }
        $message = TicketMessage::create([
            'ticket_id'   => $ticketId,
            'sender_type' => 'customer',
            'sender_id'   => $uid,
            'content'     => $content,
            'is_internal' => 0,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        $warning = '';
        if ($files) {
            $up = $this->attachments->saveTicket($ticketId, (int) $message->id, 'customer', $uid, $files);
            if (!$up['ok']) {
                $warning = '回复已发送,但附件上传失败:' . ($up['error'] ?? '');
            }
        }

        $status = in_array($ticket['status'], ['resolved', 'closed'], true) ? 'reopened' : 'processing';
        Ticket::where('id', $ticketId)->update(['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);
        $this->notifications->ticketCustomerReply($ticket, $content);
        return ['warning' => $warning];
    }

    public function closeCustomer(int $uid, int $ticketId): void
    {
        $ticket = $this->getForUser($uid, $ticketId);
        if (!$ticket) {
            throw new \RuntimeException('工单不存在。');
        }
        Ticket::where('id', $ticketId)->update(['status' => 'closed', 'updated_at' => date('Y-m-d H:i:s')]);
    }

    public function findAdmin(int $id): ?array
    {
        $row = Ticket::alias('t')
            ->field('t.*, u.display_name AS customer_name, u.email AS customer_email, u.balance AS customer_balance, s.display_name AS assignee_name, d.name AS department_name')
            ->leftJoin('users u', 'u.id = t.user_id')
            ->leftJoin('staff s', 's.id = t.assignee_id')
            ->leftJoin('departments d', 'd.id = t.department_id')
            ->where('t.id', $id)
            ->find();
        return $row ? $row->toArray() : null;
    }

    public function transfers(int $ticketId): array
    {
        return TicketTransfer::alias('tr')
            ->field('tr.*, fs.display_name AS from_name, ts.display_name AS to_name, fd.name AS from_dept, td.name AS to_dept')
            ->leftJoin('staff fs', 'fs.id = tr.from_staff_id')
            ->leftJoin('staff ts', 'ts.id = tr.to_staff_id')
            ->leftJoin('departments fd', 'fd.id = tr.from_department_id')
            ->leftJoin('departments td', 'td.id = tr.to_department_id')
            ->where('tr.ticket_id', $ticketId)
            ->order('tr.id', 'desc')
            ->select()
            ->toArray();
    }

    public function staffList(): array
    {
        return Staff::field('id,display_name,department_id')->where('status', 1)->order('department_id', 'asc')->order('id', 'asc')->select()->toArray();
    }

    public function scopeWhere(array $staff, string $alias = 't'): array
    {
        if ($staff['is_super'] || 'all' === $staff['data_scope']) {
            return ['1 = 1', []];
        }
        $did = (int) $staff['department_id'];
        if ('department' === $staff['data_scope'] && $did) {
            return ["{$alias}.department_id = ?", [$did]];
        }
        if ('department_children' === $staff['data_scope'] && $did) {
            return [
                "({$alias}.department_id = ? OR {$alias}.department_id IN (SELECT id FROM fa_departments WHERE parent_id = ?))",
                [$did, $did],
            ];
        }
        return ["{$alias}.assignee_id = ?", [(int) $staff['id']]];
    }

    public function canView(array $staff, array $ticket): bool
    {
        if ($staff['is_super'] || 'all' === $staff['data_scope']) {
            return true;
        }
        $did = (int) $staff['department_id'];
        if ('department' === $staff['data_scope']) {
            return (int) $ticket['department_id'] === $did;
        }
        if ('department_children' === $staff['data_scope']) {
            if ((int) $ticket['department_id'] === $did) {
                return true;
            }
            return Department::where('parent_id', $did)->where('id', (int) $ticket['department_id'])->count() > 0;
        }
        return (int) $ticket['assignee_id'] === (int) $staff['id'];
    }

    public function adminReply(array $staff, array $ticket, string $content, bool $internal, array $files = []): string
    {
        $content = trim($content);
        if ('' === $content) {
            throw new \RuntimeException('回复内容不能为空。');
        }
        $message = TicketMessage::create([
            'ticket_id'   => (int) $ticket['id'],
            'sender_type' => 'staff',
            'sender_id'   => (int) $staff['id'],
            'content'     => $content,
            'is_internal' => $internal ? 1 : 0,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        $warning = '';
        if ($files) {
            $up = $this->attachments->saveTicket((int) $ticket['id'], (int) $message->id, 'staff', (int) $staff['id'], $files);
            if (!$up['ok']) {
                $warning = '回复已发送,但附件上传失败:' . ($up['error'] ?? '');
            }
        }
        if (!$internal) {
            $newStatus = in_array($ticket['status'], ['resolved', 'closed'], true) ? 'reopened' : 'waiting_customer';
            Ticket::where('id', (int) $ticket['id'])->update(['status' => $newStatus, 'updated_at' => date('Y-m-d H:i:s')]);
            $this->notifications->ticketReply($ticket, $content);
        }
        return $warning;
    }

    public function transfer(array $staff, array $ticket, int $toId, string $reason): array
    {
        $to = Staff::field('id,display_name,department_id')->where('id', $toId)->where('status', 1)->find();
        if (!$to) {
            throw new \RuntimeException('请选择有效的接收人。');
        }
        TicketTransfer::create([
            'ticket_id'          => (int) $ticket['id'],
            'from_staff_id'      => (int) $ticket['assignee_id'],
            'to_staff_id'        => (int) $to['id'],
            'from_department_id' => (int) $ticket['department_id'],
            'to_department_id'   => (int) $to['department_id'],
            'reason'             => $reason,
            'created_by'         => (int) $staff['id'],
            'created_at'         => date('Y-m-d H:i:s'),
        ]);
        Ticket::where('id', (int) $ticket['id'])->update([
            'assignee_id'   => (int) $to['id'],
            'department_id' => (int) $to['department_id'],
            'status'        => 'assigned',
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        return ['display_name' => (string) $to['display_name']];
    }

    public function setStatus(array $ticket, string $status): void
    {
        if (!isset($this->statuses()[$status])) {
            throw new \RuntimeException('无效的状态。');
        }
        Ticket::where('id', (int) $ticket['id'])->update(['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    public function stats(int $uid): array
    {
        $tickets = $this->userTickets($uid);
        $open    = 0;
        foreach ($tickets as $t) {
            if (!in_array($t['status'], ['resolved', 'closed'], true)) {
                $open++;
            }
        }
        return ['tickets' => $tickets, 'open' => $open];
    }
}
