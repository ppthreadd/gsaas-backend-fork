<?php

namespace Database\Seeders;

use App\Models\College;
use App\Models\FacultyUnit;
use Illuminate\Database\Seeder;

class FacultyUnitSeeder extends Seeder
{
    public function run(): void
    {
        $json = file_get_contents(database_path('seeders/data/faculty_units_template.json'));
        $data = json_decode($json, true);

        foreach ($data['faculty_units'] as $unit) {
            $college = College::where('short_name', $unit['college_short_name'])->first();

            if (!$college) {
                $this->command->warn("College not found: {$unit['college_short_name']}, skipping {$unit['short_name']}");
                continue;
            }

            FacultyUnit::updateOrCreate(
                ['short_name' => $unit['short_name']],
                [
                    'name'       => $unit['name'],
                    'college_id' => $college->id,
                ]
            );
        }

        $this->command->info('Faculty units seeded: ' . count($data['faculty_units']));
    }
}