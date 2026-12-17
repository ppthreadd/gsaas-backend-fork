<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\ApplicationInfo;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ApplicationPolicy
{
    private function isApplicant(User $user): bool
    {
        return $user->user_type === UserRole::APPLICANT;
    }

    private function isGS(User $user): bool
    {
        return $user->user_type === UserRole::GS;
    }

    private function isGPMC(User $user): bool
    {
        return $user->user_type === UserRole::GPMC;
    }

    private function isOwner(User $user, ApplicationInfo $application): bool
    {
        return $application->basicInfo?->user_id === $user->id;
    }

    private function isDraftApplication(ApplicationInfo $application): bool
    {
        return in_array($application->current_status, [
            ApplicationStatus::DRAFT,
            ApplicationStatus::GS_RETURNED,
        ]);
    }

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->basicInfo()->exists();
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ApplicationInfo $applicationInfo): bool
    {
        if ($this->isGS($user) || $this->isGPMC($user)) {
            return true;
        }
        return $this->isOwner($user, $application);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $this->isApplicant($user) && $user->basicInfo()->exists();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ApplicationInfo $applicationInfo): bool
    {
        if (!$this->isOwner($user, $application)) {
            return false;
        }

        return $this->isDraftApplication($applicationInfo);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ApplicationInfo $applicationInfo): bool
    {
        if (!$this->isOwner($user, $application)) {
            return false;
        }

        return $this->isDraftApplication($applicationInfo);
    }

    /**
     * Determine whether the user can submit the application.
     */
    public function submit(User $user, ApplicationInfo $application): bool
    {
        if (!$this->isOwner($user, $application)) {
            return false;
        }

        return $this->isDraftApplication($applicationInfo);
    }

    /**
     * Determine whether the user can withdraw the application.
     */
    public function withdraw(User $user, ApplicationInfo $application): bool
    {
        if (!$this->isOwner($user, $application)) {
            return false;
        }

        return $application->current_status === ApplicationStatus::GS_SCREENING;
    }

    /**
     * Determine whether the user can search applications (GS staff).
     */
    public function search(User $user): bool
    {
        return $this->isGS($user) || $this->isGPMC($user);
    }

    /**
     * Determine whether the user can recommend an application to GPMC.
     */
    public function recommend(User $user, ApplicationInfo $application): bool
    {
        return $this->isGS($user) &&
            $application->current_status === ApplicationStatus::GS_SCREENING;
    }

    /**
     * Determine whether the user can return an application to the applicant.
     */
    public function returnApplication(User $user, ApplicationInfo $application): bool
    {
        return $this->isGS($user) &&
            $application->current_status === ApplicationStatus::GS_SCREENING;
    }

    /**
     * Determine if a GS user can finalize an application (Dean's final review).
     */
    public function deanFinalize(User $user, ApplicationInfo $application): bool
    {
        if (!$this->isGS($user)) {
            return false;
        }

        $excluded = [
            ApplicationStatus::DRAFT,
            ApplicationStatus::GS_SCREENING,
            ApplicationStatus::GS_RETURNED,
            ApplicationStatus::UNIT_REVIEWING,
        ];

        return !in_array($application->current_status, $excluded);
    }

    /**
     * Determine whether the user can return an application to the applicant.
     */
    public function evaluate(User $user, ApplicationInfo $application): bool
    {
        return $this->isGPMC($user) &&
            $application->current_status === ApplicationStatus::UNIT_REVIEWING;
    }

    /**
     * Determine whether the user can return an application to the applicant.
     */
    public function finalize(User $user, ApplicationInfo $application): bool
    {
        return $this->isGPMC($user) &&
            $application->current_status === ApplicationStatus::UNIT_REVIEWING || $application->current_status === ApplicationStatus::GS_FINAL_REVIEW;
    }

    /**
     * Determine whether the user can rescind an application back to GS screening.
     */
    public function rescind(User $user, ApplicationInfo $application): bool
    {
        return $this->isGS($user) &&
            $application->current_status === ApplicationStatus::UNIT_REVIEWING;
    }

    /**
     * Determine whether the user can accept an admission.
     */
    public function acceptAdmission(User $user, ApplicationInfo $application): bool
    {
        return $this->isApplicant($user) &&
            $this->isOwner($user, $application) &&
            $application->current_status === ApplicationStatus::ADMITTED;
    }

    /**
     * Determine whether the user can decline an admission.
     */
    public function declineAdmission(User $user, ApplicationInfo $application): bool
    {
        return $this->isApplicant($user) &&
            $this->isOwner($user, $application) &&
            $application->current_status === ApplicationStatus::ADMITTED;
    }

    /**
     * Determine whether the user can defer an admission.
     */
    public function deferAdmission(User $user, ApplicationInfo $application): bool
    {
        return $this->isApplicant($user) &&
            $this->isOwner($user, $application) &&
            $application->current_status === ApplicationStatus::ADMITTED;
    }

    /**
     * Determine whether the user can respond to a deferral request.
     */
    public function respondDeferral(User $user, ApplicationInfo $application): bool
    {
        return $this->isGS($user) &&
            $application->current_status === ApplicationStatus::DEFER_REQUEST;
    }

    /**
     * Determine whether the user can respond to an admission (accept, decline, or defer).
     */
    public function respondToAdmission(User $user, ApplicationInfo $application): bool
    {
        return $this->acceptAdmission($user, $application) ||
            $this->declineAdmission($user, $application) ||
            $this->deferAdmission($user, $application);
    }
    
    // /**
    //  * Determine whether the user can restore the model.
    //  */
    // public function restore(User $user, ApplicationInfo $applicationInfo): bool
    // {
    //     return false;
    // }

    // /**
    //  * Determine whether the user can permanently delete the model.
    //  */
    // public function forceDelete(User $user, ApplicationInfo $applicationInfo): bool
    // {
    //     return false;
    // }
}
