<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Enums\UserRole;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Log;

class AdminPermission
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || !isset($user->user_type)) {
            abort(Response::HTTP_UNAUTHORIZED, 'Authentication required');
        }

        $userRole = $this->resolveUserRole($user->user_type);

        if (!$userRole || !$userRole->isAdmin()) {
            abort(Response::HTTP_FORBIDDEN, 'Administrator privileges required');
        }

        return $next($request);
    }

    protected function resolveUserRole(UserRole|string|null $userType): ?UserRole
    {
        if ($userType instanceof UserRole) {
            return $userType;
        }

        return is_string($userType) ? UserRole::tryFrom($userType) : null;
    }
}