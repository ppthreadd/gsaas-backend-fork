<?php

namespace App\Services;

use App\Models\ApplicantBasicInfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileService
{
    protected array $paths = [
        'academic'      => 'academic_docs',
        'requirement'   => 'requirements',
        'admission'     => 'admission_docs',
        'deferment'     => 'deferment_docs',
        'application'   => 'applications',
    ];

    /**
     * Download a file from storage
     */
    public function download(string $category, string $filePath, ?string $originalName = null): StreamedResponse
    {
        $this->validateCategory($category);

        if (!Storage::disk('public')->exists($filePath)) {
            abort(404, 'File not found.');
        }

        return Storage::disk('public')->download($filePath, $originalName ?? basename($filePath));
    }

    /**
     * Download a file from JSON structure (with path and original_name keys)
     */
    public function downloadFromJson(string $category, array $file): StreamedResponse
    {
        if (!isset($file['path']) || !isset($file['original_name'])) {
            abort(400, 'Invalid file structure.');
        }

        return $this->download($category, $file['path'], $file['original_name']);
    }

    /**
     * Get file content from storage
     */
    public function getContent(string $category, string $filePath): string
    {
        $this->validateCategory($category);

        if (!Storage::disk('public')->exists($filePath)) {
            abort(404, 'File not found.');
        }

        return Storage::disk('public')->get($filePath);
    }

    /**
     * Process application requirement files (store and return metadata)
     */
    public function processApplicationRequirements(array $keyedFiles, ApplicantBasicInfo $basicInfo): array
    {
        $stored = [];
        foreach ($keyedFiles as $type => $file) {
            if (!$file instanceof UploadedFile) {
                throw new \Exception("Invalid file for requirement '{$type}'.");
            }
            $path = $file->store("applications/{$basicInfo->id}", 'public');
            $stored[] = [
                'id'            => (string) Str::uuid(),
                'type'          => $type,
                'original_name' => $file->getClientOriginalName(),
                'path'          => $path,
            ];
        }
        return $stored;
    }

    /**
     * Delete application requirement files from storage
     */
    public function deleteApplicationRequirementFiles(?array $requirements): void
    {
        if (empty($requirements)) {
            return;
        }
        foreach ($requirements as $req) {
            if (!empty($req['path']) && Storage::disk('public')->exists($req['path'])) {
                Storage::disk('public')->delete($req['path']);
            }
        }
    }

    /**
     * Process and store valid ID file for admission
     */
    public function processValidIdFile(UploadedFile $file, ApplicantBasicInfo $basicInfo): array
    {
        $path = $file->store("applications/{$basicInfo->id}", 'public');
        return [
            [
                'id'            => (string) Str::uuid(),
                'type'          => 'valid_id',
                'path'          => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type'     => $file->getMimeType(),
                'size'          => $file->getSize(),
            ]
        ];
    }

    /**
     * Process and store deferment payment proof file
     */
    public function processDefermentPaymentFile(UploadedFile $file, ApplicantBasicInfo $basicInfo): array
    {
        $path = $file->store("applications/{$basicInfo->id}", 'public');
        return [
            [
                'id'            => (string) Str::uuid(),
                'type'          => 'defer_payment_proof',
                'path'          => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type'     => $file->getMimeType(),
                'size'          => $file->getSize(),
            ]
        ];
    }

    /**
     * Sync application requirements (update, keep, or delete files)
     */
    public function syncApplicationRequirements(array $existing, array $incoming, ApplicantBasicInfo $basicInfo): array
    {
        $existingByType = [];
        foreach ($existing as $req) {
            $existingByType[$req['type']] = $req;
        }

        $newList = [];
        $expectedTypes = array_keys($incoming);

        // Delete requirements no longer needed
        foreach ($existingByType as $type => $req) {
            if (!in_array($type, $expectedTypes)) {
                $this->deleteApplicationRequirementFiles([$req]);
            }
        }

        // Process each incoming requirement
        foreach ($incoming as $type => $value) {
            if ($value === 'old') {
                if (!isset($existingByType[$type])) {
                    throw new \Exception("Cannot keep non‑existing requirement '{$type}'.", 422);
                }
                $newList[] = $existingByType[$type];
            } elseif ($value instanceof UploadedFile) {
                if (isset($existingByType[$type])) {
                    $this->deleteApplicationRequirementFiles([$existingByType[$type]]);
                }
                $path = $value->store("applications/{$basicInfo->id}", 'public');
                $newList[] = [
                    'id'            => (string) Str::uuid(),
                    'type'          => $type,
                    'original_name' => $value->getClientOriginalName(),
                    'path'          => $path,
                ];
            } else {
                throw new \Exception("Invalid value for requirement '{$type}'.", 422);
            }
        }

        return $newList;
    }

    /**
     * Validate file category exists
     */
    private function validateCategory(string $category): void
    {
        if (!array_key_exists($category, $this->paths)) {
            abort(400, "Invalid file category: $category");
        }
    }
}