<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\PermissionsService;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function __construct(
        private PermissionsService $permissions
    ) {}

    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = $request->user();

        if (!$user || !$this->permissions->hasPermission($user, $permission)) {
            abort(Response::HTTP_FORBIDDEN, "You do not have the required permission: {$permission}");
        }

        return $next($request);
    }
}