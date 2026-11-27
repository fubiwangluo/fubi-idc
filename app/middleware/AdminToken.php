<?php
declare(strict_types=1);

namespace app\middleware;

use Closure;
use think\facade\Db;
use think\Request;
use think\Response;

class AdminToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->header('X-Admin-Token', '');
        $known = (string) config('fubi.admin_token', '');
        if ('' === $known || '' === $token || !hash_equals($known, $token)) {
            return json(['message' => '后台令牌无效'], 403);
        }

        // 可选 IP 白名单：ADMIN_TOKEN_IPS=127.0.0.1,10.0.0.5（留空表示不限制）。
        $allow = trim((string) env('ADMIN_TOKEN_IPS', ''));
        if ('' !== $allow) {
            $ip   = (string) $request->ip();
            $list = array_values(array_filter(array_map('trim', explode(',', $allow))));
            if (!in_array($ip, $list, true)) {
                return json(['message' => '来源 IP 不允许使用后台令牌'], 403);
            }
        }

        // 审计：记录令牌调用，便于发现泄露。
        try {
            Db::name('staff_logs')->insert([
                'staff_id'    => 0,
                'action'      => 'api.admin_token',
                'target_type' => 'api',
                'target_id'   => 0,
                'detail'      => mb_substr($request->method() . ' /' . $request->pathinfo(), 0, 250),
                'ip'          => (string) $request->ip(),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // 审计失败不阻断业务。
        }

        return $next($request);
    }
}
