<?php

namespace App\Services;

use App\Models\ApplicantAcademicInfo;
use App\Models\ApplicantBasicInfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AcademicInfoService
{
    protected function getListCacheKey(ApplicantBasicInfo $basicInfo): string
    {
        return "academic:list:{$basicInfo->id}";
    }

    protected function clearCache(ApplicantBasicInfo $basicInfo): void
    {
        Cache::tags(['applicant', "applicant.{$basicInfo->id}"])->flush();
    }

    protected function processDocuments(array $documents, ApplicantBasicInfo $basicInfo): array
    {
        $lastName = trim((string) ($basicInfo->last_name ?? ''));

        if ($lastName === '' || str_contains($lastName, '/') || str_contains($lastName, '\\')) {
            $lastName = 'Unknown';
        }
        $processed = [];

        foreach ($documents as $doc) {
            $file = $doc['file'];
            $type = $doc['type'];

            $originalName = "{$lastName} - {$type}." . $file->getClientOriginalExtension();
            $path = $file->store('academic-documents', 'public');

            $processed[] = [
                'id'            => (string) Str::uuid(),
                'type'          => $type,
                'original_name' => $originalName,
                'path'          => $path,
            ];
        }

        return $processed;
    }

    protected function deleteDocumentFiles(?array $documents): void
    {
        if (empty($documents)) {
            return;
        }
        foreach ($documents as $doc) {
            if (!empty($doc['path']) && Storage::disk('public')->exists($doc['path'])) {
                Storage::disk('public')->delete($doc['path']);
            }
        }
    }

    protected function syncDocuments(ApplicantAcademicInfo $academicInfo, array $inputDocuments): array
    {
        $existingDocuments = $academicInfo->documents ?? [];
        $keptDocuments = [];
        $toDeleteIds = [];

        foreach ($inputDocuments as $docInput) {
            if (isset($docInput['id']) && $docInput['id'] !== 'new' && isset($docInput['to_delete']) && $docInput['to_delete'] == 1) {
                $toDeleteIds[] = $docInput['id'];
            }
        }

        foreach ($existingDocuments as $existingDoc) {
            if (!in_array($existingDoc['id'], $toDeleteIds)) {
                $keptDocuments[] = $existingDoc;
            } else {
                if (!empty($existingDoc['path'])) {
                    Storage::disk('public')->delete($existingDoc['path']);
                }
            }
        }

        $newDocuments = [];
        foreach ($inputDocuments as $docInput) {
            if (isset($docInput['id']) && $docInput['id'] === 'new' && isset($docInput['file']) && $docInput['file'] instanceof UploadedFile) {
                $newDocs = $this->processDocuments([$docInput], $academicInfo->basicInfo);
                $newDocuments = array_merge($newDocuments, $newDocs);
            }
        }

        return array_merge($keptDocuments, $newDocuments);
    }

    public function createAcademicInfo(ApplicantBasicInfo $basicInfo, array $data): ApplicantAcademicInfo
    {
        if (isset($data['documents']) && is_array($data['documents'])) {
            $data['documents'] = $this->processDocuments($data['documents'], $basicInfo);
        } else {
            $data['documents'] = [];
        }

        $record = $basicInfo->academicInfos()->create($data);
        $this->clearCache($basicInfo);

        Log::info('Academic record created', [
            'auth_user_id' => Auth::id(),
            'applicant_id' => $basicInfo->id,
            'record_id'    => $record->id,
            'institution'  => $data['institution_name'] ?? null,
            'ip'           => request()->ip(),
        ]);

        return $record;
    }

    public function getAcademicInfos(ApplicantBasicInfo $basicInfo)
    {
        $cacheKey = $this->getListCacheKey($basicInfo);
        $cacheTags = ['applicant', "applicant.{$basicInfo->id}"];

        return Cache::tags($cacheTags)->remember($cacheKey, 3600, function () use ($basicInfo) {
            return $basicInfo->academicInfos()
                ->orderBy('year_received', 'desc')
                ->get();
        });
    }

    public function updateAcademicInfo(ApplicantAcademicInfo $academicInfo, array $data): ApplicantAcademicInfo
    {
        $basicInfo = $academicInfo->basicInfo;

        if (!array_key_exists('specialization_major', $data)) {
            $data['specialization_major'] = null;
        }

        if (isset($data['documents']) && is_array($data['documents'])) {
            $data['documents'] = $this->syncDocuments($academicInfo, $data['documents']);
        } else {
            unset($data['documents']);
        }

        $academicInfo->update($data);
        $this->clearCache($basicInfo);

        Log::info('Academic record updated', [
            'auth_user_id'   => Auth::id(),
            'record_id'      => $academicInfo->id,
            'updated_fields' => array_keys($data),
            'ip'             => request()->ip(),
        ]);

        return $academicInfo->fresh();
    }

    public function deleteAcademicInfo(ApplicantAcademicInfo $academicInfo): bool
    {
        $basicInfo = $academicInfo->basicInfo;
        $documents = $academicInfo->documents ?? [];

        $this->deleteDocumentFiles($documents);

        $id = $academicInfo->id;
        $deleted = $academicInfo->delete();

        if ($deleted) {
            $this->clearCache($basicInfo);

            Log::info('Academic record deleted', [
                'auth_user_id' => Auth::id(),
                'record_id'    => $id,
                'ip'           => request()->ip(),
            ]);
        }

        return $deleted;
    }

    public function getDocument(ApplicantAcademicInfo $academicInfo, string $documentId): ?array
    {
        $documents = $academicInfo->documents ?? [];
        foreach ($documents as $doc) {
            if (isset($doc['id']) && $doc['id'] === $documentId) {
                return $doc;
            }
        }
        return null;
    }
}