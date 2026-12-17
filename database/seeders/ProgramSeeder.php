<?php

namespace Database\Seeders;

use App\Models\Program;
use App\Models\FacultyUnit;
use Illuminate\Database\Seeder;

class ProgramSeeder extends Seeder
{
    public function run(): void
    {
        $json = file_get_contents(database_path('seeders/data/programs_template.json'));
        $data = json_decode($json, true);

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($data['programs'] as $item) {
            // Skip if missing required fields
            if (empty($item['code']) || empty($item['label'])) {
                $skipped++;
                continue;
            }

            // Resolve faculty unit
            $facultyUnit = null;
            if (!empty($item['faculty_unit_short_name'])) {
                $facultyUnit = FacultyUnit::where('short_name', $item['faculty_unit_short_name'])->first();

                if (!$facultyUnit) {
                    $this->command->warn("FacultyUnit '{$item['faculty_unit_short_name']}' not found, skipping {$item['code']}");
                    $skipped++;
                    continue;
                }
            }

            $program = Program::updateOrCreate(
                ['code' => $item['code']],
                [
                    'label'                   => $item['label'],
                    'level'                   => $item['level'],
                    'has_thesis_requirement'  => $item['has_thesis_requirement'],
                    'faculty_unit_id'         => $facultyUnit?->id,
                    'application_deadline'    => $item['application_deadline'],
                    'referral_deadline'       => $item['referral_deadline'],
                    'required_documents'      => $item['required_documents'] ?? null,
                ]
            );

            $program->wasRecentlyCreated ? $created++ : $updated++;
        }

        $this->command->info("Programs seeded: {$created} created, {$updated} updated, {$skipped} skipped.");
    }
}