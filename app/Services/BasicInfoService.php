<?php

namespace App\Services;

use App\Models\ApplicantBasicInfo;
use App\Models\User;
use App\Enums\ApplicationStatus;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class BasicInfoService
{
    protected function getCacheKey(User $user): string
    {
        return "basic:{$user->id}";
    }

    protected function clearCache(User $user): void
    {
        Cache::tags(['applicant', "applicant.{$user->id}"])->flush();
    }

    public function createBasicInfo(User $user, array $data): ApplicantBasicInfo
    {
        if ($user->basicInfo()->exists()) {
            throw new \Exception('Applicant info already exists', 409);
        }

        $basicInfo = $user->basicInfo()->create($data);
        $this->clearCache($user);

        Log::info('Basic info created', [
            'auth_user_id' => Auth::id(),
            'user_id'      => $user->id,
            'record_id'    => $basicInfo->id,
            'ip'           => request()->ip(),
        ]);

        return $basicInfo;
    }

    public function getBasicInfo(User $user): ApplicantBasicInfo
    {
        $cacheKey = $this->getCacheKey($user);
        $cacheTags = ['applicant', "applicant.{$user->id}"];

        return Cache::tags($cacheTags)->remember($cacheKey, 3600, function () use ($user) {
            $basicInfo = $user->basicInfo()->first();

            if (!$basicInfo) {
                throw new \Exception('Applicant info not found', 404);
            }

            return $basicInfo;
        });
    }

    public function updateBasicInfo(ApplicantBasicInfo $basicInfo, array $data): ApplicantBasicInfo
    {
        $originalUserId = $basicInfo->user_id;

        if (isset($data['new_user_id'])) {
            if (!Auth::user()->user_type->isAdmin()) {
                throw new \Exception('Only admin users can reassign applicants.', 403);
            }

            $basicInfo->user_id = $data['new_user_id'];
            unset($data['new_user_id']);
        }

        $basicInfo->fill($data);
        $basicInfo->save();

        $this->clearCache(User::find($originalUserId));

        if (isset($data['new_user_id']) && $data['new_user_id'] != $originalUserId) {
            $this->clearCache(User::find($data['new_user_id']));
        }

        Log::info('Basic info updated', [
            'auth_user_id' => Auth::id(),
            'record_id'    => $basicInfo->id,
            'updated_fields' => array_keys($data),
            'ip'           => request()->ip(),
        ]);

        return $basicInfo->fresh();
    }

    public function deleteBasicInfo(ApplicantBasicInfo $basicInfo): bool
    {
        $userId = $basicInfo->user_id;
        $deleted = $basicInfo->delete();

        if ($deleted) {
            $this->clearCache(User::find($userId));

            Log::info('Basic info deleted', [
                'auth_user_id' => Auth::id(),
                'record_id'    => $basicInfo->id,
                'ip'           => request()->ip(),
            ]);
        }

        return $deleted;
    }

    public function hasActiveApplication(User $user): bool
    {
        $basicInfo = $user->basicInfo;
        if (!$basicInfo) {
            return false;
        }

        $processingStatuses = [
            ApplicationStatus::GS_SCREENING,
            ApplicationStatus::UNIT_REVIEWING,
            ApplicationStatus::GS_FINAL_REVIEW,
            ApplicationStatus::ADMITTED,
        ];

        return $basicInfo->applicationInfos()
            ->whereIn('current_status', $processingStatuses)
            ->whereNull('deleted_at')
            ->exists();
    }
}