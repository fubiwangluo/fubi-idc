<?php
declare(strict_types=1);

namespace app\middleware;

use Closure;
use think\Request;
use think\Response;

/**
 * 基础安全响应头：禁止被第三方页面嵌套、限制 Referer、禁用 MIME 嗅探。
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = [
            'X-Frame-Options'        => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy'        => 'strict-origin-when-cross-origin',
            'Permissions-Policy'     => 'geolocation=(), microphone=()',
        ];
        foreach ($headers as $name => $value) {
            if (!$response->getHeader($name)) {
                $response->header([$name => $value]);
            }
        }
        return $response;
    }
}
