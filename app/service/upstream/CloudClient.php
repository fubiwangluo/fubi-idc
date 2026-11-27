<?php
declare(strict_types=1);

namespace app\service\upstream;

/**
 * 智简魔方云（mf_cloud / V10）上游客户端。
 *
 * 魔方云本身就是一套 V10 业务系统，对外接口与 V10 一致：
 * - 鉴权 POST /api/v1/auth
 * - 商品 GET /api/v1/product、GET /api/v1/product/{id}
 * - 分组 GET /api/v1/group/product
 * - 购物车/结算/支付 console/v1/cart、console/v1/cart/settle、console/v1/pay
 * - 主机 console/v1/mf_cloud/{id}、console/v1/mf_cloud/{id}/{action}
 *
 * 与普通 V10 商品不同，魔方云商品的购买配置在商品详情的 other_params 中，
 * 由区域(data_center)、线路(line)、规格(line_spec)、镜像(image)、CPU/内存/
 * 磁盘/带宽等 option 组成，本类负责把这些配置转换成前台可选的购买选项。
 *
 * 参考：智简魔方财务 3.8.0 的 servers/mf_cloud 插件
 * （ProductUpstreamSync / ProductImportPolicy / LocalProxyService）。
 */
class CloudClient extends V10Client
{
    /** @var array<string,array> 单次请求内缓存商品详情，避免开通时重复拉取。 */
    private array $detailCache = [];

    public function kind(): string
    {
        return 'cloud';
    }

    public function test(): array
    {
        try {
            $this->auth(true);
        } catch (\Throwable $e) {
            return [
                'ok'       => false,
                'msg'      => '连接失败：' . $e->getMessage(),
                'products' => 0,
                'currency' => (string) $this->currency,
                'balance'  => null,
                'status'   => '异常',
            ];
        }

        $res   = $this->call('GET', 'api/v1/product');
        $list  = $this->listFrom($res);
        $cloud = 0;
        foreach ($list as $p) {
            if ($this->isCloudProduct((array) $p)) {
                $cloud++;
            }
        }

        $out = [
            'ok'       => $res['ok'],
            'msg'      => $res['ok']
                ? ('连接成功，可代理商品 ' . count($list) . ' 个（魔方云商品 ' . $cloud . ' 个）')
                : ('连接失败:' . $res['msg']),
            'products' => count($list),
            'currency' => (string) ($res['data']['currency_code'] ?? $this->currency),
            'balance'  => null,
            'status'   => $res['ok'] ? '正常' : '异常',
        ];

        foreach (['console/v1/account', 'console/v1/user', 'api/v1/account'] as $ep) {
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
                // 忽略余额探测失败，不影响连接结论。
            }
        }

        return $out;
    }

    /**
     * 商品分组。优先使用官方分组接口，失败时按商品自带的 group 字段归并。
     *
     * @return array<int,array{upstream_group_id:string,name:string,products:array}>
     */
    public function groups(): array
    {
        $res = $this->call('GET', 'api/v1/group/product');
        if ($res['ok']) {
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
                        static fn ($p) => (string) (is_array($p) ? ($p['id'] ?? '') : $p),
                        (array) ($g['products'] ?? [])
                    ),
                ];
            }
            if ($out) {
                return $out;
            }
        }

        // 魔方云部分版本没有分组接口，按商品字段兜底。
        $list    = $this->listFrom($this->call('GET', 'api/v1/product'));
        $buckets = [];
        foreach ($list as $p) {
            $p   = (array) $p;
            $gid = (string) ($p['product_group_id'] ?? ($p['group_id'] ?? ($p['gid'] ?? '')));
            if ('' === $gid) {
                continue;
            }
            if (!isset($buckets[$gid])) {
                $buckets[$gid] = [
                    'upstream_group_id' => $gid,
                    'name'              => (string) ($p['product_group_name'] ?? ($p['group_name'] ?? ('分组 ' . $gid))),
                    'products'          => [],
                ];
            }
            $buckets[$gid]['products'][] = (string) ($p['id'] ?? '');
        }
        return array_values($buckets);
    }

    /**
     * 可代理商品列表。
     *
     * @return array<int,array>
     */
    public function products(): array
    {
        $res = $this->call('GET', 'api/v1/product');
        if (!$res['ok']) {
            throw new \RuntimeException('获取商品失败:' . $res['msg']);
        }
        $list = $this->listFrom($res);

        $groupOf    = [];
        $groupNames = [];
        try {
            foreach ($this->groups() as $g) {
                $groupNames[$g['upstream_group_id']] = $g['name'];
                foreach ($g['products'] as $pid) {
                    $groupOf[(string) $pid] = $g['upstream_group_id'];
                }
            }
        } catch (\Throwable $e) {
            // 分组失败不影响商品同步。
        }

        $out = [];
        foreach ($list as $p) {
            $p  = (array) $p;
            $id = (string) ($p['id'] ?? '');
            if ('' === $id) {
                continue;
            }
            $out[] = $this->normalizeProduct($p, $groupOf, $groupNames);
        }
        return $out;
    }

    /**
     * 商品详情。
     *
     * 魔方云详情必须带 mode=sync 才能拿到完整的 other_params（区域/线路/规格/
     * 镜像/计价表），这与财务系统 3.8.0 的 ProductUpstreamSync 保持一致。
     */
    public function productDetail(string $id): array
    {
        $data    = $this->detail($id, true);
        $product = (array) ($data['product'] ?? $data);
        if (empty($product)) {
            return [];
        }
        $product['self_defined_field'] = $data['self_defined_field'] ?? ($product['self_defined_field'] ?? []);
        $product['other_params']       = $data['other_params'] ?? ($product['other_params'] ?? []);
        $product['product_pricings']   = $data['product_pricings'] ?? ($data['pricings'] ?? ($product['product_pricings'] ?? []));
        $product['upgrade_product']    = $data['upgrade_product'] ?? ($product['upgrade_product'] ?? []);
        return $product;
    }

    /**
     * 购买选项：周期、区域、线路、规格、镜像、CPU/内存/磁盘/带宽等。
     *
     * @return array{cycles:array,options:array,host:array,password:array,custom_fields:array,allow_qty:array,currency_id:int}
     */
    public function configOptions(string $id, string $cycle = ''): array
    {
        $detail = $this->detail($id, true);
        if (!$detail) {
            return [];
        }
        return $this->configOptionsFromDetail($detail, $cycle);
    }

    /**
     * 用已拉取的商品详情构建购买选项。
     *
     * V10 驱动在发现商品是魔方云商品时也会调用这里，避免重复请求详情。
     *
     * @return array{cycles:array,options:array,host:array,password:array,custom_fields:array,allow_qty:array,currency_id:int}
     */
    public function configOptionsFromDetail(array $detail, string $cycle = ''): array
    {
        if (!$detail) {
            return [];
        }
        $product = (array) ($detail['product'] ?? []);
        $payload = $detail['other_params'] ?? ($product['other_params'] ?? []);
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            $payload = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($payload)) {
            $payload = [];
        }

        $durations = $this->durations($payload, $detail, $product, $cycle);
        $cycles    = [];
        foreach ($durations as $d) {
            $cycles[] = [
                'billingcycle' => $d['billingcycle'],
                'label'        => $this->cycleLabel($d['billingcycle']),
                'months'       => $d['months'],
                'price'        => $d['price'],
                'setup_fee'    => 0.0,
            ];
        }
        if (!$cycles) {
            $billing  = $this->normalizeCycle((string) ($product['upstream_cycle'] ?? $cycle ?: 'monthly')) ?: 'monthly';
            $cycles[] = [
                'billingcycle' => $billing,
                'label'        => $this->cycleLabel($billing),
                'months'       => $this->cycleMonths($billing),
                'price'        => (float) ($product['price'] ?? 0),
                'setup_fee'    => 0.0,
            ];
        }

        $durationId = $durations[0]['id'] ?? 0;
        foreach ($durations as $d) {
            if ('' !== $cycle && $d['billingcycle'] === $this->normalizeCycle($cycle)) {
                $durationId = $d['id'];
                break;
            }
        }
        $priceIndex = $this->priceIndex($payload, (int) $durationId);
        $months     = max(1, (int) ($cycles[0]['months'] ?? 1));

        $options = [];
        $specMode = false;
        foreach ((array) ($payload['option'] ?? []) as $option) {
            if (is_array($option) && 13 === (int) ($option['rel_type'] ?? -1)) {
                $specMode = true;
                break;
            }
        }

        $config        = (array) ($payload['config'] ?? []);
        $recommendRows = array_values(array_filter((array) ($payload['recommend_config'] ?? []), static fn ($r) => is_array($r)));
        $recommendMode = $recommendRows && (
            !empty($config['only_sale_recommend_config'])
            || !$this->hasCommonConfigOptions($payload)
        );

        if (!$recommendMode) {
            $this->appendDataCenterOption($options, $payload);
            $this->appendLineOption($options, $payload);
            if ($specMode) {
                $this->appendLineSpecOption($options, $payload, $priceIndex, $months);
            }
        }
        $this->appendQuantityOptions($options, $payload, $priceIndex, $months, $specMode, $recommendMode);
        if ($recommendRows) {
            $this->appendRecommendConfigOption($options, $payload, $recommendRows);
        }
        $this->appendNetworkOption($options, $payload);
        $this->appendBackupOptions($options, $payload, $months);
        $this->appendImageOption($options, $payload, $priceIndex, $months);
        $this->appendAppPresetOption($options, $payload, $months);

        // 标记每个选项属于「自定义配置」还是「套餐」，前台据此切换两种模式。
        $commonIds = ['data_center_id', 'line_id', 'line_spec_id', 'cpu', 'memory', 'bw', 'flow', 'peak_defence', 'system_disk', 'ip_num', 'ipv6_num', 'gpu_num'];
        foreach ($options as &$optionRow) {
            if (!is_array($optionRow)) {
                continue;
            }
            $oid = (string) ($optionRow['id'] ?? '');
            if ('recommend_config_id' === $oid) {
                $optionRow['mode'] = 'recommend';
            } elseif (in_array($oid, $commonIds, true)) {
                $optionRow['mode'] = 'custom';
            } else {
                $optionRow['mode'] = 'both';
            }
        }
        unset($optionRow);

        $fields = (array) ($detail['self_defined_field'] ?? ($product['self_defined_field'] ?? []));
        foreach ($this->customFields($fields) as $field) {
            $options[] = $field;
        }

        $hostPrefix = (string) ($product['custom_host_name_prefix'] ?? '');
        $hostShow   = !empty($product['custom_host_name']) || '' !== $hostPrefix
            || !empty($payload['config']['custom_host_name']);

        $allowRaw   = (string) ($product['custom_host_name_string_allow'] ?? '');
        $hostLength = (int) ($product['custom_host_name_string_length'] ?? 0);
        if ($hostLength < 5 || $hostLength > 50) {
            $hostLength = 12;
        }
        $hostAllow = array_values(array_filter(array_map('trim', explode(',', $allowRaw))));
        if (!$hostAllow) {
            $hostAllow = ['number'];
        }

        return [
            'cycles'         => $cycles,
            'options'        => $options,
            'recommend_mode' => $recommendMode,
            'hide'           => $recommendMode ? ['data_center_id', 'line_id', 'line_spec_id', 'cpu', 'memory', 'system_disk'] : [],
            'host'          => [
                'show'   => $hostShow ? '1' : '0',
                'prefix' => $hostPrefix,
                'allow'  => $hostAllow,
                'length' => $hostLength,
                'host'   => $hostShow ? $this->generateHostName($hostPrefix, $hostAllow, $hostLength) : '',
            ],
            'password'      => [],
            'custom_fields' => $fields,
            'allow_qty'     => [],
            'currency_id'   => (int) ($detail['currency_id'] ?? 1),
            'duration_map'  => $durations,
        ];
    }

    /**
     * 魔方云没有独立询价接口，返回失败由本地周期价 + 配置项加价兜底。
     *
     * @return array{ok:bool,upstream_total:float,msg:string}
     */
    public function quote(string $id, string $cycle, array $configOptions, array $extra = []): array
    {
        return [
            'ok'             => false,
            'upstream_total' => 0.0,
            'msg'            => '魔方云暂不支持实时询价，已按本地周期价与配置项加价计算',
        ];
    }

    /**
     * 开通前把前台提交的配置转换为魔方云上游要求的 config_options 结构。
     */
    public function create(array $service, array $extra = []): array
    {
        $config = $extra['config_options'] ?? [];
        if (is_string($config)) {
            $decoded = json_decode($config, true);
            $config  = is_array($decoded) ? $decoded : [];
        }
        $config   = (array) $config;
        $productId = (string) ($service['upstream_id'] ?? '');
        $dcId      = (int) ($config['data_center_id'] ?? 0);
        if ($dcId <= 0 && !empty($config['recommend_config_id'])) {
            $dcId = $this->recommendDataCenterId($productId, (int) $config['recommend_config_id']);
        }
        $vpcName = trim((string) ($config['vpc_name'] ?? ''));
        $vpcIps  = trim((string) ($config['vpc_ips'] ?? ''));

        $extra['config_options'] = $this->prepareUpstreamConfig(
            $config,
            (string) ($service['cycle'] ?? 'monthly'),
            $productId
        );
        // 选择 VPC 且没有现成网络时，在上游创建 VPC 并注入网络 ID。
        if ('vpc' === (string) ($extra['config_options']['network_type'] ?? '')
            && empty($extra['config_options']['vpc_network_id'])) {
            if ($dcId <= 0) {
                throw new \RuntimeException('选择 VPC 网络时缺少数据中心，无法创建 VPC');
            }
            $vpcId = $this->createVpcNetwork($productId, $dcId, $vpcName, $vpcIps);
            $extra['config_options']['vpc_network_id'] = $vpcId;
            $extra['config_options']['vpc']            = ['id' => $vpcId];
        }
        // V10 魔方云模块从 config_options 读取主机名与密码。
        if (!array_key_exists('hostname', $extra['config_options']) && !empty($extra['host'])) {
            $extra['config_options']['hostname'] = (string) $extra['host'];
        }
        if (!array_key_exists('password', $extra['config_options']) && !empty($extra['password'])) {
            $extra['config_options']['password'] = (string) $extra['password'];
        }
        if (!empty($extra['self_defined_field']) && empty($extra['customfield'])) {
            $extra['customfield'] = $extra['self_defined_field'];
        }
        // 标记已按魔方云结构整理，避免 V10 驱动再次转发回来。
        $extra['_mf_cloud_normalized'] = true;
        return parent::create($service, $extra);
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
        $res  = $this->call('GET', 'console/v1/mf_cloud/' . $hostId . '/status');
        $data = (array) ($res['data'] ?? []);
        // 上游 status 常表示生命周期（Active/Pending），电源态优先取 power_status/power。
        $raw  = strtolower((string) ($data['power_status'] ?? ($data['power'] ?? ($data['status'] ?? ($data['state'] ?? '')))));
        $map  = [
            'on' => 'on', 'off' => 'off', 'running' => 'on', 'stopped' => 'off',
            'active' => 'on', 'suspended' => 'off', 'starting' => 'on', 'stopping' => 'off',
        ];
        return [
            'status' => $map[$raw] ?? $raw,
            'label'  => (string) ($data['des'] ?? ($data['status_text'] ?? ($data['status'] ?? ''))),
        ];
    }

    /**
     * 主机电源与常用操作（魔方云 console/v1/mf_cloud/{id}/{action}）。
     *
     * @return array{ok:bool,msg:string,data:array}
     */
    public function power(array $service, string $func, array $extra = []): array
    {
        $hostId = (int) ($service['upstream_host_id'] ?? 0);
        if ($hostId <= 0) {
            throw new \RuntimeException('服务缺少上游主机 ID');
        }
        $map = [
            'on'             => 'on',
            'off'            => 'off',
            'reboot'         => 'reboot',
            'hard_off'       => 'hard_off',
            'hard_reboot'    => 'hard_reboot',
            'vnc'            => 'vnc',
            'reinstall'      => 'reinstall',
            'reset_password' => 'reset_password',
            'crack_pass'     => 'reset_password',
            'rescue'         => 'rescue',
            'exit_rescue'    => 'rescue/exit',
        ];
        if (!isset($map[$func])) {
            throw new \RuntimeException('不支持的操作');
        }
        $res = $this->call('POST', 'console/v1/mf_cloud/' . $hostId . '/' . $map[$func], $extra);
        return [
            'ok'   => $res['ok'],
            'msg'  => $res['msg'],
            'data' => (array) $res['data'],
        ];
    }

    /**
     * 上游主机详情。
     */
    public function hostInfo(int $hostId): array
    {
        $res = $this->call('GET', 'console/v1/mf_cloud/' . $hostId);
        if (!$res['ok']) {
            return [];
        }
        return (array) ($res['data']['host'] ?? $res['data']);
    }

    /**
     * 监控数据。
     *
     * @return array{unit:string,labels:array,series:array}
     */
    public function monitor(int $hostId, string $type): array
    {
        $res = $this->call('GET', 'console/v1/mf_cloud/' . $hostId . '/chart', ['type' => $type]);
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

    // -----------------------------------------------------------------------
    // 内部实现
    // -----------------------------------------------------------------------

    /**
     * @return array<int,array>
     */
    private function listFrom(array $res): array
    {
        $data = (array) ($res['data'] ?? []);
        if (isset($data['list']) && is_array($data['list'])) {
            return array_values($data['list']);
        }
        return array_is_list($data) ? $data : [];
    }

    private function detail(string $id, bool $sync = false): array
    {
        $key = $id . '|' . ($sync ? 'sync' : 'plain');
        if (isset($this->detailCache[$key])) {
            return $this->detailCache[$key];
        }
        $params = ['price_basis' => $this->priceBasis];
        if ($sync) {
            $params['mode']                        = 'sync';
            $params['self_defined_field_sync_all'] = 1;
        }
        $res = $this->call('GET', 'api/v1/product/' . rawurlencode($id), $params);
        if (!$res['ok'] && $sync) {
            $res = $this->call('GET', 'api/v1/product/' . rawurlencode($id), ['price_basis' => $this->priceBasis]);
        }
        $data = $res['ok'] ? (array) ($res['data'] ?? []) : [];
        $this->detailCache[$key] = $data;
        return $data;
    }

    private function normalizeProduct(array $p, array $groupOf, array $groupNames): array
    {
        $id      = (string) ($p['id'] ?? '');
        $pricing = $this->pricingMap($p);

        $cycle = $this->normalizeCycle((string) (
            $p['upstream_cycle'] ?? ($p['cycle'] ?? ($p['billingcycle'] ?? ''))
        ));
        if ('' === $cycle || !isset($pricing[$cycle])) {
            $cycle = $this->firstCycle($pricing) ?: ('' !== $cycle ? $cycle : 'monthly');
        }

        $price = $this->agentPrice($p);
        if ($price <= 0 && isset($pricing[$cycle])) {
            $price = (float) $pricing[$cycle];
        }
        if ($price <= 0) {
            foreach ($pricing as $v) {
                if ((float) $v > 0) {
                    $price = (float) $v;
                    break;
                }
            }
        }

        $rawDescription = (string) ($p['description'] ?? '');

        return [
            'upstream_id'         => $id,
            'upstream_group_id'   => (string) ($groupOf[$id] ?? ($p['product_group_id'] ?? ($p['group_id'] ?? ''))),
            'upstream_group_name' => (string) ($groupNames[$groupOf[$id] ?? ''] ?? ($p['product_group_name'] ?? '')),
            'name'                => (string) ($p['name'] ?? ''),
            'description'         => self::htmlToText($rawDescription),
            'raw_description'     => $rawDescription,
            'cost'                => $price,
            'price'               => $price,
            'sale_price'          => (float) ($p['sale_price'] ?? 0),
            'cycle'               => $cycle,
            'cycle_label'         => $this->cycleLabel($cycle),
            'pay_type'            => $this->normalizePayType($p['pay_type'] ?? ''),
            'stock'               => (int) ($p['qty'] ?? ($p['stock'] ?? -1)),
            'stock_control'       => (int) ($p['stock_control'] ?? 0),
            'module'              => (string) ($p['module'] ?? ($p['server_type'] ?? '')),
            'mode'                => (string) ($p['type'] ?? ($p['mode'] ?? '')),
            'is_cloud'            => $this->isCloudProduct($p) ? 1 : 0,
            'prices'              => $pricing,
            'raw'                 => $p,
        ];
    }

    /**
     * 从商品列表项/详情中提取各周期价格。
     *
     * @return array<string,float>
     */
    private function pricingMap(array $p): array
    {
        $out = [];

        $cycleFields = [
            'onetime' => 'onetime', 'hourly' => 'hourly',
            'monthly' => 'monthly', 'quarterly' => 'quarterly',
            'semiannually' => 'semiannual', 'annually' => 'annual',
            'biennially' => 'biennial', 'triennially' => 'triennial',
            'quinquennially' => 'quinquennial', 'tenly' => 'tenly',
        ];

        $pricings = $p['product_pricings'] ?? ($p['pricings'] ?? []);
        if (is_string($pricings)) {
            $decoded  = json_decode($pricings, true);
            $pricings = is_array($decoded) ? $decoded : [];
        }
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

        // 负值表示该周期未启用，过滤掉。
        return array_filter($out, static fn ($v) => (float) $v >= 0);
    }

    private function firstCycle(array $pricing): string
    {
        foreach ($pricing as $cycle => $value) {
            if ((float) $value > 0) {
                return (string) $cycle;
            }
        }
        return '';
    }

    private function normalizePayType($payType): string
    {
        if (is_array($payType)) {
            $type = (string) ($payType['pay_type'] ?? '');
        } else {
            $raw     = trim((string) $payType);
            $decoded = json_decode($raw, true);
            $type    = is_array($decoded) ? (string) ($decoded['pay_type'] ?? '') : $raw;
        }
        $type = strtolower(trim($type));
        if (in_array($type, ['recurring', 'recurring_prepayment', 'recurring_postpaid'], true)) {
            return 'recurring';
        }
        return in_array($type, ['free', 'onetime'], true) ? $type : '';
    }

    private function isCloudProduct(array $p): bool
    {
        $module = strtolower(trim((string) ($p['module'] ?? ($p['server_type'] ?? ''))));
        $type   = strtolower(trim((string) ($p['type'] ?? '')));
        return in_array($module, ['mf_cloud', 'dcimcloud'], true) || 'dcimcloud' === $type;
    }

    /**
     * 周期列表。优先取 other_params.duration，其次 product_pricings。
     *
     * @return array<int,array{id:int,billingcycle:string,months:int,price:float}>
     */
    private function durations(array $payload, array $detail, array $product, string $cycle): array
    {
        $out = [];
        foreach ((array) ($payload['duration'] ?? []) as $d) {
            if (!is_array($d)) {
                continue;
            }
            $num     = max(1, (int) ($d['num'] ?? 1));
            $unit    = strtolower((string) ($d['unit'] ?? 'month'));
            $months  = in_array($unit, ['year', 'years', 'annually'], true) ? $num * 12 : $num;
            $billing = $this->cycleFromMonths($months);
            $price   = (float) ($d['price'] ?? 0);
            $factor  = (float) ($d['price_factor'] ?? 1);
            if ($factor > 0) {
                $price *= $factor;
            }
            $out[] = [
                'id'           => (int) ($d['id'] ?? 0),
                'billingcycle' => $billing,
                'months'       => $months,
                'price'        => round($price, 2),
            ];
        }
        if ($out) {
            return $out;
        }

        $pricing = $this->pricingMap($detail ?: $product);
        foreach ($pricing as $billing => $price) {
            $out[] = [
                'id'           => 0,
                'billingcycle' => (string) $billing,
                'months'       => $this->cycleMonths((string) $billing),
                'price'        => round((float) $price, 2),
            ];
        }
        return $out;
    }

    private function cycleFromMonths(int $months): string
    {
        $map = [
            1 => 'monthly', 3 => 'quarterly', 6 => 'semiannual', 12 => 'annual',
            24 => 'biennial', 36 => 'triennial', 60 => 'quinquennial', 120 => 'tenly',
        ];
        return $map[$months] ?? 'monthly';
    }

    /**
     * 建立「配置项价格」索引。
     *
     * price 行格式：{duration_id, rel_type, rel_id, price}。rel_type=0 且
     * rel_id>0 表示某个 option 的价格；rel_type=0/rel_id=0 为商品基础价。
     *
     * @return array{base:float,options:array<int,float>}
     */
    private function priceIndex(array $payload, int $durationId): array
    {
        $base    = 0.0;
        $options = [];
        foreach ((array) ($payload['price'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($durationId > 0 && (int) ($row['duration_id'] ?? 0) !== $durationId) {
                continue;
            }
            $relType = (int) ($row['rel_type'] ?? 0);
            $relId   = (int) ($row['rel_id'] ?? 0);
            $price   = (float) ($row['price'] ?? 0);
            if (0 === $relType && 0 === $relId) {
                $base = $price;
                continue;
            }
            if (0 === $relType && $relId > 0) {
                $options[$relId] = $price;
            }
        }
        return ['base' => $base, 'options' => $options];
    }

    private function appendDataCenterOption(array &$options, array $payload): void
    {
        $subs = [];
        foreach ((array) ($payload['data_center'] ?? []) as $dc) {
            if (!is_array($dc)) {
                continue;
            }
            $id = (string) ($dc['id'] ?? '');
            if ('' === $id) {
                continue;
            }
            $area = trim((string) ($dc['area'] ?? ''));
            $city = trim((string) ($dc['city'] ?? ''));
            $name = $area;
            if ('' === $name) {
                $name = $city;
            } elseif ('' !== $city && $area !== $city) {
                $name .= ' ' . $city;
            }
            $subs[] = [
                'id'    => $id,
                'name'  => '' !== $name ? $name : ('区域 ' . $id),
                'group' => '' !== $city ? $city : '区域',
            ];
        }
        if (!$subs) {
            return;
        }
        $options[] = [
            'id'      => 'data_center_id',
            'name'    => '数据中心',
            'kind'    => 'grouped',
            'type'    => 0,
            'notes'   => '',
            'subs'    => $subs,
            'unit'    => '',
            'min'     => 0,
            'max'     => 0,
            'step'    => 1,
            'default' => $subs[0]['id'],
        ];
    }

    private function appendLineOption(array &$options, array $payload): void
    {
        $dcNames = [];
        foreach ((array) ($payload['data_center'] ?? []) as $dc) {
            if (is_array($dc) && isset($dc['id'])) {
                $dcNames[(string) $dc['id']] = trim((string) ($dc['area'] ?? ($dc['city'] ?? '')));
            }
        }

        $subs = [];
        foreach ((array) ($payload['line'] ?? []) as $line) {
            if (!is_array($line) || !empty($line['hidden'])) {
                continue;
            }
            $id = (string) ($line['id'] ?? '');
            if ('' === $id) {
                continue;
            }
            $subs[] = [
                'id'    => $id,
                'name'  => (string) ($line['name'] ?? ('线路 ' . $id)),
                'group' => $dcNames[(string) ($line['data_center_id'] ?? '')] ?? '线路',
            ];
        }
        if (!$subs) {
            return;
        }
        $options[] = [
            'id'      => 'line_id',
            'name'    => '线路',
            'kind'    => 'grouped',
            'type'    => 0,
            'notes'   => '',
            'subs'    => $subs,
            'unit'    => '',
            'min'     => 0,
            'max'     => 0,
            'step'    => 1,
            'default' => $subs[0]['id'],
        ];
    }

    private function appendLineSpecOption(array &$options, array $payload, array $priceIndex, int $months): void
    {
        $lineNames = [];
        foreach ((array) ($payload['line'] ?? []) as $line) {
            if (is_array($line) && isset($line['id'])) {
                $lineNames[(string) $line['id']] = (string) ($line['name'] ?? '');
            }
        }

        $subs = [];
        foreach ((array) ($payload['option'] ?? []) as $option) {
            if (!is_array($option) || 13 !== (int) ($option['rel_type'] ?? -1)) {
                continue;
            }
            $id = (string) ($option['id'] ?? '');
            if ('' === $id) {
                continue;
            }
            $price = (float) ($priceIndex['options'][(int) $id] ?? 0);
            $subs[] = [
                'id'      => $id,
                'name'    => (string) ($option['value'] ?? ($option['name'] ?? ('规格 ' . $id))),
                'group'   => $lineNames[(string) ($option['rel_id'] ?? '')] ?? '规格',
                'pricing' => $months > 0 ? round($price / $months, 2) : $price,
            ];
        }
        if (!$subs) {
            return;
        }
        $options[] = [
            'id'      => 'line_spec_id',
            'name'    => '规格',
            'kind'    => 'grouped',
            'type'    => 0,
            'notes'   => '',
            'subs'    => $subs,
            'unit'    => '',
            'min'     => 0,
            'max'     => 0,
            'step'    => 1,
            'default' => $subs[0]['id'],
        ];
    }

    /**
     * CPU/内存/磁盘/带宽/防御/IP 等数量型或档位型配置。
     */
    private function appendQuantityOptions(array &$options, array $payload, array $priceIndex, int $months, bool $specMode = false, bool $recommendMode = false): void
    {
        $lineId     = 0;
        $billType   = '';
        $defence    = false;
        $ipEnable   = false;
        $ipv6Enable = false;
        foreach ((array) ($payload['line'] ?? []) as $line) {
            if (!is_array($line) || !empty($line['hidden'])) {
                continue;
            }
            $lineId     = (int) ($line['id'] ?? 0);
            $billType   = (string) ($line['bill_type'] ?? '');
            $defence    = !empty($line['defence_enable']);
            $ipEnable   = !empty($line['ip_enable']);
            $ipv6Enable = !empty($line['ipv6_enable']);
            break;
        }

        $groups = [];
        foreach ((array) ($payload['option'] ?? []) as $option) {
            if (!is_array($option)) {
                continue;
            }
            $relType = (int) ($option['rel_type'] ?? -1);
            if (13 === $relType) {
                continue;
            }
            if (!in_array($relType, [0, 1, 2, 3, 4, 5, 6, 7, 9, 10], true)) {
                continue;
            }
            $groups[$relType][] = $option;
        }

        $defs = [
            0  => ['cpu', 'CPU', '核', 0],
            1  => ['memory', '内存', (string) ($payload['config']['memory_unit'] ?? 'GB'), 0],
            6  => ['system_disk', '系统盘', 'GB', 0],
            7  => ['data_disk', '数据盘', 'GB', 0],
            2  => ['bw', '带宽', 'Mbps', $lineId],
            3  => ['flow', '流量', 'GB', $lineId],
            4  => ['peak_defence', '防御', 'G', $lineId],
            5  => ['ip_num', 'IPv4 数量', '个', $lineId],
            9  => ['ipv6_num', 'IPv6 数量', '个', $lineId],
            10 => ['gpu_num', 'GPU 数量', '个', 0],
        ];

        foreach ($defs as $relType => $def) {
            [$key, $label, $unit, $relId] = $def;
            if (!isset($groups[$relType])) {
                continue;
            }
            // 规格模式下 CPU/内存/系统盘/带宽/流量已包含在线路规格中，
            // 不能再重复提交，否则上游会按两套配置计价或直接报错。
            if ($specMode && in_array($relType, [0, 1, 2, 3, 6], true)) {
                continue;
            }
            // 套餐模式只允许额外数据盘，CPU/内存/系统盘等由套餐固定。
            if ($recommendMode && 7 !== $relType) {
                continue;
            }
            if (2 === $relType && 'flow' === $billType) {
                continue;
            }
            if (3 === $relType && 'bw' === $billType) {
                continue;
            }
            if (4 === $relType && !$defence) {
                continue;
            }
            if (5 === $relType && !$ipEnable) {
                continue;
            }
            if (9 === $relType && !$ipv6Enable) {
                continue;
            }

            $rows = $groups[$relType];
            if ($relId > 0) {
                $filtered = array_values(array_filter($rows, static fn ($r) => (int) ($r['rel_id'] ?? 0) === $relId));
                if ($filtered) {
                    $rows = $filtered;
                }
            }

            // 单选型（radio）：作为下拉/单选项。
            $types = array_values(array_unique(array_map(static fn ($r) => strtolower((string) ($r['type'] ?? '')), $rows)));
            if (1 === count($types) && 'radio' === $types[0]) {
                $subs = [];
                foreach ($rows as $row) {
                    $id = (string) ($row['id'] ?? '');
                    if ('' === $id) {
                        continue;
                    }
                    $price = (float) ($priceIndex['options'][(int) $id] ?? 0);
                    $subs[] = [
                        'id'      => $id,
                        'name'    => (string) ($row['value'] ?? ('选项 ' . $id)),
                        'pricing' => $months > 0 ? round($price / $months, 2) : $price,
                    ];
                }
                if ($subs) {
                    $options[] = [
                        'id'      => $key,
                        'name'    => $label,
                        'kind'    => 'select',
                        'type'    => $relType,
                        'notes'   => '',
                        'subs'    => $subs,
                        'unit'    => '',
                        'min'     => 0,
                        'max'     => 0,
                        'step'    => 1,
                        'default' => $subs[0]['id'],
                    ];
                }
                continue;
            }

            // step/total：按参考实现做阶梯/按量计价，生成带 disk_type/disk_limit_id 的档位。
            if (in_array($relType, [6, 7], true)) {
                $this->appendDiskOption($options, $key, $label, $relType, $rows, $priceIndex, $months, $payload, 7 === $relType ? 'disks' : 'select');
                continue;
            }

            $min  = null;
            $max  = 0;
            $step = 1;
            foreach ($rows as $row) {
                $rowMin = (float) ($row['min_value'] ?? 0);
                $rowMax = (float) ($row['max_value'] ?? 0);
                if (null === $min || $rowMin < $min) {
                    $min = $rowMin;
                }
                if ($rowMax > $max) {
                    $max = $rowMax;
                }
                $s = (float) ($row['step'] ?? 0);
                if ($s > 0) {
                    $step = $s;
                }
            }
            if (null === $min) {
                continue;
            }
            $perUnit = 0.0;
            foreach ($rows as $row) {
                if ((float) ($row['min_value'] ?? 0) === $min) {
                    $perUnit = (float) ($priceIndex['options'][(int) ($row['id'] ?? 0)] ?? 0);
                    break;
                }
            }
            if ($perUnit > 0) {
                $perUnit = $months > 0 ? round($perUnit / $months, 2) : $perUnit;
            }
            $options[] = [
                'id'       => $key,
                'name'     => $label,
                'kind'     => 'quantity',
                'type'     => $relType,
                'notes'    => '',
                'subs'     => [],
                'unit'     => $unit,
                'min'      => $min,
                'max'      => $max,
                'step'     => $step,
                'per_unit' => $perUnit,
                'default'  => (string) rtrim(rtrim(number_format($min, 2, '.', ''), '0'), '.'),
            ];
        }
    }

    /**
     * 系统盘/数据盘档位。
     *
     * 参考 3.8.0 buildV10OrderPageShape + matchLocalOptionDurationPrice：
     * - total：按「单价 × 容量」计价
     * - step：分段阶梯计价（每段单价 × 段内容量）
     * 选项值保留 {size, disk_type, disk_limit_id}，与上游 config_options 一致。
     */
    private function appendDiskOption(
        array &$options,
        string $key,
        string $label,
        int $relType,
        array $rows,
        array $priceIndex,
        int $months,
        array $payload,
        string $kind = 'select'
    ): void {
        $config = (array) ($payload['config'] ?? []);
        $isData = 'disks' === $kind;
        $groups = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $other = $this->diskOtherConfig($row);
            $groups[(string) ($other['disk_type'] ?? '')][] = $row;
        }

        $subs    = [];
        $default = '';
        foreach ($groups as $diskType => $diskRows) {
            $freeSize = 0.0;
            if (!empty($config['free_disk_switch'])) {
                $freeType = (string) ($config['free_disk_type'] ?? '');
                if ('' === $freeType || 0 === strcasecmp($freeType, (string) $diskType)) {
                    $freeSize = max(0.0, (float) ($config['free_disk_size'] ?? 0));
                }
            }

            $sizes    = $this->diskSizeChoices($diskRows);
            $preferred = 0;
            foreach ($diskRows as $row) {
                $value = (float) ($row['value'] ?? 0);
                if ($value > 0) {
                    $preferred = $value;
                    break;
                }
                $min = (float) ($row['min_value'] ?? 0);
                if ($min > 0) {
                    $preferred = $min;
                    break;
                }
            }

            foreach ($sizes as $size) {
                $price = $this->diskPriceAt($diskRows, (float) $size, $priceIndex, $freeSize);
                if (null === $price) {
                    continue;
                }
                $limitId = $this->diskLimitIdAt($diskRows, (float) $size);
                $id      = (string) json_encode([
                    'size'          => $size,
                    'disk_type'     => (string) $diskType,
                    'disk_limit_id' => $limitId,
                ], JSON_UNESCAPED_UNICODE);
                $subs[] = [
                    'id'      => $id,
                    'name'    => $size . 'GB' . ('' !== $diskType ? ' ' . strtoupper((string) $diskType) : ''),
                    'pricing' => $months > 0 ? round($price / $months, 2) : round($price, 2),
                ];
                if (!$isData && ('' === $default || ($preferred > 0 && (float) $size === $preferred))) {
                    $default = $id;
                }
            }
        }

        if (!$subs) {
            return;
        }
        $maxDisks = 16;
        if (!empty($config['disk_limit_switch'])) {
            $maxDisks = max(1, (int) ($config['disk_limit_num'] ?? 16));
        }
        $options[] = [
            'id'      => $key,
            'name'    => $label,
            'kind'    => $kind,
            'type'    => $relType,
            'notes'   => $isData ? '可按需添加多块数据盘' : '',
            'subs'    => $subs,
            'unit'    => '',
            'min'     => 0,
            'max'     => $isData ? $maxDisks : 0,
            'step'    => 1,
            'default' => $default,
        ];
    }

    /**
     * @return array<int,int>
     */
    private function diskSizeChoices(array $rows): array
    {
        $min = null;
        $max = 0;
        $step = 0;
        foreach ($rows as $row) {
            $type = strtolower((string) ($row['type'] ?? ''));
            $rMin = (float) ($row['min_value'] ?? 0);
            $rMax = (float) ($row['max_value'] ?? 0);
            $val  = (float) ($row['value'] ?? 0);
            if ('radio' === $type) {
                $rMin = $rMax = $val;
            }
            if ($rMin <= 0) {
                $rMin = $val > 0 ? $val : 1;
            }
            if ($rMax <= 0) {
                $rMax = $rMin;
            }
            $min = null === $min ? $rMin : min($min, $rMin);
            $max = max($max, $rMax);
            $s   = (float) ($row['step'] ?? 0);
            if ($s > 0 && (0 === $step || $s < $step)) {
                $step = (int) $s;
            }
        }
        if (null === $min) {
            return [];
        }
        $step = $step > 0 ? $step : 1;
        // 选项过多时自动放大步长，避免前台下拉几千项。
        if (($max - $min) / $step > 120) {
            $step = (int) ceil(($max - $min) / 120);
        }
        $sizes = [];
        for ($size = (int) $min; $size <= (int) $max; $size += $step) {
            $sizes[] = $size;
        }
        if ($sizes && end($sizes) !== (int) $max) {
            $sizes[] = (int) $max;
        }
        return array_values(array_unique($sizes));
    }

    private function diskPriceAt(array $rows, float $size, array $priceIndex, float $freeSize): ?float
    {
        $total   = 0.0;
        $matched = false;
        foreach ($rows as $row) {
            $type = strtolower((string) ($row['type'] ?? ''));
            $min  = max(1.0, (float) ($row['min_value'] ?? ($row['value'] ?? 0)));
            $max  = (float) ($row['max_value'] ?? 0);
            if ($max <= 0) {
                $max = max($min, (float) ($row['value'] ?? 0));
            }
            $unit = (float) ($priceIndex['options'][(int) ($row['id'] ?? 0)] ?? 0);
            if ('total' === $type) {
                if ($size >= $min && $size <= $max) {
                    $total += $unit * max(0.0, $size - $freeSize);
                    $matched = true;
                }
                continue;
            }
            // step：所有低于当前容量的阶梯段都参与累加，按段计算容量。
            if ($size < $min) {
                continue;
            }
            $rangeEnd = min($size, $max);
            if ($freeSize >= $rangeEnd) {
                $units = 0.0;
            } elseif ($freeSize >= $min) {
                $units = $rangeEnd - $freeSize;
            } else {
                $units = $rangeEnd - $min + 1;
            }
            $total += max(0.0, $units) * $unit;
            $matched = true;
        }
        return $matched ? $total : null;
    }

    private function diskLimitIdAt(array $rows, float $size): int
    {
        foreach ($rows as $row) {
            $min = (float) ($row['min_value'] ?? ($row['value'] ?? 0));
            $max = (float) ($row['max_value'] ?? 0);
            if ($max <= 0) {
                $max = max($min, (float) ($row['value'] ?? 0));
            }
            if ($size >= $min && $size <= $max) {
                $other = $this->diskOtherConfig($row);
                return (int) ($other['disk_limit_id'] ?? 0);
            }
        }
        return 0;
    }

    /**
     * @return array<string,mixed>
     */
    private function diskOtherConfig(array $row): array
    {
        $other = $row['other_config'] ?? [];
        if (is_string($other)) {
            $decoded = json_decode($other, true);
            $other   = is_array($decoded) ? $decoded : [];
        }
        return is_array($other) ? $other : [];
    }

    /**
     * 商品是否提供自定义 CPU/内存/系统盘/带宽选项（有则不是纯套餐商品）。
     */
    private function hasCommonConfigOptions(array $payload): bool
    {
        foreach ((array) ($payload['option'] ?? []) as $option) {
            if (is_array($option) && in_array((int) ($option['rel_type'] ?? -1), [0, 1, 2, 3, 6], true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * 套餐（推荐配置）。选择后上游只按 recommend_config_id 计价。
     */
    private function appendRecommendConfigOption(array &$options, array $payload, array $rows): void
    {
        $dcNames = [];
        foreach ((array) ($payload['data_center'] ?? []) as $dc) {
            if (is_array($dc) && isset($dc['id'])) {
                $dcNames[(string) $dc['id']] = trim((string) ($dc['area'] ?? ($dc['city'] ?? '')));
            }
        }
        $lineNames = [];
        foreach ((array) ($payload['line'] ?? []) as $line) {
            if (is_array($line) && isset($line['id'])) {
                $lineNames[(string) $line['id']] = (string) ($line['name'] ?? '');
            }
        }

        $subs = [];
        foreach ($rows as $row) {
            if (!is_array($row) || !empty($row['hidden'])) {
                continue;
            }
            $id = (string) ($row['id'] ?? '');
            if ('' === $id) {
                continue;
            }
            $parts = [];
            if ((float) ($row['cpu'] ?? 0) > 0) {
                $parts[] = (int) $row['cpu'] . '核';
            }
            if ((float) ($row['memory'] ?? 0) > 0) {
                $parts[] = rtrim(rtrim(number_format((float) $row['memory'], 2, '.', ''), '0'), '.') . 'G';
            }
            $disk = $row['system_disk'] ?? null;
            if (is_array($disk) && (float) ($disk['size'] ?? 0) > 0) {
                $parts[] = (int) $disk['size'] . 'G';
            } elseif (is_numeric($disk) && (float) $disk > 0) {
                $parts[] = (int) $disk . 'G';
            }
            if ((float) ($row['bw'] ?? 0) > 0) {
                $parts[] = (int) $row['bw'] . 'M';
            }
            $name = trim((string) ($row['name'] ?? ''));
            if ('' === $name) {
                $name = $parts ? implode(' / ', $parts) : ('套餐 ' . $id);
            }
            $dcId = (int) ($row['data_center_id'] ?? 0);
            $subs[] = [
                'id'    => $id,
                'name'  => $name,
                'group' => $dcNames[(string) $dcId] ?? ($lineNames[(string) ($row['line_id'] ?? '')] ?? '套餐'),
                'dc'    => $dcId,
                'pricing' => 0,
            ];
        }
        if (!$subs) {
            return;
        }
        $options[] = [
            'id'      => 'recommend_config_id',
            'name'    => '套餐',
            'kind'    => 'grouped',
            'type'    => 0,
            'notes'   => '套餐已包含 CPU、内存、系统盘和带宽',
            'subs'    => $subs,
            'unit'    => '',
            'min'     => 0,
            'max'     => 0,
            'step'    => 1,
            'default' => $subs[0]['id'],
        ];
    }

    /**
     * 网络类型（经典网络 / VPC）。VPC 在开通时自动创建。
     */
    private function appendNetworkOption(array &$options, array $payload): void
    {
        $config = (array) ($payload['config'] ?? []);
        $normal = !empty($config['support_normal_network']);
        $vpc    = !empty($config['support_vpc_network']);
        if (!$normal && !$vpc) {
            return;
        }
        $subs = [];
        if ($normal) {
            $subs[] = ['id' => 'normal', 'name' => '经典网络', 'pricing' => 0];
        }
        if ($vpc) {
            $subs[] = ['id' => 'vpc', 'name' => 'VPC 网络', 'pricing' => 0];
        }
        $options[] = [
            'id'      => 'network_type',
            'name'    => '网络类型',
            'kind'    => 'network',
            'type'    => 0,
            'notes'   => $vpc ? '选择 VPC 时系统会在上游自动创建 VPC 网络' : '',
            'subs'    => $subs,
            'unit'    => '',
            'min'     => 0,
            'max'     => 0,
            'step'    => 1,
            'default' => $normal ? 'normal' : 'vpc',
        ];
    }

    /**
     * 下单时购买额外备份/快照数量（V10 backup_config / snap_config）。
     */
    private function appendBackupOptions(array &$options, array $payload, int $months): void
    {
        $config      = (array) ($payload['config'] ?? []);
        $firstMonths = 1;
        $first       = (array) (($payload['duration'][0] ?? []));
        if ($first) {
            $num  = max(1, (int) ($first['num'] ?? 1));
            $unit = strtolower((string) ($first['unit'] ?? 'month'));
            $firstMonths = in_array($unit, ['year', 'years', 'y'], true) ? $num * 12 : $num;
        }

        foreach ([
            'backup_num' => ['backup_config', 'backup_data', 'backup_enable', '备份数量'],
            'snap_num'   => ['snap_config', 'snap_data', 'snap_enable', '快照数量'],
        ] as $key => [$rowsKey, $configKey, $enableKey, $label]) {
            if (empty($config[$enableKey])) {
                continue;
            }
            $rows = (array) ($payload[$rowsKey] ?? ($config[$configKey] ?? []));
            if (!$rows) {
                continue;
            }
            $subs = [['id' => '0', 'name' => '不购买', 'pricing' => 0]];
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $num = (int) ($row['num'] ?? 0);
                if ($num <= 0) {
                    continue;
                }
                $price = (float) ($row['price'] ?? 0);
                $subs[] = [
                    'id'      => (string) $num,
                    'name'    => $num . ' 个',
                    'pricing' => $firstMonths > 0 ? round($price / $firstMonths, 2) : round($price, 2),
                ];
            }
            if (count($subs) > 1) {
                $options[] = [
                    'id'      => $key,
                    'name'    => $label,
                    'kind'    => 'select',
                    'type'     => 0,
                    'notes'   => '',
                    'subs'    => $subs,
                    'unit'    => '',
                    'min'     => 0,
                    'max'     => 0,
                    'step'    => 1,
                    'default' => '0',
                ];
            }
        }
    }

    /**
     * 应用预设（下单时可选，对应 V10 app_preset_id）。
     */
    private function appendAppPresetOption(array &$options, array $payload, int $months): void
    {
        $rows = (array) ($payload['app_preset'] ?? []);
        if (!$rows) {
            return;
        }
        $subs = [['id' => '0', 'name' => '不使用应用预设', 'pricing' => 0]];
        foreach ($rows as $row) {
            if (!is_array($row) || !empty($row['hidden'])) {
                continue;
            }
            $id = (string) ($row['id'] ?? '');
            if ('' === $id) {
                continue;
            }
            $price = (float) ($row['price'] ?? 0);
            $subs[] = [
                'id'      => $id,
                'name'    => (string) ($row['name'] ?? ('预设 ' . $id)),
                'pricing' => $months > 0 ? round($price / $months, 2) : round($price, 2),
            ];
        }
        if (count($subs) <= 1) {
            return;
        }
        $options[] = [
            'id'      => 'app_preset_id',
            'name'    => '应用预设',
            'kind'    => 'select',
            'type'    => 0,
            'notes'   => '可选，按上游预装应用',
            'subs'    => $subs,
            'unit'    => '',
            'min'     => 0,
            'max'     => 0,
            'step'    => 1,
            'default' => '0',
        ];
    }

    private function appendImageOption(array &$options, array $payload, array $priceIndex, int $months): void
    {
        $groupNames = [];
        foreach ((array) ($payload['image_group'] ?? []) as $g) {
            if (is_array($g) && isset($g['id'])) {
                $groupNames[(string) $g['id']] = (string) ($g['name'] ?? '');
            }
        }

        $subs = [];
        foreach ((array) ($payload['image'] ?? []) as $image) {
            if (!is_array($image) || (isset($image['enable']) && 0 === (int) $image['enable'])) {
                continue;
            }
            $id = (string) ($image['id'] ?? '');
            if ('' === $id) {
                continue;
            }
            $pricing = 0.0;
            if (1 === (int) ($image['charge'] ?? 0)) {
                $price   = (float) ($image['price'] ?? 0);
                $pricing = $months > 0 ? round($price / $months, 2) : $price;
            }
            $subs[] = [
                'id'      => $id,
                'name'    => (string) ($image['name'] ?? ('镜像 ' . $id)),
                'group'   => $groupNames[(string) ($image['image_group_id'] ?? '')] ?? '操作系统',
                'pricing' => $pricing,
            ];
        }
        if (!$subs) {
            return;
        }
        $options[] = [
            'id'      => 'image_id',
            'name'    => '操作系统',
            'kind'    => 'grouped',
            'type'    => 0,
            'notes'   => '',
            'subs'    => $subs,
            'unit'    => '',
            'min'     => 0,
            'max'     => 0,
            'step'    => 1,
            'default' => $subs[0]['id'],
        ];
    }

    /**
     * 自定义字段转换为可渲染选项。
     *
     * @return array<int,array>
     */
    private function customFields(array $fields): array
    {
        $out = [];
        foreach ($fields as $field) {
            if (!is_array($field)) {
                continue;
            }
            $name = trim((string) ($field['field_name'] ?? ($field['name'] ?? '')));
            if ('' === $name) {
                continue;
            }
            $type = strtolower((string) ($field['field_type'] ?? ($field['type'] ?? 'text')));
            $subs = [];
            if ('dropdown' === $type || 'select' === $type) {
                foreach (preg_split('/[\r\n,，]+/u', (string) ($field['field_option'] ?? '')) ?: [] as $opt) {
                    $opt = trim($opt);
                    if ('' !== $opt) {
                        $subs[] = ['id' => $opt, 'name' => $opt];
                    }
                }
            }
            $out[] = [
                'id'      => (string) ($field['id'] ?? $name),
                'name'    => $name,
                'kind'    => $subs ? 'select' : 'text',
                'type'    => $type,
                'notes'   => (string) ($field['description'] ?? ''),
                'subs'    => $subs,
                'unit'    => '',
                'min'     => 0,
                'max'     => 0,
                'step'    => 1,
                'default' => $subs[0]['id'] ?? '',
                'custom'  => 1,
            ];
        }
        return $out;
    }

    /**
     * 把本地选项值整理为上游 config_options。
     *
     * - system_disk / data_disk 的选项值是 JSON，需要还原为对象/数组；
     * - duration_id 由本地计费周期映射得到；
     * - 其余 ID/数量字段按上游类型转换。
     */
    private function prepareUpstreamConfig(array $config, string $cycle, string $productId): array
    {
        // vpc_name/vpc_ips 只用于开通时创建 VPC，不能提交给上游配置校验。
        unset($config['vpc_name'], $config['vpc_ips']);

        $out = [];
        foreach ($config as $key => $value) {
            if (is_scalar($value) && '' !== (string) $value) {
                $out[(string) $key] = (string) $value;
            }
        }

        foreach (['system_disk', 'data_disk'] as $diskKey) {
            if (!isset($out[$diskKey])) {
                continue;
            }
            $decoded = json_decode((string) $out[$diskKey], true);
            if (!is_array($decoded)) {
                unset($out[$diskKey]);
                continue;
            }
            if ('system_disk' === $diskKey) {
                $out[$diskKey] = $this->normalizeDiskObject($decoded);
                continue;
            }
            $list = array_is_list($decoded) ? $decoded : [$decoded];
            $disks = [];
            foreach ($list as $disk) {
                if (!is_array($disk)) {
                    continue;
                }
                $normalized = $this->normalizeDiskObject($disk);
                if (($normalized['size'] ?? 0) > 0) {
                    $disks[] = $normalized;
                }
            }
            if ($disks) {
                $out[$diskKey] = array_values($disks);
            } else {
                unset($out[$diskKey]);
            }
        }

        foreach (['data_center_id', 'line_id', 'line_spec_id', 'image_id', 'recommend_config_id', 'app_preset_id', 'backup_num', 'snap_num', 'vpc_network_id'] as $intKey) {
            if (isset($out[$intKey]) && is_scalar($out[$intKey])) {
                $out[$intKey] = (int) $out[$intKey];
            }
        }
        foreach (['cpu', 'memory', 'bw', 'flow', 'peak_defence', 'ip_num', 'ipv6_num', 'gpu_num'] as $numKey) {
            if (isset($out[$numKey]) && is_scalar($out[$numKey])) {
                $out[$numKey] = (float) $out[$numKey];
            }
        }

        // 自定义字段由 self_defined_field 单独提交，不能混进模块 config_options。
        foreach ($this->customFieldKeys($productId) as $fieldKey) {
            unset($out[$fieldKey]);
        }

        if (!isset($out['duration_id']) || (int) $out['duration_id'] <= 0) {
            $durationId = $this->durationIdForCycle($productId, $cycle);
            if ($durationId > 0) {
                $out['duration_id'] = $durationId;
            }
        }

        // 套餐模式下 CPU/内存/系统盘/线路由套餐决定，上游要求不能同时提交。
        if (!empty($out['recommend_config_id'])) {
            foreach (['data_center_id', 'line_id', 'line_spec_id', 'cpu', 'memory', 'bw', 'flow', 'system_disk', 'gpu_num'] as $commonKey) {
                unset($out[$commonKey]);
            }
        }

        // V10 mf_cloud 下单校验 network_type 必填（normal/vpc）。
        if ('' !== $productId && !isset($out['network_type'])) {
            $detail  = $this->detail($productId, true);
            $payload = $detail['other_params'] ?? [];
            if (is_string($payload)) {
                $decoded = json_decode($payload, true);
                $payload = is_array($decoded) ? $decoded : [];
            }
            $conf  = is_array($payload) ? (array) ($payload['config'] ?? []) : [];
            $type  = strtolower((string) ($conf['type'] ?? 'host'));
            if ('host' !== $type || !empty($conf['support_normal_network'])) {
                $out['network_type'] = 'normal';
            } else {
                // 仅支持 VPC：开通时自动创建 VPC 网络。
                $out['network_type'] = 'vpc';
            }
        }

        return $out;
    }

    /**
     * 规范单块磁盘对象（上游要求 {size, disk_type, disk_limit_id}）。
     *
     * @return array{size:int,disk_type:string,disk_limit_id:int}
     */
    private function normalizeDiskObject(array $disk): array
    {
        return [
            'size'          => (int) ($disk['size'] ?? 0),
            'disk_type'     => (string) ($disk['disk_type'] ?? ($disk['type'] ?? '')),
            'disk_limit_id' => (int) ($disk['disk_limit_id'] ?? 0),
        ];
    }

    /**
     * 套餐所在的数据中心（VPC 创建需要）。
     */
    private function recommendDataCenterId(string $productId, int $recommendId): int
    {
        if ('' === $productId || $recommendId <= 0) {
            return 0;
        }
        $detail  = $this->detail($productId, true);
        $payload = $detail['other_params'] ?? [];
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            $payload = is_array($decoded) ? $decoded : [];
        }
        foreach ((array) ($payload['recommend_config'] ?? []) as $row) {
            if (is_array($row) && (int) ($row['id'] ?? 0) === $recommendId) {
                return (int) ($row['data_center_id'] ?? 0);
            }
        }
        return 0;
    }

    /**
     * 在上游创建 VPC 网络，返回上游 VPC ID。
     */
    private function createVpcNetwork(string $productId, int $dataCenterId, string $name, string $ips): int
    {
        if ('' === $productId || $dataCenterId <= 0) {
            throw new \RuntimeException('创建 VPC 缺少商品或数据中心');
        }
        if ('' === $name) {
            $name = 'VPC-' . strtoupper(substr(hash('sha256', $productId . ':' . $dataCenterId . ':' . microtime(true)), 0, 8));
        }
        $res = $this->call('POST', 'console/v1/product/' . rawurlencode($productId) . '/mf_cloud/vpc_network', [
            'data_center_id' => $dataCenterId,
            'name'           => $name,
            'ips'            => $ips,
        ]);
        if (!$res['ok']) {
            throw new \RuntimeException('创建上游 VPC 失败:' . ($res['msg'] ?: '上游未返回结果'));
        }
        $data = (array) ($res['data'] ?? []);
        $id   = (int) ($data['id'] ?? ($data['vpc_network_id'] ?? 0));
        if ($id <= 0) {
            throw new \RuntimeException('上游创建 VPC 成功但未返回 VPC ID');
        }
        return $id;
    }

    private function durationIdForCycle(string $productId, string $cycle): int
    {
        if ('' === $productId) {
            return 0;
        }
        $detail  = $this->detail($productId, true);
        $payload = $detail['other_params'] ?? [];
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            $payload = is_array($decoded) ? $decoded : [];
        }
        $wanted   = $this->normalizeCycle($cycle);
        $fallback = 0;
        foreach ((array) ($payload['duration'] ?? []) as $d) {
            if (!is_array($d)) {
                continue;
            }
            $num    = max(1, (int) ($d['num'] ?? 1));
            $unit   = strtolower((string) ($d['unit'] ?? 'month'));
            $months = in_array($unit, ['year', 'years', 'annually'], true) ? $num * 12 : $num;
            $id     = (int) ($d['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            if (0 === $fallback) {
                $fallback = $id;
            }
            if ($this->cycleFromMonths($months) === $wanted) {
                return $id;
            }
        }
        return $fallback;
    }

    /**
     * 商品自定义字段的 ID 与名称，用于从 config_options 中剔除。
     *
     * @return array<int,string>
     */
    private function customFieldKeys(string $productId): array
    {
        if ('' === $productId) {
            return [];
        }
        $detail = $this->detail($productId, true);
        $fields = (array) ($detail['self_defined_field'] ?? []);
        $keys   = [];
        foreach ($fields as $field) {
            if (!is_array($field)) {
                continue;
            }
            $id   = trim((string) ($field['id'] ?? ''));
            $name = trim((string) ($field['field_name'] ?? ($field['name'] ?? '')));
            if ('' !== $id) {
                $keys[] = $id;
            }
            if ('' !== $name) {
                $keys[] = $name;
            }
        }
        return array_values(array_unique($keys));
    }
}
