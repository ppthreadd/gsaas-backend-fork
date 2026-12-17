<?php

namespace App\Services;

use App\Models\ApplicantBasicInfo;
use App\Models\ApplicantAddressInfo;
use App\Services\Concerns\ClearsApplicantCache;
use App\Services\Concerns\ValidatesActiveAcademicTerm;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class AddressInfoService
{
    use ClearsApplicantCache, ValidatesActiveAcademicTerm;

    protected function getListCacheKey(ApplicantBasicInfo $basicInfo): string
    {
        return "address:list:{$basicInfo->id}";
    }

    protected function clearApplicationCache(ApplicantBasicInfo $basicInfo): void
    {
        $this->bumpApplicantCacheVersion($basicInfo);
    }

    public function createAddressInfo(ApplicantBasicInfo $basicInfo, array $data): ApplicantAddressInfo
    {
        $record = $basicInfo->addressInfo()->create($data);
        $this->clearApplicationCache($basicInfo);

        Log::info('Address record created', [
            'auth_user_id' => Auth::id(),
            'applicant_id' => $basicInfo->id,
            'record_id'    => $record->id,
            'ip'           => request()->ip(),
        ]);

        return $record;
    }

    public function getAddressInfo(ApplicantBasicInfo $basicInfo): ?ApplicantAddressInfo
    {
        $cacheKey = $this->getApplicationListCacheKey($basicInfo);

        return Cache::remember($cacheKey, 3600, function () use ($basicInfo) {
            return $basicInfo->addressInfo()
                ->with('zipCode.city.division.country')
                ->first();
        });
    }

    public function updateAddressInfo(ApplicantAddressInfo $addressInfo, array $data): ApplicantAddressInfo
    {
        $addressInfo->update($data);
        $this->clearApplicationCache($addressInfo->basicInfo);

        Log::info('Address record updated', [
            'auth_user_id'   => Auth::id(),
            'record_id'      => $addressInfo->id,
            'updated_fields' => array_keys($data),
            'ip'             => request()->ip(),
        ]);

        return $addressInfo->fresh();
    }

    public function deleteAddressInfo(ApplicantAddressInfo $addressInfo): bool
    {
        $id = $addressInfo->id;
        $basicInfo = $addressInfo->basicInfo;
        $deleted = $addressInfo->delete();

        if ($deleted) {
            $this->clearApplicationCache($basicInfo);

            Log::info('Address record deleted', [
                'auth_user_id' => Auth::id(),
                'record_id'    => $id,
                'ip'           => request()->ip(),
            ]);
        }

        return $deleted;
    }

    public function upsertAddressInfo(ApplicantBasicInfo $basicInfo, array $data): ApplicantAddressInfo
    {
        $addressInfo = $basicInfo->addressInfo()->first();

        if ($addressInfo) {
            return $this->updateAddressInfo($addressInfo, $data);
        }

        return $this->createAddressInfo($basicInfo, $data);
    }
}
