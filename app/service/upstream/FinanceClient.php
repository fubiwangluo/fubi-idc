<?php
declare(strict_types=1);

namespace app\service\upstream;

/**
 * 智简魔方财务系统（ZJMF）上游客户端。
 *
 * 使用财务系统的代理商 API：
 * - 鉴权 POST /zjmf_api_login
 * - 商品 GET /api/product/list、/api/product/{id}
 * - 下单 /cart/add_to_shop、/cart/settle、/apply_credit
 * - 续费 /host/renew
 * - 暂停/恢复 /provision/default，删除 /host/cancel
 */
class FinanceClient extends BaseClient
{
    public function kind(): string
    {
        return 'finance';
    }

    protected function authPath(): string
    {
        return 'zjmf_api_login';
    }

    public function test(): array
    {
        $this->auth(true);
        $res = $this->call('GET', 'api/product/list');
        $out = [
            'ok'       => $res['ok'],
            'msg'      => $res['ok'] ? '连接成功' : ('连接失败:' . $res['msg']),
            'products' => count((array) ($res['data']['list'] ?? [])),
            'currency' => (string) ($res['data']['currency_code'] ?? $this->currency),
            'balance'  => null,
            'status'   => $res['ok'] ? '正常' : '异常',
        ];
        // 财务系统未开放余额接口时返回 null，由页面显示「接口未开放」。
        foreach (['api/credit', 'api/account', 'api/balance'] as $ep) {
            try {
                $b = $this->call('GET', $ep);
                if (!empty($b['ok'])) {
                    $data = (array) ($b['data'] ?? []);
                    $val  = $data['balance'] ?? ($data['credit'] ?? ($data['amount'] ?? null));
                    if (null !== $val) {
                        $out['balance'] = (float) $val;
                        break;
                    }
                }
            } catch (\Throwable $e) {
                // 忽略，继续尝试下一个
            }
        }
        return $out;
    }

    /**
     * 财务系统没有公开分组接口，按商品 gid 归并。
     * 分组名称可由后台维护，保存在供应商 group_names。
     */
    public function groups(): array
    {
        $res = $this->call('GET', 'api/product/list');
        if (!$res['ok']) {
            throw new \RuntimeException('获取商品失败:' . $res['msg']);
        }
        $names = $this->savedGroupNames();
        $groups = [];
        foreach ((array) ($res['data']['list'] ?? []) as $p) {
            $gid = (string) ($p['gid'] ?? '');
            if ('' === $gid) {
                continue;
            }
            if (!isset($groups[$gid])) {
                $groups[$gid] = [
                    'upstream_group_id' => $gid,
                    'name'              => (string) ($names[$gid] ?? ('分组 ' . $gid)),
                    'products'          => [],
                ];
            }
            $groups[$gid]['products'][] = (string) ($p['id'] ?? '');
        }
        return array_values($groups);
    }

    private function savedGroupNames(): array
    {
        $raw = (string) ($this->supplier['group_names'] ?? '');
        $arr = json_decode($raw, true);
        if (!is_array($arr) || array_is_list($arr)) {
            return [];
        }
        $out = [];
        foreach ($arr as $gid => $name) {
            if (preg_match('/^g?(\d+)$/', (string) $gid, $m)) {
                $out[$m[1]] = (string) $name;
            }
        }
        return $out;
    }

    public function products(): array
    {
        $res = $this->call('GET', 'api/product/list');
        if (!$res['ok']) {
            throw new \RuntimeException('获取商品失败:' . $res['msg']);
        }
        $names = $this->savedGroupNames();
        $out   = [];
        foreach ((array) ($res['data']['list'] ?? []) as $p) {
            $id = (string) ($p['id'] ?? '');
            if ('' === $id) {
                continue;
            }
            $cycle = $this->normalizeCycle((string) ($p['billingcycle'] ?? 'monthly'));
            $price = $this->agentPrice($p);
            $gid   = (string) ($p['gid'] ?? '');
            $out[] = [
                'upstream_id'         => $id,
                'upstream_group_id'   => $gid,
                'upstream_group_name' => (string) ($names[$gid] ?? ''),
                'name'                => (string) ($p['name'] ?? ''),
                'description'         => self::htmlToText((string) ($p['description'] ?? '')),
                'raw_description'     => (string) ($p['description'] ?? ''),
                'cost'                => $price,
                'price'               => $price,
                'sale_price'          => (float) ($p['sale_price'] ?? 0),
                'cycle'               => $cycle,
                'cycle_label'         => $this->cycleLabel($cycle),
                'pay_type'            => (string) ($p['pay_type'] ?? ''),
                'stock'               => (int) ($p['qty'] ?? -1),
                'stock_control'       => (int) ($p['stock_control'] ?? 0),
                'module'              => (string) ($p['module'] ?? ''),
                'mode'                => '',
                'prices'              => [$cycle => $price],
                'raw'                 => $p,
            ];
        }
        return $out;
    }

    public function productDetail(string $id): array
    {
        $res = $this->call('GET', 'api/product/' . rawurlencode($id), [
            'price_basis' => $this->priceBasis,
        ]);
        if (!$res['ok']) {
            return [];
        }
        $product = (array) ($res['data']['product'] ?? []);
        if (empty($product)) {
            return [];
        }
        $product['customfields'] = $res['data']['customfields'] ?? ($product['customfields'] ?? []);
        return $product;
    }

    /**
     * 获取上游购买选项：可用周期、配置项、主机名/密码规则。
     *
     * @return array{cycles:array,options:array,host:array,password:array,custom_fields:array,allow_qty:array,currency_id:int}
     */
    public function configOptions(string $id, string $cycle = ''): array
    {
        $res = $this->call('GET', 'cart/set_config', [
            'pid'          => $id,
            'billingcycle' => $cycle,
        ]);
        if (!$res['ok']) {
            return [];
        }
        $raw     = $res['raw'];
        $product = (array) ($raw['product'] ?? []);

        $cycles = [];
        foreach ((array) ($product['cycle'] ?? []) as $c) {
            $billing = (string) ($c['billingcycle'] ?? '');
            if ('' === $billing) {
                continue;
            }
            $cycles[] = [
                'billingcycle' => $billing,
                'label'        => $this->cycleLabel($billing),
                'months'       => $this->cycleMonths($billing),
                'price'        => (float) ($c['product_price'] ?? 0),
                'setup_fee'    => (float) ($c['setup_fee'] ?? 0),
            ];
        }

        $options = [];
        foreach ((array) ($raw['option'] ?? []) as $o) {
            $optionName = trim((string) ($o['option_name'] ?? ''));
            $rawSubs    = (array) ($o['sub'] ?? []);
            $optMin     = (float) ($o['qty_minimum'] ?? 0);
            $optMax     = (float) ($o['qty_maximum'] ?? 0);

            // 分组型下拉（如操作系统：Debian/Ubuntu 下挂具体版本）。
            $grouped = $rawSubs !== [];
            foreach ($rawSubs as $key => $s) {
                if (!is_array($s) || !isset($s['child']) || !is_array($s['child'])) {
                    $grouped = false;
                    break;
                }
            }
            if ($grouped) {
                $subs = [];
                foreach ($rawSubs as $groupName => $s) {
                    foreach ((array) $s['child'] as $c) {
                        $cid = (string) ($c['id'] ?? '');
                        $ver = trim((string) ($c['version'] ?? ''));
                        if ('' === $cid || '' === $ver) {
                            continue;
                        }
                        $subs[] = [
                            'id'      => $cid,
                            'name'    => $ver,
                            'group'   => (string) $groupName,
                            'pricing' => (float) ($c['pricing'] ?? 0),
                        ];
                    }
                }
                if (!$subs) {
                    continue;
                }
                $options[] = [
                    'id'      => (string) ($o['id'] ?? ''),
                    'name'    => $optionName,
                    'kind'    => 'grouped',
                    'type'    => (int) ($o['option_type'] ?? 0),
                    'notes'   => (string) ($o['notes'] ?? ''),
                    'subs'    => $subs,
                    'unit'    => '',
                    'min'     => 0,
                    'max'     => 0,
                    'step'    => 1,
                    'default' => $subs[0]['id'],
                ];
                continue;
            }

            // 数量型配置项：上游的 qty 区间大于 0，提交的是「数量」而不是子项 ID。
            // 有些供应商把区间放在子项上（option 级为 0-0），需要合并子项区间。
            $subMin = null;
            $subMax = 0;
            foreach ($rawSubs as $s) {
                $sMin = (float) ($s['qty_minimum'] ?? 0);
                $sMax = (float) ($s['qty_maximum'] ?? 0);
                if ($sMax > 0) {
                    $subMin = null === $subMin ? $sMin : min($subMin, $sMin);
                    $subMax = max($subMax, $sMax);
                }
            }
            $hasSubRange = $subMax > 0;

            $qtyLike = ($optMax > 0 || $hasSubRange) && $rawSubs !== [];
            if ($qtyLike) {
                foreach ($rawSubs as $s) {
                    $sName = trim((string) ($s['option_name'] ?? ''));
                    if ('' !== $sName && $sName !== $optionName) {
                        $qtyLike = false;
                        break;
                    }
                }
            }

            if ($qtyLike) {
                if ($hasSubRange) {
                    $optMin = null === $subMin ? $optMin : $subMin;
                    $optMax = $subMax;
                }
                $step    = max(1.0, (float) ($o['qty_stage'] ?? 1));
                $perUnit = 0.0;
                foreach ($rawSubs as $s) {
                    $sMin = (float) ($s['qty_minimum'] ?? 0);
                    $sMax = (float) ($s['qty_maximum'] ?? 0);
                    if ($sMin > 0 && (float) ($s['pricing'] ?? 0) > 0) {
                        $perUnit = (float) $s['pricing'];
                        break;
                    }
                    if ($sMax > $sMin) {
                        $perUnit = max($perUnit, (float) ($s['pricing'] ?? 0));
                    }
                }
                $unitLabel = '';
                if (preg_match('/带宽/i', $optionName)) {
                    $unitLabel = 'Mbps';
                } elseif (preg_match('/盘|内存|硬盘|系统盘|数据盘/u', $optionName)) {
                    $unitLabel = 'G';
                } elseif (preg_match('/IP|快照|备份|数量/u', $optionName)) {
                    $unitLabel = '个';
                }
                $options[] = [
                    'id'      => (string) ($o['id'] ?? ''),
                    'name'    => $optionName,
                    'kind'    => 'quantity',
                    'type'    => (int) ($o['option_type'] ?? 0),
                    'notes'   => (string) ($o['notes'] ?? ''),
                    'subs'    => [],
                    'unit'    => $unitLabel,
                    'min'     => $optMin,
                    'max'     => $optMax,
                    'step'    => $step,
                    'per_unit'=> $perUnit,
                    'default' => (string) rtrim(rtrim(number_format($optMin, 2, '.', ''), '0'), '.'),
                ];
                continue;
            }

            $subs = [];
            foreach ($rawSubs as $s) {
                $name = trim((string) ($s['option_name'] ?? ''));
                $sid  = (string) ($s['id'] ?? '');
                // 区域型配置项的子项没有 id，真实值在 area 里。
                if ('' === $sid && !empty($s['area']) && is_array($s['area'])) {
                    $area = (array) reset($s['area']);
                    $sid  = (string) ($area['id'] ?? '');
                }
                if ('' === $sid || '' === $name) {
                    continue;
                }
                $subs[] = [
                    'id'      => $sid,
                    'name'    => $name,
                    'pricing' => (float) ($s['pricing'] ?? 0),
                ];
            }
            if (!$subs) {
                continue;
            }
            $options[] = [
                'id'      => (string) ($o['id'] ?? ''),
                'name'    => $optionName,
                'kind'    => 'select',
                'type'    => (int) ($o['option_type'] ?? 0),
                'notes'   => (string) ($o['notes'] ?? ''),
                'subs'    => $subs,
                'unit'    => '',
                'min'     => 0,
                'max'     => 0,
                'step'    => 1,
                'default' => $subs[0]['id'],
            ];
        }

        return [
            'cycles'        => $cycles,
            'options'       => $options,
            'host'          => $this->normalizeHostRule((array) ($product['host'] ?? [])),
            'password'      => (array) ($product['password'] ?? []),
            'custom_fields' => (array) ($raw['custom_fields'] ?? []),
            'allow_qty'     => (array) ($product['allow_qty'] ?? []),
            'currency_id'   => (int) ($raw['dafault_currencyid'] ?? 1),
        ];
    }

    /**
     * 按当前配置向上游询价。
     *
     * @return array{ok:bool,upstream_total:float,msg:string}
     */
    public function quote(string $id, string $cycle, array $configOptions, array $extra = []): array
    {
        $body = [
            'pid'          => $id,
            'currencyid'   => (int) ($extra['currency_id'] ?? 1),
            'qty'          => 1,
            'billingcycle' => $cycle,
        ];
        if (!empty($extra['host'])) {
            $body['host'] = (string) $extra['host'];
        }
        if (!empty($extra['password'])) {
            $body['password'] = (string) $extra['password'];
        }
        foreach ($configOptions as $optionId => $value) {
            $body['configoption[' . $optionId . ']'] = $value;
        }

        $url = $this->base . '/cart?action=ordersummary&order_frm_tpl=&tpl_type=&date=' . time();
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($body),
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_SSL_VERIFYPEER => self::verifyTls(),
            CURLOPT_SSL_VERIFYHOST => self::verifyTls() ? 2 : 0,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; FubiIDC/2.0)',
        ]);
        $html = curl_exec($ch);
        $err  = curl_error($ch);
        curl_close($ch);
        if (false === $html) {
            return ['ok' => false, 'upstream_total' => 0.0, 'msg' => '询价失败:' . $err];
        }
        $total = 0.0;
        if (preg_match('/ordersummarybottom-price">\s*([0-9]+(?:\.[0-9]+)?)/s', (string) $html, $m)) {
            $total = (float) $m[1];
        }
        if ($total <= 0) {
            return ['ok' => false, 'upstream_total' => 0.0, 'msg' => '上游未返回有效价格'];
        }
        return ['ok' => true, 'upstream_total' => $total, 'msg' => ''];
    }

    public function create(array $service, array $extra = []): array
    {
        $pid = (string) ($service['upstream_id'] ?? '');
        if ('' === $pid) {
            throw new \RuntimeException('该商品未绑定上游商品 ID');
        }
        $cycle = (string) ($service['cycle'] ?? 'monthly');

        // 选择 VPC 时先在财务上游创建 VPC 网络并注入 ID。
        $config = $extra['config_options'] ?? [];
        if (is_string($config)) {
            $decoded = json_decode($config, true);
            $config  = is_array($decoded) ? $decoded : [];
        }
        $config = is_array($config) ? $config : [];
        if ('vpc' === (string) ($config['network_type'] ?? '') && empty($config['vpc_network_id'])) {
            $dcId = (int) ($config['data_center_id'] ?? 0);
            if ($dcId <= 0) {
                throw new \RuntimeException('选择 VPC 网络时缺少数据中心，无法创建 VPC');
            }
            $vpcName = trim((string) ($config['vpc_name'] ?? ''));
            if ('' === $vpcName) {
                $vpcName = 'VPC-' . strtoupper(substr(hash('sha256', $pid . ':' . $dcId . ':' . microtime(true)), 0, 8));
            }
            $vpc = $this->call('POST', 'local_proxy/product/' . rawurlencode($pid) . '/mf_cloud/vpc_network', [
                'data_center_id' => $dcId,
                'name'           => $vpcName,
                'ips'            => trim((string) ($config['vpc_ips'] ?? '')),
            ]);
            if (!$vpc['ok']) {
                throw new \RuntimeException('创建上游 VPC 失败:' . ($vpc['msg'] ?: '上游未返回结果'));
            }
            $vpcId = (int) ($vpc['data']['id'] ?? ($vpc['data']['vpc_network_id'] ?? 0));
            if ($vpcId <= 0) {
                throw new \RuntimeException('上游创建 VPC 成功但未返回 VPC ID');
            }
            $config['vpc_network_id'] = $vpcId;
            $config['vpc']            = ['id' => $vpcId];
        }
        unset($config['vpc_name'], $config['vpc_ips']);
        $extra['config_options'] = $config;

        try {
            $this->call('POST', 'cart/clear');
        } catch (\Throwable $e) {
            // 清空购物车失败不阻塞开通。
        }

        $hostName = trim((string) ($extra['host'] ?? ''));
        if ('' === $hostName) {
            $hostName = 'fubi' . bin2hex(random_bytes(6));
        }
        $password = (string) ($extra['password'] ?? '');
        if ('' === $password) {
            $password = bin2hex(random_bytes(6)) . 'Aa1';
        }
        $add = $this->call('POST', 'cart/add_to_shop', [
            'pid'              => $pid,
            'billingcycle'     => $cycle,
            'host'             => $hostName,
            'password'         => $password,
            'currencyid'       => (int) ($extra['currency_id'] ?? 1),
            'qty'              => 1,
            'checkout'         => 1,
            'configoption'     => $extra['config_options'] ?? [],
            'customfield'      => $extra['self_defined_field'] ?? [],
            'upstream_product' => [
                'cycle'             => $cycle,
                'qty'               => 1,
                'config_options'    => $extra['config_options'] ?? [],
                'self_defined_field' => $extra['self_defined_field'] ?? [],
            ],
        ]);
        if (!$add['ok']) {
            throw new \RuntimeException('加入上游购物车失败:' . $add['msg']);
        }
        $pos = $add['data']['i'] ?? ($add['data']['position'] ?? 0);

        $settle = $this->call('POST', 'cart/settle', ['pos' => [$pos]]);
        if (!$settle['ok']) {
            throw new \RuntimeException('上游结算失败:' . $settle['msg']);
        }
        $data      = $settle['data'];
        $hostId    = (int) ($data['hostid'][0] ?? ($data['host_id'] ?? ($data['hostid'] ?? 0)));
        $invoiceId = (string) ($data['invoiceid'] ?? ($data['invoice_id'] ?? ''));
        $amount    = (float) ($data['amount'] ?? ($data['total'] ?? 0));
        $paid      = '' === $invoiceId || $amount <= 0;
        $payMsg    = '';

        if (!$paid) {
            $pay = $this->payInvoice($invoiceId);
            $paid = $pay['paid'];
            $payMsg = $pay['msg'];
            if (isset($pay['hostid']) && $pay['hostid'] > 0) {
                $hostId = $pay['hostid'];
            }
        }

        return [
            'upstream_host_id'    => $hostId,
            'upstream_order_id'   => (string) ($data['orderid'] ?? ($data['order_id'] ?? $invoiceId)),
            'upstream_invoice_id' => $invoiceId,
            'amount'              => $amount,
            'status'              => $hostId > 0 ? 'active' : ($paid ? 'pending' : 'unpaid'),
            'paid'                => $paid,
            'msg'                 => $paid ? '' : ('上游扣款失败:' . ($payMsg ?: '余额不足或未开启余额支付')),
            'raw'                 => $data,
        ];
    }

    /**
     * 使用上游余额支付账单，失败时回退信用额度。
     *
     * @return array{paid:bool,msg:string,hostid:int}
     */
    private function payInvoice(string $invoiceId): array
    {
        $res = $this->call('POST', 'apply_credit', [
            'invoiceid'  => $invoiceId,
            'use_credit' => 1,
            'enough'     => 0,
        ]);
        if (1001 === (int) $res['status']) {
            return [
                'paid'   => true,
                'msg'    => '',
                'hostid' => (int) ($res['data']['hostid'][0] ?? 0),
            ];
        }

        $limit = $this->call('POST', 'apply_credit_limit', [
            'invoiceid'       => $invoiceId,
            'use_credit_limit' => 1,
            'enough'          => 0,
        ]);
        if (1001 === (int) $limit['status']) {
            return [
                'paid'   => true,
                'msg'    => '',
                'hostid' => (int) ($limit['data']['hostid'][0] ?? 0),
            ];
        }

        $msg = $res['msg'] ?: ($limit['msg'] ?: '上游余额不足');
        return ['paid' => false, 'msg' => $msg, 'hostid' => 0];
    }

    public function renew(array $service, int $months, string $cycle = ''): array
    {
        $hostId = (int) ($service['upstream_host_id'] ?? 0);
        if ($hostId <= 0) {
            throw new \RuntimeException('服务缺少上游主机 ID');
        }
        $cycle = $cycle ?: (string) ($service['cycle'] ?? 'monthly');
        $res = $this->call('POST', 'host/renew', [
            'billingcycles' => $cycle,
            'hostid'        => $hostId,
            'duration'      => max(1, $months),
        ]);
        if (!$res['ok']) {
            throw new \RuntimeException('上游续费失败:' . $res['msg']);
        }
        $data      = $res['data'];
        $invoiceId = (string) ($data['invoiceid'] ?? ($data['invoice_id'] ?? ''));
        $paid      = true;
        $msg       = '';
        if ('' !== $invoiceId) {
            $pay = $this->payInvoice($invoiceId);
            $paid = $pay['paid'];
            $msg  = $pay['msg'];
        }
        return [
            'upstream_order_id'   => (string) ($data['orderid'] ?? $invoiceId),
            'upstream_invoice_id' => $invoiceId,
            'amount'              => (float) ($data['total'] ?? ($data['amount'] ?? 0)),
            'paid'                => $paid,
            'status'              => $paid ? 'paid' : 'unpaid',
            'msg'                 => $paid ? '' : ('上游续费订单未支付:' . $msg),
            'next_due'            => (string) ($data['nextduedate'] ?? ($data['next_due'] ?? '')),
            'raw'                 => $data,
        ];
    }

    /**
     * 主机电源与常用操作（上游 provision/default）。
     *
     * @return array{ok:bool,msg:string,data:array}
     */
    public function power(array $service, string $func, array $extra = []): array
    {
        $hostId = (int) ($service['upstream_host_id'] ?? 0);
        if ($hostId <= 0) {
            throw new \RuntimeException('服务缺少上游主机 ID');
        }
        $allow = ['on', 'off', 'reboot', 'hard_off', 'hard_reboot', 'vnc', 'status', 'reinstall', 'crack_pass', 'exit_rescue'];
        if (!in_array($func, $allow, true)) {
            throw new \RuntimeException('不支持的操作');
        }
        $res = $this->call('POST', 'provision/default', array_merge([
            'id'     => $hostId,
            'func'   => $func,
            'is_api' => 1,
        ], $extra));
        return [
            'ok'   => $res['ok'],
            'msg'  => $res['msg'],
            'data' => (array) $res['data'],
        ];
    }

    /**
     * @return array{status:string,label:string}
     */
    public function status(array $service): array
    {
        $res  = $this->power($service, 'status');
        $data = $res['data'];
        $raw  = strtolower((string) ($data['status'] ?? ''));
        $map  = ['on' => 'on', 'off' => 'off', 'running' => 'on', 'stopped' => 'off'];
        return [
            'status' => $map[$raw] ?? $raw,
            'label'  => (string) ($data['des'] ?? ''),
        ];
    }

    /**
     * 上游主机详情（系统、配置、区域等）。
     */
    public function hostInfo(int $hostId): array
    {
        $res = $this->call('GET', 'host/list', ['id' => $hostId, 'limit' => 50]);
        if (!$res['ok']) {
            return [];
        }
        foreach ((array) ($res['data']['list'] ?? []) as $h) {
            if ((int) ($h['id'] ?? 0) === $hostId) {
                return (array) $h;
            }
        }
        return [];
    }

    /**
     * 监控数据。
     *
     * @return array{unit:string,labels:array,series:array}
     */
    public function monitor(int $hostId, string $type): array
    {
        $res = $this->call('GET', 'provision/chart/' . $hostId, [
            'type'   => $type,
            'is_api' => 1,
        ]);
        if (!$res['ok']) {
            return ['unit' => '', 'labels' => [], 'series' => []];
        }
        $d      = (array) $res['data'];
        $labels = (array) ($d['label'] ?? []);
        $series = [];
        foreach ((array) ($d['list'] ?? []) as $i => $points) {
            $series[] = [
                'name'   => (string) ($labels[$i] ?? ('序列 ' . ($i + 1))),
                'points' => array_map(static fn ($p) => [
                    't' => (string) ($p['time'] ?? ''),
                    'v' => (float) ($p['value'] ?? 0),
                ], (array) $points),
            ];
        }
        return [
            'unit'   => (string) ($d['unit'] ?? ''),
            'labels' => $labels,
            'series' => $series,
        ];
    }

    public function action(array $service, string $action): array
    {
        $hostId = (int) ($service['upstream_host_id'] ?? 0);
        if ($hostId <= 0) {
            throw new \RuntimeException('服务缺少上游主机 ID');
        }
        if ('suspend' === $action || 'unsuspend' === $action) {
            $res = $this->call('POST', 'provision/default', [
                'id'     => $hostId,
                'func'   => $action,
                'reason' => 'suspend' === $action ? '下游代理商暂停' : '',
                'is_api' => 1,
            ]);
        } else {
            $res = $this->call('POST', 'host/cancel', [
                'id'     => $hostId,
                'type'   => 'Immediate',
                'reason' => '下游代理商删除',
            ]);
        }
        if (!$res['ok']) {
            throw new \RuntimeException('上游操作失败:' . $res['msg']);
        }
        return $res['data'];
    }

    public function hosts(int $page = 1, int $limit = 50): array
    {
        $limit = max(1, min(50, $limit));
        $res   = $this->call('GET', 'host/list', ['page' => $page, 'limit' => $limit]);
        if (!$res['ok']) {
            throw new \RuntimeException('获取上游主机失败:' . $res['msg']);
        }
        $d = $res['data'];
        return [
            'list'     => (array) ($d['list'] ?? (isset($d[0]) ? $d : [])),
            'sum'      => (int) ($d['sum'] ?? 0),
            'max_page' => (int) ($d['max_page'] ?? 1),
        ];
    }

    // -----------------------------------------------------------------------
    // 快照 / 备份 / 安全组
    //
    // 3.8.0 财务系统对 mf_cloud 商品开放：
    // - 快照/备份：local_proxy/host/mf_cloud/{hostId}/...
    // - 安全组：console/v1/security_group（与 V10 一致）
    // 旧版本财务系统若未开放 local_proxy，则回退到 provision/default。
    // -----------------------------------------------------------------------

    private function mfHostPath(array $service, string $suffix = ''): string
    {
        $path = 'local_proxy/host/mf_cloud/' . $this->requireHostId($service);
        return '' !== $suffix ? $path . '/' . ltrim($suffix, '/') : $path;
    }

    /**
     * 财务系统明确返回「不是 mf_cloud 主机」时不再回退，避免掩盖真实原因。
     */
    private function localProxyHostMissing(array $res): bool
    {
        $msg = (string) ($res['msg'] ?? '');
        return !$res['ok'] && false !== strpos($msg, 'local_proxy_');
    }

    /**
     * 取系统盘上游 ID（快照/备份创建需要 disk_id）。
     */
    protected function systemDiskId(array $service): int
    {
        $res = $this->call('GET', $this->mfHostPath($service, 'disk'));
        if (!$res['ok']) {
            return 0;
        }
        $rows = $this->rowsFrom($res['data'], ['list', 'data', 'disk', 'disks']);
        foreach ($rows as $row) {
            $type = strtolower((string) ($row['type2'] ?? ($row['type'] ?? '')));
            if (in_array($type, ['system', 'sys'], true) || !empty($row['is_system'])) {
                $id = (int) ($row['id'] ?? ($row['disk_id'] ?? 0));
                if ($id > 0) {
                    return $id;
                }
            }
        }
        $first = (array) ($rows[0] ?? []);
        return (int) ($first['id'] ?? ($first['disk_id'] ?? 0));
    }

    public function snapshots(array $service): array
    {
        $res = $this->call('GET', $this->mfHostPath($service, 'snapshot'));
        if (!$res['ok'] && !$this->localProxyHostMissing($res)) {
            $res = $this->readProvision($service, 'snapshot');
        }
        if (!$res['ok']) {
            throw new \RuntimeException($res['msg'] ?: '获取快照列表失败');
        }
        return $this->resourceRows($this->rowsFrom($res['data'], ['list', 'data', 'snapshot', 'snapshots']), 'snapshot');
    }

    public function snapshotCreate(array $service, array $data): array
    {
        $body = [];
        foreach (['name', 'description'] as $key) {
            if (isset($data[$key]) && '' !== trim((string) $data[$key])) {
                $body[$key] = trim((string) $data[$key]);
            }
        }
        $diskId = (int) ($data['disk_id'] ?? 0) ?: $this->systemDiskId($service);
        if ($diskId > 0) {
            $body['disk_id'] = $diskId;
        }
        $res = $this->call('POST', $this->mfHostPath($service, 'snapshot'), $body);
        if (!$res['ok'] && !$this->localProxyHostMissing($res)) {
            $res = $this->call('POST', 'provision/default', array_merge([
                'id'     => $this->requireHostId($service),
                'func'   => 'snapshot_create',
                'is_api' => 1,
            ], $body));
        }
        return $this->opResult($res, '创建快照失败');
    }

    public function snapshotRestore(array $service, int $snapshotId): array
    {
        $res = $this->call('POST', $this->mfHostPath($service, 'snapshot/restore'), [
            'snapshot_id' => $snapshotId,
        ]);
        if (!$res['ok'] && !$this->localProxyHostMissing($res)) {
            $res = $this->call('POST', 'provision/default', [
                'id'          => $this->requireHostId($service),
                'func'        => 'snapshot_restore',
                'snapshot_id' => $snapshotId,
                'is_api'      => 1,
            ]);
        }
        return $this->opResult($res, '恢复快照失败');
    }

    public function snapshotDelete(array $service, int $snapshotId): array
    {
        $res = $this->call('DELETE', $this->mfHostPath($service, 'snapshot/' . $snapshotId));
        if (!$res['ok'] && !$this->localProxyHostMissing($res)) {
            $res = $this->call('POST', 'provision/default', [
                'id'          => $this->requireHostId($service),
                'func'        => 'snapshot_delete',
                'snapshot_id' => $snapshotId,
                'is_api'      => 1,
            ]);
        }
        return $this->opResult($res, '删除快照失败');
    }

    public function backups(array $service): array
    {
        $res = $this->call('GET', $this->mfHostPath($service, 'backup'));
        if (!$res['ok'] && !$this->localProxyHostMissing($res)) {
            $res = $this->readProvision($service, 'backup');
        }
        if (!$res['ok']) {
            throw new \RuntimeException($res['msg'] ?: '获取备份列表失败');
        }
        return $this->resourceRows($this->rowsFrom($res['data'], ['list', 'data', 'backup', 'backups']), 'backup');
    }

    public function backupCreate(array $service, array $data): array
    {
        $body = [];
        foreach (['name', 'description'] as $key) {
            if (isset($data[$key]) && '' !== trim((string) $data[$key])) {
                $body[$key] = trim((string) $data[$key]);
            }
        }
        $diskId = (int) ($data['disk_id'] ?? 0) ?: $this->systemDiskId($service);
        if ($diskId > 0) {
            $body['disk_id'] = $diskId;
        }
        $res = $this->call('POST', $this->mfHostPath($service, 'backup'), $body);
        if (!$res['ok'] && !$this->localProxyHostMissing($res)) {
            $res = $this->call('POST', 'provision/default', array_merge([
                'id'     => $this->requireHostId($service),
                'func'   => 'backup_create',
                'is_api' => 1,
            ], $body));
        }
        return $this->opResult($res, '创建备份失败');
    }

    public function backupRestore(array $service, int $backupId): array
    {
        $res = $this->call('POST', $this->mfHostPath($service, 'backup/restore'), [
            'backup_id' => $backupId,
        ]);
        if (!$res['ok'] && !$this->localProxyHostMissing($res)) {
            $res = $this->call('POST', 'provision/default', [
                'id'        => $this->requireHostId($service),
                'func'      => 'backup_restore',
                'backup_id' => $backupId,
                'is_api'    => 1,
            ]);
        }
        return $this->opResult($res, '恢复备份失败');
    }

    public function backupDelete(array $service, int $backupId): array
    {
        $res = $this->call('DELETE', $this->mfHostPath($service, 'backup/' . $backupId));
        if (!$res['ok'] && !$this->localProxyHostMissing($res)) {
            $res = $this->call('POST', 'provision/default', [
                'id'        => $this->requireHostId($service),
                'func'      => 'backup_delete',
                'backup_id' => $backupId,
                'is_api'    => 1,
            ]);
        }
        return $this->opResult($res, '删除备份失败');
    }

    /**
     * 财务上游暂未开放这些升级/磁盘购买接口，给出明确提示。
     */
    public function upgradeCommonConfig(array $service, array $data, bool $order = false): array
    {
        throw new \RuntimeException('财务上游未开放配置升级接口，请使用魔方云直连（cloud 类型）');
    }

    public function upgradeIpNum(array $service, array $data, bool $order = false): array
    {
        throw new \RuntimeException('财务上游未开放 IP 数量变更接口，请使用魔方云直连（cloud 类型）');
    }

    public function upgradeBackupConfig(array $service, string $type, int $num, bool $order = false): array
    {
        throw new \RuntimeException('财务上游未开放备份/快照数量变更接口，请使用魔方云直连（cloud 类型）');
    }

    public function diskPrice(array $service, array $data): array
    {
        throw new \RuntimeException('财务上游未开放磁盘购买询价接口，请使用魔方云直连（cloud 类型）');
    }

    public function diskOrder(array $service, array $data): array
    {
        throw new \RuntimeException('财务上游未开放磁盘购买接口，请使用魔方云直连（cloud 类型）');
    }

    public function diskResizePrice(array $service, array $data): array
    {
        throw new \RuntimeException('财务上游未开放磁盘扩容接口，请使用魔方云直连（cloud 类型）');
    }

    public function diskResizeOrder(array $service, array $data): array
    {
        throw new \RuntimeException('财务上游未开放磁盘扩容接口，请使用魔方云直连（cloud 类型）');
    }

    public function images(array $service): array
    {
        throw new \RuntimeException('财务上游未开放镜像购买接口，请使用魔方云直连（cloud 类型）');
    }

    public function imageCheck(array $service, int $imageId): array
    {
        throw new \RuntimeException('财务上游未开放镜像购买接口，请使用魔方云直连（cloud 类型）');
    }

    public function imageOrder(array $service, int $imageId): array
    {
        throw new \RuntimeException('财务上游未开放镜像购买接口，请使用魔方云直连（cloud 类型）');
    }

    /**
     * 财务上游退订：立即取消。
     */
    public function cancelHost(array $service, string $reason = ''): array
    {
        $res = $this->call('POST', 'host/cancel', [
            'id'     => $this->requireHostId($service),
            'type'   => 'Immediate',
            'reason' => '' !== $reason ? $reason : '用户申请退订',
        ]);
        return $this->opResult($res, '提交退订失败');
    }

    public function disks(array $service): array
    {
        $res = $this->call('GET', $this->mfHostPath($service, 'disk'));
        if (!$res['ok']) {
            throw new \RuntimeException($res['msg'] ?: '获取磁盘列表失败');
        }
        return $this->rowsFrom($res['data'], ['list', 'data', 'disk', 'disks']);
    }

    public function diskMount(array $service, int $diskId): array
    {
        $res = $this->call('POST', $this->mfHostPath($service, 'disk/' . $diskId . '/mount'));
        return $this->opResult($res, '挂载磁盘失败');
    }

    public function diskUnmount(array $service, int $diskId): array
    {
        $res = $this->call('POST', $this->mfHostPath($service, 'disk/' . $diskId . '/unmount'));
        return $this->opResult($res, '卸载磁盘失败');
    }

    public function vpcNetworks(array $service): array
    {
        $res = $this->call('GET', $this->mfHostPath($service, 'vpc_network'));
        if (!$res['ok']) {
            throw new \RuntimeException($res['msg'] ?: '获取 VPC 列表失败');
        }
        return $this->rowsFrom($res['data'], ['list', 'data', 'vpc_network', 'vpc_networks']);
    }

    public function vpcCreate(array $service, array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ('' === $name) {
            throw new \RuntimeException('请填写 VPC 名称');
        }
        $body = ['name' => $name];
        if (!empty($data['ips'])) {
            $body['ips'] = trim((string) $data['ips']);
        }
        $res = $this->call('POST', $this->mfHostPath($service, 'vpc_network_create'), $body);
        return $this->opResult($res, '创建 VPC 失败');
    }

    public function vpcChange(array $service, int $vpcId): array
    {
        $res = $this->call('POST', $this->mfHostPath($service, 'vpc_network_change'), ['vpc_network_id' => $vpcId]);
        return $this->opResult($res, '切换 VPC 失败');
    }

    public function vpcDelete(array $service, int $vpcId): array
    {
        $res = $this->call('POST', $this->mfHostPath($service, 'vpc_network_delete'), ['vpc_network_id' => $vpcId]);
        return $this->opResult($res, '删除 VPC 失败');
    }

    public function securityGroups(array $service): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('GET', 'console/v1/security_group', [
            'host_id' => $hostId,
            'limit'   => 100,
        ]);
        if (!$res['ok']) {
            $res = $this->readProvision($service, 'security_group');
        }
        if (!$res['ok']) {
            throw new \RuntimeException($res['msg'] ?: '获取安全组失败');
        }
        return $this->resourceRows($this->rowsFrom($res['data'], ['list', 'data', 'security_group', 'security_groups']), 'security_group');
    }

    public function securityGroupCreate(array $service, array $data): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ('' === $name) {
            throw new \RuntimeException('请填写安全组名称');
        }
        $body = [
            'name'        => $name,
            'description' => trim((string) ($data['description'] ?? '')),
            'host_id'     => $this->requireHostId($service),
        ];
        $res = $this->call('POST', 'console/v1/security_group', $body);
        if (!$res['ok']) {
            $res = $this->call('POST', 'provision/default', [
                'id'          => $this->requireHostId($service),
                'func'        => 'security_group_create',
                'name'        => $name,
                'description' => $body['description'],
                'is_api'      => 1,
            ]);
        }
        return $this->opResult($res, '创建安全组失败');
    }

    public function securityGroupDelete(array $service, int $groupId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('DELETE', 'console/v1/security_group/' . $groupId, ['host_id' => $hostId]);
        if (!$res['ok']) {
            $res = $this->call('POST', 'provision/default', [
                'id'                => $hostId,
                'func'              => 'security_group_delete',
                'security_group_id' => $groupId,
                'is_api'            => 1,
            ]);
        }
        return $this->opResult($res, '删除安全组失败');
    }

    public function securityGroupRules(array $service, int $groupId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('GET', 'console/v1/security_group/' . $groupId . '/rule', [
            'host_id' => $hostId,
            'limit'   => 100,
        ]);
        if (!$res['ok']) {
            $res = $this->readProvision($service, 'security_group_rule', ['security_group_id' => $groupId]);
        }
        if (!$res['ok']) {
            throw new \RuntimeException($res['msg'] ?: '获取安全组规则失败');
        }
        return $this->resourceRows($this->rowsFrom($res['data'], ['list', 'data', 'rule', 'rules']), 'security_group_rule');
    }

    public function securityGroupRuleCreate(array $service, int $groupId, array $data): array
    {
        $hostId = $this->requireHostId($service);
        $body   = [
            'host_id'     => $hostId,
            'description' => trim((string) ($data['description'] ?? '')),
            'direction'   => strtolower((string) ($data['direction'] ?? 'in')),
            'protocol'    => strtolower((string) ($data['protocol'] ?? 'tcp')),
            'port'        => trim((string) ($data['port'] ?? '')),
            'ip'          => trim((string) ($data['ip'] ?? '0.0.0.0/0')),
        ];
        if ('' === $body['port']) {
            unset($body['port']);
        }
        $res = $this->call('POST', 'console/v1/security_group/' . $groupId . '/rule', $body);
        if (!$res['ok']) {
            $res = $this->call('POST', 'provision/default', array_merge([
                'id'                => $hostId,
                'func'              => 'security_group_rule_create',
                'security_group_id' => $groupId,
                'is_api'            => 1,
            ], $body));
        }
        return $this->opResult($res, '创建安全组规则失败');
    }

    public function securityGroupRuleDelete(array $service, int $groupId, int $ruleId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('DELETE', 'console/v1/security_group/rule/' . $ruleId, ['host_id' => $hostId]);
        if (!$res['ok']) {
            $res = $this->call('POST', 'provision/default', [
                'id'                     => $hostId,
                'func'                   => 'security_group_rule_delete',
                'security_group_id'      => $groupId,
                'security_group_rule_id' => $ruleId,
                'is_api'                 => 1,
            ]);
        }
        return $this->opResult($res, '删除安全组规则失败');
    }

    public function securityGroupAttach(array $service, int $groupId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('POST', 'console/v1/security_group/' . $groupId . '/host/' . $hostId);
        if (!$res['ok']) {
            $res = $this->call('POST', 'provision/default', [
                'id'                => $hostId,
                'func'              => 'security_group_link',
                'security_group_id' => $groupId,
                'is_api'            => 1,
            ]);
        }
        return $this->opResult($res, '绑定安全组失败');
    }

    public function securityGroupDetach(array $service, int $groupId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('DELETE', 'console/v1/security_group/' . $groupId . '/host/' . $hostId);
        if (!$res['ok']) {
            $res = $this->call('POST', 'provision/default', [
                'id'                => $hostId,
                'func'              => 'security_group_unlink',
                'security_group_id' => $groupId,
                'is_api'            => 1,
            ]);
        }
        return $this->opResult($res, '解绑安全组失败');
    }

    /**
     * 读取型 provision/default 请求：优先 GET，失败后用 POST 重试。
     * 财务系统不同版本的模块动作对请求方式要求不一致。
     */
    private function readProvision(array $service, string $func, array $extra = []): array
    {
        $body = array_merge([
            'id'     => $this->requireHostId($service),
            'func'   => $func,
            'is_api' => 1,
        ], $extra);
        $res = $this->call('GET', 'provision/default', $body);
        if (!$res['ok']) {
            $res = $this->call('POST', 'provision/default', $body);
        }
        return $res;
    }

    /**
     * @param array<int,array> $rows
     * @return array<int,array>
     */
    protected function resourceRows(array $rows, string $kind): array
    {
        $map = [
            'snapshot' => [
                'id'          => ['id', 'snapshot_id'],
                'name'        => ['name', 'snapshot_name', 'title'],
                'description' => ['description', 'desc', 'remark'],
                'create_time' => ['create_time', 'time', 'created_at', 'create_at'],
                'status'      => ['status', 'state'],
                'size'        => ['size', 'disk_size'],
            ],
            'backup' => [
                'id'          => ['id', 'backup_id'],
                'name'        => ['name', 'backup_name', 'title'],
                'description' => ['description', 'desc', 'remark'],
                'create_time' => ['create_time', 'time', 'created_at', 'create_at'],
                'status'      => ['status', 'state'],
                'size'        => ['size', 'disk_size'],
            ],
            'security_group' => [
                'id'          => ['id', 'security_group_id'],
                'name'        => ['name', 'security_group_name'],
                'description' => ['description', 'desc', 'remark'],
                'create_time' => ['create_time', 'time', 'created_at'],
            ],
            'security_group_rule' => [
                'id'          => ['id', 'security_group_rule_id', 'rule_id'],
                'description' => ['description', 'desc', 'remark'],
                'direction'   => ['direction', 'type'],
                'protocol'    => ['protocol'],
                'port'        => ['port', 'port_range'],
                'ip'          => ['ip', 'cidr', 'ip_address'],
                'create_time' => ['create_time', 'time', 'created_at'],
            ],
        ];
        $fields = $map[$kind] ?? [];
        $out    = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $out[] = $this->normalizeRow($row, $fields);
        }
        return $out;
    }

    public static function agentPrice(array $p): float
    {
        foreach (['sale_price', 'price', 'product_price'] as $k) {
            if (isset($p[$k]) && is_numeric($p[$k]) && (float) $p[$k] > 0) {
                return (float) $p[$k];
            }
        }
        return 0.0;
    }
}
