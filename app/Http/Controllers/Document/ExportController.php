<?php

namespace App\Http\Controllers\Document;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

use App\Services\ApplicationExportService;

class ExportController extends Controller
{
    public function __construct(
        private ApplicationExportService $exportService
    ) {}

    public function admissions(int $termId): StreamedResponse
    {
        return $this->exportService->streamAdmissionsCsv($termId);
    }

    public function gsApplications(int $termId): StreamedResponse
    {
        return $this->exportService->streamGsApplicationsCsv($termId);
    }

    public function gpmcApplications(Request $request, int $termId): StreamedResponse
    {
        return $this->exportService->streamGpmcApplicationsCsv(Auth::user(), $termId);
    }

    public function auditLogs(int $termId): StreamedResponse
    {
        return $this->exportService->streamAuditLogsCsv($termId);
    }
}