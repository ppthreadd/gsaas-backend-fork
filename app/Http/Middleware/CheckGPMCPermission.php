<?php

namespace App\Http\Middleware;

use App\Models\ApplicationInfo;
use App\Services\PermissionsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckGPMCPermission
{
    public function __construct(
        private PermissionsService $permissions
    ) {}
    
    public function handle(Request $request, Closure $next, string $action): Response
    {
        $user = $request->user();

        if (!$user) {
            abort(Response::HTTP_UNAUTHORIZED, 'Authentication required.');
        }

        $application = $request->route('application');

        if (!$application instanceof ApplicationInfo) {
            $application = ApplicationInfo::find($request->route('application'));
        }

        if (!$application) {
            abort(Response::HTTP_NOT_FOUND, 'Application not found.');
        }

        $requiredPermission = "{$application->degree_program_id}:application:{$action}";

        if (!$this->permissions->hasPermission($user, $requiredPermission)) {
            abort(Response::HTTP_FORBIDDEN, "You do not have the required permission: {$requiredPermission}");
        }

        return $next($request);
    }
}
