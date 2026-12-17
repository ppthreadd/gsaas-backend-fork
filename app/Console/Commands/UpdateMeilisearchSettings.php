<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use MeiliSearch\Client;

#[Signature('app:update-meilisearch-settings')]
#[Description('Update Meilisearch index settings for filterable attributes')]
class UpdateMeilisearchSettings extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $host = config('scout.meilisearch.host', 'http://localhost:7700');
        $key = config('scout.meilisearch.key');

        $client = new Client($host, $key);

        $index = $client->index('application_info');

        $index->updateFilterableAttributes([
            'current_status',
            'term_id',
            'program_code',
            'college_name',
            'program_level',
            'is_psae_applicant',
        ]);

        $this->info('Meilisearch filterable attributes updated for application_info index.');
    }
}
