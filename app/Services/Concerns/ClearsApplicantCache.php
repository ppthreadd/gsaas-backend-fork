<?php

namespace App\Services\Concerns;

use App\Models\ApplicantBasicInfo;
use Illuminate\Support\Facades\Cache;

trait ClearsApplicantCache
{
    /**
     * Get the current cache version for an applicant's application list.
     * Incrementing this effectively invalidates all cached list data for
     * them, without needing the cache driver to support tagging.
     */
    protected function getApplicantCacheVersion(ApplicantBasicInfo $basicInfo): int
    {
        return Cache::get("applicant:{$basicInfo->id}:applications:cache_version", 1);
    }

    /**
     * Bump the applicant's application-list cache version — invalidates
     * every cache key derived from it, cheaply and on any cache driver.
     */
    protected function bumpApplicantCacheVersion(ApplicantBasicInfo $basicInfo): void
    {
        $key = "applicant:{$basicInfo->id}:applications:cache_version";
        Cache::put($key, $this->getApplicantCacheVersion($basicInfo) + 1, now()->addDays(30));
    }

    /**
     * Get cache key for application list, scoped to the current version.
     */
    protected function getApplicationListCacheKey(ApplicantBasicInfo $basicInfo): string
    {
        $version = $this->getApplicantCacheVersion($basicInfo);
        return "application:list:{$basicInfo->id}:v{$version}";
    }
}