<?php

namespace App\Services;

use App\Enums\ProgramRole;
use App\Enums\ApplicationStatus;
use App\Models\ApplicationInfo;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ApplicationSearchService
{
    /**
     * Get all active applications for GS screening (exclude draft applications)
     */
    public function getApplicationsForGS(Request $request): LengthAwarePaginator
    {
        return $this->performSearch($request, null, ['draft']);
    }

    /**
     * Get all active applications for GPMC evaluation filtered by user's programs
     */
    public function getApplicationsForGPMC(Request $request, User $user): LengthAwarePaginator
    {
        $programCodes = $user->getProgramCodes();

        if (empty($programCodes)) {
            return new LengthAwarePaginator(
                collect(),
                0,  
                $request->input('per_page', 20),
                $request->input('page', 1)
            );
        }

        return $this->performSearch($request, $programCodes, ['draft'], true);
    }

    /**
     * Check if user has pending action on this application
     */
    public function hasPendingActionForGPMC(ApplicationInfo $application, User $user): bool
    {
        $programs = $user->programs ?? [];
        if (is_string($programs)) {
            $programs = json_decode($programs, true) ?? [];
        }

        $roleString = null;
        foreach ($programs as $program) {
            if (($program['id'] ?? null) === $application->degree_program_id) {
                $roleString = $program['role'] ?? null;
                break;
            }
        }

        if (!$roleString) {
            return false;
        }

        $isLeadership = in_array($roleString, ProgramRole::leadership(), true);

        if (!$isLeadership) {
            $hasAssessment = $application->gpmcAssessments
                ?->contains(fn($a) => $a->user_id === $user->id) ?? false;
            return !$hasAssessment;
        }

        if ($isLeadership) {
            return $application->current_status === ApplicationStatus::UNIT_REVIEWING;
        }

        return false;
    }

    /**
     * Perform search with filters and pagination
     */
    private function performSearch(
        Request $request,
        ?array $programCodes = null,
        array $excludeStatuses = ['draft'],
        bool $loadGpmcAssessments = false
    ): LengthAwarePaginator {
        $searchTerm = $request->input('search', '');
        $filters = $this->buildFilterConditions($request, $programCodes, $excludeStatuses);
        $filterString = implode(' AND ', $filters);

        $perPage = (int) $request->input('per_page', 20);

        $paginator = ApplicationInfo::search($searchTerm, function ($meilisearch, $query, $options) use ($filterString) {
            $options['filter'] = $filterString;
            return $meilisearch->search($query, $options);
        })->paginate($perPage);

        $items = $paginator->getCollection();

        $this->loadApplicationRelations($items, $loadGpmcAssessments);

        return $paginator;
    }

    /**
     * Build filter conditions for Meilisearch query
     */
    private function buildFilterConditions(
        Request $request,
        ?array $programCodes = null,
        array $excludeStatuses = ['draft']
    ): array {
        $filters = [];

        foreach ($excludeStatuses as $status) {
            $filters[] = "current_status != '{$status}'";
        }

        if ($programCodes !== null) {
            if (count($programCodes) === 1) {
                $filters[] = "program_code = '{$programCodes[0]}'";
            } else {
                $quoted = array_map(fn($code) => "'{$code}'", $programCodes);
                $filters[] = "program_code IN [" . implode(', ', $quoted) . "]";
            }
        }

        if ($status = $request->input('status')) {
            $filters[] = "current_status = '{$status}'";
        }
        if ($termId = $request->input('term_id')) {
            $filters[] = "term_id = {$termId}";
        }
        if ($programCode = $request->input('program_code')) {
            if ($programCodes === null || in_array($programCode, $programCodes)) {
                $filters[] = "program_code = '{$programCode}'";
            }
        }
        if ($collegeName = $request->input('college_name')) {
            $filters[] = "college_name = '{$collegeName}'";
        }
        if ($programLevel = $request->input('program_level')) {
            $filters[] = "program_level = '{$programLevel}'";
        }
        if ($isPsae = $request->input('is_psae_applicant')) {
            $filters[] = "is_psae_applicant = " . ($isPsae ? 'true' : 'false');
        }

        return $filters;
    }

    /**
     * Load related data for application items
     */
    private function loadApplicationRelations(Collection $items, bool $loadGpmcAssessments = false): void
    {
        $items->load([
            'term',
            'refereeInfos',
            'audits.user',
            'basicInfo.miscInfo',
            'basicInfo.addressInfo.zipCode.city.division.country',
            'basicInfo.contactInfos',
            'basicInfo.employmentInfos.zipCode.city.division.country',
            'basicInfo.organizationInfos',
            'basicInfo.scholarshipInfos',
            'basicInfo.publicationInfos',
            'basicInfo.academicInfos',
        ]);

        if ($loadGpmcAssessments) {
            $items->load('gpmcAssessments');
        }
    }
}
