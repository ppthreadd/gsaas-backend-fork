<?php

namespace App\Http\Controllers\Application;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use App\Http\Resources\EvaluatorApplicationResource;
use App\Http\Requests\GS\ApplicationStatReportRequest;
use App\Services\ApplicationReportService;
use App\Services\ApplicationInfoService;
use App\Services\ApplicationWorkflowService;
use App\Services\ApplicationSearchService;
use App\Services\FileService;
use App\Models\User;
use App\Models\ApplicationInfo;
use App\Models\ApplicantBasicInfo;
use App\Models\ApplicationRefereeInfo;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GPMCApplicationController extends Controller
{
    public function __construct(
        private ApplicationInfoService $applicationService,
        private ApplicationWorkflowService $workflowService,
        private ApplicationSearchService $searchService,
        private ApplicationReportService $reportService,
        private FileService $fileService
    ) {}

    #[Authorize('search', ApplicationInfo::class)]
    public function search(Request $request): JsonResponse
    {
        $user = Auth::user();
        $paginator = $this->searchService->getApplicationsForGPMC($request, $user);

        return response()->json([
            'status' => 'success',
            'data'   => EvaluatorApplicationResource::collection($paginator),
            'links'  => [
                'first' => $paginator->url(1),
                'last'  => $paginator->url($paginator->lastPage()),
                'prev'  => $paginator->previousPageUrl(),
                'next'  => $paginator->nextPageUrl(),
            ],
            'meta'   => [
                'current_page' => $paginator->currentPage(),
                'from'         => $paginator->firstItem(),
                'last_page'    => $paginator->lastPage(),
                'path'         => $paginator->path(),
                'per_page'     => $paginator->perPage(),
                'to'           => $paginator->lastItem(),
                'total'        => $paginator->total(),
            ],
        ]);
    }

    #[Authorize('evaluate', ApplicationInfo::class)]
    public function gpmcEvaluate(Request $request, $id)
    {
        $application = ApplicationInfo::findOrFail($id);

        $validated = $request->validate([
            'suggested_recommendation' => 'required|string',
            'remarks'              => 'nullable|string'
        ]);

        try {
            $result = $this->workflowService->gpmcEvaluate($application, $validated);
            return response()->json(['message' => 'Feedback submitted successfully', 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    #[Authorize('finalize', ApplicationInfo::class)]
    public function gpmcFinalize(Request $request, $id)
    {
        $application = ApplicationInfo::findOrFail($id);

        $validated = $request->validate([
            'admission_recommendation'  => 'required|string',
            'recommended_adviser_name'  => 'required_unless:admission_recommendation,denied|string',
            'recommended_adviser_email' => 'required_unless:admission_recommendation,denied|email',
            'unit_remarks' => [
                'nullable',
                'string',
                'required_if:admission_recommendation,probationary',
                'required_if:admission_recommendation,provisional'
            ]
        ]);

        try {
            $result = $this->workflowService->gpmcFinalize($application, $validated);
            return response()->json(['message' => 'Final recommendation submitted', 'data' => $result]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    #[Authorize('search', ApplicationInfo::class)]
    public function applicationsReport(ApplicationStatReportRequest $request): JsonResponse
    {
        $user = Auth::user();
        $stats = $this->reportService->gpmcApplicationStatistics($request, $user);

        return response()->json([
            'status' => 'success',
            'data'   => $stats,
        ]);
    }

    #[Authorize('search', ApplicationInfo::class)]
    public function applicationsCsv(Request $request): StreamedResponse
    {
        $request->validate(['term_id' => 'required|integer|exists:academic_terms,id']);

        $user = Auth::user();
        return $this->fileService->exportGpmcApplicationsCsv($user, (int) $request->input('term_id'));
    }
}