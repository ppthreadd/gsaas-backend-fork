<?php

namespace App\Services;

use App\Models\User;
use App\Enums\UserRole;
use App\Enums\ProgramRole;

class PermissionsService {
    /**
     * Get all abilities for a given user
     */
    public function getAbilitiesForUser(User $user): array
    {
        return match($user->user_type) {
            UserRole::APPLICANT => $this->applicantPermissions(),
            UserRole::GS => $this->gsPermissions(),
            UserRole::GPMC => $this->gpmcPermissions($user),
            UserRole::ADMIN => $this->adminPermissions(),
            default => $this->defaultPermissions()
        };
    }

    /**
     * Applicant permissions with detailed scopes
     */
    protected function applicantPermissions(): array {
        return [
            'application' => [
                'create-own' => ['application-info'],
                'view-own' => ['application-info'],
                'edit-own' => ['application-info'],
                'withdraw-own' => ['application-info'],
                'delete-own' => ['application-info']
            ],
            'referee' => [
                'edit' => ['referee-info']
            ],
            'profile' => [
                'view-own' => ['personal-info'],
                'edit-own' => ['personal-info', 'credentials'],
                'create-own' => ['personal-info'],
            ],
            'admission' => [
                'respond' => ['application-info']
            ]
        ];
    }

    /**
     * Graduate School staff permissions
     */
    protected function gsPermissions(): array
    {
        return [
            'application' => [
                'view-all' => ['application-info'],
                'screening' => ['application-info'],
                'admission' => ['application-info'],
                'edit' => ['application-info']
            ],
            'referee' => [
                'edit' => ['referee-responses']
            ]
        ];
    }

    /**
     * GPMC permissions with program-specific access
     */
    protected function gpmcPermissions(User $user): array
    {
        $basePermissions = [
            'application' => [
                'view-program',
                'evaluate'
            ],
            'profile' => [
                'view'
            ]
        ];

        $leadershipPermissions = [
            'application' => [
                'final-review'
            ]
        ];

        $permissions = [];
        
        foreach ($user->programs as $program) {
            $programId = $program['id'];
            $role = ProgramRole::tryFrom($program['role']) ?? ProgramRole::MEMBER;
            
            $permissions[$programId] = $basePermissions;
            
            if ($role->isLeadership()) {
                $permissions[$programId]['application'] = array_merge(
                    $permissions[$programId]['application'],
                    $leadershipPermissions['application']
                );
            }
        }
        return $permissions;
    }

    /**
     * Admin Permissions
     */
    protected function adminPermissions(): array {
        return ['*'];
    }

    /**
     * Default permissions for unknown types
     */
    protected function defaultPermissions(): array
    {
        return ['content:read'];
    }

    public function hasPermission(User $user, string $permission): bool
    {
        $userRole = $this->resolveUserRole($user);

        if ($userRole && $userRole->isAdmin()) {
            return true;
        }

        return in_array($permission, $this->getFlattenedAbilities($user), true);
    }

    protected function resolveUserRole(User $user): ?UserRole
    {
        $userType = $user->user_type;

        if ($userType instanceof UserRole) {
            return $userType;
        }

        return is_string($userType) ? UserRole::tryFrom($userType) : null;
    }

    public function getFlattenedAbilities(User $user): array
    {
        $abilities = $this->getAbilitiesForUser($user);
        return $this->flattenAbilities($abilities);
    }

    protected function flattenAbilities(array $abilities, string $prefix = ''): array
    {
        $result = [];
        
        foreach ($abilities as $key => $value) {
            $newPrefix = $prefix ? "{$prefix}:{$key}" : $key;
            
            if (is_array($value)) {
                if (array_keys($value) !== range(0, count($value) - 1)) {
                    $result = array_merge($result, $this->flattenAbilities($value, $newPrefix));
                } else {
                    foreach ($value as $permission) {
                        $result[] = "{$newPrefix}:{$permission}";
                    }
                }
            } else {
                $result[] = $newPrefix;
            }
        }
        
        return $result;
    }
}