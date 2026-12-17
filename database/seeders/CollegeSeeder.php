<?php

namespace Database\Seeders;

use App\Models\College;
use Illuminate\Database\Seeder;

class CollegeSeeder extends Seeder
{
    public function run(): void
    {
        $json = file_get_contents(database_path('seeders/data/colleges_template.json'));
        $data = json_decode($json, true);

        foreach ($data['colleges'] as $college) {
            College::updateOrCreate(
                ['short_name' => $college['short_name']],
                ['name'       => $college['name']]
            );
        }

        $this->command->info('Colleges seeded: ' . count($data['colleges']));
    }
}