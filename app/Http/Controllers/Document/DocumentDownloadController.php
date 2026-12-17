<?php

namespace App\Http\Controllers\Document;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

use App\Models\ApplicantAcademicInfo;
use App\Models\ApplicationInfo;
use App\Services\AcademicInfoService;
use App\Services\FileService;

class DocumentDownloadController extends Controller
{
    public function __construct(
        private AcademicInfoService $academicService,
        private FileService $fileService
    ) {}

    public function downloadAcademicDocument(
        Request $request,
        ApplicantAcademicInfo $academicInfo,
        string $documentId
    ): StreamedResponse {
        $user    = Auth::user();
        $isOwner = $academicInfo->basicInfo->user_id === $user->id;
        $isEvaluator = $user->user_type && $user->user_type->isEvaluator();

        if (!$isOwner && !$isEvaluator) {
            abort(403, 'Unauthorized access to document.');
        }

        $document = $this->academicService->getDocument($academicInfo, $documentId);

        if (!$document || empty($document['path'])) {
            abort(404, 'Document not found.');
        }

        if (!Storage::disk('public')->exists($document['path'])) {
            abort(404, 'File not found on server.');
        }

        return Storage::disk('public')->download(
            $document['path'],
            $document['original_name'] ?? basename($document['path'])
        );
    }

    public function downloadApplicationDocument(
        Request $request,
        ApplicationInfo $application,
        string $documentId
    ): StreamedResponse {
        $user    = Auth::user();
        $isOwner = $user->basicInfo
            && $application->applicant_basic_info_id === $user->basicInfo->id;
        $isEvaluator = $user->user_type && $user->user_type->isEvaluator();

        if (!$isOwner && !$isEvaluator) {
            abort(403, 'Unauthorized access to document.');
        }

        $document = $this->findRequirement($application, $documentId);

        if (!$document || empty($document['path'])) {
            abort(404, 'Document not found.');
        }

        if (!Storage::disk('public')->exists($document['path'])) {
            abort(404, 'File not found on server.');
        }

        return Storage::disk('public')->download(
            $document['path'],
            $document['original_name'] ?? basename($document['path'])
        );
    }

    public function downloadAcademicDocumentSigned(
        Request $request,
        ApplicantAcademicInfo $academicInfo,
        string $documentId
    ): StreamedResponse {
        if (!$request->hasValidSignature()) {
            abort(401, 'Invalid or expired signed URL.');
        }

        $document = $this->academicService->getDocument($academicInfo, $documentId);

        if (!$document || empty($document['path'])) {
            abort(404, 'Document not found.');
        }

        if (!Storage::disk('public')->exists($document['path'])) {
            abort(404, 'File not found on server.');
        }

        return Storage::disk('public')->download(
            $document['path'],
            $document['original_name'] ?? basename($document['path'])
        );
    }

    public function downloadApplicationDocumentSigned(
        Request $request,
        ApplicationInfo $application,
        string $documentId
    ): StreamedResponse {
        if (!$request->hasValidSignature()) {
            abort(401, 'Invalid or expired signed URL.');
        }

        $document = $this->findRequirement($application, $documentId);

        if (!$document || empty($document['path'])) {
            abort(404, 'Document not found.');
        }

        if (!Storage::disk('public')->exists($document['path'])) {
            abort(404, 'File not found on server.');
        }

        return Storage::disk('public')->download(
            $document['path'],
            $document['original_name'] ?? basename($document['path'])
        );
    }

    // Inlined from FileService — it's a one-liner array search, not a service concern
    private function findRequirement(ApplicationInfo $application, string $documentId): ?array
    {
        return collect($application->requirements ?? [])->firstWhere('id', $documentId);
    }
}