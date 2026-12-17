<?php

namespace App\Services;

use App\Models\ApplicantBasicInfo;
use App\Models\ApplicantMiscInfo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class MiscInfoService
{
    protected function getCacheKey(ApplicantBasicInfo $basicInfo): string
    {
        return "misc:{$basicInfo->id}";
    }

    protected function clearCache(ApplicantBasicInfo $basicInfo): void
    {
        Cache::tags(['applicant', "applicant.{$basicInfo->id}"])->flush();
    }

    public function createMiscInfo(ApplicantBasicInfo $basicInfo, array $data): ApplicantMiscInfo
    {
        $miscInfo = $basicInfo->miscInfo()->create($data);

        $this->clearCache($basicInfo);

        Log::info('Miscellaneous information created', [
            'auth_user_id' => Auth::id(),
            'applicant_id' => $basicInfo->id,
            'record_id'    => $miscInfo->id,
            'ip'           => request()->ip()
        ]);

        return $miscInfo;
    }

    public function getMiscInfo(ApplicantBasicInfo $basicInfo): ApplicantMiscInfo
    {
        $cacheKey = $this->getCacheKey($basicInfo);
        $cacheTags = ['applicant', "applicant.{$basicInfo->id}"];
        return Cache::tags($cacheTags)->remember($cacheKey, 3600, function () use ($basicInfo) {
            return $basicInfo->miscInfo()->first();
        });
    }

    public function updateMiscInfo(ApplicantMiscInfo $miscInfo, array $data): ApplicantMiscInfo
    {
        $miscInfo->update($data);
        $this->clearCache($miscInfo->basicInfo);

        Log::info('Miscellaneous information updated', [
            'auth_user_id' => Auth::id(),
            'record_id'    => $miscInfo->id,
            'updated_fields' => array_keys($data),
            'ip'           => request()->ip()
        ]);

        return $miscInfo->fresh();
    }

    public function deleteMiscInfo(ApplicantMiscInfo $miscInfo): bool
    {
        $id = $miscInfo->id;
        $basicInfo = $miscInfo->basicInfo;
        $deleted = $miscInfo->delete();

        if ($deleted) {
            $this->clearCache($basicInfo);

            Log::info('Miscellaneous information deleted', [
                'auth_user_id' => Auth::id(),
                'record_id'    => $id,
                'ip'           => request()->ip()
            ]);
        }

        return $deleted;
    }
}