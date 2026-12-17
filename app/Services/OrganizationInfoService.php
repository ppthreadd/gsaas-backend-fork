<?php

namespace App\Services;

use App\Models\ApplicantBasicInfo;
use App\Models\ApplicantOrganizationInfo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class OrganizationInfoService
{
    protected function getListCacheKey(ApplicantBasicInfo $basicInfo): string
    {
        return "organization:list:{$basicInfo->id}";
    }

    protected function clearCache(ApplicantBasicInfo $basicInfo): void
    {
        Cache::tags(['applicant', "applicant.{$basicInfo->id}"])->flush();
    }

    public function createOrganizationInfo(ApplicantBasicInfo $basicInfo, array $data): ApplicantOrganizationInfo
    {
        $record = $basicInfo->organizationInfos()->create($data);
        $this->clearCache($basicInfo);

        Log::info('Organization record created', [
            'auth_user_id' => Auth::id(),
            'applicant_id' => $basicInfo->id,
            'record_id'    => $record->id,
            'organization' => $data['organization'],
            'ip'           => request()->ip(),
        ]);

        return $record;
    }

    public function getOrganizationInfos(ApplicantBasicInfo $basicInfo)
    {
        $cacheKey = $this->getListCacheKey($basicInfo);
        $cacheTags = ['applicant', "applicant.{$basicInfo->id}"];

        return Cache::tags($cacheTags)->remember($cacheKey, 3600, function () use ($basicInfo) {
            return $basicInfo->organizationInfos()
                ->orderBy('year_start', 'desc')
                ->get();
        });
    }

    public function updateOrganizationInfo(ApplicantOrganizationInfo $orgInfo, array $data): ApplicantOrganizationInfo
    {
        $orgInfo->update($data);

        if ($data['is_active'] === true) {
            $orgInfo->year_end = null;
            $orgInfo->save();
        }

        $this->clearCache($orgInfo->basicInfo);

        Log::info('Organization record updated', [
            'auth_user_id'   => Auth::id(),
            'record_id'      => $orgInfo->id,
            'updated_fields' => array_keys($data),
            'ip'             => request()->ip(),
        ]);

        return $orgInfo->fresh();
    }

    public function deleteOrganizationInfo(ApplicantOrganizationInfo $orgInfo): bool
    {
        $id = $orgInfo->id;
        $basicInfo = $orgInfo->basicInfo;
        $deleted = $orgInfo->delete();

        if ($deleted) {
            $this->clearCache($basicInfo);

            Log::info('Organization record deleted', [
                'auth_user_id' => Auth::id(),
                'record_id'    => $id,
                'ip'           => request()->ip(),
            ]);
        }

        return $deleted;
    }
}