<?php

namespace App\Services;

use App\Models\ApplicantBasicInfo;
use App\Models\ApplicantContactInfo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ContactInfoService
{
    protected function getListCacheKey(ApplicantBasicInfo $basicInfo): string
    {
        return "contact:list:{$basicInfo->id}";
    }

    protected function clearCache(ApplicantBasicInfo $basicInfo): void
    {
        Cache::tags(['applicant', "applicant.{$basicInfo->id}"])->flush();
    }

    public function createContactInfo(ApplicantBasicInfo $basicInfo, array $data): ApplicantContactInfo
    {
        $record = $basicInfo->contactInfos()->create($data);
        $this->clearCache($basicInfo);

        Log::info('Contact record created', [
            'auth_user_id' => Auth::id(),
            'applicant_id' => $basicInfo->id,
            'record_id'    => $record->id,
            'contact_type' => $data['contact_type'],
            'ip'           => request()->ip(),
        ]);

        return $record;
    }

    public function getContactInfos(ApplicantBasicInfo $basicInfo)
    {
        $cacheKey = $this->getListCacheKey($basicInfo);
        $cacheTags = ['applicant', "applicant.{$basicInfo->id}"];

        return Cache::tags($cacheTags)->remember($cacheKey, 3600, function () use ($basicInfo) {
            return $basicInfo->contactInfos()
                ->orderBy('contact_type')
                ->orderBy('created_at', 'desc')
                ->get();
        });
    }

    public function updateContactInfo(ApplicantContactInfo $contactInfo, array $data): ApplicantContactInfo
    {
        $contactInfo->update($data);
        $this->clearCache($contactInfo->basicInfo);

        Log::info('Contact record updated', [
            'auth_user_id'   => Auth::id(),
            'record_id'      => $contactInfo->id,
            'updated_fields' => array_keys($data),
            'ip'             => request()->ip(),
        ]);

        return $contactInfo->fresh();
    }

    public function deleteContactInfo(ApplicantContactInfo $contactInfo): bool
    {
        $id = $contactInfo->id;
        $basicInfo = $contactInfo->basicInfo;
        $deleted = $contactInfo->delete();

        if ($deleted) {
            $this->clearCache($basicInfo);

            Log::info('Contact record deleted', [
                'auth_user_id' => Auth::id(),
                'record_id'    => $id,
                'ip'           => request()->ip(),
            ]);
        }

        return $deleted;
    }
}