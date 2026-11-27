<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Db;
use think\facade\Log;

/**
 * 服务协议 / 隐私政策：当前版本、历史版本与用户同意记录。
 */
class LegalService
{
    private const TYPES = [
        'terms'   => '服务协议',
        'privacy' => '隐私政策',
    ];

    public function types(): array
    {
        return self::TYPES;
    }

    public function title(string $type): string
    {
        return self::TYPES[$type] ?? '法律条款';
    }

    /**
     * @return array{type:string,title:string,version:string,content:string,effective_at:?string,updated_at:?string,is_default:bool}
     */
    public function current(string $type): array
    {
        if (!isset(self::TYPES[$type])) {
            $type = 'terms';
        }
        $row = null;
        try {
            $row = Db::name('legal_documents')->where('type', $type)->find();
        } catch (\Throwable $e) {
            $row = null;
        }
        if (!$row) {
            return [
                'type'         => $type,
                'title'        => self::TYPES[$type],
                'version'      => '1.0',
                'content'      => $this->defaultContent($type),
                'effective_at' => null,
                'updated_at'   => null,
                'is_default'   => true,
            ];
        }
        return [
            'type'         => $type,
            'title'        => (string) $row['title'],
            'version'      => (string) $row['version'],
            'content'      => (string) $row['content'],
            'effective_at' => $row['effective_at'] ?: null,
            'updated_at'   => $row['updated_at'] ?: null,
            'is_default'   => false,
        ];
    }

    /**
     * @param array{title:string,version:string,content:string} $data
     * @return array{ok:bool,error?:string}
     */
    public function save(string $type, array $data, int $staffId = 0): array
    {
        if (!isset(self::TYPES[$type])) {
            return ['ok' => false, 'error' => '条款类型不正确。'];
        }
        $title   = trim((string) ($data['title'] ?? ''));
        $version = trim((string) ($data['version'] ?? ''));
        $content = trim((string) ($data['content'] ?? ''));
        if ('' === $title || mb_strlen($title) > 100) {
            return ['ok' => false, 'error' => '标题不能为空且不超过 100 字。'];
        }
        if (!preg_match('/^[0-9A-Za-z._-]{1,40}$/', $version)) {
            return ['ok' => false, 'error' => '版本号只能包含字母、数字、点、下划线和短横线，最长 40 位。'];
        }
        if ('' === $content) {
            return ['ok' => false, 'error' => '条款内容不能为空。'];
        }
        if (mb_strlen($content) > 200000) {
            return ['ok' => false, 'error' => '条款内容过长。'];
        }

        $now = date('Y-m-d H:i:s');
        $row = Db::name('legal_documents')->where('type', $type)->find();
        $fallback = $row ? null : $this->current($type);
        $sameVersionChanged = $row
            ? ((string) $row['version'] === $version && ((string) $row['content'] !== $content || (string) $row['title'] !== $title))
            : ($fallback && $fallback['version'] === $version && ($fallback['content'] !== $content || $fallback['title'] !== $title));
        if ($sameVersionChanged) {
            $currentVersion = $row ? (string) $row['version'] : (string) $fallback['version'];
            return ['ok' => false, 'error' => '内容已修改，请同时更新版本号（当前版本 ' . $currentVersion . '）。'];
        }
        if ($row && (string) $row['version'] !== $version) {
            $exists = Db::name('legal_document_versions')->where('type', $type)->where('version', $version)->find();
            if ($exists) {
                return ['ok' => false, 'error' => '该版本号已存在，请换一个版本号。'];
            }
        }

        Db::transaction(function () use ($type, $title, $version, $content, $staffId, $now, $row) {
            if (!$row || (string) $row['version'] !== $version) {
                Db::name('legal_document_versions')->insert([
                    'type'         => $type,
                    'title'        => $title,
                    'version'      => $version,
                    'content'      => $content,
                    'effective_at' => $now,
                    'created_by'   => $staffId,
                    'created_at'   => $now,
                ]);
            }
            if ($row) {
                Db::name('legal_documents')->where('id', (int) $row['id'])->update([
                    'title'        => $title,
                    'version'      => $version,
                    'content'      => $content,
                    'effective_at' => (string) $row['version'] !== $version ? $now : ($row['effective_at'] ?: $now),
                    'updated_by'   => $staffId,
                    'updated_at'   => $now,
                ]);
            } else {
                Db::name('legal_documents')->insert([
                    'type'         => $type,
                    'title'        => $title,
                    'version'      => $version,
                    'content'      => $content,
                    'effective_at' => $now,
                    'updated_by'   => $staffId,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }
        });

        return ['ok' => true];
    }

    /**
     * 当前用户是否缺少任一当前版本条款的同意记录。
     */
    public function needsConsent(int $uid): bool
    {
        return !empty($this->missingTypes($uid));
    }

    /**
     * @return array<int,string>
     */
    public function missingTypes(int $uid): array
    {
        if ($uid <= 0) {
            return array_keys(self::TYPES);
        }
        $missing = [];
        foreach (self::TYPES as $type => $label) {
            $version = $this->current($type)['version'];
            try {
                $exists = Db::name('user_agreements')
                    ->where('user_id', $uid)
                    ->where('type', $type)
                    ->where('version', $version)
                    ->value('id');
            } catch (\Throwable $e) {
                $exists = null;
            }
            if (!$exists) {
                $missing[] = $type;
            }
        }
        return $missing;
    }

    /**
     * 记录用户对当前版本条款的同意。
     *
     * @param array<int,string> $types 留空表示全部
     */
    public function recordConsent(int $uid, string $source = 'register', array $types = []): int
    {
        if ($uid <= 0) {
            return 0;
        }
        $types = $types ?: array_keys(self::TYPES);
        $ip = '';
        $ua = '';
        try {
            $ip = (string) request()->ip();
            $ua = mb_substr((string) request()->header('user-agent', ''), 0, 255);
        } catch (\Throwable $e) {
            // CLI 或非请求上下文。
        }
        $now = date('Y-m-d H:i:s');
        $count = 0;
        foreach ($types as $type) {
            if (!isset(self::TYPES[$type])) {
                continue;
            }
            $version = $this->current($type)['version'];
            try {
                $exists = Db::name('user_agreements')
                    ->where('user_id', $uid)
                    ->where('type', $type)
                    ->where('version', $version)
                    ->value('id');
                if ($exists) {
                    continue;
                }
                Db::name('user_agreements')->insert([
                    'user_id'     => $uid,
                    'type'        => $type,
                    'version'     => $version,
                    'accepted_at' => $now,
                    'ip'          => $ip,
                    'user_agent'  => $ua,
                    'source'      => mb_substr($source, 0, 20),
                ]);
                $count++;
            } catch (\Throwable $e) {
                Log::warning('记录用户协议同意失败: user=' . $uid . ' type=' . $type . ' ' . $e->getMessage());
            }
        }
        return $count;
    }

    /**
     * @return array<int,array>
     */
    public function userAgreements(int $uid): array
    {
        try {
            return Db::name('user_agreements')->where('user_id', $uid)->order('id', 'desc')->limit(20)->select()->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * @return array<int,array>
     */
    public function versions(string $type): array
    {
        try {
            return Db::name('legal_document_versions')->where('type', $type)->order('id', 'desc')->limit(20)->select()->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function replacePlaceholders(string $content): string
    {
        $brand = (string) setting('brand_name', (string) config('fubi.site.name'));
        $company = (string) setting('company_name', (string) config('fubi.site.company'));
        return strtr($content, [
            '{brand}'         => $brand,
            '{company}'       => $company,
            '{site_url}'      => fubi_url(),
            '{contact_email}' => (string) setting('contact_email', ''),
            '{contact_phone}' => (string) setting('contact_phone', ''),
            '{date}'          => date('Y-m-d'),
        ]);
    }

    private function defaultContent(string $type): string
    {
        return 'privacy' === $type ? $this->defaultPrivacy() : $this->defaultTerms();
    }

    private function defaultTerms(): string
    {
        return <<<'TEXT'
{brand} 服务协议

欢迎使用 {brand}（由 {company} 运营，以下简称“我们”）提供的云服务器、虚拟主机、独立服务器及相关服务。请在使用前仔细阅读本协议。你注册账号、购买或使用服务，即表示你已阅读并同意本协议。

一、协议范围
本协议适用于你通过 {site_url} 注册账号、购买、续费、使用我们提供的产品与服务。具体产品配置、价格、计费周期以商品页面、订单和账单为准。

二、账号与实名
1. 你应提供真实、准确、完整的注册信息，并及时更新。
2. 你应妥善保管账号、密码及验证信息，因保管不善造成的损失由你承担。
3. 根据法律法规和业务要求，你需完成实名认证后方可购买或使用相关服务。你提交的实名资料应真实有效。

三、费用与支付
1. 服务价格、优惠、计费周期以商品页面和订单确认页为准。
2. 你应按照账单金额和期限完成支付。逾期未支付的，我们有权暂停或终止相关服务。
3. 你使用优惠码、推介奖励等优惠的，应遵守相应活动规则；存在刷单、欺诈等行为的，我们有权取消优惠并追回相应款项。

四、开通、续费与到期
1. 服务通常在付款成功并完成上游开通后生效。上游开通失败或需要人工审核的，我们会通过站内信、邮件或工单与你联系。
2. 你应在服务到期前完成续费。到期未续费的，我们可按公布的到期策略暂停或终止服务，由此造成的数据丢失由你自行承担。
3. 你应自行做好数据备份。除非另有明确约定，我们不承担因你未备份导致的数据丢失责任。

五、使用规范
你不得利用我们的服务从事任何违法违规活动，包括但不限于：攻击、扫描、入侵他人系统；传播恶意软件、垃圾信息；侵犯知识产权；从事赌博、诈骗、色情、暴力等违法内容；违反中国大陆及服务所在地法律法规的行为。我们有权对涉嫌违规的服务采取限制、暂停或终止措施，并配合有权机关调查。

六、数据与隐私
我们按照《隐私政策》收集、使用和保护你的个人信息。你应确保提交给我们的数据不侵犯第三方合法权益。

七、退款
退款申请、审核和处理以订单页面、退款页面及我们公布的退款政策为准。已开通、已使用或已产生上游成本的服务，可能不支持全额退款。退款到账时间取决于支付渠道和审核流程。

八、责任限制
1. 因不可抗力、网络攻击、上游供应商故障、运营商线路调整、法律法规或有权机关要求等非我们可控原因导致的服务中断，我们不承担超出已收取服务费范围的责任。
2. 在法律允许的最大范围内，我们对间接损失、利润损失、数据损失不承担责任。
3. 本条不排除依法不能排除或限制的责任。

九、协议变更
我们可能根据法律法规、业务调整或产品变化更新本协议。更新后的协议将在本页面公布并标注版本和生效日期。你在新版本生效后继续使用服务的，视为同意新版本。

十、法律适用与争议解决
本协议适用中华人民共和国法律。因本协议产生的争议，双方应友好协商；协商不成的，可向我们所在地有管辖权的人民法院提起诉讼。

十一、联系方式
公司：{company}
邮箱：{contact_email}
电话：{contact_phone}
网站：{site_url}
TEXT;
    }

    private function defaultPrivacy(): string
    {
        return <<<'TEXT'
{brand} 隐私政策

{company}（以下简称“我们”）重视你的个人信息保护。本政策说明我们在提供 {brand} 服务时如何收集、使用、存储、共享和保护你的信息，以及你享有的权利。

一、我们收集的信息
1. 账号信息：邮箱、手机号、密码（加密存储）、昵称、注册时间等。
2. 实名信息：姓名、证件类型、证件号码、人脸照片或实名认证结果等。证件号码等敏感信息会加密存储。
3. 交易信息：订单、账单、支付方式、支付流水、退款记录、发票申请信息。
4. 服务信息：你购买的服务、配置、IP、主机名、工单内容、售后沟通记录。
5. 设备与日志信息：IP 地址、浏览器类型、访问时间、操作日志、Cookie 及类似技术产生的信息。

二、我们如何使用信息
1. 创建和管理账号，完成实名认证和身份核验。
2. 处理订单、支付、续费、退款、发票和服务开通。
3. 提供客户支持、工单处理、故障排查和通知。
4. 保障平台安全，识别和防止欺诈、滥用、攻击和违规行为。
5. 遵守法律法规、司法机关或有权机关的要求。
6. 在取得你同意的情况下，用于其他明确告知的目的。

三、Cookie 和类似技术
我们使用 Cookie、会话和本地存储维持登录状态、购物车、安全校验和页面偏好。你可以通过浏览器设置管理 Cookie，但关闭后部分功能可能无法使用。

四、共享、委托处理与披露
1. 为完成服务开通、续费、退款和实名认证，我们可能向上游供应商、支付机构、实名认证服务商、短信/邮件服务商共享必要信息。
2. 我们不会出售你的个人信息。
3. 除法律法规要求或取得你的授权外，我们不会向其他第三方披露你的个人信息。

五、存储与安全
1. 我们在中华人民共和国境内存储你的个人信息，法律法规另有规定的除外。
2. 我们采取加密、访问控制、审计日志等措施保护信息安全。
3. 互联网环境并非绝对安全。如发生个人信息安全事件，我们将按法律法规要求及时处置并通知你。

六、你的权利
你有权查询、更正、补充你的个人信息，或联系我们处理账号相关请求。法律法规另有规定的除外。你可以在用户中心查看订单、账单、服务和实名状态，也可以通过工单或联系邮箱提出请求。

七、未成年人
我们的服务主要面向具有完全民事行为能力的成年人。未成年人应在监护人同意和指导下使用我们的服务。

八、政策变更
我们可能根据法律法规或业务变化更新本政策。更新后的政策将在本页面公布并标注版本和生效日期。重大变更时，我们会通过站内信、邮件或页面提示等方式通知你。

九、联系我们
公司：{company}
邮箱：{contact_email}
电话：{contact_phone}
网站：{site_url}
TEXT;
    }
}
