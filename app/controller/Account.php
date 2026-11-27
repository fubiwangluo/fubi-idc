<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\model\Service;
use app\service\AccountService;
use app\service\AttachmentService;
use app\service\ProductSyncService;
use app\service\ProvisioningService;
use app\service\BillingService;
use app\service\FaceCaptureService;
use app\service\RealnameService;
use app\service\TicketService;
use think\Response;

class Account extends BaseController
{
    private function user(): array
    {
        return $this->auth->user() ?: [];
    }

    private function csrfGuard(): ?Response
    {
        if ($this->auth->verifyCsrf()) {
            return null;
        }
        account_flash('danger', '安全校验失败,请刷新页面后重试。');
        return redirect_to('account');
    }

    private function page(string $title, string $view, array $data, string $active, int $code = 200): Response
    {
        $user    = $this->user();
        $content = view_render('account/' . $view, $data);
        return response(view_account($title, $content, $active, $user, flash_take('account_flash')), $code);
    }

    /**
     * @return \think\File[]
     */
    private function uploaded(string $name): array
    {
        // 浏览器提交空文件框时 PHP 会给出 UPLOAD_ERR_NO_FILE，TP 会直接抛异常；
        // 这里按「没有上传附件」处理，避免提交工单/回复被附件卡住。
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

    public function dashboard(): Response
    {
        $user = $this->user();
        return $this->page('用户中心', 'dashboard', array_merge(
            ['user' => $user],
            app(AccountService::class)->dashboard((int) $user['id'])
        ), 'dashboard');
    }

    public function notifications(): Response
    {
        $user = $this->user();
        return $this->page('消息中心', 'notifications', [
            'rows'   => app(\app\service\NotificationService::class)->list((int) $user['id'], 200),
            'unread' => app(\app\service\NotificationService::class)->unreadCount((int) $user['id']),
        ], 'notifications');
    }

    public function notificationRead(int $id): Response
    {
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        app(\app\service\NotificationService::class)->markRead((int) $this->user()['id'], $id);
        return redirect_to('account/notifications');
    }

    public function notificationsReadAll(): Response
    {
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        app(\app\service\NotificationService::class)->markAllRead((int) $this->user()['id']);
        account_flash('success', '已全部标记为已读。');
        return redirect_to('account/notifications');
    }

    public function products(): Response
    {
        $group   = (string) $this->request->get('group', '');
        $account = app(AccountService::class);
        $active  = 'products';
        if ('ecs' === $group) {
            $active = 'products-ecs';
        } elseif ('physical' === $group) {
            $active = 'products-physical';
        }
        return $this->page('订购产品', 'products', [
            'products'        => $account->products($group),
            'group'           => $group,
            'cats'            => product_cats(),
            'realname_status' => app(RealnameService::class)->status((int) $this->user()['id']),
        ], $active);
    }

    public function services(): Response
    {
        $group   = (string) $this->request->get('group', '');
        $titles  = ['ecs' => '云服务器', 'physical' => '物理机', 'cdn' => 'CDN', 'kvm' => '挂机宝'];
        $actives = ['ecs' => 'services-ecs', 'physical' => 'services-physical', 'cdn' => 'services-cdn', 'kvm' => 'services-kvm'];
        return $this->page($titles[$group] ?? '我的服务', 'services', [
            'services' => app(AccountService::class)->services((int) $this->user()['id'], $group),
            'group'    => $group,
            'cycles'   => cycles(),
        ], $actives[$group] ?? '');
    }

    public function serviceView(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            return $this->page('服务不存在', 'not-found', [], 'services', 404);
        }

        $product  = (int) $svc['product_id'] > 0 ? \app\model\Product::find((int) $svc['product_id']) : null;
        $prov     = app(ProvisioningService::class);
        $power    = $prov->status($id);
        $hostInfo = $prov->hostInfo($id);
        $config   = [];
        $summary  = json_decode((string) ($svc['config_options'] ?? ''), true);
        if (is_array($summary) && $summary) {
            $config = app(ProductSyncService::class)->describeConfig((int) $svc['product_id'], $summary);
        }

        // 重装超过 10 分钟视为安装完成（上游未提供安装状态，只能按时间判断）。
        if ('installing' === (string) ($svc['reinstall_status'] ?? '') && !empty($svc['reinstall_at'])) {
            if (strtotime((string) $svc['reinstall_at']) <= time() - 600) {
                \app\model\Service::where('id', $id)->update(['reinstall_status' => 'done']);
                $svc['reinstall_status'] = 'done';
            }
        }
        $monitor = app(\app\service\ServiceMonitorService::class)->settingsFor($id, $uid);

        return $this->page('服务详情', 'service', [
            'service'    => $svc,
            'product'    => $product ? $product->toArray() : null,
            'power'      => $power,
            'host_info'  => $hostInfo,
            'os_list'    => $prov->osOptions($id),
            'chips'      => $prov->configChips($id),
            'config'     => $config,
            'cycles'     => cycles(),
            'monitor'    => $monitor,
            'active_tab' => 'services',
        ], 'services');
    }

    /**
     * 监控数据（AJAX）。
     */
    public function serviceMonitor(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            return json(['message' => '服务不存在'], 404);
        }
        $type = (string) $this->request->get('type', 'cpu');
        return json(app(ProvisioningService::class)->monitor($id, $type));
    }

    /**
     * 把上游原始错误转换成客户可读的提示。
     */
    private function friendlyServiceError(string $msg, string $fallback = '操作暂时无法完成，请稍后重试或提交工单联系客服。'): string
    {
        $msg = trim($msg);
        if ('' === $msg) {
            return $fallback;
        }
        $blocked = ['上游', '供应商', '主机 ID', '主机ID', 'upstream', 'supplier', 'curl', 'timeout', 'timed out', '连接超时', '无法连接', '接口', 'api', 'jwt', 'token', '魔方'];
        foreach ($blocked as $needle) {
            if (false !== stripos($msg, $needle)) {
                return $fallback;
            }
        }
        return $msg;
    }

    private function storageErrorMessage(string $msg): string
    {
        $msg = trim($msg);
        $map = [
            'local_proxy_host_not_found' => '该实例暂不支持快照/备份功能',
            '不支持的方法'               => '该功能暂不可用',
            'not support'                => '该功能暂不可用',
            'unsupported'                => '该功能暂不可用',
            'method not allowed'         => '该功能暂不可用',
        ];
        $lower = strtolower($msg);
        foreach ($map as $needle => $text) {
            if (false !== strpos($msg, $needle) || false !== strpos($lower, strtolower($needle))) {
                return $text;
            }
        }
        return $this->friendlyServiceError($msg, '暂时无法获取数据，请稍后重试。');
    }

    /**
     * 快照 / 备份 / 安全组数据（AJAX）。
     */
    public function serviceStorage(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            return json(['ok' => false, 'message' => '服务不存在'], 404);
        }

        $prov = app(ProvisioningService::class);
        $out  = [
            'ok'              => true,
            'snapshots'       => [],
            'backups'         => [],
            'security_groups' => [],
            'rules'           => [],
            'current_group'   => 0,
            'current_name'    => '',
            'errors'          => [],
        ];

        try {
            $out['snapshots'] = $prov->snapshots($id);
        } catch (\Throwable $e) {
            $out['errors']['snapshots'] = $this->storageErrorMessage($e->getMessage());
        }
        try {
            $out['backups'] = $prov->backups($id);
        } catch (\Throwable $e) {
            $out['errors']['backups'] = $this->storageErrorMessage($e->getMessage());
        }
        try {
            $sg = $prov->securityGroups($id);
            $out['security_groups'] = $sg['groups'];
            $out['current_group']   = $sg['current'];
            $out['current_name']    = $sg['current_name'];
        } catch (\Throwable $e) {
            $out['errors']['security_groups'] = $this->storageErrorMessage($e->getMessage());
        }

        $groupId = (int) $this->request->get('group_id', 0);
        if ($groupId <= 0) {
            $groupId = (int) $out['current_group'];
        }
        if ($groupId > 0) {
            try {
                $out['rules'] = $prov->securityGroupRules($id, $groupId);
            } catch (\Throwable $e) {
                $out['errors']['rules'] = $this->storageErrorMessage($e->getMessage());
            }
        }

        return json($out);
    }

    /**
     * 快照 / 备份 / 安全组写操作（AJAX）。
     */
    public function serviceStorageAction(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            return json(['ok' => false, 'message' => '服务不存在'], 404);
        }
        if (!$this->request->isPost()) {
            return json(['ok' => false, 'message' => '请求方式错误'], 405);
        }
        if (!$this->auth->verifyCsrf()) {
            return json(['ok' => false, 'message' => '安全校验失败，请刷新页面后重试'], 403);
        }

        $action = strtolower(trim((string) $this->request->post('action', '')));
        $prov   = app(ProvisioningService::class);

        try {
            switch ($action) {
                case 'snapshot_create':
                    $res = $prov->snapshotCreate(
                        $id,
                        trim((string) $this->request->post('name', '')),
                        trim((string) $this->request->post('description', ''))
                    );
                    $msg = '快照创建指令已提交';
                    break;
                case 'snapshot_restore':
                    $res = $prov->snapshotRestore($id, (int) $this->request->post('snapshot_id', 0));
                    $msg = '快照恢复指令已提交';
                    break;
                case 'snapshot_delete':
                    $res = $prov->snapshotDelete($id, (int) $this->request->post('snapshot_id', 0));
                    $msg = '快照已删除';
                    break;
                case 'backup_create':
                    $res = $prov->backupCreate(
                        $id,
                        trim((string) $this->request->post('name', '')),
                        trim((string) $this->request->post('description', ''))
                    );
                    $msg = '备份创建指令已提交';
                    break;
                case 'backup_restore':
                    $res = $prov->backupRestore($id, (int) $this->request->post('backup_id', 0));
                    $msg = '备份恢复指令已提交';
                    break;
                case 'backup_delete':
                    $res = $prov->backupDelete($id, (int) $this->request->post('backup_id', 0));
                    $msg = '备份已删除';
                    break;
                case 'sg_create':
                    $res = $prov->securityGroupCreate(
                        $id,
                        trim((string) $this->request->post('name', '')),
                        trim((string) $this->request->post('description', ''))
                    );
                    $msg = '安全组已创建';
                    break;
                case 'sg_delete':
                    $res = $prov->securityGroupDelete($id, (int) $this->request->post('group_id', 0));
                    $msg = '安全组已删除';
                    break;
                case 'sg_attach':
                    $res = $prov->securityGroupAttach($id, (int) $this->request->post('group_id', 0));
                    $msg = '安全组已绑定';
                    break;
                case 'sg_detach':
                    $res = $prov->securityGroupDetach($id, (int) $this->request->post('group_id', 0));
                    $msg = '安全组已解绑';
                    break;
                case 'sg_rule_create':
                    $res = $prov->securityGroupRuleCreate($id, (int) $this->request->post('group_id', 0), [
                        'description' => trim((string) $this->request->post('description', '')),
                        'direction'   => trim((string) $this->request->post('direction', 'in')),
                        'protocol'    => trim((string) $this->request->post('protocol', 'tcp')),
                        'port'        => trim((string) $this->request->post('port', '')),
                        'ip'          => trim((string) $this->request->post('ip', '0.0.0.0/0')),
                    ]);
                    $msg = '安全组规则已创建';
                    break;
                case 'sg_rule_delete':
                    $res = $prov->securityGroupRuleDelete(
                        $id,
                        (int) $this->request->post('group_id', 0),
                        (int) $this->request->post('rule_id', 0)
                    );
                    $msg = '安全组规则已删除';
                    break;
                default:
                    return json(['ok' => false, 'message' => '不支持的操作'], 400);
            }
        } catch (\Throwable $e) {
            return json(['ok' => false, 'message' => $this->storageErrorMessage($e->getMessage())], 400);
        }

        return json([
            'ok'      => true,
            'message' => '' !== (string) ($res['msg'] ?? '') ? (string) $res['msg'] : $msg,
        ]);
    }

    /**
     * 高级运维（配置升级 / 磁盘 / IP / 备份数量 / VPC / 退订），AJAX。
     */
    public function serviceAdvanced(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            return json(['ok' => false, 'message' => '服务不存在'], 404);
        }
        if (!$this->request->isPost()) {
            return json(['ok' => false, 'message' => '请求方式错误'], 405);
        }
        if (!$this->auth->verifyCsrf()) {
            return json(['ok' => false, 'message' => '安全校验失败，请刷新页面后重试'], 403);
        }
        if ('' === (string) ($svc['upstream_host_id'] ?? '')) {
            return json(['ok' => false, 'message' => '该服务尚未开通'], 400);
        }
        $limiter = app(\app\service\RateLimiter::class);
        $hit = $limiter->hit('advanced:service:' . $id, 40, 60);
        if (!$hit['allowed']) {
            return json(['ok' => false, 'message' => '操作过于频繁，请 ' . $limiter->retryText($hit['retry']) . '后再试。'], 429);
        }
        $supplier = \app\model\Supplier::find((int) $svc['supplier_id']);
        if (!$supplier) {
            return json(['ok' => false, 'message' => '服务配置异常，请联系客服'], 400);
        }
        $client = \app\service\MofangService::makeClient($supplier->toArray());

        $action = strtolower(trim((string) $this->request->post('action', '')));
        $post   = $this->request->post();
        $int    = static fn (string $key) => (int) ($post[$key] ?? 0);
        $str    = static fn (string $key) => trim((string) ($post[$key] ?? ''));

        $billing   = app(BillingService::class);
        $markup    = app(\app\service\MarkupService::class);
        $product   = (int) ($svc['product_id'] ?? 0) > 0 ? \app\model\Product::find((int) $svc['product_id'])?->toArray() : null;
        $group     = $product && (int) ($product['group_id'] ?? 0) > 0
            ? \app\model\ProductGroup::find((int) $product['group_id'])?->toArray() : null;
        $charged   = 0.0;
        $chargeDesc = '';

        /**
         * 下单前按上游报价扣本地余额；余额不足直接中止，避免上游被免费下单。
         */
        $charge = function (array $quote, string $label) use ($uid, $id, $supplier, $product, $group, $markup, $billing, &$charged, &$chargeDesc): void {
            $upstream = (float) ($quote['price'] ?? 0);
            if (empty($quote['ok']) || $upstream <= 0) {
                return;
            }
            $local = (float) $markup->quote($upstream, 1, $product ?: [], $supplier->toArray(), $group, false)['total'];
            $local = round(max(0.0, $local), 2);
            if ($local <= 0) {
                return;
            }
            if (!$billing->addCredit($uid, -$local, 'upgrade', $label . ' · 服务#' . $id, $id)) {
                throw new \RuntimeException('余额不足，本次需支付 ¥' . number_format($local, 2) . '，请先充值。');
            }
            $charged    = $local;
            $chargeDesc = $label;
        };

        $refundCharge = function () use ($uid, $id, $billing, &$charged, &$chargeDesc): void {
            if ($charged > 0) {
                $billing->addCredit($uid, $charged, 'upgrade_refund', ($chargeDesc ?: '高级操作') . '失败退回 · 服务#' . $id, $id);
                $charged = 0.0;
            }
        };

        // 只接受正的数值配置，避免负数或超范围参数被上游当成降配/退款操作。
        $num = static function (string $key, float $min, float $max) use ($str): string {
            $raw = $str($key);
            if ('' === $raw) {
                return '';
            }
            if (!is_numeric($raw)) {
                throw new \RuntimeException('配置参数格式不正确。');
            }
            $val = (float) $raw;
            if ($val < $min || $val > $max) {
                throw new \RuntimeException('配置参数超出允许范围。');
            }
            return (string) $val;
        };

        try {
            switch ($action) {
                case 'upgrade_quote':
                case 'upgrade_order':
                    $data = [
                        'cpu'          => $num('cpu', 1, 1024),
                        'memory'       => $num('memory', 128, 1048576),
                        'bw'           => $num('bw', 1, 100000),
                        'flow'         => $num('flow', 0, 1000000),
                        'peak_defence' => $num('peak_defence', 0, 1000000),
                    ];
                    if ('upgrade_order' === $action) {
                        $charge($client->upgradeCommonConfig($svc, $data, false), '配置升级');
                    }
                    $res = $client->upgradeCommonConfig($svc, $data, 'upgrade_order' === $action);
                    break;
                case 'ip_quote':
                case 'ip_order':
                    $ipNum = $int('ip_num');
                    $ipv6Num = $int('ipv6_num');
                    if ($ipNum < 0 || $ipNum > 1000 || $ipv6Num < 0 || $ipv6Num > 1000) {
                        throw new \RuntimeException('IP 数量超出允许范围。');
                    }
                    $data = [
                        'ip_num'   => $ipNum,
                        'ipv6_num' => $ipv6Num,
                    ];
                    if ('ip_order' === $action) {
                        $charge($client->upgradeIpNum($svc, $data, false), 'IP 数量调整');
                    }
                    $res = $client->upgradeIpNum($svc, $data, 'ip_order' === $action);
                    break;
                case 'backup_quote':
                case 'backup_order':
                    $backupNum = $int('num');
                    if ($backupNum < 0 || $backupNum > 1000) {
                        throw new \RuntimeException('备份数量超出允许范围。');
                    }
                    if ('backup_order' === $action) {
                        $charge($client->upgradeBackupConfig($svc, $str('type'), $backupNum, false), '备份数量调整');
                    }
                    $res = $client->upgradeBackupConfig($svc, $str('type'), $backupNum, 'backup_order' === $action);
                    break;
                case 'disks':
                    return json(['ok' => true, 'data' => $client->disks($svc)]);
                case 'disk_price':
                case 'disk_order':
                    $add = [];
                    foreach (array_slice((array) ($post['add_disk'] ?? []), 0, 20) as $disk) {
                        if (!is_array($disk)) {
                            continue;
                        }
                        $size = (int) ($disk['size'] ?? 0);
                        if ($size < 1 || $size > 102400) {
                            throw new \RuntimeException('磁盘容量超出允许范围。');
                        }
                        $add[] = ['size' => $size, 'type' => mb_substr((string) ($disk['type'] ?? ''), 0, 40)];
                    }
                    $data = [
                        'add_disk'       => $add,
                        'remove_disk_id' => array_map('intval', (array) ($post['remove_disk_id'] ?? [])),
                    ];
                    if ('disk_order' === $action) {
                        $charge($client->diskPrice($svc, $data), '购买磁盘');
                    }
                    $res = 'disk_order' === $action ? $client->diskOrder($svc, $data) : $client->diskPrice($svc, $data);
                    break;
                case 'disk_resize_price':
                case 'disk_resize_order':
                    $list = [];
                    foreach (array_slice((array) ($post['resize_data_disk'] ?? []), 0, 20) as $disk) {
                        if (!is_array($disk)) {
                            continue;
                        }
                        $size = (int) ($disk['size'] ?? 0);
                        if ($size < 1 || $size > 102400) {
                            throw new \RuntimeException('磁盘容量超出允许范围。');
                        }
                        $list[] = ['id' => (int) ($disk['id'] ?? 0), 'size' => $size];
                    }
                    $data = ['resize_data_disk' => $list];
                    if ('disk_resize_order' === $action) {
                        $charge($client->diskResizePrice($svc, $data), '磁盘扩容');
                    }
                    $res = 'disk_resize_order' === $action
                        ? $client->diskResizeOrder($svc, $data)
                        : $client->diskResizePrice($svc, $data);
                    break;
                case 'disk_mount':
                    $res = $client->diskMount($svc, $int('disk_id'));
                    break;
                case 'disk_unmount':
                    $res = $client->diskUnmount($svc, $int('disk_id'));
                    break;
                case 'vpc_list':
                    return json(['ok' => true, 'data' => $client->vpcNetworks($svc)]);
                case 'vpc_create':
                    $res = $client->vpcCreate($svc, ['name' => $str('name'), 'ips' => $str('ips')]);
                    break;
                case 'vpc_change':
                    $res = $client->vpcChange($svc, $int('vpc_network_id'));
                    break;
                case 'vpc_delete':
                    $res = $client->vpcDelete($svc, $int('vpc_network_id'));
                    break;
                case 'image_list':
                    return json(['ok' => true, 'data' => $client->images($svc)]);
                case 'image_check':
                    $res = $client->imageCheck($svc, $int('image_id'));
                    break;
                case 'image_order':
                    $charge($client->imageCheck($svc, $int('image_id')), '购买镜像');
                    $res = $client->imageOrder($svc, $int('image_id'));
                    break;
                case 'cancel':
                    $res = $client->cancelHost($svc, $str('reason'));
                    break;
                default:
                    return json(['ok' => false, 'message' => '不支持的操作'], 400);
            }
            if (empty($res['ok'])) {
                $refundCharge();
            }
        } catch (\Throwable $e) {
            $refundCharge();
            return json(['ok' => false, 'message' => $this->friendlyServiceError($e->getMessage())], 400);
        }

        if ('cancel' === $action && !empty($res['ok'])) {
            \app\model\Service::where('id', $id)->update([
                'status'       => 'terminated',
                'sync_status'  => 'synced',
                'sync_error'   => '',
                'last_sync_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return json([
            'ok'       => !empty($res['ok']),
            'message'  => (string) ($res['msg'] ?? ($res['message'] ?? '')),
            'price'    => $res['price'] ?? null,
            'charged'  => $charged > 0 ? number_format($charged, 2, '.', '') : null,
            'order_id' => $res['order_id'] ?? '',
            'data'     => $res['data'] ?? [],
        ], !empty($res['ok']) ? 200 : 400);
    }

    /** 服务监控设置。 */
    public function serviceMonitorSettings(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            return $this->page('服务不存在', 'not-found', [], 'services', 404);
        }
        $monitorSvc = app(\app\service\ServiceMonitorService::class);
        $error = '';
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $res = $monitorSvc->save($id, $uid, $this->request->post());
            if ($res['ok']) {
                account_flash('success', '监控设置已保存。');
                return redirect_to('account/services/' . $id . '/monitor-settings');
            }
            $error = (string) $res['error'];
        }
        return $this->page('监控设置', 'service-monitor', [
            'service' => $svc,
            'monitor' => $monitorSvc->settingsFor($id, $uid),
            'error'   => $error,
        ], 'services');
    }

    /** 服务过户申请页。 */
    public function serviceTransfer(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            return $this->page('服务不存在', 'not-found', [], 'services', 404);
        }
        $svcSvc = app(\app\service\ServiceTransferService::class);
        $error = '';
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $res = $svcSvc->request(
                $uid,
                $id,
                (string) $this->request->post('target', ''),
                (string) $this->request->post('reason', '')
            );
            if ($res['ok']) {
                account_flash('success', '过户申请已提交，请等待后台审核。');
                return redirect_to('account/services/' . $id . '/transfer');
            }
            $error = (string) $res['error'];
        }
        return $this->page('服务过户', 'service-transfer', [
            'service'   => $svc,
            'transfers' => $svcSvc->forService($id),
            'pending'   => $svcSvc->pendingForService($id),
            'error'     => $error,
        ], 'services');
    }

    /** 取消过户申请。 */
    public function serviceTransferCancel(int $id): Response
    {
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $res = app(\app\service\ServiceTransferService::class)->cancel((int) $this->user()['id'], $id);
        account_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '过户申请已取消。' : (string) $res['error']);
        return redirect_to('account/services');
    }

    public function servicePower(int $id, string $action): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            account_flash('danger', '服务不存在。');
            return redirect_to('account/services');
        }
        if (!$this->request->isPost()) {
            return redirect_to('account/services/' . $id);
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $map = [
            'on'          => 'on',
            'off'         => 'off',
            'reboot'      => 'reboot',
            'hard_off'    => 'hard_off',
            'hard_reboot' => 'hard_reboot',
        ];
        if (!isset($map[$action])) {
            account_flash('danger', '不支持的操作。');
            return redirect_to('account/services/' . $id);
        }
        $limiter = app(\app\service\RateLimiter::class);
        $hit = $limiter->hit('power:service:' . $id, 10, 60);
        if (!$hit['allowed']) {
            account_flash('warning', '操作过于频繁，请 ' . $limiter->retryText($hit['retry']) . '后再试。');
            return redirect_to('account/services/' . $id);
        }
        try {
            app(ProvisioningService::class)->power($id, $map[$action]);
            $labels = [
                'on' => '开机', 'off' => '关机', 'reboot' => '重启',
                'hard_off' => '强制关机', 'hard_reboot' => '强制重启',
            ];
            account_flash('success', ($labels[$action] ?? $action) . '指令已提交，请稍后刷新状态。');
        } catch (\Throwable $e) {
            account_flash('danger', '操作失败，请稍后重试或提交工单联系客服。');
        }
        return redirect_to('account/services/' . $id);
    }

    public function servicePassword(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            account_flash('danger', '服务不存在。');
            return redirect_to('account/services');
        }
        if (!$this->request->isPost()) {
            return redirect_to('account/services/' . $id);
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }

        $password = trim((string) $this->request->post('password', ''));
        if ('' !== $password && (mb_strlen($password) < 8 || mb_strlen($password) > 72)) {
            account_flash('danger', '密码长度需为 8-72 位。');
            return redirect_to('account/services/' . $id);
        }
        $limiter = app(\app\service\RateLimiter::class);
        $hit = $limiter->hit('password:service:' . $id, 3, 600);
        if (!$hit['allowed']) {
            account_flash('warning', '重置密码过于频繁，请 ' . $limiter->retryText($hit['retry']) . '后再试。');
            return redirect_to('account/services/' . $id);
        }
        if ('' === $password) {
            $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789';
            $password = '';
            for ($i = 0; $i < 14; $i++) {
                $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $password .= '!1aA';
        }
        try {
            app(ProvisioningService::class)->resetPassword($id, $password);
            account_flash('success', '密码已重置为：' . $password . '（已同步显示在登录信息中）');
        } catch (\Throwable $e) {
            account_flash('danger', '重置密码失败，请稍后重试或提交工单联系客服。');
        }
        return redirect_to('account/services/' . $id);
    }

    public function serviceReinstall(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            account_flash('danger', '服务不存在。');
            return redirect_to('account/services');
        }
        if (!$this->request->isPost()) {
            return redirect_to('account/services/' . $id);
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $subId = (string) $this->request->post('sub_id', '');
        $prov  = app(ProvisioningService::class);
        $os    = null;
        foreach ($prov->osOptions($id) as $row) {
            if ($row['id'] === $subId) {
                $os = $row;
                break;
            }
        }
        if (!$os) {
            account_flash('danger', '请选择要安装的系统。');
            return redirect_to('account/services/' . $id);
        }
        $limiter = app(\app\service\RateLimiter::class);
        $hit = $limiter->hit('reinstall:service:' . $id, 3, 1800);
        if (!$hit['allowed']) {
            account_flash('warning', '重装过于频繁，请 ' . $limiter->retryText($hit['retry']) . '后再试。');
            return redirect_to('account/services/' . $id);
        }
        try {
            $prov->reinstall($id, $os['os'], $os['version'], $os['option'], $os['id']);
            \app\model\Service::where('id', $id)->update([
                'reinstall_at'     => date('Y-m-d H:i:s'),
                'reinstall_status' => 'installing',
                'reinstall_os'     => mb_substr($os['version'], 0, 100),
            ]);
            account_flash('success', '已提交重装 ' . $os['version'] . '，通常 5–15 分钟完成，期间实例可能无法访问。');
        } catch (\Throwable $e) {
            account_flash('danger', '重装失败，请稍后重试或提交工单联系客服。');
        }
        return redirect_to('account/services/' . $id);
    }

    public function serviceAutoRenew(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            account_flash('danger', '服务不存在。');
            return redirect_to('account/services');
        }
        if (!$this->request->isPost()) {
            return redirect_to('account/services/' . $id);
        }
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $enabled = (int) $this->request->post('enabled', 0) === 1;
        \app\model\Service::where('id', $id)->update(['auto_renew' => $enabled ? 1 : 0]);
        account_flash('success', $enabled
            ? '已开启到期自动续费：到期前 3 天用账户余额自动续费，余额不足时不会扣款。'
            : '已关闭到期自动续费。');
        return redirect_to('account/services/' . $id);
    }

    public function serviceVnc(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            return json(['message' => '服务不存在'], 404);
        }
        $limiter = app(\app\service\RateLimiter::class);
        $hit = $limiter->hit('vnc:service:' . $id, 10, 60);
        if (!$hit['allowed']) {
            return json(['message' => '操作过于频繁，请稍后重试。'], 429);
        }
        try {
            $res = app(ProvisioningService::class)->power($id, 'vnc');
        } catch (\Throwable $e) {
            return json(['message' => '暂时无法打开 VNC，请稍后重试或提交工单联系客服。'], 400);
        }
        $data = (array) ($res['data'] ?? []);
        $url  = (string) ($data['url'] ?? '');
        if ('' === $url) {
            return json(['message' => '暂时无法打开 VNC，请稍后重试或提交工单联系客服。'], 400);
        }

        [$upstreamWs, $password] = $this->parseVnc($url, (string) ($data['pass'] ?? ''));
        if ('' === $upstreamWs) {
            return json(['message' => '暂时无法打开 VNC，请稍后重试或提交工单联系客服。'], 400);
        }

        // VNC 上下文放在应用缓存中，由同一 PHP 进程读写；前端只拿到本站页面地址。
        $token = bin2hex(random_bytes(16));
        $ok = \think\facade\Cache::set('fubi_vnc_' . $id, [
            'token' => $token,
            'ws'    => $upstreamWs,
            'pass'  => $password,
            'name'  => (string) $svc['name'],
            'exp'   => time() + 600,
        ], 600);
        if (!$ok) {
            return json(['message' => 'VNC 通道初始化失败'], 500);
        }

        $page = fubi_url('account/services/' . $id . '/vnc-page?tmp_token=' . rawurlencode($token));
        return json(['page' => $page, 'url' => $page]);
    }

    /**
     * 本地 noVNC 客户端页面。
     */
    public function serviceVncPage(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            return response('服务不存在', 404);
        }

        $token = trim((string) $this->request->get('tmp_token', ''));
        $cache = \think\facade\Cache::get('fubi_vnc_' . $id);
        if (
            '' === $token
            || !is_array($cache)
            || empty($cache['token'])
            || !hash_equals((string) $cache['token'], $token)
            || (int) ($cache['exp'] ?? 0) < time()
        ) {
            return response('VNC 链接已过期，请重新打开控制台。', 403);
        }

        return response(view_render('account/vnc', [
            'ws'   => (string) $cache['ws'],
            'pass' => (string) $cache['pass'],
            'name' => (string) ($cache['name'] ?? $svc['name']),
        ]));
    }

    /**
     * 从上游 VNC 页面地址里解析 ws 地址与密码。
     *
     * @return array{0:string,1:string}
     */
    private function parseVnc(string $url, string $pass): array
    {
        $ws    = '';
        $query = (string) parse_url($url, PHP_URL_QUERY);
        if ('' !== $query) {
            parse_str($query, $params);
            if (!empty($params['url'])) {
                $decoded = base64_decode(urldecode((string) $params['url']), true);
                if (false !== $decoded) {
                    $ws = $decoded;
                }
            }
            if ('' === $pass && !empty($params['password'])) {
                $pass = (string) $params['password'];
            }
        }
        return [$ws, $pass];
    }

    public function serviceStatus(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(BillingService::class)->getService($id);
        if (!$svc || (int) $svc['user_id'] !== $uid) {
            return json(['message' => '服务不存在'], 404);
        }
        return json(app(ProvisioningService::class)->status($id));
    }

    public function serviceRenew(int $id): Response
    {
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $ajax  = '1' === (string) $this->request->post('ajax', '');
        $cycle = (string) $this->request->post('cycle', '');

        // 同一服务已有待支付续费账单时直接复用，避免重复生成。
        $existing = \app\model\Invoice::where('service_id', $id)
            ->where('type', 'renew')
            ->where('status', 'unpaid')
            ->order('id', 'desc')
            ->find();
        if ($existing) {
            $row = $existing->toArray();
            if ($ajax) {
                return json([
                    'ok'             => true,
                    'existing'       => true,
                    'invoice_id'     => (int) $row['id'],
                    'invoice_number' => (string) $row['number'],
                    'amount'         => (float) $row['total'],
                ]);
            }
            account_flash('warning', '已有待支付的续费账单，请先完成支付。');
            return redirect_to('account/invoices?pay_invoice=' . (int) $row['id']);
        }

        try {
            $res = app(BillingService::class)->createRenewal($id, $cycle, (int) $this->user()['id']);
            if ($ajax) {
                return json([
                    'ok'             => true,
                    'invoice_id'     => (int) $res['invoice_id'],
                    'invoice_number' => (string) ($res['invoice_number'] ?? ''),
                    'amount'         => (float) $res['amount'],
                ]);
            }
            account_flash('success', '续费账单已生成，请选择支付方式完成支付。');
            return redirect_to('account/invoices?pay_invoice=' . (int) $res['invoice_id']);
        } catch (\Throwable $e) {
            if ($ajax) {
                return json(['ok' => false, 'message' => $this->friendlyServiceError($e->getMessage())], 400);
            }
            account_flash('danger', $this->friendlyServiceError($e->getMessage()));
            return redirect_to('account/services');
        }
    }

    public function referral(): Response
    {
        $uid  = (int) $this->user()['id'];
        $page = max(1, (int) $this->request->get('page', 1));
        $svc = app(\app\service\ReferralService::class);
        return $this->page('推介计划', 'referral', array_merge(
            $svc->userStats($uid, $page),
            [
                'referral_enabled' => $svc->enabled(),
                'referral_rate'    => $svc->rate(),
                'referral_note'    => $svc->note(),
                'referral_link'    => $svc->linkForUser($uid),
                'referral_code'    => $svc->codeForUser($uid),
                'withdraw_enabled' => $svc->withdrawEnabled(),
                'withdrawable'     => $svc->withdrawable($uid),
                'min_withdraw'     => $svc->minWithdraw(),
                'withdrawals'      => $svc->withdrawalHistory($uid),
            ]
        ), 'referral');
    }

    public function referralWithdraw(): Response
    {
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $uid = (int) $this->user()['id'];
        $res = app(\app\service\ReferralService::class)->requestWithdrawal(
            $uid,
            (float) $this->request->post('amount', 0),
            (string) $this->request->post('method', 'alipay'),
            (string) $this->request->post('account', '')
        );
        account_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '提现申请已提交，等待后台审核。' : (string) $res['error']);
        return redirect_to('account/referral');
    }

    public function orders(): Response
    {
        return $this->page('我的订单', 'orders', [
            'rows' => app(AccountService::class)->orders((int) $this->user()['id']),
        ], 'orders');
    }

    public function invoices(): Response
    {
        $uid  = (int) $this->user()['id'];
        $page = max(1, (int) $this->request->get('page', 1));
        $data = app(AccountService::class)->invoices($uid, $page);
        return $this->page('账单列表', 'invoices', [
            'invoices'    => $data['rows'],
            'balance'     => balance($uid),
            'pay_methods' => app(\app\service\PaymentService::class)->methods(),
            'pager_page'  => $data['page'],
            'pager_pages' => $data['pages'],
        ], 'invoices');
    }

    public function apiKeys(): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(\app\service\ApiKeyService::class);
        $error = '';
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $res = $svc->create($uid, (string) $this->request->post('name', ''));
            if ($res['ok']) {
                session('api_new_key', (string) $res['key']);
                account_flash('success', 'API Key 已创建，请立即复制保存，页面刷新后不再显示完整 Key。');
                return redirect_to('account/api');
            }
            $error = (string) $res['error'];
        }
        $newKey = (string) session('api_new_key');
        session('api_new_key', null);
        return $this->page('API 管理', 'api-keys', [
            'keys'    => $svc->list($uid),
            'new_key' => $newKey,
            'error'   => $error,
        ], 'api-keys');
    }

    public function apiKeyRevoke(int $id): Response
    {
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $ok = app(\app\service\ApiKeyService::class)->revoke((int) $this->user()['id'], $id);
        account_flash($ok ? 'success' : 'danger', $ok ? 'API Key 已撤销。' : 'API Key 不存在或已撤销。');
        return redirect_to('account/api');
    }

    public function invoiceRequests(): Response
    {
        $uid = (int) $this->user()['id'];
        $svc = app(\app\service\InvoiceService::class);
        $error = '';
        $form = [
            'type'            => 'normal',
            'title_type'      => 'personal',
            'title'           => '',
            'tax_no'          => '',
            'company_address' => '',
            'company_phone'   => '',
            'bank_name'       => '',
            'bank_account'    => '',
            'delivery_type'   => 'email',
            'email'           => (string) ($this->user()['email'] ?? ''),
            'recipient'       => '',
            'recipient_phone' => '',
            'mailing_address' => '',
            'invoice_ids'     => [],
        ];
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $form = [
                'type'            => (string) $this->request->post('type', 'normal'),
                'title_type'      => (string) $this->request->post('title_type', 'personal'),
                'title'           => trim((string) $this->request->post('title', '')),
                'tax_no'          => trim((string) $this->request->post('tax_no', '')),
                'company_address' => trim((string) $this->request->post('company_address', '')),
                'company_phone'   => trim((string) $this->request->post('company_phone', '')),
                'bank_name'       => trim((string) $this->request->post('bank_name', '')),
                'bank_account'    => trim((string) $this->request->post('bank_account', '')),
                'delivery_type'   => (string) $this->request->post('delivery_type', 'email'),
                'email'           => trim((string) $this->request->post('email', '')),
                'recipient'       => trim((string) $this->request->post('recipient', '')),
                'recipient_phone' => trim((string) $this->request->post('recipient_phone', '')),
                'mailing_address' => trim((string) $this->request->post('mailing_address', '')),
                'invoice_ids'     => array_map('intval', (array) $this->request->post('invoice_ids', [])),
            ];
            $res = $svc->createRequest($uid, $form);
            if ($res['ok']) {
                account_flash('success', '发票申请已提交，请等待后台处理。');
                return redirect_to('account/invoice-requests');
            }
            $error = (string) $res['error'];
        }

        return $this->page('发票管理', 'invoice-requests', [
            'eligible'  => $svc->eligibleInvoices($uid),
            'requests'  => $svc->requests($uid),
            'error'     => $error,
            'form'      => $form,
            'preselect' => (int) $this->request->get('invoice', 0),
        ], 'invoice-requests');
    }

    public function invoiceRequestCancel(int $id): Response
    {
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $res = app(\app\service\InvoiceService::class)->cancel((int) $this->user()['id'], $id);
        account_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '发票申请已取消。' : (string) $res['error']);
        return redirect_to('account/invoice-requests');
    }

    public function invoiceRequestPdf(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $row = \think\facade\Db::name('invoice_requests')->where('id', $id)->where('user_id', $uid)->find();
        if (!$row || 'issued' !== (string) $row['status']) {
            return response('发票不存在', 404);
        }
        try {
            $file = app(\app\service\InvoiceService::class)->pdfFile($id);
        } catch (\Throwable $e) {
            return response('发票文件不存在', 404);
        }
        return $this->fileResponse($file['content'], $file['mime'], $file['name'], false);
    }

    public function invoicePayInfo(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $inv = app(BillingService::class)->getInvoice($id);
        if (!$inv || (int) $inv['user_id'] !== $uid) {
            return json(['ok' => false, 'message' => '账单不存在'], 404);
        }
        if ('paid' === (string) $inv['status']) {
            return json(['ok' => true, 'paid' => true, 'message' => '账单已支付']);
        }
        $payment = app(\app\service\PaymentService::class);
        $methods = [];
        foreach ($payment->methods() as $key => $label) {
            $methods[] = ['key' => (string) $key, 'label' => (string) $label];
        }
        $first = is_array($inv['items']) && !empty($inv['items']) ? $inv['items'][0] : [];
        return json([
            'ok'      => true,
            'paid'    => false,
            'invoice' => [
                'id'     => (int) $inv['id'],
                'number' => (string) $inv['number'],
                'amount' => (float) $inv['total'],
                'title'  => (string) ($first['name'] ?? '账单支付'),
                'type'   => (string) $inv['type'],
            ],
            'methods' => $methods,
            'balance' => balance($uid),
        ]);
    }

    public function invoicePay(int $id): Response
    {
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $ajax   = '1' === (string) $this->request->post('ajax', '');
        $uid    = (int) $this->user()['id'];
        $method = (string) $this->request->post('method', 'balance');
        $inv    = app(BillingService::class)->getInvoice($id);
        if (!$inv || (int) $inv['user_id'] !== $uid) {
            if ($ajax) {
                return json(['ok' => false, 'message' => '账单不存在'], 404);
            }
            account_flash('danger', '账单不存在。');
            return redirect_to('account/invoices');
        }
        if ('paid' === (string) $inv['status']) {
            if ($ajax) {
                return json(['ok' => true, 'type' => 'paid', 'message' => '账单已支付']);
            }
            account_flash('success', '账单已支付。');
            return redirect_to('account/invoices');
        }

        try {
            $res = app(\app\service\PaymentService::class)->startInvoicePayment($inv, $method);
        } catch (\Throwable $e) {
            if ($ajax) {
                return json(['ok' => false, 'message' => $this->friendlyServiceError($e->getMessage())], 400);
            }
            account_flash('danger', $this->friendlyServiceError($e->getMessage()));
            return redirect_to('account/invoices');
        }

        if ($ajax) {
            if ('redirect' === $res['type']) {
                return json(['ok' => true, 'type' => 'redirect', 'url' => (string) $res['url']]);
            }
            if ('qr' === $res['type']) {
                return json([
                    'ok'       => true,
                    'type'     => 'qr',
                    'qr'       => (string) $res['qr'],
                    'number'   => (string) $inv['number'],
                    'amount'   => (float) $inv['total'],
                    'poll_url' => fubi_url('account/invoices/' . $id . '/qr-status?method=' . rawurlencode($method)),
                ]);
            }
            if ('paid' === $res['type']) {
                return json(['ok' => true, 'type' => 'paid', 'message' => '支付成功']);
            }
            return json(['ok' => false, 'message' => (string) ($res['msg'] ?? '支付发起失败')], 400);
        }

        if ('redirect' === $res['type']) {
            return redirect($res['url']);
        }
        if ('qr' === $res['type']) {
            return redirect_to('account/invoices/' . $id . '/qr?method=' . rawurlencode($method));
        }
        if ('paid' === $res['type']) {
            account_flash('success', '账单已支付。');
        } else {
            account_flash('danger', (string) ($res['msg'] ?? '支付发起失败'));
        }
        return redirect_to('account/invoices');
    }

    public function invoiceCancel(int $id): Response
    {
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $uid = (int) $this->user()['id'];
        $inv = app(BillingService::class)->getInvoice($id);
        if (!$inv || (int) $inv['user_id'] !== $uid) {
            account_flash('danger', '账单不存在。');
            return redirect_to('account/invoices');
        }
        if ('unpaid' !== (string) $inv['status']) {
            account_flash('warning', '只有未支付账单可以取消。');
            return redirect_to('account/invoices');
        }
        if (!app(BillingService::class)->cancelInvoice($id, '客户取消')) {
            account_flash('danger', '账单取消失败，请稍后重试。');
            return redirect_to('account/invoices');
        }
        account_flash('success', '账单已取消。');
        return redirect_to('account/invoices');
    }

    /** 扫码支付页（支付宝或第三方插件二维码）。 */
    public function invoiceQr(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $inv = app(BillingService::class)->getInvoice($id);
        if (!$inv || (int) $inv['user_id'] !== $uid) {
            return $this->page('账单不存在', 'not-found', [], 'invoices', 404);
        }
        if ('paid' === (string) $inv['status']) {
            return redirect_to('account/invoices');
        }

        $method = (string) $this->request->get('method', 'alipay');
        if ('alipay' !== $method && !str_starts_with($method, 'plugin_')) {
            $method = 'alipay';
        }
        $cacheKey = 'invoice_qr_' . $id . '_' . md5($method);
        $cached = \think\facade\Cache::get($cacheKey);
        if (is_array($cached) && !empty($cached['qr'])) {
            $res = $cached;
        } else {
            $res = app(\app\service\PaymentService::class)->startInvoicePayment($inv, $method);
            if ('qr' === ($res['type'] ?? '') && !empty($res['qr'])) {
                \think\facade\Cache::set($cacheKey, $res, 60);
            }
        }
        if ('qr' !== ($res['type'] ?? '')) {
            account_flash('danger', (string) ($res['msg'] ?? '下单失败'));
            return redirect_to('account/invoices');
        }

        $isPlugin = str_starts_with($method, 'plugin_');
        return $this->page($isPlugin ? '扫码付款' : '支付宝付款', 'pay-qr', [
            'title'     => $isPlugin ? '扫码支付' : '支付宝扫码支付',
            'number'    => (string) $inv['number'],
            'amount'    => (float) $inv['total'],
            'qr'        => (string) $res['qr'],
            'poll_url'  => fubi_url('account/invoices/' . $id . '/qr-status?method=' . rawurlencode($method)),
            'back_url'  => fubi_url('account/invoices'),
            'back_text' => '返回账单列表',
        ], 'invoices');
    }

    /** 二维码页轮询支付状态。 */
    public function invoiceQrStatus(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $inv = app(BillingService::class)->getInvoice($id);
        if (!$inv || (int) $inv['user_id'] !== $uid) {
            return json(['paid' => false], 404);
        }
        if ('paid' === (string) $inv['status']) {
            return json(['paid' => true]);
        }
        $method = (string) $this->request->get('method', 'alipay');
        if (str_starts_with($method, 'plugin_')) {
            // 第三方插件以异步通知入账，轮询只读取本地账单状态。
            return json(['paid' => false]);
        }
        $paid = app(\app\service\PaymentService::class)->checkAlipay((string) $inv['number']);
        return json(['paid' => $paid]);
    }

    public function recharge(): Response
    {
        $uid     = (int) $this->user()['id'];
        $error   = '';
        $payment = app(\app\service\PaymentService::class);

        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $ajax   = '1' === (string) $this->request->post('ajax', '');
            $amount = (float) $this->request->post('amount', 0);
            $method = (string) $this->request->post('method', 'offline');
            $note   = trim((string) $this->request->post('note', ''));

            if ('offline' === $method) {
                $res = app(AccountService::class)->requestRecharge($uid, $amount, $note);
                if ($res['ok']) {
                    if ($ajax) {
                        return json([
                            'ok'      => true,
                            'type'    => 'offline',
                            'number'  => (string) ($res['number'] ?? ''),
                            'amount'  => $amount,
                            'message' => '充值申请已提交，请完成转账后联系客服确认到账。',
                        ]);
                    }
                    account_flash('success', '充值申请已提交,请按页面提示完成转账并联系客服确认。');
                    return redirect_to('account/recharge');
                }
                if ($ajax) {
                    return json(['ok' => false, 'message' => (string) $res['error']], 400);
                }
                $error = (string) $res['error'];
            } else {
                if ($amount < 1 || $amount > 100000) {
                    if ($ajax) {
                        return json(['ok' => false, 'message' => '充值金额需在 1–100000 元之间。'], 400);
                    }
                    $error = '充值金额需在 1–100000 元之间。';
                } else {
                    $rc = \app\model\Recharge::create([
                        'number'     => app(BillingService::class)->makeNumber('RC'),
                        'user_id'    => $uid,
                        'amount'     => app(BillingService::class)->money($amount),
                        'method'     => $method,
                        'status'     => 'pending',
                        'note'       => mb_substr($note, 0, 200),
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                    $res = $payment->startRechargePayment($rc->toArray(), $method);
                    if ('redirect' === $res['type']) {
                        if ($ajax) {
                            return json(['ok' => true, 'type' => 'redirect', 'url' => (string) $res['url']]);
                        }
                        return redirect($res['url']);
                    }
                    if ('qr' === $res['type']) {
                        if ($ajax) {
                            return json([
                                'ok'       => true,
                                'type'     => 'qr',
                                'id'       => (int) $rc['id'],
                                'number'   => (string) $rc['number'],
                                'amount'   => (float) $rc['amount'],
                                'qr'       => (string) $res['qr'],
                                'poll_url' => fubi_url('account/recharges/' . (int) $rc['id'] . '/qr-status?method=' . rawurlencode($method)),
                            ]);
                        }
                        return redirect_to('account/recharges/' . (int) $rc['id'] . '/qr?method=' . rawurlencode($method));
                    }
                    if ('paid' === $res['type']) {
                        if ($ajax) {
                            return json(['ok' => true, 'type' => 'paid', 'message' => '充值成功']);
                        }
                        account_flash('success', '充值成功。');
                        return redirect_to('account/recharge');
                    }
                    $error = (string) ($res['msg'] ?? '支付发起失败');
                    if ($ajax) {
                        \app\model\Recharge::where('id', (int) $rc['id'])->update(['status' => 'cancelled']);
                        return json(['ok' => false, 'message' => $error], 400);
                    }
                }
            }
        }

        return $this->page('账户充值', 'recharge', array_merge(
            app(AccountService::class)->recharge($uid),
            [
                'error'    => $error,
                'methods'  => $payment->rechargeMethods(),
                'offline'  => true,
            ]
        ), 'recharge');
    }

    /** 充值二维码页。 */
    public function rechargeQr(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $rc  = \app\model\Recharge::find($id);
        if (!$rc || (int) $rc['user_id'] !== $uid) {
            return $this->page('充值单不存在', 'not-found', [], 'recharge', 404);
        }
        if ('paid' === (string) $rc['status']) {
            return redirect_to('account/recharge');
        }
        $method = (string) $this->request->get('method', 'alipay');
        if ('alipay' !== $method && !str_starts_with($method, 'plugin_')) {
            $method = 'alipay';
        }
        $cacheKey = 'recharge_qr_' . $id . '_' . md5($method);
        $cached = \think\facade\Cache::get($cacheKey);
        if (is_array($cached) && !empty($cached['qr'])) {
            $res = $cached;
        } else {
            $res = app(\app\service\PaymentService::class)->startRechargePayment($rc->toArray(), $method);
            if ('qr' === ($res['type'] ?? '') && !empty($res['qr'])) {
                \think\facade\Cache::set($cacheKey, $res, 60);
            }
        }
        if ('qr' !== ($res['type'] ?? '')) {
            account_flash('danger', (string) ($res['msg'] ?? '下单失败'));
            return redirect_to('account/recharge');
        }

        $isPlugin = str_starts_with($method, 'plugin_');
        return $this->page($isPlugin ? '扫码充值' : '支付宝充值', 'pay-qr', [
            'title'     => $isPlugin ? '扫码充值' : '支付宝扫码充值',
            'number'    => (string) $rc['number'],
            'amount'    => (float) $rc['amount'],
            'qr'        => (string) $res['qr'],
            'poll_url'  => fubi_url('account/recharges/' . $id . '/qr-status?method=' . rawurlencode($method)),
            'back_url'  => fubi_url('account/recharge'),
            'back_text' => '返回充值页',
        ], 'recharge');
    }

    /** 充值二维码轮询。 */
    public function rechargeQrStatus(int $id): Response
    {
        $uid = (int) $this->user()['id'];
        $rc  = \app\model\Recharge::find($id);
        if (!$rc || (int) $rc['user_id'] !== $uid) {
            return json(['paid' => false], 404);
        }
        if ('paid' === (string) $rc['status']) {
            return json(['paid' => true]);
        }
        $method = (string) $this->request->get('method', 'alipay');
        if (str_starts_with($method, 'plugin_')) {
            return json(['paid' => false]);
        }
        $paid = app(\app\service\PaymentService::class)->checkAlipay((string) $rc['number']);
        return json(['paid' => $paid]);
    }

    public function transactions(): Response
    {
        $uid  = (int) $this->user()['id'];
        $page = max(1, (int) $this->request->get('page', 1));
        $data = app(AccountService::class)->transactions($uid, $page);
        return $this->page('交易记录', 'transactions', [
            'rows'       => $data['rows'],
            'balance'    => balance($uid),
            'pager_page' => $data['page'],
            'pager_pages'=> $data['pages'],
        ], 'transactions');
    }

    public function refunds(): Response
    {
        $data = app(AccountService::class)->refunds((int) $this->user()['id']);
        return $this->page('退款历史', 'refunds', $data, 'refunds');
    }

    public function refundRequest(): Response
    {
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $res = app(AccountService::class)->requestRefund(
            (int) $this->user()['id'],
            (int) $this->request->post('invoice_id', 0),
            trim((string) $this->request->post('reason', ''))
        );
        account_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? '退款申请已提交,请等待后台审批。' : (string) $res['error']);
        return redirect_to('account/refunds');
    }

    public function tickets(): Response
    {
        $uid = (int) $this->user()['id'];
        return $this->page('工单列表', 'tickets', [
            'tickets' => app(TicketService::class)->userTickets($uid),
            'types'   => app(TicketService::class)->types(),
        ], 'tickets');
    }

    public function ticketNew(): Response
    {
        $uid        = (int) $this->user()['id'];
        $ticketSvc  = app(TicketService::class);
        $types      = $ticketSvc->types();
        $priorities = $ticketSvc->priorities();
        $serviceId  = (int) $this->request->get('service_id', 0);
        $subject    = '';
        $content    = '';
        $type       = isset($types[(string) $this->request->get('type', '')]) ? (string) $this->request->get('type') : 'tech';
        $priority   = 'normal';
        $error      = '';
        $departments = $ticketSvc->departments();
        $departmentId = (int) $this->request->get('department_id', 0);

        if ($serviceId) {
            $owned = Service::where('id', $serviceId)->where('user_id', $uid)->value('id');
            if (!$owned) {
                $serviceId = 0;
            }
        }

        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $subject   = trim((string) $this->request->post('subject', ''));
            $content   = trim((string) $this->request->post('content', ''));
            $type      = (string) $this->request->post('type', 'tech');
            $priority  = (string) $this->request->post('priority', 'normal');
            $serviceId = (int) $this->request->post('service_id', 0);
            $departmentId = (int) $this->request->post('department_id', 0);
            if ($serviceId) {
                $owned = Service::where('id', $serviceId)->where('user_id', $uid)->value('id');
                if (!$owned) {
                    $serviceId = 0;
                }
            }
            try {
                $res = $ticketSvc->create($uid, [
                    'subject'    => $subject,
                    'content'    => $content,
                    'type'       => $type,
                    'priority'   => $priority,
                    'service_id' => $serviceId,
                    'department_id' => $departmentId,
                ], $this->uploaded('attachments'));
                if ('' !== $res['warning']) {
                    account_flash('warning', $res['warning']);
                } else {
                    account_flash('success', '工单已提交,我们会尽快处理。');
                }
                return redirect_to('account/tickets/' . $res['id']);
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        return $this->page('提交工单', 'ticket-new', [
            'error'      => $error,
            'types'      => $types,
            'priorities' => $priorities,
            'subject'    => $subject,
            'content'    => $content,
            'type'       => $type,
            'priority'   => $priority,
            'service_id' => $serviceId,
            'departments' => $departments,
            'department_id' => $departmentId,
            'services'   => $this->ticketServiceChoices($uid),
        ], 'tickets');
    }

    /**
     * 可关联的产品/服务（排除已删除，按状态排序）。
     *
     * @return array<int,array{id:int,name:string,status:string,status_label:string}>
     */
    private function ticketServiceChoices(int $uid): array
    {
        $rows = Service::where('user_id', $uid)
            ->field('id,name,status,due_at')
            ->order('id', 'desc')
            ->limit(200)
            ->select()
            ->toArray();
        $weight = ['active' => 0, 'suspended' => 1, 'pending' => 2, 'terminated' => 9];
        $out    = [];
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            if ('terminated' === $status) {
                continue;
            }
            $out[] = [
                'id'           => (int) $row['id'],
                'name'         => (string) ($row['name'] ?? ('服务 #' . $row['id'])),
                'status'       => $status,
                'status_label' => (string) status_label($status),
                'weight'       => $weight[$status] ?? 5,
            ];
        }
        usort($out, static fn ($a, $b) => $a['weight'] <=> $b['weight'] ?: $b['id'] <=> $a['id']);
        foreach ($out as &$row) {
            unset($row['weight']);
        }
        unset($row);
        return $out;
    }

    public function ticketView(int $id): Response
    {
        $uid    = (int) $this->user()['id'];
        $ticket = app(TicketService::class)->getForUser($uid, $id);
        if (!$ticket) {
            return $this->page('工单不存在', 'not-found', [], 'tickets', 404);
        }
        return $this->page('工单 ' . $ticket['number'], 'ticket', [
            'ticket'      => $ticket,
            'messages'    => app(TicketService::class)->messages($id, false),
            'attachments' => app(AttachmentService::class)->ticketAttachments($id),
            'types'       => app(TicketService::class)->types(),
            'statuses'    => app(TicketService::class)->statuses(),
            'service'     => app(TicketService::class)->relatedService((int) ($ticket['service_id'] ?? 0), $uid),
        ], 'tickets');
    }

    public function ticketReply(int $id): Response
    {
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $uid = (int) $this->user()['id'];
        try {
            $res = app(TicketService::class)->replyCustomer(
                $uid,
                $id,
                trim((string) $this->request->post('content', '')),
                $this->uploaded('attachments')
            );
            if ('' !== $res['warning']) {
                account_flash('warning', $res['warning']);
            } else {
                account_flash('success', '回复已发送。');
            }
        } catch (\Throwable $e) {
            account_flash('danger', $e->getMessage());
        }
        return redirect_to('account/tickets/' . $id);
    }

    public function ticketClose(int $id): Response
    {
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        try {
            app(TicketService::class)->closeCustomer((int) $this->user()['id'], $id);
            account_flash('success', '工单已关闭。');
        } catch (\Throwable $e) {
            account_flash('danger', $e->getMessage());
        }
        return redirect_to('account/tickets/' . $id);
    }

    public function ticketAttachment(int $id, int $attachmentId): Response
    {
        $ticket = app(TicketService::class)->getForUser((int) $this->user()['id'], $id);
        if (!$ticket) {
            return response('附件不存在', 404);
        }
        try {
            $file = app(AttachmentService::class)->ticketFile($attachmentId, $id);
        } catch (\Throwable $e) {
            return response('附件不存在', 404);
        }
        $inline = 0 === strpos($file['mime'], 'image/') || 'application/pdf' === $file['mime'];
        return $this->fileResponse($file['content'], $file['mime'], $file['name'], $inline);
    }

    public function profile(): Response
    {
        $uid   = (int) $this->user()['id'];
        $user  = $this->user();
        $error = '';
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $res = app(AccountService::class)->updateProfile($uid, (string) $this->request->post('display_name', ''));
            if ($res['ok']) {
                account_flash('success', '个人信息已更新。');
                return redirect_to('account/profile');
            }
            $error = (string) $res['error'];
        }
        return $this->page('个人信息', 'profile', [
            'user'    => $user,
            'error'   => $error,
            'balance' => balance($uid),
        ], 'profile');
    }

    public function security(): Response
    {
        $error   = '';
        $phoneMsg = '';
        $user    = $this->user();
        $sms     = app(\app\service\SmsService::class);
        $mail    = app(\app\service\MailService::class);
        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $action = (string) $this->request->post('action', '');
            if ('bind_phone' === $action) {
                $res = $this->auth->bindPhone(
                    $user,
                    (string) $this->request->post('phone', ''),
                    (string) $this->request->post('phone_code', '')
                );
                if ($res['ok']) {
                    account_flash('success', '手机号已绑定。');
                    return redirect_to('account/security');
                }
                $error = (string) $res['error'];
            } elseif ('bind_email' === $action) {
                $res = $this->auth->bindEmail(
                    $user,
                    (string) $this->request->post('email', ''),
                    (string) $this->request->post('email_code', '')
                );
                if ($res['ok']) {
                    account_flash('success', '邮箱已绑定。');
                    return redirect_to('account/security');
                }
                $error = (string) $res['error'];
            } elseif ('unbind_phone' === $action) {
                $res = $this->auth->unbindPhone($user, (string) $this->request->post('current_password', ''));
                if ($res['ok']) {
                    account_flash('success', '手机号已解绑。');
                    return redirect_to('account/security');
                }
                $error = (string) $res['error'];
            } elseif ('unbind_wechat' === $action) {
                app(\app\service\WechatService::class)->unbind((int) $user['id']);
                account_flash('success', '微信已解绑。');
                return redirect_to('account/security');
            } else {
                $res = $this->auth->changePassword(
                    $user,
                    (string) $this->request->post('current_password', ''),
                    (string) $this->request->post('new_password', ''),
                    (string) $this->request->post('confirm_password', '')
                );
                if ($res['ok']) {
                    account_flash('success', '密码已更新。');
                    return redirect_to('account/security');
                }
                $error = (string) $res['error'];
            }
        }
        $wechatSvc = app(\app\service\WechatService::class);
        return $this->page('安全中心', 'security', [
            'error'          => $error,
            'user'           => $this->user(),
            'sms_enabled'    => $sms->enabled() && $sms->isConfigured(),
            'mail_enabled'   => $mail->isConfigured(),
            'wechat_enabled' => $wechatSvc->enabled() && $wechatSvc->isConfigured(),
            'wechat_binding' => $wechatSvc->userBinding((int) $this->user()['id']),
        ], 'security');
    }

    public function realname(): Response
    {
        $uid   = (int) $this->user()['id'];
        $view  = app(AccountService::class)->realnameView($uid);
        $error = '';
        $baidu = app(\app\service\BaiduRealnameService::class);
        $alipay = app(\app\service\AlipayRealnameService::class);
        $pluginSvc = app(\app\service\PluginService::class);
        $activeProvider = $pluginSvc->firstEnabled('realname');
        $realnamePlugin = null;
        if ('' !== $activeProvider && !in_array($activeProvider, ['baidu', 'alipay', 'aliyun', 'tencent'], true)) {
            try {
                $realnamePlugin = $pluginSvc->make('realname', $activeProvider);
            } catch (\Throwable $e) {
                $realnamePlugin = null;
            }
        }
        $baiduOn = $baidu->isReady() && 'baidu' === $baidu->provider();
        $alipayOn = 'alipay' === $activeProvider && $alipay->isReady();
        $pluginReady = false;
        if ($realnamePlugin) {
            try {
                $pluginReady = $realnamePlugin->isConfigured();
            } catch (\Throwable $e) {
                $pluginReady = false;
            }
        }
        $autoOn = $baiduOn || $alipayOn || $pluginReady;
        $view['baidu_on'] = (bool) $autoOn;
        $view['alipay_on'] = (bool) $alipayOn;
        $view['verify_mode'] = $alipayOn ? 'alipay' : ( $baiduOn ? $baidu->mode() : '' );

        // 待完成的支付宝认证：生成扫码地址，供页面展示并轮询结果。
        $view['alipay_qr'] = '';
        $view['alipay_error'] = '';
        if ( $alipayOn && ! empty( $view['record'] ) && 'pending' === ( $view['status'] ?? '' ) && 'alipay' === ( $view['record']['verify_source'] ?? '' ) ) {
            try {
                $view['alipay_qr'] = $alipay->certifyUrl( (string) $view['record']['certify_id'] );
            } catch ( \Throwable $e ) {
                $view['alipay_error'] = $e->getMessage();
            }
        }

        if ($this->request->isPost()) {
            if ($guard = $this->csrfGuard()) {
                return $guard;
            }
            $view['form'] = [
                'type'         => (string) $this->request->post('type', 'personal'),
                'real_name'    => trim((string) $this->request->post('real_name', '')),
                'id_type'      => (string) $this->request->post('id_type', 'id_card'),
                'phone'        => trim((string) $this->request->post('phone', '')),
                'company_name' => trim((string) $this->request->post('company_name', '')),
            ];
            $res = app(RealnameService::class)->submit($uid, [
                'type'         => $view['form']['type'],
                'real_name'    => $view['form']['real_name'],
                'id_type'      => $view['form']['id_type'],
                'phone'        => $view['form']['phone'],
                'company_name' => $view['form']['company_name'],
                'id_number'    => trim((string) $this->request->post('id_number', '')),
                'face_token'   => trim((string) $this->request->post('face_token', '')),
            ], $this->request->file('id_front'), $this->request->file('id_back'), $this->request->file('face_photo'));
            if ($res['ok']) {
                if (!empty($res['auto_approved'])) {
                    account_flash('success', '实名认证已通过，可以正常下单了。');
                } elseif (!empty($res['alipay'])) {
                    account_flash('success', '认证已发起，请使用支付宝扫描二维码完成认证。');
                } elseif ('rejected' === ($res['status'] ?? '')) {
                    account_flash('danger', '实名核验未通过：' . (string) ($res['reason'] ?? '请检查资料后重新提交'));
                } else {
                    account_flash('success', '实名资料已提交,请等待后台审核。');
                }
                return redirect_to('account/realname');
            }
            $error = (string) $res['error'];
            $view['record'] = app(RealnameService::class)->record($uid);
            $view['status'] = app(RealnameService::class)->status($uid);
        }

        return $this->page('实名认证', 'realname', array_merge($view, ['error' => $error]), 'realname');
    }

    /** 轮询支付宝实名认证结果。 */
    public function realnameAlipayStatus(): Response
    {
        $uid = (int) $this->user()['id'];
        $res = app(RealnameService::class)->refreshAlipay($uid);
        return json($res);
    }

    /** 重新发起支付宝实名认证（删除未完成的扫码记录）。 */
    public function realnameAlipayReset(): Response
    {
        if ($guard = $this->csrfGuard()) {
            return $guard;
        }
        $uid = (int) $this->user()['id'];
        app(RealnameService::class)->resetAlipay($uid);
        account_flash('success', '已清除未完成的支付宝认证，请重新提交。');
        return redirect_to('account/realname');
    }

    /** 生成扫码拍摄 token，返回二维码内容地址。 */
    public function faceToken(): Response
    {
        if (!$this->auth->verifyCsrf()) {
            return json(['ok' => false, 'message' => '安全校验失败，请刷新页面后重试'], 403);
        }
        $uid = (int) $this->user()['id'];
        $res = app(FaceCaptureService::class)->create($uid);
        return json($res);
    }

    /** 轮询手机端拍摄结果。 */
    public function faceTokenStatus(string $token): Response
    {
        $uid   = (int) $this->user()['id'];
        $svc   = app(FaceCaptureService::class);
        $row   = $svc->find($token);
        if (!$row || (int) $row['uid'] !== $uid) {
            return json(['status' => 'expired']);
        }
        if ('done' !== $row['status']) {
            return json(['status' => 'pending']);
        }
        return json([
            'status'  => 'done',
            'preview' => fubi_url('account/realname/face-preview/' . $token),
        ]);
    }

    /** 桌面端预览手机拍好的照片。 */
    public function facePreview(string $token): Response
    {
        $uid  = (int) $this->user()['id'];
        $path = app(FaceCaptureService::class)->preview($token, $uid);
        if (null === $path) {
            return json(['message' => '照片不存在'], 404);
        }
        try {
            $file = app(AttachmentService::class)->realnamePathFile($path);
        } catch (\Throwable $e) {
            return json(['message' => $e->getMessage()], 404);
        }
        return response($file['content'], 200, [
            'Content-Type'   => $file['mime'],
            'Cache-Control'  => 'no-store',
            'Content-Length' => (string) strlen($file['content']),
        ]);
    }

    /** 手机端扫码落地页（公开，靠 token 鉴权）。 */
    public function faceCapture(string $token): Response
    {
        $svc = app(FaceCaptureService::class);
        $row = $svc->find($token);
        if (!$row) {
            return response(view_render('realname-capture', [
                'token'  => $token,
                'state'  => 'expired',
                'error'  => '',
            ]), 410);
        }

        $error = '';
        $state = 'done' === $row['status'] ? 'done' : 'form';

        if ($this->request->isPost()) {
            $res = $svc->upload($token, $this->request->file('face_photo'));
            if ($res['ok']) {
                $state = 'done';
            } else {
                $error = (string) $res['error'];
                $state = 'form';
            }
        }

        return response(view_render('realname-capture', [
            'token' => $token,
            'state' => $state,
            'error' => $error,
        ]));
    }

    /** H5 意愿核身：发起流程，返回百度 H5 地址。 */
    public function realnameH5Start(): Response
    {
        if (!$this->auth->verifyCsrf()) {
            return json(['ok' => false, 'message' => '安全校验失败，请刷新页面后重试'], 403);
        }
        $uid = (int) $this->user()['id'];
        $res = app(RealnameService::class)->startH5(
            $uid,
            (string) $this->request->post('real_name', ''),
            (string) $this->request->post('id_number', ''),
            (string) $this->request->post('phone', ''),
            (string) $this->request->post('type', 'personal')
        );
        return json($res, $res['ok'] ? 200 : 400);
    }

    /** H5 意愿核身：轮询结果。 */
    public function realnameH5Status(string $token): Response
    {
        $res = app(RealnameService::class)->pollH5($token);
        return json($res);
    }

    /** 手机端核身结束后落地页（公开，凭一次性 token）。 */
    public function realnameH5Done(): Response
    {
        $token = (string) $this->request->get('token', '');
        $state = 'success' === (string) $this->request->get('state', '') ? 'success' : 'failed';
        $msg   = '';

        if ('' !== $token && preg_match('/^[A-Za-z0-9]{8,64}$/', $token)) {
            $res = app(RealnameService::class)->pollH5($token);
            $msg = (string) ($res['msg'] ?? '');
            $map = ['passed' => 'success', 'done' => 'success', 'failed' => 'failed', 'pending' => 'pending', 'expired' => 'failed'];
            $state = $map[ (string) ($res['state'] ?? '') ] ?? $state;
        }

        return response(view_render('realname-h5-done', [
            'state' => $state,
            'msg'   => $msg,
        ]));
    }

    public function help(): Response
    {
        return $this->page('帮助中心', 'help', app(AccountService::class)->help(), 'help');
    }
}
