<?php

namespace App\Services;

use App\Models\ApplicantBasicInfo;
use App\Models\ApplicantPublicationInfo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PublicationInfoService
{
    protected function getListCacheKey(ApplicantBasicInfo $basicInfo): string
    {
        return "publication:list:{$basicInfo->id}";
    }

    protected function clearCache(ApplicantBasicInfo $basicInfo): void
    {
        Cache::tags(['applicant', "applicant.{$basicInfo->id}"])->flush();
    }

    public function createPublicationInfo(ApplicantBasicInfo $basicInfo, array $data): ApplicantPublicationInfo
    {
        $record = $basicInfo->publicationInfos()->create($data);
        $this->clearCache($basicInfo);

        Log::info('Publication record created', [
            'auth_user_id' => Auth::id(),
            'applicant_id' => $basicInfo->id,
            'record_id'    => $record->id,
            'title'        => $data['title'],
            'ip'           => request()->ip(),
        ]);

        return $record;
    }

    public function getPublicationInfos(ApplicantBasicInfo $basicInfo)
    {
        $cacheKey = $this->getListCacheKey($basicInfo);
        $cacheTags = ['applicant', "applicant.{$basicInfo->id}"];

        return Cache::tags($cacheTags)->remember($cacheKey, 3600, function () use ($basicInfo) {
            return $basicInfo->publicationInfos()
                ->orderBy('created_at', 'desc')
                ->get();
        });
    }

    public function updatePublicationInfo(ApplicantPublicationInfo $publicationInfo, array $data): ApplicantPublicationInfo
    {
        $publicationInfo->update($data);
        $this->clearCache($publicationInfo->basicInfo);

        Log::info('Publication record updated', [
            'auth_user_id'   => Auth::id(),
            'record_id'      => $publicationInfo->id,
            'updated_fields' => array_keys($data),
            'ip'             => request()->ip(),
        ]);

        return $publicationInfo->fresh();
    }

    public function deletePublicationInfo(ApplicantPublicationInfo $publicationInfo): bool
    {
        $id = $publicationInfo->id;
        $basicInfo = $publicationInfo->basicInfo;
        $deleted = $publicationInfo->delete();

        if ($deleted) {
            $this->clearCache($basicInfo);

            Log::info('Publication record deleted', [
                'auth_user_id' => Auth::id(),
                'record_id'    => $id,
                'ip'           => request()->ip(),
            ]);
        }

        return $deleted;
    }
}