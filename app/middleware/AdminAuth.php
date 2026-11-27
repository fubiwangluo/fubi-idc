<?php
declare(strict_types=1);

namespace app\middleware;

use app\service\RbacService;
use Closure;
use think\Request;
use think\Response;

class AdminAuth
{
    public function __construct(private RbacService $rbac)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->rbac->current()) {
            return redirect(fubi_url('admin/login'));
        }
        return $next($request);
    }
}
