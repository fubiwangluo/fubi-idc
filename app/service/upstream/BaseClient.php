<?php
declare(strict_types=1);

namespace app\service\upstream;

use think\facade\Cache;

/**
 * 智简魔方系列上游接口基础客户端。
 *
 * 负责鉴权、HTTP 请求、错误归一化。子类只描述各自接口差异。
 */
abstract class BaseClient
{
    protected string $base;
    protected string $user;
    protected string $key;
    protected string $kind;
    protected string $currency;
    protected float $rate;
    protected string $priceBasis;
    protected array $supplier;

    public function __construct(array $supplier)
    {
        $this->supplier   = $supplier;
        $this->base       = rtrim((string) ($supplier['api'] ?? ''), '/');
        $this->user       = (string) ($supplier['api_user'] ?? '');
        $this->key        = (string) ($supplier['api_key'] ?? '');
        $this->currency   = (string) ($supplier['currency'] ?? 'CNY') ?: 'CNY';
        $this->rate       = (float) ($supplier['rate'] ?? 1);
        if ($this->rate <= 0) {
            $this->rate = 1.0;
        }
        $this->priceBasis = (string) ($supplier['price_basis'] ?? 'agent') ?: 'agent';
    }

    abstract public function kind(): string;

    public function isConfigured(): bool
    {
        return '' !== $this->base && '' !== $this->user && '' !== $this->key;
    }

    /**
     * 上游 HTTPS 证书校验。默认开启；自签名上游可通过
     * UPSTREAM_VERIFY_TLS=0 关闭（不建议）。
     */
    public static function verifyTls(): bool
    {
        $flag = env('UPSTREAM_VERIFY_TLS', '1');
        return !in_array(strtolower((string) $flag), ['0', 'false', 'off', 'no'], true);
    }

    protected function cacheKey(): string
    {
        return 'upstream_jwt_' . md5($this->base . '|' . $this->user . '|' . $this->kind());
    }

    protected function authPath(): string
    {
        return 'api/v1/auth';
    }

    /**
     * 登录并返回 JWT。
     *
     * 上游令牌有效期 2 小时（JWT exp）。为避免请求正好落在过期边界上，
     * 缓存到期前 10 分钟就主动重新登录；取不到 exp 时按 110 分钟缓存。
     */
    public function auth(bool $force = false): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('供应商缺少站点地址 / API 账号 / API 密钥');
        }
        if (!$force) {
            $cached   = (string) Cache::get($this->cacheKey(), '');
            $expireAt = (int) Cache::get($this->cacheKey() . '_exp', 0);
            if ('' !== $cached && $expireAt > time() + 600) {
                return $cached;
            }
        }
        $res = $this->send('POST', $this->authPath(), [
            'username' => $this->user,
            'password' => $this->key,
        ], false);
        $jwt = (string) ($res['data']['jwt'] ?? ($res['raw']['jwt'] ?? ($res['data']['token'] ?? '')));
        if ('' === $jwt) {
            $msg = (string) ($res['msg'] ?? '上游未返回授权令牌');
            throw new \RuntimeException('上游鉴权失败:' . $msg);
        }
        $expireAt = $this->jwtExpireAt($jwt);
        if ($expireAt <= 0) {
            $expireAt = time() + 110 * 60;
        }
        Cache::set($this->cacheKey(), $jwt, max(60, $expireAt - time()));
        Cache::set($this->cacheKey() . '_exp', $expireAt, max(60, $expireAt - time()));
        return $jwt;
    }

    /**
     * 解析 JWT 的过期时间；非 JWT 或解析失败返回 0。
     */
    protected function jwtExpireAt(string $token): int
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return 0;
        }
        $payload = base64_decode(strtr($parts[1], '-_', '+/'), true);
        if (false === $payload) {
            return 0;
        }
        $claims = json_decode($payload, true);
        return is_array($claims) ? (int) ($claims['exp'] ?? 0) : 0;
    }

    public function forgetAuth(): void
    {
        Cache::delete($this->cacheKey());
        Cache::delete($this->cacheKey() . '_exp');
    }

    /**
     * 已鉴权请求。
     *
     * @return array{ok:bool,status:int,msg:string,data:array,raw:array,http:int}
     */
    public function call(string $method, string $path, array $body = []): array
    {
        return $this->send($method, $path, $body, true);
    }

    /**
     * @return array{ok:bool,status:int,msg:string,data:array,raw:array,http:int}
     */
    protected function send(string $method, string $path, array $body = [], bool $withAuth = true): array
    {
        $method = strtoupper($method);
        $url    = $this->base . '/' . ltrim($path, '/');
        $jwt    = $withAuth ? $this->auth() : '';
        $query  = '';
        // GET / DELETE 的参数放查询串，兼容不解析 DELETE body 的上游。
        if (in_array($method, ['GET', 'DELETE'], true) && $body) {
            $query = (false === strpos($url, '?') ? '?' : '&') . http_build_query($body);
            if ('DELETE' === $method) {
                $body = [];
            }
        }

        $ch = curl_init($url . $query);
        $headers = ['Accept: application/json'];
        if ('' !== $jwt) {
            $headers[] = 'Authorization: Bearer ' . $jwt;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 35,
            CURLOPT_SSL_VERIFYPEER => self::verifyTls(),
            CURLOPT_SSL_VERIFYHOST => self::verifyTls() ? 2 : 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; FubiIDC/2.0)',
        ]);
        if ('GET' !== $method) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($body));
        }
        $content = curl_exec($ch);
        $error   = curl_error($ch);
        $http    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (false === $content) {
            return $this->result(0, '无法连接上游(' . $url . '):' . $error, [], [], $http);
        }

        $raw = json_decode((string) $content, true);
        if (!is_array($raw)) {
            return $this->result(0, '上游返回无法解析的内容(' . $url . ',HTTP ' . $http . ')', [], [], $http);
        }

        // 上游认为令牌失效时（财务常见 status=405「请登陆后再试」），强制重新登录再试一次。
        if ($withAuth && $this->authExpiredResponse($raw)) {
            $this->forgetAuth();
            $jwt = $this->auth(true);
            $headers[array_key_last($headers)] = 'Authorization: Bearer ' . $jwt;
            $ch = curl_init($url . $query);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT        => 35,
                CURLOPT_SSL_VERIFYPEER => self::verifyTls(),
                CURLOPT_SSL_VERIFYHOST => self::verifyTls() ? 2 : 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CUSTOMREQUEST  => $method,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; FubiIDC/2.0)',
            ]);
            if ('GET' !== $method) {
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($body));
            }
            $content = curl_exec($ch);
            $error   = curl_error($ch);
            $http    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (false === $content) {
                return $this->result(0, '无法连接上游(' . $url . '):' . $error, [], [], $http);
            }
            $raw = json_decode((string) $content, true);
            if (!is_array($raw)) {
                return $this->result(0, '上游返回无法解析的内容(' . $url . ',HTTP ' . $http . ')', [], [], $http);
            }
        }

        $status = (int) ($raw['status'] ?? $http);
        $data   = isset($raw['data']) && is_array($raw['data']) ? $raw['data'] : [];
        $msg    = (string) ($raw['msg'] ?? ($raw['message'] ?? ''));

        return $this->result($status, $msg, $data, $raw, $http);
    }

    protected function result(int $status, string $msg, array $data, array $raw, int $http = 0): array
    {
        return [
            'ok'     => 200 === $status,
            'status' => $status,
            'msg'    => $msg,
            'data'   => $data,
            'raw'    => $raw,
            'http'   => $http,
        ];
    }

    /**
     * 上游响应是否表示令牌失效（而不是业务/权限错误）。
     */
    protected function authExpiredResponse(array $raw): bool
    {
        $status = (int) ($raw['status'] ?? 0);
        if (in_array($status, [401, 405], true)) {
            return true;
        }
        if (in_array($status, [200, 1001], true)) {
            return false;
        }
        $msg = (string) ($raw['msg'] ?? ($raw['message'] ?? ''));
        return 1 === preg_match(
            '/请(先)?登[录陆]|未登[录陆]|登录失效|登陆失效|令牌|鉴权失败|授权失败|unauthorized|token\s*(expired|invalid)|expired\s*token/i',
            $msg
        );
    }

    /**
     * 把上游错误转换成异常，供业务层直接抛出。
     */
    protected function must(array $res, string $fallback = '上游请求失败'): array
    {
        if (!$res['ok']) {
            $msg = '' !== $res['msg'] ? $res['msg'] : $fallback;
            throw new \RuntimeException($msg . (0 !== $res['status'] ? ' (状态 ' . $res['status'] . ')' : ''));
        }
        return $res['data'];
    }

    public function priceBasis(): string
    {
        return $this->priceBasis;
    }

    public function rate(): float
    {
        return $this->rate;
    }

    public function currency(): string
    {
        return $this->currency;
    }

    // -----------------------------------------------------------------------
    // 主机资源操作（快照 / 备份 / 安全组）
    //
    // 不同上游开放的接口不同，默认抛出「不支持」，由具体驱动覆写。
    // 列表类方法返回归一化后的行数组；写操作返回 {ok,msg,data}。
    // -----------------------------------------------------------------------

    /**
     * @return array<int,array>
     */
    public function snapshots(array $service): array
    {
        throw new \RuntimeException('当前上游不支持快照功能');
    }

    public function snapshotCreate(array $service, array $data): array
    {
        throw new \RuntimeException('当前上游不支持创建快照');
    }

    public function snapshotRestore(array $service, int $snapshotId): array
    {
        throw new \RuntimeException('当前上游不支持恢复快照');
    }

    public function snapshotDelete(array $service, int $snapshotId): array
    {
        throw new \RuntimeException('当前上游不支持删除快照');
    }

    /**
     * @return array<int,array>
     */
    public function backups(array $service): array
    {
        throw new \RuntimeException('当前上游不支持备份功能');
    }

    public function backupCreate(array $service, array $data): array
    {
        throw new \RuntimeException('当前上游不支持创建备份');
    }

    public function backupRestore(array $service, int $backupId): array
    {
        throw new \RuntimeException('当前上游不支持恢复备份');
    }

    public function backupDelete(array $service, int $backupId): array
    {
        throw new \RuntimeException('当前上游不支持删除备份');
    }

    /**
     * @return array<int,array>
     */
    public function securityGroups(array $service): array
    {
        throw new \RuntimeException('当前上游不支持安全组功能');
    }

    public function securityGroupCreate(array $service, array $data): array
    {
        throw new \RuntimeException('当前上游不支持创建安全组');
    }

    public function securityGroupDelete(array $service, int $groupId): array
    {
        throw new \RuntimeException('当前上游不支持删除安全组');
    }

    /**
     * @return array<int,array>
     */
    public function securityGroupRules(array $service, int $groupId): array
    {
        throw new \RuntimeException('当前上游不支持安全组规则');
    }

    public function securityGroupRuleCreate(array $service, int $groupId, array $data): array
    {
        throw new \RuntimeException('当前上游不支持创建安全组规则');
    }

    public function securityGroupRuleDelete(array $service, int $groupId, int $ruleId): array
    {
        throw new \RuntimeException('当前上游不支持删除安全组规则');
    }

    public function securityGroupAttach(array $service, int $groupId): array
    {
        throw new \RuntimeException('当前上游不支持绑定安全组');
    }

    public function securityGroupDetach(array $service, int $groupId): array
    {
        throw new \RuntimeException('当前上游不支持解绑安全组');
    }

    /**
     * 把上游错误转换成可操作的提示。
     */
    public static function friendlyError(string $msg): string
    {
        $lower = mb_strtolower($msg);
        if (false !== mb_strpos($lower, 'timeout') || false !== mb_strpos($msg, '无法连接上游')) {
            return '上游连接超时，请稍后重试或检查上游站点是否可访问。原始错误：' . $msg;
        }
        // 上游明确拒绝当前 API 凭证：需要去上游后台核对「验证并查看」里的密钥。
        foreach (['验证并查看', '验证失败', '请先验证', '未验证', 'api已关闭', 'api 已关闭', '密钥', '未授权', 'credential', 'verify'] as $needle) {
            if (false !== mb_strpos($lower, mb_strtolower($needle))) {
                return '上游拒绝当前 API 凭证：请登录上游后台 → API 管理，确认 API 状态正常，并点「验证并查看」核对密钥；若上游重置过 API，请把新密钥更新到本系统供应商配置。原始错误：' . $msg;
            }
        }
        // 登录令牌失效：本系统会自动重新登录；仍然失败才需要人工介入。
        foreach (['请登陆', '请登录', '未登录', '登录失效', '登陆失效', '令牌', 'token', '鉴权', '授权', 'unauthorized', '401', '405'] as $needle) {
            if (false !== mb_strpos($lower, mb_strtolower($needle))) {
                return '上游登录令牌失效（系统已尝试自动重新登录）：请回后台点一次「连接测试」刷新；若持续失败，请核对供应商 API 账号/密钥是否被上游重置或关闭。原始错误：' . $msg;
            }
        }
        return $msg;
    }

    /**
     * 生成默认主机名：前缀 + 允许字符集随机串（与 V10 generate_host_name 一致）。
     *
     * @param array<int,string> $allow number / upper / lower / special
     */
    public static function makeHostName(string $prefix, array $allow, int $length = 12): string
    {
        $sets = [
            'number'  => '0123456789',
            'upper'   => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
            'lower'   => 'abcdefghijklmnopqrstuvwxyz',
            'special' => '_-',
        ];
        $pool = '';
        foreach ($allow as $key) {
            $pool .= $sets[strtolower(trim((string) $key))] ?? '';
        }
        if ('' === $pool) {
            $pool = $sets['number'];
        }
        $length = max(1, min(50, $length));
        $out    = '';
        $max    = strlen($pool) - 1;
        for ($i = 0; $i < $length; $i++) {
            $out .= $pool[random_int(0, $max)];
        }
        return ('' !== $prefix ? $prefix : 'ser') . $out;
    }

    /**
     * 把上游 host 规则统一成 {show,prefix,allow,length,host}。
     */
    protected function normalizeHostRule(array $host): array
    {
        if (!$host) {
            return ['show' => '0', 'prefix' => '', 'allow' => ['number'], 'length' => 12, 'host' => ''];
        }
        $rule  = (array) ($host['rule'] ?? []);
        $allow = [];
        if (!empty($rule['upper'])) {
            $allow[] = 'upper';
        }
        if (!empty($rule['lower'])) {
            $allow[] = 'lower';
        }
        if (!empty($rule['num'])) {
            $allow[] = 'number';
        }
        if (!empty($rule['special'])) {
            $allow[] = 'special';
        }
        if (!$allow) {
            $allow = ['number'];
        }
        $length = (int) ($rule['len_num'] ?? 0);
        if ($length < 5 || $length > 50) {
            $length = 12;
        }
        $prefix = (string) ($host['prefix'] ?? '');
        $show   = !empty($host['show']) && '0' !== (string) $host['show'];

        $host['show']   = $show ? '1' : '0';
        $host['prefix'] = $prefix;
        $host['allow']  = $allow;
        $host['length'] = $length;
        if ('' === (string) ($host['host'] ?? '')) {
            $host['host'] = $show ? self::makeHostName($prefix, $allow, $length) : '';
        }
        return $host;
    }

    protected function requireHostId(array $service): int
    {
        $hostId = (int) ($service['upstream_host_id'] ?? 0);
        if ($hostId <= 0) {
            throw new \RuntimeException('服务缺少上游主机 ID');
        }
        return $hostId;
    }

    /**
     * 从上游响应中提取列表，兼容 list/data/rows/snapshot 等包装。
     *
     * @param array<int,string> $keys
     * @return array<int,array>
     */
    protected function rowsFrom(array $data, array $keys = ['list', 'data', 'rows']): array
    {
        foreach ($keys as $key) {
            if (!isset($data[$key]) || !is_array($data[$key])) {
                continue;
            }
            $value = $data[$key];
            if (array_is_list($value)) {
                return array_values(array_filter($value, 'is_array'));
            }
            foreach (['list', 'data', 'rows'] as $inner) {
                if (isset($value[$inner]) && is_array($value[$inner]) && array_is_list($value[$inner])) {
                    return array_values(array_filter($value[$inner], 'is_array'));
                }
            }
            // 兼容以 ID 为键的行集合。
            $rows = array_values(array_filter($value, 'is_array'));
            if ($rows && count($rows) === count($value)) {
                return $rows;
            }
        }
        if (array_is_list($data)) {
            return array_values(array_filter($data, 'is_array'));
        }
        return [];
    }

    /**
     * 把上游行字段归一化为页面使用的键。
     *
     * @param array<string,array<int,string>> $map
     */
    protected function normalizeRow(array $row, array $map): array
    {
        $out = $row;
        foreach ($map as $target => $aliases) {
            foreach ((array) $aliases as $alias) {
                if (array_key_exists($alias, $row) && null !== $row[$alias] && '' !== (string) $row[$alias]) {
                    $out[$target] = $row[$alias];
                    break;
                }
            }
            if (!array_key_exists($target, $out)) {
                $out[$target] = '';
            }
        }
        return $out;
    }

    /**
     * 统一写操作返回。
     */
    protected function opResult(array $res, string $fallback = '上游操作失败'): array
    {
        $ok  = !empty($res['ok']);
        $msg = (string) ($res['msg'] ?? '');
        return [
            'ok'   => $ok,
            'msg'  => $ok ? $msg : ('' !== $msg ? $msg : $fallback),
            'data' => (array) ($res['data'] ?? []),
        ];
    }

    /**
     * 把上游周期名转换成系统内周期。
     */
    public function normalizeCycle(string $cycle): string
    {
        $c = strtolower(trim($cycle));
        $map = [
            'monthly'       => 'monthly',
            'month'         => 'monthly',
            'quarterly'     => 'quarterly',
            'quarter'       => 'quarterly',
            'semiannually'  => 'semiannual',
            'semi-annually' => 'semiannual',
            'semiannual'    => 'semiannual',
            'semi_annually' => 'semiannual',
            'annually'      => 'annual',
            'annual'        => 'annual',
            'yearly'        => 'annual',
            'year'          => 'annual',
            'biennially'    => 'biennial',
            'biennial'      => 'biennial',
            'twoyears'      => 'biennial',
            'triennially'   => 'triennial',
            'triennial'     => 'triennial',
            'threeyears'    => 'triennial',
            'quinquennially'=> 'quinquennial',
            'quinquennial'  => 'quinquennial',
            'tenly'         => 'tenly',
            'decennially'   => 'tenly',
            'onetime'       => 'onetime',
            'free'          => 'free',
        ];
        return $map[$c] ?? $c;
    }

    public function cycleMonths(string $cycle): int
    {
        $map = [
            'monthly' => 1, 'quarterly' => 3, 'semiannual' => 6, 'annual' => 12,
            'biennially' => 24, 'triennially' => 36, 'quinquennially' => 60,
            'tenly' => 120, 'decennially' => 120, 'onetime' => 1, 'free' => 1,
        ];
        return $map[$this->normalizeCycle($cycle)] ?? ($map[strtolower($cycle)] ?? 1);
    }

    public function cycleLabel(string $cycle): string
    {
        $map = [
            'monthly' => '月付', 'quarterly' => '季付', 'semiannual' => '半年付',
            'annual' => '年付', 'onetime' => '一次性', 'free' => '免费',
            'biennially' => '两年付', 'triennially' => '三年付',
            'quinquennially' => '五年付', 'tenly' => '十年付', 'decennially' => '十年付',
        ];
        return $map[$this->normalizeCycle($cycle)] ?? ($map[strtolower($cycle)] ?? $cycle);
    }

    public static function stripHtmlText(string $html, int $limit = 160): string
    {
        // 上游 description 常被 HTML 转义，先还原再清理标签。
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $html = (string) preg_replace('#<(style|script)\b[^>]*>.*?</\1>#is', ' ', $html);
        $t = preg_replace('/<\s*(br|\/li|\/p|\/div|\/tr|\/td)\s*\/?>/i', "\n", $html);
        $t = strip_tags((string) $t);
        $t = html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $parts = array_filter(array_map(
            static fn ($x) => trim((string) preg_replace('/\s+/u', ' ', (string) $x)),
            preg_split('/\n+/', $t)
        ));
        $merged = [];
        $pending = '';
        foreach ($parts as $part) {
            if (preg_match('/[：:]$/u', $part)) {
                $pending = $part;
                continue;
            }
            if ('' !== $pending) {
                $part = $pending . $part;
                $pending = '';
            }
            $merged[] = $part;
        }
        if ('' !== $pending) {
            $merged[] = $pending;
        }
        return mb_substr(implode(' · ', $merged), 0, $limit);
    }

    /**
     * 把上游描述转成保留换行的纯文本（用于详情展示，不压缩成一行）。
     */
    public static function htmlToText(string $html, int $limit = 6000): string
    {
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $html = (string) preg_replace('#<(style|script)\b[^>]*>.*?</\1>#is', ' ', $html);
        $html = (string) preg_replace('#<a\b[^>]*>(.*?)</a>#is', '$1', $html);
        $t    = preg_replace('/<\s*(br|\/li|\/p|\/div|\/tr|\/td|\/h[1-6])\s*\/?>/i', "\n", $html);
        $t    = strip_tags((string) $t);
        $t    = html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $lines = [];
        foreach (preg_split('/\n+/', $t) ?: [] as $line) {
            $line = trim((string) preg_replace('/[ \t\x{00A0}]+/u', ' ', $line));
            if ('' === $line) {
                continue;
            }
            $lines[] = $line;
        }
        // 把「线路：」这种只有标签的行与下一行合并。
        $merged  = [];
        $pending = '';
        foreach ($lines as $line) {
            if (preg_match('/[：:]$/u', $line)) {
                $pending = $line;
                continue;
            }
            if ('' !== $pending) {
                $line    = $pending . $line;
                $pending = '';
            }
            $merged[] = $line;
        }
        if ('' !== $pending) {
            $merged[] = $pending;
        }
        return mb_substr(implode("\n", $merged), 0, $limit);
    }
}
