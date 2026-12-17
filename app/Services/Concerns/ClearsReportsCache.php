<?php

namespace App\Services\Concerns;

use Illuminate\Support\Facades\Cache;

trait ClearsReportsCache
{
    /**
     * Get the current cache version for the reports namespace.
     * Incrementing this invalidates all cached report data without
     * needing the cache driver to support tagging.
     */
    protected function getReportsCacheVersion(): int
    {
        return Cache::get('reports:cache_version', 1);
    }

    /**
     * Bump the reports cache version — invalidates every cache key
     * derived from it, cheaply and on any cache driver.
     */
    protected function bumpReportsCacheVersion(): void
    {
        Cache::put('reports:cache_version', $this->getReportsCacheVersion() + 1, now()->addDays(30));
    }
}