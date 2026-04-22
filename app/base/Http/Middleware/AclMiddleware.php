<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AclMiddleware
{
    public function handle(Request $request, Closure $next, string $permission = ''): Response
    {
        // Placeholder for company ACL integration.
        // You can wire your own ACL service here.
        if ($permission !== '' && ! $this->checkPermission($request, $permission)) {
            return response()->json([
                'status' => 1003,
                'msg' => '无权限访问',
                'success' => false,
                'data' => [
                    'permission' => $permission,
                ],
            ], 403);
        }

        return $next($request);
    }

    protected function checkPermission(Request $request, string $permission): bool
    {
        return true;
    }
}
