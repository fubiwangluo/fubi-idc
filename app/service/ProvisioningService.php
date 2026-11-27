<?php
declare(strict_types=1);

namespace app\service;

use app\model\Invoice;
use app\model\Order;
use app\model\Service;
use app\model\Supplier;
use think\facade\Db;

/**
 * 上游商品同步与服务器开通/续费/暂停/删除。
 */
class ProvisioningService
{
    public function __construct(private ProductSyncService $sync)
    {
    }

    public function supplier(int $id): ?array
    {
        $row = Supplier::find($id);
        return $row ? $row->toArray() : null;
    }

    public function provision(int $sid): void
    {
        $svc = $this->service($sid);
        if (!$svc) {
            return;
        }
        if (!empty($svc['upstream_host_id']) && in_array($svc['status'], ['active', 'suspended'], true)) {
            return;
        }
        $sup = $this->supplier((int) $svc['supplier_id']);
        if (!$sup) {
            Service::where('id', $sid)->update([
                'sync_status' => 'failed',
                'sync_error'  => '未绑定供应商',
                'notes'       => '等待人工开通(未绑定供应商)',
            ]);
            return;
        }
        if (!(int) $sup['auto_provision']) {
            Service::where('id', $sid)->update([
                'sync_status' => 'pending',
                'notes'       => '等待人工开通(供应商未开启自动开通)',
            ]);
            return;
        }

        try {
            $product = (int) $svc['product_id'] > 0 ? \app\model\Product::find((int) $svc['product_id']) : null;
            $productArr = $product ? $product->toArray() : [];
            $extra   = $this->buildExtra($productArr, $svc);
            $svc['cycle'] = $this->upstreamCycle($svc, $productArr);
            $res     = (new MofangService($sup))->create($svc, $extra);

            $status = 'active' === $res['status'] ? 'active' : 'pending';
            $notes  = (string) ($res['msg'] ?? '');
            Service::where('id', $sid)->update([
                'upstream_host_id'    => (string) ($res['upstream_host_id'] ?: ''),
                'upstream_order_id'   => (string) ($res['upstream_order_id'] ?? ''),
                'upstream_invoice_id' => (string) ($res['upstream_invoice_id'] ?? ''),
                'status'              => $status,
                'sync_status'         => $res['paid'] ? 'synced' : 'failed',
                'sync_error'          => $res['paid'] ? '' : mb_substr($notes, 0, 500),
                'last_sync_at'        => date('Y-m-d H:i:s'),
                'notes'               => $notes,
            ]);
            $this->writeBackInvoice($svc, $res);
            // 开通成功后记录一次实例快照（区域/系统/CPU/内存），之后不再反复拉取。
            if ('active' === $status) {
                try {
                    $this->refreshSnapshot($sid);
                } catch (\Throwable $e) {
                    // 快照失败不影响开通结果。
                }
                try {
                    $fresh = Service::find($sid);
                    if ($fresh) {
                        app(NotificationService::class)->serviceInstalled($fresh->toArray());
                    }
                } catch (\Throwable $e) {
                    // 通知失败不影响开通结果。
                }
            }
        } catch (\Throwable $e) {
            $msg = mb_substr($e->getMessage(), 0, 500);
            Service::where('id', $sid)->update([
                'sync_status'  => 'failed',
                'sync_error'   => $msg,
                'last_sync_at' => date('Y-m-d H:i:s'),
                'notes'        => '自动开通失败:' . $msg,
            ]);
            $this->writeBackInvoice($svc, ['msg' => $msg, 'paid' => false]);
        }
    }

    /**
     * 上游商品只按它自己的计费周期报价，下单/续费时优先使用商品的上游周期。
     */
    private function upstreamCycle(array $service, array $product): string
    {
        $billing      = app(BillingService::class);
        $serviceCycle = $billing->normalizeCycle((string) ($service['cycle'] ?? 'monthly'));
        $purchase     = json_decode((string) ($product['purchase_options'] ?? ''), true);

        if (is_array($purchase) && is_array($purchase['cycles'] ?? null)) {
            foreach ($purchase['cycles'] as $c) {
                $upCycle = (string) ($c['billingcycle'] ?? '');
                // 服务记录用本地周期键（annual），上游用 annually，需要归一化后比较。
                if ('' !== $upCycle && $billing->normalizeCycle($upCycle) === $serviceCycle) {
                    return $upCycle;
                }
            }
        }

        $cycle = (string) ($product['upstream_cycle'] ?? '');
        return '' !== $cycle ? $cycle : $serviceCycle;
    }

    /**
     * 从商品原始数据里提取上游需要的自定义字段/配置项。
     */
    private function buildExtra(array $product, array $service = []): array
    {
        $config = json_decode((string) ($service['config_options'] ?? ''), true);
        $custom = json_decode((string) ($service['custom_fields'] ?? ''), true);

        // 只提交商品真实声明的自定义字段，避免上游报「自定义字段项不存在」。
        $purchase = json_decode((string) ($product['purchase_options'] ?? ''), true);
        $declared = is_array($purchase['custom_fields'] ?? null) ? $purchase['custom_fields'] : [];
        $allowed  = [];
        foreach ($declared as $field) {
            if (isset($field['id'])) {
                $allowed[(string) $field['id']] = true;
            }
            if (!empty($field['name'])) {
                $allowed[(string) $field['name']] = true;
            }
        }
        $filtered = [];
        if (is_array($custom)) {
            foreach ($custom as $key => $value) {
                if (isset($allowed[(string) $key])) {
                    $filtered[(string) $key] = $value;
                }
            }
        }

        $extra  = [
            'config_options'     => is_array($config) ? $config : [],
            'self_defined_field' => $filtered,
            'host'               => (string) ($service['username'] ?? ''),
            'password'           => (string) ($service['password'] ?? ''),
        ];
        if ($extra['config_options'] || $extra['self_defined_field']) {
            return $extra;
        }

        $raw = json_decode((string) ($product['raw'] ?? ''), true);
        if (!is_array($raw)) {
            return $extra;
        }
        if (!empty($raw['self_defined_field']) && is_array($raw['self_defined_field'])) {
            foreach ($raw['self_defined_field'] as $field) {
                $name = (string) ($field['field_name'] ?? ($field['name'] ?? ''));
                if ('' !== $name && isset($field['value'])) {
                    $extra['self_defined_field'][$name] = $field['value'];
                }
            }
        }
        return $extra;
    }

    private function writeBackInvoice(array $svc, array $res): void
    {
        $orderId   = (int) ($svc['order_id'] ?? 0);
        $invoiceId = (int) ($svc['invoice_id'] ?? 0);
        $data = [
            'upstream_order_id'   => (string) ($res['upstream_order_id'] ?? ''),
            'upstream_invoice_id' => (string) ($res['upstream_invoice_id'] ?? ''),
            'upstream_status'     => (string) ($res['status'] ?? ''),
            'sync_error'          => empty($res['paid']) ? mb_substr((string) ($res['msg'] ?? ''), 0, 500) : '',
        ];
        if ($orderId > 0) {
            Order::where('id', $orderId)->update($data);
        }
        if ($invoiceId > 0) {
            Invoice::where('id', $invoiceId)->update($data);
        }
    }

    public function renewUpstream(int $sid, int $months, string $cycle = ''): void
    {
        $svc = $this->service($sid);
        if (!$svc) {
            return;
        }
        $sup = $this->supplier((int) $svc['supplier_id']);
        if (!$sup) {
            return;
        }
        if (empty($svc['upstream_host_id'])) {
            Service::where('id', $sid)->update([
                'sync_status' => 'failed',
                'sync_error'  => '服务缺少上游主机 ID，无法同步续费',
                'notes'       => '本地已续费，但缺少上游主机 ID，请人工处理',
            ]);
            return;
        }
        try {
            $product = (int) $svc['product_id'] > 0 ? \app\model\Product::find((int) $svc['product_id']) : null;
            $svc['cycle'] = $this->upstreamCycle($svc, $product ? $product->toArray() : []);
            $res = (new MofangService($sup))->renew($svc, $months, (string) $svc['cycle']);
            $update = [
                'upstream_order_id'   => (string) ($res['upstream_order_id'] ?? ''),
                'upstream_invoice_id' => (string) ($res['upstream_invoice_id'] ?? ''),
                'sync_status'         => $res['paid'] ? 'synced' : 'failed',
                'sync_error'          => $res['paid'] ? '' : mb_substr((string) ($res['msg'] ?? ''), 0, 500),
                'last_sync_at'        => date('Y-m-d H:i:s'),
                'notes'               => $res['paid'] ? '' : (string) ($res['msg'] ?? ''),
            ];
            $nextDue = (string) ($res['next_due'] ?? '');
            if ('' !== $nextDue) {
                $ts = is_numeric($nextDue) ? (int) $nextDue : strtotime($nextDue);
                if ($ts && $ts > time()) {
                    $update['due_at'] = date('Y-m-d H:i:s', $ts);
                }
            }
            Service::where('id', $sid)->update($update);
            $this->writeBackInvoice($svc, $res);
        } catch (\Throwable $e) {
            $msg = mb_substr($e->getMessage(), 0, 500);
            Service::where('id', $sid)->update([
                'sync_status'  => 'failed',
                'sync_error'   => $msg,
                'last_sync_at' => date('Y-m-d H:i:s'),
                'notes'        => '续费已到账,但上游续费失败:' . $msg,
            ]);
        }
    }

    public function action(array $supplier, array $service, string $action): void
    {
        (new MofangService($supplier))->action($service, $action);
    }

    /**
     * 主机电源 / 控制台操作。
     *
     * @return array{ok:bool,msg:string,data:array}
     */
    public function power(int $sid, string $func, array $extra = []): array
    {
        $svc = $this->service($sid);
        if (!$svc) {
            throw new \RuntimeException('服务不存在');
        }
        $sup = $this->supplier((int) $svc['supplier_id']);
        if (!$sup) {
            throw new \RuntimeException('服务未绑定供应商');
        }
        if ('' === (string) $svc['upstream_host_id']) {
            throw new \RuntimeException('服务缺少上游主机 ID，无法操作');
        }
        $res = (new MofangService($sup))->power($svc, $func, $extra);
        if (empty($res['ok'])) {
            throw new \RuntimeException($res['msg'] ?: '上游操作失败');
        }
        return $res;
    }

    /**
     * 解析服务对应的上游客户端。
     *
     * @return array{0:array,1:array,2:MofangService}
     */
    private function upstream(int $sid): array
    {
        $svc = $this->service($sid);
        if (!$svc) {
            throw new \RuntimeException('服务不存在');
        }
        $sup = $this->supplier((int) $svc['supplier_id']);
        if (!$sup) {
            throw new \RuntimeException('服务未绑定供应商');
        }
        if ('' === (string) ($svc['upstream_host_id'] ?? '')) {
            throw new \RuntimeException('服务缺少上游主机 ID，无法操作');
        }
        return [$svc, $sup, new MofangService($sup)];
    }

    /**
     * @return array<int,array>
     */
    public function snapshots(int $sid): array
    {
        [$svc, , $client] = $this->upstream($sid);
        return $client->snapshots($svc);
    }

    public function snapshotCreate(int $sid, string $name = '', string $description = ''): array
    {
        [$svc, , $client] = $this->upstream($sid);
        $res = $client->snapshotCreate($svc, ['name' => $name, 'description' => $description]);
        if (empty($res['ok'])) {
            throw new \RuntimeException($res['msg'] ?: '创建快照失败');
        }
        return $res;
    }

    public function snapshotRestore(int $sid, int $snapshotId): array
    {
        [$svc, , $client] = $this->upstream($sid);
        $res = $client->snapshotRestore($svc, $snapshotId);
        if (empty($res['ok'])) {
            throw new \RuntimeException($res['msg'] ?: '恢复快照失败');
        }
        return $res;
    }

    public function snapshotDelete(int $sid, int $snapshotId): array
    {
        [$svc, , $client] = $this->upstream($sid);
        $res = $client->snapshotDelete($svc, $snapshotId);
        if (empty($res['ok'])) {
            throw new \RuntimeException($res['msg'] ?: '删除快照失败');
        }
        return $res;
    }

    /**
     * @return array<int,array>
     */
    public function backups(int $sid): array
    {
        [$svc, , $client] = $this->upstream($sid);
        return $client->backups($svc);
    }

    public function backupCreate(int $sid, string $name = '', string $description = ''): array
    {
        [$svc, , $client] = $this->upstream($sid);
        $res = $client->backupCreate($svc, ['name' => $name, 'description' => $description]);
        if (empty($res['ok'])) {
            throw new \RuntimeException($res['msg'] ?: '创建备份失败');
        }
        return $res;
    }

    public function backupRestore(int $sid, int $backupId): array
    {
        [$svc, , $client] = $this->upstream($sid);
        $res = $client->backupRestore($svc, $backupId);
        if (empty($res['ok'])) {
            throw new \RuntimeException($res['msg'] ?: '恢复备份失败');
        }
        return $res;
    }

    public function backupDelete(int $sid, int $backupId): array
    {
        [$svc, , $client] = $this->upstream($sid);
        $res = $client->backupDelete($svc, $backupId);
        if (empty($res['ok'])) {
            throw new \RuntimeException($res['msg'] ?: '删除备份失败');
        }
        return $res;
    }

    /**
     * 安全组列表 + 当前绑定。
     *
     * @return array{groups:array,current:int,current_name:string}
     */
    public function securityGroups(int $sid): array
    {
        [$svc, , $client] = $this->upstream($sid);
        $groups  = $client->securityGroups($svc);
        $current = 0;
        $name    = '';
        $host    = $this->hostInfo($sid);
        $raw     = $host['security_group'] ?? null;
        if (is_array($raw)) {
            $current = (int) ($raw['id'] ?? 0);
            $name    = (string) ($raw['name'] ?? '');
        } elseif (is_numeric($raw)) {
            $current = (int) $raw;
        }
        if ($current <= 0) {
            $current = (int) ($host['security_group_id'] ?? 0);
        }
        if ('' === $name && $current > 0) {
            foreach ($groups as $group) {
                if ((int) ($group['id'] ?? 0) === $current) {
                    $name = (string) ($group['name'] ?? '');
                    break;
                }
            }
        }
        return ['groups' => $groups, 'current' => $current, 'current_name' => $name];
    }

    public function securityGroupCreate(int $sid, string $name, string $description = ''): array
    {
        [$svc, , $client] = $this->upstream($sid);
        $res = $client->securityGroupCreate($svc, ['name' => $name, 'description' => $description]);
        if (empty($res['ok'])) {
            throw new \RuntimeException($res['msg'] ?: '创建安全组失败');
        }
        return $res;
    }

    public function securityGroupDelete(int $sid, int $groupId): array
    {
        [$svc, , $client] = $this->upstream($sid);
        $res = $client->securityGroupDelete($svc, $groupId);
        if (empty($res['ok'])) {
            throw new \RuntimeException($res['msg'] ?: '删除安全组失败');
        }
        return $res;
    }

    /**
     * @return array<int,array>
     */
    public function securityGroupRules(int $sid, int $groupId): array
    {
        [$svc, , $client] = $this->upstream($sid);
        return $client->securityGroupRules($svc, $groupId);
    }

    public function securityGroupRuleCreate(int $sid, int $groupId, array $data): array
    {
        [$svc, , $client] = $this->upstream($sid);
        $res = $client->securityGroupRuleCreate($svc, $groupId, $data);
        if (empty($res['ok'])) {
            throw new \RuntimeException($res['msg'] ?: '创建安全组规则失败');
        }
        return $res;
    }

    public function securityGroupRuleDelete(int $sid, int $groupId, int $ruleId): array
    {
        [$svc, , $client] = $this->upstream($sid);
        $res = $client->securityGroupRuleDelete($svc, $groupId, $ruleId);
        if (empty($res['ok'])) {
            throw new \RuntimeException($res['msg'] ?: '删除安全组规则失败');
        }
        return $res;
    }

    public function securityGroupAttach(int $sid, int $groupId): array
    {
        [$svc, , $client] = $this->upstream($sid);
        $res = $client->securityGroupAttach($svc, $groupId);
        if (empty($res['ok'])) {
            throw new \RuntimeException($res['msg'] ?: '绑定安全组失败');
        }
        return $res;
    }

    public function securityGroupDetach(int $sid, int $groupId): array
    {
        [$svc, , $client] = $this->upstream($sid);
        $res = $client->securityGroupDetach($svc, $groupId);
        if (empty($res['ok'])) {
            throw new \RuntimeException($res['msg'] ?: '解绑安全组失败');
        }
        return $res;
    }

    /**
     * 实例的实际配置（只读本地，不再实时请求上游）。
     *
     * 优先级：
     * 1. 下单时记录的实际配置快照（config_snapshot）
     * 2. 上游实例快照（导入或开通成功时写入：区域/系统/CPU/内存）
     * 3. 购买时选择的配置项（config_options）
     *
     * @return array<int,array{label:string,value:string}>
     */
    public function configChips(int $sid): array
    {
        $svc = $this->service($sid);
        if (!$svc) {
            return [];
        }

        $chips = [];
        $seen  = [];
        $push  = static function (string $label, string $value) use (&$chips, &$seen): void {
            $value = trim($value);
            $label = trim($label);
            if ('' === $label || '' === $value || isset($seen[$label])) {
                return;
            }
            if (in_array($value, ['系统盘', '数据盘', '带宽', '流入带宽', '快照数量', '备份数量', 'IPv4数量', 'IPv6数量', 'IP数量'], true)) {
                return;
            }
            if (0 === strpos($value, '不支持') || 0 === strpos($value, '不限制')) {
                return;
            }
            $seen[$label] = true;
            $chips[]      = ['label' => $label, 'value' => $value];
        };

        // 1. 下单时的配置快照
        foreach ((array) json_decode((string) ($svc['config_snapshot'] ?? ''), true) as $row) {
            if (is_array($row)) {
                $push((string) ($row['label'] ?? ''), (string) ($row['value'] ?? ''));
            }
        }

        // 2. 上游实例快照（导入/开通时写入）
        $snap = json_decode((string) ($svc['host_snapshot'] ?? ''), true);
        if (is_array($snap)) {
            $push('区域', (string) ($snap['area'] ?? ''));
            $push('系统', (string) ($snap['os'] ?? ''));
            $push('CPU', (string) ($snap['cpu'] ?? ''));
            $push('内存', (string) ($snap['memory'] ?? ''));
        }

        // 3. 购买时选择的配置项
        $chosen = json_decode((string) ($svc['config_options'] ?? ''), true);
        if (is_array($chosen) && $chosen) {
            foreach (app(ProductSyncService::class)->describeConfig((int) $svc['product_id'], $chosen) as $row) {
                $push((string) $row['label'], (string) $row['value']);
            }
        }

        return $chips;
    }

    /**
     * 开通成功 / 导入时写入一次实例快照（不作为定时任务反复拉取）。
     */
    public function refreshSnapshot(int $sid): array
    {
        $svc = $this->service($sid);
        if (!$svc || '' === (string) $svc['upstream_host_id']) {
            return [];
        }
        $host = $this->hostInfo($sid);
        if (!$host) {
            return [];
        }
        $snapshot = [
            'area'   => trim(str_replace('^', ' ', (string) ($host['area'] ?? ''))),
            'os'     => trim(str_replace('^', ' ', (string) ($host['os'] ?? ''))),
            'cpu'    => (string) ($host['cpu'] ?? ''),
            'memory' => (string) ($host['memory'] ?? ''),
            'status' => (string) ($host['domainstatus_desc'] ?? ''),
            'at'     => date('Y-m-d H:i:s'),
        ];
        \app\model\Service::where('id', $sid)->update([
            'host_snapshot'    => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
            'host_snapshot_at' => date('Y-m-d H:i:s'),
        ]);
        return $snapshot;
    }

    /**
     * 重置实例密码（上游 func=crack_pass）。
     */
    public function resetPassword(int $sid, string $password): array
    {
        $password = trim($password);
        if (mb_strlen($password) < 8) {
            throw new \RuntimeException('密码至少 8 位');
        }
        $res = $this->power($sid, 'crack_pass', ['password' => $password]);
        \app\model\Service::where('id', $sid)->update(['password' => $password]);
        return $res;
    }

    /**
     * 可重装的系统列表（来自商品的下拉配置项）。
     *
     * @return array<int,array{family:string,id:string,version:string,os:string}>
     */
    public function osOptions(int $sid): array
    {
        $svc = $this->service($sid);
        if (!$svc) {
            return [];
        }
        $product = (int) $svc['product_id'] > 0 ? \app\model\Product::find((int) $svc['product_id']) : null;
        if (!$product) {
            return [];
        }
        $purchase = json_decode((string) $product['purchase_options'], true);
        if (!is_array($purchase) || empty($purchase['options'])) {
            // 历史导入的服务没有缓存购买选项，实时向上游取一次。
            try {
                $purchase = app(ProductSyncService::class)->purchaseOptions((int) $product['id']);
            } catch (\Throwable $e) {
                $purchase = [];
            }
        }
        $out = [];
        foreach ((array) ($purchase['options'] ?? []) as $opt) {
            if ('grouped' !== ($opt['kind'] ?? '') && !preg_match('/操作系统|系统/u', (string) ($opt['name'] ?? ''))) {
                continue;
            }
            foreach ((array) ($opt['subs'] ?? []) as $sub) {
                $family  = (string) ($sub['group'] ?? '');
                $version = (string) ($sub['name'] ?? '');
                $id      = (string) ($sub['id'] ?? '');
                if ('' === $id || '' === $version) {
                    continue;
                }
                $out[] = [
                    'family'  => $family,
                    'id'      => $id,
                    'version' => $version,
                    'os'      => '' !== $family ? $family . '^' . $version : $version,
                    'option'  => (string) ($opt['id'] ?? ''),
                ];
            }
        }
        return $out;
    }

    /**
     * 重装系统。
     */
    public function reinstall(int $sid, string $os, string $osName = '', string $optionId = '', string $subId = ''): array
    {
        if ('' === trim($os)) {
            throw new \RuntimeException('请选择要安装的系统');
        }
        return $this->power($sid, 'reinstall', array_filter([
            'os'        => $os,
            'os_name'   => $osName,
            'option_id' => $optionId,
            'sub_id'    => $subId,
        ], static fn ($v) => '' !== $v));
    }

    /**
     * 上游主机详情（系统、区域、配置等）。
     */
    public function hostInfo(int $sid): array
    {
        $svc = $this->service($sid);
        if (!$svc || '' === (string) $svc['upstream_host_id']) {
            return [];
        }
        $sup = $this->supplier((int) $svc['supplier_id']);
        if (!$sup) {
            return [];
        }
        try {
            return (new MofangService($sup))->hostInfo((int) $svc['upstream_host_id']);
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * 监控数据：cpu / memory / disk / flow
     *
     * @return array{unit:string,labels:array,series:array}
     */
    public function monitor(int $sid, string $type): array
    {
        $type = in_array($type, ['cpu', 'memory', 'disk', 'flow'], true) ? $type : 'cpu';
        $svc  = $this->service($sid);
        if (!$svc || '' === (string) $svc['upstream_host_id']) {
            return ['unit' => '', 'labels' => [], 'series' => []];
        }
        $sup = $this->supplier((int) $svc['supplier_id']);
        if (!$sup) {
            return ['unit' => '', 'labels' => [], 'series' => []];
        }
        try {
            $data = (new MofangService($sup))->monitor((int) $svc['upstream_host_id'], $type);
        } catch (\Throwable $e) {
            return ['unit' => '', 'labels' => [], 'series' => []];
        }

        // 抽样到最多 120 个点，降低前端渲染压力。
        foreach ($data['series'] as &$s) {
            $points = (array) ($s['points'] ?? []);
            $n      = count($points);
            if ($n > 120) {
                $step   = (int) ceil($n / 120);
                $kept   = [];
                for ($i = 0; $i < $n; $i += $step) {
                    $kept[] = $points[$i];
                }
                $points     = $kept;
                $s['points'] = $points;
            }
        }
        unset($s);
        return $data;
    }

    /**
     * @return array{status:string,label:string}
     */
    public function status(int $sid): array
    {
        $svc = $this->service($sid);
        if (!$svc || '' === (string) $svc['upstream_host_id']) {
            return ['status' => 'unknown', 'label' => ''];
        }
        $sup = $this->supplier((int) $svc['supplier_id']);
        if (!$sup) {
            return ['status' => 'unknown', 'label' => ''];
        }
        try {
            return (new MofangService($sup))->status($svc);
        } catch (\Throwable $e) {
            return ['status' => 'unknown', 'label' => ''];
        }
    }

    public function service(int $id): ?array
    {
        $row = Service::find($id);
        return $row ? $row->toArray() : null;
    }

    /**
     * 同步上游商品到本地商品库。
     *
     * @return array
     */
    public function syncProducts(array $supplier, array $options = []): array
    {
        return $this->sync->syncSupplier($supplier, $options);
    }

    /**
     * 导入上游主机为客户服务。
     */
    public function importHost(array $supplier, array $host, int $uid): array
    {
        $upid = (int) ($host['id'] ?? 0);
        if (!$upid || !$uid) {
            throw new \RuntimeException('缺少客户或上游主机ID');
        }
        $exists = Service::where('supplier_id', (int) $supplier['id'])
            ->where('upstream_host_id', (string) $upid)
            ->value('id');
        if ($exists) {
            throw new \RuntimeException('该上游主机已导入过');
        }

        $productName = (string) ($host['productname'] ?? ($host['product_name'] ?? ($host['name'] ?? '上游主机')));
        $domain      = (string) ($host['domain'] ?? '');
        $title       = $productName . ($domain ? ' · ' . $domain : '');
        $statusMap   = [
            'active' => 'active', 'suspended' => 'suspended', 'pending' => 'pending',
            'cancelled' => 'terminated', 'canceled' => 'terminated', 'deleted' => 'terminated',
            'fraud' => 'suspended', 'completed' => 'terminated', 'unpaid' => 'pending',
            'failed' => 'pending', 'grace' => 'suspended', 'keep' => 'suspended',
        ];
        $rawStatus = strtolower((string) ($host['domainstatus'] ?? ($host['status'] ?? 'Pending')));
        $status    = $statusMap[$rawStatus] ?? 'pending';
        $cycleMap  = ['monthly' => 'monthly', 'quarterly' => 'quarterly', 'semiannually' => 'semiannual', 'annually' => 'annual', 'yearly' => 'annual'];
        $rawCycle  = strtolower((string) ($host['billingcycle'] ?? 'monthly'));
        $cycle     = $cycleMap[$rawCycle] ?? 'monthly';
        $due       = !empty($host['nextduedate']) ? (is_numeric($host['nextduedate']) ? date('Y-m-d H:i:s', (int) $host['nextduedate']) : (string) $host['nextduedate']) : null;
        $reg       = !empty($host['regdate']) ? (is_numeric($host['regdate']) ? date('Y-m-d H:i:s', (int) $host['regdate']) : (string) $host['regdate']) : date('Y-m-d H:i:s');

        $sid = Service::create([
            'user_id'          => $uid,
            'product_id'       => 0,
            'supplier_id'      => (int) $supplier['id'],
            'upstream_id'      => (string) ($host['pid'] ?? ($host['product_id'] ?? '')),
            'upstream_host_id' => (string) $upid,
            'name'             => $title,
            'status'           => $status,
            'cycle'            => $cycle,
            'amount'           => number_format((float) ($host['amount'] ?? 0), 2, '.', ''),
            'first_amount'     => number_format((float) ($host['firstpaymentamount'] ?? ($host['amount'] ?? 0)), 2, '.', ''),
            'reg_at'           => $reg,
            'due_at'           => $due,
            'ip'               => (string) ($host['dedicatedip'] ?? ''),
            'notes'            => (string) ($host['notes'] ?? ''),
            'imported'         => 1,
            'sync_status'      => 'synced',
            'host_snapshot'    => json_encode([
                'area'   => trim(str_replace('^', ' ', (string) ($host['area'] ?? ''))),
                'os'     => trim(str_replace('^', ' ', (string) ($host['os'] ?? ''))),
                'cpu'    => (string) ($host['cpu'] ?? ''),
                'memory' => (string) ($host['memory'] ?? ''),
                'status' => (string) ($host['domainstatus_desc'] ?? ''),
                'at'     => date('Y-m-d H:i:s'),
            ], JSON_UNESCAPED_UNICODE),
            'host_snapshot_at' => date('Y-m-d H:i:s'),
            'last_sync_at'     => date('Y-m-d H:i:s'),
            'created_at'       => date('Y-m-d H:i:s'),
        ])->id;

        return ['ok' => true, 'service_id' => (int) $sid];
    }

    public function stripHtmlText(string $html): string
    {
        return \app\service\upstream\BaseClient::stripHtmlText($html);
    }
}
