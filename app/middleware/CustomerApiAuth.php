<?php
declare(strict_types=1);

namespace app\middleware;

use app\service\ApiKeyService;
use app\service\LegalService;
use app\service\RateLimiter;
use Closure;
use think\facade\Session;
use think\Request;
use think\Response;

/**
 * 客户 API Key 鉴权（X-API-Key 或 Authorization: Bearer）。
 */
class CustomerApiAuth
{
    public function __construct(private ApiKeyService $keys, private RateLimiter $limiter)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $key = trim((string) $request->header('x-api-key', ''));
        if ('' === $key) {
            $auth = trim((string) $request->header('authorization', ''));
            if (preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
                $key = trim($m[1]);
            }
        }
        if ('' === $key) {
            return json(['ok' => false, 'message' => '缺少 API Key'], 401);
        }
        $auth = $this->keys->authenticate($key);
        if (!$auth) {
            return json(['ok' => false, 'message' => 'API Key 无效或已撤销'], 401);
        }
        $row = $auth['key'];
        $user = $auth['user'];
        $hit = $this->limiter->hit('customer-api:' . (int) $row['id'], 120, 60);
        if (!$hit['allowed']) {
            return json(['ok' => false, 'message' => '请求过于频繁，请稍后重试'], 429);
        }
        if (app(LegalService::class)->needsConsent((int) $user['id'])) {
            return json([
                'ok'      => false,
                'message' => '请先登录网页端阅读并同意最新的服务协议和隐私政策',
                'code'    => 'legal_consent',
                'url'     => fubi_url('legal/consent'),
            ], 403);
        }
        $this->keys->touch((int) $row['id'], (string) $request->ip());
        Session::set('uid', (int) $user['id']);
        Session::set('session_version', (int) ($user['session_version'] ?? 0));
        return $next($request);
    }
}
