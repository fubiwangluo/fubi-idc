<?php
declare(strict_types=1);

namespace app\middleware;

use app\service\AuthService;
use app\service\LegalService;
use Closure;
use think\Request;
use think\Response;

class ApiAuth
{
    public function __construct(private AuthService $auth)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->auth->user();
        if (!$user) {
            return json(['message' => '请先登录'], 401);
        }
        if (app(LegalService::class)->needsConsent((int) $user['id'])) {
            return json([
                'message' => '请先阅读并同意服务协议和隐私政策',
                'code'    => 'legal_consent',
                'url'     => fubi_url('legal/consent'),
            ], 403);
        }
        return $next($request);
    }
}
