<?php

namespace App\Services;

use App\Models\ApplicantBasicInfo;
use App\Models\ApplicantScholarshipInfo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ScholarshipInfoService
{
    protected function getListCacheKey(ApplicantBasicInfo $basicInfo): string
    {
        return "scholarship:list:{$basicInfo->id}";
    }

    protected function clearCache(ApplicantBasicInfo $basicInfo): void
    {
        Cache::tags(['applicant', "applicant.{$basicInfo->id}"])->flush();
    }

    public function createScholarshipInfo(ApplicantBasicInfo $basicInfo, array $data): ApplicantScholarshipInfo
    {
        $record = $basicInfo->scholarshipInfos()->create($data);
        $this->clearCache($basicInfo);

        Log::info('Scholarship record created', [
            'auth_user_id' => Auth::id(),
            'applicant_id' => $basicInfo->id,
            'record_id'    => $record->id,
            'institution'  => $data['institution'],
            'ip'           => request()->ip(),
        ]);

        return $record;
    }

    public function getScholarshipInfos(ApplicantBasicInfo $basicInfo)
    {
        $cacheKey = $this->getListCacheKey($basicInfo);
        $cacheTags = ['applicant', "applicant.{$basicInfo->id}"];

        return Cache::tags($cacheTags)->remember($cacheKey, 3600, function () use ($basicInfo) {
            return $basicInfo->scholarshipInfos()
                ->orderBy('year_received', 'desc')
                ->get();
        });
    }

    public function updateScholarshipInfo(ApplicantScholarshipInfo $scholarshipInfo, array $data): ApplicantScholarshipInfo
    {
        $scholarshipInfo->update($data);
        $this->clearCache($scholarshipInfo->basicInfo);

        Log::info('Scholarship record updated', [
            'auth_user_id'   => Auth::id(),
            'record_id'      => $scholarshipInfo->id,
            'updated_fields' => array_keys($data),
            'ip'             => request()->ip(),
        ]);

        return $scholarshipInfo->fresh();
    }

    public function deleteScholarshipInfo(ApplicantScholarshipInfo $scholarshipInfo): bool
    {
        $id = $scholarshipInfo->id;
        $basicInfo = $scholarshipInfo->basicInfo;
        $deleted = $scholarshipInfo->delete();

        if ($deleted) {
            $this->clearCache($basicInfo);

            Log::info('Scholarship record deleted', [
                'auth_user_id' => Auth::id(),
                'record_id'    => $id,
                'ip'           => request()->ip(),
            ]);
        }

        return $deleted;
    }
}