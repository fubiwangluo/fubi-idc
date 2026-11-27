<?php
declare(strict_types=1);

namespace app\middleware;

use app\service\AuthService;
use app\service\LegalService;
use Closure;
use think\Request;
use think\Response;

class CustomerAuth
{
    public function __construct(private AuthService $auth)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->auth->user();
        if (!$user) {
            $path = (string) parse_url((string) $request->server('REQUEST_URI', '/'), PHP_URL_PATH);
            $next = ltrim($path, '/') ?: 'account';
            return redirect(fubi_url('login?next=' . rawurlencode('/' . $next)));
        }
        if (app(LegalService::class)->needsConsent((int) $user['id'])) {
            $path = (string) parse_url((string) $request->server('REQUEST_URI', '/'), PHP_URL_PATH);
            $next = ltrim($path, '/') ?: 'account';
            return redirect(fubi_url('legal/consent?next=' . rawurlencode('/' . $next)));
        }
        return $next($request);
    }
}
