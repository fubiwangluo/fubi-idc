<?php
declare(strict_types=1);

namespace app\service;

use app\model\Credit;
use app\model\Invoice;
use app\model\Product;
use app\model\Recharge;
use app\model\Refund;
use app\model\Service;
use app\model\User;

/**
 * 客户中心编排服务。
 */
class AccountService
{
    public function __construct(
        private BillingService $billing,
        private TicketService $tickets,
        private NotificationService $notifications,
        private RealnameService $realname,
        private SettingService $settings
    ) {
    }

    public function menu(): array
    {
        return [
            '概览' => [
                ['key' => 'dashboard', 'label' => '用户中心', 'url' => fubi_url('account'), 'icon' => 'bi-speedometer2'],
                ['key' => 'notifications', 'label' => '消息中心', 'url' => fubi_url('account/notifications'), 'icon' => 'bi-bell'],
            ],
            '产品与服务' => [
                ['key' => 'products', 'label' => '订购产品', 'url' => fubi_url('product'), 'icon' => 'bi-cart3'],
                ['key' => 'services-ecs', 'label' => '云服务器', 'url' => fubi_url('account/services?group=ecs'), 'icon' => 'bi-cloud'],
                ['key' => 'services-physical', 'label' => '物理机', 'url' => fubi_url('account/services?group=physical'), 'icon' => 'bi-hdd-stack'],
                ['key' => 'services-cdn', 'label' => 'CDN', 'url' => fubi_url('account/services?group=cdn'), 'icon' => 'bi-globe2'],
                ['key' => 'services-kvm', 'label' => '挂机宝', 'url' => fubi_url('account/services?group=kvm'), 'icon' => 'bi-box'],
            ],
            '财务' => [
                ['key' => 'orders', 'label' => '我的订单', 'url' => fubi_url('account/orders'), 'icon' => 'bi-receipt'],
                ['key' => 'invoices', 'label' => '账单列表', 'url' => fubi_url('account/invoices'), 'icon' => 'bi-file-earmark-text'],
                ['key' => 'invoice-requests', 'label' => '发票管理', 'url' => fubi_url('account/invoice-requests'), 'icon' => 'bi-receipt-cutoff'],
                ['key' => 'recharge', 'label' => '账户充值', 'url' => fubi_url('account/recharge'), 'icon' => 'bi-wallet2'],
                ['key' => 'transactions', 'label' => '交易记录', 'url' => fubi_url('account/transactions'), 'icon' => 'bi-arrow-left-right'],
                ['key' => 'refunds', 'label' => '退款历史', 'url' => fubi_url('account/refunds'), 'icon' => 'bi-arrow-counterclockwise'],
            ],
            '推广' => [
                ['key' => 'referral', 'label' => '推介计划', 'url' => fubi_url('account/referral'), 'icon' => 'bi-share'],
            ],
            '支持' => [
                ['key' => 'tickets', 'label' => '工单列表', 'url' => fubi_url('account/tickets'), 'icon' => 'bi-headset'],
                ['key' => 'help', 'label' => '帮助中心', 'url' => fubi_url('account/help'), 'icon' => 'bi-question-circle'],
            ],
            '账号' => [
                ['key' => 'profile', 'label' => '个人信息', 'url' => fubi_url('account/profile'), 'icon' => 'bi-person'],
                ['key' => 'security', 'label' => '安全中心', 'url' => fubi_url('account/security'), 'icon' => 'bi-shield-lock'],
                ['key' => 'realname', 'label' => '实名认证', 'url' => fubi_url('account/realname'), 'icon' => 'bi-person-vcard'],
                ['key' => 'api-keys', 'label' => 'API 管理', 'url' => fubi_url('account/api'), 'icon' => 'bi-key'],
            ],
        ];
    }

    public function balance(int $uid): string
    {
        return $this->billing->balance($uid);
    }

    public function notificationUnreadCount(int $uid): int
    {
        return $this->notifications->unreadCount($uid);
    }

    public function dashboard(int $uid): array
    {
        $services = $this->billing->userServices($uid);
        $invoices = $this->billing->userInvoices($uid);
        $stats    = $this->tickets->stats($uid);

        $activeServices = 0;
        $serviceCounts  = ['active' => 0, 'pending' => 0, 'suspended' => 0, 'terminated' => 0];
        foreach ($services as $s) {
            $status = (string) $s['status'];
            if (isset($serviceCounts[$status])) {
                $serviceCounts[$status]++;
            }
            if ('active' === $status) {
                $activeServices++;
            }
        }

        $unpaid      = 0;
        $unpaidTotal = 0.0;
        $paidTotal   = 0.0;
        $paidCount   = 0;
        $months      = [];
        for ($i = 5; $i >= 0; $i--) {
            $ts = strtotime('-' . $i . ' months');
            $months[date('Y-m', $ts)] = [
                'label' => date('n月', $ts),
                'total' => 0.0,
            ];
        }
        foreach ($invoices as $i) {
            $amount = (float) $i['total'];
            if ('unpaid' === $i['status']) {
                $unpaid++;
                $unpaidTotal += $amount;
            } elseif ('paid' === $i['status']) {
                $paidCount++;
                $paidTotal += $amount;
                $key = substr((string) ($i['paid_at'] ?: $i['created_at']), 0, 7);
                if (isset($months[$key])) {
                    $months[$key]['total'] += $amount;
                }
            }
        }
        $spendMonths = array_values($months);
        $spendMax    = 1.0;
        foreach ($spendMonths as $m) {
            $spendMax = max($spendMax, (float) $m['total']);
        }

        $ticketTotal  = count($stats['tickets']);
        $ticketOpen   = (int) $stats['open'];
        $ticketClosed = max(0, $ticketTotal - $ticketOpen);

        return [
            'balance'         => $this->billing->balance($uid),
            'services'        => array_slice($services, 0, 4),
            'invoices'        => array_slice($invoices, 0, 4),
            'tickets'         => array_slice($stats['tickets'], 0, 4),
            'active_services' => $activeServices,
            'unpaid'          => $unpaid,
            'open_tickets'    => $ticketOpen,
            'realname_status' => $this->realname->status($uid),
            'service_counts'  => $serviceCounts,
            'service_total'   => count($services),
            'unpaid_total'    => $unpaidTotal,
            'paid_total'      => $paidTotal,
            'paid_count'      => $paidCount,
            'spend_months'    => $spendMonths,
            'spend_max'       => $spendMax,
            'ticket_total'    => $ticketTotal,
            'ticket_open'     => $ticketOpen,
            'ticket_closed'   => $ticketClosed,
        ];
    }

    public function groupCats(string $group): array
    {
        $map = [
            'ecs'      => ['ecs'],
            'physical' => ['physical'],
            'cdn'      => ['cdn'],
            'kvm'      => ['kvm'],
            'other'    => ['ecs', 'physical', 'cdn', 'kvm', ''],
        ];
        return $map[$group] ?? [];
    }

    public function products(string $group = ''): array
    {
        $query = Product::where('enabled', 1);
        $cats  = $this->groupCats($group);
        if ($cats) {
            $query->whereIn('cat', $cats);
        }
        return $query->order('sort', 'asc')->order('id', 'asc')->select()->toArray();
    }

    public function services(int $uid, string $group = ''): array
    {
        $query = Service::alias('s')
            ->field('s.*, p.cat, p.flag, p.specs')
            ->leftJoin('products p', 'p.id = s.product_id')
            ->where('s.user_id', $uid);
        $cats = $this->groupCats($group);
        if ($cats) {
            $query->whereIn('p.cat', $cats);
        }
        $rows = $query->order('s.id', 'desc')->select()->toArray();

        // 已购买实例显示真实配置（区域、系统、CPU、内存、带宽等），
        // 有快照时不再请求上游，缺少快照才补一次。
        $prov = app(ProvisioningService::class);
        foreach ($rows as &$row) {
            $row['config_chips'] = in_array((string) $row['status'], ['active', 'suspended'], true)
                ? $prov->configChips((int) $row['id'])
                : [];
        }
        unset($row);

        return $rows;
    }

    public function orders(int $uid): array
    {
        $rows = $this->billing->userOrders($uid);
        foreach ($rows as &$row) {
            $row['items_decoded'] = json_decode((string) $row['items'], true) ?: [];
        }
        return $rows;
    }

    public function invoices(int $uid, int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $query = Invoice::where('user_id', $uid);
        $total = (int) $query->count();
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = min($page, $pages);
        $rows = Invoice::where('user_id', $uid)->order('id', 'desc')->page($page, $perPage)->select()->toArray();
        return [
            'rows'  => $rows,
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
        ];
    }

    public function recharge(int $uid): array
    {
        return [
            'balance'       => $this->billing->balance($uid),
            'history'       => Recharge::where('user_id', $uid)->order('id', 'desc')->limit(100)->select()->toArray(),
            'contact_phone' => $this->settings->get('contact_phone'),
            'contact_email' => $this->settings->get('contact_email'),
            'qq_group'      => $this->settings->get('qq_group'),
        ];
    }

    public function requestRecharge(int $uid, float $amount, string $note): array
    {
        if ($amount < 1 || $amount > 100000) {
            return ['ok' => false, 'error' => '充值金额需在 1–100000 元之间。'];
        }
        if (mb_strlen($note) > 200) {
            return ['ok' => false, 'error' => '备注不能超过 200 字。'];
        }
        $rc = Recharge::create([
            'number'     => $this->billing->makeNumber('RC'),
            'user_id'    => $uid,
            'amount'     => $this->billing->money($amount),
            'method'     => 'offline',
            'status'     => 'pending',
            'note'       => $note,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true, 'number' => (string) $rc->number];
    }

    public function transactions(int $uid, int $page = 1, int $perPage = 30): array
    {
        $page = max(1, $page);
        $total = (int) Credit::where('user_id', $uid)->count();
        $pages = max(1, (int) ceil($total / $perPage));
        $page  = min($page, $pages);
        $rows = Credit::where('user_id', $uid)->order('id', 'desc')->page($page, $perPage)->select()->toArray();
        return [
            'rows'  => $rows,
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
        ];
    }

    public function refunds(int $uid): array
    {
        return [
            'rows' => Refund::where('user_id', $uid)->order('id', 'desc')->limit(200)->select()->toArray(),
            'refundable' => Invoice::alias('i')
                ->where('i.user_id', $uid)
                ->where('i.status', 'paid')
                ->whereRaw("NOT EXISTS (SELECT 1 FROM fa_refunds r WHERE r.invoice_id = i.id AND r.status IN ('pending','approved'))")
                ->order('i.id', 'desc')
                ->limit(50)
                ->select()
                ->toArray(),
        ];
    }

    public function requestRefund(int $uid, int $invoiceId, string $reason): array
    {
        $inv = $this->billing->getInvoice($invoiceId);
        if (!$inv || (int) $inv['user_id'] !== $uid || 'paid' !== $inv['status']) {
            return ['ok' => false, 'error' => '只能对已支付的账单申请退款。'];
        }
        $exists = Refund::where('invoice_id', $invoiceId)->whereIn('status', ['pending', 'approved'])->count();
        if ($exists > 0) {
            return ['ok' => false, 'error' => '该账单已有退款申请,请勿重复提交。'];
        }
        if (mb_strlen($reason) < 4 || mb_strlen($reason) > 255) {
            return ['ok' => false, 'error' => '请填写退款原因(4-255 字)。'];
        }
        Refund::create([
            'number'     => $this->billing->makeNumber('RF'),
            'user_id'    => $uid,
            'invoice_id' => $invoiceId,
            'service_id' => (int) $inv['service_id'],
            'amount'     => $this->billing->money((float) $inv['total']),
            'reason'     => $reason,
            'status'     => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return ['ok' => true];
    }

    public function updateProfile(int $uid, string $display): array
    {
        $display = trim($display);
        if ('' === $display || mb_strlen($display) > 60) {
            return ['ok' => false, 'error' => '显示名称需为 1-60 个字符。'];
        }
        User::where('id', $uid)->update(['display_name' => $display]);
        return ['ok' => true];
    }

    public function realnameView(int $uid): array
    {
        $record = $this->realname->record($uid);
        $status = $record ? (string) $record['status'] : 'none';
        return [
            'record' => $record,
            'status' => $status,
            'form'   => [
                'type'         => $record ? (string) $record['type'] : 'personal',
                'real_name'    => $record ? (string) $record['real_name'] : '',
                'id_type'      => $record ? (string) $record['id_type'] : 'id_card',
                'phone'        => $record ? (string) $record['phone'] : '',
                'company_name' => $record ? (string) $record['company_name'] : '',
            ],
        ];
    }

    public function help(): array
    {
        $grouped = [];
        foreach (app(TutorialService::class)->publicList('', '', 50) as $t) {
            $grouped[$t['category'] ?: '通用教程'][] = $t;
        }
        return [
            'grouped'       => $grouped,
            'contact_phone' => $this->settings->get('contact_phone'),
            'contact_email' => $this->settings->get('contact_email'),
            'qq_group'      => $this->settings->get('qq_group'),
        ];
    }

    public function creditTypeLabel(string $type): string
    {
        $map = ['payment' => '账单支付', 'recharge' => '账户充值', 'refund' => '退款', 'adjust' => '余额调整'];
        return $map[$type] ?? $type;
    }

    public function realnameStatusLabel(string $status): string
    {
        return $this->realname->statusLabel($status);
    }
}
