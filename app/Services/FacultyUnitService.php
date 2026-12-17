<?php

namespace App\Services;

use App\Models\College;
use App\Models\FacultyUnit;
use Illuminate\Support\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FacultyUnitService
{
    public function getAllUnits(): Collection
    {
        return FacultyUnit::with('college:id,short_name')
        ->select('id', 'name', 'short_name', 'college_id')
        ->orderBy('name')
        ->get()
        ->map(function ($unit) {
            $unit->college_name = $unit->college->short_name ?? null;
            
            unset($unit->college); 
            
            return $unit;
        });
    }

    public function getUnitById(int $id): FacultyUnit
    {
        return FacultyUnit::findOrFail($id);
    }

    public function getUnitsByCollege(int $collegeId): Collection
    {
        return FacultyUnit::where('college_id', $collegeId)->get();
    }

    public function createUnit(array $data): FacultyUnit
    {
        return FacultyUnit::create($data);
    }

    public function importFromJson(UploadedFile $file): array
    {
        $content = file_get_contents($file->getRealPath());
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON file: ' . json_last_error_msg());
        }

        if (!isset($data['faculty_units']) || !is_array($data['faculty_units'])) {
            throw new \Exception('JSON must contain a "faculty_units" array.');
        }

        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($data['faculty_units'] as $item) {
            // Validate item structure
            $validator = Validator::make($item, [
                'name' => 'required|string|max:255',
                'short_name' => 'nullable|string|max:20',
                'college_short_name' => 'required|string|max:50',
            ]);

            if ($validator->fails()) {
                $errors[] = [
                    'data' => $item,
                    'errors' => $validator->errors()->all(),
                ];
                continue;
            }

            // Find college by short_name
            $college = College::where('short_name', $item['college_short_name'])->first();
            if (!$college) {
                $errors[] = [
                    'data' => $item,
                    'errors' => ['College with short_name "' . $item['college_short_name'] . '" not found.'],
                ];
                continue;
            }

            // Update or create faculty unit
            $facultyUnit = FacultyUnit::updateOrCreate(
                ['name' => $item['name']], // unique name
                [
                    'short_name' => $item['short_name'] ?? null,
                    'college_id' => $college->id,
                ]
            );

            if ($facultyUnit->wasRecentlyCreated) {
                $created++;
            } else {
                $updated++;
            }
        }

        Log::info('Faculty Unit import completed', [
            'created' => $created,
            'updated' => $updated,
            'errors' => count($errors),
            'user_id' => auth()->id(),
        ]);

        return [
            'created' => $created,
            'updated' => $updated,
            'errors' => $errors,
        ];
    }

    public function updateUnit(FacultyUnit $unit, array $data): FacultyUnit
    {
        $unit->update($data);
        return $unit;
    }

    public function deleteUnit(FacultyUnit $unit): bool
    {
        return $unit->delete();
    }
}