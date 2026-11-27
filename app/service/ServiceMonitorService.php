<?php
declare(strict_types=1);

namespace app\service;

use app\model\Service;
use app\model\User;
use think\facade\Cache;
use think\facade\Db;
use think\facade\Log;

/**
 * 服务监控：告警配置、指标检查、通知发送与安装完成提醒。
 *
 * 指标来自上游 chart 接口：CPU(%)、内存(已用/总量)、网络(Kbps)；
 * 宕机判断来自上游主机状态。
 */
class ServiceMonitorService
{
    public function defaults(): array
    {
        return [
            'enabled'         => 0,
            'notify_email'    => 1,
            'notify_sms'      => 0,
            'cpu_threshold'   => 90.0,
            'mem_threshold'   => 90.0,
            'flow_threshold'  => 0,
            'offline_alert'   => 1,
            'interval_minutes'=> 5,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public function settingsFor(int $serviceId, int $uid): array
    {
        $row = Db::name('service_monitors')->where('service_id', $serviceId)->find();
        $data = $row ?: [];
        $settings = array_merge($this->defaults(), [
            'enabled'          => (int) ($data['enabled'] ?? 0),
            'notify_email'     => (int) ($data['notify_email'] ?? 1),
            'notify_sms'       => (int) ($data['notify_sms'] ?? 0),
            'cpu_threshold'    => (float) ($data['cpu_threshold'] ?? 90),
            'mem_threshold'    => (float) ($data['mem_threshold'] ?? 90),
            'flow_threshold'   => (int) ($data['flow_threshold'] ?? 0),
            'offline_alert'    => (int) ($data['offline_alert'] ?? 1),
            'interval_minutes' => (int) ($data['interval_minutes'] ?? 5),
            'last_check_at'    => (string) ($data['last_check_at'] ?? ''),
            'last_cpu'         => $data['last_cpu'] ?? null,
            'last_mem'         => $data['last_mem'] ?? null,
            'last_flow'        => $data['last_flow'] ?? null,
            'last_status'      => (string) ($data['last_status'] ?? ''),
            'last_alert_at'    => (string) ($data['last_alert_at'] ?? ''),
        ]);
        $settings['has_row'] = (bool) $row;
        return $settings;
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function save(int $serviceId, int $uid, array $input): array
    {
        $enabled = !empty($input['enabled']) ? 1 : 0;
        $email   = !empty($input['notify_email']) ? 1 : 0;
        $sms     = !empty($input['notify_sms']) ? 1 : 0;
        $cpu     = (float) ($input['cpu_threshold'] ?? 90);
        $mem     = (float) ($input['mem_threshold'] ?? 90);
        $flow    = (int) ($input['flow_threshold'] ?? 0);
        $offline = !empty($input['offline_alert']) ? 1 : 0;
        $interval = (int) ($input['interval_minutes'] ?? 5);

        if ($cpu < 50 || $cpu > 100 || $mem < 50 || $mem > 100) {
            return ['ok' => false, 'error' => 'CPU / 内存阈值需在 50-100 之间。'];
        }
        if ($flow < 0 || $flow > 10000000) {
            return ['ok' => false, 'error' => '网络速率阈值不正确。'];
        }
        if ($interval < 5 || $interval > 60) {
            return ['ok' => false, 'error' => '检查间隔需在 5-60 分钟之间。'];
        }
        if ($enabled && !$email && !$sms) {
            // 站内信始终发送，这里只要求至少配置一种外部通知，避免告警没人看到。
            $email = 1;
        }

        $now = date('Y-m-d H:i:s');
        $row = Db::name('service_monitors')->where('service_id', $serviceId)->find();
        $payload = [
            'user_id'          => $uid,
            'enabled'          => $enabled,
            'notify_email'     => $email,
            'notify_sms'       => $sms,
            'cpu_threshold'    => number_format($cpu, 2, '.', ''),
            'mem_threshold'    => number_format($mem, 2, '.', ''),
            'flow_threshold'   => $flow,
            'offline_alert'    => $offline,
            'interval_minutes' => $interval,
            'updated_at'       => $now,
        ];
        if ($row) {
            Db::name('service_monitors')->where('id', (int) $row['id'])->update($payload);
        } else {
            $payload['service_id'] = $serviceId;
            $payload['created_at'] = $now;
            Db::name('service_monitors')->insert($payload);
        }
        return ['ok' => true];
    }

    /**
     * 检查单个服务，返回指标快照和告警列表。
     *
     * @return array{cpu:?float,mem:?float,flow:?float,status:string,alerts:array<int,array>}
     */
    public function check(int $serviceId, array $settings): array
    {
        $prov = app(ProvisioningService::class);
        $out = ['cpu' => null, 'mem' => null, 'flow' => null, 'status' => '', 'alerts' => []];

        $cpu = $this->latestPoint($prov->monitor($serviceId, 'cpu'));
        if (null !== $cpu) {
            $out['cpu'] = round($cpu, 2);
            if ((float) $settings['cpu_threshold'] > 0 && $out['cpu'] >= (float) $settings['cpu_threshold']) {
                $out['alerts'][] = [
                    'metric' => 'cpu',
                    'text'   => 'CPU 使用率 ' . $out['cpu'] . '% 超过阈值 ' . (float) $settings['cpu_threshold'] . '%',
                ];
            }
        }

        $mem = $this->memoryPercent($prov->monitor($serviceId, 'memory'));
        if (null !== $mem) {
            $out['mem'] = round($mem, 2);
            if ((float) $settings['mem_threshold'] > 0 && $out['mem'] >= (float) $settings['mem_threshold']) {
                $out['alerts'][] = [
                    'metric' => 'mem',
                    'text'   => '内存使用率 ' . $out['mem'] . '% 超过阈值 ' . (float) $settings['mem_threshold'] . '%',
                ];
            }
        }

        if ((int) $settings['flow_threshold'] > 0) {
            $flow = $this->flowMax($prov->monitor($serviceId, 'flow'));
            if (null !== $flow) {
                $out['flow'] = round($flow, 2);
                if ($out['flow'] >= (int) $settings['flow_threshold']) {
                    $out['alerts'][] = [
                        'metric' => 'flow',
                        'text'   => '网络速率 ' . $out['flow'] . ' Kbps 超过阈值 ' . (int) $settings['flow_threshold'] . ' Kbps',
                    ];
                }
            }
        }

        if (!empty($settings['offline_alert'])) {
            try {
                $status = $prov->status($serviceId);
                $out['status'] = (string) ($status['status'] ?? '');
            } catch (\Throwable $e) {
                $out['status'] = 'unknown';
            }
            if ('off' === $out['status']) {
                $out['alerts'][] = [
                    'metric' => 'offline',
                    'text'   => '服务当前处于关机或离线状态',
                ];
            }
        }

        return $out;
    }

    /**
     * 检查所有启用监控的服务。
     *
     * @return array{checked:int,alerts:int,failed:int}
     */
    public function runAll(): array
    {
        $now = time();
        $rows = Db::name('service_monitors')->alias('m')
            ->field('m.*, s.name, s.status AS service_status, s.user_id AS owner_id')
            ->join('services s', 's.id = m.service_id')
            ->where('m.enabled', 1)
            ->where('s.status', 'active')
            ->order('m.last_check_at', 'asc')
            ->limit(200)
            ->select()
            ->toArray();

        $checked = $alerts = $failed = 0;
        foreach ($rows as $row) {
            $interval = max(5, (int) ($row['interval_minutes'] ?? 5)) * 60;
            if (!empty($row['last_check_at']) && strtotime((string) $row['last_check_at']) > $now - $interval) {
                continue;
            }
            $checked++;
            try {
                $settings = array_merge($this->defaults(), $row);
                $result = $this->check((int) $row['service_id'], $settings);
                Db::name('service_monitors')->where('id', (int) $row['id'])->update([
                    'last_check_at' => date('Y-m-d H:i:s'),
                    'last_cpu'      => null === $result['cpu'] ? null : $result['cpu'],
                    'last_mem'      => null === $result['mem'] ? null : $result['mem'],
                    'last_flow'     => null === $result['flow'] ? null : $result['flow'],
                    'last_status'   => $result['status'],
                    'updated_at'    => date('Y-m-d H:i:s'),
                ]);
                $sent = $this->dispatchAlerts((int) $row['service_id'], (int) $row['owner_id'], (string) $row['name'], $row, $result['alerts'], $interval);
                $alerts += $sent;
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('服务监控检查失败: service=' . (int) $row['service_id'] . ' ' . $e->getMessage());
            }
        }
        return ['checked' => $checked, 'alerts' => $alerts, 'failed' => $failed];
    }

    /**
     * 标记安装完成的服务并发送“建议设置监控”通知。
     */
    public function markInstalled(): int
    {
        $deadline = date('Y-m-d H:i:s', time() - 600);
        $rows = Service::where('reinstall_status', 'installing')
            ->where('reinstall_at', '<=', $deadline)
            ->where('status', 'active')
            ->limit(100)
            ->select();
        $count = 0;
        foreach ($rows as $service) {
            $sid = (int) $service['id'];
            Service::where('id', $sid)->update(['reinstall_status' => 'done']);
            $count++;
            try {
                app(NotificationService::class)->serviceInstalled($service->toArray());
            } catch (\Throwable $e) {
                Log::warning('安装完成通知失败: service=' . $sid . ' ' . $e->getMessage());
            }
        }
        return $count;
    }

    /**
     * @param array<int,array{metric:string,text:string}> $alerts
     */
    private function dispatchAlerts(int $serviceId, int $uid, string $serviceName, array $settings, array $alerts, int $interval): int
    {
        if (!$alerts) {
            return 0;
        }
        $sent = 0;
        foreach ($alerts as $alert) {
            $metric = (string) $alert['metric'];
            $key = 'svc_monitor_alert_' . $serviceId . '_' . $metric;
            if (Cache::get($key)) {
                continue;
            }
            $ttl = 'offline' === $metric ? 1800 : max(1800, $interval);
            Cache::set($key, 1, $ttl);

            $text = '服务「' . $serviceName . '」' . $alert['text'] . '，请及时处理。';
            $link = fubi_url('account/services/' . $serviceId);
            try {
                app(NotificationService::class)->notifyUser($uid, 'service', '服务监控告警', $text, $link);
            } catch (\Throwable $e) {
                Log::warning('监控站内信发送失败: ' . $e->getMessage());
            }

            $user = User::find($uid);
            if ($user && !empty($settings['notify_email'])) {
                $email = trim((string) ($user['email'] ?? ''));
                if ('' !== $email) {
                    try {
                        $notify = app(NotificationService::class);
                        $notify->notifyMail($email, '【服务监控告警】' . $serviceName, $notify->wrap('服务监控告警', '<p>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p><p><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">查看服务</a></p>'));
                    } catch (\Throwable $e) {
                        Log::warning('监控邮件发送失败: ' . $e->getMessage());
                    }
                }
            }
            if ($user && !empty($settings['notify_sms'])) {
                $phone = trim((string) ($user['phone'] ?? ''));
                if ('' !== $phone) {
                    try {
                        app(SmsService::class)->sendNotice($phone, $text);
                    } catch (\Throwable $e) {
                        Log::warning('监控短信发送失败: ' . $e->getMessage());
                    }
                }
            }
            Db::name('service_monitors')->where('service_id', $serviceId)->update(['last_alert_at' => date('Y-m-d H:i:s')]);
            $sent++;
        }
        return $sent;
    }

    private function latestPoint(array $data): ?float
    {
        foreach ((array) ($data['series'] ?? []) as $series) {
            $points = (array) ($series['points'] ?? []);
            if (!$points) {
                continue;
            }
            $last = end($points);
            return (float) ($last['v'] ?? 0);
        }
        return null;
    }

    /**
     * 内存使用率。
     *
     * 兼容不同上游的标签：总量/总内存/总计 + 已用/使用/used；
     * 如果上游直接返回单条“内存使用率”，则直接使用该值。
     */
    private function memoryPercent(array $data): ?float
    {
        $total = null;
        $used = null;
        $seriesList = (array) ($data['series'] ?? []);
        foreach ($seriesList as $series) {
            $name = (string) ($series['name'] ?? '');
            $points = (array) ($series['points'] ?? []);
            if (!$points) {
                continue;
            }
            $last = end($points);
            $value = (float) ($last['v'] ?? 0);
            $lower = mb_strtolower($name);
            if (false !== mb_strpos($name, '使用率') || false !== mb_strpos($lower, 'usage')) {
                return min(100, max(0, $value));
            }
            $isTotal = (false !== mb_strpos($name, '总量') || false !== mb_strpos($name, '总内存') || false !== mb_strpos($name, '总计')
                || false !== mb_strpos($lower, 'total'));
            $isUsed = (false !== mb_strpos($name, '已用') || false !== mb_strpos($name, '使用') || false !== mb_strpos($lower, 'used')
                || false !== mb_strpos($lower, 'usage'));
            if ($isTotal) {
                $total = $value;
            } elseif ($isUsed) {
                $used = $value;
            }
        }
        if (null !== $total && $total > 0 && null !== $used) {
            return min(100, max(0, $used / $total * 100));
        }
        if (1 === count($seriesList)) {
            $points = (array) ($seriesList[0]['points'] ?? []);
            if ($points) {
                $last = end($points);
                $unit = strtolower((string) ($data['unit'] ?? ''));
                if (false !== strpos($unit, '%')) {
                    return min(100, max(0, (float) ($last['v'] ?? 0)));
                }
            }
        }
        return null;
    }

    /**
     * 网络速率，统一换算成 Kbps。
     */
    private function flowMax(array $data): ?float
    {
        $unit = strtolower((string) ($data['unit'] ?? ''));
        $factor = 1.0;
        if (false !== strpos($unit, 'gbps')) {
            $factor = 1000000.0;
        } elseif (false !== strpos($unit, 'mbps')) {
            $factor = 1000.0;
        } elseif (false !== strpos($unit, 'bps') && false === strpos($unit, 'kbps')) {
            $factor = 0.001;
        }
        $max = null;
        foreach ((array) ($data['series'] ?? []) as $series) {
            $points = (array) ($series['points'] ?? []);
            if (!$points) {
                continue;
            }
            $last = end($points);
            $value = (float) ($last['v'] ?? 0) * $factor;
            $max = null === $max ? $value : max($max, $value);
        }
        return $max;
    }
}
