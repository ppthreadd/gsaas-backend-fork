<?php

namespace App\Http\Controllers\Application;

use App\Http\Controllers\Controller;
use App\Http\Requests\Applicant\ApplicationRequest;
use App\Http\Requests\Applicant\RefereeUpdateRequest;
use App\Http\Requests\Applicant\AdmissionResponseRequest;
use App\Http\Resources\ApplicantApplicationResource;
use App\Models\ApplicationInfo;
use App\Services\ApplicationInfoService;
use App\Services\ApplicationWorkflowService;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApplicationInfoController extends Controller
{
    public function __construct(
        private ApplicationInfoService $applicationService,
        private ApplicationWorkflowService $workflowService
    ) {}

    #[Authorize('viewAny', ApplicationInfo::class)]
    public function index(ApplicationRequest $request): JsonResponse
    {
        $user = Auth::user();
        $applications = $this->applicationService->getUserApplications($user);

        return response()->json([
            'status' => 'success',
            'data'   => ApplicantApplicationResource::collection($applications),
        ]);
    }

    #[Authorize('create', ApplicationInfo::class)]
    public function store(ApplicationRequest $request): JsonResponse
    {
        $user = Auth::user();
        $application = $this->applicationService->createApplication(
            $user,
            $request->validated()
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Application created successfully.',
            'data'    => new ApplicantApplicationResource($application),
        ], 201);
    }

    #[Authorize('update', 'applicationInfo')]
    public function update(ApplicationRequest $request, ApplicationInfo $applicationInfo): JsonResponse
    {
        $updated = $this->applicationService->updateApplication(
            $applicationInfo,
            $request->validated()
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Application updated successfully.',
            'data'    => new ApplicantApplicationResource($updated),
        ]);
    }

    public function updateReferees(RefereeUpdateRequest $request, ApplicationInfo $applicationInfo): JsonResponse
    {
        $updated = $this->applicationService->updateApplicationReferees(
            $applicationInfo,
            $request->validated()
        );

        return response()->json([
            'status'  => 'success',
            'message' => 'Referees updated successfully.',
            'data'    => new ApplicantApplicationResource($updated),
        ]);
    }

    #[Authorize('delete', 'applicationInfo')]
    public function destroy(ApplicationRequest $request, ApplicationInfo $applicationInfo): JsonResponse
    {
        $this->applicationService->deleteApplication($applicationInfo);

        return response()->json([
            'status'  => 'success',
            'message' => 'Application deleted successfully.',
        ]);
    }

    #[Authorize('submit', 'applicationInfo')]
    public function submit(ApplicationRequest $request, ApplicationInfo $applicationInfo): JsonResponse
    {
        $updated = $this->applicationService->submitApplication($applicationInfo);

        return response()->json([
            'status'  => 'success',
            'message' => 'Application submitted successfully.',
            'data'    => new ApplicantApplicationResource($updated),
        ]);
    }

    #[Authorize('withdraw', 'applicationInfo')]
    public function withdraw(ApplicationRequest $request, ApplicationInfo $applicationInfo): JsonResponse
    {
        $updated = $this->applicationService->withdrawApplication($applicationInfo);

        return response()->json([
            'status'  => 'success',
            'message' => 'Application withdrawn successfully.',
            'data'    => new ApplicantApplicationResource($updated),
        ]);
    }

    #[Authorize('acceptAdmission', 'applicationInfo')]
    public function acceptAdmission(AdmissionResponseRequest $request, ApplicationInfo $applicationInfo): JsonResponse
    {
        $validated = $request->validated();
        $validIdFile = $request->file('valid_id');

        $updated = $this->workflowService->acceptAdmission($applicationInfo, $validIdFile);

        return response()->json([
            'status'  => 'success',
            'message' => 'Admission accepted successfully.',
            'data'    => new ApplicantApplicationResource($updated),
        ]);
    }

    #[Authorize('declineAdmission', 'applicationInfo')]
    public function declineAdmission(AdmissionResponseRequest $request, ApplicationInfo $applicationInfo): JsonResponse
    {
        $updated = $this->workflowService->declineAdmission($applicationInfo);

        return response()->json([
            'status'  => 'success',
            'message' => 'Admission declined successfully.',
            'data'    => new ApplicantApplicationResource($updated),
        ]);
    }

    #[Authorize('deferAdmission', 'applicationInfo')]
    public function deferAdmission(AdmissionResponseRequest $request, ApplicationInfo $applicationInfo): JsonResponse
    {
        try {
            $user = Auth::user();

            // Verify applicant owns this application
            if ($applicationInfo->basicInfo->user_id !== $user->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to defer this application'
                ], 403);
            }

            $data = $request->validated();
            $paymentProof = $request->file('deferral_proof_of_payment');

            $updated = $this->workflowService->submitDeferralRequest($applicationInfo, $paymentProof);

            return response()->json([
                'status'  => 'success',
                'message' => 'Deferral request submitted successfully.',
                'data'    => new ApplicantApplicationResource($updated),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], (int) $e->getCode() ?: 422);
        }
    }

    #[Authorize('respondToAdmission', 'applicationInfo')]
    public function respondToAdmission(AdmissionResponseRequest $request, ApplicationInfo $applicationInfo): JsonResponse
    {
        $validated = $request->validated();
        $responseType = $validated['response_type'];

        match ($responseType) {
            'accept' => $this->acceptAdmission($request, $applicationInfo),
            'decline' => $this->declineAdmission($request, $applicationInfo),
            'defer' => $this->deferAdmission($request, $applicationInfo),
            default => throw new \InvalidArgumentException('Invalid response type'),
        };

        // Return the updated application
        return response()->json([
            'status'  => 'success',
            'message' => 'Admission response submitted successfully.',
            'data'    => new ApplicantApplicationResource($applicationInfo->fresh()),
        ]);
    }

    #[Authorize('viewAny', ApplicationInfo::class)]
    public function checkTermExists(Request $request, int $termId): JsonResponse
    {
        $user = Auth::user();
        $exists = $this->applicationService->hasApplicationForTerm($user, $termId);
        return response()->json(['exists' => $exists]);
    }

    /**
     * Submit response to deferred admission (accept/defer-again/decline)
     */
    public function respondToDeferral(AdmissionResponseRequest $request, ApplicationInfo $applicationInfo): JsonResponse
    {
        try {
            $user = Auth::user();

            // Verify applicant owns this application and it's deferred
            if ($applicationInfo->basicInfo->user_id !== $user->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You do not have permission to respond to this application'
                ], 403);
            }

            $data = $request->validated();
            $response = $data['response'];
            $validIdFile = $request->file('valid_id_file');
            $paymentProof = $request->file('deferral_proof_of_payment');

            match ($response) {
                'accept' => $this->workflowService->acceptEnrollmentAfterDeferral($applicationInfo, $validIdFile),
                'defer' => $this->workflowService->submitAnotherDeferralRequest($applicationInfo),
                'decline' => $this->workflowService->denyEnrollmentAfterDeferral($applicationInfo),
            };

            return response()->json([
                'status' => 'success',
                'data' => new ApplicantApplicationResource($applicationInfo->fresh()),
                'message' => "Your deferral response has been recorded: {$response}",
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'debug' => config('app.debug') ? $e->getMessage() : null
            ], (int) $e->getCode() ?: 422);
        }
    }
}