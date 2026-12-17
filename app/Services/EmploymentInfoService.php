<?php
namespace App\Services;

use App\Models\ApplicantBasicInfo;
use App\Models\ApplicantEmploymentInfo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class EmploymentInfoService
{
    protected function getListCacheKey(ApplicantBasicInfo $basicInfo): string
    {
        return "employment:list:{$basicInfo->id}";
    }

    protected function clearCache(ApplicantBasicInfo $basicInfo): void
    {
        Cache::tags(['applicant', "applicant.{$basicInfo->id}"])->flush();
    }

    public function createEmploymentInfo(ApplicantBasicInfo $basicInfo, array $data): ApplicantEmploymentInfo
    {
        $employmentInfo = $basicInfo->employmentInfos()->create($data);

        $this->clearCache($basicInfo);

        Log::info('Employment record created', [
            'auth_user_id' => Auth::id(),
            'applicant_id' => $basicInfo->id,
            'record_id'    => $employmentInfo->id,
            'position'     => $data['position'],
            'ip'           => request()->ip()
        ]);

        return $employmentInfo;
    }

    public function getEmploymentInfos(ApplicantBasicInfo $basicInfo)
    {
        $cacheKey = $this->getListCacheKey($basicInfo);
        $cacheTags = ['applicant', "applicant.{$basicInfo->id}"];

        return Cache::tags($cacheTags)->remember($cacheKey, 3600, function () use ($basicInfo) {
            return $basicInfo->employmentInfos()
                ->with([
                    'zipCode.city.division.country'
                ])
                ->orderBy('year_start', 'desc')
                ->get();
        });
    }

    public function updateEmploymentInfo(ApplicantEmploymentInfo $employmentInfo, array $data): ApplicantEmploymentInfo
    {
        $employmentInfo->update($data);
        $this->clearCache($employmentInfo->basicInfo);

        Log::info('Employment record updated', [
            'auth_user_id' => Auth::id(),
            'record_id'    => $employmentInfo->id,
            'updated_fields' => array_keys($data),
            'ip'           => request()->ip()
        ]);

        return $employmentInfo->fresh();
    }

    public function deleteEmploymentInfo(ApplicantEmploymentInfo $employmentInfo): bool
    {
        $id = $employmentInfo->id;
        $basicInfo = $employmentInfo->basicInfo;
        $deleted = $employmentInfo->delete();

        if ($deleted) {
            $this->clearCache($basicInfo);

            Log::info('Employment record deleted', [
                'auth_user_id' => Auth::id(),
                'record_id'    => $id,
                'ip'           => request()->ip()
            ]);
        }

        return $deleted;
    }
}