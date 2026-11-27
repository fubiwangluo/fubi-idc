<?php
declare(strict_types=1);

namespace app\service\upstream;

/**
 * 智简魔方 V10 上游客户端。
 *
 * 接口来自 V10 官方 api/v1 与 console/v1。
 */
class V10Client extends BaseClient
{
    public function kind(): string
    {
        return 'v10';
    }

    public function test(): array
    {
        $this->auth(true);
        $res = $this->call('GET', 'api/v1/product');
        $out = [
            'ok'       => $res['ok'],
            'msg'      => $res['ok'] ? '连接成功' : ('连接失败:' . $res['msg']),
            'products' => count((array) ($res['data']['list'] ?? [])),
            'currency' => (string) ($res['data']['currency_code'] ?? $this->currency),
            'balance'  => null,
            'status'   => $res['ok'] ? '正常' : '异常',
        ];
        foreach (['api/v1/account', 'api/v1/user', 'console/v1/account'] as $ep) {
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
                // 忽略
            }
        }
        return $out;
    }

    /**
     * 分组及分组下商品。
     */
    public function groups(): array
    {
        $res = $this->call('GET', 'api/v1/group/product');
        if (!$res['ok']) {
            return [];
        }
        $groups = (array) ($res['data']['products'] ?? []);
        $out    = [];
        foreach ($groups as $g) {
            $gid = (string) ($g['id'] ?? '');
            if ('' === $gid) {
                continue;
            }
            $out[] = [
                'upstream_group_id' => $gid,
                'name'              => (string) ($g['name'] ?? ('分组 ' . $gid)),
                'products'          => array_map(
                    static fn ($p) => (string) ($p['id'] ?? ''),
                    (array) ($g['products'] ?? [])
                ),
            ];
        }
        return $out;
    }

    /**
     * 全部可代理商品，已合并分组信息。
     */
    public function products(): array
    {
        $res = $this->call('GET', 'api/v1/product');
        if (!$res['ok']) {
            throw new \RuntimeException('获取商品失败:' . $res['msg']);
        }
        $list = (array) ($res['data']['list'] ?? []);

        $groupOf = [];
        $groupNames = [];
        foreach ($this->groups() as $g) {
            $groupNames[$g['upstream_group_id']] = $g['name'];
            foreach ($g['products'] as $pid) {
                $groupOf[(string) $pid] = $g['upstream_group_id'];
            }
        }

        $out = [];
        foreach ($list as $p) {
            $id = (string) ($p['id'] ?? '');
            if ('' === $id) {
                continue;
            }
            // V10 / 魔方云商品可能用 product_pricings 提供多周期价格，
            // 优先按它取价，避免把「非月付商品」误当成月付。
            $prices = $this->priceMapFrom($p);
            $cycle  = $this->normalizeCycle((string) (
                $p['upstream_cycle'] ?? ($p['cycle'] ?? ($p['billingcycle'] ?? ''))
            ));
            if ('' === $cycle || !isset($prices[$cycle])) {
                foreach ($prices as $c => $v) {
                    if ((float) $v > 0) {
                        $cycle = (string) $c;
                        break;
                    }
                }
            }
            if ('' === $cycle) {
                $cycle = 'monthly';
            }
            $price = $this->agentPrice($p);
            if ($price <= 0 && isset($prices[$cycle])) {
                $price = (float) $prices[$cycle];
            }
            if ($price <= 0 && $prices) {
                foreach ($prices as $v) {
                    if ((float) $v > 0) {
                        $price = (float) $v;
                        break;
                    }
                }
            }
            $out[] = [
                'upstream_id'         => $id,
                'upstream_group_id'   => $groupOf[$id] ?? (string) ($p['product_group_id'] ?? ''),
                'upstream_group_name' => $groupNames[$groupOf[$id] ?? ''] ?? '',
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
                'mode'                => (string) ($p['mode'] ?? ($p['type'] ?? '')),
                'prices'              => $prices ?: [$cycle => $price],
                'raw'                 => $p,
            ];
        }
        return $out;
    }

    /**
     * 从 V10 商品项提取周期价格。
     *
     * @return array<string,float>
     */
    protected function priceMapFrom(array $p): array
    {
        $out      = [];
        $pricings = $p['product_pricings'] ?? ($p['pricings'] ?? []);
        if (is_string($pricings)) {
            $decoded  = json_decode($pricings, true);
            $pricings = is_array($decoded) ? $decoded : [];
        }
        $cycleFields = [
            'onetime' => 'onetime', 'hourly' => 'hourly',
            'monthly' => 'monthly', 'quarterly' => 'quarterly',
            'semiannually' => 'semiannual', 'annually' => 'annual',
            'biennially' => 'biennial', 'triennially' => 'triennial',
            'quinquennially' => 'quinquennial', 'tenly' => 'tenly',
        ];
        foreach ((array) $pricings as $pricing) {
            if (!is_array($pricing)) {
                continue;
            }
            $billing = $this->normalizeCycle((string) ($pricing['billingcycle'] ?? ($pricing['cycle'] ?? '')));
            if ('' !== $billing) {
                $amount = $pricing['price'] ?? ($pricing['product_price'] ?? null);
                if (is_numeric($amount)) {
                    $out[$billing] = (float) $amount;
                }
            }
            foreach ($cycleFields as $field => $cycle) {
                if (isset($pricing[$field]) && is_numeric($pricing[$field]) && (float) $pricing[$field] >= 0) {
                    $out[$cycle] = (float) $pricing[$field];
                }
            }
        }
        if (!$out) {
            $billing = $this->normalizeCycle((string) (
                $p['upstream_cycle'] ?? ($p['cycle'] ?? ($p['billingcycle'] ?? 'monthly'))
            ));
            $amount  = $this->agentPrice($p);
            if ('' !== $billing && $amount > 0) {
                $out[$billing] = $amount;
            }
        }
        return array_filter($out, static fn ($v) => (float) $v >= 0);
    }

    public function productDetail(string $id): array
    {
        $res = $this->call('GET', 'api/v1/product/' . rawurlencode($id), [
            'price_basis' => $this->priceBasis,
        ]);
        $data = $res['ok'] ? (array) ($res['data'] ?? []) : [];
        $product = (array) ($data['product'] ?? $data);
        if (empty($product)) {
            return [];
        }
        $product['self_defined_field'] = $data['self_defined_field'] ?? ($product['self_defined_field'] ?? []);
        // V10 节点若代理魔方云商品，详情会带 other_params（区域/线路/规格等）。
        $product['other_params']     = $data['other_params'] ?? ($product['other_params'] ?? []);
        $product['product_pricings'] = $data['product_pricings'] ?? ($data['pricings'] ?? ($product['product_pricings'] ?? []));
        return $product;
    }

    /**
     * 新购开通并支付。
     *
     * @param array $service 本地服务（需 upstream_id / cycle）
     * @param array $extra   扩展参数（config_options / self_defined_field）
     * @return array{upstream_host_id:int,upstream_order_id:string,upstream_invoice_id:string,amount:float,status:string,paid:bool,msg:string,raw:array}
     */
    /**
     * 详情是否包含魔方云模块配置。
     */
    protected function hasMfCloudParams(array $detail): bool
    {
        $params = $detail['other_params'] ?? [];
        if (is_string($params)) {
            $decoded = json_decode($params, true);
            $params  = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($params) || !$params) {
            return false;
        }
        return isset($params['data_center']) || isset($params['line']) || isset($params['duration'])
            || isset($params['option']) || isset($params['image']);
    }

    /**
     * 提交配置是否已经是魔方云模块结构。
     */
    protected function looksLikeMfCloudConfig(array $config): bool
    {
        foreach (['duration_id', 'data_center_id', 'line_id', 'line_spec_id'] as $key) {
            if (array_key_exists($key, $config)) {
                return true;
            }
        }
        return false;
    }

    /**
     * V10 商品的可购买选项：周期与自定义字段。
     *
     * @return array{cycles:array,options:array,host:array,password:array,custom_fields:array,allow_qty:array,currency_id:int}
     */
    public function configOptions(string $id, string $cycle = ''): array
    {
        $detail = $this->productDetail($id);
        if (!$detail) {
            return [];
        }

        // V10 节点代理的魔方云商品：详情带 other_params，购买配置是
        // 区域/线路/规格/镜像等模块字段，交给 CloudClient 统一解析。
        if ($this->hasMfCloudParams($detail)) {
            return (new CloudClient($this->supplier))->configOptionsFromDetail(
                ['product' => $detail, 'other_params' => $detail['other_params']],
                $cycle
            );
        }

        $cycles = [];
        if (isset($detail['cycle']) && is_array($detail['cycle'])) {
            foreach ($detail['cycle'] as $c) {
                $billing = (string) ($c['billingcycle'] ?? ($c['cycle'] ?? ''));
                if ('' === $billing) {
                    continue;
                }
                $cycles[] = [
                    'billingcycle' => $billing,
                    'label'        => $this->cycleLabel($billing),
                    'months'       => $this->cycleMonths($billing),
                    'price'        => (float) ($c['price'] ?? ($c['product_price'] ?? 0)),
                    'setup_fee'    => (float) ($c['setup_fee'] ?? 0),
                ];
            }
        }
        if (!$cycles) {
            $billing = $this->normalizeCycle((string) ($detail['cycle'] ?? $cycle ?: 'monthly'));
            $cycles[] = [
                'billingcycle' => $billing,
                'label'        => $this->cycleLabel($billing),
                'months'       => $this->cycleMonths($billing),
                'price'        => (float) ($detail['price'] ?? 0),
                'setup_fee'    => 0,
            ];
        }

        $options = [];
        $fields  = (array) ($detail['self_defined_field'] ?? ($detail['customfields'] ?? []));
        foreach ($fields as $field) {
            $name = trim((string) ($field['field_name'] ?? ($field['name'] ?? '')));
            if ('' === $name) {
                continue;
            }
            $type = strtolower((string) ($field['field_type'] ?? ($field['type'] ?? 'text')));
            $subs = [];
            if ('dropdown' === $type || 'select' === $type) {
                $rawOptions = (string) ($field['field_option'] ?? '');
                foreach (preg_split('/[\r\n,，]+/u', $rawOptions) ?: [] as $opt) {
                    $opt = trim($opt);
                    if ('' !== $opt) {
                        $subs[] = ['id' => $opt, 'name' => $opt, 'qty_min' => 0, 'qty_max' => 0];
                    }
                }
            }
            $options[] = [
                'id'      => (string) ($field['id'] ?? $name),
                'name'    => $name,
                'type'    => $type,
                'notes'   => (string) ($field['description'] ?? ''),
                'subs'    => $subs,
                'default' => $subs[0]['id'] ?? '',
            ];
        }

        $hostShow   = !empty($detail['custom_host_name']) || !empty($detail['custom_host_name_prefix']);
        $hostPrefix = (string) ($detail['custom_host_name_prefix'] ?? '');
        $allowRaw   = (string) ($detail['custom_host_name_string_allow'] ?? '');
        $hostLength = (int) ($detail['custom_host_name_string_length'] ?? 0);
        if ($hostLength < 5 || $hostLength > 50) {
            $hostLength = 12;
        }
        // 与 V10 generate_host_name() 一致：前缀 + 允许字符集随机串。
        $hostAllow = array_values(array_filter(array_map('trim', explode(',', $allowRaw))));
        if (!$hostAllow) {
            $hostAllow = ['number'];
        }

        return [
            'cycles'        => $cycles,
            'options'       => $options,
            'host'          => [
                'show'    => $hostShow ? '1' : '0',
                'prefix'  => $hostPrefix,
                'allow'   => $hostAllow,
                'length'  => $hostLength,
                'host'    => $hostShow ? $this->generateHostName($hostPrefix, $hostAllow, $hostLength) : '',
            ],
            'password'      => [],
            'custom_fields' => $fields,
            'allow_qty'     => [],
            'currency_id'   => 1,
        ];
    }

    /**
     * V10 暂不提供独立的询价接口，返回失败由本地周期价兜底。
     *
     * @return array{ok:bool,upstream_total:float,msg:string}
     */
    public function quote(string $id, string $cycle, array $configOptions, array $extra = []): array
    {
        return ['ok' => false, 'upstream_total' => 0.0, 'msg' => 'V10 暂不支持实时询价'];
    }

    public function create(array $service, array $extra = []): array
    {
        $pid = (string) ($service['upstream_id'] ?? '');
        if ('' === $pid) {
            throw new \RuntimeException('该商品未绑定上游商品 ID');
        }
        $cycle = (string) ($service['cycle'] ?? 'monthly');

        // V10 节点代理的魔方云商品需要把配置转换为模块结构
        // （duration_id、data_center_id、system_disk 对象等）。
        $config = $extra['config_options'] ?? [];
        if (is_string($config)) {
            $decoded = json_decode($config, true);
            $config  = is_array($decoded) ? $decoded : [];
        }
        if (empty($extra['_mf_cloud_normalized']) && $this->looksLikeMfCloudConfig((array) $config)) {
            return (new CloudClient($this->supplier))->create($service, $extra);
        }

        // V10 模块接口从 config_options 读取主机名/密码（CartValidate 的
        // password 校验就在配置数组里），只传顶层 host/password 会被判为未设置密码。
        if ($this->looksLikeMfCloudConfig((array) $config)) {
            if (!array_key_exists('hostname', $config) && !empty($extra['host'])) {
                $config['hostname'] = (string) $extra['host'];
            }
            if (!array_key_exists('password', $config) && !empty($extra['password'])) {
                $config['password'] = (string) $extra['password'];
            }
        }
        $extra['config_options'] = $config;

        try {
            $this->call('DELETE', 'console/v1/cart');
        } catch (\Throwable $e) {
            // 清空购物车失败不阻塞开通。
        }

        $cartBody = [
            'product_id'         => $pid,
            'qty'                => 1,
            'config_options'     => $extra['config_options'] ?? [],
            'self_defined_field' => $extra['self_defined_field'] ?? [],
        ];
        if (!empty($extra['host'])) {
            $cartBody['host'] = (string) $extra['host'];
        }
        if (!empty($extra['password'])) {
            $cartBody['password'] = (string) $extra['password'];
        }
        // 魔方云/部分 V10 版本同时读取 customfield，保留两份以兼容。
        if (!empty($extra['customfield'])) {
            $cartBody['customfield'] = $extra['customfield'];
        }
        $add = $this->call('POST', 'console/v1/cart', $cartBody);
        if (!$add['ok']) {
            throw new \RuntimeException('加入上游购物车失败:' . $add['msg']);
        }

        $settle = $this->call('POST', 'console/v1/cart/settle', ['positions' => [0]]);
        if (!$settle['ok']) {
            throw new \RuntimeException('上游结算失败:' . $settle['msg']);
        }
        $data    = $settle['data'];
        $orderId = (string) ($data['order_id'] ?? ($data['orderid'] ?? ($data['id'] ?? '')));
        $amount  = (float) ($data['amount'] ?? ($data['total'] ?? 0));
        $hostId  = $this->extractHostId($data);
        $paid    = $amount <= 0;
        $payMsg  = '';

        if (!$paid && '' !== $orderId) {
            $payResult = $this->payV10Order($orderId);
            $paid      = $payResult['paid'];
            $payMsg    = $payResult['msg'];
            $data      = array_merge($data, (array) ($payResult['data'] ?? []));
            $hostId    = $this->extractHostId($data) ?: $hostId;
        }

        return [
            'upstream_host_id'      => $hostId,
            'upstream_order_id'     => $orderId,
            'upstream_invoice_id'   => $orderId,
            'amount'                => $amount,
            'status'                => $hostId > 0 ? 'active' : ($paid ? 'pending' : 'unpaid'),
            'paid'                  => $paid,
            'msg'                   => $paid
                ? ($hostId > 0 ? '' : '上游已受理订单（#' . $orderId . '），主机创建中')
                : ('上游扣款失败:' . ($payMsg ?: '余额不足或未开启余额支付')),
            'raw'                   => $data,
        ];
    }

    public function renew(array $service, int $months, string $cycle = ''): array
    {
        $hostId = (int) ($service['upstream_host_id'] ?? 0);
        if ($hostId <= 0) {
            throw new \RuntimeException('服务缺少上游主机 ID');
        }
        $cycle = $cycle ?: (string) ($service['cycle'] ?? 'monthly');
        $res = $this->call('POST', 'console/v1/host/' . $hostId . '/renew', [
            'billing_cycle' => $cycle,
            'price_basis'   => $this->priceBasis,
        ]);
        if (!$res['ok']) {
            throw new \RuntimeException('上游续费失败:' . $res['msg']);
        }
        $data    = $res['data'];
        $orderId = (string) ($data['id'] ?? ($data['order_id'] ?? ''));
        $amount  = (float) ($data['amount'] ?? 0);
        $code    = strtolower(trim((string) ($res['raw']['code'] ?? ($data['code'] ?? ''))));
        $paid    = false;
        $msg     = '';

        // V10 续费接口用 code=Paid/Unpaid 表示支付状态，不能只看金额，
        // 否则已支付的订单会被再扣一次。
        if ('paid' === $code) {
            $paid = true;
        } elseif ('' !== $orderId) {
            $payResult = $this->payV10Order($orderId);
            $paid      = $payResult['paid'];
            $msg       = $payResult['msg'];
            $data      = array_merge($data, (array) ($payResult['data'] ?? []));
        } elseif ($amount <= 0) {
            $paid = true;
        } else {
            $msg = '上游续费状态未知' . ('' !== $code ? '（' . $code . '）' : '');
        }

        return [
            'upstream_order_id'   => $orderId,
            'upstream_invoice_id' => $orderId,
            'amount'              => $amount,
            'paid'                => $paid,
            'status'              => $paid ? 'paid' : 'unpaid',
            'msg'                 => $paid ? '' : ('上游续费订单未支付:' . ($msg ?: '请检查上游余额')),
            'raw'                 => $data,
        ];
    }

    /**
     * V10 余额支付：credit → coin/pay（上游强制代币时）→ pay，
     * 支付结果不确定时按订单号查询支付状态，避免重复扣款或误判失败。
     *
     * @return array{paid:bool,msg:string,data:array}
     */
    protected function payV10Order(string $orderId): array
    {
        if ('' === $orderId) {
            return ['paid' => false, 'msg' => '缺少上游订单号', 'data' => []];
        }
        $credit     = $this->call('POST', 'console/v1/credit', ['id' => $orderId, 'use' => 1]);
        $creditData = (array) ($credit['data'] ?? []);
        if (!$credit['ok'] && empty($creditData['no_credit'])) {
            return $this->v10PaymentFallback($orderId, (string) $credit['msg'], $creditData);
        }
        if (!empty($creditData['customfields']['agent_use_coin'])) {
            $coin = $this->call('POST', 'console/v1/coin/pay', [
                'auto'            => 1,
                'coin_coupon_ids' => [],
                'order_id'        => (int) ($creditData['id'] ?? $orderId),
                'use'             => 1,
            ]);
            if (!$coin['ok']) {
                $fallback = $this->v10PaymentFallback(
                    $orderId,
                    (string) $coin['msg'],
                    array_merge($creditData, (array) ($coin['data'] ?? []))
                );
                if ($fallback['paid']) {
                    return $fallback;
                }
            }
        }
        $pay  = $this->call('POST', 'console/v1/pay', ['id' => $orderId, 'gateway' => 'credit']);
        $data = array_merge($creditData, (array) ($pay['data'] ?? []));
        if ($this->v10PaymentAccepted($pay)) {
            return ['paid' => true, 'msg' => '', 'data' => $data];
        }
        $fallback = $this->v10PaymentFallback($orderId, (string) $pay['msg'], $data);
        if ($fallback['paid']) {
            return $fallback;
        }
        return [
            'paid' => false,
            'msg'  => (string) ($fallback['msg'] ?: ($pay['msg'] ?: '上游扣款失败')),
            'data' => $data,
        ];
    }

    protected function v10PaymentAccepted(array $res): bool
    {
        $status = (int) ($res['raw']['status'] ?? ($res['status'] ?? 0));
        if (!in_array($status, [200, 1001], true)) {
            return false;
        }
        $data = (array) ($res['data'] ?? []);
        $code = strtolower(trim((string) (
            $res['raw']['code'] ?? ($data['code'] ?? ($data['PayStatus'] ?? ($data['payment_status'] ?? '')))
        )));
        return !in_array($code, ['unpaid', 'upaid', 'pending'], true);
    }

    /**
     * @return array{paid:bool,msg:string,data:array}
     */
    protected function v10PaymentFallback(string $orderId, string $msg, array $data): array
    {
        $res = $this->call('GET', 'console/v1/pay/' . $orderId . '/status');
        $row = (array) ($res['data'] ?? []);
        $code = strtolower(trim((string) (
            $res['raw']['code'] ?? ($row['code'] ?? ($row['PayStatus'] ?? ($row['payment_status'] ?? ($row['status'] ?? ''))))
        )));
        if ($res['ok'] && 'paid' === $code) {
            return ['paid' => true, 'msg' => '', 'data' => array_merge($data, $row)];
        }
        return [
            'paid' => false,
            'msg'  => $res['ok']
                ? ('' !== $code ? ('上游支付状态：' . $code) : $msg)
                : ('支付状态查询失败：' . ($res['msg'] ?: $msg)),
            'data' => array_merge($data, $row),
        ];
    }

    /**
     * 结算/支付响应里的主机 ID（兼容数组与逗号字符串）。
     */
    protected function extractHostId(array $data): int
    {
        foreach (['host_ids', 'hostid', 'host_id'] as $key) {
            if (!array_key_exists($key, $data)) {
                continue;
            }
            $value = $data[$key];
            if (is_array($value)) {
                foreach ($value as $item) {
                    $id = (int) (is_array($item) ? ($item['id'] ?? 0) : $item);
                    if ($id > 0) {
                        return $id;
                    }
                }
                continue;
            }
            foreach (preg_split('/[,\s]+/', (string) $value) ?: [] as $item) {
                $id = (int) $item;
                if ($id > 0) {
                    return $id;
                }
            }
        }
        return 0;
    }

    /**
     * V10 主机电源操作（模块接口）。
     *
     * @return array{ok:bool,msg:string,data:array}
     */
    public function power(array $service, string $func, array $extra = []): array
    {
        $hostId = (int) ($service['upstream_host_id'] ?? 0);
        if ($hostId <= 0) {
            throw new \RuntimeException('服务缺少上游主机 ID');
        }
        $allow = ['on', 'off', 'reboot', 'hard_off', 'hard_reboot', 'vnc', 'status', 'reinstall', 'crack_pass', 'reset_password', 'rescue', 'exit_rescue'];
        if (!in_array($func, $allow, true)) {
            throw new \RuntimeException('不支持的操作');
        }
        $res = $this->call('POST', 'console/v1/host/' . $hostId . '/module/' . $func, $extra);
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
        $hostId = (int) ($service['upstream_host_id'] ?? 0);
        if ($hostId <= 0) {
            throw new \RuntimeException('服务缺少上游主机 ID');
        }
        $res  = $this->call('GET', 'console/v1/host/' . $hostId);
        $data = (array) ($res['data']['host'] ?? $res['data']);
        $raw  = strtolower((string) ($data['status'] ?? ($data['domainstatus'] ?? '')));
        $map  = ['active' => 'on', 'on' => 'on', 'running' => 'on', 'suspended' => 'off', 'off' => 'off'];
        return [
            'status' => $map[$raw] ?? $raw,
            'label'  => (string) ($data['status'] ?? ''),
        ];
    }

    /**
     * 上游主机详情。
     */
    public function hostInfo(int $hostId): array
    {
        $res = $this->call('GET', 'console/v1/host/' . $hostId);
        if (!$res['ok']) {
            return [];
        }
        $data = (array) ($res['data']['host'] ?? $res['data']);
        return $data;
    }

    /**
     * 监控数据。
     *
     * @return array{unit:string,labels:array,series:array}
     */
    public function monitor(int $hostId, string $type): array
    {
        $res = $this->call('GET', 'console/v1/host/' . $hostId . '/chart', ['type' => $type]);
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
        if ('suspend' === $action) {
            $res = $this->call('POST', 'console/v1/host/' . $hostId . '/module/suspend', [
                'suspend_type'   => 'downstream',
                'suspend_reason' => '下游代理商暂停',
            ]);
        } elseif ('unsuspend' === $action) {
            $res = $this->call('POST', 'console/v1/host/' . $hostId . '/module/unsuspend');
        } else {
            $res = $this->call('POST', 'console/v1/refund', [
                'host_id'        => $hostId,
                'type'           => 'Immediate',
                'suspend_reason' => '下游代理商删除',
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
        $res   = $this->call('GET', 'console/v1/host', ['page' => $page, 'limit' => $limit]);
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
    // 快照 / 备份 / 安全组（V10 与魔方云共用 console/v1 接口）
    // -----------------------------------------------------------------------

    public function snapshots(array $service): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('GET', 'console/v1/mf_cloud/' . $hostId . '/snapshot');
        if (!$res['ok']) {
            throw new \RuntimeException($res['msg'] ?: '获取快照列表失败');
        }
        return $this->resourceRows($this->rowsFrom($res['data'], ['list', 'data', 'snapshot', 'snapshots']), 'snapshot');
    }

    public function snapshotCreate(array $service, array $data): array
    {
        $hostId = $this->requireHostId($service);
        $body   = [];
        foreach (['name', 'description'] as $key) {
            if (isset($data[$key]) && '' !== trim((string) $data[$key])) {
                $body[$key] = trim((string) $data[$key]);
            }
        }
        // V10 快照/备份创建必须指定磁盘，默认取系统盘。
        $diskId = (int) ($data['disk_id'] ?? 0);
        if ($diskId <= 0) {
            $diskId = $this->systemDiskId($service);
        }
        if ($diskId <= 0) {
            throw new \RuntimeException('无法获取系统盘 ID，暂不能创建快照');
        }
        $body['disk_id'] = $diskId;
        $res = $this->call('POST', 'console/v1/mf_cloud/' . $hostId . '/snapshot', $body);
        return $this->opResult($res, '创建快照失败');
    }

    public function snapshotRestore(array $service, int $snapshotId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('POST', 'console/v1/mf_cloud/' . $hostId . '/snapshot/restore', [
            'snapshot_id' => $snapshotId,
        ]);
        return $this->opResult($res, '恢复快照失败');
    }

    public function snapshotDelete(array $service, int $snapshotId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('DELETE', 'console/v1/mf_cloud/' . $hostId . '/snapshot/' . $snapshotId);
        return $this->opResult($res, '删除快照失败');
    }

    public function backups(array $service): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('GET', 'console/v1/mf_cloud/' . $hostId . '/backup');
        if (!$res['ok']) {
            throw new \RuntimeException($res['msg'] ?: '获取备份列表失败');
        }
        return $this->resourceRows($this->rowsFrom($res['data'], ['list', 'data', 'backup', 'backups']), 'backup');
    }

    public function backupCreate(array $service, array $data): array
    {
        $hostId = $this->requireHostId($service);
        $body   = [];
        foreach (['name', 'description'] as $key) {
            if (isset($data[$key]) && '' !== trim((string) $data[$key])) {
                $body[$key] = trim((string) $data[$key]);
            }
        }
        $diskId = (int) ($data['disk_id'] ?? 0);
        if ($diskId <= 0) {
            $diskId = $this->systemDiskId($service);
        }
        if ($diskId <= 0) {
            throw new \RuntimeException('无法获取系统盘 ID，暂不能创建备份');
        }
        $body['disk_id'] = $diskId;
        $res = $this->call('POST', 'console/v1/mf_cloud/' . $hostId . '/backup', $body);
        return $this->opResult($res, '创建备份失败');
    }

    /**
     * 取系统盘上游 ID（快照/备份创建需要 disk_id）。
     */
    protected function systemDiskId(array $service): int
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('GET', 'console/v1/mf_cloud/' . $hostId . '/disk');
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

    public function backupRestore(array $service, int $backupId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('POST', 'console/v1/mf_cloud/' . $hostId . '/backup/restore', [
            'backup_id' => $backupId,
        ]);
        return $this->opResult($res, '恢复备份失败');
    }

    public function backupDelete(array $service, int $backupId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('DELETE', 'console/v1/mf_cloud/' . $hostId . '/backup/' . $backupId);
        return $this->opResult($res, '删除备份失败');
    }

    public function securityGroups(array $service): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('GET', 'console/v1/security_group', [
            'host_id' => $hostId,
            'limit'   => 100,
        ]);
        if (!$res['ok']) {
            throw new \RuntimeException($res['msg'] ?: '获取安全组失败');
        }
        return $this->resourceRows($this->rowsFrom($res['data'], ['list', 'data', 'security_group', 'security_groups']), 'security_group');
    }

    public function securityGroupCreate(array $service, array $data): array
    {
        $hostId = $this->requireHostId($service);
        $name   = trim((string) ($data['name'] ?? ''));
        if ('' === $name) {
            throw new \RuntimeException('请填写安全组名称');
        }
        $res = $this->call('POST', 'console/v1/security_group', [
            'name'             => $name,
            'description'      => trim((string) ($data['description'] ?? '')),
            'host_id'          => $hostId,
            'auto_create_rule' => 0,
        ]);
        return $this->opResult($res, '创建安全组失败');
    }

    public function securityGroupDelete(array $service, int $groupId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('DELETE', 'console/v1/security_group/' . $groupId, ['host_id' => $hostId]);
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
            'protocol'    => strtolower((string) ($data['protocol'] ?? 'all')),
            'port'        => trim((string) ($data['port'] ?? '')),
            'ip'          => trim((string) ($data['ip'] ?? '')),
        ];
        if ('' === $body['port']) {
            unset($body['port']);
        }
        $res = $this->call('POST', 'console/v1/security_group/' . $groupId . '/rule', $body);
        return $this->opResult($res, '创建安全组规则失败');
    }

    public function securityGroupRuleDelete(array $service, int $groupId, int $ruleId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('DELETE', 'console/v1/security_group/rule/' . $ruleId, ['host_id' => $hostId]);
        return $this->opResult($res, '删除安全组规则失败');
    }

    public function securityGroupAttach(array $service, int $groupId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('POST', 'console/v1/security_group/' . $groupId . '/host/' . $hostId);
        return $this->opResult($res, '绑定安全组失败');
    }

    public function securityGroupDetach(array $service, int $groupId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('DELETE', 'console/v1/security_group/' . $groupId . '/host/' . $hostId);
        return $this->opResult($res, '解绑安全组失败');
    }

    // -----------------------------------------------------------------------
    // 高级运维：配置升级 / 磁盘 / IP / 备份数量 / VPC / 退订
    // -----------------------------------------------------------------------

    /**
     * 配置升级（CPU/内存/带宽/流量/防御）。$order=false 询价，true 下单并支付。
     */
    public function upgradeCommonConfig(array $service, array $data, bool $order = false): array
    {
        $hostId = $this->requireHostId($service);
        $body   = [];
        foreach (['cpu', 'memory', 'bw', 'flow', 'peak_defence'] as $key) {
            if (isset($data[$key]) && '' !== trim((string) $data[$key])) {
                $body[$key] = (float) $data[$key];
            }
        }
        if (!$body) {
            throw new \RuntimeException('请填写要调整的配置');
        }
        $path = 'console/v1/mf_cloud/' . $hostId . '/common_config' . ($order ? '/order' : '');
        $res  = $this->call($order ? 'POST' : 'GET', $path, $body);
        return $order ? $this->finalizeOrder($res, '升级') : $this->quoteResult($res, $body);
    }

    /**
     * 附加 IPv4/IPv6 数量。
     */
    public function upgradeIpNum(array $service, array $data, bool $order = false): array
    {
        $hostId = $this->requireHostId($service);
        $body   = [
            'ip_num'   => (int) ($data['ip_num'] ?? 0),
            'ipv6_num' => (int) ($data['ipv6_num'] ?? 0),
        ];
        foreach (['ip', 'ipv6'] as $key) {
            if (!empty($data[$key]) && is_array($data[$key])) {
                $body[$key] = array_values($data[$key]);
            }
        }
        $path = 'console/v1/mf_cloud/' . $hostId . '/ip_num' . ($order ? '/order' : '');
        $res  = $this->call($order ? 'POST' : 'GET', $path, $body);
        return $order ? $this->finalizeOrder($res, 'IP 数量调整') : $this->quoteResult($res, $body);
    }

    /**
     * 备份/快照数量升降级。$type: backup|snap
     */
    public function upgradeBackupConfig(array $service, string $type, int $num, bool $order = false): array
    {
        $hostId = $this->requireHostId($service);
        $type   = 'snap' === strtolower($type) ? 'snap' : 'backup';
        $body   = ['type' => $type, 'num' => max(0, $num)];
        $path   = 'console/v1/mf_cloud/' . $hostId . '/backup_config' . ($order ? '/order' : '');
        $res    = $this->call($order ? 'POST' : 'GET', $path, $body);
        return $order ? $this->finalizeOrder($res, '备份数量调整') : $this->quoteResult($res, $body);
    }

    /**
     * 磁盘列表。
     */
    public function disks(array $service): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('GET', 'console/v1/mf_cloud/' . $hostId . '/disk');
        if (!$res['ok']) {
            throw new \RuntimeException($res['msg'] ?: '获取磁盘列表失败');
        }
        return $this->rowsFrom($res['data'], ['list', 'data', 'disk', 'disks']);
    }

    public function diskPrice(array $service, array $data): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('POST', 'console/v1/mf_cloud/' . $hostId . '/disk/price', $this->diskPayload($data));
        return $this->quoteResult($res, $data);
    }

    public function diskOrder(array $service, array $data): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('POST', 'console/v1/mf_cloud/' . $hostId . '/disk/order', $this->diskPayload($data));
        return $this->finalizeOrder($res, '磁盘变更');
    }

    public function diskResizePrice(array $service, array $data): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('POST', 'console/v1/mf_cloud/' . $hostId . '/disk/resize', $this->diskResizePayload($data));
        return $this->quoteResult($res, $data);
    }

    public function diskResizeOrder(array $service, array $data): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('POST', 'console/v1/mf_cloud/' . $hostId . '/disk/resize/order', $this->diskResizePayload($data));
        return $this->finalizeOrder($res, '磁盘扩容');
    }

    public function diskMount(array $service, int $diskId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('POST', 'console/v1/mf_cloud/' . $hostId . '/disk/' . $diskId . '/mount');
        return $this->opResult($res, '挂载磁盘失败');
    }

    public function diskUnmount(array $service, int $diskId): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('POST', 'console/v1/mf_cloud/' . $hostId . '/disk/' . $diskId . '/unmount');
        return $this->opResult($res, '卸载磁盘失败');
    }

    public function vpcNetworks(array $service): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('GET', 'console/v1/mf_cloud/' . $hostId . '/vpc_network');
        if (!$res['ok']) {
            throw new \RuntimeException($res['msg'] ?: '获取 VPC 列表失败');
        }
        return $this->rowsFrom($res['data'], ['list', 'data', 'vpc_network', 'vpc_networks']);
    }

    public function vpcCreate(array $service, array $data): array
    {
        $hostId = $this->requireHostId($service);
        $name   = trim((string) ($data['name'] ?? ''));
        if ('' === $name) {
            throw new \RuntimeException('请填写 VPC 名称');
        }
        $body = ['name' => $name];
        if (!empty($data['ips'])) {
            $body['ips'] = trim((string) $data['ips']);
        }
        $res = $this->call('POST', 'console/v1/mf_cloud/' . $hostId . '/vpc_network', $body);
        return $this->opResult($res, '创建 VPC 失败');
    }

    public function vpcChange(array $service, int $vpcId): array
    {
        $hostId = $this->requireHostId($service);
        if ($vpcId <= 0) {
            throw new \RuntimeException('请选择要切换的 VPC');
        }
        $res = $this->call('PUT', 'console/v1/mf_cloud/' . $hostId . '/vpc_network', ['vpc_network_id' => $vpcId]);
        return $this->opResult($res, '切换 VPC 失败');
    }

    public function vpcDelete(array $service, int $vpcId): array
    {
        $hostId = $this->requireHostId($service);
        if ($vpcId <= 0) {
            throw new \RuntimeException('缺少 VPC ID');
        }
        $res = $this->call('DELETE', 'console/v1/mf_cloud/' . $hostId . '/vpc_network/' . $vpcId);
        return $this->opResult($res, '删除 VPC 失败');
    }

    /**
     * 商品可选镜像（用于购买付费镜像）。
     */
    public function images(array $service): array
    {
        $pid = (string) ($service['upstream_id'] ?? '');
        if ('' === $pid) {
            throw new \RuntimeException('服务缺少上游商品 ID');
        }
        $res = $this->call('GET', 'console/v1/product/' . rawurlencode($pid) . '/mf_cloud/image');
        if (!$res['ok']) {
            throw new \RuntimeException($res['msg'] ?: '获取镜像列表失败');
        }
        return $this->rowsFrom($res['data'], ['list', 'data', 'image', 'images']);
    }

    public function imageCheck(array $service, int $imageId): array
    {
        $hostId = $this->requireHostId($service);
        if ($imageId <= 0) {
            throw new \RuntimeException('请选择镜像');
        }
        $res = $this->call('GET', 'console/v1/mf_cloud/' . $hostId . '/image/check', ['image_id' => $imageId]);
        return $this->quoteResult($res, ['image_id' => $imageId]);
    }

    public function imageOrder(array $service, int $imageId): array
    {
        $hostId = $this->requireHostId($service);
        if ($imageId <= 0) {
            throw new \RuntimeException('请选择镜像');
        }
        $res = $this->call('POST', 'console/v1/mf_cloud/' . $hostId . '/image/order', ['image_id' => $imageId]);
        return $this->finalizeOrder($res, '镜像购买');
    }

    /**
     * 退订/删除实例（V10 为退款删除协议）。
     */
    public function cancelHost(array $service, string $reason = ''): array
    {
        $hostId = $this->requireHostId($service);
        $res    = $this->call('POST', 'console/v1/refund', [
            'host_id'        => $hostId,
            'suspend_reason' => '' !== $reason ? $reason : '用户申请退订',
            'type'           => 'Immediate',
        ]);
        return $this->opResult($res, '提交退订失败');
    }

    /**
     * @return array<int,array{size:int,type:string}>
     */
    private function diskPayload(array $data): array
    {
        $payload = [];
        if (!empty($data['add_disk']) && is_array($data['add_disk'])) {
            $add = [];
            foreach ($data['add_disk'] as $disk) {
                $size = (int) ($disk['size'] ?? 0);
                if ($size > 0) {
                    $add[] = ['size' => $size, 'type' => (string) ($disk['type'] ?? '')];
                }
            }
            if ($add) {
                $payload['add_disk'] = $add;
            }
        }
        if (!empty($data['remove_disk_id']) && is_array($data['remove_disk_id'])) {
            $payload['remove_disk_id'] = array_values(array_filter(array_map('intval', $data['remove_disk_id'])));
        }
        if (!$payload) {
            throw new \RuntimeException('请选择要新增或取消的磁盘');
        }
        return $payload;
    }

    /**
     * @return array<int,array{id:int,size:int}>
     */
    private function diskResizePayload(array $data): array
    {
        $list = [];
        foreach ((array) ($data['resize_data_disk'] ?? []) as $disk) {
            $id   = (int) ($disk['id'] ?? 0);
            $size = (int) ($disk['size'] ?? 0);
            if ($id > 0 && $size > 0) {
                $list[] = ['id' => $id, 'size' => $size];
            }
        }
        if (!$list) {
            throw new \RuntimeException('请选择磁盘并填写新容量');
        }
        return ['resize_data_disk' => $list];
    }

    private function quoteResult(array $res, array $request): array
    {
        if (!$res['ok']) {
            return ['ok' => false, 'msg' => $res['msg'], 'data' => []];
        }
        $data = (array) $res['data'];
        return [
            'ok'    => true,
            'msg'   => (string) ($data['description'] ?? '询价成功'),
            'price' => (float) ($data['price'] ?? ($data['amount'] ?? 0)),
            'data'  => $data,
        ];
    }

    private function finalizeOrder(array $res, string $label): array
    {
        if (!$res['ok']) {
            return ['ok' => false, 'msg' => $res['msg'], 'data' => []];
        }
        $data    = (array) $res['data'];
        $orderId = (string) ($data['id'] ?? ($data['order_id'] ?? ($data['orderid'] ?? '')));
        if ('' === $orderId) {
            return ['ok' => true, 'msg' => $label . '请求已提交', 'data' => $data];
        }
        $pay = $this->payV10Order($orderId);
        return [
            'ok'       => $pay['paid'],
            'msg'      => $pay['paid'] ? ($label . '订单已支付，正在处理') : $pay['msg'],
            'order_id' => $orderId,
            'data'     => array_merge($data, (array) ($pay['data'] ?? [])),
        ];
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

    /**
     * 生成默认主机名，规则与 V10 generate_host_name() 一致。
     *
     * @param array<int,string> $allow number / upper / lower / special
     */
    public function generateHostName(string $prefix, array $allow, int $length): string
    {
        return self::makeHostName($prefix, $allow, $length);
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
