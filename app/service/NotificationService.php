<?php
declare(strict_types=1);

namespace app\service;

use app\model\Notification;
use app\model\User;

/**
 * 站内消息与业务通知邮件。
 */
class NotificationService
{
    public function __construct(
        private MailService $mail,
        private SettingService $settings
    ) {
    }

    public function notifyUser(int $uid, string $type, string $title, string $content = '', string $link = ''): void
    {
        if (!$uid) {
            return;
        }
        try {
            Notification::create([
                'user_id'    => $uid,
                'type'       => $type,
                'title'      => mb_substr($title, 0, 190),
                'content'    => mb_substr($content, 0, 500),
                'link'       => $link,
                'is_read'    => 0,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // 消息写入失败不影响主流程。
        }
    }

    public function unreadCount(int $uid): int
    {
        try {
            return Notification::where('user_id', $uid)->where('is_read', 0)->count();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function list(int $uid, int $limit = 100): array
    {
        $limit = max(1, min(300, $limit));
        return Notification::where('user_id', $uid)
            ->order('is_read', 'asc')
            ->order('id', 'desc')
            ->limit($limit)
            ->select()
            ->toArray();
    }

    public function markRead(int $uid, int $id): bool
    {
        return Notification::where('id', $id)->where('user_id', $uid)->update(['is_read' => 1]) > 0;
    }

    public function markAllRead(int $uid): void
    {
        Notification::where('user_id', $uid)->where('is_read', 0)->update(['is_read' => 1]);
    }

    public function typeLabel(string $type): string
    {
        $map = [
            'ticket'   => '工单',
            'realname' => '实名认证',
            'recharge' => '充值',
            'refund'   => '退款',
            'invoice'  => '发票 / 账单',
            'service'  => '服务',
            'system'   => '系统',
        ];
        return $map[$type] ?? '系统';
    }

    public function staffEmail(): string
    {
        $email = $this->settings->mailSetting('notify_email', '');
        if ('' === $email) {
            $email = $this->settings->mailSetting('mail_from', '');
        }
        return $email;
    }

    public function wrap(string $title, string $body): string
    {
        $brand = $this->settings->brand();
        return '<div style="max-width:560px;margin:0 auto;padding:24px 16px;background:#f7f8fa;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,\'PingFang SC\',\'Microsoft YaHei\',sans-serif;color:#1d2129;">'
            . '<div style="background:#fff;border:1px solid #e5e6eb;border-radius:10px;padding:24px;">'
            . '<div style="font-size:18px;font-weight:700;margin-bottom:16px;">' . htmlspecialchars($brand, ENT_QUOTES, 'UTF-8') . '</div>'
            . '<h2 style="margin:0 0 12px;font-size:16px;font-weight:600;">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h2>'
            . '<div style="font-size:13px;line-height:1.9;color:#4e5969;">' . $body . '</div>'
            . '<p style="margin:20px 0 0;color:#86909c;font-size:11px;">此邮件由系统自动发送,请勿直接回复。</p>'
            . '</div></div>';
    }

    public function notifyMail(string $to, string $subject, string $html): bool
    {
        if ('' === trim($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        if (!$this->mail->isConfigured() || '1' !== $this->settings->mailSetting('mail_enabled', '0')) {
            return false;
        }
        try {
            $this->mail->send($to, $subject, $html);
            return true;
        } catch (\Throwable $e) {
            $this->log('fail', $to, $subject, $e->getMessage());
            return false;
        }
    }

    public function log(string $type, string $to, string $subject, string $detail = ''): void
    {
        $dir = (string) config('fubi.storage.root');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents(
            $dir . '/notify.log',
            sprintf("[%s] %s to=%s subject=%s %s\n", date('Y-m-d H:i:s'), $type, $to, $subject, $detail),
            FILE_APPEND | LOCK_EX
        );
    }

    /**
     * 工单邮件接收人：处理部门员工 + 超级管理员 + 通知邮箱，自动去重。
     *
     * @return array<int,string>
     */
    public function ticketRecipients(array $ticket): array
    {
        $emails = [];
        $departmentId = (int) ($ticket['department_id'] ?? 0);
        $rbac = app(RbacService::class);

        if ($departmentId > 0 && '1' === (string) setting('ticket_notify_department', '1')) {
            $rows = \app\model\Staff::field('id,email')
                ->where('department_id', $departmentId)
                ->where('status', 1)
                ->select();
            foreach ($rows as $row) {
                $email = trim((string) $row['email']);
                if ('' !== $email && $rbac->staffHasPermission((int) $row['id'], 'ticket.view')) {
                    $emails[] = $email;
                }
            }
        }
        if ('1' === (string) setting('ticket_notify_admin', '1')) {
            foreach (\app\model\Staff::field('id,email')->where('is_super', 1)->where('status', 1)->select() as $row) {
                $email = trim((string) $row['email']);
                if ('' !== $email) {
                    $emails[] = $email;
                }
            }
        }
        $staff = $this->staffEmail();
        if ('' !== $staff) {
            $emails[] = $staff;
        }
        $out = [];
        foreach ($emails as $email) {
            $email = strtolower(trim($email));
            if ('' !== $email && filter_var($email, FILTER_VALIDATE_EMAIL) && !in_array($email, $out, true)) {
                $out[] = $email;
            }
        }
        return $out;
    }

    public function ticketCreated(array $ticket, array $user): void
    {
        $url  = fubi_url('admin/tickets/' . (int) $ticket['id']);
        $body = '<p>收到新工单:</p><ul style="padding-left:18px;margin:0 0 12px;">'
            . '<li>编号:' . htmlspecialchars((string) $ticket['number'], ENT_QUOTES, 'UTF-8') . '</li>'
            . '<li>主题:' . htmlspecialchars((string) $ticket['subject'], ENT_QUOTES, 'UTF-8') . '</li>'
            . '<li>客户:' . htmlspecialchars((string) ($user['display_name'] ?? ''), ENT_QUOTES, 'UTF-8') . '</li>'
            . '</ul><p><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">前往后台处理</a></p>';
        foreach ($this->ticketRecipients($ticket) as $recipient) {
            $this->notifyMail($recipient, '【新工单】' . $ticket['subject'], $this->wrap('新工单提醒', $body));
        }

        $customerTo = (string) ($user['email'] ?? '');
        $cbody      = '<p>你的工单已提交,我们会尽快处理。</p><ul style="padding-left:18px;margin:0 0 12px;">'
            . '<li>编号:' . htmlspecialchars((string) $ticket['number'], ENT_QUOTES, 'UTF-8') . '</li>'
            . '<li>主题:' . htmlspecialchars((string) $ticket['subject'], ENT_QUOTES, 'UTF-8') . '</li>'
            . '</ul><p><a href="' . htmlspecialchars(fubi_url('account/tickets/' . (int) $ticket['id']), ENT_QUOTES, 'UTF-8') . '">查看工单</a></p>';
        $this->notifyMail($customerTo, '【工单已受理】' . $ticket['subject'], $this->wrap('工单已受理', $cbody));
        $this->notifyUser((int) $ticket['user_id'], 'ticket', '工单已受理', $ticket['number'] . ' · ' . $ticket['subject'], fubi_url('account/tickets/' . (int) $ticket['id']));
    }

    public function ticketReply(array $ticket, string $content): void
    {
        $to   = (string) User::where('id', (int) $ticket['user_id'])->value('email');
        $body = '<p>你的工单有新的客服回复:</p><p style="margin:0 0 12px;">'
            . nl2br(htmlspecialchars(mb_substr($content, 0, 800), ENT_QUOTES, 'UTF-8')) . '</p>'
            . '<p><a href="' . htmlspecialchars(fubi_url('account/tickets/' . (int) $ticket['id']), ENT_QUOTES, 'UTF-8') . '">查看并回复</a></p>';
        $this->notifyMail($to, '【工单回复】' . $ticket['subject'], $this->wrap('工单有新回复', $body));
        $this->notifyUser((int) $ticket['user_id'], 'ticket', '工单有新回复', $ticket['number'] . ' · ' . $ticket['subject'], fubi_url('account/tickets/' . (int) $ticket['id']));
    }

    public function ticketCustomerReply(array $ticket, string $content): void
    {
        $body = '<p>客户在工单中回复:</p><p style="margin:0 0 12px;">'
            . nl2br(htmlspecialchars(mb_substr($content, 0, 800), ENT_QUOTES, 'UTF-8')) . '</p>'
            . '<p><a href="' . htmlspecialchars(fubi_url('admin/tickets/' . (int) $ticket['id']), ENT_QUOTES, 'UTF-8') . '">前往后台处理</a></p>';
        foreach ($this->ticketRecipients($ticket) as $recipient) {
            $this->notifyMail($recipient, '【客户回复】' . $ticket['subject'], $this->wrap('客户回复工单', $body));
        }
    }

    /**
     * 服务安装完成：提示客户设置监控、修改密码等。
     */
    public function serviceInstalled(array $service): void
    {
        $name = (string) ($service['name'] ?? '');
        $uid = (int) ($service['user_id'] ?? 0);
        if ($uid <= 0 || '' === $name) {
            return;
        }
        $title = '服务安装完成';
        $text = '服务「' . $name . '」已安装完成。建议立即设置监控告警、修改默认密码并检查安全组。';
        $link = fubi_url('account/services/' . (int) ($service['id'] ?? 0) . '/monitor-settings');
        $this->notifyUser($uid, 'service', $title, $text, $link);
        $email = trim((string) (User::where('id', $uid)->value('email') ?? ''));
        if ('' !== $email) {
            $body = '<p>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">设置监控</a></p>';
            $this->notifyMail($email, '【服务安装完成】' . $name, $this->wrap($title, $body));
        }
    }

    /**
     * 过户申请已提交：通知接收方和客服邮箱。
     */
    public function transferRequested(array $service, array $toUser): void
    {
        $name = (string) ($service['name'] ?? '');
        $title = '收到服务过户申请';
        $text = '有客户申请将服务「' . $name . '」过户到你的账号，请在后台审核通过后生效。';
        $this->notifyUser((int) $toUser['id'], 'service', $title, $text, fubi_url('account/services/' . (int) ($service['id'] ?? 0) . '/transfer'));
        $to = trim((string) ($toUser['email'] ?? ''));
        if ('' !== $to) {
            $body = '<p>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p><a href="' . htmlspecialchars(fubi_url('account/services/' . (int) ($service['id'] ?? 0) . '/transfer'), ENT_QUOTES, 'UTF-8') . '">查看过户详情</a></p>';
            $this->notifyMail($to, '【服务过户】' . $title, $this->wrap($title, $body));
        }
        $staff = $this->staffEmail();
        if ('' !== $staff) {
            $body = '<p>客户提交了服务过户申请，请到后台「财务中心 → 服务过户」审核。</p>'
                . '<ul style="padding-left:18px;margin:0 0 12px;">'
                . '<li>服务：' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . '</li>'
                . '<li>接收方：' . htmlspecialchars((string) ($toUser['display_name'] ?? $toUser['email'] ?? ''), ENT_QUOTES, 'UTF-8') . '</li>'
                . '</ul>';
            $this->notifyMail($staff, '【服务过户申请】' . $name, $this->wrap('服务过户申请', $body));
        }
    }

    /**
     * 过户审核结果：通知转出方、接收方和客服邮箱。
     */
    public function transferResult(array $service, array $fromUser, array $toUser, bool $approved, string $note): void
    {
        $name = (string) ($service['name'] ?? '');
        $title = $approved ? '服务过户已完成' : '服务过户被驳回';
        $text = $approved
            ? '服务「' . $name . '」已从 ' . ($fromUser['display_name'] ?? $fromUser['email'] ?? '') . ' 过户到 ' . ($toUser['display_name'] ?? $toUser['email'] ?? '') . '。'
            : '服务「' . $name . '」的过户申请被驳回：' . $note;
        foreach ([$fromUser, $toUser] as $user) {
            $uid = (int) ($user['id'] ?? 0);
            if ($uid <= 0) {
                continue;
            }
            $this->notifyUser($uid, 'service', $title, $text, fubi_url('account/services'));
            $email = trim((string) ($user['email'] ?? ''));
            if ('' !== $email) {
                $body = '<p>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p>'
                    . '<p><a href="' . htmlspecialchars(fubi_url('account/services'), ENT_QUOTES, 'UTF-8') . '">查看我的服务</a></p>';
                $this->notifyMail($email, '【服务过户】' . $title, $this->wrap($title, $body));
            }
        }
    }

    public function realnameResult(array $row, string $status, string $reason): void
    {
        $to = (string) User::where('id', (int) $row['user_id'])->value('email');
        if ('approved' === $status) {
            $title = '实名认证已通过';
            $body  = '<p>你的实名认证已通过审核,现在可以正常购买需要实名的产品。</p>';
        } else {
            $title = '实名认证未通过';
            $body  = '<p>你的实名认证未通过审核。</p><p>原因:' . htmlspecialchars($reason, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p><a href="' . htmlspecialchars(fubi_url('account/realname'), ENT_QUOTES, 'UTF-8') . '">重新提交资料</a></p>';
        }
        $this->notifyMail($to, '【实名认证】' . $title, $this->wrap($title, $body));
        $this->notifyUser((int) $row['user_id'], 'realname', $title, '' !== $reason ? $reason : '实名认证状态已更新', fubi_url('account/realname'));
    }

    public function rechargePaid(array $row): void
    {
        $to   = (string) User::where('id', (int) $row['user_id'])->value('email');
        $body = '<p>你的充值已到账。</p><ul style="padding-left:18px;margin:0 0 12px;">'
            . '<li>充值单号:' . htmlspecialchars((string) $row['number'], ENT_QUOTES, 'UTF-8') . '</li>'
            . '<li>金额:¥' . htmlspecialchars(number_format((float) $row['amount'], 2), ENT_QUOTES, 'UTF-8') . '</li>'
            . '</ul><p><a href="' . htmlspecialchars(fubi_url('account/transactions'), ENT_QUOTES, 'UTF-8') . '">查看交易记录</a></p>';
        $this->notifyMail($to, '【充值到账】' . $row['number'], $this->wrap('充值已到账', $body));
        $this->notifyUser((int) $row['user_id'], 'recharge', '充值已到账', '¥' . number_format((float) $row['amount'], 2) . ' · ' . $row['number'], fubi_url('account/transactions'));
    }

    public function refundResult(array $row, string $status, string $note): void
    {
        $to = (string) User::where('id', (int) $row['user_id'])->value('email');
        if ('approved' === $status) {
            $title = '退款已到账';
            $body  = '<p>你的退款申请已通过,金额已退回账户余额。</p><ul style="padding-left:18px;margin:0 0 12px;">'
                . '<li>退款单号:' . htmlspecialchars((string) $row['number'], ENT_QUOTES, 'UTF-8') . '</li>'
                . '<li>金额:¥' . htmlspecialchars(number_format((float) $row['amount'], 2), ENT_QUOTES, 'UTF-8') . '</li>'
                . '</ul>';
        } else {
            $title = '退款申请未通过';
            $body  = '<p>你的退款申请未通过。</p>' . ('' !== $note ? '<p>说明:' . htmlspecialchars($note, ENT_QUOTES, 'UTF-8') . '</p>' : '');
        }
        $this->notifyMail($to, '【退款】' . $title, $this->wrap($title, $body));
        $this->notifyUser((int) $row['user_id'], 'refund', $title, '¥' . number_format((float) $row['amount'], 2) . ' · ' . $row['number'], fubi_url('account/refunds'));
    }
}
