<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\ApplicantBasicInfo;
use App\Models\ApplicationInfo;
use App\Models\Program;
use App\Models\User;
use App\Notifications\ApplicantSubmissionConfirmation;
use App\Services\Concerns\ClearsApplicantCache;
use App\Services\Concerns\ValidatesActiveAcademicTerm;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class ApplicationInfoService
{
    use ClearsApplicantCache, ValidatesActiveAcademicTerm;

    public function __construct(
        private RefereeInfoService $refereeService,
        private FileService $fileService
    ) {}


    /**
     * Create a new application
     */
    public function createApplication(User $user, array $data): ApplicationInfo
    {
        $basicInfo = $user->basicInfo;
        if (!$basicInfo) {
            throw new \Exception('Basic information must be completed first', 400);
        }

        $program = Program::where('code', $data['program_code'])->first();
        if (!$program) {
            throw ValidationException::withMessages([
                'program_code' => ['The selected program does not exist.'],
            ]);
        }

        $this->validateActiveAcademicTerm($data['term_id'], $program->code);

        $requirements = $this->fileService->processApplicationRequirements($data['requirements'], $basicInfo);

        $application = ApplicationInfo::create([
            'applicant_basic_info_id' => $basicInfo->id,
            'degree_program_id'       => $program->code,
            'term_id'                 => $data['term_id'],
            'future_plans'            => $data['future_plans'],
            'preferred_professors'    => $data['preferred_professors'] ?? null,
            'is_international'        => $data['is_international'],
            'is_psae_applicant'       => $data['is_psae_applicant'],
            'requirements'            => $requirements,
            'current_status'          => ApplicationStatus::DRAFT,
        ]);

        foreach ($data['referees'] as $refData) {
            $application->refereeInfos()->create([
                'name'        => $refData['name'],
                'email'       => $refData['email'],
                'position'    => $refData['position'],
                'institution' => $refData['institution'],
            ]);
        }

        $this->clearApplicationCache($basicInfo);
        Log::info('Application created', ['user_id' => auth()->id(), 'application_id' => $application->id]);

        return $application->load(['program', 'refereeInfos']);
    }

    public function getUserApplications(User $user)
    {
        $basicInfo = $user->basicInfo;
        if (!$basicInfo) {
            return collect([]);
        }

        $cacheKey = $this->getApplicationListCacheKey($basicInfo);
        $cacheTags = ['applicant', "applicant.{$basicInfo->id}"];

        return Cache::tags($cacheTags)->remember($cacheKey, 3600, function () use ($basicInfo) {
            return $basicInfo->applicationInfos()
                ->with(['program.facultyUnit.college', 'refereeInfos', 'term'])
                ->orderBy('created_at', 'desc')
                ->get();
        });
    }

    /**
     * Update all application details
     */
    public function updateApplication(ApplicationInfo $application, array $data): ApplicationInfo
    {
        $basicInfo = $application->basicInfo;

        $programCode = $data['program_code'] ?? $application->degree_program_id;
        $program = Program::where('code', $programCode)->first();
        if (!$program) {
            throw ValidationException::withMessages([
                'program_code' => ['The selected program does not exist.'],
            ]);
        }

        if (isset($data['term_id']) && $data['term_id'] !== $application->term_id) {
            $this->validateActiveAcademicTerm($data['term_id'], $program->code);
        } else {
            $this->validateActiveAcademicTerm($application->term_id, $program->code);
        }
        $data['degree_program_id'] = $program->code;
        unset($data['program_code']);

        $data['requirements'] = $this->fileService->syncApplicationRequirements(
            $application->requirements ?? [],
            $data['requirements'],
            $basicInfo
        );

        $this->refereeService->syncReferees($application, $data['referees']);
        unset($data['referees']);

        $application->update($data);
        $this->clearApplicationCache($basicInfo);

        Log::info('Application updated', ['user_id' => auth()->id(), 'application_id' => $application->id]);

        return $application->fresh()->load(['program', 'refereeInfos']);
    }

    /**
     * Update application referees
     */
    public function updateApplicationReferees(ApplicationInfo $application, array $data): ApplicationInfo
    {
        $originalReferees = $application->refereeInfos()->get()->keyBy('id');

        $this->refereeService->syncReferees($application, $data['referees']);
        $application->load('refereeInfos');

        foreach ($application->refereeInfos as $referee) {
            $original = $originalReferees->get($referee->id);
            $isNew = !$original;
            $emailChanged = $original && $original->email !== $referee->email;

            if ($isNew || $emailChanged) {
                $referee->generateToken();
                $this->refereeService->sendRefereeMail($referee, $application);
            }
        }

        // Clear cache if basicInfo exists
        if ($application->basicInfo) {
            $this->clearApplicationCache($application->basicInfo);
        }

        Log::info('Application referees updated', [
            'user_id'        => auth()->id(),
            'application_id' => $application->id,
        ]);

        return $application->fresh()->load('refereeInfos');
    }

    /**
     * Delete an application
     */
    public function deleteApplication(ApplicationInfo $application): bool
    {
        $basicInfo = $application->basicInfo;
        $this->fileService->deleteApplicationRequirementFiles($application->requirements ?? []);

        $id = $application->id;
        $deleted = $application->delete();

        if ($deleted) {
            $this->clearApplicationCache($basicInfo);
            Log::info('Application deleted', ['user_id' => auth()->id(), 'application_id' => $id]);
        }

        return $deleted;
    }

    /**
     * Submit application for screening
     */
    public function submitApplication(ApplicationInfo $application): ApplicationInfo
    {
        $application->load('refereeInfos.application.program');
        $this->validateActiveAcademicTerm($application->term_id, $application->degree_program_id);

        $application->update([
            'current_status' => ApplicationStatus::GS_SCREENING,
            'submitted_at'   => now(),
        ]);

        foreach ($application->refereeInfos as $referee) {
            $status = $referee->checkTokenStatus();
            $emailChanged = $referee->email !== $referee->token_email;
            $hasRecommendation = !empty($referee->recommendation);

            if ($status === 'referred' || $hasRecommendation) {
                continue;
            }

            if (!$emailChanged && $status === 'paused') {
                $referee->token_status = 'pending';
                $referee->save();
                continue;
            }

            $referee->generateToken();
            $this->refereeService->sendRefereeMail($referee, $application);
        }

        $this->clearApplicationCache($application->basicInfo);
        Mail::to($application->basicInfo->user->email)->send(new ApplicantSubmissionConfirmation($application));

        Log::info('Application submitted', ['user_id' => auth()->id(), 'application_id' => $application->id]);

        return $application->fresh();
    }

    /**
     * Withdraw submitted application
     */
    public function withdrawApplication(ApplicationInfo $application): ApplicationInfo
    {
        foreach ($application->refereeInfos as $referee) {
            if ($referee->token_status === 'pending') {
                $referee->pauseToken();
            }
        }

        $application->update([
            'current_status' => ApplicationStatus::DRAFT,
            'submitted_at'   => null,
        ]);

        $this->clearApplicationCache($application->basicInfo);
        Log::info('Application withdrawn', ['user_id' => auth()->id(), 'application_id' => $application->id]);

        return $application->fresh()->load('audits.user');
    }

    /**
     * Check if user has an application for a specific term
     */
    public function hasApplicationForTerm(User $user, int $termId): bool
    {
        $basicInfo = $user->basicInfo;
        if (!$basicInfo) {
            return false;
        }

        return $basicInfo->applicationInfos()
            ->where('term_id', $termId)
            ->whereNull('deleted_at')
            ->exists();
    }

    /**
     * Clear cache for an applicant.
     */
    protected function clearApplicationCache(ApplicantBasicInfo $basicInfo): void
    {
        $this->bumpApplicantCacheVersion($basicInfo);
    }
}