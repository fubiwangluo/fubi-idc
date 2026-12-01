<?php
declare(strict_types=1);

namespace app\service;

/**
 * 经典企业首页的内容配置。
 *
 * 配置保存在 settings.home_classic_config，前台模板按默认值 + 已保存值合并渲染。
 */
class HomeClassicService
{
    public const KEY = 'home_classic_config';

    public function __construct(private SettingService $settings)
    {
    }

    public function defaults(): array
    {
        return [
            'hero' => [
                'slides' => [
                    [
                        'content'     => '云服务器 · 物理机 · CDN 加速',
                        'label'       => '伏笔云 Fubi',
                        'title'       => '稳定、简单的云服务器',
                        'description' => '多地域节点，BGP 与 CN2 线路可选，按需配置，支付后快速开通。',
                        'button'      => '选购云服务器',
                        'url'         => 'product',
                        'image'       => 'assets/images/sky/hero-1.jpg',
                    ],
                    [
                        'content'     => '低延迟 · 三网直连',
                        'label'       => '香港节点',
                        'title'       => '香港 CN2，低延迟直连',
                        'description' => '免备案，三网优化，适合建站、跨境业务与低延迟访问。',
                        'button'      => '查看香港节点',
                        'url'         => 'product',
                        'image'       => 'assets/images/sky/hero-2.png',
                    ],
                    [
                        'content'     => '大带宽 · 高防御',
                        'label'       => '高防节点',
                        'title'       => '高防实例，业务更稳',
                        'description' => '50G-200G 防御，上海、北京、香港高防节点，自动清洗攻击流量。',
                        'button'      => '查看高防产品',
                        'url'         => 'product',
                        'image'       => 'assets/images/sky/hero-3.png',
                    ],
                    [
                        'content'     => '加速 · 轻量实例',
                        'label'       => 'CDN / 挂机宝',
                        'title'       => '全球 CDN 与轻量实例',
                        'description' => '站点加速、轻量常驻任务，开通即用，适合建站与边缘业务。',
                        'button'      => '查看全部产品',
                        'url'         => 'product',
                        'image'       => 'assets/images/sky/hero-4.jpg',
                    ],
                ],
            ],
            'quick_cards' => [
                ['icon' => 'bi-calendar2-week', 'title' => '最新活动', 'description' => '产品促销与限时优惠', 'url' => 'activity'],
                ['icon' => 'bi-tags', 'title' => '产品特惠', 'description' => '新购与续费优惠', 'url' => 'product'],
                ['icon' => 'bi-gift', 'title' => '推广返佣', 'description' => '邀请好友获得返佣', 'url' => 'account/referral'],
                ['icon' => 'bi-cpu', 'title' => '弹性计算', 'description' => '按需配置，灵活管理', 'url' => 'product'],
            ],
            'products' => [
                'eyebrow'     => '产品与服务',
                'title'       => '为企业提供稳定、可扩展的云产品',
                'description' => '从入门建站到高防、跨境与高性能计算，按业务阶段选择合适的配置。',
            ],
            'solutions' => [
                'eyebrow'     => '解决方案',
                'title'       => '面向真实业务场景的落地方案',
                'description' => '从电商、游戏到出海与政企，按行业需求组合计算、网络与安全能力。',
                'items'       => [
                    ['icon' => 'bi-cart3', 'title' => '电商', 'description' => '大促弹性扩容，订单与支付链路稳定。', 'url' => 'docs'],
                    ['icon' => 'bi-controller', 'title' => '游戏', 'description' => '低延迟网络与高防清洗，保障在线体验。', 'url' => 'docs'],
                    ['icon' => 'bi-shield-check', 'title' => '安全', 'description' => 'DDoS 防护、安全组与安全审计。', 'url' => 'docs'],
                    ['icon' => 'bi-globe2', 'title' => '网站', 'description' => '企业官网、内容站与小程序后端。', 'url' => 'docs'],
                    ['icon' => 'bi-bank', 'title' => '金融', 'description' => '高可用架构、数据安全与合规支持。', 'url' => 'docs'],
                    ['icon' => 'bi-airplane', 'title' => '出海', 'description' => '香港与海外节点，跨境低延迟。', 'url' => 'docs'],
                    ['icon' => 'bi-building', 'title' => '政企', 'description' => '私有化部署与行业合规方案。', 'url' => 'docs'],
                    ['icon' => 'bi-grid-1x2', 'title' => '通用场景', 'description' => '标准化云资源与运维方案，开箱即用。', 'url' => 'docs'],
                ],
            ],
            'why' => [
                'eyebrow'     => '为什么选择伏笔云',
                'title'       => '稳定、透明、可持续的云服务',
                'description' => '不堆概念，把计算、网络、安全和服务做成可预期的基础设施。',
                'items'       => [
                    ['icon' => 'bi-lightning-charge', 'title' => '弹性计算', 'description' => '分钟级创建与释放，按需调整 CPU、内存、硬盘和带宽。'],
                    ['icon' => 'bi-geo-alt', 'title' => '多地域节点', 'description' => '华东、华北、华南、香港节点，BGP 与 CN2 线路可选。'],
                    ['icon' => 'bi-shield-check', 'title' => '安全防护', 'description' => '高防节点、DDoS 清洗、安全组与快照备份。'],
                    ['icon' => 'bi-receipt', 'title' => '透明计费', 'description' => '账单、续费、余额与发票清晰可查。'],
                ],
            ],
            'infra' => [
                'eyebrow'     => '基础设施',
                'title'       => '多地域节点，统一管理',
                'description' => '从中心资源池到边缘接入，按业务位置选择合适节点。',
                'stats'       => [
                    ['value' => '4', 'label' => '个地域节点'],
                    ['value' => 'N+31+X', 'label' => '资源布局'],
                    ['value' => '7×24', 'label' => '技术支持'],
                ],
                'certs'       => [
                    ['icon' => 'bi-patch-check', 'name' => '云服务安全审查'],
                    ['icon' => 'bi-shield-lock', 'name' => '信息安全管理认证'],
                    ['icon' => 'bi-check2-circle', 'name' => '云计算服务能力'],
                    ['icon' => 'bi-award', 'name' => '可信云服务认证'],
                ],
            ],
            'partners' => [
                'eyebrow'     => '生态合作',
                'title'       => '与生态伙伴一起，把服务做扎实',
                'description' => '从基础设施到支付、实名与运维工具，共同支撑业务稳定运行。',
                'items'       => [
                    ['name' => 'ThinkPHP', 'logo' => ''],
                    ['name' => '宝塔面板', 'logo' => ''],
                    ['name' => '支付宝', 'logo' => ''],
                    ['name' => '微信支付', 'logo' => ''],
                    ['name' => '百度智能云', 'logo' => ''],
                    ['name' => '阿里云', 'logo' => ''],
                    ['name' => '腾讯云', 'logo' => ''],
                    ['name' => '华为云', 'logo' => ''],
                ],
            ],
            'news' => [
                'eyebrow'     => '资讯与公告',
                'title'       => '了解产品动态与平台公告',
                'description' => '活动、版本更新与使用说明会在这里发布。',
            ],
            'support' => [
                'items' => [
                    ['value' => '7×24', 'label' => '全天候服务'],
                    ['value' => '秒级', 'label' => '工单响应'],
                    ['value' => '4', 'label' => '地域节点'],
                    ['value' => '99.99%', 'label' => '服务可用性'],
                ],
            ],
            'cta' => [
                'title'       => '准备好开始了吗？',
                'description' => '从一台云服务器开始，按业务需要逐步扩展。',
                'button'      => '立即选购',
                'url'         => 'product',
            ],
        ];
    }

    public function get(): array
    {
        $saved = json_decode((string) $this->settings->get(self::KEY, ''), true);
        if (!is_array($saved)) {
            return $this->defaults();
        }
        return array_replace_recursive($this->defaults(), $saved);
    }

    /**
     * @return array{ok:bool,error?:string}
     */
    public function save(array $input): array
    {
        $d = $this->defaults();
        $config = $d;

        for ($i = 0; $i < 4; $i++) {
            $s = is_array($input['hero']['slides'][$i] ?? null) ? $input['hero']['slides'][$i] : [];
            $def = $d['hero']['slides'][$i];
            $config['hero']['slides'][$i] = [
                'content'     => $this->text($s['content'] ?? $def['content'], 80),
                'label'       => $this->text($s['label'] ?? $def['label'], 40),
                'title'       => $this->text($s['title'] ?? $def['title'], 100),
                'description' => $this->text($s['description'] ?? $def['description'], 240),
                'button'      => $this->text($s['button'] ?? $def['button'], 20),
                'url'         => $this->url($s['url'] ?? $def['url']),
                'image'       => $this->image($s['image'] ?? $def['image'], $def['image']),
            ];
        }

        for ($i = 0; $i < 4; $i++) {
            $s = is_array($input['quick_cards'][$i] ?? null) ? $input['quick_cards'][$i] : [];
            $def = $d['quick_cards'][$i];
            $config['quick_cards'][$i] = [
                'icon'        => $this->icon($s['icon'] ?? $def['icon'], $def['icon']),
                'title'       => $this->text($s['title'] ?? $def['title'], 30),
                'description' => $this->text($s['description'] ?? $def['description'], 80),
                'url'         => $this->url($s['url'] ?? $def['url']),
            ];
        }

        foreach (['products', 'news'] as $key) {
            $s = is_array($input[$key] ?? null) ? $input[$key] : [];
            $config[$key] = [
                'eyebrow'     => $this->text($s['eyebrow'] ?? $d[$key]['eyebrow'], 40),
                'title'       => $this->text($s['title'] ?? $d[$key]['title'], 120),
                'description' => $this->text($s['description'] ?? $d[$key]['description'], 300),
            ];
        }

        foreach (['solutions', 'why'] as $key) {
            $s = is_array($input[$key] ?? null) ? $input[$key] : [];
            $config[$key]['eyebrow'] = $this->text($s['eyebrow'] ?? $d[$key]['eyebrow'], 40);
            $config[$key]['title'] = $this->text($s['title'] ?? $d[$key]['title'], 120);
            $config[$key]['description'] = $this->text($s['description'] ?? $d[$key]['description'], 300);
            $count = $key === 'solutions' ? 8 : 4;
            for ($i = 0; $i < $count; $i++) {
                $item = is_array($s['items'][$i] ?? null) ? $s['items'][$i] : [];
                $def = $d[$key]['items'][$i];
                $config[$key]['items'][$i] = [
                    'icon'        => $this->icon($item['icon'] ?? $def['icon'], $def['icon']),
                    'title'       => $this->text($item['title'] ?? $def['title'], 40),
                    'description' => $this->text($item['description'] ?? $def['description'], 160),
                    'url'         => $this->url($item['url'] ?? ($def['url'] ?? '')),
                ];
                if ($key === 'why') {
                    unset($config[$key]['items'][$i]['url']);
                }
            }
        }

        $s = is_array($input['infra'] ?? null) ? $input['infra'] : [];
        $config['infra']['eyebrow'] = $this->text($s['eyebrow'] ?? $d['infra']['eyebrow'], 40);
        $config['infra']['title'] = $this->text($s['title'] ?? $d['infra']['title'], 120);
        $config['infra']['description'] = $this->text($s['description'] ?? $d['infra']['description'], 300);
        for ($i = 0; $i < 3; $i++) {
            $item = is_array($s['stats'][$i] ?? null) ? $s['stats'][$i] : [];
            $def = $d['infra']['stats'][$i];
            $config['infra']['stats'][$i] = [
                'value' => $this->text($item['value'] ?? $def['value'], 20),
                'label' => $this->text($item['label'] ?? $def['label'], 60),
            ];
        }
        for ($i = 0; $i < 4; $i++) {
            $item = is_array($s['certs'][$i] ?? null) ? $s['certs'][$i] : [];
            $def = $d['infra']['certs'][$i];
            $config['infra']['certs'][$i] = [
                'icon' => $this->icon($item['icon'] ?? $def['icon'], $def['icon']),
                'name' => $this->text($item['name'] ?? $def['name'], 60),
            ];
        }

        $s = is_array($input['partners'] ?? null) ? $input['partners'] : [];
        $config['partners']['eyebrow'] = $this->text($s['eyebrow'] ?? $d['partners']['eyebrow'], 40);
        $config['partners']['title'] = $this->text($s['title'] ?? $d['partners']['title'], 120);
        $config['partners']['description'] = $this->text($s['description'] ?? $d['partners']['description'], 300);
        for ($i = 0; $i < 8; $i++) {
            $item = is_array($s['items'][$i] ?? null) ? $s['items'][$i] : [];
            $def = $d['partners']['items'][$i];
            $config['partners']['items'][$i] = [
                'name' => $this->text($item['name'] ?? $def['name'], 60),
                'logo' => $this->image($item['logo'] ?? $def['logo'], ''),
            ];
        }

        $s = is_array($input['support'] ?? null) ? $input['support'] : [];
        for ($i = 0; $i < 4; $i++) {
            $item = is_array($s['items'][$i] ?? null) ? $s['items'][$i] : [];
            $def = $d['support']['items'][$i];
            $config['support']['items'][$i] = [
                'value' => $this->text($item['value'] ?? $def['value'], 20),
                'label' => $this->text($item['label'] ?? $def['label'], 60),
            ];
        }

        $s = is_array($input['cta'] ?? null) ? $input['cta'] : [];
        $config['cta'] = [
            'title'       => $this->text($s['title'] ?? $d['cta']['title'], 100),
            'description' => $this->text($s['description'] ?? $d['cta']['description'], 240),
            'button'      => $this->text($s['button'] ?? $d['cta']['button'], 20),
            'url'         => $this->url($s['url'] ?? $d['cta']['url']),
        ];

        $this->settings->set(self::KEY, json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return ['ok' => true];
    }

    public function reset(): void
    {
        $this->settings->set(self::KEY, '');
    }

    private function text($value, int $max): string
    {
        return mb_substr(trim(strip_tags((string) $value)), 0, $max);
    }

    private function url($value): string
    {
        $value = trim((string) $value);
        if ('' === $value) {
            return '';
        }
        if (preg_match('~^(https?://|/|\#)~i', $value) || preg_match('~^[a-zA-Z0-9_./?=&%#-]+$~', $value)) {
            return mb_substr($value, 0, 255);
        }
        return '';
    }

    private function icon($value, string $default): string
    {
        $value = trim((string) $value);
        return preg_match('/^bi-[a-z0-9-]+$/', $value) ? $value : $default;
    }

    private function image($value, string $default): string
    {
        $value = trim((string) $value);
        if ('' === $value) {
            return $default;
        }
        if (preg_match('#^https?://#i', $value)) {
            return mb_substr($value, 0, 255);
        }
        if (preg_match('#^(assets|uploads)/[A-Za-z0-9_./-]+$#', $value)) {
            return $value;
        }
        return $default;
    }
}
