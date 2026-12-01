<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\service\AdminService;
use app\service\AttachmentService;
use app\service\HomeClassicService;
use app\service\RbacService;
use app\service\ProductSyncService;
use app\service\RealnameService;
use app\service\TicketService;
use think\Response;

class Admin extends BaseController
{
    private function csrfGuard(): ?Response
    {
        if ($this->auth->verifyCsrf()) {
            return null;
        }
        admin_flash('danger', '安全校验失败,请刷新页面后重试。');
        return redirect_to('admin');
    }

    private function forbidden(string $active = ''): Response
    {
        return response(view_admin('无权访问', view_render('admin/forbidden'), $active, admin_current()), 403);
    }

    private function page(string $title, string $view, array $data, string $active): Response
    {
        $content = view_render('admin/' . $view, $data);
        return response(view_admin($title, $content, $active, admin_current(), flash_take('admin_flash')));
    }

    public function login(): Response
    {
        if ($this->rbac->current()) {
            return redirect_to('admin');
        }
        $error    = '';
        $username = '';

        if ($this->request->isPost()) {
            if (!$this->auth->verifyCsrf()) {
                $error = '安全校验失败,请刷新页面后重试。';
            } else {
                $username = trim((string) $this->request->post('username', ''));
                $password = (string) $this->request->post('password', '');
                $limiter  = app(\app\service\RateLimiter::class);
                $ipHit    = $limiter->hit('admin-login:ip:' . $this->request->ip(), 15, 900);
                $userHit  = $limiter->hit('admin-login:user:' . mb_strtolower($username), 8, 900);
                if (!$ipHit['allowed'] || !$userHit['allowed']) {
                    $error = '登录尝试次数过多，请 ' . $limiter->retryText(max($ipHit['retry'], $userHit['retry'])) . '后再试。';
                } else {
                    try {
                        $this->rbac->login($username, $password, (string) $this->request->ip());
                        $limiter->clear('admin-login:user:' . mb_strtolower($username));
                        return redirect_to('admin');
                    } catch (\RuntimeException $e) {
                        $error = '用户名或密码不正确。';
                    }
                }
            }
        }

        return response(view_admin_login($error, $username));
    }

    public function logout(): Response
    {
        $this->rbac->logout();
        return redirect_to('admin/login');
    }

    public function dashboard(): Response
    {
        if ($deny = $this->adminDenyUnless('dashboard.view', 'dashboard')) {
            return $deny;
        }
        return $this->page('仪表盘', 'dashboard', app(AdminService::class)->dashboard(admin_current()), 'dashboard');
    }

    public function profile(): Response
    {
        $staff = admin_current();
        $error = '';
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $res = $this->rbac->changePassword(
                $staff,
                (string) $this->request->post('current_password', ''),
                (string) $this->request->post('new_password', ''),
                (string) $this->request->post('confirm_password', '')
            );
            if ($res['ok']) {
                $this->rbac->log('profile.password', 'staff', (int) $staff['id']);
                admin_flash('success', '密码已更新。');
                return redirect_to('admin/profile');
            }
            $error = (string) $res['error'];
        }
        return $this->page('个人资料', 'profile', ['staff' => $staff, 'error' => $error], 'profile');
    }

    public function tickets(): Response
    {
        if ($deny = $this->adminDenyUnless('ticket.view', 'tickets')) {
            return $deny;
        }
        $filters = [
            'status' => (string) $this->request->get('status', ''),
            'type'   => (string) $this->request->get('type', ''),
            'q'      => trim((string) $this->request->get('q', '')),
        ];
        $page  = max(1, (int) $this->request->get('page', 1));
        $data  = app(AdminService::class)->ticketList(admin_current(), $filters, $page, 20);
        $query = array_filter($filters, static fn ($v) => '' !== $v);
        $data['types']      = app(TicketService::class)->types();
        $data['statuses']   = app(TicketService::class)->statuses();
        $data['status']     = $filters['status'];
        $data['type']       = $filters['type'];
        $data['q']          = $filters['q'];
        $data['pagination'] = app(AdminService::class)->pagination($data['total'], $page, 20, fubi_url('admin/tickets'), $query);
        return $this->page('工单管理', 'tickets', $data, 'tickets');
    }

    public function ticketView(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('ticket.view', 'tickets')) {
            return $deny;
        }
        $ticket = app(TicketService::class)->findAdmin($id);
        if (!$ticket || !app(TicketService::class)->canView(admin_current(), $ticket)) {
            return $this->forbidden('tickets');
        }
        return $this->page('工单 ' . $ticket['number'], 'ticket', [
            'ticket'      => $ticket,
            'messages'    => app(TicketService::class)->adminMessages($id),
            'transfers'   => app(TicketService::class)->transfers($id),
            'attachments' => app(AttachmentService::class)->ticketAttachments($id),
            'staffList'   => app(TicketService::class)->staffList(),
            'types'       => app(TicketService::class)->types(),
            'statuses'    => app(TicketService::class)->statuses(),
            'priorities'  => app(TicketService::class)->priorities(),
            'service'     => app(TicketService::class)->relatedService((int) ($ticket['service_id'] ?? 0)),
            'service_detail' => app(TicketService::class)->adminServiceDetail(
                (int) ($ticket['service_id'] ?? 0),
                admin_can('service.credential.view')
            ),
        ], 'tickets');
    }

    public function ticketAction(int $id, string $action): Response
    {
        if ($deny = $this->adminDenyUnless('ticket.view', 'tickets')) {
            return $deny;
        }
        $ticket = app(TicketService::class)->findAdmin($id);
        $staff  = admin_current();
        if (!$ticket || !app(TicketService::class)->canView($staff, $ticket)) {
            return $this->forbidden('tickets');
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/tickets/' . $id);
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }

        if ('reply' === $action) {
            if ($deny = $this->adminDenyUnless('ticket.reply', 'tickets')) {
                return $deny;
            }
            $internal = !empty($this->request->post('is_internal'));
            if ($internal && !admin_can('ticket.internal_note')) {
                return $this->forbidden('tickets');
            }
            try {
                $warning = app(TicketService::class)->adminReply(
                    $staff,
                    $ticket,
                    (string) $this->request->post('content', ''),
                    $internal,
                    $this->uploaded('attachments')
                );
                if ('' !== $warning) {
                    admin_flash('warning', $warning);
                } else {
                    admin_flash('success', $internal ? '内部备注已保存。' : '回复已发送。');
                }
                $this->rbac->log($internal ? 'ticket.internal_note' : 'ticket.reply', 'ticket', $id);
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
            }
            return redirect_to('admin/tickets/' . $id);
        }

        if ('transfer' === $action) {
            if ($deny = $this->adminDenyUnless('ticket.transfer', 'tickets')) {
                return $deny;
            }
            try {
                $res = app(TicketService::class)->transfer(
                    $staff,
                    $ticket,
                    (int) $this->request->post('to_staff_id', 0),
                    trim((string) $this->request->post('reason', ''))
                );
                $this->rbac->log('ticket.transfer', 'ticket', $id, '转给 ' . $res['display_name']);
                admin_flash('success', '工单已转给 ' . $res['display_name'] . '。');
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
            }
            return redirect_to('admin/tickets/' . $id);
        }

        if ('status' === $action) {
            if ($deny = $this->adminDenyUnless('ticket.close', 'tickets')) {
                return $deny;
            }
            try {
                $status = (string) $this->request->post('status', '');
                app(TicketService::class)->setStatus($ticket, $status);
                $this->rbac->log('ticket.status', 'ticket', $id, $status);
                admin_flash('success', '工单状态已更新为「' . app(TicketService::class)->statusLabel($status) . '」。');
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
            }
            return redirect_to('admin/tickets/' . $id);
        }

        return redirect_to('admin/tickets/' . $id);
    }

    public function ticketAttachment(int $id, int $attachmentId): Response
    {
        if ($deny = $this->adminDenyUnless('ticket.view', 'tickets')) {
            return $deny;
        }
        $ticket = app(TicketService::class)->findAdmin($id);
        if (!$ticket || !app(TicketService::class)->canView(admin_current(), $ticket)) {
            return $this->forbidden('tickets');
        }
        try {
            $file = app(AttachmentService::class)->ticketFile($attachmentId, $id);
        } catch (\Throwable $e) {
            return response('附件不存在', 404);
        }
        $inline = 0 === strpos($file['mime'], 'image/') || 'application/pdf' === $file['mime'];
        return $this->fileResponse($file['content'], $file['mime'], $file['name'], $inline);
    }

    public function finance(): Response
    {
        $financePermissions = ['finance.order.view', 'finance.invoice.view', 'finance.service.view'];
        if (!admin_can_any(array_merge($financePermissions, ['recharge.view', 'finance.refund.approve', 'finance.invoice.manage']))) {
            return $this->forbidden('finance');
        }
        if (!admin_can_any($financePermissions)) {
            if (admin_can('recharge.view')) {
                return redirect_to('admin/recharges');
            }
            if (admin_can('finance.refund.approve')) {
                return redirect_to('admin/refunds');
            }
            return redirect_to('admin/invoice-requests');
        }
        $data = app(AdminService::class)->finance();
        $data['can_orders']   = admin_can('finance.order.view');
        $data['can_invoices'] = admin_can('finance.invoice.view');
        $data['can_services'] = admin_can('finance.service.view');
        $data['can_confirm']  = admin_can('finance.invoice.confirm');
        $data['can_manage']   = admin_can('finance.service.manage');
        $data['can_refund']   = admin_can('finance.refund.approve');
        return $this->page('财务中心', 'finance', $data, 'finance');
    }

    public function financeOrders(): Response
    {
        if ($deny = $this->adminDenyUnless('finance.order.view', 'finance')) {
            return $deny;
        }
        $data = app(AdminService::class)->financeOrders($this->request->get());
        return $this->page('订单明细', 'finance-orders', $data, 'finance');
    }

    public function financeInvoices(): Response
    {
        if ($deny = $this->adminDenyUnless('finance.invoice.view', 'finance')) {
            return $deny;
        }
        $data = app(AdminService::class)->financeInvoices($this->request->get());
        $data['can_confirm'] = admin_can('finance.invoice.confirm');
        $data['can_cancel']  = admin_can('finance.invoice.cancel');
        return $this->page('账单明细', 'finance-invoices', $data, 'finance');
    }

    public function financeServices(): Response
    {
        if ($deny = $this->adminDenyUnless('finance.service.view', 'finance')) {
            return $deny;
        }
        $data = app(AdminService::class)->financeServices($this->request->get());
        $data['can_manage'] = admin_can('finance.service.manage');
        return $this->page('服务明细', 'finance-services', $data, 'finance');
    }

    public function financeExport(string $type): Response
    {
        $permissions = [
            'orders'    => 'finance.order.view',
            'invoices'  => 'finance.invoice.view',
            'services'  => 'finance.service.view',
            'recharges' => 'recharge.view',
            'refunds'   => 'finance.refund.approve',
        ];
        if (!isset($permissions[$type])) {
            return response('导出类型不正确', 404);
        }
        if ($deny = $this->adminDenyUnless($permissions[$type], 'finance')) {
            return $deny;
        }
        $data = app(AdminService::class)->financeExport($type, $this->request->get());
        $tmp = fopen('php://temp', 'w+');
        if (false === $tmp) {
            return response('导出失败', 500);
        }
        fwrite($tmp, "\xEF\xBB\xBF");
        fputcsv($tmp, $data['headers']);
        foreach ($data['rows'] as $row) {
            fputcsv($tmp, array_map(fn($v): string => $this->csvSafe((string) $v), $row));
        }
        rewind($tmp);
        $csv = (string) stream_get_contents($tmp);
        fclose($tmp);
        $filename = $type . '-' . date('Ymd-His') . '.csv';
        return response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'private, no-store',
        ]);
    }

    private function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) ? "'" . $value : $value;
    }

    public function invoiceConfirm(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('finance.invoice.confirm', 'finance')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/finance');
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        try {
            app(AdminService::class)->confirmInvoice($id);
            admin_flash('success', '已确认收款,账单已入账并生成/延长服务。');
        } catch (\Throwable $e) {
            admin_flash('danger', $e->getMessage());
        }
        return redirect_to('admin/finance');
    }

    public function invoiceCancel(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('finance.invoice.cancel', 'finance')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/finance');
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        try {
            if (!app(BillingService::class)->cancelInvoice($id, '管理员取消')) {
                throw new \RuntimeException('只有未支付账单可以取消。');
            }
            admin_flash('success', '账单已取消。');
        } catch (\Throwable $e) {
            admin_flash('danger', $e->getMessage());
        }
        return redirect_to('admin/finance');
    }

    public function services(): Response
    {
        if ($deny = $this->adminDenyUnless('customer.view', 'services')) {
            return $deny;
        }
        $data = app(AdminService::class)->serviceList($this->request->get());
        $data['can_manage'] = admin_can('finance.service.manage');
        return $this->page('全部服务', 'services', $data, 'services');
    }

    public function customerLevel(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('customer.edit', 'customers')) {
            return $deny;
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $levelId = (int) $this->request->post('reseller_level_id', 0);
        $ok = app(\app\service\ResellerService::class)->setUserLevel($id, $levelId);
        admin_flash($ok ? 'success' : 'danger', $ok ? '客户代理等级已更新。' : '代理等级不存在。');
        return redirect_to('admin/customers/' . $id);
    }

    public function customerView(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('customer.view', 'customers')) {
            return $deny;
        }
        try {
            $data = app(AdminService::class)->customerDetail($id);
        } catch (\Throwable $e) {
            admin_flash('danger', $e->getMessage());
            return redirect_to('admin/customers');
        }
        return $this->page('客户详情', 'customer', $data, 'customers');
    }

    public function invoiceView(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('finance.invoice.view', 'finance')) {
            return $deny;
        }
        try {
            $data = app(AdminService::class)->invoiceDetail($id);
        } catch (\Throwable $e) {
            admin_flash('danger', $e->getMessage());
            return redirect_to('admin/finance');
        }
        return $this->page('账单详情', 'invoice', $data, 'finance');
    }

    public function orderView(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('finance.order.view', 'finance')) {
            return $deny;
        }
        try {
            $data = app(AdminService::class)->orderDetail($id);
        } catch (\Throwable $e) {
            admin_flash('danger', $e->getMessage());
            return redirect_to('admin/finance');
        }
        return $this->page('订单详情', 'order', $data, 'finance');
    }

    public function serviceMonitors(): Response
    {
        if ($deny = $this->adminDenyUnless('customer.view', 'services')) {
            return $deny;
        }
        return $this->page('服务监控', 'service-monitors', [
            'rows' => app(AdminService::class)->serviceMonitors(),
        ], 'services');
    }

    public function serviceTransfers(): Response
    {
        if ($deny = $this->adminDenyUnless('finance.service.manage', 'finance')) {
            return $deny;
        }
        $status = (string) $this->request->get('status', '');
        return $this->page('服务过户', 'service-transfers', [
            'rows'   => app(\app\service\ServiceTransferService::class)->adminList($status),
            'status' => $status,
        ], 'finance');
    }

    public function serviceTransferReview(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('finance.service.manage', 'finance')) {
            return $deny;
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $decision = (string) $this->request->post('decision', '');
        $note = (string) $this->request->post('note', '');
        $svc = app(\app\service\ServiceTransferService::class);
        if ('approved' === $decision) {
            $res = $svc->approve((int) (admin_current()['id'] ?? 0), $id, $note);
            admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '服务已过户。' : (string) $res['error']);
        } elseif ('rejected' === $decision) {
            $res = $svc->reject((int) (admin_current()['id'] ?? 0), $id, $note);
            admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '过户申请已驳回。' : (string) $res['error']);
        } else {
            admin_flash('danger', '不支持的操作。');
        }
        return redirect_to('admin/service-transfers');
    }

    public function serviceAction(int $id, string $action): Response
    {
        if ($deny = $this->adminDenyUnless('finance.service.manage', 'finance')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/finance');
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        try {
            app(AdminService::class)->serviceAction($id, $action);
            $messages = [
                'activate' => '服务已手动开通。',
                'provision' => '已提交上游开通,请查看服务备注确认结果。',
                'suspend' => '服务已暂停。',
                'unsuspend' => '服务已恢复。',
                'terminate' => '服务已删除。',
            ];
            admin_flash('success', $messages[$action] ?? '操作已完成。');
        } catch (\Throwable $e) {
            admin_flash('danger', $e->getMessage());
        }
        $back = (string) $this->request->post('back', 'admin/finance');
        if (!in_array($back, ['admin/finance', 'admin/services'], true)) {
            $back = 'admin/finance';
        }
        return redirect_to($back);
    }

    public function invoiceRequests(): Response
    {
        if ($deny = $this->adminDenyUnless('finance.invoice.manage', 'finance')) {
            return $deny;
        }
        $status = (string) $this->request->get('status', '');
        return $this->page('发票申请', 'invoice-requests', [
            'rows'   => app(\app\service\InvoiceService::class)->adminList($status),
            'status' => $status,
            'types'  => app(\app\service\InvoiceService::class)->types(),
        ], 'finance');
    }

    public function invoiceRequestView(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('finance.invoice.manage', 'finance')) {
            return $deny;
        }
        $svc = app(\app\service\InvoiceService::class);
        $row = $svc->adminFind($id);
        if (!$row) {
            admin_flash('danger', '发票申请不存在。');
            return redirect_to('admin/invoice-requests');
        }
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $action = (string) $this->request->post('action', '');
            if ('issue' === $action) {
                $res = $svc->issue($id, [
                    'invoice_no'      => $this->request->post('invoice_no', ''),
                    'express_company' => $this->request->post('express_company', ''),
                    'express_no'      => $this->request->post('express_no', ''),
                    'admin_note'      => $this->request->post('admin_note', ''),
                ], $this->request->file('pdf'), (int) (admin_current()['id'] ?? 0));
                admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '发票已开具。' : (string) $res['error']);
            } elseif ('reject' === $action) {
                $res = $svc->reject($id, (string) $this->request->post('reject_reason', ''), (int) (admin_current()['id'] ?? 0));
                admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '发票申请已驳回。' : (string) $res['error']);
            } else {
                admin_flash('danger', '不支持的操作。');
            }
            return redirect_to('admin/invoice-requests/' . $id);
        }
        return $this->page('发票申请详情', 'invoice-request', [
            'row'   => $row,
            'types' => $svc->types(),
        ], 'finance');
    }

    public function invoiceRequestPdf(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('finance.invoice.manage', 'finance')) {
            return $deny;
        }
        try {
            $file = app(\app\service\InvoiceService::class)->pdfFile($id);
        } catch (\Throwable $e) {
            return response('发票文件不存在', 404);
        }
        return $this->fileResponse($file['content'], $file['mime'], $file['name'], false);
    }

    public function refunds(): Response
    {
        if ($deny = $this->adminDenyUnless('finance.refund.approve', 'refunds')) {
            return $deny;
        }
        return $this->page('退款审批', 'refunds', app(AdminService::class)->refunds($this->request->get()), 'finance');
    }

    public function refundReview(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('finance.refund.approve', 'refunds')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/refunds');
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $decision = (string) $this->request->post('decision', '');
        try {
            app(AdminService::class)->reviewRefund(
                $id,
                $decision,
                trim((string) $this->request->post('note', '')),
                admin_current()
            );
            admin_flash('success', 'approved' === $decision ? '退款已批准,金额已退回用户余额。' : '退款申请已驳回。');
        } catch (\Throwable $e) {
            admin_flash('danger', $e->getMessage());
        }
        return redirect_to('admin/refunds');
    }

    public function customers(): Response
    {
        if ($deny = $this->adminDenyUnless('customer.view', 'customers')) {
            return $deny;
        }
        $q = trim((string) $this->request->get('q', ''));
        $page = max(1, (int) $this->request->get('page', 1));
        $data = app(AdminService::class)->customers($q, $page, 20);
        return $this->page('客户管理', 'customers', [
            'users'       => $data['rows'],
            'total'       => $data['total'],
            'page'        => $data['page'],
            'pages'       => $data['pages'],
            'q'           => $data['q'],
            'can_contact' => admin_can('customer.contact.view'),
            'can_balance' => admin_can('finance.balance.adjust'),
        ], 'customers');
    }

    public function customerBalance(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('finance.balance.adjust', 'customers')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/customers');
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        try {
            app(AdminService::class)->adjustBalance(
                $id,
                (float) $this->request->post('amount', 0),
                trim((string) $this->request->post('reason', ''))
            );
            admin_flash('success', '客户余额已调整。');
        } catch (\Throwable $e) {
            admin_flash('danger', $e->getMessage());
        }
        return redirect_to('admin/customers');
    }

    public function permissionsHub(): Response
    {
        if (admin_can('staff.view')) {
            return redirect_to('admin/staff');
        }
        if (admin_can('role.view')) {
            return redirect_to('admin/roles');
        }
        return $this->forbidden('permissions');
    }

    public function staff(): Response
    {
        if ($deny = $this->adminDenyUnless('staff.view', 'staff')) {
            return $deny;
        }
        $error = '';
        if ($this->request->isPost()) {
            if (!admin_can('staff.create')) {
                return $this->forbidden('staff');
            }
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            try {
                $id = $this->rbac->createStaff([
                    'username'      => $this->request->post('username', ''),
                    'display_name'  => $this->request->post('display_name', ''),
                    'email'         => $this->request->post('email', ''),
                    'phone'         => $this->request->post('phone', ''),
                    'password'      => $this->request->post('password', ''),
                    'department_id' => $this->request->post('department_id', 0),
                    'roles'         => $this->request->post('roles', []),
                ], admin_current());
                admin_flash('success', '员工已创建。');
                return redirect_to('admin/staff');
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }
        return $this->page('员工与权限', 'staff', [
            'staffRows'   => $this->rbac->staffRows(),
            'departments' => $this->rbac->departmentList(),
            'roles'       => $this->rbac->roleList(),
            'error'       => $error,
        ], 'permissions');
    }

    public function staffToggle(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('staff.edit', 'staff')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/staff');
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        try {
            $res = $this->rbac->toggleStaff($id, admin_current());
            admin_flash('success', $res['name'] . ($res['enabled'] ? ' 已启用。' : ' 已停用。'));
        } catch (\Throwable $e) {
            admin_flash('danger', $e->getMessage());
        }
        return redirect_to('admin/staff');
    }

    public function roles(): Response
    {
        if ($deny = $this->adminDenyUnlessAny(['role.view', 'staff.view'], 'staff')) {
            return $deny;
        }
        // 打开角色列表时同步权限目录，新增功能的权限码无需手工执行 SQL。
        $this->rbac->syncPermissions();
        return $this->page('角色与权限', 'roles', ['roles' => $this->rbac->roleRows()], 'permissions');
    }

    public function roleEdit(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('role.edit', 'staff')) {
            return $deny;
        }
        $role = $this->rbac->findRole($id);
        if (!$role) {
            return $this->forbidden('staff');
        }
        if ($this->request->isPost() && (int) $role['is_super'] !== 1) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            try {
                $this->rbac->updateRole(
                    $id,
                    (string) $this->request->post('data_scope', 'self'),
                    (array) $this->request->post('permissions', []),
                    admin_current()
                );
                admin_flash('success', '角色权限已保存。');
                return redirect_to('admin/roles');
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
                return redirect_to('admin/roles/' . $id);
            }
        }
        return $this->page('配置角色', 'role', [
            'role'     => $role,
            'tree'     => $this->rbac->permissionTree(),
            'selected' => $this->rbac->rolePermissions($id),
            'scopes'   => $this->rbac->dataScopes(),
        ], 'permissions');
    }

    public function products(): Response
    {
        if (!admin_can('product.view')) {
            if (admin_can('supplier.view')) {
                return redirect_to('admin/suppliers');
            }
            return $this->forbidden('catalog');
        }
        $q     = trim((string) $this->request->get('q', ''));
        $state = (string) $this->request->get('state', '');
        $group = (int) $this->request->get('group', 0);
        $query = \app\model\Product::alias('p')
            ->field('p.*, s.name AS supplier_name, g.local_name AS group_name')
            ->leftJoin('suppliers s', 's.id = p.supplier_id')
            ->leftJoin('product_groups g', 'g.id = p.group_id');
        if ('' !== $q) {
            $query->where('p.name', 'like', '%' . $q . '%');
        }
        if ($group > 0) {
            $groupIds = array_merge([$group], array_map('intval', \app\model\ProductGroup::where('parent_id', $group)->column('id')));
            $query->whereIn('p.group_id', $groupIds);
        }
        if ('online' === $state) {
            $query->where('p.enabled', 1);
        } elseif ('offline' === $state) {
            $query->where('p.enabled', 0);
        } elseif ('local' === $state) {
            $query->where('p.supplier_id', 0);
        } elseif ('missing' === $state) {
            $query->where('p.sync_status', 'missing');
        }
        $page  = max(1, (int) $this->request->get('page', 1));
        $limit = 30;
        $total = (clone $query)->count();
        $rows  = $query->order('p.sort', 'asc')->order('p.id', 'desc')
            ->limit(($page - 1) * $limit, $limit)->select()->toArray();

        $groups = \app\model\ProductGroup::where('enabled', 1)->order('sort', 'asc')->order('id', 'asc')->select()->toArray();

        $groupsAll = \app\model\ProductGroup::order('sort', 'asc')->order('id', 'asc')->select()->toArray();
        $counts    = \app\model\Product::where('group_id', '>', 0)
            ->field('group_id, COUNT(*) AS n')
            ->group('group_id')
            ->select()
            ->toArray();
        $countMap  = [];
        foreach ($counts as $c) {
            $countMap[(int) $c['group_id']] = (int) $c['n'];
        }
        foreach ($groupsAll as &$g) {
            $g['product_count'] = $countMap[(int) $g['id']] ?? 0;
        }
        unset($g);

        $stats = [
            'total'    => (int) \app\model\Product::count(),
            'online'   => (int) \app\model\Product::where('enabled', 1)->count(),
            'offline'  => (int) \app\model\Product::where('enabled', 0)->count(),
            'missing'  => (int) \app\model\Product::where('sync_status', 'missing')->count(),
            'local'    => (int) \app\model\Product::where('supplier_id', 0)->count(),
        ];

        return $this->page('产品管理', 'products', [
            'stats'        => $stats,
            'products'     => $rows,
            'cats'         => product_cats(),
            'can_cost'     => admin_can('product.cost.view'),
            'can_manage'   => admin_can('product.edit') || admin_can('product.publish'),
            'can_group'    => admin_can('product.group.manage'),
            'groups'       => $groups,
            'groups_all'   => $groupsAll,
            'q'            => $q,
            'state'        => $state,
            'group_filter' => $group,
            'total'        => $total,
            'pagination'   => app(AdminService::class)->pagination(
                $total,
                $page,
                $limit,
                fubi_url('admin/products'),
                array_filter(['q' => $q, 'state' => $state, 'group' => $group > 0 ? $group : ''], static fn ($v) => '' !== $v)
            ),
        ], 'catalog');
    }

    public function productCreate(): Response
    {
        if ($deny = $this->adminDenyUnless('product.create', 'products')) {
            return $deny;
        }
        return $this->productForm(null);
    }

    public function productEdit(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('product.edit', 'products')) {
            return $deny;
        }
        $product = \app\model\Product::find($id);
        if (!$product) {
            return $this->forbidden('products');
        }
        return $this->productForm($product->toArray());
    }

    private function productForm(?array $product): Response
    {
        $error = '';
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $post = [
                'name'        => (string) $this->request->post('name', ''),
                'cat'         => (string) $this->request->post('cat', 'ecs'),
                'group_id'    => (int) $this->request->post('group_id', 0),
                'description' => (string) $this->request->post('description', ''),
                'specs'       => (string) $this->request->post('specs', ''),
                'unit'        => (string) $this->request->post('unit', '元/月起'),
                'price'       => (string) $this->request->post('price', '0'),
                'enabled'     => (int) $this->request->post('enabled', 0),
                'sort'        => (int) $this->request->post('sort', 0),
                'desc_lines'  => (int) $this->request->post('desc_lines', 4),
                'show_specs'  => (int) $this->request->post('show_specs', 1),
            ];
            try {
                if ($product) {
                    app(ProductSyncService::class)->updateProduct((int) $product['id'], $post);
                    admin_flash('success', '商品已保存。');
                    return redirect_to('admin/products/' . (int) $product['id'] . '/edit');
                }
                $created = app(ProductSyncService::class)->createProduct($post);
                $this->rbac->log('product.create', 'product', (int) $created['id']);
                admin_flash('success', '商品已创建。');
                return redirect_to('admin/products/' . (int) $created['id'] . '/edit');
            } catch (\Throwable $e) {
                $error    = $e->getMessage();
                $product  = array_merge($product ?: [], $post, ['id' => $product['id'] ?? 0]);
            }
        }

        $groups = \app\model\ProductGroup::where('enabled', 1)->order('sort', 'asc')->order('id', 'asc')->select()->toArray();
        return $this->page($product ? '编辑商品' : '新增商品', 'product-form', [
            'product' => $product,
            'groups'  => $groups,
            'cats'    => product_cats(),
            'error'   => $error,
        ], 'catalog');
    }

    public function productRefresh(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('product.edit', 'products')) {
            return $deny;
        }
        if ($this->request->isPost() && !($guard = $this->csrfGuard())) {
            try {
                app(ProductSyncService::class)->refreshFromUpstream($id);
                admin_flash('success', '已从上游重新获取商品描述。');
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
            }
        }
        return redirect_to('admin/products/' . $id . '/edit');
    }

    // -----------------------------------------------------------------------
    // 上游供应商
    // -----------------------------------------------------------------------

    // -----------------------------------------------------------------------
    // 商品上架（先拉取，再勾选上架）
    // -----------------------------------------------------------------------

    public function shelf(): Response
    {
        if ($deny = $this->adminDenyUnless('product.view', 'products')) {
            return $deny;
        }
        $suppliers = app(AdminService::class)->suppliers();
        $sid = (int) $this->request->get('supplier', 0);
        if ($sid <= 0 && $suppliers) {
            $sid = (int) $suppliers[0]['id'];
        }
        $catalog = $sid > 0 ? app(\app\service\ShelfService::class)->cached($sid) : null;

        return $this->page('批量上架商品', 'shelf', array_merge($this->shelfData($sid, $catalog), [
            'suppliers'  => $suppliers,
            'supplier_id'=> $sid,
        ]), 'catalog');
    }

    /** 页面片段数据（首屏与 AJAX 刷新共用）。 */
    private function shelfData(int $sid, ?array $catalog = null): array
    {
        $catalog = $catalog ?? ($sid > 0 ? app(\app\service\ShelfService::class)->cached($sid) : null);
        $shelved = \app\model\Product::alias('p')
            ->field('p.id,p.name,p.price,p.enabled,p.group_id,p.supplier_id,p.upstream_id,g.local_name AS group_name')
            ->leftJoin('product_groups g', 'g.id = p.group_id')
            ->order('p.id', 'desc')
            ->limit(300)
            ->select()->toArray();

        $groups = \app\model\ProductGroup::order('sort', 'asc')->order('id', 'asc')->select()->toArray();
        $counts = \app\model\Product::where('group_id', '>', 0)
            ->field('group_id, COUNT(*) AS n')->group('group_id')->select()->toArray();
        $countMap = [];
        foreach ($counts as $c) {
            $countMap[(int) $c['group_id']] = (int) $c['n'];
        }
        foreach ($groups as &$g) {
            $g['product_count'] = $countMap[(int) $g['id']] ?? 0;
        }
        unset($g);

        return [
            'catalog'      => $catalog,
            'shelved'      => $shelved,
            'local_groups' => $groups,
            'cats'         => product_cats(),
            'can_manage'   => admin_can('product.edit') || admin_can('product.publish'),
            'can_cost'     => admin_can('product.cost.view'),
        ];
    }

    /** 输出左右栏 + 分组列表片段。 */
    private function shelfFragments(int $sid, ?array $catalog = null): array
    {
        $data = $this->shelfData($sid, $catalog);
        return [
            'left'   => view_render('admin/shelf-left', $data),
            'right'  => view_render('admin/shelf-right', $data),
            'on_shelf' => (int) ($data['catalog']['on_shelf'] ?? 0),
            'total'  => (int) ($data['catalog']['total'] ?? 0),
            'shelved' => count($data['shelved']),
        ];
    }

    public function shelfPull(): Response
    {
        if ($deny = $this->adminDenyUnless('product.publish', 'products')) {
            return $deny;
        }
        $sid = (int) $this->request->post('supplier_id', 0);
        if ($this->csrfGuard()) {
            return json(['ok' => false, 'message' => '安全校验失败，请刷新页面。'], 400);
        }
        $supplier = $sid > 0 ? app(AdminService::class)->supplier($sid) : null;
        if (!$supplier) {
            return json(['ok' => false, 'message' => '请先选择上游供应商。'], 400);
        }
        try {
            $res = app(\app\service\ShelfService::class)->pull($supplier, true);
            $msg = '已拉取 ' . $res['total'] . ' 个商品，' . count($res['groups']) . ' 个分组，其中已上架 ' . $res['on_shelf'] . ' 个。';
            if (!empty($res['scrape_failed'])) {
                $msg .= ' 提示：分组名称未能自动抓取（上游可能开启防爬或暂时不可用），可在左侧「编辑分组名称」手动补充。';
            }
            return json(array_merge([
                'ok'      => true,
                'message' => $msg,
            ], $this->shelfFragments($sid, $res)));
        } catch (\Throwable $e) {
            return json(['ok' => false, 'message' => '拉取失败：' . $e->getMessage()], 400);
        }
    }

    public function shelfPublish(): Response
    {
        if ($deny = $this->adminDenyUnless('product.publish', 'products')) {
            return $deny;
        }
        $sid = (int) $this->request->post('supplier_id', 0);
        if ($this->csrfGuard()) {
            return json(['ok' => false, 'message' => '安全校验失败，请刷新页面。'], 400);
        }
        $supplier = $sid > 0 ? app(AdminService::class)->supplier($sid) : null;
        if (!$supplier) {
            return json(['ok' => false, 'message' => '请先选择上游供应商。'], 400);
        }
        try {
            $res = app(\app\service\ShelfService::class)->publish(
                $supplier,
                (array) $this->request->post('ids', []),
                (array) $this->request->post('group_ids', []),
                (array) $this->request->post('group_names', []),
                (string) $this->request->post('markup_type', 'percent'),
                (float) $this->request->post('markup_value', 0)
            );
            return json(array_merge([
                'ok'      => true,
                'message' => '上架完成：新增 ' . $res['added'] . ' 个，更新 ' . $res['updated'] . ' 个。',
            ], $this->shelfFragments($sid)));
        } catch (\Throwable $e) {
            return json(['ok' => false, 'message' => '上架失败：' . $e->getMessage()], 400);
        }
    }

    /**
     * 从上游购物车页面抓取真实分组名称（财务 API 常只返回「分组 N」）。
     */
    public function shelfScrape(): Response
    {
        if ($deny = $this->adminDenyUnless('product.publish', 'products')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return json(['ok' => false, 'message' => '请求方式错误'], 405);
        }
        if ($this->csrfGuard()) {
            return json(['ok' => false, 'message' => '安全校验失败，请刷新页面。'], 400);
        }
        $sid      = (int) $this->request->post('supplier_id', 0);
        $supplier = $sid > 0 ? app(AdminService::class)->supplier($sid) : null;
        if (!$supplier) {
            return json(['ok' => false, 'message' => '请先选择上游供应商。'], 400);
        }
        try {
            $res = app(\app\service\ShelfService::class)->refreshScrapedGroups($supplier);
            return json(array_merge([
                'ok'      => true,
                'message' => '已从购物车页面读取 ' . (int) $res['names'] . ' 个分组（' . (int) $res['requests'] . ' 次请求），目录名称已更新。',
            ], $this->shelfFragments($sid)));
        } catch (\Throwable $e) {
            return json(['ok' => false, 'message' => '抓取失败：' . $e->getMessage()], 400);
        }
    }

    /**
     * 保存上游分组名称映射（用于上游隐藏或页面抓取失败的站点）。
     */
    public function shelfGroupNames(): Response
    {
        if ($deny = $this->adminDenyUnless('product.publish', 'products')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return json(['ok' => false, 'message' => '请求方式错误'], 405);
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $sid      = (int) $this->request->post('supplier_id', 0);
        $supplier = $sid > 0 ? app(AdminService::class)->supplier($sid) : null;
        if (!$supplier) {
            return json(['ok' => false, 'message' => '请先选择上游供应商。'], 400);
        }

        $input = (array) $this->request->post('group_names', []);
        $clean = [];
        foreach ($input as $gid => $name) {
            $gid  = trim((string) $gid);
            $name = trim((string) $name);
            if ('' !== $gid && '' !== $name) {
                $clean[$gid] = mb_substr($name, 0, 190);
            }
        }
        $existing = json_decode((string) ($supplier['group_names'] ?? ''), true);
        if (!is_array($existing) || array_is_list($existing)) {
            $existing = [];
        }
        // 统一存成 g{id} 键，避免数字键被 PHP 重排。
        $merged = [];
        foreach ($existing as $gid => $name) {
            if (preg_match('/^g?(\d+)$/', (string) $gid, $m) && '' !== trim((string) $name)) {
                $merged['g' . $m[1]] = (string) $name;
            }
        }
        foreach ($clean as $gid => $name) {
            $merged['g' . $gid] = $name;
        }
        \app\model\Supplier::where('id', $sid)->update([
            'group_names' => json_encode($merged, JSON_UNESCAPED_UNICODE),
        ]);
        app(\app\service\ShelfService::class)->applySavedNamesToCache($sid, $merged);

        return json(array_merge([
            'ok'      => true,
            'message' => '已保存 ' . count($clean) . ' 个分组名称。',
        ], $this->shelfFragments($sid)));
    }

    /** 仅刷新页面片段（不请求上游）。 */
    public function shelfState(): Response
    {
        if ($deny = $this->adminDenyUnless('product.publish', 'products')) {
            return $deny;
        }
        $sid = (int) $this->request->get('supplier_id', 0);
        return json(array_merge(['ok' => true, 'message' => ''], $this->shelfFragments($sid)));
    }

    /** 新建 / 重命名分组（AJAX）。 */
    public function shelfGroupSave(): Response
    {
        if ($deny = $this->adminDenyUnless('product.group.manage', 'products')) {
            return $deny;
        }
        if ($this->csrfGuard()) {
            return json(['ok' => false, 'message' => '安全校验失败，请刷新页面。'], 400);
        }
        $sid  = (int) $this->request->post('supplier_id', 0);
        $id   = (int) $this->request->post('id', 0);
        $name = trim((string) $this->request->post('local_name', ''));
        try {
            app(AdminService::class)->saveGroup($id > 0 ? $id : null, [
                'local_name' => $name,
                'cat'        => (string) ($this->request->post('cat', 'ecs') ?: 'ecs'),
                'sort'       => (int) $this->request->post('sort', 0),
            ]);
            return json(array_merge(['ok' => true, 'message' => $id > 0 ? '分组已重命名。' : '分组已创建。'], $this->shelfFragments($sid)));
        } catch (\Throwable $e) {
            return json(['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /** 删除分组（AJAX）。 */
    public function shelfGroupDelete(): Response
    {
        if ($deny = $this->adminDenyUnless('product.group.manage', 'products')) {
            return $deny;
        }
        if ($this->csrfGuard()) {
            return json(['ok' => false, 'message' => '安全校验失败，请刷新页面。'], 400);
        }
        $sid = (int) $this->request->post('supplier_id', 0);
        $id  = (int) $this->request->post('id', 0);
        try {
            app(AdminService::class)->deleteGroup($id, true);
            return json(array_merge(['ok' => true, 'message' => '分组已删除。'], $this->shelfFragments($sid)));
        } catch (\Throwable $e) {
            return json(['ok' => false, 'message' => $e->getMessage()], 400);
        }
    }

    /**
     * 商品分组管理（独立页面）：两级分组 + 分组介绍。
     */
    public function productGroups(): Response
    {
        if ($deny = $this->adminDenyUnless('product.view', 'product-groups')) {
            return $deny;
        }
        $rows = \app\model\ProductGroup::order('sort', 'asc')->order('id', 'asc')->select()->toArray();
        $counts = \app\model\Product::where('group_id', '>', 0)
            ->field('group_id, COUNT(*) AS n')
            ->group('group_id')
            ->select()
            ->toArray();
        $countMap = [];
        foreach ($counts as $c) {
            $countMap[(int) $c['group_id']] = (int) $c['n'];
        }
        $byId = [];
        foreach ($rows as &$row) {
            $row['product_count'] = $countMap[(int) $row['id']] ?? 0;
            $byId[(int) $row['id']] = $row;
        }
        unset($row);

        $top      = [];
        $children = [];
        foreach ($rows as $row) {
            $pid = (int) $row['parent_id'];
            if ($pid > 0 && isset($byId[$pid])) {
                $children[$pid][] = $row;
            } else {
                $top[] = $row;
            }
        }

        return $this->page('商品分组', 'product-groups', [
            'top'       => $top,
            'children'  => $children,
            'groups'    => $rows,
            'cats'      => product_cats(),
            'can_group' => admin_can('product.group.manage'),
        ], 'catalog');
    }

    public function resellerLevels(): Response
    {
        if ($deny = $this->adminDenyUnless('product.reseller.view', 'catalog')) {
            return $deny;
        }
        return $this->page('代理等级', 'reseller-levels', [
            'levels' => app(\app\service\ResellerService::class)->levels(),
        ], 'catalog');
    }

    public function resellerLevelSave(): Response
    {
        if ($deny = $this->adminDenyUnless('product.reseller.manage', 'catalog')) {
            return $deny;
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $id = (int) $this->request->post('id', 0);
        $res = app(\app\service\ResellerService::class)->saveLevel($this->request->post(), $id);
        admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '代理等级已保存。' : (string) $res['error']);
        return redirect_to('admin/reseller-levels');
    }

    public function resellerLevelDelete(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('product.reseller.manage', 'catalog')) {
            return $deny;
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $ok = app(\app\service\ResellerService::class)->deleteLevel($id);
        admin_flash($ok ? 'success' : 'danger', $ok ? '代理等级已删除。' : '代理等级不存在。');
        return redirect_to('admin/reseller-levels');
    }

    public function resellerPrices(): Response
    {
        if ($deny = $this->adminDenyUnless('product.reseller.view', 'catalog')) {
            return $deny;
        }
        $productId = (int) $this->request->get('product_id', 0);
        $products = \app\model\Product::order('sort', 'asc')->order('id', 'asc')->select()->toArray();
        if ($productId <= 0 && $products) {
            $productId = (int) $products[0]['id'];
        }
        $svc = app(\app\service\ResellerService::class);
        $prices = [];
        foreach ($svc->levelPrices($productId) as $row) {
            $prices[(int) $row['level_id']][(string) $row['cycle']] = (float) $row['price'];
        }
        $basePrices = [];
        $product = $productId > 0 ? \app\model\Product::find($productId) : null;
        if ($product) {
            $purchase = json_decode((string) $product['purchase_options'], true);
            foreach ((array) ($purchase['cycles'] ?? []) as $cycle) {
                $key = (string) ($cycle['billingcycle'] ?? '');
                if ('' !== $key) {
                    $basePrices[$key] = (float) ($cycle['local_total'] ?? 0);
                }
            }
            if (!$basePrices) {
                foreach (array_keys(cycles()) as $key) {
                    $basePrices[$key] = (float) $product['price'] * cycle_months($key);
                }
            }
        }
        return $this->page('代理价格', 'reseller-prices', [
            'products'   => $products,
            'product_id' => $productId,
            'levels'     => $svc->levels(),
            'cycles'     => cycles(),
            'prices'     => $prices,
            'base_prices'=> $basePrices,
            'tiers'      => $svc->qtyTiers($productId),
        ], 'catalog');
    }

    public function resellerPricesSave(): Response
    {
        if ($deny = $this->adminDenyUnless('product.reseller.manage', 'catalog')) {
            return $deny;
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $productId = (int) $this->request->post('product_id', 0);
        app(\app\service\ResellerService::class)->saveLevelPrices($productId, (array) $this->request->post('prices', []));
        admin_flash('success', '代理价格已保存。');
        return redirect_to('admin/reseller-prices?product_id=' . $productId);
    }

    public function resellerTierSave(): Response
    {
        if ($deny = $this->adminDenyUnless('product.reseller.manage', 'catalog')) {
            return $deny;
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $res = app(\app\service\ResellerService::class)->saveQtyTier($this->request->post());
        admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '阶梯价已添加。' : (string) $res['error']);
        return redirect_to('admin/reseller-prices?product_id=' . (int) $this->request->post('product_id', 0));
    }

    public function resellerTierDelete(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('product.reseller.manage', 'catalog')) {
            return $deny;
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $row = \think\facade\Db::name('product_qty_tiers')->where('id', $id)->find();
        $productId = (int) ($row['product_id'] ?? 0);
        $ok = app(\app\service\ResellerService::class)->deleteQtyTier($id);
        admin_flash($ok ? 'success' : 'danger', $ok ? '阶梯价已删除。' : '阶梯价不存在。');
        return redirect_to('admin/reseller-prices?product_id=' . $productId);
    }

    public function suppliers(): Response
    {
        if ($deny = $this->adminDenyUnless('supplier.view', 'suppliers')) {
            return $deny;
        }
        return $this->page('上游供应商', 'suppliers', [
            'suppliers'  => app(AdminService::class)->suppliers(),
            'can_manage' => admin_can('supplier.create') || admin_can('supplier.edit'),
        ], 'catalog');
    }

    public function supplierView(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('supplier.view', 'suppliers')) {
            return $deny;
        }
        // 旧的「同步分组 + 商品定价」页面已下线，商品统一到「批量上架商品」处理。
        return redirect_to('admin/suppliers/' . $id . '/edit');
    }

    public function supplierCreate(): Response
    {
        if ($deny = $this->adminDenyUnless('supplier.create', 'suppliers')) {
            return $deny;
        }
        return $this->supplierForm(null);
    }

    public function supplierEdit(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('supplier.edit', 'suppliers')) {
            return $deny;
        }
        $supplier = app(AdminService::class)->supplier($id);
        if (!$supplier) {
            return $this->forbidden('suppliers');
        }
        return $this->supplierForm($supplier);
    }

    private function supplierForm(?array $supplier): Response
    {
        $error = '';
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $data = [
                'name'               => (string) $this->request->post('name', ''),
                'type'               => (string) $this->request->post('type', 'finance'),
                'api'                => (string) $this->request->post('api', ''),
                'login_url'          => (string) $this->request->post('login_url', ''),
                'api_user'           => (string) $this->request->post('api_user', ''),
                'api_key'            => (string) $this->request->post('api_key', ''),
                'currency'           => (string) $this->request->post('currency', 'CNY'),
                'rate'               => (float) $this->request->post('rate', 1),
                'price_basis'        => (string) $this->request->post('price_basis', 'agent'),
                'enabled'            => (int) $this->request->post('enabled', 0),
                'auto_provision'     => (int) $this->request->post('auto_provision', 0),
                'sync_groups'        => (int) $this->request->post('sync_groups', 0),
                'markup_type'        => (string) $this->request->post('markup_type', 'percent'),
                'markup_value'       => (float) $this->request->post('markup_value', 0),
                'renew_markup_type'  => (string) $this->request->post('renew_markup_type', 'percent'),
                'renew_markup_value' => (float) $this->request->post('renew_markup_value', 0),
                'remark'             => (string) $this->request->post('remark', ''),
            ];
            try {
                $id = app(AdminService::class)->saveSupplier($supplier ? (int) $supplier['id'] : null, $data);
                admin_flash('success', '供应商已保存。');
                return redirect_to('admin/suppliers/' . $id);
            } catch (\Throwable $e) {
                $error = $e->getMessage();
                $supplier = array_merge($supplier ?: [], $data, ['id' => $supplier['id'] ?? 0]);
            }
        }
        return $this->page($supplier ? '编辑供应商' : '新增供应商', 'supplier-form', [
            'supplier' => $supplier,
            'error'    => $error,
        ], 'catalog');
    }

    public function supplierTest(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('supplier.test', 'suppliers')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/suppliers/' . $id);
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $supplier = app(AdminService::class)->supplier($id);
        if (!$supplier) {
            admin_flash('danger', '供应商不存在。');
            return redirect_to('admin/suppliers');
        }
        $wantsJson = $this->request->isAjax()
            || false !== stripos((string) $this->request->header('accept', ''), 'application/json');
        $markHealth = static function (bool $ok, string $msg) use ($id): void {
            \app\model\Supplier::where('id', $id)->update([
                'health_ok'  => $ok ? 1 : 0,
                'health_msg' => mb_substr($msg, 0, 480),
                'health_at'  => date('Y-m-d H:i:s'),
            ]);
        };

        try {
            $res = (new \app\service\MofangService($supplier))->test();
            $msg = \app\service\upstream\BaseClient::friendlyError((string) $res['msg']);
            if ($res['ok']) {
                $msg .= ' · 状态：' . ($res['status'] ?? '正常') . ' · 商品：' . $res['products'] . ' 个';
                $msg .= null !== ($res['balance'] ?? null)
                    ? ' · 余额：¥' . number_format((float) $res['balance'], 2)
                    : ' · 余额：上游未开放接口';
            }
            $markHealth((bool) $res['ok'], $msg);
            $this->rbac->log('supplier.test', 'supplier', $id);
            if ($wantsJson) {
                return json(['ok' => (bool) $res['ok'], 'message' => $msg]);
            }
            admin_flash($res['ok'] ? 'success' : 'danger', $msg);
        } catch (\Throwable $e) {
            $msg = '连接失败：' . \app\service\upstream\BaseClient::friendlyError($e->getMessage());
            $markHealth(false, $msg);
            if ($wantsJson) {
                return json(['ok' => false, 'message' => $msg]);
            }
            admin_flash('danger', $msg);
        }
        return redirect_to('admin/suppliers');
    }

    public function supplierSync(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('supplier.sync', 'suppliers')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/suppliers/' . $id);
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $supplier = app(AdminService::class)->supplier($id);
        if (!$supplier) {
            admin_flash('danger', '供应商不存在。');
            return redirect_to('admin/suppliers');
        }
        $mode    = (string) $this->request->post('mode', 'all');
        $options = [
            'groups_only'     => 'groups' === $mode,
            'products_only'   => 'products' === $mode,
            'disable_missing' => !empty($this->request->post('disable_missing')),
        ];
        $limit = (int) $this->request->post('limit', 0);
        if ($limit > 0) {
            $options['limit'] = $limit;
        }
        try {
            $res = app(AdminService::class)->syncProducts($supplier, $options);
            $msg = '同步完成：分组 ' . $res['groups'] . ' 个，新增商品 ' . $res['added'] . ' 个，更新 ' . $res['updated'] . ' 个';
            if ($res['missing'] > 0) {
                $msg .= '，上游已下架 ' . $res['missing'] . ' 个';
            }
            if (!empty($res['errors'])) {
                admin_flash('warning', $msg . '。部分失败：' . implode('；', array_slice($res['errors'], 0, 3)));
            } else {
                admin_flash('success', $msg);
            }
        } catch (\Throwable $e) {
            admin_flash('danger', '同步失败:' . $e->getMessage());
        }
        return redirect_to('admin/suppliers/' . $id);
    }

    public function supplierToggle(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('supplier.edit', 'suppliers')) {
            return $deny;
        }
        if ($this->request->isPost() && !($guard = $this->csrfGuard())) {
            try {
                app(AdminService::class)->toggleSupplier($id);
                admin_flash('success', '供应商状态已更新。');
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
            }
        }
        return redirect_to('admin/suppliers');
    }

    public function supplierRecalc(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('product.price.manage', 'suppliers')) {
            return $deny;
        }
        if ($this->request->isPost() && !($guard = $this->csrfGuard())) {
            try {
                $count = app(AdminService::class)->recalcSupplier($id);
                admin_flash('success', '已按当前规则重算 ' . $count . ' 个商品价格。');
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
            }
        }
        return redirect_to('admin/suppliers/' . $id);
    }

    public function groupCreate(): Response
    {
        if ($deny = $this->adminDenyUnless('product.group.manage', 'suppliers')) {
            return $deny;
        }
        $back = (string) $this->request->post('back', 'admin/product-groups');
        if ($this->request->isPost() && !($guard = $this->csrfGuard())) {
            try {
                app(AdminService::class)->saveGroup(null, [
                    'local_name'  => (string) $this->request->post('local_name', ''),
                    'description' => (string) $this->request->post('description', ''),
                    'parent_id'   => (int) $this->request->post('parent_id', 0),
                    'cat'         => (string) ($this->request->post('cat', 'ecs') ?: 'ecs'),
                    'sort'        => (int) $this->request->post('sort', 0),
                    'enabled'     => 1,
                ]);
                admin_flash('success', '自定义分组已创建。');
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
            }
        }
        return redirect_to($back);
    }

    public function groupUpdate(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('product.group.manage', 'suppliers')) {
            return $deny;
        }
        $back = (string) $this->request->post('back', 'admin/product-groups');
        if ($this->request->isPost() && !($guard = $this->csrfGuard())) {
            try {
                app(AdminService::class)->saveGroup($id, [
                    'local_name'        => (string) $this->request->post('local_name', ''),
                    'description'       => (string) $this->request->post('description', ''),
                    'parent_id'         => (int) $this->request->post('parent_id', 0),
                    'cat'               => (string) $this->request->post('cat', 'ecs'),
                    'sort'              => (int) $this->request->post('sort', 0),
                    'enabled'           => (int) $this->request->post('enabled', 0),
                    'markup_type'       => (string) $this->request->post('markup_type', ''),
                    'markup_value'      => (float) $this->request->post('markup_value', 0),
                    'renew_markup_type' => (string) $this->request->post('renew_markup_type', ''),
                    'renew_markup_value'=> (float) $this->request->post('renew_markup_value', 0),
                    'apply_products'    => !empty($this->request->post('apply_products')),
                ]);
                admin_flash('success', '分组已保存。');
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
            }
        }
        return redirect_to($back);
    }

    public function groupDelete(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('product.group.manage', 'suppliers')) {
            return $deny;
        }
        $back = (string) $this->request->post('back', 'admin/product-groups');
        if ($this->request->isPost() && !($guard = $this->csrfGuard())) {
            try {
                app(AdminService::class)->deleteGroup($id, !empty($this->request->post('force')));
                admin_flash('success', '分组已删除，商品已移出该分组。');
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
            }
        }
        return redirect_to($back);
    }

    /** 清空商品与分组（危险操作）。 */
    public function productUpdate(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('product.edit', 'suppliers')) {
            return $deny;
        }
        $back = (string) $this->request->post('back', 'admin/products');
        if ($this->request->isPost() && !($guard = $this->csrfGuard())) {
            try {
                $data = [];
                foreach (['group_id', 'enabled', 'sort', 'desc_lines', 'show_specs'] as $key) {
                    if ($this->request->has($key)) {
                        $data[$key] = (int) $this->request->post($key, 0);
                    }
                }
                foreach (['markup_type', 'renew_markup_type', 'name', 'cat', 'unit', 'specs', 'description'] as $key) {
                    if ($this->request->has($key)) {
                        $data[$key] = (string) $this->request->post($key, '');
                    }
                }
                foreach (['markup_value', 'renew_markup_value'] as $key) {
                    if ($this->request->has($key)) {
                        $data[$key] = (float) $this->request->post($key, 0);
                    }
                }
                $price = (string) $this->request->post('price', '');
                if ('' !== $price) {
                    $data['price'] = (float) $price;
                }
                app(AdminService::class)->updateProduct($id, $data);
                admin_flash('success', '商品已更新。');
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
            }
        }
        return redirect_to($back);
    }

    public function productDelete(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('product.delete', 'products')) {
            return $deny;
        }
        $back = (string) $this->request->post('back', 'admin/products');
        if (!$this->csrfGuard()) {
            try {
                $res = app(AdminService::class)->deleteProducts([$id]);
                if ($res['deleted'] > 0) {
                    admin_flash('success', '商品已删除。');
                } else {
                    admin_flash('danger', '删除失败：' . (string) ($res['blocked'][$id] ?? '商品不存在'));
                }
            } catch (\Throwable $e) {
                admin_flash('danger', '删除失败：' . $e->getMessage());
            }
        }
        return redirect_to($back);
    }

    public function productBatch(): Response
    {
        if ($deny = $this->adminDenyUnless('product.edit', 'suppliers')) {
            return $deny;
        }
        $back = (string) $this->request->post('back', 'admin/products');
        if ($this->request->isPost() && !($guard = $this->csrfGuard())) {
            $ids    = (array) $this->request->post('ids', []);
            $action = (string) $this->request->post('action', '');
            $data   = [];
            if ('delete' === $action) {
                try {
                    $res     = app(AdminService::class)->deleteProducts(array_map('intval', $ids));
                    $blocked = count($res['blocked']);
                    $msg     = '已删除 ' . $res['deleted'] . ' 个商品';
                    if ($blocked > 0) {
                        $msg .= '，' . $blocked . ' 个因存在已售服务未删除';
                    }
                    admin_flash($res['deleted'] > 0 ? 'success' : 'danger', $msg . '。');
                } catch (\Throwable $e) {
                    admin_flash('danger', $e->getMessage());
                }
                return redirect_to($back);
            }
            if ('online' === $action) {
                $data['enabled'] = 1;
            } elseif ('offline' === $action) {
                $data['enabled'] = 0;
            } elseif ('group' === $action) {
                $data['group_id'] = (int) $this->request->post('group_id', 0);
            } elseif ('markup' === $action) {
                $data['markup_type']  = (string) $this->request->post('markup_type', 'percent');
                $data['markup_value'] = (float) $this->request->post('markup_value', 0);
            } elseif ('style' === $action) {
                $data['desc_lines'] = (int) $this->request->post('desc_lines', 4);
                $data['show_specs'] = (int) $this->request->post('show_specs', 1);
                $data['cat']        = (string) $this->request->post('cat', '');
            } elseif ('prefix' === $action) {
                $data['name_prefix'] = trim((string) $this->request->post('name_prefix', ''));
                $data['enabled']     = (int) $this->request->post('enabled', 1);
            } elseif ('desc' === $action) {
                $text = trim((string) $this->request->post('description', ''));
                if ('' !== $text) {
                    foreach ($ids as $pid) {
                        app(ProductSyncService::class)->updateProduct((int) $pid, ['description' => $text]);
                    }
                }
                admin_flash('success', '已批量更新商品描述。');
                return redirect_to($back);
            }
            try {
                $count = app(AdminService::class)->batchProducts($ids, $data);
                admin_flash('success', '已处理 ' . $count . ' 个商品。');
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
            }
        }
        return redirect_to($back);
    }

    // -----------------------------------------------------------------------
    // 系统设置：网站标题 / 快捷卡片
    // -----------------------------------------------------------------------

    public function legalSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.legal', 'site-settings')) {
            return $deny;
        }
        $svc = app(\app\service\LegalService::class);
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $type = (string) $this->request->post('type', '');
            try {
                $res = $svc->save($type, [
                    'title'   => (string) $this->request->post('title', ''),
                    'version' => (string) $this->request->post('version', ''),
                    'content' => (string) $this->request->post('content', ''),
                ], (int) (admin_current()['id'] ?? 0));
            } catch (\Throwable $e) {
                $res = ['ok' => false, 'error' => '保存失败：' . $e->getMessage()];
            }
            if ($res['ok']) {
                $this->rbac->log('settings.legal.save', 'settings', 0, $type);
                admin_flash('success', '条款已保存。');
            } else {
                session('legal_form', [
                    'type'    => $type,
                    'title'   => (string) $this->request->post('title', ''),
                    'version' => (string) $this->request->post('version', ''),
                    'content' => (string) $this->request->post('content', ''),
                ]);
                admin_flash('danger', (string) ($res['error'] ?? '保存失败。'));
            }
            return redirect_to('admin/settings/legal');
        }

        $docs = [];
        $versions = [];
        foreach ($svc->types() as $type => $label) {
            $docs[$type] = $svc->current($type);
            $versions[$type] = $svc->versions($type);
        }
        $old = session('legal_form');
        session('legal_form', null);
        if (is_array($old) && isset($old['type'], $docs[$old['type']])) {
            $oldType = (string) $old['type'];
            $docs[$oldType]['title'] = (string) ($old['title'] ?? $docs[$oldType]['title']);
            $docs[$oldType]['version'] = (string) ($old['version'] ?? $docs[$oldType]['version']);
            $docs[$oldType]['content'] = (string) ($old['content'] ?? $docs[$oldType]['content']);
        }
        return $this->page('法律条款', 'legal-settings', [
            'docs'     => $docs,
            'versions' => $versions,
        ], 'site-settings');
    }

    public function siteSettingsHub(): Response
    {
        foreach ([
            'settings.site'     => 'admin/settings/site',
            'settings.home'     => 'admin/settings/home',
            'settings.footer'   => 'admin/settings/footer',
            'settings.notfound' => 'admin/settings/notfound',
            'settings.nav'      => 'admin/settings/nav',
            'settings.legacy'   => 'admin/settings/legacy',
            'settings.legal'    => 'admin/settings/legal',
        ] as $permission => $url) {
            if (admin_can($permission)) {
                return redirect_to($url);
            }
        }
        return $this->forbidden('site-settings');
    }

    public function siteSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.site', 'settings-site')) {
            return $deny;
        }
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $settings = app(\app\service\SettingService::class);
            foreach (['brand_name', 'brand_slogan', 'topbar_text', 'footer_text'] as $key) {
                if ($this->request->has($key)) {
                    $settings->set($key, trim((string) $this->request->post($key, '')));
                }
            }
            $this->rbac->log('settings.site.save', 'settings', 0);
            admin_flash('success', '网站设置已保存。');
            return redirect_to('admin/settings/site');
        }

        $settings = app(\app\service\SettingService::class);
        return $this->page('网站标题', 'settings-site', [
            'brand_name'   => $settings->get('brand_name', (string) config('fubi.site.name')),
            'brand_slogan' => $settings->get('brand_slogan', (string) config('fubi.site.slogan')),
            'topbar_text'  => $settings->get('topbar_text', ''),
            'footer_text'  => $settings->get('footer_text', ''),
        ], 'site-settings');
    }

    // -----------------------------------------------------------------------
    // 媒体库
    // -----------------------------------------------------------------------

    public function media(): Response
    {
        if ($deny = $this->adminDenyUnless('media.view', 'media')) {
            return $deny;
        }
        $rows = \app\model\Media::order('id', 'desc')->limit(500)->select()->toArray();
        return $this->page('媒体库', 'media', [
            'rows'       => $rows,
            'can_manage' => admin_can('doc.create') || admin_can('doc.edit') || admin_can('doc.delete'),
        ], 'content');
    }

    public function mediaUpload(): Response
    {
        if ($deny = $this->adminDenyUnless('media.upload', 'media')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/media');
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }

        $files = $this->uploaded('files');
        if (!$files) {
            admin_flash('danger', '请选择要上传的图片或视频。');
            return redirect_to('admin/media');
        }

        $allowed = [
            'jpg'  => ['image/jpeg', 'image'],
            'jpeg' => ['image/jpeg', 'image'],
            'png'  => ['image/png', 'image'],
            'webp' => ['image/webp', 'image'],
            'gif'  => ['image/gif', 'image'],
            // SVG 可内嵌脚本，上传到同源目录会形成存储型 XSS，这里不接收。
            'mp4'  => ['video/mp4', 'video'],
            'webm' => ['video/webm', 'video'],
            'ogg'  => ['video/ogg', 'video'],
            'mov'  => ['video/quicktime', 'video'],
        ];
        $dir = root_path() . 'public/uploads/media';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            admin_flash('danger', '媒体目录创建失败。');
            return redirect_to('admin/media');
        }

        $saved  = 0;
        $errors = [];
        foreach ($files as $file) {
            if (!$file instanceof \think\File || !$file->isValid()) {
                continue;
            }
            $size = (int) $file->getSize();
            $orig = basename((string) $file->getOriginalName());
            if ($size <= 0 || $size > 50 * 1024 * 1024) {
                $errors[] = $orig . ' 超过 50MB';
                continue;
            }
            $ext = strtolower((string) $file->getOriginalExtension());
            if (!isset($allowed[$ext])) {
                $errors[] = $orig . ' 类型不支持';
                continue;
            }
            $name = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            try {
                $file->move($dir, $name);
            } catch (\Throwable $e) {
                $errors[] = $orig . ' 保存失败';
                continue;
            }
            \app\model\Media::create([
                'original_name' => mb_substr($orig, 0, 190),
                'path'          => 'uploads/media/' . $name,
                'mime'          => $allowed[$ext][0],
                'size'          => $size,
                'kind'          => $allowed[$ext][1],
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
            $saved++;
        }

        if ($saved > 0) {
            $this->rbac->log('media.upload', 'media', 0, 'count=' . $saved);
            admin_flash('success', '已上传 ' . $saved . ' 个文件。' . ($errors ? ' 部分失败：' . implode('；', $errors) : ''));
        } else {
            admin_flash('danger', '上传失败：' . ($errors ? implode('；', $errors) : '没有有效文件'));
        }
        return redirect_to('admin/media');
    }

    public function mediaDelete(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('media.delete', 'media')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/media');
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $row = \app\model\Media::find($id);
        if ($row) {
            $path = (string) $row['path'];
            if (0 === strpos($path, 'uploads/media/')) {
                $abs = root_path() . 'public/' . $path;
                if (is_file($abs)) {
                    @unlink($abs);
                }
            }
            \app\model\Media::where('id', $id)->delete();
            $this->rbac->log('media.delete', 'media', $id, (string) $row['original_name']);
            admin_flash('success', '媒体已删除。');
        } else {
            admin_flash('danger', '媒体不存在。');
        }
        return redirect_to('admin/media');
    }

    /**
     * 旧版残留资源清理。
     */
    public function legacyCleanup(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.legacy', 'legacy-cleanup')) {
            return $deny;
        }
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $selected = (array) $this->request->post('files', []);
            $allowed  = array_column($this->legacyFiles(), 'path');
            $deleted  = 0;
            foreach ($selected as $path) {
                $path = (string) $path;
                // 只允许删除 public/assets 下的旧版静态资源，页面模板与代码目录永不删除。
                if (0 !== strpos($path, 'public/assets/') || !in_array($path, $allowed, true)) {
                    continue;
                }
                $abs = root_path() . $path;
                if (is_file($abs) && @unlink($abs)) {
                    $deleted++;
                }
            }
            $this->rbac->log('settings.legacy.cleanup', 'settings', 0, 'files=' . $deleted);
            admin_flash('success', '已清理 ' . $deleted . ' 个旧版资源文件。');
            return redirect_to('admin/settings/legacy');
        }
        return $this->page('旧版资源清理', 'legacy-cleanup', [
            'files' => $this->legacyFiles(),
        ], 'site-settings');
    }

    /**
     * @return array<int,array{path:string,size:int}>
     */
    private function legacyFiles(): array
    {
        // 仅清理 public/assets 下的旧版静态资源。
        // 注意：view/ 下都是当前正在使用的页面模板，绝不能再放进清理列表。
        $patterns = [
            'public/assets/css/home.css',
            'public/assets/css/home-nexus.css',
            'public/assets/css/product.css',
            'public/assets/css/product-price.css',
            'public/assets/css/theme-nexus.css',
            'public/assets/css/*-nexus.css',
            'public/assets/images/sky/hero-2.png',
            'public/assets/images/sky/hero-3.png',
            'public/assets/images/sky/hero-4.jpg',
            'public/assets/images/sky/news-2.jpg',
            'public/assets/images/sky/news-3.jpg',
            'public/assets/images/sky/solution-*.svg',
            'public/assets/images/sky/partner-*',
        ];
        $protected = [
            'public/assets/css/site-v2.css',
            'public/assets/css/auth.css',
            'public/assets/css/admin.css',
            'public/assets/js/auth.js',
        ];
        $out = [];
        foreach ($patterns as $pattern) {
            foreach (glob(root_path() . $pattern) ?: [] as $abs) {
                if (!is_file($abs)) {
                    continue;
                }
                $rel = str_replace(root_path(), '', $abs);
                if (0 !== strpos($rel, 'public/assets/') || in_array($rel, $protected, true)) {
                    continue;
                }
                $out[$rel] = ['path' => $rel, 'size' => (int) filesize($abs)];
            }
        }
        ksort($out);
        return array_values($out);
    }

    /**
     * 首页内容设置（支持原始 HTML）。
     */
    public function homeSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.home', 'settings-home')) {
            return $deny;
        }
        $settings = app(\app\service\SettingService::class);
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $html = (string) $this->request->post('home_html', '');
            $settings->set('home_html', $html);
            $style = (string) $this->request->post('home_style', 'custom');
            $settings->set('home_style', in_array($style, ['classic', 'custom'], true) ? $style : 'custom');
            $this->rbac->log('settings.home.save', 'settings', 0);
            admin_flash('success', '首页设置已保存。');
            return redirect_to('admin/settings/home');
        }
        return $this->page('首页设置', 'settings-home', [
            'html'  => $settings->get('home_html', ''),
            'style' => $settings->get('home_style', 'custom'),
        ], 'site-settings');
    }

    public function homeClassicSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.home', 'settings-home-classic')) {
            return $deny;
        }
        $service = app(HomeClassicService::class);
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            if ('reset' === (string) $this->request->post('action', 'save')) {
                $service->reset();
                $this->rbac->log('settings.home.classic.reset', 'settings', 0);
                admin_flash('success', '经典首页内容已恢复默认。');
            } else {
                $service->save($this->request->post());
                $this->rbac->log('settings.home.classic.save', 'settings', 0);
                admin_flash('success', '经典首页内容已保存。');
            }
            return redirect_to('admin/settings/home-classic');
        }
        return $this->page('经典首页内容', 'settings-home-classic', [
            'config' => $service->get(),
        ], 'site-settings');
    }

    /**
     * 前台导航菜单设置。
     */
    public function navSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.nav', 'settings-nav')) {
            return $deny;
        }
        $service = app(\app\service\NavService::class);
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $rows = $this->request->post('items', []);
            $service->save(is_array($rows) ? $rows : []);
            $this->rbac->log('settings.nav.save', 'settings', 0);
            admin_flash('success', '导航菜单已保存。');
            return redirect_to('admin/settings/nav');
        }
        return $this->page('导航设置', 'settings-nav', [
            'items' => $service->items(),
        ], 'site-settings');
    }

    /**
     * 404 页面设置（支持原始 HTML）。
     */
    public function notfoundSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.notfound', 'settings-notfound')) {
            return $deny;
        }
        $settings = app(\app\service\SettingService::class);
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $html = (string) $this->request->post('notfound_html', '');
            $settings->set('notfound_html', $html);
            $this->rbac->log('settings.notfound.save', 'settings', 0);
            admin_flash('success', '404 页面已保存。');
            return redirect_to('admin/settings/notfound');
        }
        return $this->page('404 页面', 'settings-notfound', [
            'html' => $settings->get('notfound_html', ''),
        ], 'site-settings');
    }

    /**
     * 页脚设置：备案、版权、联系方式与公众号/小程序二维码。
     */
    public function footerSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.footer', 'settings-footer')) {
            return $deny;
        }

        $settings = app(\app\service\SettingService::class);
        $textKeys = [
            'icp', 'gongan', 'gongan_url', 'copyright', 'contact_text',
            'contact_phone', 'contact_email', 'qq_group', 'wechat_name', 'miniapp_name',
        ];
        $imageKeys = ['wechat_qr', 'miniapp_qr'];

        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }

            try {
                // 只解析一次 $_FILES；ThinkPHP 每次调用 file() 都会重新构造
                // 上传对象，文件 move 后再调用会找不到临时文件。
                $uploads = (array) $this->request->file();
                $values  = [];
                foreach ($textKeys as $key) {
                    $values[$key] = mb_substr(trim((string) $this->request->post($key, '')), 0, 1000);
                }
                foreach ($imageKeys as $key) {
                    $url  = trim((string) $this->request->post($key, ''));
                    $file = $uploads[$key . '_file'] ?? null;
                    if ($file instanceof \think\File && $file->isValid()) {
                        $up = $this->saveFooterImage($file);
                        if (!$up['ok']) {
                            admin_flash('danger', $up['error']);
                            return redirect_to('admin/settings/footer');
                        }
                        $url = (string) $up['path'];
                    }
                    // 替换或清空时删除旧的本地二维码，避免 uploads 目录堆积。
                    $old = (string) $settings->get($key, '');
                    if ('' !== $old && $old !== $url && 0 === strpos($old, 'uploads/footer/')) {
                        $oldPath = root_path() . 'public/' . $old;
                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }
                    $values[$key] = $url;
                }

                foreach ($values as $key => $value) {
                    $settings->set($key, $value);
                }
            } catch (\Throwable $e) {
                admin_flash('danger', '页脚设置保存失败:' . $e->getMessage());
                return redirect_to('admin/settings/footer');
            }
            $this->rbac->log('settings.footer.save', 'settings', 0);
            admin_flash('success', '页脚设置已保存。');
            return redirect_to('admin/settings/footer');
        }

        $data = [];
        foreach (array_merge($textKeys, $imageKeys) as $key) {
            $data[$key] = $settings->get($key, '');
        }
        return $this->page('页脚设置', 'settings-footer', $data, 'site-settings');
    }

    /**
     * 保存页脚二维码图片。
     *
     * @return array{ok:bool,error?:string,path?:string}
     */
    private function saveFooterImage(\think\File $file): array
    {
        if (!$file->isValid()) {
            return ['ok' => false, 'error' => '请选择有效的图片。'];
        }
        if ((int) $file->getSize() > 5 * 1024 * 1024) {
            return ['ok' => false, 'error' => '二维码图片不能超过 5MB。'];
        }
        $ext = strtolower((string) $file->getOriginalExtension());
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return ['ok' => false, 'error' => '仅支持 JPG / PNG / WebP / GIF。'];
        }
        $dir = root_path() . 'public/uploads/footer';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return ['ok' => false, 'error' => '图片目录创建失败。'];
        }
        $name = date('Ymd') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        try {
            $file->move($dir, $name);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => '图片保存失败。'];
        }
        return ['ok' => true, 'path' => 'uploads/footer/' . $name];
    }

    public function paymentSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.payment', 'settings-payment')) {
            return $deny;
        }
        $service = app(\app\service\PaymentService::class);
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $service->save([
                'balance_enabled'    => $this->request->post('balance_enabled', 0),
                'epay_api'           => $this->request->post('epay_api', ''),
                'epay_pid'           => $this->request->post('epay_pid', ''),
                'epay_key'           => $this->request->post('epay_key', ''),
                'epay_types'         => $this->request->post('epay_types', 'alipay,wxpay'),
                'epay_name'          => $this->request->post('epay_name', ''),
                'epay_usdt_type'     => $this->request->post('epay_usdt_type', 'usdt'),
                'alipay_app_id'      => $this->request->post('alipay_app_id', ''),
                'alipay_private_key' => $this->request->post('alipay_private_key', ''),
                'alipay_public_key'  => $this->request->post('alipay_public_key', ''),
            ]);
            $this->rbac->log('settings.payment.save', 'settings', 0);
            admin_flash('success', '支付设置已保存。');
            return redirect_to('admin/settings/payment');
        }

        return $this->page('支付设置', 'settings-payment', [
            'settings' => $service->settings(),
            'methods'  => $service->methods(),
        ], 'settings-payment');
    }

    public function activities(): Response
    {
        if ($deny = $this->adminDenyUnless('activity.view', 'activities')) {
            return $deny;
        }
        $data = app(AdminService::class)->activityList();
        $data['can_manage'] = admin_can('activity.create') || admin_can('activity.edit') || admin_can('activity.delete');
        return $this->page('最新活动', 'activities', $data, 'content');
    }

    public function activityCreate(): Response
    {
        if ($deny = $this->adminDenyUnless('activity.create', 'activities')) {
            return $deny;
        }
        return $this->activityForm(null);
    }

    public function activityEdit(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('activity.edit', 'activities')) {
            return $deny;
        }
        $activity = app(AdminService::class)->activityFind($id);
        if (!$activity) {
            return $this->forbidden('activities');
        }
        return $this->activityForm($activity);
    }

    private function activityForm(?array $activity): Response
    {
        $error = '';
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $data = [
                'title'           => (string) $this->request->post('title', ''),
                'excerpt'         => (string) $this->request->post('excerpt', ''),
                'content'         => (string) $this->request->post('content', ''),
                'cover'           => (string) $this->request->post('cover', ''),
                'activity_status' => (string) $this->request->post('activity_status', 'ongoing'),
                'activity_badge'  => (string) $this->request->post('activity_badge', ''),
                'activity_time'   => (string) $this->request->post('activity_time', ''),
                'activity_starts_at' => (string) $this->request->post('activity_starts_at', ''),
                'activity_ends_at'   => (string) $this->request->post('activity_ends_at', ''),
                'published_at'    => (string) $this->request->post('published_at', ''),
            ];
            $res = app(AdminService::class)->saveActivity(
                $activity ? (int) $activity['id'] : null,
                $data,
                $this->request->file('cover_file')
            );
            if ($res['ok']) {
                $this->rbac->log($activity ? 'activity.update' : 'activity.create', 'activity', (int) $res['id'], $data['title']);
                admin_flash('success', $activity ? '活动已更新。' : '活动已创建。');
                return redirect_to('admin/activities');
            }
            $error = (string) $res['error'];
            $activity = array_merge($activity ?: ['id' => 0], $data);
        }

        return $this->page($activity ? '编辑活动' : '新增活动', 'activity-form', [
            'activity'    => $activity,
            'statuses'    => app(\app\service\ActivityService::class)->statuses(),
            'error'       => $error,
            'form_action' => $activity ? fubi_url('admin/activities/' . (int) $activity['id'] . '/edit') : fubi_url('admin/activities/create'),
        ], 'content');
    }

    public function activityDelete(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('activity.delete', 'activities')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/activities');
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $activity = app(AdminService::class)->activityFind($id);
        if ($activity && app(AdminService::class)->deleteActivity($id)) {
            $this->rbac->log('activity.delete', 'activity', $id, (string) $activity['title']);
            admin_flash('success', '活动已删除。');
        } else {
            admin_flash('danger', '活动不存在或删除失败。');
        }
        return redirect_to('admin/activities');
    }

    // -----------------------------------------------------------------------
    // 文档中心：网站资讯 / 网站公告 / 资源下载
    // -----------------------------------------------------------------------

    public function docsNews(): Response
    {
        return $this->docsArticleList('news');
    }

    public function contentHub(): Response
    {
        if (admin_can('doc.view')) {
            return redirect_to('admin/docs/news');
        }
        if (admin_can('activity.view')) {
            return redirect_to('admin/activities');
        }
        if (admin_can('media.view')) {
            return redirect_to('admin/media');
        }
        return $this->forbidden('content');
    }

    public function docsAnnouncements(): Response
    {
        return $this->docsArticleList('announcement');
    }

    private function docsArticleList(string $type): Response
    {
        if ($deny = $this->adminDenyUnless('doc.view', 'docs-' . $type)) {
            return $deny;
        }
        $service = app(\app\service\ContentService::class);
        $info    = $service->typeInfo($type);
        $q       = trim((string) $this->request->get('q', ''));

        return $this->page($info['label'], 'docs-articles', [
            'type'       => $type,
            'type_label' => $info['label'],
            'type_desc'  => $info['desc'],
            'rows'       => $service->articles($type, $q),
            'q'          => $q,
            'base'       => 'admin/docs/' . $type,
            'can_manage' => admin_can('doc.create') || admin_can('doc.edit') || admin_can('doc.delete'),
        ], 'content');
    }

    public function docNewsCreate(): Response
    {
        return $this->docsArticleForm('news', null);
    }

    public function docNewsEdit(int $id): Response
    {
        return $this->docsArticleForm('news', $id);
    }

    public function docNewsDelete(int $id): Response
    {
        return $this->docsArticleDelete('news', $id);
    }

    public function docAnnouncementCreate(): Response
    {
        return $this->docsArticleForm('announcement', null);
    }

    public function docAnnouncementEdit(int $id): Response
    {
        return $this->docsArticleForm('announcement', $id);
    }

    public function docAnnouncementDelete(int $id): Response
    {
        return $this->docsArticleDelete('announcement', $id);
    }

    private function docsArticleForm(string $type, ?int $id): Response
    {
        $need = $id ? 'doc.edit' : 'doc.create';
        if ($deny = $this->adminDenyUnless($need, 'docs-' . $type)) {
            return $deny;
        }
        $service = app(\app\service\ContentService::class);
        $info    = $service->typeInfo($type);
        $article = $id ? $service->findArticle($type, $id) : null;
        if ($id && !$article) {
            return $this->forbidden('docs-' . $type);
        }

        $error = '';
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $data = [
                'title'        => (string) $this->request->post('title', ''),
                'excerpt'      => (string) $this->request->post('excerpt', ''),
                'content'      => (string) $this->request->post('content', ''),
                'cover'        => (string) $this->request->post('cover', ''),
                'published_at' => (string) $this->request->post('published_at', ''),
                'is_top'       => (int) $this->request->post('is_top', 0),
            ];
            $res = $service->saveArticle($type, $id, $data, $this->request->file('cover_file'));
            if (!empty($res['ok'])) {
                $this->rbac->log($id ? 'doc.update' : 'doc.create', 'article', (int) $res['id'], $data['title']);
                admin_flash('success', $info['label'] . '已保存。');
                return redirect_to('admin/docs/' . $type);
            }
            $error   = (string) ($res['error'] ?? '保存失败');
            $article = array_merge($article ?: ['id' => 0], $data);
        }

        $published = !empty($article['published_at'])
            ? date('Y-m-d\TH:i', strtotime((string) $article['published_at']))
            : date('Y-m-d\TH:i');

        return $this->page(($id ? '编辑' : '新增') . $info['label'], 'docs-article-form', [
            'type'        => $type,
            'type_label'  => $info['label'],
            'article'     => $article,
            'published'   => $published,
            'error'       => $error,
            'base'        => 'admin/docs/' . $type,
            'form_action' => $id
                ? fubi_url('admin/docs/' . $type . '/' . $id . '/edit')
                : fubi_url('admin/docs/' . $type . '/create'),
        ], 'content');
    }

    private function docsArticleDelete(string $type, int $id): Response
    {
        if ($deny = $this->adminDenyUnless('doc.delete', 'docs-' . $type)) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/docs/' . $type);
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $service = app(\app\service\ContentService::class);
        $article = $service->findArticle($type, $id);
        if ($article && $service->deleteArticle($type, $id)) {
            $this->rbac->log('doc.delete', 'article', $id, (string) $article['title']);
            admin_flash('success', '内容已删除。');
        } else {
            admin_flash('danger', '内容不存在或删除失败。');
        }
        return redirect_to('admin/docs/' . $type);
    }

    public function docsDownloads(): Response
    {
        if ($deny = $this->adminDenyUnless('doc.view', 'docs-downloads')) {
            return $deny;
        }
        $service = app(\app\service\ContentService::class);
        $q       = trim((string) $this->request->get('q', ''));
        return $this->page('资源下载', 'docs-downloads', [
            'rows'       => $service->downloads($q),
            'q'          => $q,
            'can_manage' => admin_can('doc.create') || admin_can('doc.edit') || admin_can('doc.delete'),
        ], 'content');
    }

    public function docDownloadCreate(): Response
    {
        return $this->docsDownloadForm(null);
    }

    public function docDownloadEdit(int $id): Response
    {
        return $this->docsDownloadForm($id);
    }

    private function docsDownloadForm(?int $id): Response
    {
        $need = $id ? 'doc.edit' : 'doc.create';
        if ($deny = $this->adminDenyUnless($need, 'docs-downloads')) {
            return $deny;
        }
        $service  = app(\app\service\ContentService::class);
        $download = $id ? $service->findDownload($id) : null;
        if ($id && !$download) {
            return $this->forbidden('docs-downloads');
        }

        $error = '';
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $data = [
                'title'        => (string) $this->request->post('title', ''),
                'category'     => (string) $this->request->post('category', ''),
                'description'  => (string) $this->request->post('description', ''),
                'sort'         => (int) $this->request->post('sort', 0),
                'enabled'      => (int) $this->request->post('enabled', 0),
                'published_at' => (string) $this->request->post('published_at', ''),
            ];
            $res = $service->saveDownload($id, $data, $this->request->file('file'));
            if (!empty($res['ok'])) {
                $this->rbac->log($id ? 'doc.download.update' : 'doc.download.create', 'download', (int) $res['id'], $data['title']);
                admin_flash('success', '资源已保存。');
                return redirect_to('admin/docs/downloads');
            }
            $error    = (string) ($res['error'] ?? '保存失败');
            $download = array_merge($download ?: ['id' => 0], $data);
        }

        $published = !empty($download['published_at'])
            ? date('Y-m-d\TH:i', strtotime((string) $download['published_at']))
            : date('Y-m-d\TH:i');

        return $this->page(($id ? '编辑' : '新增') . '资源', 'docs-download-form', [
            'download'    => $download,
            'published'   => $published,
            'error'       => $error,
            'form_action' => $id
                ? fubi_url('admin/docs/downloads/' . $id . '/edit')
                : fubi_url('admin/docs/downloads/create'),
        ], 'content');
    }

    public function docDownloadDelete(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('doc.delete', 'docs-downloads')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/docs/downloads');
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $service = app(\app\service\ContentService::class);
        $row     = $service->findDownload($id);
        if ($row && $service->deleteDownload($id)) {
            $this->rbac->log('doc.download.delete', 'download', $id, (string) $row['title']);
            admin_flash('success', '资源已删除。');
        } else {
            admin_flash('danger', '资源不存在或删除失败。');
        }
        return redirect_to('admin/docs/downloads');
    }

    public function audit(): Response
    {
        if ($deny = $this->adminDenyUnless('audit.view', 'audit')) {
            return $deny;
        }
        return $this->page('审计日志', 'audit', $this->rbac->auditLogs((int) $this->request->get('page', 1), 30, $this->request->get()), 'audit');
    }

    public function realnames(): Response
    {
        if ($deny = $this->adminDenyUnless('realname.view', 'realname')) {
            return $deny;
        }
        return $this->page('实名审核', 'realnames', [
            'rows'  => app(AdminService::class)->realnames(),
            'types' => ['personal' => '个人', 'enterprise' => '企业'],
        ], 'realname');
    }

    public function realnameView(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('realname.view', 'realname')) {
            return $deny;
        }
        $row = app(AdminService::class)->realnameFind($id);
        if (!$row) {
            return $this->forbidden('realname');
        }
        if ($this->request->isPost()) {
            if ($deny = $this->adminDenyUnless('realname.review', 'realname')) {
                return $deny;
            }
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            try {
                app(RealnameService::class)->review(
                    $row,
                    (int) admin_current()['id'],
                    (string) $this->request->post('status', ''),
                    trim((string) $this->request->post('reason', ''))
                );
                $this->rbac->log('realname.' . $this->request->post('status', ''), 'realname', $id);
                admin_flash('success', '审核结果已保存。');
                return redirect_to('admin/realname');
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
                return redirect_to('admin/realname/' . $id);
            }
        }
        return $this->page('实名审核', 'realname', ['row' => $row], 'realname');
    }

    public function realnameFile(int $id, string $side): Response
    {
        if ($deny = $this->adminDenyUnless('realname.view', 'realname')) {
            return $deny;
        }
        try {
            $file = app(AttachmentService::class)->realnameFile($id, $side);
        } catch (\Throwable $e) {
            return response('证件照片不存在', 404);
        }
        $ext  = 'image/png' === $file['mime'] ? 'png' : ('image/webp' === $file['mime'] ? 'webp' : 'jpg');
        return $this->fileResponse($file['content'], $file['mime'], $id . '-' . $side . '.' . $ext, true);
    }

    public function recharges(): Response
    {
        if ($deny = $this->adminDenyUnless('recharge.view', 'recharge')) {
            return $deny;
        }
        return $this->page('充值审核', 'recharges', app(AdminService::class)->recharges($this->request->get()), 'finance');
    }

    public function rechargeConfirm(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('recharge.confirm', 'recharge')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/recharges');
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        try {
            app(AdminService::class)->confirmRecharge($id, admin_current());
            admin_flash('success', '充值已确认,余额已入账。');
        } catch (\Throwable $e) {
            admin_flash('danger', $e->getMessage());
        }
        return redirect_to('admin/recharges');
    }

    public function lifecycleSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.lifecycle', 'settings-lifecycle')) {
            return $deny;
        }
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $res = app(AdminService::class)->saveLifecycleSettings($this->request->post());
            admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '服务到期策略已保存。' : (string) $res['error']);
            return redirect_to('admin/settings/lifecycle');
        }
        return $this->page('服务到期策略', 'lifecycle-settings', app(AdminService::class)->lifecycleSettings(), 'settings-lifecycle');
    }

    public function plugins(string $type = ''): Response
    {
        if ($deny = $this->adminDenyUnless('plugin.view', 'plugins')) {
            return $deny;
        }
        $svc = app(\app\service\PluginService::class);
        $types = $svc->types();
        if ('' === $type) {
            $type = 'payment';
        }
        if (!isset($types[$type])) {
            return redirect_to('admin/plugins/payment');
        }
        return $this->page('接口插件 · ' . $types[$type], 'plugins', [
            'type'       => $type,
            'type_label' => $types[$type],
            'types'      => $types,
            'items'      => $svc->items($type),
            'can_upload' => !empty(admin_current()['is_super']),
        ], 'plugins');
    }

    public function pluginUpload(): Response
    {
        if ($deny = $this->adminDenyUnless('plugin.manage', 'plugins')) {
            return $deny;
        }
        if (empty(admin_current()['is_super'])) {
            admin_flash('danger', '只有超级管理员可以上传第三方插件包。');
            return redirect_to('admin/plugins');
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $type = (string) $this->request->post('type', '');
        $svc  = app(\app\service\PluginService::class);
        if (!isset($svc->types()[$type])) {
            admin_flash('danger', '插件类别不正确。');
            return redirect_to('admin/plugins');
        }
        $res = $svc->upload($type, $this->request->file('package'));
        if ($res['ok']) {
            $this->rbac->log('plugin.upload', 'plugin', 0, $type . '/' . ($res['code'] ?? ''));
            admin_flash('success', !empty($res['upgraded']) ? '插件已升级并启用。' : '插件已上传并启用。');
        } else {
            admin_flash('danger', (string) ($res['error'] ?? '上传失败。'));
        }
        return redirect_to('admin/plugins/' . $type);
    }

    public function pluginConfig(string $type, string $code): Response
    {
        if ($deny = $this->adminDenyUnless('plugin.manage', 'plugins')) {
            return $deny;
        }
        $svc  = app(\app\service\PluginService::class);
        $row  = $svc->find($type, $code);
        $manifest = $svc->manifest($type, $code);
        if (!$row || !$manifest) {
            admin_flash('danger', '插件不存在或不是第三方插件。');
            return redirect_to('admin/plugins/' . $type);
        }
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $res = $svc->saveConfig($type, $code, (array) $this->request->post('config', []));
            if ($res['ok']) {
                $this->rbac->log('plugin.config', 'plugin', 0, $type . '/' . $code);
                admin_flash('success', '插件配置已保存。');
                return redirect_to('admin/plugins/' . $type . '/' . $code . '/config');
            }
            admin_flash('danger', (string) ($res['error'] ?? '保存失败。'));
        }

        $values = $svc->config($type, $code);
        $fields = is_array($manifest['config'] ?? null) ? $manifest['config'] : [];
        foreach ($fields as $i => $field) {
            if ('password' === (string) ($field['type'] ?? 'text')) {
                $fields[$i]['has_value'] = '' !== (string) ($values[(string) $field['key']] ?? '');
                $fields[$i]['value'] = '';
            } else {
                $fields[$i]['value'] = (string) ($values[(string) $field['key']] ?? '');
            }
        }

        return $this->page('插件配置 · ' . (string) $row['name'], 'plugin-config', [
            'type'     => $type,
            'code'     => $code,
            'plugin'   => $row,
            'manifest' => $manifest,
            'fields'   => $fields,
        ], 'plugins');
    }

    public function pluginAction(string $type, string $code, string $action): Response
    {
        if ($deny = $this->adminDenyUnless('plugin.manage', 'plugins')) {
            return $deny;
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $svc = app(\app\service\PluginService::class);
        $action = strtolower($action);
        if ('install' === $action) {
            $res = $svc->install($type, $code);
            $okMsg = '插件已安装并启用。';
        } elseif ('uninstall' === $action) {
            $res = $svc->uninstall($type, $code);
            $okMsg = '插件已卸载。';
        } elseif ('enable' === $action || 'disable' === $action) {
            $row = $svc->find($type, $code);
            if (!$row) {
                $res = ['ok' => false, 'error' => '插件未安装。'];
            } else {
                $enabled = (int) $row['status'] === 1;
                $want = 'enable' === $action;
                if ($enabled === $want) {
                    $res = ['ok' => true];
                } else {
                    $res = $svc->toggle($type, $code);
                }
            }
            $okMsg = '插件状态已更新。';
        } else {
            $res = ['ok' => false, 'error' => '不支持的操作。'];
            $okMsg = '';
        }
        if ($res['ok']) {
            $this->rbac->log('plugin.' . $action, 'plugin', 0, $type . '/' . $code);
        }
        admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? $okMsg : (string) ($res['error'] ?? '操作失败'));
        return redirect_to('admin/plugins/' . $type);
    }

    public function marketingHub(): Response
    {
        if (admin_can('coupon.view')) {
            return redirect_to('admin/coupons');
        }
        if (admin_can('referral.view')) {
            return redirect_to('admin/referrals');
        }
        if (admin_can('settings.referral')) {
            return redirect_to('admin/settings/referral');
        }
        return $this->forbidden('marketing');
    }

    public function coupons(): Response
    {
        if ($deny = $this->adminDenyUnless('coupon.view', 'coupons')) {
            return $deny;
        }
        $q = trim((string) $this->request->get('q', ''));
        return $this->page('优惠码', 'coupons', [
            'rows' => app(\app\service\CouponService::class)->adminList($q),
            'q'    => $q,
        ], 'marketing');
    }

    public function couponCreate(): Response
    {
        if ($deny = $this->adminDenyUnless('coupon.manage', 'coupons')) {
            return $deny;
        }
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $res = app(\app\service\CouponService::class)->adminSave($this->request->post());
            admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '优惠码已创建。' : (string) $res['error']);
            return $res['ok'] ? redirect_to('admin/coupons') : redirect_to('admin/coupons/create');
        }
        return $this->page('新建优惠码', 'coupon-form', ['coupon' => null], 'marketing');
    }

    public function couponEdit(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('coupon.manage', 'coupons')) {
            return $deny;
        }
        $svc = app(\app\service\CouponService::class);
        $coupon = $svc->adminFind($id);
        if (!$coupon) {
            admin_flash('danger', '优惠码不存在。');
            return redirect_to('admin/coupons');
        }
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $res = $svc->adminSave($this->request->post(), $id);
            admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '优惠码已保存。' : (string) $res['error']);
            return redirect_to('admin/coupons/' . $id . '/edit');
        }
        return $this->page('编辑优惠码', 'coupon-form', ['coupon' => $coupon], 'marketing');
    }

    public function couponToggle(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('coupon.manage', 'coupons')) {
            return $deny;
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        app(\app\service\CouponService::class)->adminToggle($id);
        admin_flash('success', '优惠码状态已更新。');
        return redirect_to('admin/coupons');
    }

    public function couponDelete(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('coupon.manage', 'coupons')) {
            return $deny;
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $res = app(\app\service\CouponService::class)->adminDelete($id);
        admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '优惠码已删除。' : (string) $res['error']);
        return redirect_to('admin/coupons');
    }

    public function referrals(): Response
    {
        if ($deny = $this->adminDenyUnless('referral.view', 'referral')) {
            return $deny;
        }
        $q   = trim((string) $this->request->get('q', ''));
        $svc = app(\app\service\ReferralService::class);
        return $this->page('推介记录', 'referrals', [
            'rows'        => $svc->adminList($q),
            'stats'       => $svc->adminStats(),
            'q'           => $q,
            'withdrawals' => $svc->adminWithdrawals(),
        ], 'marketing');
    }

    public function referralWithdrawReview(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('referral.withdraw', 'referral')) {
            return $deny;
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $res = app(\app\service\ReferralService::class)->reviewWithdrawal(
            $id,
            (string) $this->request->post('decision', ''),
            (string) $this->request->post('note', ''),
            (int) admin_current()['id']
        );
        admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '提现申请已处理。' : (string) $res['error']);
        return redirect_to('admin/referrals');
    }

    public function referralSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.referral', 'referral-settings')) {
            return $deny;
        }
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $res = app(AdminService::class)->saveReferralSettings($this->request->post());
            admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '推介设置已保存。' : (string) $res['error']);
            return redirect_to('admin/settings/referral');
        }
        return $this->page('推介设置', 'referral-settings', app(AdminService::class)->referralSettings(), 'marketing');
    }

    public function authSettings(): Response
    {
        if (!admin_can('settings.auth')) {
            if (!$this->request->isPost()) {
                foreach ([
                    'settings.mail'     => 'admin/settings/mail',
                    'settings.sms'      => 'admin/settings/sms',
                    'settings.wechat'   => 'admin/settings/wechat',
                    'settings.realname' => 'admin/settings/realname',
                ] as $permission => $url) {
                    if (admin_can($permission)) {
                        return redirect_to($url);
                    }
                }
            }
            return $this->forbidden('auth-settings');
        }
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $res = app(AdminService::class)->saveAuthSettings($this->request->post());
            admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '登录与注册设置已保存。' : (string) $res['error']);
            return redirect_to('admin/settings/auth');
        }
        return $this->page('登录与注册', 'settings-auth', app(AdminService::class)->authSettings(), 'auth-settings');
    }

    public function mailSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.mail', 'mail')) {
            return $deny;
        }
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $action = (string) $this->request->post('action', 'save');
            if ('test' === $action) {
                $res = app(AdminService::class)->sendTestMail(trim((string) $this->request->post('test_to', '')));
                admin_flash($res['ok'] ? 'success' : 'danger', (string) ($res['message'] ?? $res['error'] ?? ''));
            } else {
                $res = app(AdminService::class)->saveMailSettings($this->request->post());
                admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '邮件设置已保存。' : (string) $res['error']);
            }
            return redirect_to('admin/settings/mail');
        }
        return $this->page('邮件设置', 'mail', app(AdminService::class)->mailSettings(), 'auth-settings');
    }

    public function smsSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.sms', 'settings-sms')) {
            return $deny;
        }
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $action = (string) $this->request->post('action', 'save');
            if ('test' === $action) {
                $res = app(AdminService::class)->sendTestSms(trim((string) $this->request->post('test_phone', '')));
                admin_flash($res['ok'] ? 'success' : 'danger', (string) $res['message']);
            } else {
                $res = app(AdminService::class)->saveSmsSettings($this->request->post());
                admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '短信设置已保存。' : (string) $res['error']);
            }
            return redirect_to('admin/settings/sms');
        }
        return $this->page('短信与手机登录', 'settings-sms', app(AdminService::class)->smsSettings(), 'auth-settings');
    }

    public function wechatSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.wechat', 'settings-wechat')) {
            return $deny;
        }
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $res = app(AdminService::class)->saveWechatSettings($this->request->post());
            admin_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '微信登录设置已保存。' : (string) $res['error']);
            return redirect_to('admin/settings/wechat');
        }
        return $this->page('微信登录设置', 'settings-wechat', app(AdminService::class)->wechatSettings(), 'auth-settings');
    }

    public function realnameSettings(): Response
    {
        if ($deny = $this->adminDenyUnless('settings.realname', 'realname-settings')) {
            return $deny;
        }
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $action = (string) $this->request->post('action', 'save');
            try {
                if ('test' === $action) {
                    app(AdminService::class)->saveRealnameSettings([
                        'enabled'         => $this->request->post('enabled', 0),
                        'provider'        => $this->request->post('provider', 'baidu'),
                        'mode'            => $this->request->post('mode', 'v4'),
                        'ak'              => $this->request->post('ak', ''),
                        'sk'              => $this->request->post('sk', ''),
                        'threshold'       => $this->request->post('threshold', '80'),
                        'plan_id'         => $this->request->post('plan_id', 0),
                        'id_mode'         => $this->request->post('id_mode', 'self'),
                        'will_text'       => $this->request->post('will_text', ''),
                        'will_answer'     => $this->request->post('will_answer', ''),
                        'alipay_app_id'   => $this->request->post('alipay_app_id', ''),
                        'alipay_private_key' => $this->request->post('alipay_private_key', ''),
                        'alipay_public_key'  => $this->request->post('alipay_public_key', ''),
                        'alipay_gateway'     => $this->request->post('alipay_gateway', ''),
                        'alipay_biz_code'    => $this->request->post('alipay_biz_code', 'SMART_FACE'),
                        'alipay_sign_type'   => $this->request->post('alipay_sign_type', 'RSA2'),
                        'aliyun_ak'       => $this->request->post('aliyun_ak', ''),
                        'aliyun_sk'       => $this->request->post('aliyun_sk', ''),
                        'aliyun_scene'    => $this->request->post('aliyun_scene', ''),
                        'aliyun_endpoint' => $this->request->post('aliyun_endpoint', ''),
                        'tencent_sid'     => $this->request->post('tencent_sid', ''),
                        'tencent_skey'    => $this->request->post('tencent_skey', ''),
                        'tencent_region'  => $this->request->post('tencent_region', ''),
                        'tencent_rule'    => $this->request->post('tencent_rule', ''),
                        'tencent_endpoint'=> $this->request->post('tencent_endpoint', ''),
                    ]);
                    $provider = (string) $this->request->post('provider', 'baidu');
                    $res = 'alipay' === $provider
                        ? app(\app\service\AlipayRealnameService::class)->probe()
                        : app(AdminService::class)->testBaiduRealname();
                    admin_flash($res['ok'] ? 'success' : 'danger', $res['message']);
                } else {
                    app(AdminService::class)->saveRealnameSettings([
                        'enabled'         => $this->request->post('enabled', 0),
                        'provider'        => $this->request->post('provider', 'baidu'),
                        'mode'            => $this->request->post('mode', 'v4'),
                        'ak'              => $this->request->post('ak', ''),
                        'sk'              => $this->request->post('sk', ''),
                        'threshold'       => $this->request->post('threshold', '80'),
                        'plan_id'         => $this->request->post('plan_id', 0),
                        'id_mode'         => $this->request->post('id_mode', 'self'),
                        'will_text'       => $this->request->post('will_text', ''),
                        'will_answer'     => $this->request->post('will_answer', ''),
                        'alipay_app_id'   => $this->request->post('alipay_app_id', ''),
                        'alipay_private_key' => $this->request->post('alipay_private_key', ''),
                        'alipay_public_key'  => $this->request->post('alipay_public_key', ''),
                        'alipay_gateway'     => $this->request->post('alipay_gateway', ''),
                        'alipay_biz_code'    => $this->request->post('alipay_biz_code', 'SMART_FACE'),
                        'alipay_sign_type'   => $this->request->post('alipay_sign_type', 'RSA2'),
                        'aliyun_ak'       => $this->request->post('aliyun_ak', ''),
                        'aliyun_sk'       => $this->request->post('aliyun_sk', ''),
                        'aliyun_scene'    => $this->request->post('aliyun_scene', ''),
                        'aliyun_endpoint' => $this->request->post('aliyun_endpoint', ''),
                        'tencent_sid'     => $this->request->post('tencent_sid', ''),
                        'tencent_skey'    => $this->request->post('tencent_skey', ''),
                        'tencent_region'  => $this->request->post('tencent_region', ''),
                        'tencent_rule'    => $this->request->post('tencent_rule', ''),
                        'tencent_endpoint'=> $this->request->post('tencent_endpoint', ''),
                    ]);
                    admin_flash('success', '实名认证设置已保存。');
                }
            } catch (\Throwable $e) {
                admin_flash('danger', $e->getMessage());
            }
            return redirect_to('admin/settings/realname');
        }

        return $this->page('实名认证设置', 'realname-settings', [
            'settings' => app(AdminService::class)->realnameSettings(),
        ], 'auth-settings');
    }

    /**
     * @return \think\File[]
     */
    // -----------------------------------------------------------------------
    // 教程中心
    // -----------------------------------------------------------------------

    public function tutorials(): Response
    {
        if ($deny = $this->adminDenyUnless('doc.view', 'docs-tutorials')) {
            return $deny;
        }
        $q = trim((string) $this->request->get('q', ''));
        return $this->page('教程中心', 'tutorials', [
            'rows'       => app(\app\service\TutorialService::class)->adminList($q),
            'q'          => $q,
            'can_create' => admin_can('tutorial.create'),
            'can_edit'   => admin_can('tutorial.edit'),
            'can_delete' => admin_can('tutorial.delete'),
        ], 'content');
    }

    public function tutorialCreate(): Response
    {
        if ($deny = $this->adminDenyUnless('tutorial.create', 'docs-tutorials')) {
            return $deny;
        }
        return $this->tutorialForm(null);
    }

    public function tutorialEdit(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('tutorial.edit', 'docs-tutorials')) {
            return $deny;
        }
        return $this->tutorialForm($id);
    }

    private function tutorialForm(?int $id): Response
    {
        $svc = app(\app\service\TutorialService::class);
        $row = $id ? $svc->find($id, false) : null;
        if ($id && !$row) {
            return $this->forbidden('docs-tutorials');
        }
        $error = '';
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $covers = $this->uploaded('cover');
            $files  = $this->uploaded('file');
            $res    = $svc->save($id, [
                'title'    => (string) $this->request->post('title', ''),
                'category' => (string) $this->request->post('category', ''),
                'summary'  => (string) $this->request->post('summary', ''),
                'content'  => (string) $this->request->post('content', ''),
                'sort'     => (int) $this->request->post('sort', 0),
                'enabled'  => !empty($this->request->post('enabled')),
            ], $covers[0] ?? null, $files[0] ?? null);
            if (!empty($res['ok'])) {
                $this->rbac->log($id ? 'tutorial.update' : 'tutorial.create', 'tutorial', (int) ($res['id'] ?? 0));
                admin_flash('success', '教程已保存。');
                return redirect_to('admin/tutorials');
            }
            $error = (string) ($res['error'] ?? '保存失败');
            $row   = array_merge($row ?: ['id' => 0], [
                'title'    => (string) $this->request->post('title', ''),
                'category' => (string) $this->request->post('category', ''),
                'summary'  => (string) $this->request->post('summary', ''),
                'content'  => (string) $this->request->post('content', ''),
                'sort'     => (int) $this->request->post('sort', 0),
                'enabled'  => !empty($this->request->post('enabled')) ? 1 : 0,
            ]);
        }
        return $this->page($id ? '编辑教程' : '新增教程', 'tutorial-form', [
            'row'   => $row,
            'error' => $error,
        ], 'content');
    }

    public function tutorialDelete(int $id): Response
    {
        if ($deny = $this->adminDenyUnless('tutorial.delete', 'docs-tutorials')) {
            return $deny;
        }
        if (!$this->request->isPost()) {
            return redirect_to('admin/tutorials');
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        if (app(\app\service\TutorialService::class)->delete($id)) {
            $this->rbac->log('tutorial.delete', 'tutorial', $id);
            admin_flash('success', '教程已删除。');
        } else {
            admin_flash('danger', '教程不存在。');
        }
        return redirect_to('admin/tutorials');
    }

    private function uploaded(string $name): array
    {
        // 空文件框会触发 UPLOAD_ERR_NO_FILE，TP 会抛异常；按未上传处理。
        try {
            $files = $this->request->file($name);
        } catch (\Throwable $e) {
            return [];
        }
        if ($files instanceof \think\File) {
            return [$files];
        }
        return is_array($files) ? array_values(array_filter($files, static fn ($f) => $f instanceof \think\File && $f->isValid())) : [];
    }
}
