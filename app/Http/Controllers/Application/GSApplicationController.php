<?php

namespace App\Http\Controllers\Application;

use App\Http\Controllers\Controller;
use App\Http\Requests\GS\ApplicationScreeningRequest;
use App\Http\Requests\GS\DeanFinalizeRequest;
use App\Http\Resources\EvaluatorApplicationResource;
use App\Models\ApplicationInfo;
use App\Services\ApplicationInfoService;
use App\Services\ApplicationWorkflowService;
use App\Services\ApplicationSearchService;
use App\Services\ApplicationReportService;
use App\Services\FileService;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\GS\ApplicationStatReportRequest;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GSApplicationController extends Controller
{
    public function __construct(
        private ApplicationInfoService $applicationService,
        private ApplicationWorkflowService $workflowService,
        private ApplicationSearchService $searchService,
        private ApplicationReportService $reportService,
        private FileService $fileService
    ) {}

    #[Authorize('recommend', 'applicationInfo')]
    public function gsRecommend(ApplicationScreeningRequest $request, ApplicationInfo $applicationInfo): JsonResponse
    {
        $validated = $request->validated();
        $remarks = $validated['applicant_remarks'] ?? null;
        $updated = $this->workflowService->recommendApplicationToGPMC($applicationInfo, $remarks);

        return response()->json([
            'status'  => 'success',
            'message' => 'Application recommended to GPMC.',
            'data'    => new EvaluatorApplicationResource($updated),
        ]);
    }

    #[Authorize('return', 'applicationInfo')]
    public function gsReturn(ApplicationScreeningRequest $request, ApplicationInfo $applicationInfo): JsonResponse
    {
        $validated = $request->validated();
        $remarks = $validated['applicant_remarks'];
        $updated = $this->workflowService->returnApplicationToApplicant($applicationInfo, $remarks);

        return response()->json([
            'status'  => 'success',
            'message' => 'Application returned to applicant.',
            'data'    => new EvaluatorApplicationResource($updated),
        ]);
    }

    #[Authorize('deanFinalize', 'applicationInfo')]
    public function deanFinalize(DeanFinalizeRequest $request, ApplicationInfo $applicationInfo): JsonResponse
    {
        $updated = $this->workflowService->deanFinalize(
            $applicationInfo,
            $request->validated()
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Final admission decision recorded.',
            'data'    => new EvaluatorApplicationResource($updated),
        ]);
    }

    #[Authorize('search', ApplicationInfo::class)]
    public function searchApplications(Request $request): JsonResponse
    {
        $paginator = $this->searchService->getApplicationsForGS($request);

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

    #[Authorize('rescind', 'applicationInfo')]
    public function rescindToGSScreening(ApplicationInfo $applicationInfo): JsonResponse
    {
        $updated = $this->workflowService->rescindApplication($applicationInfo);

        return response()->json([
            'status'  => 'success',
            'message' => 'Application rescinded and returned to GS screening.',
            'data'    => new EvaluatorApplicationResource($updated),
        ]);
    }

    #[Authorize('rescind', 'applicationInfo')]
    public function rescindApplicantDecision(ApplicationInfo $applicationInfo): JsonResponse
    {
        $updated = $this->workflowService->rescindApplicantDecision($applicationInfo);

        return response()->json([
            'status'  => 'success',
            'message' => 'Applicant decision rescinded. Application is now back to Admitted status.',
            'data'    => new EvaluatorApplicationResource($updated),
        ]);
    }

    #[Authorize('search', ApplicationInfo::class)]
    public function applicationsReport(ApplicationStatReportRequest $request): JsonResponse
    {
        $stats = $this->reportService->gsApplicationStatistics($request);

        return response()->json([
            'status' => 'success',
            'data'   => $stats,
        ]);
    }

    #[Authorize('respondDeferral', 'applicationInfo')]
    public function acceptDeferral(ApplicationInfo $applicationInfo): JsonResponse
    {
        $updated = $this->workflowService->acceptDeferralRequest($applicationInfo);
        
        return response()->json([
            'status' => 'success',
            'message' => 'Application deferral accepted.',
            'data'   => new EvaluatorApplicationResource($updated),
        ]);
    }
}