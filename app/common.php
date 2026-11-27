<?php
/**
 * 应用公共函数。
 *
 * 这里只保留视图与控制器共用的轻量助手；
 * 业务规则一律放在 app/service 下。
 */

use app\service\AccountService;
use app\service\AuthService;
use app\service\BillingService;
use app\service\CatalogService;
use app\service\MailService;
use app\service\NotificationService;
use app\service\RbacService;
use app\service\RealnameService;
use app\service\SettingService;
use app\service\TicketService;
use app\service\ViewService;

if (!function_exists('fubi_service')) {
    /**
     * 按类名复用服务实例。
     */
    function fubi_service(string $class)
    {
        static $instances = [];
        return $instances[$class] ??= app($class);
    }
}

if (!function_exists('cfg')) {
    function cfg(string $path, $default = null)
    {
        return config('fubi.' . $path, $default);
    }
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('base_url')) {
    function base_url(): string
    {
        try {
            $domain = request()->domain();
            if ('' !== (string) $domain) {
                return rtrim((string) $domain, '/');
            }
        } catch (\Throwable $e) {
            // CLI 或尚未初始化请求时回退。
        }
        return 'http://localhost';
    }
}

if (!function_exists('fubi_url')) {
    function fubi_url(string $path = ''): string
    {
        return rtrim(base_url(), '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('link_url')) {
    function link_url(?string $path): string
    {
        $path = trim((string) $path);
        if ('' === $path) {
            return fubi_url();
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        if ('#' === $path[0]) {
            return fubi_url() . $path;
        }
        return fubi_url(ltrim($path, '/'));
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return fubi_url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('asset_v')) {
    function asset_v(string $path): string
    {
        $file = root_path() . 'public/assets/' . ltrim($path, '/');
        $url  = asset($path);
        if (is_file($file)) {
            $url .= '?v=' . filemtime($file);
        }
        return $url;
    }
}

if (!function_exists('admin_asset')) {
    function admin_asset(string $path): string
    {
        return asset_v($path);
    }
}

if (!function_exists('setting')) {
    function setting(string $key, string $default = ''): string
    {
        return fubi_service(SettingService::class)->get($key, $default);
    }
}

if (!function_exists('money')) {
    function money($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}

if (!function_exists('cycles')) {
    function cycles(): array
    {
        return fubi_service(BillingService::class)->cycles();
    }
}

if (!function_exists('cycle_months')) {
    function cycle_months(string $cycle): int
    {
        return fubi_service(BillingService::class)->cycleMonths($cycle);
    }
}

if (!function_exists('cycle_name')) {
    function cycle_name(string $cycle): string
    {
        return fubi_service(BillingService::class)->cycleName($cycle);
    }
}

if (!function_exists('product_cycle_price')) {
    /**
     * 商品价格展示口径：主价格按上游实际计费周期展示，月均为折算值。
     *
     * @return array{cycle:string,months:int,monthly:float,total:float,unit:string,label:string,quote:bool}
     */
    function product_cycle_price(array $product): array
    {
        $cycle   = (string) ($product['upstream_cycle'] ?? 'monthly');
        $months  = max(1, cycle_months($cycle));
        $monthly = (float) ($product['price'] ?? 0);
        $total   = (float) ($product['cycle_price'] ?? 0);
        if ($total <= 0) {
            $total = $monthly * $months;
        }
        $units   = [
            'monthly'      => '/月',
            'quarterly'    => '/季',
            'semiannual'   => '/半年',
            'annual'       => '/年',
            'biennial'     => '/2年',
            'triennial'    => '/3年',
            'quinquennial' => '/5年',
            'decennial'    => '/10年',
            'onetime'      => '/次',
            'free'         => '',
        ];
        $label = (string) ($product['price_label'] ?? '');
        $quote = ( '' !== $label && !is_numeric($label) ) || $monthly <= 0;
        return [
            'cycle'   => $cycle,
            'months'  => $months,
            'monthly' => $monthly,
            'total'   => $total,
            'unit'    => $units[$cycle] ?? ('/' . $cycle),
            'label'   => cycle_name($cycle),
            'quote'   => $quote,
        ];
    }
}

if (!function_exists('product_note')) {
    /**
     * 从上游描述中提取非规格、非限制的补充说明。
     */
    function product_note(array $product): string
    {
        return implode(' · ', product_desc_extra($product));
    }
}

if (!function_exists('product_spec_icon')) {
    /**
     * 规格标签对应的 Bootstrap Icons 图标。
     */
    function product_spec_icon(string $label): string
    {
        $map = [
            'cpu'      => 'bi-cpu',
            '核心'      => 'bi-cpu',
            '内存'      => 'bi-memory',
            '硬盘'      => 'bi-hdd',
            '磁盘'      => 'bi-hdd',
            '系统盘'    => 'bi-hdd',
            '数据盘'    => 'bi-hdd-stack',
            'ip'        => 'bi-globe2',
            '带宽'      => 'bi-speedometer2',
            '流量'      => 'bi-arrow-down-up',
            '防御'      => 'bi-shield-check',
            '操作系统'  => 'bi-ubuntu',
            '系统'      => 'bi-ubuntu',
            '数据库'    => 'bi-database',
            '区域'      => 'bi-geo-alt',
            '数据中心'  => 'bi-geo-alt',
            '线路'      => 'bi-broadcast',
            '域名'      => 'bi-link-45deg',
            '控制面板'  => 'bi-window-stack',
            'php'       => 'bi-filetype-php',
            '端口'      => 'bi-plug',
            'gpu'       => 'bi-gpu-card',
            '快照'      => 'bi-camera',
            '备份'      => 'bi-archive',
            '架构'      => 'bi-box',
            '节点'      => 'bi-diagram-3',
        ];
        $key = mb_strtolower(trim($label));
        if (isset($map[$key])) {
            return $map[$key];
        }
        foreach ($map as $needle => $icon) {
            if ('' !== $needle && false !== mb_strpos($key, $needle)) {
                return $icon;
            }
        }
        return 'bi-dot';
    }
}

if (!function_exists('product_spec_map')) {
    /**
     * 解析商品规格字段为「标签 => 值」。
     *
     * @return array<int,array{label:string,value:string}>
     */
    function product_spec_map(array $product): array
    {
        $specs = array_filter(array_map('trim', explode(',', (string) ($product['specs'] ?? ''))));
        $out   = [];
        foreach ($specs as $spec) {
            $parts = preg_split('/[：:]/u', $spec, 2);
            if (count($parts) === 2) {
                $out[] = ['label' => trim($parts[0]), 'value' => trim($parts[1])];
            } else {
                $out[] = ['label' => '', 'value' => trim($spec)];
            }
        }
        return $out;
    }
}

if (!function_exists('product_desc_extra')) {
    /**
     * 描述中既不是规格、也不是使用限制的行。
     * 已作为规格展示过的行会被剔除，避免卡片上重复显示。
     *
     * @return string[]
     */
    function product_desc_extra(array $product): array
    {
        $description = (string) ($product['description'] ?? '');
        if ('' === trim($description)) {
            return [];
        }

        $specLabels = [];
        $specTexts  = [];
        foreach (product_spec_map($product) as $spec) {
            $label = mb_strtolower((string) $spec['label']);
            if ('' !== $label) {
                $specLabels[$label] = true;
            }
            if ('' !== (string) $spec['value']) {
                $specTexts[mb_strtolower((string) $spec['value'])] = true;
            }
        }

        $out  = [];
        $seen = [];
        foreach (preg_split('/\n+/u', $description) ?: [] as $line) {
            $line = trim((string) preg_replace('/\s+/u', ' ', (string) $line));
            if ('' === $line || mb_strlen($line) < 2) {
                continue;
            }
            $key = mb_strtolower($line);
            if (isset($seen[$key])) {
                continue;
            }

            $label = '';
            $value = '';
            if (preg_match('/^([^：:]{1,14})[：:]\s*(.*)$/u', $line, $m)) {
                $label = mb_strtolower(trim($m[1]));
                $value = mb_strtolower(trim($m[2]));
            }

            // 规格网格里已展示过的内容不再重复。
            if ('' !== $label && isset($specLabels[$label])) {
                continue;
            }
            if ('' !== $value && isset($specTexts[$value])) {
                continue;
            }
            // 使用限制单独展示。
            if (preg_match('/^(禁止|点我测速|测速|测试|测速IP|测试IP)\s*[：:]/iu', $line)) {
                continue;
            }

            $seen[$key] = true;
            $out[]      = $line;
        }
        return $out;
    }
}

if (!function_exists('product_restrictions')) {
    /**
     * 提取上游描述中的使用限制。
     *
     * @return string[]
     */
    function product_restrictions(array $product): array
    {
        $parts = preg_split('/[\s·]+|\n+/u', (string) ($product['description'] ?? '')) ?: [];
        $out   = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ('' !== $part && preg_match('/^禁止\s*[：:]/iu', $part)) {
                $out[] = $part;
            }
        }
        return $out;
    }
}
if (!function_exists('status_label')) {
    function status_label(string $status): string
    {
        return fubi_service(CatalogService::class)->statusLabel($status);
    }
}

if (!function_exists('product_cats')) {
    function product_cats(): array
    {
        return fubi_service(CatalogService::class)->categories();
    }
}

if (!function_exists('product_cats_short')) {
    function product_cats_short(): array
    {
        return fubi_service(CatalogService::class)->shortCategories();
    }
}

if (!function_exists('product_spec_rows')) {
    function product_spec_rows(array $specs): array
    {
        return fubi_service(CatalogService::class)->specRows($specs);
    }
}

if (!function_exists('current_user')) {
    function current_user(): ?array
    {
        return fubi_service(AuthService::class)->user();
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return fubi_service(AuthService::class)->csrfToken();
    }
}

if (!function_exists('balance')) {
    function balance(int $uid): string
    {
        return fubi_service(BillingService::class)->balance($uid);
    }
}

if (!function_exists('notify_unread_count')) {
    function notify_unread_count(int $uid): int
    {
        return fubi_service(NotificationService::class)->unreadCount($uid);
    }
}

if (!function_exists('notify_type_label')) {
    function notify_type_label(string $type): string
    {
        return fubi_service(NotificationService::class)->typeLabel($type);
    }
}

if (!function_exists('realname_mask_id')) {
    function realname_mask_id(string $encrypted): string
    {
        return fubi_service(RealnameService::class)->maskId($encrypted);
    }
}

if (!function_exists('ticket_attachment_size')) {
    function ticket_attachment_size(int $size): string
    {
        return fubi_service(\app\service\AttachmentService::class)->sizeLabel($size);
    }
}

if (!function_exists('ticket_attachment_url')) {
    function ticket_attachment_url(string $scope, int $ticketId, int $attachmentId): string
    {
        return fubi_service(\app\service\AttachmentService::class)->url($scope, $ticketId, $attachmentId);
    }
}

if (!function_exists('account_menu')) {
    function account_menu(): array
    {
        return fubi_service(AccountService::class)->menu();
    }
}

if (!function_exists('account_badge_class')) {
    function account_badge_class(string $status): string
    {
        return fubi_service(TicketService::class)->badgeClass($status);
    }
}

if (!function_exists('account_ticket_type_label')) {
    function account_ticket_type_label(string $type): string
    {
        return fubi_service(TicketService::class)->typeLabel($type);
    }
}

if (!function_exists('account_ticket_status_label')) {
    function account_ticket_status_label(string $status): string
    {
        return fubi_service(TicketService::class)->statusLabel($status);
    }
}

if (!function_exists('account_priority_label')) {
    function account_priority_label(string $priority): string
    {
        return fubi_service(TicketService::class)->priorityLabel($priority);
    }
}

if (!function_exists('account_realname_status_label')) {
    function account_realname_status_label(string $status): string
    {
        return fubi_service(RealnameService::class)->statusLabel($status);
    }
}

if (!function_exists('account_credit_type_label')) {
    function account_credit_type_label(string $type): string
    {
        return fubi_service(AccountService::class)->creditTypeLabel($type);
    }
}

if (!function_exists('admin_current')) {
    function admin_current(): ?array
    {
        return fubi_service(RbacService::class)->current();
    }
}

if (!function_exists('admin_can')) {
    function admin_can(string $code): bool
    {
        return fubi_service(RbacService::class)->can($code);
    }
}

if (!function_exists('admin_can_any')) {
    function admin_can_any(array $codes): bool
    {
        return fubi_service(RbacService::class)->canAny($codes);
    }
}

if (!function_exists('admin_menu')) {
    function admin_menu(): array
    {
        return fubi_service(RbacService::class)->menu();
    }
}

if (!function_exists('admin_data_scopes')) {
    function admin_data_scopes(): array
    {
        return fubi_service(TicketService::class)->dataScopes();
    }
}

if (!function_exists('admin_status_class')) {
    function admin_status_class(string $status): string
    {
        return fubi_service(TicketService::class)->badgeClass($status);
    }
}

if (!function_exists('admin_mask_email')) {
    function admin_mask_email(string $email): string
    {
        return fubi_service(RbacService::class)->maskEmail($email);
    }
}

if (!function_exists('admin_mask_phone')) {
    /**
     * 无联系方式权限时脱敏手机号。
     */
    function admin_mask_phone(string $phone): string
    {
        $phone = trim($phone);
        if (strlen($phone) < 7) {
            return $phone;
        }
        return substr($phone, 0, 3) . str_repeat('*', max(1, strlen($phone) - 7)) . substr($phone, -4);
    }
}

if (!function_exists('admin_ticket_type_label')) {
    function admin_ticket_type_label(string $type): string
    {
        return fubi_service(TicketService::class)->typeLabel($type);
    }
}

if (!function_exists('admin_ticket_status_label')) {
    function admin_ticket_status_label(string $status): string
    {
        return fubi_service(TicketService::class)->statusLabel($status);
    }
}

if (!function_exists('admin_priority_label')) {
    function admin_priority_label(string $priority): string
    {
        return fubi_service(TicketService::class)->priorityLabel($priority);
    }
}

if (!function_exists('account_csrf_field')) {
    function account_csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('admin_csrf_field')) {
    function admin_csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
    }
}

if (!function_exists('admin_switch')) {
    /**
     * Bootstrap 5 开关。
     *
     * @param string $name    表单字段名
     * @param string $id      元素 ID
     * @param string $label   显示文字
     * @param bool   $checked 是否选中
     * @param string $value   提交值
     * @param string $class   额外 class
     */
    function admin_switch(string $name, string $id, string $label, bool $checked = false, string $value = '1', string $class = ''): string
    {
        return '<div class="form-check form-switch' . ('' !== $class ? ' ' . e($class) : '') . '">'
            . '<input class="form-check-input" type="checkbox" role="switch" id="' . e($id) . '" name="' . e($name) . '" value="' . e($value) . '"' . ($checked ? ' checked' : '') . '>'
            . '<label class="form-check-label" for="' . e($id) . '">' . e($label) . '</label>'
            . '</div>';
    }
}

if (!function_exists('mail_default_code_body')) {
    function mail_default_code_body(): string
    {
        return MailService::defaultCodeBody();
    }
}

if (!function_exists('view_render')) {
    function view_render(string $template, array $data = []): string
    {
        return fubi_service(ViewService::class)->render($template, $data);
    }
}

if (!function_exists('view_auth')) {
    function view_auth(string $title, string $content, array $data = []): string
    {
        return fubi_service(ViewService::class)->authLayout($title, $content, $data);
    }
}

if (!function_exists('view_account')) {
    function view_account(string $title, string $content, string $active, array $user, ?array $flash = null): string
    {
        return fubi_service(ViewService::class)->accountLayout($title, $content, $active, $user, $flash);
    }
}

if (!function_exists('view_admin')) {
    function view_admin(string $title, string $content, string $active, ?array $staff = null, ?array $flash = null): string
    {
        return fubi_service(ViewService::class)->adminLayout($title, $content, $active, $staff, $flash);
    }
}

if (!function_exists('view_admin_login')) {
    function view_admin_login(string $error, string $username): string
    {
        return fubi_service(ViewService::class)->adminLoginLayout($error, $username);
    }
}

if (!function_exists('flash_set')) {
    function flash_set(string $key, string $type, string $message): void
    {
        session($key, ['type' => $type, 'message' => $message]);
    }
}

if (!function_exists('flash_take')) {
    function flash_take(string $key): ?array
    {
        $value = session($key);
        session($key, null);
        return is_array($value) ? $value : null;
    }
}

if (!function_exists('account_flash')) {
    function account_flash(string $type, string $message): void
    {
        flash_set('account_flash', $type, $message);
    }
}

if (!function_exists('admin_flash')) {
    function admin_flash(string $type, string $message): void
    {
        flash_set('admin_flash', $type, $message);
    }
}

if (!function_exists('redirect_to')) {
    function redirect_to(string $path)
    {
        $path = trim($path);
        // 绝对地址只允许同站，防止 back 参数造成开放跳转。
        if (preg_match('#^https?://#i', $path)) {
            $host     = strtolower((string) parse_url($path, PHP_URL_HOST));
            $selfHost = strtolower((string) parse_url(base_url(), PHP_URL_HOST));
            if ('' !== $host && '' !== $selfHost && $host === $selfHost) {
                $path = (string) (parse_url($path, PHP_URL_PATH) ?: '');
                $query = (string) (parse_url($path, PHP_URL_QUERY) ?? '');
                if ('' !== $query) {
                    $path .= '?' . $query;
                }
            } else {
                $path = '';
            }
        }
        // 协议相对地址 //evil.com 一律丢弃。
        if (0 === strpos($path, '//')) {
            $path = '';
        }
        if (0 === strpos($path, '/')) {
            $base = parse_url(base_url(), PHP_URL_PATH) ?: '';
            if ('' !== $base && 0 === strpos($path, $base . '/')) {
                $path = substr($path, strlen($base) + 1);
            } else {
                $path = ltrim($path, '/');
            }
        }
        return redirect(fubi_url($path));
    }
}
