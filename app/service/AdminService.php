<?php
declare(strict_types=1);

namespace app\service;

use app\model\Invoice;
use app\model\Order;
use app\model\Product;
use app\model\ProductGroup;
use app\model\Recharge;
use app\model\Refund;
use app\model\Service;
use app\model\Supplier;
use app\model\Ticket;
use app\model\User;
use think\facade\Db;

/**
 * 后台业务编排：仪表盘、财务、客户、充值、退款与邮件设置。
 */
class AdminService
{
    public function __construct(
        private RbacService $rbac,
        private TicketService $tickets,
        private BillingService $billing,
        private ProvisioningService $provisioning,
        private NotificationService $notifications,
        private SettingService $settings,
        private MailService $mail,
        private CryptoService $crypto,
        private RealnameService $realname,
        private ActivityService $activities,
        private ProductSyncService $sync,
        private BaiduRealnameService $baidu
    ) {
    }

    public function dashboard(array $staff): array
    {
        $todayOrders = Order::whereRaw('DATE(created_at) = CURDATE()')->count();
        $unpaid      = Invoice::where('status', 'unpaid')->count();
        $active      = Service::where('status', 'active')->count();
        $customers   = User::count();
        $revenue     = (float) Invoice::where('status', 'paid')->whereRaw('DATE(paid_at) = CURDATE()')->sum('total');
        $pending     = Service::where('status', 'pending')->count();

        [$scopeSql, $scopeParams] = $this->tickets->scopeWhere($staff, 't');
        $openTickets = Ticket::alias('t')->whereRaw("t.status NOT IN ('resolved','closed') AND {$scopeSql}", $scopeParams)->count();

        $tickets = Ticket::alias('t')
            ->field('t.*, u.display_name AS customer_name, s.display_name AS assignee_name')
            ->leftJoin('users u', 'u.id = t.user_id')
            ->leftJoin('staff s', 's.id = t.assignee_id')
            ->whereRaw($scopeSql, $scopeParams)
            ->order('t.id', 'desc')
            ->limit(6)
            ->select()
            ->toArray();

        $orders = Order::alias('o')
            ->field('o.*, u.display_name AS customer_name')
            ->leftJoin('users u', 'u.id = o.user_id')
            ->order('o.id', 'desc')
            ->limit(6)
            ->select()
            ->toArray();

        return [
            'today_orders'    => $todayOrders,
            'unpaid'          => $unpaid,
            'active'          => $active,
            'customers'       => $customers,
            'revenue'         => $revenue,
            'open_tickets'    => $openTickets,
            'pending_services'=> $pending,
            'tickets'         => $tickets,
            'orders'          => $orders,
        ];
    }

    public function ticketList(array $staff, array $filters, int $page = 1, int $limit = 20): array
    {
        [$scopeSql, $params] = $this->tickets->scopeWhere($staff, 't');
        $where = [$scopeSql];
        $types = $this->tickets->types();
        $statuses = $this->tickets->statuses();

        $status = (string) ($filters['status'] ?? '');
        $type   = (string) ($filters['type'] ?? '');
        $q      = trim((string) ($filters['q'] ?? ''));
        if ('' !== $status && isset($statuses[$status])) {
            $where[] = 't.status = ?';
            $params[] = $status;
        }
        if ('' !== $type && isset($types[$type])) {
            $where[] = 't.type = ?';
            $params[] = $type;
        }
        if ('' !== $q) {
            $where[] = '(t.subject LIKE ? OR t.number LIKE ?)';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }
        $whereSql = implode(' AND ', $where);
        $page     = max(1, $page);
        $offset   = ($page - 1) * $limit;

        $total = Ticket::alias('t')->whereRaw($whereSql, $params)->count();
        $rows  = Ticket::alias('t')
            ->field('t.*, u.display_name AS customer_name, s.display_name AS assignee_name')
            ->leftJoin('users u', 'u.id = t.user_id')
            ->leftJoin('staff s', 's.id = t.assignee_id')
            ->whereRaw($whereSql, $params)
            ->orderRaw("FIELD(t.status,'new','assigned','processing','waiting_customer','reopened','resolved','closed')")
            ->order('t.id', 'desc')
            ->limit($offset, $limit)
            ->select()
            ->toArray();

        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'limit' => $limit];
    }

    public function finance(): array
    {
        $orders = $invoices = $services = [];
        if ($this->rbac->can('finance.order.view')) {
            $orders = Order::alias('o')
                ->field('o.*, u.display_name AS customer_name')
                ->leftJoin('users u', 'u.id = o.user_id')
                ->order('o.id', 'desc')
                ->limit(20)
                ->select()
                ->toArray();
        }
        if ($this->rbac->can('finance.invoice.view')) {
            $invoices = Invoice::alias('i')
                ->field('i.*, u.display_name AS customer_name')
                ->leftJoin('users u', 'u.id = i.user_id')
                ->orderRaw("FIELD(i.status,'unpaid','paid')")
                ->order('i.id', 'desc')
                ->limit(30)
                ->select()
                ->toArray();
        }
        if ($this->rbac->can('finance.service.view')) {
            $services = Service::alias('s')
                ->field('s.*, u.display_name AS customer_name')
                ->leftJoin('users u', 'u.id = s.user_id')
                ->orderRaw("FIELD(s.status,'pending','active','suspended','terminated')")
                ->order('s.id', 'desc')
                ->limit(30)
                ->select()
                ->toArray();
        }

        return [
            'orders'        => $orders,
            'invoices'      => $invoices,
            'services'      => $services,
            'unpaid'        => Invoice::where('status', 'unpaid')->count(),
            'revenue'       => (float) Invoice::where('status', 'paid')->whereRaw('DATE(paid_at) = CURDATE()')->sum('total'),
            'pending'       => Service::where('status', 'pending')->count(),
            'total'         => (float) Invoice::where('status', 'paid')->sum('total'),
        ];
    }

    /**
     * 财务明细筛选参数。
     *
     * @return array<string,mixed>
     */
    private function financeFilter(array $input, string $type): array
    {
        $q = trim((string) ($input['q'] ?? ''));
        $status = trim((string) ($input['status'] ?? ''));
        $allowedStatus = [
            'orders'   => ['unpaid', 'paid', 'cancelled'],
            'invoices' => ['unpaid', 'paid', 'cancelled', 'refunded'],
            'services'  => ['pending', 'active', 'suspended', 'terminated'],
            'recharges' => ['pending', 'paid', 'cancelled'],
            'refunds'   => ['pending', 'approved', 'rejected'],
        ];
        if ('' !== $status && !in_array($status, $allowedStatus[$type] ?? [], true)) {
            $status = '';
        }
        $gateway = trim((string) ($input['gateway'] ?? ''));
        $dateField = (string) ($input['date_field'] ?? 'created_at');
        $allowedFields = match ($type) {
            'services'  => ['created_at', 'due_at'],
            'refunds'   => ['created_at', 'reviewed_at'],
            default     => ['created_at', 'paid_at'],
        };
        if (!in_array($dateField, $allowedFields, true)) {
            $dateField = 'created_at';
        }
        $dateFrom = trim((string) ($input['date_from'] ?? ''));
        $dateTo = trim((string) ($input['date_to'] ?? ''));
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) ? $dateFrom . ' 00:00:00' : '';
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) ? $dateTo . ' 23:59:59' : '';
        return [
            'q'          => $q,
            'status'     => $status,
            'gateway'    => $gateway,
            'date_field' => $dateField,
            'date_from'  => $from,
            'date_to'    => $to,
            'page'       => max(1, (int) ($input['page'] ?? 1)),
            'limit'      => 20,
        ];
    }

    private function applyDateRange($query, array $f, string $alias): void
    {
        if ('' !== $f['date_from']) {
            $query->where($alias . '.' . $f['date_field'], '>=', $f['date_from']);
        }
        if ('' !== $f['date_to']) {
            $query->where($alias . '.' . $f['date_field'], '<=', $f['date_to']);
        }
    }

    private function orderQuery(array $f)
    {
        $query = Order::alias('o')
            ->leftJoin('users u', 'u.id = o.user_id');
        if ('' !== $f['q']) {
            $like = '%' . $f['q'] . '%';
            $query->where(function ($query) use ($like) {
                $query->where('o.number', 'like', $like)
                    ->whereOr('u.display_name', 'like', $like)
                    ->whereOr('u.email', 'like', $like)
                    ->whereOr('o.coupon_code', 'like', $like);
            });
        }
        if ('' !== $f['status']) {
            $query->where('o.status', $f['status']);
        }
        if ('' !== $f['gateway']) {
            $query->where('o.gateway', $f['gateway']);
        }
        $this->applyDateRange($query, $f, 'o');
        return $query;
    }

    private function invoiceQuery(array $f)
    {
        $query = Invoice::alias('i')
            ->leftJoin('users u', 'u.id = i.user_id');
        if ('' !== $f['q']) {
            $like = '%' . $f['q'] . '%';
            $query->where(function ($query) use ($like) {
                $query->where('i.number', 'like', $like)
                    ->whereOr('u.display_name', 'like', $like)
                    ->whereOr('u.email', 'like', $like)
                    ->whereOr('i.coupon_code', 'like', $like);
            });
        }
        if ('' !== $f['status']) {
            $query->where('i.status', $f['status']);
        }
        if ('' !== $f['gateway']) {
            $query->where('i.gateway', $f['gateway']);
        }
        $this->applyDateRange($query, $f, 'i');
        return $query;
    }

    private function serviceQuery(array $f)
    {
        $query = Service::alias('s')
            ->leftJoin('users u', 'u.id = s.user_id');
        if ('' !== $f['q']) {
            $like = '%' . $f['q'] . '%';
            $query->where(function ($query) use ($like, $f) {
                $query->where('s.name', 'like', $like)
                    ->whereOr('u.display_name', 'like', $like)
                    ->whereOr('u.email', 'like', $like)
                    ->whereOr('s.ip', 'like', $like)
                    ->whereOr('s.upstream_id', 'like', $like);
                if (ctype_digit($f['q'])) {
                    $query->whereOr('s.id', (int) $f['q']);
                }
            });
        }
        if ('' !== $f['status']) {
            $query->where('s.status', $f['status']);
        }
        $this->applyDateRange($query, $f, 's');
        return $query;
    }

    private function financeResult(array $rows, int $total, array $f): array
    {
        return [
            'rows'       => $rows,
            'total'      => $total,
            'page'       => $f['page'],
            'pages'      => max(1, (int) ceil($total / $f['limit'])),
            'limit'      => $f['limit'],
            'q'          => $f['q'],
            'status'     => $f['status'],
            'gateway'    => $f['gateway'],
            'date_field' => $f['date_field'],
            'date_from'  => substr((string) $f['date_from'], 0, 10),
            'date_to'    => substr((string) $f['date_to'], 0, 10),
            'gateways'   => $this->financeGateways(),
        ];
    }

    /**
     * @return array<string,string>
     */
    public function financeGateways(): array
    {
        $labels = [
            'balance'   => '余额支付',
            'epay'      => '易支付',
            'alipay'    => '支付宝当面付',
            'epay_wx'   => '易支付 · 微信',
            'epay_ali'  => '易支付 · 支付宝',
            'epay_qq'   => '易支付 · QQ',
            'epay_usdt' => '易支付 · USDT',
        ];
        $codes = [];
        foreach (['orders', 'invoices'] as $table) {
            foreach (Db::name($table)->where('gateway', '<>', '')->distinct(true)->column('gateway') as $code) {
                $code = (string) $code;
                if ('' !== $code) {
                    $codes[$code] = $labels[$code] ?? $code;
                }
            }
        }
        ksort($codes);
        return $codes;
    }

    public function financeOrders(array $input): array
    {
        $f = $this->financeFilter($input, 'orders');
        $query = $this->orderQuery($f)->field('o.*, u.display_name AS customer_name, u.email AS customer_email');
        $total = (int) (clone $query)->count();
        $f['page'] = min($f['page'], max(1, (int) ceil($total / $f['limit'])));
        $rows = (clone $query)->order('o.id', 'desc')->page($f['page'], $f['limit'])->select()->toArray();
        return $this->financeResult($rows, $total, $f);
    }

    public function financeInvoices(array $input): array
    {
        $f = $this->financeFilter($input, 'invoices');
        $query = $this->invoiceQuery($f)->field('i.*, u.display_name AS customer_name, u.email AS customer_email');
        $total = (int) (clone $query)->count();
        $f['page'] = min($f['page'], max(1, (int) ceil($total / $f['limit'])));
        $rows = (clone $query)->order('i.id', 'desc')->page($f['page'], $f['limit'])->select()->toArray();
        return $this->financeResult($rows, $total, $f);
    }

    public function financeServices(array $input): array
    {
        $f = $this->financeFilter($input, 'services');
        $query = $this->serviceQuery($f)->field('s.*, u.display_name AS customer_name, u.email AS customer_email');
        $total = (int) (clone $query)->count();
        $f['page'] = min($f['page'], max(1, (int) ceil($total / $f['limit'])));
        $rows = (clone $query)->order('s.id', 'desc')->page($f['page'], $f['limit'])->select()->toArray();
        return $this->financeResult($rows, $total, $f);
    }

    /**
     * 后台「全部服务」：跨客户查看、搜索、状态筛选与分页。
     *
     * @return array{rows:array,total:int,page:int,pages:int,q:string,status:string,counts:array<string,int>}
     */
    public function serviceList(array $input): array
    {
        $f = $this->financeFilter($input, 'services');
        $query = $this->serviceQuery($f)->field('s.*, u.display_name AS customer_name, u.email AS customer_email');
        $total = (int) (clone $query)->count();
        $f['page'] = min($f['page'], max(1, (int) ceil($total / $f['limit'])));
        $rows = (clone $query)->order('s.id', 'desc')->page($f['page'], $f['limit'])->select()->toArray();

        $counts = ['all' => 0, 'pending' => 0, 'active' => 0, 'suspended' => 0, 'terminated' => 0];
        foreach (Service::field('status, COUNT(*) AS c')->group('status')->select()->toArray() as $row) {
            $status = (string) ($row['status'] ?? '');
            if ('' !== $status) {
                $counts[$status] = (int) ($row['c'] ?? 0);
                $counts['all'] += (int) ($row['c'] ?? 0);
            }
        }

        return [
            'rows'   => $rows,
            'total'  => $total,
            'page'   => $f['page'],
            'pages'  => max(1, (int) ceil($total / $f['limit'])),
            'q'      => $f['q'],
            'status' => $f['status'],
            'counts' => $counts,
        ];
    }

    /**
     * @return array{headers:array<int,string>,rows:array<int,array<int,string>>}
     */
    public function financeExport(string $type, array $input): array
    {
        $f = $this->financeFilter($input, $type);
        $f['page'] = 1;
        $f['limit'] = 50000;
        if ('orders' === $type) {
            $rows = $this->orderQuery($f)->field('o.*, u.display_name AS customer_name, u.email AS customer_email')->order('o.id', 'desc')->limit(50000)->select()->toArray();
            $headers = ['订单号', '客户', '邮箱', '类型', '状态', '商品金额', '优惠', '实付', '支付方式', '创建时间', '支付时间', '商品明细', '成本合计', '毛利'];
            $out = [];
            foreach ($rows as $row) {
                $items = json_decode((string) ($row['items'] ?? ''), true);
                $items = is_array($items) ? $items : [];
                $subtotal = 0.0;
                foreach ($items as $item) {
                    $subtotal += (float) ($item['amount'] ?? 0);
                }
                $cost = $this->itemsCost($items);
                $out[] = [
                    (string) $row['number'],
                    (string) ($row['customer_name'] ?? ''),
                    (string) ($row['customer_email'] ?? ''),
                    (string) $row['type'],
                    status_label((string) $row['status']),
                    number_format($subtotal, 2, '.', ''),
                    number_format((float) $row['discount'], 2, '.', ''),
                    number_format((float) $row['amount'], 2, '.', ''),
                    $this->gatewayLabel((string) $row['gateway']),
                    (string) $row['created_at'],
                    (string) ($row['paid_at'] ?? ''),
                    $this->itemsSummary($items),
                    null === $cost ? '' : number_format($cost, 2, '.', ''),
                    null === $cost ? '' : number_format((float) $row['amount'] - $cost, 2, '.', ''),
                ];
            }
            return ['headers' => $headers, 'rows' => $out];
        }
        if ('invoices' === $type) {
            $rows = $this->invoiceQuery($f)->field('i.*, u.display_name AS customer_name, u.email AS customer_email')->order('i.id', 'desc')->limit(50000)->select()->toArray();
            $headers = ['账单号', '订单号', '客户', '邮箱', '类型', '状态', '小计', '优惠', '实付', '支付方式', '创建时间', '支付时间', '到期时间', '商品明细', '成本合计', '毛利'];
            $out = [];
            foreach ($rows as $row) {
                $items = json_decode((string) ($row['items'] ?? ''), true);
                $items = is_array($items) ? $items : [];
                $cost = $this->itemsCost($items);
                $out[] = [
                    (string) $row['number'],
                    (string) ($row['order_id'] ?? ''),
                    (string) ($row['customer_name'] ?? ''),
                    (string) ($row['customer_email'] ?? ''),
                    (string) $row['type'],
                    status_label((string) $row['status']),
                    number_format((float) $row['subtotal'], 2, '.', ''),
                    number_format((float) $row['discount'], 2, '.', ''),
                    number_format((float) $row['total'], 2, '.', ''),
                    $this->gatewayLabel((string) $row['gateway']),
                    (string) $row['created_at'],
                    (string) ($row['paid_at'] ?? ''),
                    (string) ($row['due_at'] ?? ''),
                    $this->itemsSummary($items),
                    null === $cost ? '' : number_format($cost, 2, '.', ''),
                    null === $cost ? '' : number_format((float) $row['total'] - $cost, 2, '.', ''),
                ];
            }
            return ['headers' => $headers, 'rows' => $out];
        }

        if ('recharges' === $type) {
            $rows = $this->rechargeQuery($f)->field('r.*, u.display_name, u.email, s.display_name AS admin_name')->order('r.id', 'desc')->limit(50000)->select()->toArray();
            $headers = ['充值单号', '客户', '邮箱', '金额', '支付方式', '状态', '备注', '提交时间', '到账时间', '审核人'];
            $out = [];
            foreach ($rows as $row) {
                $out[] = [
                    (string) $row['number'],
                    (string) ($row['display_name'] ?? ''),
                    (string) ($row['email'] ?? ''),
                    number_format((float) $row['amount'], 2, '.', ''),
                    (string) ($row['method'] ?? ''),
                    ['pending' => '待确认', 'paid' => '已到账', 'cancelled' => '已取消'][$row['status']] ?? (string) $row['status'],
                    (string) ($row['note'] ?? ''),
                    (string) $row['created_at'],
                    (string) ($row['paid_at'] ?? ''),
                    (string) ($row['admin_name'] ?? ''),
                ];
            }
            return ['headers' => $headers, 'rows' => $out];
        }
        if ('refunds' === $type) {
            $rows = $this->refundQuery($f)->field('r.*, u.display_name, u.email, s.display_name AS admin_name')->order('r.id', 'desc')->limit(50000)->select()->toArray();
            $headers = ['退款单号', '账单ID', '客户', '邮箱', '金额', '状态', '申请原因', '后台备注', '申请时间', '审核时间', '审核人'];
            $out = [];
            foreach ($rows as $row) {
                $out[] = [
                    (string) $row['number'],
                    (string) ($row['invoice_id'] ?? ''),
                    (string) ($row['display_name'] ?? ''),
                    (string) ($row['email'] ?? ''),
                    number_format((float) $row['amount'], 2, '.', ''),
                    ['pending' => '待审批', 'approved' => '已退款', 'rejected' => '已驳回'][$row['status']] ?? (string) $row['status'],
                    (string) ($row['reason'] ?? ''),
                    (string) ($row['admin_note'] ?? ''),
                    (string) $row['created_at'],
                    (string) ($row['reviewed_at'] ?? ''),
                    (string) ($row['admin_name'] ?? ''),
                ];
            }
            return ['headers' => $headers, 'rows' => $out];
        }

        $rows = $this->serviceQuery($f)->field('s.*, u.display_name AS customer_name, u.email AS customer_email')->order('s.id', 'desc')->limit(50000)->select()->toArray();
        $headers = ['服务ID', '服务名称', '客户', '邮箱', '状态', '周期', '金额', '到期时间', '创建时间', '自动续费', '上游ID', '备注'];
        $out = [];
        foreach ($rows as $row) {
            $out[] = [
                (string) $row['id'],
                (string) $row['name'],
                (string) ($row['customer_name'] ?? ''),
                (string) ($row['customer_email'] ?? ''),
                status_label((string) $row['status']),
                cycle_name((string) $row['cycle']),
                number_format((float) $row['amount'], 2, '.', ''),
                (string) ($row['due_at'] ?? ''),
                (string) $row['created_at'],
                (int) $row['auto_renew'] === 1 ? '是' : '否',
                (string) ($row['upstream_id'] ?? ''),
                (string) ($row['notes'] ?? ''),
            ];
        }
        return ['headers' => $headers, 'rows' => $out];
    }

    private function gatewayLabel(string $gateway): string
    {
        $map = $this->financeGateways();
        return $map[$gateway] ?? ($gateway ?: '—');
    }

    private function itemsSummary(array $items): string
    {
        $parts = [];
        foreach ($items as $item) {
            $name = trim((string) ($item['name'] ?? ''));
            $qty = max(1, (int) ($item['qty'] ?? 1));
            if ('' !== $name) {
                $parts[] = $name . ' × ' . $qty;
            }
        }
        return implode('；', $parts);
    }

    private function itemsCost(array $items): ?float
    {
        $cost = 0.0;
        $has = false;
        foreach ($items as $item) {
            if (array_key_exists('cost_total', $item) && '' !== (string) $item['cost_total']) {
                $cost += (float) $item['cost_total'];
                $has = true;
            } elseif (array_key_exists('cost', $item) && '' !== (string) $item['cost']) {
                $cost += (float) $item['cost'] * max(1, (int) ($item['qty'] ?? 1));
                $has = true;
            }
        }
        return $has ? round($cost, 2) : null;
    }

    public function customers(string $q = '', int $page = 1, int $limit = 20): array
    {
        $query = User::order('id', 'desc');
        if ('' !== trim($q)) {
            $like = '%' . trim($q) . '%';
            $query->where(function ($query) use ($like) {
                $query->where('display_name', 'like', $like)
                    ->whereOr('email', 'like', $like)
                    ->whereOr('phone', 'like', $like);
            });
        }
        $total = (int) (clone $query)->count();
        $limit = max(1, min(100, $limit));
        $pages = max(1, (int) ceil($total / $limit));
        $page = min(max(1, $page), $pages);
        $rows = (clone $query)->page($page, $limit)->select()->toArray();
        return [
            'rows'  => $rows,
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
            'q'     => trim($q),
            'limit' => $limit,
        ];
    }

    /**
     * 服务监控概览。
     *
     * @return array<int,array>
     */
    public function serviceMonitors(): array
    {
        return Db::name('service_monitors')->alias('m')
            ->field('m.*, s.name AS service_name, s.status AS service_status, s.due_at, u.display_name AS customer_name, u.email AS customer_email')
            ->leftJoin('services s', 's.id = m.service_id')
            ->leftJoin('users u', 'u.id = m.user_id')
            ->orderRaw("FIELD(m.enabled,1,0)")
            ->order('m.last_check_at', 'desc')
            ->limit(200)
            ->select()
            ->toArray();
    }

    public function customerDetail(int $uid): array
    {
        $user = User::find($uid);
        if (!$user) {
            throw new \RuntimeException('客户不存在。');
        }
        $row = $user->toArray();
        $services = Service::where('user_id', $uid)->order('id', 'desc')->limit(50)->select()->toArray();
        $orders   = Order::where('user_id', $uid)->order('id', 'desc')->limit(20)->select()->toArray();
        $invoices = Invoice::where('user_id', $uid)->order('id', 'desc')->limit(20)->select()->toArray();
        $tickets  = Ticket::where('user_id', $uid)->order('id', 'desc')->limit(20)->select()->toArray();
        $credits  = Db::name('credits')->where('user_id', $uid)->order('id', 'desc')->limit(20)->select()->toArray();
        $referrer = (int) $row['referrer_id'] > 0 ? User::find((int) $row['referrer_id']) : null;
        return [
            'user'          => $row,
            'referrer'      => $referrer ? $referrer->toArray() : null,
            'services'      => $services,
            'orders'        => $orders,
            'invoices'      => $invoices,
            'tickets'       => $tickets,
            'credits'       => $credits,
            'invitee_count' => User::where('referrer_id', $uid)->count(),
            'commission'    => (float) Db::name('referrals')->where('referrer_id', $uid)->sum('commission'),
            'agreements'    => app(LegalService::class)->userAgreements($uid),
            'reseller_levels' => app(ResellerService::class)->levels(),
        ];
    }

    public function invoiceDetail(int $id): array
    {
        $inv = Invoice::find($id);
        if (!$inv) {
            throw new \RuntimeException('账单不存在。');
        }
        $row = $inv->toArray();
        $row['items'] = json_decode((string) $row['items'], true) ?: [];
        return [
            'invoice'  => $row,
            'user'     => User::find((int) $row['user_id']),
            'order'    => (int) $row['order_id'] > 0 ? Order::find((int) $row['order_id']) : null,
            'service'  => (int) $row['service_id'] > 0 ? Service::find((int) $row['service_id']) : null,
            'refund'   => Refund::where('invoice_id', $id)->order('id', 'desc')->find(),
            'referral' => Db::name('referrals')->where('invoice_id', $id)->find(),
        ];
    }

    public function orderDetail(int $id): array
    {
        $order = Order::find($id);
        if (!$order) {
            throw new \RuntimeException('订单不存在。');
        }
        $row = $order->toArray();
        $row['items'] = json_decode((string) $row['items'], true) ?: [];
        return [
            'order'    => $row,
            'user'     => User::find((int) $row['user_id']),
            'invoices' => Invoice::where('order_id', $id)->order('id', 'desc')->select()->toArray(),
            'services' => Service::where('order_id', $id)->order('id', 'desc')->select()->toArray(),
        ];
    }

    public function products(): array
    {
        return Product::alias('p')
            ->field('p.*, s.name AS supplier_name, g.local_name AS group_name')
            ->leftJoin('suppliers s', 's.id = p.supplier_id')
            ->leftJoin('product_groups g', 'g.id = p.group_id')
            ->order('p.sort', 'asc')
            ->order('p.id', 'asc')
            ->select()
            ->toArray();
    }

    public function realnames(): array
    {
        return $this->realname->all();
    }

    public function activityList(): array
    {
        return [
            'rows'  => $this->activities->adminList(),
            'stats' => $this->activities->stats(),
        ];
    }

    public function activityFind(int $id): ?array
    {
        return $this->activities->find($id);
    }

    public function saveActivity(?int $id, array $data, $coverFile = null): array
    {
        return $this->activities->save($id, $data, $coverFile);
    }

    public function deleteActivity(int $id): bool
    {
        return $this->activities->delete($id);
    }

    public function realnameFind(int $id): ?array
    {
        return $this->realname->findWithUser($id);
    }

    private function rechargeQuery(array $f)
    {
        $query = Recharge::alias('r')
            ->leftJoin('users u', 'u.id = r.user_id')
            ->leftJoin('staff s', 's.id = r.admin_id');
        if ('' !== $f['q']) {
            $like = '%' . $f['q'] . '%';
            $query->where(function ($query) use ($like) {
                $query->where('r.number', 'like', $like)
                    ->whereOr('u.display_name', 'like', $like)
                    ->whereOr('u.email', 'like', $like)
                    ->whereOr('r.note', 'like', $like);
            });
        }
        if ('' !== $f['status']) {
            $query->where('r.status', $f['status']);
        }
        $this->applyDateRange($query, $f, 'r');
        return $query;
    }

    public function recharges(array $input = []): array
    {
        $f = $this->financeFilter($input, 'recharges');
        $query = $this->rechargeQuery($f)->field('r.*, u.display_name, u.email, s.display_name AS admin_name');
        $total = (int) (clone $query)->count();
        $f['page'] = min($f['page'], max(1, (int) ceil($total / $f['limit'])));
        $rows = (clone $query)->orderRaw("FIELD(r.status,'pending','paid','cancelled')")->order('r.id', 'desc')->page($f['page'], $f['limit'])->select()->toArray();
        return $this->financeResult($rows, $total, $f);
    }

    public function confirmRecharge(int $id, array $staff): void
    {
        $row = Recharge::where('id', $id)->where('status', 'pending')->find();
        if (!$row) {
            throw new \RuntimeException('充值单不存在或已处理。');
        }
        $updated = Recharge::where('id', $id)->where('status', 'pending')->update([
            'status'   => 'paid',
            'admin_id' => (int) $staff['id'],
            'paid_at'  => date('Y-m-d H:i:s'),
        ]);
        if (!$updated) {
            throw new \RuntimeException('充值单不存在或已处理。');
        }
        try {
            if (!$this->billing->addCredit((int) $row['user_id'], (float) $row['amount'], 'recharge', '充值单 ' . $row['number'], $id)) {
                throw new \RuntimeException('余额入账失败。');
            }
        } catch (\Throwable $e) {
            Recharge::where('id', $id)->update(['status' => 'pending', 'admin_id' => 0, 'paid_at' => null]);
            throw new \RuntimeException('入账失败:' . $e->getMessage());
        }
        $this->notifications->rechargePaid($row->toArray());
        $this->rbac->log('recharge.confirm', 'recharge', $id, $row['number'] . ' ¥' . $row['amount']);
    }

    public function confirmInvoice(int $id): void
    {
        $inv = $this->billing->getInvoice($id);
        if (!$inv) {
            throw new \RuntimeException('账单不存在。');
        }
        if ('paid' === $inv['status']) {
            throw new \RuntimeException('该账单已支付。');
        }
        $this->billing->payInvoice($id, 'offline');
        $this->rbac->log('invoice.confirm', 'invoice', $id, $inv['number']);
    }

    public function serviceAction(int $id, string $action): void
    {
        $svc = $this->billing->getService($id);
        if (!$svc) {
            throw new \RuntimeException('服务不存在。');
        }
        if ('activate' === $action) {
            Service::where('id', $id)->update(['status' => 'active', 'notes' => '']);
            $this->rbac->log('service.activate', 'service', $id);
            return;
        }
        if ('provision' === $action) {
            $this->provisioning->provision($id);
            $this->rbac->log('service.provision', 'service', $id);
            return;
        }
        $map = ['suspend' => 'suspended', 'unsuspend' => 'active', 'terminate' => 'terminated'];
        if (!isset($map[$action])) {
            throw new \RuntimeException('不支持的服务操作。');
        }
        $sup = $this->provisioning->supplier((int) $svc['supplier_id']);
        if ($sup) {
            try {
                $this->provisioning->action($sup, $svc, $action);
            } catch (\Throwable $e) {
                Service::where('id', $id)->update(['notes' => $action . ' 上游失败:' . $e->getMessage()]);
                throw new \RuntimeException('上游操作失败，本地状态未变更：' . $e->getMessage());
            }
        }
        Service::where('id', $id)->update([
            'status'       => $map[$action],
            'sync_status'  => 'synced',
            'sync_error'   => '',
            'last_sync_at' => date('Y-m-d H:i:s'),
        ]);
        $this->rbac->log('service.' . $action, 'service', $id);
    }

    private function refundQuery(array $f)
    {
        $query = Refund::alias('r')
            ->leftJoin('users u', 'u.id = r.user_id')
            ->leftJoin('staff s', 's.id = r.admin_id');
        if ('' !== $f['q']) {
            $like = '%' . $f['q'] . '%';
            $query->where(function ($query) use ($like) {
                $query->where('r.number', 'like', $like)
                    ->whereOr('u.display_name', 'like', $like)
                    ->whereOr('u.email', 'like', $like)
                    ->whereOr('r.reason', 'like', $like);
            });
        }
        if ('' !== $f['status']) {
            $query->where('r.status', $f['status']);
        }
        $this->applyDateRange($query, $f, 'r');
        return $query;
    }

    public function refunds(array $input = []): array
    {
        $f = $this->financeFilter($input, 'refunds');
        $query = $this->refundQuery($f)->field('r.*, u.display_name, u.email, s.display_name AS admin_name');
        $total = (int) (clone $query)->count();
        $f['page'] = min($f['page'], max(1, (int) ceil($total / $f['limit'])));
        $rows = (clone $query)->orderRaw("FIELD(r.status,'pending','approved','rejected')")->order('r.id', 'desc')->page($f['page'], $f['limit'])->select()->toArray();
        return $this->financeResult($rows, $total, $f);
    }

    public function reviewRefund(int $id, string $decision, string $note, array $staff): void
    {
        $row = Refund::where('id', $id)->where('status', 'pending')->find();
        if (!$row) {
            throw new \RuntimeException('退款申请不存在或已处理。');
        }
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new \RuntimeException('请选择审批结果。');
        }
        if ('approved' === $decision) {
            // 先原子占用待审状态，避免并发审批重复入账。
            $claimed = Refund::where('id', $id)->where('status', 'pending')->update([
                'status'      => 'approved',
                'admin_id'    => (int) $staff['id'],
                'admin_note'  => $note,
                'reviewed_at' => date('Y-m-d H:i:s'),
            ]);
            if (1 !== $claimed) {
                throw new \RuntimeException('退款申请不存在或已处理。');
            }
            if (!$this->billing->addCredit((int) $row['user_id'], (float) $row['amount'], 'refund', '退款单 ' . $row['number'], $id)) {
                Refund::where('id', $id)->where('status', 'approved')->update([
                    'status'      => 'pending',
                    'admin_id'    => 0,
                    'admin_note'  => '',
                    'reviewed_at' => null,
                ]);
                throw new \RuntimeException('余额入账失败。');
            }
            try {
                app(\app\service\ReferralService::class)->reverseForInvoice((int) $row['invoice_id']);
            } catch (\Throwable $e) {
                \think\facade\Log::warning('退款扣回推介佣金失败: refund=' . $id . ' ' . $e->getMessage());
            }
        } else {
            $claimed = Refund::where('id', $id)->where('status', 'pending')->update([
                'status'      => 'rejected',
                'admin_id'    => (int) $staff['id'],
                'admin_note'  => $note,
                'reviewed_at' => date('Y-m-d H:i:s'),
            ]);
            if (1 !== $claimed) {
                throw new \RuntimeException('退款申请不存在或已处理。');
            }
        }
        $this->notifications->refundResult($row->toArray(), $decision, $note);
        $this->rbac->log('refund.' . $decision, 'refund', $id, (string) $row['number']);
    }

    public function adjustBalance(int $uid, float $amount, string $reason): void
    {
        if (0.0 === $amount || abs($amount) > 100000) {
            throw new \RuntimeException('调整金额需在 -100000 到 100000 之间且不能为 0。');
        }
        if ('' === trim($reason)) {
            throw new \RuntimeException('请填写调整原因。');
        }
        $name = (string) User::where('id', $uid)->value('display_name');
        if ('' === $name) {
            throw new \RuntimeException('客户不存在。');
        }
        if (!$this->billing->addCredit($uid, $amount, 'adjust', $reason)) {
            throw new \RuntimeException('余额不足或写入失败。');
        }
        $this->rbac->log('balance.adjust', 'user', $uid, ($amount > 0 ? '+' : '') . $amount . ' ' . $reason);
    }

    public function mailSettings(): array
    {
        return [
            'settings'   => $this->settings->mailSettings(),
            'configured' => $this->mail->isConfigured(),
        ];
    }

    public function saveMailSettings(array $input): array
    {
        $enabled = !empty($input['mail_enabled']) ? '1' : '0';
        $debug   = !empty($input['mail_debug']) ? '1' : '0';
        $host    = trim((string) ($input['mail_host'] ?? ''));
        $port    = (int) ($input['mail_port'] ?? 465);
        $secure  = (string) ($input['mail_secure'] ?? 'ssl');
        $user    = trim((string) ($input['mail_user'] ?? ''));
        $from    = trim((string) ($input['mail_from'] ?? ''));
        $name    = trim((string) ($input['mail_from_name'] ?? ''));
        $subject = trim((string) ($input['mail_code_subject'] ?? ''));
        $body    = (string) ($input['mail_code_body'] ?? '');
        $pass    = (string) ($input['mail_pass'] ?? '');
        $notify  = trim((string) ($input['notify_email'] ?? ''));

        if ('1' === $enabled && '' === $host) {
            return ['ok' => false, 'error' => '启用邮件发送前请填写 SMTP 主机。'];
        }
        if ('' !== $from && !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => '发件人邮箱格式不正确。'];
        }
        if ($port < 1 || $port > 65535) {
            $port = 465;
        }
        if (!in_array($secure, ['ssl', 'tls', 'none'], true)) {
            $secure = 'ssl';
        }
        if ('' !== $notify && !filter_var($notify, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => '客服通知邮箱格式不正确。'];
        }

        foreach ([
            'mail_enabled' => $enabled,
            'mail_debug' => $debug,
            'mail_host' => $host,
            'mail_port' => (string) $port,
            'mail_secure' => $secure,
            'mail_user' => $user,
            'mail_from' => $from,
            'mail_from_name' => $name,
            'mail_code_subject' => $subject,
            'mail_code_body' => $body,
            'notify_email' => $notify,
        ] as $key => $value) {
            $this->settings->set($key, $value);
        }
        if ('' !== $pass) {
            $this->settings->set('mail_pass', $this->crypto->encrypt($pass));
        }
        $this->rbac->log('settings.mail.save', 'settings', 0);
        return ['ok' => true];
    }

    public function realnameSettings(): array
    {
        return $this->baidu->settings();
    }

    public function saveRealnameSettings(array $data): void
    {
        $this->baidu->save($data);
        $this->rbac->log('settings.realname.save', 'settings', 0);
    }

    /**
     * 诊断百度实名接口：鉴权 + 两个核验接口的权限。
     *
     * @return array{ok:bool,message:string,rows:array}
     */
    public function testBaiduRealname(): array
    {
        if ('' === (string) ($this->baidu->settings()['baidu']['ak'] ?? '')) {
            return ['ok' => false, 'message' => '请先填写并保存 API Key / Secret Key。', 'rows' => []];
        }
        $rows = $this->baidu->probe();
        $ok   = true;
        $tips = [];
        foreach ($rows as $row) {
            if ('ok' !== $row['status']) {
                $ok = false;
            }
            if ('denied' === $row['status']) {
                $tips[] = $row['name'] . ' 未开通';
            }
        }

        $message = $ok
            ? '诊断完成：鉴权正常，人脸实名认证 V3 可用。'
            : ('诊断完成：' . implode('；', $tips ?: ['接口异常']) . '。请在百度智能云控制台 → 人脸识别 → 应用列表 → 编辑，勾选该接口后重试。');

        return ['ok' => $ok, 'message' => $message, 'rows' => $rows];
    }

    public function sendTestMail(string $to): array
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => '测试收件邮箱格式不正确。'];
        }
        if ('1' === $this->settings->mailSetting('mail_debug', '0')) {
            $this->mail->debugLog($to, 'test', '');
            return ['ok' => true, 'message' => '调试模式:测试邮件已写入 storage/mail-debug.log,未实际发送。'];
        }
        try {
            [$subject, $html] = $this->mail->codeTemplate('login', '123456', 10);
            $this->mail->send($to, '【测试】' . $subject, $html);
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
        $this->rbac->log('settings.mail.test', 'settings', 0, 'to=' . $to);
        return ['ok' => true, 'message' => '测试邮件已发送,请检查收件箱。'];
    }

    // -----------------------------------------------------------------------
    // 短信与手机号登录
    // -----------------------------------------------------------------------

    public function smsSettings(): array
    {
        $keys = [
            'sms_enabled', 'sms_provider', 'sms_ak', 'sms_sk', 'sms_sign',
            'sms_template_code', 'sms_template_param', 'sms_http_url', 'sms_http_method',
            'sms_cl_account', 'sms_cl_url', 'sms_cl_template',
            'sms_debug', 'sms_notify_template', 'sms_notify_template_code', 'phone_login_enabled', 'phone_register_enabled',
        ];
        $rows = [];
        foreach ($keys as $key) {
            $rows[$key] = $this->settings->get($key, '');
        }
        $rows['sms_sk_set'] = '' !== $this->crypto->decrypt($this->settings->get('sms_sk', ''));
        $rows['sms_cl_password_set'] = '' !== $this->crypto->decrypt($this->settings->get('sms_cl_password', ''));
        return [
            'settings'   => $rows,
            'configured' => app(SmsService::class)->isConfigured(),
        ];
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function saveSmsSettings(array $input): array
    {
        $enabled  = !empty($input['sms_enabled']) ? '1' : '0';
        $debug    = !empty($input['sms_debug']) ? '1' : '0';
        $provider = strtolower(trim((string) ($input['sms_provider'] ?? 'debug')));
        if (!in_array($provider, ['aliyun', 'chuanglan', 'http', 'debug'], true)) {
            $provider = 'debug';
        }
        $ak       = trim((string) ($input['sms_ak'] ?? ''));
        $sign     = trim((string) ($input['sms_sign'] ?? ''));
        $template = trim((string) ($input['sms_template_code'] ?? ''));
        $param    = trim((string) ($input['sms_template_param'] ?? ''));
        $url      = trim((string) ($input['sms_http_url'] ?? ''));
        $method   = strtoupper(trim((string) ($input['sms_http_method'] ?? 'POST'))) === 'GET' ? 'GET' : 'POST';
        $sk       = trim((string) ($input['sms_sk'] ?? ''));

        if ('' !== $param && null === json_decode($param, true)) {
            return ['ok' => false, 'error' => '模板参数必须是 JSON，例如 {"code":"{code}"}。'];
        }
        if ('' !== $url && !filter_var($url, FILTER_VALIDATE_URL)) {
            return ['ok' => false, 'error' => '短信网关地址格式不正确。'];
        }
        if ('1' === $enabled && 'aliyun' === $provider && ('' === $ak || '' === $sign || '' === $template)) {
            return ['ok' => false, 'error' => '阿里云短信需要填写 AccessKey、签名和模板 Code。'];
        }
        if ('1' === $enabled && 'aliyun' === $provider && '' === $sk && !$this->smsSettings()['settings']['sms_sk_set']) {
            return ['ok' => false, 'error' => '请填写阿里云 SecretKey。'];
        }
        if ('1' === $enabled && 'http' === $provider && '' === $url) {
            return ['ok' => false, 'error' => 'HTTP 网关模式需要填写网关地址。'];
        }

        $clAccount  = trim((string) ($input['sms_cl_account'] ?? ''));
        $clPassword = trim((string) ($input['sms_cl_password'] ?? ''));
        $clUrl      = trim((string) ($input['sms_cl_url'] ?? ''));
        $clTemplate = trim((string) ($input['sms_cl_template'] ?? ''));
        if ('' !== $clUrl && !filter_var($clUrl, FILTER_VALIDATE_URL)) {
            return ['ok' => false, 'error' => '创蓝短信接口地址格式不正确。'];
        }
        if ('1' === $enabled && 'chuanglan' === $provider) {
            if ('' === $clAccount) {
                return ['ok' => false, 'error' => '创蓝云智需要填写账号。'];
            }
            $hasClPass = '' !== $this->crypto->decrypt($this->settings->get('sms_cl_password', ''));
            if ('' === $clPassword && !$hasClPass) {
                return ['ok' => false, 'error' => '创蓝云智需要填写密码。'];
            }
            if ('' === $sign) {
                return ['ok' => false, 'error' => '创蓝云智短信内容必须带签名，请填写短信签名。'];
            }
            if ('' === $clTemplate) {
                return ['ok' => false, 'error' => '请填写创蓝短信模板，例如：【{sign}】您的验证码是{code}。'];
            }
        }

        foreach ([
            'sms_enabled'           => $enabled,
            'sms_provider'          => $provider,
            'sms_ak'                => $ak,
            'sms_sign'              => $sign,
            'sms_template_code'     => $template,
            'sms_template_param'    => '' !== $param ? $param : '{"code":"{code}"}',
            'sms_http_url'          => $url,
            'sms_http_method'       => $method,
            'sms_cl_account'        => $clAccount,
            'sms_cl_url'            => $clUrl,
            'sms_cl_template'       => $clTemplate,
            'sms_debug'             => $debug,
            'sms_notify_template'   => mb_substr(trim((string) ($input['sms_notify_template'] ?? '【{sign}】{content}')), 0, 200),
            'sms_notify_template_code' => mb_substr(trim((string) ($input['sms_notify_template_code'] ?? '')), 0, 60),
        ] as $key => $value) {
            $this->settings->set($key, $value);
        }
        if ('' !== $sk) {
            $this->settings->set('sms_sk', $this->crypto->encrypt($sk));
        }
        if ('' !== $clPassword) {
            $this->settings->set('sms_cl_password', $this->crypto->encrypt($clPassword));
        }

        // 与接口插件状态保持一致：启用时安装/启用当前通道，关闭时停用所有短信插件。
        $plugins = app(PluginService::class);
        if ('1' === $enabled) {
            $row = $plugins->find('sms', $provider);
            if (!$row) {
                $plugins->install('sms', $provider);
            } elseif (1 !== (int) $row['status']) {
                $plugins->toggle('sms', $provider);
            }
        } else {
            foreach ($plugins->enabledCodes('sms') as $code) {
                $plugins->toggle('sms', $code);
            }
        }

        $this->rbac->log('settings.sms.save', 'settings', 0);
        return ['ok' => true];
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public function sendTestSms(string $phone): array
    {
        $res = app(SmsService::class)->sendCode($phone, 'bind');
        $this->rbac->log('settings.sms.test', 'settings', 0, 'phone=' . $phone);
        return [
            'ok'      => (bool) $res['ok'],
            'message' => (string) $res['message'] . (!empty($res['debug_code']) ? '（验证码 ' . $res['debug_code'] . '）' : ''),
        ];
    }

    // -----------------------------------------------------------------------
    // 微信登录
    // -----------------------------------------------------------------------

    public function authSettings(): array
    {
        $defaults = [
            'auth_theme'             => 'farm',
            'email_login_enabled'    => '1',
            'email_register_enabled' => '1',
            'phone_login_enabled'    => '0',
            'phone_register_enabled' => '0',
            'wechat_enabled'         => '0',
            'wechat_auto_register'   => '0',
        ];
        $rows = [];
        foreach ($defaults as $key => $default) {
            $rows[$key] = $this->settings->get($key, $default);
        }

        return [
            'settings'         => $rows,
            'mail_configured'  => $this->mail->isConfigured(),
            'sms_configured'   => app(SmsService::class)->isConfigured(),
            'wechat_configured'=> app(WechatService::class)->isConfigured(),
            'realname_enabled' => !empty($this->baidu->settings()['enabled']),
        ];
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function saveAuthSettings(array $input): array
    {
        $wechatEnabled   = !empty($input['wechat_enabled']);
        $wechatWasEnabled = '1' === $this->settings->get('wechat_enabled', '0');
        if ($wechatEnabled && !$wechatWasEnabled && !app(WechatService::class)->isConfigured()) {
            return ['ok' => false, 'error' => '启用微信登录前，请先在「微信登录」中填写 AppID 与 AppSecret。'];
        }

        foreach ([
            'auth_theme'             => in_array((string) ($input['auth_theme'] ?? ''), ['farm', 'brand'], true) ? (string) $input['auth_theme'] : 'farm',
            'email_login_enabled'    => !empty($input['email_login_enabled']) ? '1' : '0',
            'email_register_enabled' => !empty($input['email_register_enabled']) ? '1' : '0',
            'phone_login_enabled'    => !empty($input['phone_login_enabled']) ? '1' : '0',
            'phone_register_enabled' => !empty($input['phone_register_enabled']) ? '1' : '0',
            'wechat_enabled'         => $wechatEnabled ? '1' : '0',
            'wechat_auto_register'   => !empty($input['wechat_auto_register']) ? '1' : '0',
        ] as $key => $value) {
            $this->settings->set($key, $value);
        }

        $this->rbac->log('settings.auth.save', 'settings', 0);
        return ['ok' => true];
    }

    public function lifecycleSettings(): array
    {
        $now = time();
        $maxDays = 0;
        foreach (explode(',', (string) $this->settings->get('service_remind_days', '7,3,1')) as $part) {
            $maxDays = max($maxDays, (int) trim($part));
        }
        return [
            'settings' => [
                'service_lifecycle_enabled' => $this->settings->get('service_lifecycle_enabled', '0'),
                'service_auto_suspend'      => $this->settings->get('service_auto_suspend', '1'),
                'service_auto_terminate'    => $this->settings->get('service_auto_terminate', '1'),
                'service_remind_mail'       => $this->settings->get('service_remind_mail', '1'),
                'service_remind_sms'        => $this->settings->get('service_remind_sms', '0'),
                'service_remind_days'       => $this->settings->get('service_remind_days', '7,3,1'),
                'service_suspend_days'      => $this->settings->get('service_suspend_days', '3'),
                'service_terminate_days'    => $this->settings->get('service_terminate_days', '7'),
                'invoice_expire_enabled'    => $this->settings->get('invoice_expire_enabled', '0'),
                'invoice_expire_hours'      => $this->settings->get('invoice_expire_hours', '72'),
            ],
            'stats' => [
                'expiring'  => (int) \app\model\Service::where('status', 'active')->where('due_at', '<>', null)->where('due_at', '>=', date('Y-m-d H:i:s', $now))->where('due_at', '<=', date('Y-m-d H:i:s', $now + $maxDays * 86400))->count(),
                'overdue'   => (int) \app\model\Service::where('status', 'active')->where('due_at', '<>', null)->where('due_at', '<', date('Y-m-d H:i:s', $now))->count(),
                'suspended' => (int) \app\model\Service::where('status', 'suspended')->count(),
                'terminated'=> (int) \app\model\Service::where('status', 'terminated')->count(),
            ],
        ];
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function saveLifecycleSettings(array $input): array
    {
        $days = [];
        foreach (explode(',', (string) ($input['service_remind_days'] ?? '')) as $part) {
            $n = (int) trim($part);
            if ($n > 0 && $n <= 365 && !in_array($n, $days, true)) {
                $days[] = $n;
            }
        }
        sort($days);
        if (!$days) {
            return ['ok' => false, 'error' => '请至少填写一个到期提醒天数。'];
        }
        $suspend = max(0, min(365, (int) ($input['service_suspend_days'] ?? 3)));
        $terminate = max(0, min(365, (int) ($input['service_terminate_days'] ?? 7)));

        foreach ([
            'service_lifecycle_enabled' => !empty($input['service_lifecycle_enabled']) ? '1' : '0',
            'service_auto_suspend'      => !empty($input['service_auto_suspend']) ? '1' : '0',
            'service_auto_terminate'    => !empty($input['service_auto_terminate']) ? '1' : '0',
            'service_remind_mail'       => !empty($input['service_remind_mail']) ? '1' : '0',
            'service_remind_sms'        => !empty($input['service_remind_sms']) ? '1' : '0',
            'service_remind_days'       => implode(',', $days),
            'service_suspend_days'      => (string) $suspend,
            'service_terminate_days'    => (string) $terminate,
            'invoice_expire_enabled'    => !empty($input['invoice_expire_enabled']) ? '1' : '0',
            'invoice_expire_hours'      => (string) max(1, min(720, (int) ($input['invoice_expire_hours'] ?? 72))),
        ] as $key => $value) {
            $this->settings->set($key, $value);
        }
        $this->rbac->log('settings.lifecycle.save', 'settings', 0);
        return ['ok' => true];
    }

    public function referralSettings(): array
    {
        return [
            'settings' => [
                'referral_enabled' => $this->settings->get('referral_enabled', '0'),
                'referral_rate'    => $this->settings->get('referral_rate', '5.00'),
                'referral_note'    => $this->settings->get('referral_note', '邀请好友注册并消费，即可获得订单金额一定比例的余额奖励。'),
                'referral_hold_days' => $this->settings->get('referral_hold_days', '7'),
                'referral_withdraw_enabled' => $this->settings->get('referral_withdraw_enabled', '0'),
                'referral_min_withdraw' => $this->settings->get('referral_min_withdraw', '10'),
            ],
        ];
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function saveReferralSettings(array $input): array
    {
        $enabled = !empty($input['referral_enabled']) ? '1' : '0';
        $rate    = (float) ($input['referral_rate'] ?? 0);
        if ($rate < 0 || $rate > 100) {
            return ['ok' => false, 'error' => '佣金比例需在 0-100 之间。'];
        }
        $note = trim((string) ($input['referral_note'] ?? ''));
        if (mb_strlen($note) > 500) {
            $note = mb_substr($note, 0, 500);
        }
        $hold = max(0, min(365, (int) ($input['referral_hold_days'] ?? 7)));
        foreach ([
            'referral_enabled' => $enabled,
            'referral_rate'    => number_format($rate, 2, '.', ''),
            'referral_note'    => $note,
            'referral_hold_days' => (string) $hold,
            'referral_withdraw_enabled' => !empty($input['referral_withdraw_enabled']) ? '1' : '0',
            'referral_min_withdraw' => (string) max(1, min(100000, (float) ($input['referral_min_withdraw'] ?? 10))),
        ] as $key => $value) {
            $this->settings->set($key, $value);
        }
        $this->rbac->log('settings.referral.save', 'settings', 0);
        return ['ok' => true];
    }

    public function wechatSettings(): array
    {
        $keys = [
            'wechat_enabled', 'wechat_mode', 'wechat_mp_appid', 'wechat_mp_scope',
            'wechat_open_appid', 'wechat_auto_register',
        ];
        $rows = [];
        foreach ($keys as $key) {
            $rows[$key] = $this->settings->get($key, '');
        }
        $rows['wechat_mp_secret_set']   = '' !== $this->crypto->decrypt($this->settings->get('wechat_mp_secret', ''));
        $rows['wechat_open_secret_set'] = '' !== $this->crypto->decrypt($this->settings->get('wechat_open_secret', ''));
        return [
            'settings'     => $rows,
            'configured'   => app(WechatService::class)->isConfigured(),
            'callback_url' => app(WechatService::class)->callbackUrl(),
        ];
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function saveWechatSettings(array $input): array
    {
        $enabled = !empty($input['wechat_enabled']) ? '1' : '0';
        $mode    = strtolower(trim((string) ($input['wechat_mode'] ?? 'mp')));
        if (!in_array($mode, ['mp', 'open'], true)) {
            $mode = 'mp';
        }
        $mpAppid  = trim((string) ($input['wechat_mp_appid'] ?? ''));
        $mpSecret = trim((string) ($input['wechat_mp_secret'] ?? ''));
        $mpScope  = trim((string) ($input['wechat_mp_scope'] ?? 'snsapi_userinfo'));
        if (!in_array($mpScope, ['snsapi_base', 'snsapi_userinfo'], true)) {
            $mpScope = 'snsapi_userinfo';
        }
        $openAppid  = trim((string) ($input['wechat_open_appid'] ?? ''));
        $openSecret = trim((string) ($input['wechat_open_secret'] ?? ''));

        $mpSet   = '' !== $this->crypto->decrypt($this->settings->get('wechat_mp_secret', ''));
        $openSet = '' !== $this->crypto->decrypt($this->settings->get('wechat_open_secret', ''));

        if ('1' === $enabled) {
            if ('mp' === $mode) {
                if ('' === $mpAppid) {
                    return ['ok' => false, 'error' => '公众号登录需要填写 AppID。'];
                }
                if ('' === $mpSecret && !$mpSet) {
                    return ['ok' => false, 'error' => '公众号登录需要填写 AppSecret。'];
                }
            } else {
                if ('' === $openAppid) {
                    return ['ok' => false, 'error' => '扫码登录需要填写开放平台网站应用 AppID。'];
                }
                if ('' === $openSecret && !$openSet) {
                    return ['ok' => false, 'error' => '扫码登录需要填写开放平台网站应用 AppSecret。'];
                }
            }
        }

        foreach ([
            'wechat_enabled'       => $enabled,
            'wechat_mode'          => $mode,
            'wechat_mp_appid'      => $mpAppid,
            'wechat_mp_scope'      => $mpScope,
            'wechat_open_appid'    => $openAppid,
            'wechat_auto_register' => !empty($input['wechat_auto_register']) ? '1' : '0',
        ] as $key => $value) {
            $this->settings->set($key, $value);
        }
        if ('' !== $mpSecret) {
            $this->settings->set('wechat_mp_secret', $this->crypto->encrypt($mpSecret));
        }
        if ('' !== $openSecret) {
            $this->settings->set('wechat_open_secret', $this->crypto->encrypt($openSecret));
        }
        $this->rbac->log('settings.wechat.save', 'settings', 0);
        return ['ok' => true];
    }

    // -----------------------------------------------------------------------
    // 上游供应商 / 商品分组 / 商品定价
    // -----------------------------------------------------------------------

    public function suppliers(): array
    {
        $rows = Supplier::order('id', 'asc')->select()->toArray();
        $productCounts = Db::name('products')->field('supplier_id, COUNT(*) AS total, SUM(enabled) AS online')->group('supplier_id')->select()->toArray();
        $countMap = [];
        foreach ($productCounts as $c) {
            $countMap[(int) $c['supplier_id']] = $c;
        }
        $groupCounts = Db::name('product_groups')->field('supplier_id, COUNT(*) AS total')->group('supplier_id')->select()->toArray();
        $groupMap = [];
        foreach ($groupCounts as $c) {
            $groupMap[(int) $c['supplier_id']] = (int) $c['total'];
        }
        foreach ($rows as &$row) {
            $row['product_total'] = (int) ($countMap[(int) $row['id']]['total'] ?? 0);
            $row['product_online'] = (int) ($countMap[(int) $row['id']]['online'] ?? 0);
            $row['group_total'] = $groupMap[(int) $row['id']] ?? 0;
            $row['type_label'] = $this->supplierTypeLabel((string) $row['type']);
            $row['credential_set'] = '' !== (string) $row['api_key'];
            $healthAt = (string) ($row['health_at'] ?? '');
            if ('' !== $healthAt) {
                $row['health'] = [
                    'ok'  => 1 === (int) ($row['health_ok'] ?? 0),
                    'msg' => (string) ($row['health_msg'] ?? ''),
                    'at'  => $healthAt,
                ];
            } else {
                $cached = \think\facade\Cache::get('supplier_health_' . (int) $row['id']);
                $row['health'] = is_array($cached) ? $cached : null;
            }
        }
        return $rows;
    }

    public function supplierTypeLabel(string $type): string
    {
        $type = strtolower($type);
        if (in_array($type, ['cloud', 'mofangcloud', 'mofang_cloud', 'idcsmart_cloud'], true)) {
            return '智简魔方云';
        }
        if (in_array($type, ['v10', 'idcsmart_v10'], true)) {
            return '智简魔方 V10';
        }
        return '魔方财务';
    }

    public function supplier(int $id): ?array
    {
        $row = Supplier::find($id);
        if (!$row) {
            return null;
        }
        $data = $row->toArray();
        $data['type_label'] = $this->supplierTypeLabel((string) $data['type']);
        return $data;
    }

    public function saveSupplier(?int $id, array $data): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        $api  = trim((string) ($data['api'] ?? ''));
        if ('' === $name) {
            throw new \RuntimeException('请填写供应商名称');
        }
        if ('' === $api) {
            throw new \RuntimeException('请填写上游站点地址');
        }
        $api = rtrim($api, '/');
        $payload = [
            'name'              => $name,
            'type'              => in_array((string) ($data['type'] ?? ''), ['v10', 'finance', 'cloud'], true) ? (string) $data['type'] : 'finance',
            'api'               => $api,
            'login_url'         => trim((string) ($data['login_url'] ?? '')),
            'api_user'          => trim((string) ($data['api_user'] ?? '')),
            'currency'          => strtoupper(trim((string) ($data['currency'] ?? 'CNY'))) ?: 'CNY',
            'rate'              => number_format((float) ($data['rate'] ?? 1), 4, '.', ''),
            'price_basis'       => 'standard' === ($data['price_basis'] ?? '') ? 'standard' : 'agent',
            'enabled'           => !empty($data['enabled']) ? 1 : 0,
            'auto_provision'    => !empty($data['auto_provision']) ? 1 : 0,
            'sync_groups'       => !empty($data['sync_groups']) ? 1 : 0,
            'markup_type'       => 'fixed' === ($data['markup_type'] ?? '') ? 'fixed' : 'percent',
            'markup_value'      => number_format((float) ($data['markup_value'] ?? 0), 2, '.', ''),
            'renew_markup_type' => 'fixed' === ($data['renew_markup_type'] ?? '') ? 'fixed' : 'percent',
            'renew_markup_value'=> number_format((float) ($data['renew_markup_value'] ?? 0), 2, '.', ''),
            'remark'            => mb_substr(trim((string) ($data['remark'] ?? '')), 0, 255),
        ];
        $key = trim((string) ($data['api_key'] ?? ''));
        if ('' !== $key) {
            $payload['api_key'] = $key;
        }
        if ($id) {
            $exists = Supplier::find($id);
            if (!$exists) {
                throw new \RuntimeException('供应商不存在');
            }
            Supplier::where('id', $id)->update($payload);
            $this->rbac->log('supplier.update', 'supplier', $id);
            return $id;
        }
        if ('' === $key) {
            throw new \RuntimeException('请填写 API 密钥');
        }
        $payload['api_key']    = $key;
        $payload['group_names']= '';
        $payload['created_at'] = date('Y-m-d H:i:s');
        $created = Supplier::create($payload);
        $this->rbac->log('supplier.create', 'supplier', (int) $created->id);
        return (int) $created->id;
    }

    public function toggleSupplier(int $id): void
    {
        $row = Supplier::find($id);
        if (!$row) {
            throw new \RuntimeException('供应商不存在');
        }
        Supplier::where('id', $id)->update(['enabled' => (int) $row['enabled'] === 1 ? 0 : 1]);
        $this->rbac->log('supplier.toggle', 'supplier', $id);
    }

    /**
     * 供应商详情：分组、商品。
     */
    public function supplierDetail(int $id, array $filters = []): array
    {
        $supplier = $this->supplier($id);
        if (!$supplier) {
            throw new \RuntimeException('供应商不存在');
        }
        $groups = $this->sync->groupsWithCounts($id);

        $query = Product::alias('p')
            ->field('p.*, g.local_name AS group_name')
            ->leftJoin('product_groups g', 'g.id = p.group_id')
            ->where('p.supplier_id', $id);
        $q = trim((string) ($filters['q'] ?? ''));
        if ('' !== $q) {
            $query->where('p.name', 'like', '%' . $q . '%');
        }
        $groupId = (int) ($filters['group_id'] ?? 0);
        if ($groupId > 0) {
            $query->where('p.group_id', $groupId);
        }
        $state = (string) ($filters['state'] ?? '');
        if ('online' === $state) {
            $query->where('p.enabled', 1);
        } elseif ('offline' === $state) {
            $query->where('p.enabled', 0);
        }
        $page   = max(1, (int) ($filters['page'] ?? 1));
        $limit  = 30;
        $total  = (clone $query)->count();
        $rows   = $query->order('p.id', 'desc')->limit(($page - 1) * $limit, $limit)->select()->toArray();
        foreach ($rows as &$row) {
            $row['markup_label'] = $this->markupLabel($row);
        }
        return [
            'supplier' => $supplier,
            'groups'   => $groups,
            'products' => $rows,
            'total'    => $total,
            'page'     => $page,
            'limit'    => $limit,
            'filters'  => $filters,
        ];
    }

    private function markupLabel(array $product): string
    {
        $type  = (string) ($product['markup_type'] ?? '');
        $value = (float) ($product['markup_value'] ?? 0);
        if ('' === $type) {
            return '继承供应商';
        }
        return app(MarkupService::class)->describe($type, $value);
    }

    public function syncProducts(array $supplier, array $options = []): array
    {
        $res = $this->sync->syncSupplier($supplier, $options);
        $this->rbac->log('supplier.sync', 'supplier', (int) $supplier['id'], json_encode($res, JSON_UNESCAPED_UNICODE));
        return $res;
    }

    public function saveGroup(?int $id, array $data): array
    {
        if ($id) {
            return $this->sync->updateGroup($id, $data);
        }
        return $this->sync->createCustomGroup($data);
    }

    public function deleteGroup(int $id, bool $force = false): void
    {
        $this->sync->deleteGroup($id, $force);
        $this->rbac->log('product.group.delete', 'product_group', $id);
    }

    public function updateProduct(int $id, array $data): array
    {
        $res = $this->sync->updateProduct($id, $data);
        $this->rbac->log('product.update', 'product', $id);
        return $res;
    }

    /**
     * 删除商品。已有服务在用的商品不允许删除，避免服务详情找不到商品。
     *
     * @param array<int,int> $ids
     * @return array{deleted:int,blocked:array<int,string>}
     */
    public function deleteProducts(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return ['deleted' => 0, 'blocked' => []];
        }

        $used = \app\model\Service::whereIn('product_id', $ids)
            ->field('product_id, COUNT(*) AS n')
            ->group('product_id')
            ->select()
            ->toArray();
        $usedMap = [];
        foreach ($used as $row) {
            $usedMap[(int) $row['product_id']] = (int) $row['n'];
        }

        $blocked = [];
        $removable = [];
        foreach ($ids as $id) {
            if (isset($usedMap[$id])) {
                $blocked[$id] = '该商品下还有 ' . $usedMap[$id] . ' 个已售服务';
            } else {
                $removable[] = $id;
            }
        }

        if ($removable) {
            \app\model\Product::whereIn('id', $removable)->delete();
            $this->rbac->log('product.delete', 'product', 0, 'ids=' . implode(',', $removable));
        }

        return ['deleted' => count($removable), 'blocked' => $blocked];
    }

    public function batchProducts(array $ids, array $data): int
    {
        $count = $this->sync->batch($ids, $data);
        $this->rbac->log('product.batch', 'product', 0, 'count=' . $count);
        return $count;
    }

    public function recalcSupplier(int $id): int
    {
        $count = $this->sync->recalcSupplier($id);
        $this->rbac->log('supplier.recalc', 'supplier', $id, 'count=' . $count);
        return $count;
    }

    public function pagination(int $total, int $page, int $limit, string $baseUrl, array $query = []): string
    {
        $pages = (int) ceil($total / max(1, $limit));
        if ($pages <= 1) {
            return '';
        }
        $html = '<nav class="mt-3"><ul class="pagination pagination-sm justify-content-end mb-0">';
        for ($i = 1; $i <= $pages; $i++) {
            if ($pages > 9 && $i > 2 && $i < $pages - 1 && abs($i - $page) > 1) {
                if (3 === $i || $pages - 2 === $i) {
                    $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
                }
                continue;
            }
            $link   = $baseUrl . '?' . http_build_query(array_merge($query, ['page' => $i]));
            $active = $i === $page ? ' active' : '';
            $html  .= '<li class="page-item' . $active . '"><a class="page-link" href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">' . $i . '</a></li>';
        }
        return $html . '</ul></nav>';
    }
}
