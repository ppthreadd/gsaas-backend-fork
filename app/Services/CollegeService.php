<?php

namespace App\Services;

use App\Models\College;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Collection;

class CollegeService
{
    public function getCollegebyId(int $id): College
    {
        return College::findOrFail($id);
    }

    public function getAllColleges(): Collection
    {
        return College::orderBy('name')->get();
    }

    public function createCollege(array $data): College
    {
        return College::create($data);
    }

    public function importFromJson(UploadedFile $file): array
    {
        $content = file_get_contents($file->getRealPath());
        $data = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON file: ' . json_last_error_msg());
        }

        if (!isset($data['colleges']) || !is_array($data['colleges'])) {
            throw new \Exception('JSON must contain a "colleges" array.');
        }

        $created = 0;
        $updated = 0;
        $errors = [];

        foreach ($data['colleges'] as $collegeData) {
            $validator = Validator::make($collegeData, [
                'name' => 'required|string|max:255',
                'short_name' => 'required|string|max:50',
            ]);

            if ($validator->fails()) {
                $errors[] = [
                    'data' => $collegeData,
                    'errors' => $validator->errors()->all(),
                ];
                continue;
            }

            $college = College::updateOrCreate(
                ['short_name' => $collegeData['short_name']],
                ['name' => $collegeData['name']]
            );

            if ($college->wasRecentlyCreated) {
                $created++;
            } else {
                $updated++;
            }
        }

        Log::info('College import completed', [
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

    public function updateCollege(College $college, array $data): College
    {
        $college->update($data);
        return $college;
    }

    public function deleteCollege(College $college): bool
    {
        return $college->delete();
    }
}