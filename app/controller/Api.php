<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\model\Invoice;
use app\model\Product;
use app\model\Service;
use app\model\Supplier;
use app\model\User;
use app\service\BillingService;
use app\service\CartService;
use app\service\MofangService;
use app\service\ProductSyncService;
use app\service\ProvisioningService;
use app\service\RealnameService;
use think\Response;

class Api extends BaseController
{
    private function input(): array
    {
        $data = $this->request->post();
        if (empty($data)) {
            $json = json_decode((string) $this->request->getContent(), true);
            if (is_array($json)) {
                $data = $json;
            }
        }
        return $data;
    }

    private function csrf(): ?Response
    {
        return $this->auth->verifyCsrf() ? null : json(['message' => '安全校验失败,请刷新页面重试'], 419);
    }

    /**
     * 通用限流：超限时返回 429。
     */
    private function throttle(string $bucket, int $max, int $window, string $message = '操作过于频繁，请稍后再试。'): ?Response
    {
        $limiter = app(\app\service\RateLimiter::class);
        $hit = $limiter->hit($bucket, $max, $window);
        if (!$hit['allowed']) {
            return json([
                'message' => $message . '请 ' . $limiter->retryText($hit['retry']) . '后再试。',
            ], 429);
        }
        return null;
    }

    /**
     * 隐藏上游/内部错误细节，避免通过接口泄露供应商、地址与令牌信息。
     */
    private function friendlyMessage(string $message): string
    {
        $message = trim($message);
        if ('' === $message) {
            return '操作失败，请稍后重试。';
        }
        $blocked = ['上游', '供应商', 'upstream', 'supplier', 'curl', 'timeout', 'timed out', '连接超时', '无法连接', 'jwt', 'token', '魔方', '主机 ID', '主机ID', 'http://', 'https://'];
        foreach ($blocked as $needle) {
            if (false !== stripos($message, $needle)) {
                return '操作暂时无法完成，请稍后重试或提交工单联系客服。';
            }
        }
        return $message;
    }

    private function run(callable $fn): Response
    {
        try {
            return $fn();
        } catch (\RuntimeException $e) {
            return json(['message' => $this->friendlyMessage($e->getMessage())], 400);
        } catch (\Throwable $e) {
            $debug = (bool) config('fubi.debug');
            return json(['message' => '服务器错误:' . ($debug ? $e->getMessage() : '请稍后重试')], 500);
        }
    }

    public function authLogin(): Response
    {
        return $this->run(function () {
            $in      = $this->input();
            $limiter = app(\app\service\RateLimiter::class);
            $name    = mb_strtolower(trim((string) ($in['email'] ?? '')));
            $isPhone = \app\service\SmsService::isValidPhone( \app\service\SmsService::normalizePhone( $name ) );
            if ( $isPhone && '1' !== setting( 'phone_login_enabled', '0' ) ) {
                return json(['message' => '手机号登录暂未开放。'], 400);
            }
            if ( ! $isPhone && '1' !== setting( 'email_login_enabled', '1' ) ) {
                return json(['message' => '邮箱登录暂未开放。'], 400);
            }
            $ipHit   = $limiter->hit('api-login:ip:' . $this->request->ip(), 20, 600);
            $userHit = $limiter->hit('api-login:user:' . $name, 10, 600);
            if (!$ipHit['allowed'] || !$userHit['allowed']) {
                return json([
                    'message' => '登录尝试次数过多，请 ' . $limiter->retryText(max($ipHit['retry'], $userHit['retry'])) . '后再试。',
                ], 429);
            }
            $user = $this->auth->loginByPassword((string) ($in['email'] ?? ''), (string) ($in['password'] ?? ''));
            $limiter->clear('api-login:user:' . $name);
            $this->auth->loginSession($user);
            return json([
                'user' => [
                    'id'           => (int) $user['id'],
                    'email'        => $user['email'],
                    'phone'        => (string) ($user['phone'] ?? ''),
                    'display_name' => $user['display_name'],
                ],
                'balance' => balance((int) $user['id']),
                'csrf'    => csrf_token(),
            ]);
        });
    }

    public function authEmailCode(): Response
    {
        return $this->run(function () {
            if ($guard = $this->csrf()) {
                return $guard;
            }
            $in      = $this->input();
            $purpose = (string) ($in['purpose'] ?? 'register');
            if ( 'login' === $purpose && '1' !== setting( 'email_login_enabled', '1' ) ) {
                return json(['message' => '邮箱登录暂未开放。'], 400);
            }
            if ( 'register' === $purpose && '1' !== setting( 'email_register_enabled', '1' ) ) {
                return json(['message' => '邮箱注册暂未开放。'], 400);
            }
            $res = app(\app\service\MailService::class)->sendEmailCode(
                (string) ($in['email'] ?? ''),
                $purpose
            );
            if (!$res['ok']) {
                return json(['message' => $res['message']], 400);
            }
            return json([
                'ok'         => true,
                'message'    => $res['message'],
                'cooldown'   => $res['cooldown'] ?? 60,
                'debug_code' => $res['debug_code'] ?? null,
            ]);
        });
    }

    /**
     * 发送短信验证码。
     */
    public function authSmsCode(): Response
    {
        return $this->run(function () {
            if ($guard = $this->csrf()) {
                return $guard;
            }
            $in      = $this->input();
            $purpose = (string) ($in['purpose'] ?? 'register');
            if ( 'login' === $purpose && '1' !== setting( 'phone_login_enabled', '0' ) ) {
                return json(['message' => '手机号登录暂未开放。'], 400);
            }
            if ( 'register' === $purpose && '1' !== setting( 'phone_register_enabled', '0' ) ) {
                return json(['message' => '手机号注册暂未开放。'], 400);
            }
            $res = app(\app\service\SmsService::class)->sendCode(
                (string) ($in['phone'] ?? ''),
                $purpose
            );
            if (!$res['ok']) {
                return json(['message' => $res['message']], 400);
            }
            return json([
                'ok'         => true,
                'message'    => $res['message'],
                'cooldown'   => $res['cooldown'] ?? 60,
                'debug_code' => $res['debug_code'] ?? null,
            ]);
        });
    }

    /**
     * 手机号 + 短信验证码登录。
     */
    public function authLoginPhone(): Response
    {
        return $this->run(function () {
            if ( '1' !== setting( 'phone_login_enabled', '0' ) ) {
                return json(['message' => '手机号登录暂未开放。'], 400);
            }
            $in      = $this->input();
            $limiter = app(\app\service\RateLimiter::class);
            $hit     = $limiter->hit('api-login-phone:ip:' . $this->request->ip(), 10, 600);
            if (!$hit['allowed']) {
                return json(['message' => '尝试过于频繁，请 ' . $limiter->retryText($hit['retry']) . '后再试。'], 429);
            }
            $user = $this->auth->loginByPhoneCode(
                (string) ($in['phone'] ?? ''),
                (string) ($in['code'] ?? ($in['phone_code'] ?? ''))
            );
            $this->auth->loginSession($user);
            return json([
                'user' => [
                    'id'           => (int) $user['id'],
                    'email'        => $user['email'],
                    'phone'        => (string) ($user['phone'] ?? ''),
                    'display_name' => $user['display_name'],
                ],
                'balance' => balance((int) $user['id']),
                'csrf'    => csrf_token(),
            ]);
        });
    }

    /**
     * 手机号注册。
     */
    public function authRegisterPhone(): Response
    {
        return $this->run(function () {
            if ( '1' !== setting( 'phone_register_enabled', '0' ) ) {
                return json(['message' => '手机号注册暂未开放。'], 400);
            }
            $in         = $this->input();
            $referrerId = app(\app\service\ReferralService::class)->resolveId((string) ($in['ref'] ?? ''));
            $res = $this->auth->registerByPhone(
                (string) ($in['phone'] ?? ''),
                (string) ($in['code'] ?? ($in['phone_code'] ?? '')),
                (string) ($in['password'] ?? ''),
                (string) ($in['password2'] ?? ($in['password'] ?? '')),
                !empty($in['agree']),
                (string) ($in['email'] ?? ''),
                $referrerId
            );
            if (!$res['ok']) {
                return json(['message' => $res['error']], 400);
            }
            $this->auth->loginSession($res['user']);
            return json(['user' => $res['user'], 'balance' => '0.00', 'csrf' => csrf_token()]);
        });
    }

    public function authRegister(): Response
    {
        return $this->run(function () {
            if ( '1' !== setting( 'email_register_enabled', '1' ) ) {
                return json(['message' => '邮箱注册暂未开放。'], 400);
            }
            $in         = $this->input();
            $referrerId = app(\app\service\ReferralService::class)->resolveId((string) ($in['ref'] ?? ''));
            $res = $this->auth->register(
                (string) ($in['email'] ?? ''),
                (string) ($in['password'] ?? ''),
                (string) ($in['password2'] ?? ($in['password'] ?? '')),
                !empty($in['agree']),
                (string) ($in['email_code'] ?? ''),
                $referrerId
            );
            if (!$res['ok']) {
                return json(['message' => $res['error']], 400);
            }
            $this->auth->loginSession($res['user']);
            return json(['user' => $res['user'], 'balance' => '0.00', 'csrf' => csrf_token()]);
        });
    }

    public function authLogout(): Response
    {
        $this->auth->logout();
        return json(['ok' => true]);
    }

    public function me(): Response
    {
        $u = $this->auth->user();
        if (!$u) {
            return json(['user' => null]);
        }
        return json([
            'user' => [
                'id'           => (int) $u['id'],
                'email'        => $u['email'],
                'phone'        => (string) ($u['phone'] ?? ''),
                'display_name' => $u['display_name'],
                'role'         => $u['role'],
            ],
            'balance' => balance((int) $u['id']),
            'csrf'    => csrf_token(),
        ]);
    }

    public function products(): Response
    {
        $rows = Product::where('enabled', 1)
            ->field('id,name,cat,flag,label,badge,badge_type,description,price,unit,specs')
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();
        $uid = (int) ($this->auth->user()['id'] ?? 0);
        if ($uid > 0) {
            $rows = app(\app\service\ResellerService::class)->applyCatalog($uid, $rows);
        }
        return json(['list' => $rows, 'cats' => product_cats()]);
    }

    public function product(int $id): Response
    {
        $row = Product::where('id', $id)->where('enabled', 1)->find();
        if (!$row) {
            return json(['message' => '商品不存在'], 404);
        }
        $product = $row->toArray();
        // 公开接口不返回成本、上游商品与代理价快照。
        foreach ([
            'cost', 'upstream_price', 'upstream_id', 'supplier_id', 'purchase_options',
            'raw', 'description_html', 'price_locked', 'markup_type', 'markup_value',
        ] as $secret) {
            unset($product[$secret]);
        }
        $uid = (int) ($this->auth->user()['id'] ?? 0);
        if ($uid > 0) {
            $product = app(\app\service\ResellerService::class)->applyProduct($uid, $product);
        }
        return json(['product' => $product, 'cycles' => cycles()]);
    }

    public function productOptions(int $id): Response
    {
        if ($limit = $this->throttle('api-options:ip:' . $this->request->ip(), 60, 60, '请求过于频繁。')) {
            return $limit;
        }
        $row = Product::where('id', $id)->where('enabled', 1)->find();
        if (!$row) {
            return json(['message' => '商品不存在'], 404);
        }
        try {
            $options = app(ProductSyncService::class)->purchaseOptions($id);
        } catch (\Throwable $e) {
            $options = [];
        }
        $uid = (int) ($this->auth->user()['id'] ?? 0);
        if ($uid > 0 && !empty($options['cycles']) && is_array($options['cycles'])) {
            $options['cycles'] = app(\app\service\ResellerService::class)->applyCycles($uid, $id, $options['cycles']);
        }
        // 购买选项里含上游子项定价，公开接口只保留展示字段。
        if (isset($options['options']) && is_array($options['options'])) {
            foreach ($options['options'] as &$option) {
                if (!is_array($option)) {
                    continue;
                }
                unset($option['per_unit']);
                if (!empty($option['subs']) && is_array($option['subs'])) {
                    foreach ($option['subs'] as &$sub) {
                        if (is_array($sub)) {
                            unset($sub['pricing']);
                        }
                    }
                    unset($sub);
                }
            }
            unset($option);
        }
        return json(['product_id' => $id, 'options' => $options]);
    }

    public function productQuote(int $id): Response
    {
        if ($limit = $this->throttle('api-quote:ip:' . $this->request->ip(), 60, 60, '报价请求过于频繁。')) {
            return $limit;
        }
        $row = Product::where('id', $id)->where('enabled', 1)->find();
        if (!$row) {
            return json(['message' => '商品不存在'], 404);
        }
        $in = $this->input();
        $configOptions = [];
        foreach ((array) ($in['config_options'] ?? []) as $key => $value) {
            if (is_scalar($value) && '' !== (string) $value) {
                $configOptions[(string) $key] = (string) $value;
            }
        }
        $customFields = [];
        foreach ((array) ($in['custom_fields'] ?? []) as $key => $value) {
            if (is_scalar($value) && '' !== (string) $value) {
                $customFields[(string) $key] = (string) $value;
            }
        }
        $qty = max(1, min(20, (int) ($in['qty'] ?? 1)));
        $quote = app(ProductSyncService::class)->quote(
            $id,
            (string) ($in['cycle'] ?? ''),
            $configOptions,
            $customFields,
            trim((string) ($in['host'] ?? '')),
            (string) ($in['password'] ?? ''),
            $qty
        );
        $uid = (int) ($this->auth->user()['id'] ?? 0);
        if ($uid > 0 && !empty($quote['ok'])) {
            $quote = app(\app\service\ResellerService::class)->applyQuote(
                $uid,
                $id,
                (string) ($quote['cycle'] ?? ($in['cycle'] ?? 'monthly')),
                $qty,
                $quote
            );
        }
        return json($quote);
    }

    public function cartIndex(): Response
    {
        return $this->run(function () {
            $cart = app(CartService::class);
            $rows = array_values($cart->all());
            foreach ($rows as &$row) {
                $row['total'] = number_format((float) $row['unit_total'] * max(1, (int) $row['qty']), 2, '.', '');
            }
            unset($row);
            return json(['list' => $rows, 'count' => $cart->count(), 'total' => $cart->total()]);
        });
    }

    public function cartCount(): Response
    {
        return json(['count' => app(CartService::class)->count()]);
    }

    public function cartAdd(): Response
    {
        return $this->run(function () {
            if ($guard = $this->csrf()) {
                return $guard;
            }
            $u   = $this->auth->user();
            $in  = $this->input();
            $pid = (int) ($in['product_id'] ?? 0);
            $row = Product::where('id', $pid)->where('enabled', 1)->find();
            if (!$row) {
                return json(['message' => '商品不存在'], 400);
            }
            if ((int) $row['stock'] === 0) {
                return json(['message' => '该商品已售罄'], 400);
            }
            if ((int) $row['supplier_id'] > 0) {
                $purchase = json_decode((string) ($row['purchase_options'] ?? ''), true);
                if (is_array($purchase) && '1' === (string) ($purchase['host']['show'] ?? '0') && '' === trim((string) ($in['host'] ?? ''))) {
                    return json(['message' => '请填写主机名'], 400);
                }
            }

            $cycle = (string) ($in['cycle'] ?? $row['upstream_cycle'] ?: 'monthly');
            $qty   = max(1, min(20, (int) ($in['qty'] ?? 1)));
            $configOptions = [];
            foreach ((array) ($in['config_options'] ?? []) as $k => $v) {
                if (is_scalar($v) && '' !== (string) $v) {
                    $configOptions[(string) $k] = (string) $v;
                }
            }
            $customFields = [];
            foreach ((array) ($in['custom_fields'] ?? []) as $k => $v) {
                if (is_scalar($v) && '' !== (string) $v) {
                    $customFields[(string) $k] = (string) $v;
                }
            }
            $host     = trim((string) ($in['host'] ?? ''));
            $password = (string) ($in['password'] ?? '');

            // 按商品声明的范围收敛配置值，避免把越界值写进购物车。
            $configOptions = app(ProductSyncService::class)->normalizeConfig($pid, $configOptions);

            $quote = app(ProductSyncService::class)->quote($pid, $cycle, $configOptions, $customFields, $host, $password, $qty);
            if (empty($quote['ok'])) {
                return json(['message' => '暂时无法获取价格，请稍后再试'], 400);
            }
            $quote = app(\app\service\ResellerService::class)->applyQuote(
                (int) $u['id'],
                $pid,
                (string) ($quote['cycle'] ?? $cycle),
                $qty,
                $quote
            );

            $cart = app(CartService::class);
            $cart->add([
                'product_id'     => $pid,
                'name'           => (string) $row['name'],
                'cycle'          => (string) $quote['cycle'],
                'months'         => (int) $quote['months'],
                'qty'            => $qty,
                'price'          => (string) $quote['local_monthly'],
                'unit_total'     => (string) $quote['local_unit_total'],
                'config_options' => $configOptions,
                'config_summary' => app(ProductSyncService::class)->describeConfig($pid, $configOptions),
                'custom_fields'  => $customFields,
                'host'           => $host,
                'password'       => $password,
                'source'         => (string) $quote['source'],
            ]);

            return json([
                'ok'    => true,
                'count' => $cart->count(),
                'total' => $cart->total(),
            ]);
        });
    }

    public function cartQty(): Response
    {
        return $this->run(function () {
            if ($guard = $this->csrf()) {
                return $guard;
            }
            $in  = $this->input();
            $cart = app(CartService::class);
            $cart->updateQty((string) ($in['key'] ?? ''), (int) ($in['qty'] ?? 1));
            return json(['ok' => true, 'count' => $cart->count(), 'total' => $cart->total()]);
        });
    }

    public function cartRemove(): Response
    {
        return $this->run(function () {
            if ($guard = $this->csrf()) {
                return $guard;
            }
            $in   = $this->input();
            $cart = app(CartService::class);
            $cart->remove((string) ($in['key'] ?? ''));
            return json(['ok' => true, 'count' => $cart->count(), 'total' => $cart->total()]);
        });
    }

    public function cartCheckout(): Response
    {
        return $this->run(function () {
            if ($guard = $this->csrf()) {
                return $guard;
            }
            $in   = $this->input();
            $u    = $this->auth->user();
            if ($limit = $this->throttle('order:uid:' . (int) $u['id'], 10, 3600, '下单过于频繁。')) {
                return $limit;
            }
            $cart = app(CartService::class);
            $items = $cart->toOrderItems();
            if (!$items) {
                return json(['message' => '购物车是空的'], 400);
            }
            if ('approved' !== app(RealnameService::class)->status((int) $u['id'])) {
                return json(['message' => '请先完成实名认证后再结算。'], 403);
            }
            $order = app(BillingService::class)->createOrder((int) $u['id'], $items, [
                'type'        => 'new',
                'coupon_code' => (string) ($in['coupon_code'] ?? ''),
            ]);
            // 购物车在支付成功后再清空，关闭支付弹窗不会丢失商品。
            return json($order);
        });
    }

    public function couponValidate(): Response
    {
        return $this->run(function () {
            if ($guard = $this->csrf()) {
                return $guard;
            }
            $in   = $this->input();
            $u    = $this->auth->user();
            if ($limit = $this->throttle('coupon-try:uid:' . (int) $u['id'], 20, 600, '优惠码尝试过于频繁。')) {
                return $limit;
            }
            $cart = app(CartService::class);
            $items = $cart->toOrderItems();
            if (!$items) {
                return json(['ok' => false, 'message' => '购物车是空的'], 400);
            }
            $total = 0.0;
            $productIds = [];
            $cycles = [];
            foreach ($items as $item) {
                $total += (float) ($item['amount'] ?? 0);
                $pid = (int) ($item['product_id'] ?? 0);
                if ($pid > 0) {
                    $productIds[] = $pid;
                }
                $cycle = (string) ($item['cycle'] ?? '');
                if ('' !== $cycle) {
                    $cycles[] = $cycle;
                }
            }
            $cycles = array_values(array_unique($cycles));
            $res = app(\app\service\CouponService::class)->validate(
                (string) ($in['coupon_code'] ?? ''),
                (int) $u['id'],
                $total,
                $productIds,
                false,
                $cycles
            );
            if (empty($res['ok'])) {
                return json(['ok' => false, 'message' => (string) ($res['message'] ?? '优惠码不可用')], 400);
            }
            return json([
                'ok'       => true,
                'code'     => (string) $res['coupon']['code'],
                'discount' => (float) $res['discount'],
                'total'    => (float) $res['total'],
                'message'  => '优惠码已应用',
            ]);
        });
    }

    public function cartClear(): Response
    {
        return $this->run(function () {
            if ($guard = $this->csrf()) {
                return $guard;
            }
            app(CartService::class)->clear();
            return json(['ok' => true]);
        });
    }

    public function orderCreate(): Response
    {
        return $this->run(function () {
            if ($guard = $this->csrf()) {
                return $guard;
            }
            $u     = $this->auth->user();
            $in    = $this->input();
            if ($limit = $this->throttle('order:uid:' . (int) $u['id'], 10, 3600, '下单过于频繁。')) {
                return $limit;
            }
            $pid   = (int) ($in['product_id'] ?? 0);
            $cycle = (string) ($in['cycle'] ?? 'monthly');
            $qty   = max(1, min(20, (int) ($in['qty'] ?? 1)));
            $cycle = app(BillingService::class)->normalizeCycle($cycle);
            if (!isset(cycles()[$cycle])) {
                $cycle = 'monthly';
            }
            $row = Product::where('id', $pid)->where('enabled', 1)->find();
            if (!$row) {
                return json(['message' => '商品不存在'], 400);
            }
            if ((int) $row['stock'] === 0) {
                return json(['message' => '该商品已售罄'], 400);
            }
            if ('approved' !== app(RealnameService::class)->status((int) $u['id'])) {
                return json(['message' => '请先完成实名认证后再下单。'], 403);
            }

            $purchase = json_decode((string) ($row['purchase_options'] ?? ''), true);
            $purchase = is_array($purchase) ? $purchase : [];
            $available = is_array($purchase['cycles'] ?? null) ? $purchase['cycles'] : [];
            $selected  = null;
            foreach ($available as $c) {
                if ((string) ($c['billingcycle'] ?? '') === $cycle) {
                    $selected = $c;
                    break;
                }
            }
            if (!$selected && $available) {
                $selected = $available[0];
                $cycle    = (string) ($selected['billingcycle'] ?? $cycle);
            }

            if ($selected) {
                $months     = max(1, (int) ($selected['months'] ?? 1));
                $monthly    = (float) ($selected['local_monthly'] ?? $row['price']);
                $cycleTotal = (float) ($selected['local_total'] ?? 0);
                if ($cycleTotal <= 0) {
                    $cycleTotal = $monthly * $months;
                }
            } else {
                if ((int) $row['supplier_id'] > 0 && '' !== (string) $row['upstream_cycle']) {
                    $upCycle = (string) $row['upstream_cycle'];
                    if (!isset(cycles()[$upCycle])) {
                        return json(['message' => '该商品计费周期暂不支持，请联系客服'], 400);
                    }
                    $cycle = $upCycle;
                }
                if (!isset(cycles()[$cycle])) {
                    $cycle = 'monthly';
                }
                $months     = cycle_months($cycle);
                $monthly    = (float) $row['price'];
                $cycleTotal = (float) ($row['cycle_price'] ?? 0);
                if ($cycleTotal <= 0) {
                    $cycleTotal = $monthly * $months;
                }
            }

            $configOptions = [];
            foreach ((array) ($in['config_options'] ?? []) as $key => $value) {
                if (is_scalar($value) && '' !== (string) $value) {
                    $configOptions[(string) $key] = (string) $value;
                }
            }
            $customFields = [];
            foreach ((array) ($in['custom_fields'] ?? []) as $key => $value) {
                if (is_scalar($value) && '' !== (string) $value) {
                    $customFields[(string) $key] = (string) $value;
                }
            }
            $host     = trim((string) ($in['host'] ?? ''));
            $password = (string) ($in['password'] ?? '');
            $configOptions = app(ProductSyncService::class)->normalizeConfig($pid, $configOptions);
            $hostRule = is_array($purchase['host'] ?? null) ? $purchase['host'] : [];
            if ('1' === (string) ($hostRule['show'] ?? '0') && '' === $host) {
                return json(['message' => '请填写主机名'], 400);
            }
            if (!empty($purchase['password']) && '' === $password) {
                return json(['message' => '请填写主机密码'], 400);
            }

            $quote = app(ProductSyncService::class)->quote($pid, $cycle, $configOptions, $customFields, $host, $password, $qty);
            if (!empty($quote['ok'])) {
                $quote   = app(\app\service\ResellerService::class)->applyQuote((int) $u['id'], $pid, (string) ($quote['cycle'] ?? $cycle), $qty, $quote);
                $cycle   = (string) ($quote['cycle'] ?? $cycle);
                $months  = (int) ($quote['months'] ?? $months);
                $monthly = (float) ($quote['local_monthly'] ?? $monthly);
                $amount  = money((float) ($quote['local_total'] ?? 0));
            } else {
                $amount = money($cycleTotal * $qty);
            }

            return json(app(BillingService::class)->createOrder((int) $u['id'], [[
                'product_id'     => $pid,
                'name'           => $row['name'],
                'cycle'          => $cycle,
                'months'         => $months,
                'qty'            => $qty,
                'price'          => money($monthly),
                'amount'         => $amount,
                'renew_amount'   => $amount,
                'config_options' => $configOptions,
                'custom_fields'  => $customFields,
                'host'           => $host,
                'password'       => $password,
            ]], ['type' => 'new']));
        });
    }

    public function invoicePay(int $id): Response
    {
        return $this->run(function () use ($id) {
            if ($guard = $this->csrf()) {
                return $guard;
            }
            $u   = $this->auth->user();
            $inv = app(BillingService::class)->getInvoice($id);
            if (!$inv || (int) $inv['user_id'] !== (int) $u['id']) {
                return json(['message' => '账单不存在'], 404);
            }
            $gateway = (string) ($this->input()['gateway'] ?? 'balance');
            if ('balance' !== $gateway) {
                return json(['message' => '该支付方式暂未开放,请联系客服线下支付。'], 400);
            }
            return json(app(BillingService::class)->payInvoice($id, $gateway));
        });
    }

    public function invoices(): Response
    {
        return json(['list' => app(BillingService::class)->userInvoices((int) $this->auth->user()['id'])]);
    }

    public function orders(): Response
    {
        return json(['list' => app(BillingService::class)->userOrders((int) $this->auth->user()['id'])]);
    }

    public function services(): Response
    {
        return json(['list' => app(BillingService::class)->userServices((int) $this->auth->user()['id'])]);
    }

    public function serviceRenew(int $id): Response
    {
        return $this->run(function () use ($id) {
            if ($guard = $this->csrf()) {
                return $guard;
            }
            $in = $this->input();
            return json(app(BillingService::class)->createRenewal($id, (string) ($in['cycle'] ?? ''), (int) $this->auth->user()['id']));
        });
    }

    public function balance(): Response
    {
        return json(['balance' => balance((int) $this->auth->user()['id'])]);
    }

    public function adminSuppliers(): Response
    {
        return json(['list' => Supplier::field('id,name,type,api,login_url,api_user,currency,rate,price_basis,enabled,auto_provision,sync_groups,markup_type,markup_value,renew_markup_type,renew_markup_value,last_sync_at,remark')->order('id', 'asc')->select()->toArray()]);
    }

    public function adminProducts(): Response
    {
        return json(['list' => Product::order('sort', 'asc')->order('id', 'asc')->select()->toArray()]);
    }

    public function adminOrders(): Response
    {
        return json(['list' => \app\model\Order::order('id', 'desc')->limit(200)->select()->toArray()]);
    }

    public function adminInvoices(): Response
    {
        return json(['list' => Invoice::order('id', 'desc')->limit(200)->select()->toArray()]);
    }

    public function adminServices(): Response
    {
        return json(['list' => Service::order('id', 'desc')->limit(500)->select()->toArray()]);
    }

    public function adminSyncProducts(): Response
    {
        return $this->run(function () {
            $in  = $this->input();
            $sup = Supplier::find((int) ($in['supplier_id'] ?? 0));
            if (!$sup) {
                return json(['message' => '供应商不存在'], 400);
            }
            $options = [];
            foreach (['groups_only', 'products_only', 'disable_missing'] as $key) {
                if (!empty($in[$key])) {
                    $options[$key] = true;
                }
            }
            if (!empty($in['limit'])) {
                $options['limit'] = (int) $in['limit'];
            }
            return json(app(ProvisioningService::class)->syncProducts($sup->toArray(), $options));
        });
    }

    public function adminSupplierTest(int $id): Response
    {
        return $this->run(function () use ($id) {
            $sup = Supplier::find($id);
            if (!$sup) {
                return json(['message' => '供应商不存在'], 404);
            }
            return json((new MofangService($sup->toArray()))->test());
        });
    }

    public function adminSupplierGroups(int $id): Response
    {
        return $this->run(function () use ($id) {
            $sup = Supplier::find($id);
            if (!$sup) {
                return json(['message' => '供应商不存在'], 404);
            }
            return json(['list' => app(ProductSyncService::class)->groupsWithCounts($id)]);
        });
    }

    public function adminProductUpdate(int $id): Response
    {
        return $this->run(function () use ($id) {
            $in   = $this->input();
            $data = [];
            foreach (['name', 'cat', 'unit', 'specs', 'description', 'markup_type', 'renew_markup_type', 'price_basis'] as $key) {
                if (array_key_exists($key, $in)) {
                    $data[$key] = (string) $in[$key];
                }
            }
            foreach (['enabled', 'sort', 'group_id'] as $key) {
                if (array_key_exists($key, $in)) {
                    $data[$key] = (int) $in[$key];
                }
            }
            foreach (['price', 'markup_value', 'renew_markup_value'] as $key) {
                if (array_key_exists($key, $in) && '' !== (string) $in[$key]) {
                    $data[$key] = (float) $in[$key];
                }
            }
            return json(['product' => app(ProductSyncService::class)->updateProduct($id, $data)]);
        });
    }

    public function adminUpstreamHosts(): Response
    {
        return $this->run(function () {
            $sup = Supplier::find((int) $this->request->get('supplier_id', 0));
            if (!$sup) {
                return json(['message' => '供应商不存在'], 400);
            }
            $client = new MofangService($sup->toArray());
            $all    = [];
            $page   = 1;
            do {
                $r    = $client->hosts($page, 50);
                $all  = array_merge($all, $r['list']);
                $max  = (int) $r['max_page'];
                $page++;
            } while ($page <= $max && $page <= 10);
            return json(['list' => $all, 'sum' => count($all)]);
        });
    }

    public function adminImportHost(): Response
    {
        return $this->run(function () {
            $in   = $this->input();
            $sup  = Supplier::find((int) ($in['supplier_id'] ?? 0));
            $host = $in['host'] ?? [];
            $uid  = (int) ($in['user_id'] ?? 0);
            if (!$sup || !is_array($host) || !$uid) {
                return json(['message' => '参数不完整'], 400);
            }
            return json(app(ProvisioningService::class)->importHost($sup->toArray(), $host, $uid));
        });
    }

    public function adminServiceAction(int $id, string $action): Response
    {
        return $this->run(function () use ($id, $action) {
            $svc = Service::find($id);
            if (!$svc) {
                return json(['message' => '服务不存在'], 404);
            }
            if ('activate' === $action) {
                Service::where('id', $id)->update(['status' => 'active', 'notes' => '']);
            } elseif ('provision' === $action) {
                app(ProvisioningService::class)->provision($id);
            } else {
                $sup = Supplier::find((int) $svc['supplier_id']);
                if ($sup) {
                    try {
                        app(ProvisioningService::class)->action($sup->toArray(), $svc->toArray(), $action);
                    } catch (\Throwable $e) {
                        Service::where('id', $id)->update(['notes' => $action . ' 失败:' . $e->getMessage()]);
                    }
                }
                $map = ['suspend' => 'suspended', 'unsuspend' => 'active', 'terminate' => 'terminated'];
                if (!isset($map[$action])) {
                    return json(['message' => '不支持的服务操作'], 400);
                }
                Service::where('id', $id)->update(['status' => $map[$action]]);
            }
            return json(['ok' => true, 'service' => Service::find($id)]);
        });
    }

    public function adminInvoiceConfirm(int $id): Response
    {
        return $this->run(function () use ($id) {
            return json(app(BillingService::class)->payInvoice($id, 'offline'));
        });
    }

    public function adminUserCredit(int $id): Response
    {
        return $this->run(function () use ($id) {
            $in     = $this->input();
            $amount = round((float) ($in['amount'] ?? 0), 2);
            $reason = trim((string) ($in['description'] ?? '后台充值'));
            if (0.0 === $amount || abs($amount) > 100000) {
                return json(['message' => '调整金额需在 -100000 到 100000 之间且不能为 0'], 400);
            }
            if ('' === $reason) {
                $reason = '后台充值';
            }
            if (!app(BillingService::class)->addCredit($id, $amount, 'recharge', mb_substr($reason, 0, 120))) {
                return json(['message' => '充值失败'], 400);
            }
            try {
                \think\facade\Db::name('staff_logs')->insert([
                    'staff_id'    => 0,
                    'action'      => 'api.admin_token.credit',
                    'target_type' => 'user',
                    'target_id'   => $id,
                    'detail'      => ($amount > 0 ? '+' : '') . number_format($amount, 2, '.', '') . ' ' . $reason,
                    'ip'          => (string) $this->request->ip(),
                    'created_at'  => date('Y-m-d H:i:s'),
                ]);
            } catch (\Throwable $e) {
                // 审计失败不阻断。
            }
            return json(['ok' => true, 'balance' => balance($id)]);
        });
    }

    public function adminNotFound(): Response
    {
        return json(['message' => '后台接口不存在'], 404);
    }

    public function notFound(): Response
    {
        return json(['message' => '接口不存在'], 404);
    }
}
