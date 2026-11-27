<?php
declare(strict_types=1);

namespace app\service;

use app\model\Invoice;
use app\service\payment\AlipayF2FGateway;
use app\service\payment\EpayGateway;
use think\facade\Log;

/**
 * 支付网关门面：余额、易支付、支付宝当面付。
 *
 * 设置项前缀 pay_，保存在 settings 表。
 */
class PaymentService
{
    /** 易支付独立通道插件：插件代码 => 易支付 type / 收银台名称。 */
    private const EPAY_CHANNELS = [
        'epay_wx'   => ['type' => 'wxpay', 'label' => '微信支付'],
        'epay_ali'  => ['type' => 'alipay', 'label' => '支付宝'],
        'epay_qq'   => ['type' => 'qqpay', 'label' => 'QQ 钱包'],
        'epay_usdt' => ['type' => 'usdt', 'label' => 'USDT'],
    ];

    public function __construct(private SettingService $settings, private BillingService $billing, private PluginService $plugins)
    {
    }

    public function epay(): EpayGateway
    {
        return new EpayGateway([
            'enabled' => $this->epayCredentialsReady()
                && ($this->plugins->isEnabled('payment', 'epay') || !empty($this->enabledEpayChannels())),
            'api'     => $this->settings->get('pay_epay_api', ''),
            'pid'     => $this->settings->get('pay_epay_pid', ''),
            'key'     => $this->settings->get('pay_epay_key', ''),
            'types'   => $this->settings->get('pay_epay_types', 'alipay,wxpay'),
            'name'    => $this->settings->get('pay_epay_name', ''),
        ]);
    }

    private function epayCredentialsReady(): bool
    {
        return '' !== (string) $this->settings->get('pay_epay_api', '')
            && '' !== (string) $this->settings->get('pay_epay_pid', '')
            && '' !== (string) $this->settings->get('pay_epay_key', '');
    }

    /**
     * @return array<string,array{type:string,label:string}>
     */
    private function enabledEpayChannels(): array
    {
        if (!$this->epayCredentialsReady()) {
            return [];
        }
        $out = [];
        foreach (self::EPAY_CHANNELS as $code => $meta) {
            if ($this->plugins->isEnabled('payment', $code)) {
                $meta['type'] = $this->epayChannelType($code);
                $out[$code] = $meta;
            }
        }
        return $out;
    }

    private function epayChannelType(string $code): string
    {
        if ('epay_usdt' === $code) {
            $type = strtolower(trim((string) $this->settings->get('pay_epay_usdt_type', 'usdt')));
            return preg_match('/^[a-z0-9_]{1,20}$/', $type) ? $type : 'usdt';
        }
        return self::EPAY_CHANNELS[$code]['type'] ?? '';
    }

    public function alipay(): AlipayF2FGateway
    {
        return new AlipayF2FGateway([
            'enabled'     => $this->plugins->isEnabled('payment', 'alipay'),
            'app_id'      => $this->settings->get('pay_alipay_app_id', ''),
            'private_key' => $this->settings->get('pay_alipay_private_key', ''),
            'public_key'  => $this->settings->get('pay_alipay_public_key', ''),
        ]);
    }

    public function balanceEnabled(): bool
    {
        return '1' === $this->settings->get('pay_balance_enabled', '1');
    }

    /**
     * 收银台可选方式。
     *
     * @return array<string,string>
     */
    public function methods(): array
    {
        $out = [];
        if ($this->balanceEnabled()) {
            $out['balance'] = '余额支付';
        }
        $channels = $this->enabledEpayChannels();
        $channelTypes = [];
        foreach ($channels as $meta) {
            $channelTypes[$meta['type']] = true;
        }
        if ($this->plugins->isEnabled('payment', 'epay') && $this->epayCredentialsReady()) {
            foreach ($this->epay()->types() as $type => $label) {
                if (isset($channelTypes[$type])) {
                    continue;
                }
                $out['epay_' . $type] = '易支付 · ' . $label;
            }
        }
        foreach ($channels as $code => $meta) {
            $out[$code] = '易支付 · ' . $meta['label'];
        }
        if ($this->alipay()->enabled()) {
            $out['alipay'] = '支付宝当面付';
        }
        foreach ($this->plugins->enabledUploaded('payment') as $code) {
            try {
                $plugin = $this->plugins->make('payment', $code);
                if (!$plugin || !$plugin->isConfigured()) {
                    continue;
                }
                foreach ($plugin->methods() as $key => $label) {
                    $key = strtolower(preg_replace('/[^A-Za-z0-9_]/', '', (string) $key) ?? '');
                    if ('' === $key) {
                        continue;
                    }
                    $out['plugin_' . $code . ':' . $key] = (string) $label;
                }
            } catch (\Throwable $e) {
                Log::error('payment plugin methods error: ' . $code . ' ' . $e->getMessage());
            }
        }
        return $out;
    }

    /** 充值可用方式（不含余额）。 */
    public function rechargeMethods(): array
    {
        $out = [];
        foreach ($this->methods() as $key => $name) {
            if ('balance' === $key) {
                continue;
            }
            $out[$key] = $name;
        }
        return $out;
    }

    public function settings(): array
    {
        return [
            'balance_enabled' => $this->balanceEnabled(),
            'epay_enabled'    => '1' === $this->settings->get('pay_epay_enabled', '0'),
            'epay_api'        => $this->settings->get('pay_epay_api', ''),
            'epay_pid'        => $this->settings->get('pay_epay_pid', ''),
            'epay_key_set'    => '' !== $this->settings->get('pay_epay_key', ''),
            'epay_types'      => $this->settings->get('pay_epay_types', 'alipay,wxpay'),
            'epay_name'       => $this->settings->get('pay_epay_name', ''),
            'epay_usdt_type'  => $this->settings->get('pay_epay_usdt_type', 'usdt'),
            'alipay_enabled'  => '1' === $this->settings->get('pay_alipay_enabled', '0'),
            'alipay_app_id'   => $this->settings->get('pay_alipay_app_id', ''),
            'alipay_private_set' => '' !== $this->settings->get('pay_alipay_private_key', ''),
            'alipay_public_set'  => '' !== $this->settings->get('pay_alipay_public_key', ''),
        ];
    }

    public function save(array $data): void
    {
        $this->settings->set('pay_balance_enabled', !empty($data['balance_enabled']) ? '1' : '0');

        $hasEpayEnabled = array_key_exists('epay_enabled', $data);
        if ($hasEpayEnabled) {
            $this->settings->set('pay_epay_enabled', !empty($data['epay_enabled']) ? '1' : '0');
        }
        $this->settings->set('pay_epay_api', trim((string) ($data['epay_api'] ?? '')));
        $this->settings->set('pay_epay_pid', trim((string) ($data['epay_pid'] ?? '')));
        $this->settings->set('pay_epay_name', trim((string) ($data['epay_name'] ?? '')));
        $this->settings->set('pay_epay_types', trim((string) ($data['epay_types'] ?? 'alipay,wxpay')));
        $usdtType = strtolower(trim((string) ($data['epay_usdt_type'] ?? 'usdt')));
        $this->settings->set('pay_epay_usdt_type', preg_match('/^[a-z0-9_]{1,20}$/', $usdtType) ? $usdtType : 'usdt');
        $key = trim((string) ($data['epay_key'] ?? ''));
        if ('' !== $key) {
            $this->settings->set('pay_epay_key', $key);
        }

        $hasAlipayEnabled = array_key_exists('alipay_enabled', $data);
        if ($hasAlipayEnabled) {
            $this->settings->set('pay_alipay_enabled', !empty($data['alipay_enabled']) ? '1' : '0');
        }
        $this->settings->set('pay_alipay_app_id', trim((string) ($data['alipay_app_id'] ?? '')));
        $private = trim((string) ($data['alipay_private_key'] ?? ''));
        if ('' !== $private) {
            $this->settings->set('pay_alipay_private_key', $private);
        }
        $public = trim((string) ($data['alipay_public_key'] ?? ''));
        if ('' !== $public) {
            $this->settings->set('pay_alipay_public_key', $public);
        }

        // 仅当调用方显式传入开关时同步插件状态；设置页已统一由插件页启停。
        if ($hasEpayEnabled) {
            $this->syncPlugin('epay', !empty($data['epay_enabled']));
        }
        if ($hasAlipayEnabled) {
            $this->syncPlugin('alipay', !empty($data['alipay_enabled']));
        }
    }

    private function syncPlugin(string $code, bool $enabled): void
    {
        $row = $this->plugins->find('payment', $code);
        if ($enabled) {
            if (!$row) {
                $this->plugins->install('payment', $code);
            } elseif (1 !== (int) $row['status']) {
                $this->plugins->toggle('payment', $code);
            }
            return;
        }
        if ($row && 1 === (int) $row['status']) {
            $this->plugins->toggle('payment', $code);
        }
    }

    /**
     * 发起账单支付。
     *
     * @return array{type:string,url?:string,qr?:string,msg?:string}
     */
    public function startInvoicePayment(array $inv, string $method): array
    {
        $amount = (float) $inv['total'];
        $number = (string) $inv['number'];
        $subject = '账单 ' . $number;

        if (str_starts_with($method, 'plugin_')) {
            return $this->startPluginPayment($inv, $method, 'invoice');
        }
        if (isset(self::EPAY_CHANNELS[$method])) {
            // epay_usdt 与通用易支付的 usdt 通道方法名相同；通道插件停用时回退到通用易支付。
            if ('epay_usdt' !== $method || $this->plugins->isEnabled('payment', 'epay_usdt')) {
                return $this->startEpayChannel($inv, $method, 'invoice');
            }
        }

        if ('balance' === $method) {
            if ('1' !== $this->settings->get('pay_balance_enabled', '1')) {
                return ['type' => 'error', 'msg' => '余额支付已关闭，请选择其他支付方式'];
            }
            $this->billing->payInvoice((int) $inv['id'], 'balance');
            return ['type' => 'paid', 'msg' => '余额支付成功'];
        }

        if (0 === strpos($method, 'epay_')) {
            $type = substr($method, 5);
            $epay = $this->epay();
            if (!$this->plugins->isEnabled('payment', 'epay') || !$this->epayCredentialsReady()) {
                return ['type' => 'error', 'msg' => '易支付未启用'];
            }
            $url = $epay->payUrl(
                $number,
                $amount,
                $type,
                $subject,
                fubi_url('pay/notify/epay'),
                fubi_url('pay/return/epay?invoice=' . $number)
            );
            return ['type' => 'redirect', 'url' => $url];
        }

        if ('alipay' === $method) {
            $gateway = $this->alipay();
            if (!$gateway->enabled()) {
                return ['type' => 'error', 'msg' => '支付宝当面付未启用'];
            }
            $res = $gateway->precreate($number, $amount, $subject, fubi_url('pay/notify/alipay'));
            if (empty($res['ok'])) {
                return ['type' => 'error', 'msg' => (string) ($res['msg'] ?? '下单失败')];
            }
            return ['type' => 'qr', 'qr' => (string) $res['qr'], 'out_trade_no' => $number];
        }

        return ['type' => 'error', 'msg' => '不支持的支付方式'];
    }

    /**
     * 发起充值支付。
     *
     * @return array{type:string,url?:string,qr?:string,msg?:string}
     */
    public function startRechargePayment(array $recharge, string $method): array
    {
        $amount  = (float) $recharge['amount'];
        $number  = (string) $recharge['number'];
        $subject = '账户充值 ' . $number;

        if (str_starts_with($method, 'plugin_')) {
            return $this->startPluginPayment($recharge, $method, 'recharge');
        }
        if (isset(self::EPAY_CHANNELS[$method])) {
            if ('epay_usdt' !== $method || $this->plugins->isEnabled('payment', 'epay_usdt')) {
                return $this->startEpayChannel($recharge, $method, 'recharge');
            }
        }

        if (0 === strpos($method, 'epay_')) {
            $type = substr($method, 5);
            $epay = $this->epay();
            if (!$this->plugins->isEnabled('payment', 'epay') || !$this->epayCredentialsReady()) {
                return ['type' => 'error', 'msg' => '易支付未启用'];
            }
            return [
                'type' => 'redirect',
                'url'  => $epay->payUrl(
                    $number,
                    $amount,
                    $type,
                    $subject,
                    fubi_url('pay/notify/epay'),
                    fubi_url('pay/return/epay')
                ),
            ];
        }

        if ('alipay' === $method) {
            $gateway = $this->alipay();
            if (!$gateway->enabled()) {
                return ['type' => 'error', 'msg' => '支付宝当面付未启用'];
            }
            $res = $gateway->precreate($number, $amount, $subject, fubi_url('pay/notify/alipay'));
            if (empty($res['ok'])) {
                return ['type' => 'error', 'msg' => (string) ($res['msg'] ?? '下单失败')];
            }
            return ['type' => 'qr', 'qr' => (string) $res['qr'], 'out_trade_no' => $number];
        }

        return ['type' => 'error', 'msg' => '不支持的支付方式'];
    }

    /**
     * 通过易支付独立通道插件发起支付。
     *
     * @return array{type:string,url?:string,qr?:string,msg?:string}
     */
    private function startEpayChannel(array $row, string $code, string $kind): array
    {
        if (!isset(self::EPAY_CHANNELS[$code])) {
            return ['type' => 'error', 'msg' => '不支持的支付方式'];
        }
        if (!$this->plugins->isEnabled('payment', $code)) {
            return ['type' => 'error', 'msg' => '该支付通道未启用'];
        }
        if (!$this->epayCredentialsReady()) {
            return ['type' => 'error', 'msg' => '易支付商户信息未配置完成'];
        }

        $number  = (string) ($row['number'] ?? '');
        $amount  = 'invoice' === $kind ? (float) ($row['total'] ?? 0) : (float) ($row['amount'] ?? 0);
        $subject = ('invoice' === $kind ? '账单 ' : '账户充值 ') . $number;
        $return  = 'invoice' === $kind
            ? fubi_url('pay/return/epay?invoice=' . rawurlencode($number))
            : fubi_url('pay/return/epay');

        $url = $this->epay()->payUrl(
            $number,
            $amount,
            $this->epayChannelType($code),
            $subject,
            fubi_url('pay/notify/epay'),
            $return
        );
        return ['type' => 'redirect', 'url' => $url];
    }

    /**
     * 通过第三方支付插件发起支付。
     *
     * @return array{type:string,url?:string,qr?:string,msg?:string}
     */
    private function startPluginPayment(array $row, string $method, string $kind): array
    {
        $rest = substr($method, 7);
        $parts = explode(':', $rest, 2);
        if (2 !== count($parts)) {
            return ['type' => 'error', 'msg' => '支付方式格式不正确'];
        }
        $code = strtolower($parts[0]);
        $sub  = strtolower($parts[1]);
        if (!preg_match('/^[a-z0-9_]{2,40}$/', $code) || '' === $sub) {
            return ['type' => 'error', 'msg' => '支付方式格式不正确'];
        }
        if (!$this->plugins->isEnabled('payment', $code)) {
            return ['type' => 'error', 'msg' => '支付插件未启用'];
        }
        try {
            $plugin = $this->plugins->make('payment', $code);
            if (!$plugin || !$plugin->isConfigured()) {
                return ['type' => 'error', 'msg' => '支付插件未配置完成'];
            }
            $available = [];
            foreach ($plugin->methods() as $key => $label) {
                $available[strtolower(preg_replace('/[^A-Za-z0-9_]/', '', (string) $key) ?? '')] = (string) $label;
            }
        } catch (\Throwable $e) {
            Log::error('payment plugin init error: ' . $code . ' ' . $e->getMessage());
            return ['type' => 'error', 'msg' => '支付插件加载失败'];
        }
        if (!isset($available[$sub])) {
            return ['type' => 'error', 'msg' => '支付插件不支持该方式'];
        }

        $number = (string) ($row['number'] ?? '');
        $amount = 'invoice' === $kind ? (float) ($row['total'] ?? 0) : (float) ($row['amount'] ?? 0);
        $subject = ('invoice' === $kind ? '账单 ' : '账户充值 ') . $number;
        $trade = [
            'kind'       => $kind,
            'number'     => $number,
            'amount'     => $amount,
            'subject'    => $subject,
            'method'     => $sub,
            'notify_url' => fubi_url('pay/notify/plugin/' . $code),
            'return_url' => fubi_url('pay/return/plugin/' . $code . '?number=' . rawurlencode($number)),
        ];

        try {
            $res = $plugin->pay($trade);
        } catch (\Throwable $e) {
            Log::error('payment plugin error: ' . $code . ' ' . $e->getMessage());
            return ['type' => 'error', 'msg' => '支付插件处理失败，请稍后重试'];
        }

        $type = (string) ($res['type'] ?? 'error');
        if ('paid' === $type) {
            $this->settleByNumber($number, 'plugin_' . $code, $amount, (string) ($res['trade_no'] ?? ''));
            return ['type' => 'paid', 'msg' => (string) ($res['msg'] ?? '支付成功')];
        }
        if ('redirect' === $type) {
            $url = (string) ($res['url'] ?? '');
            if (!preg_match('#^https?://#i', $url)) {
                return ['type' => 'error', 'msg' => '支付插件返回的跳转地址无效'];
            }
            return ['type' => 'redirect', 'url' => $url];
        }
        if ('qr' === $type) {
            $qr = (string) ($res['qr'] ?? '');
            if ('' === $qr) {
                return ['type' => 'error', 'msg' => '支付插件未返回二维码内容'];
            }
            return ['type' => 'qr', 'qr' => $qr, 'out_trade_no' => $number];
        }
        return ['type' => 'error', 'msg' => (string) ($res['msg'] ?? '支付插件返回失败')];
    }

    /**
     * 第三方支付插件异步通知。
     *
     * @param array{get:array,post:array,raw:string,headers:array} $request
     */
    public function handlePluginNotify(string $code, array $request): string
    {
        $code = strtolower($code);
        if (!preg_match('/^[a-z0-9_]{2,40}$/', $code) || !$this->plugins->isEnabled('payment', $code)) {
            return 'fail';
        }
        try {
            $plugin = $this->plugins->make('payment', $code);
            if (!$plugin || !$plugin->isConfigured()) {
                return 'fail';
            }
            $res = $plugin->notify($request);
        } catch (\Throwable $e) {
            Log::error('payment plugin notify error: ' . $code . ' ' . $e->getMessage());
            return 'fail';
        }
        if (empty($res['ok'])) {
            return (string) ($res['response'] ?? 'fail');
        }
        $number = trim((string) ($res['number'] ?? ''));
        $amount = (float) ($res['amount'] ?? 0);
        if ('' === $number || $amount <= 0) {
            return 'fail';
        }
        $this->settleByNumber($number, 'plugin_' . $code, $amount, (string) ($res['trade_no'] ?? ''));
        return (string) ($res['response'] ?? 'success');
    }

    public function invoiceByNumber(string $number): ?array
    {
        $row = Invoice::where('number', $number)->find();
        return $row ? $row->toArray() : null;
    }

    /**
     * 按单号结算（账单或充值），返回是否本次真正入账。
     */
    public function settleByNumber(string $number, string $gateway, float $amount, string $tradeNo = ''): bool
    {
        $inv = $this->invoiceByNumber($number);
        if ($inv) {
            if (abs($amount - (float) $inv['total']) > 0.01) {
                return false;
            }
            return $this->billing->markInvoicePaid((int) $inv['id'], $gateway, $tradeNo);
        }

        $row = \app\model\Recharge::where('number', $number)->find();
        if (!$row) {
            return false;
        }
        if ('paid' === (string) $row['status']) {
            return false;
        }
        if (abs($amount - (float) $row['amount']) > 0.01) {
            return false;
        }

        \think\facade\Db::transaction(function () use ($row, $gateway) {
            // 条件更新抢占状态，重复回调不会二次入账。
            $claimed = \app\model\Recharge::where('id', (int) $row['id'])
                ->where('status', '<>', 'paid')
                ->update([
                    'status'  => 'paid',
                    'method'  => $gateway,
                    'paid_at' => date('Y-m-d H:i:s'),
                ]);
            if (1 !== $claimed) {
                return;
            }
            \think\facade\Db::name('users')->where('id', (int) $row['user_id'])->inc('balance', (float) $row['amount'])->update();
            \think\facade\Db::name('credits')->insert([
                'user_id'     => (int) $row['user_id'],
                'amount'      => (float) $row['amount'],
                'direction'   => 'in',
                'type'        => 'recharge',
                'description' => '在线充值',
                'rel_id'      => (int) $row['id'],
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        });
        return true;
    }

    /** 易支付异步通知。 */
    public function handleEpayNotify(array $post): string
    {
        $epay = $this->epay();
        if (!$epay->enabled()) {
            return 'fail';
        }
        if ('' !== (string) ($post['pid'] ?? '') && (string) $post['pid'] !== (string) $this->settings->get('pay_epay_pid', '')) {
            return 'fail';
        }
        if (!$epay->verify($post)) {
            return 'fail';
        }
        if ('TRADE_SUCCESS' !== (string) ($post['trade_status'] ?? '')) {
            return 'fail';
        }
        $number = (string) ($post['out_trade_no'] ?? '');
        if ('' === $number) {
            return 'fail';
        }
        $gateway = $this->epayGatewayForType((string) ($post['type'] ?? ''));
        if (!$this->settleByNumber($number, $gateway, (float) ($post['money'] ?? 0))) {
            // 已处理过的重复通知也返回 success，避免对方持续重试
            return $this->payableExists($number) ? 'success' : 'fail';
        }
        return 'success';
    }

    /**
     * 根据易支付回调的 type 找到实际启用的通道插件；找不到时记为 epay。
     */
    private function epayGatewayForType(string $type): string
    {
        foreach (self::EPAY_CHANNELS as $code => $meta) {
            if ($this->epayChannelType($code) === $type && $this->plugins->isEnabled('payment', $code)) {
                return $code;
            }
        }
        return 'epay';
    }

    /** 支付宝异步通知。 */
    public function handleAlipayNotify(array $post): string
    {
        $gateway = $this->alipay();
        if (!$gateway->enabled()) {
            return 'fail';
        }
        $number = (string) ($post['out_trade_no'] ?? '');
        $amount = $this->payableAmount($number);
        if (null === $amount) {
            return 'fail';
        }
        if (!$gateway->verifyNotify($post, $amount)) {
            return 'fail';
        }
        $this->settleByNumber($number, 'alipay', $amount, (string) ($post['trade_no'] ?? ''));
        return 'success';
    }

    /** 支付宝二维码轮询：返回是否已支付。 */
    public function checkAlipay(string $number): bool
    {
        $inv = $this->invoiceByNumber($number);
        if ($inv && 'paid' === $inv['status']) {
            return true;
        }
        if (!$inv) {
            $rc = \app\model\Recharge::where('number', $number)->find();
            if ($rc && 'paid' === (string) $rc['status']) {
                return true;
            }
        }
        $gateway = $this->alipay();
        if (!$gateway->enabled()) {
            return false;
        }
        // 同一单号 5 秒内只向上游查询一次，避免轮询或公开回调被用来刷支付宝接口。
        $throttleKey = 'alipay_query_' . md5($number);
        if (\think\facade\Cache::get($throttleKey)) {
            return false;
        }
        \think\facade\Cache::set($throttleKey, 1, 5);
        $res = $gateway->query($number);
        if (!empty($res['paid'])) {
            $amount = $this->payableAmount($number);
            if (null !== $amount) {
                $this->settleByNumber($number, 'alipay', $amount, (string) $res['trade_no']);
            }
            return true;
        }
        return false;
    }

    /** 单号对应的应付金额（账单或充值）。 */
    public function payableAmount(string $number): ?float
    {
        $inv = $this->invoiceByNumber($number);
        if ($inv) {
            return (float) $inv['total'];
        }
        $rc = \app\model\Recharge::where('number', $number)->find();
        return $rc ? (float) $rc['amount'] : null;
    }

    public function payableExists(string $number): bool
    {
        return null !== $this->payableAmount($number);
    }
}
