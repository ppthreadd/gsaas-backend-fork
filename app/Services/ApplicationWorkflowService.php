<?php

namespace App\Services;

use App\Enums\ProgramRole;
use App\Enums\ApplicationStatus;
use App\Enums\AdmissionRecommendation;
use App\Models\ApplicationInfo;
use App\Models\ApplicationGPMCAssessment;
use App\Notifications\ApplicantSubmissionConfirmation;
use App\Notifications\ApplicationScreenedNotification;
use App\Notifications\ApplicationReturnedNotification;
use App\Notifications\EvaluatedByUnitNotification;
use App\Notifications\AdmittedNotification;
use App\Notifications\DeniedAdmissionNotification;
use App\Services\Concerns\ClearsApplicantCache;
use App\Services\Concerns\ClearsReportsCache;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ApplicationWorkflowService
{
    use ClearsApplicantCache, ClearsReportsCache;

    public function __construct(
        private FileService $fileService
    ) {}

    /**
     * Recommend application to GPMC after GS screening
     */
    public function recommendApplicationToGPMC(ApplicationInfo $application, ?string $applicantRemarks): ApplicationInfo
    {
        $application->update([
            'current_status'    => ApplicationStatus::UNIT_REVIEWING,
            'applicant_remarks' => $applicantRemarks,
        ]);

        $this->clearApplicationCache($application);
        Mail::to($application->basicInfo->user->email)->send(new ApplicationScreenedNotification($application));

        Log::info('Application sent to GPMC', ['user_id' => Auth::id(), 'application_id' => $application->id]);

        return $application->fresh();
    }

    /**
     * Return application to applicant for revisions
     */
    public function returnApplicationToApplicant(ApplicationInfo $application, string $applicantRemarks): ApplicationInfo
    {
        $application->update([
            'current_status'    => ApplicationStatus::GS_RETURNED,
            'applicant_remarks' => $applicantRemarks,
        ]);

        $this->clearApplicationCache($application);
        Mail::to($application->basicInfo->user->email)->send(new ApplicationReturnedNotification($application));

        Log::info('Application returned to Applicant', ['user_id' => Auth::id(), 'application_id' => $application->id]);

        return $application->fresh()->load('audits.user');
    }

    /**
     * Dean finalize admission decision
     */
    public function deanFinalize(ApplicationInfo $application, array $data): ApplicationInfo
    {
        $user = Auth::user();

        $excluded = [
            ApplicationStatus::DRAFT,
            ApplicationStatus::GS_SCREENING,
            ApplicationStatus::GS_RETURNED,
            ApplicationStatus::UNIT_REVIEWING,
        ];
        if (in_array($application->current_status, $excluded)) {
            throw new \Exception('Application cannot be finalized at this stage.', 422);
        }

        $finalRemarks = $data['final_remarks'] ?? null;
        $newStatus = $data['admission_status'] === AdmissionRecommendation::DENIED->value
            ? ApplicationStatus::DENIED
            : ApplicationStatus::ADMITTED;

        $application->update([
            'admission_status'  => $data['admission_status'],
            'adviser_name'      => $data['adviser_name'] ?? null,
            'adviser_email'     => $data['adviser_email'] ?? null,
            'final_remarks'     => $finalRemarks,
            'current_status'    => $newStatus,
        ]);

        $this->clearApplicationCache($application);
        Log::info('Dean final review completed', [
            'user_id'           => $user->id,
            'application_id'    => $application->id,
            'admission_status'  => $data['admission_status'],
        ]);

        // Send appropriate notification based on admission status
        $applicationFresh = $application->fresh();
        if ($newStatus === ApplicationStatus::ADMITTED) {
            Mail::to($applicationFresh->basicInfo->user->email)->send(new AdmittedNotification($applicationFresh));
        } elseif ($newStatus === ApplicationStatus::DENIED) {
            Mail::to($applicationFresh->basicInfo->user->email)->send(new DeniedAdmissionNotification($applicationFresh));
        }

        $this->clearReportsCache();
        return $applicationFresh->load('audits.user');
    }

    /**
     * GS rescinds the applicant's post-admission decision (enrolled, declined, deferred, defer request)
     * Reverts the application status back to ADMITTED and clears any deferment information.
     */
    public function rescindApplicantDecision(ApplicationInfo $application): ApplicationInfo
    {
        $allowedStatuses = [
            ApplicationStatus::ENROLLED,
            ApplicationStatus::DECLINED,
            ApplicationStatus::DEFERRED,
            ApplicationStatus::DEFER_REQUEST,
        ];

        if (!in_array($application->current_status, $allowedStatuses)) {
            throw new \Exception('Application is not in a rescindable status.', 422);
        }

        $previousStatus = $application->current_status;

        $application->update([
            'current_status'   => ApplicationStatus::ADMITTED,
            'original_term_id' => null,
            'defer_to_term_id' => null,
        ]);

        $this->clearApplicationCache($application);

        Log::info('GS rescinded applicant decision', [
            'user_id'          => Auth::id(),
            'application_id'   => $application->id,
            'previous_status'  => $previousStatus->value,
            'new_status'       => ApplicationStatus::ADMITTED->value,
        ]);

        return $application->fresh();
    }

    /**
     * Accept admission offer
     */
    public function acceptAdmission(ApplicationInfo $application, ?UploadedFile $validIdFile = null): ApplicationInfo
    {
        // Validate re-enrollment deadline if application was deferred
        // Note: deadline is dynamically calculated from the defer_to_term's admission_response_deadline
        // so any changes GS makes to the term's deadline are immediately reflected
        $effectiveDeadline = $application->re_enrollment_deadline;
        if (!is_null($effectiveDeadline)) {
            if (now()->isAfter($effectiveDeadline)) {
                throw new \Exception(
                    'Re-enrollment deadline has passed. You can no longer enroll for this term.',
                    422
                );
            }
        }

        $updateData = [
            'current_status' => ApplicationStatus::ENROLLED,
        ];

        if ($validIdFile) {
            $validIdDocument = $this->fileService->processValidIdFile($validIdFile, $application->basicInfo);
            $requirements = $application->requirements ?? [];
            $requirements = array_merge($requirements, $validIdDocument);
            $updateData['requirements'] = $requirements;
        }

        $application->update($updateData);

        $this->clearApplicationCache($application);
        Log::info('Application admission accepted', [
            'user_id'        => Auth::id(),
            'application_id' => $application->id,
            'has_valid_id'   => !empty($validIdFile),
            'was_deferred'   => !is_null($application->original_term_id),
            'deadline_was_enforced' => !is_null($effectiveDeadline),
        ]);

        return $application->fresh();
    }

    /**
     * Decline admission offer
     */
    public function declineAdmission(ApplicationInfo $application): ApplicationInfo
    {
        $application->update([
            'current_status' => ApplicationStatus::DECLINED,
        ]);

        $this->clearApplicationCache($application);
        Log::info('Application admission declined', [
            'user_id'        => Auth::id(),
            'application_id' => $application->id,
        ]);

        return $application->fresh();
    }

    /**
     * Submit deferral request (applicant action)
     * Applicant submits deferral with payment proof → status becomes DEFER_REQUEST
     */
    public function submitDeferralRequest(ApplicationInfo $application, ?UploadedFile $paymentProof = null): ApplicationInfo
    {
        // Set original term if not already set
        if (is_null($application->original_term_id)) {
            $application->original_term_id = $application->term_id;
        }

        $updateData = [
            'current_status'   => ApplicationStatus::DEFER_REQUEST,
            'original_term_id' => $application->original_term_id,
        ];

        // Store payment proof if provided
        if ($paymentProof) {
            $paymentProofDocument = $this->fileService->processDefermentPaymentFile(
                $paymentProof,
                $application->basicInfo
            );
            $requirements = $application->requirements ?? [];
            $requirements = array_merge($requirements, $paymentProofDocument);
            $updateData['requirements'] = $requirements;
        }

        $application->update($updateData);

        $this->clearApplicationCache($application);
        Log::info('Deferral request submitted by applicant', [
            'user_id'          => Auth::id(),
            'application_id'   => $application->id,
            'original_term_id' => $application->original_term_id,
            'has_payment_proof' => !is_null($paymentProof),
        ]);

        return $application->fresh();
    }

    /**
     * Accept deferral request (GS action)
     * GS accepts the deferral request → status becomes deferred
     */
    public function acceptDeferralRequest(ApplicationInfo $application): ApplicationInfo
    {
        $application->update([
            'current_status' => ApplicationStatus::DEFERRED,
        ]);

        $this->clearApplicationCache($application);
        Log::info('Deferral request accepted by GS', [
            'user_id'        => Auth::id(),
            'application_id' => $application->id,
            'original_term'  => $application->originalTerm?->getLabel(),
        ]);

        return $application->fresh();
    }

    /**
     * GPMC member evaluate and provide feedback
     */
    public function gpmcEvaluate(ApplicationInfo $application, array $data): ApplicationGPMCAssessment
    {
        $user = Auth::user();
        $programs = $user->programs ?? [];
        if (is_string($programs)) {
            $programs = json_decode($programs, true) ?? [];
        }

        // Verify user is assigned to this program
        $hasRole = false;
        foreach ($programs as $program) {
            if (($program['id'] ?? null) === $application->degree_program_id) {
                $hasRole = true;
                break;
            }
        }

        if (!$hasRole) {
            throw new \Exception('You are not assigned to this program.', 403);
        }

        $assessment = ApplicationGPMCAssessment::updateOrCreate(
            [
                'application_info_id' => $application->id,
                'user_id'             => $user->id,
            ],
            [
                'suggested_recommendation' => $data['suggested_recommendation'],
                'remarks'                  => $data['remarks'] ?? null,
            ]
        );

        Log::info('GPMC evaluation submitted', [
            'user_id'         => $user->id,
            'application_id'  => $application->id,
            'assessment_id'   => $assessment->id,
        ]);
        $this->clearApplicationCache($application);
        return $assessment;
    }

    /**
     * GPMC chair/co-chair finalize admission recommendation
     */
    public function gpmcFinalize(ApplicationInfo $application, array $data): ApplicationInfo
    {
        $user = Auth::user();

        $programs = $user->programs ?? [];
        if (is_string($programs)) {
            $programs = json_decode($programs, true) ?? [];
        }

        // Verify user has leadership role in the program
        $roleString = null;
        foreach ($programs as $program) {
            if (($program['id'] ?? null) === $application->degree_program_id) {
                $roleString = $program['role'] ?? null;
                break;
            }
        }

        $role = ProgramRole::tryFrom($roleString);
        if (!$role || !$role->isLeadership()) {
            throw new \Exception('Only chair or co-chair can finalize this application.', 403);
        }

        if ($application->current_status !== ApplicationStatus::UNIT_REVIEWING && 
            $application->current_status !== ApplicationStatus::GS_FINAL_REVIEW) {
            throw new \Exception('Application must be in unit review status to finalize.', 422);
        }

        $application->update([
            'admission_recommendation'  => $data['admission_recommendation'],
            'recommended_adviser_name'  => $data['recommended_adviser_name'] ?? null,
            'recommended_adviser_email' => $data['recommended_adviser_email'] ?? null,
            'unit_remarks'              => $data['unit_remarks'] ?? null,
            'current_status'            => ApplicationStatus::GS_FINAL_REVIEW,
        ]);

        $this->clearApplicationCache($application);
        Log::info('GPMC final recommendation submitted', [
            'user_id'        => $user->id,
            'application_id' => $application->id,
        ]);

        $applicationFresh = $application->fresh();
        Mail::to($applicationFresh->basicInfo->user->email)->send(new EvaluatedByUnitNotification($applicationFresh));

        return $applicationFresh->load('audits.user');
    }

    /**
     * Rescind application back to GS screening stage
     */
    public function rescindApplication(ApplicationInfo $application): ApplicationInfo
    {
        $application->update([
            'current_status'    => ApplicationStatus::GS_SCREENING,
            'applicant_remarks' => null,
        ]);

        $this->clearApplicationCache($application);
        Log::info('Application rescinded back to GS screening', [
            'user_id'        => Auth::id(),
            'application_id' => $application->id,
        ]);

        return $application->fresh();
    }

    /**
     * Accept enrollment after deferral (applicant action)
     * Deferred applicant accepts enrollment within 1 year from original admission deadline
     * Sets defer_to_term_id to the nearest available term matching frequency
     */
    public function acceptEnrollmentAfterDeferral(ApplicationInfo $application, ?UploadedFile $validIdFile = null): ApplicationInfo
    {
        // Ensure application is deferred
        if ($application->current_status !== ApplicationStatus::DEFERRED) {
            throw new \Exception('Application is not in deferred status.', 422);
        }

        // Validate 1-year deadline from original term's admission response deadline
        $deadline = $application->re_enrollment_deadline;
        if (!$deadline || now()->isAfter($deadline)) {
            throw new \Exception(
                'Re-enrollment deadline has passed (1 year from original admission deadline). You must submit a new application.',
                422
            );
        }

        // Find the nearest term where admission deadline hasn't passed (cant quite implement the 2 sem-3 trimester thing lmao)
        $originalTerm = $application->originalTerm ?? $application->term;
        $applicableFrequency = $originalTerm->frequency;

        $nearestTerm = \App\Models\AcademicTerm::where('frequency', $applicableFrequency)
            ->where('admission_response_deadline', '>', now())
            ->where('status', '!=', 'closed')
            ->orderBy('admission_response_deadline')
            ->first();

        if (!$nearestTerm) {
            throw new \Exception(
                'No available enrollment terms found for your program frequency. Please contact the graduate school.',
                422
            );
        }

        $updateData = [
            'current_status'   => ApplicationStatus::ENROLLED,
            'defer_to_term_id' => $nearestTerm->id,
        ];

        if ($validIdFile) {
            $validIdDocument = $this->fileService->processValidIdFile($validIdFile, $application->basicInfo);
            $requirements = $application->requirements ?? [];
            $requirements = array_merge($requirements, $validIdDocument);
            $updateData['requirements'] = $requirements;
        }

        $application->update($updateData);

        $this->clearApplicationCache($application);
        Log::info('Application enrollment accepted after deferral', [
            'user_id'        => Auth::id(),
            'application_id' => $application->id,
            'original_term'  => $application->originalTerm?->getLabel(),
            'enrolled_term'  => $nearestTerm->getLabel(),
            'has_valid_id'   => !is_null($validIdFile),
        ]);

        return $application->fresh();
    }

    /**
     * Submit another deferral request (applicant action on already deferred application)
     * Deferred applicant wants to defer again → status becomes DEFER_REQUEST
     * Waits for GS to accept before becoming DEFERRED again
     */
    public function submitAnotherDeferralRequest(ApplicationInfo $application): ApplicationInfo
    {
        // Ensure application is deferred
        if ($application->current_status !== ApplicationStatus::DEFERRED) {
            throw new \Exception('Application is not in deferred status.', 422);
        }

        $application->update([
            'current_status' => ApplicationStatus::DEFER_REQUEST,
        ]);

        $this->clearApplicationCache($application);
        Log::info('Another deferral request submitted', [
            'user_id'        => Auth::id(),
            'application_id' => $application->id,
            'original_term'  => $application->originalTerm?->getLabel(),
        ]);

        return $application->fresh();
    }

    /**
     * Decline enrollment after deferral
     * Ends the application process after deferral period
     */
    public function denyEnrollmentAfterDeferral(ApplicationInfo $application): ApplicationInfo
    {
        // Ensure application is deferred
        if ($application->current_status !== ApplicationStatus::DEFERRED) {
            throw new \Exception('Application is not in deferred status.', 422);
        }

        $application->update([
            'current_status' => ApplicationStatus::DECLINED,
        ]);

        $this->clearApplicationCache($application);
        Log::info('Application enrollment declined after deferral', [
            'user_id'        => Auth::id(),
            'application_id' => $application->id,
            'deferred_to_term' => $application->deferToTerm?->getLabel(),
        ]);

        return $application->fresh();
    }

    /**
     * Clear cache for application and related data (invalidates the
     * applicant's cached application-list — see ClearsApplicantCache).
     */
    protected function clearApplicationCache(ApplicationInfo $application): void
    {
        $this->bumpApplicantCacheVersion($application->basicInfo);
    }

    /**
     * Clear reports cache.
     */
    protected function clearReportsCache(): void
    {
        $this->bumpReportsCacheVersion();
    }
}