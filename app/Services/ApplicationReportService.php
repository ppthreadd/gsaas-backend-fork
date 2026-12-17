<?php

namespace App\Services;

use App\Models\User;
use App\Models\ApplicationInfo;
use App\Services\Concerns\ClearsReportsCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ApplicationReportService
{
    use ClearsReportsCache;

    public function gsApplicationStatistics(Request $request): array
    {
        $termId = $request->input('term_id');
        $version = $this->getReportsCacheVersion();
        $cacheKey = "report:applications:term_{$termId}:v{$version}:"
                    . md5(json_encode($request->only(['program_code', 'college_name', 'program_level'])));

        return Cache::remember($cacheKey, 600, function () use ($request, $termId) {
            $query = ApplicationInfo::where('term_id', $termId)
                ->whereNotNull('admission_status')
                ->with(['program' => fn($q) => $q->select('code', 'label', 'level')])
                ->join('applicant_basic_info', 'application_info.applicant_basic_info_id', '=', 'applicant_basic_info.id')
                ->select('application_info.*', 'applicant_basic_info.sex', 'applicant_basic_info.citizenship');

            if ($programCode = $request->input('program_code')) {
                $query->where('application_info.degree_program_id', $programCode);
            }
            if ($collegeName = $request->input('college_name')) {
                $query->whereHas('program.facultyUnit.college', fn($q) => $q->where('name', $collegeName));
            }
            if ($programLevel = $request->input('program_level')) {
                $query->whereHas('program', fn($q) => $q->where('level', $programLevel));
            }

            $applications = $query->get();

            $overall = $this->buildAggregate($applications);

            $perProgram = $applications->groupBy('degree_program_id')->map(function ($group, $programCode) {
                $program = $group->first()->program;
                return array_merge([
                    'program' => [
                        'code'  => $program->code,
                        'label' => $program->label,
                        'level' => $program->level,
                    ],
                ], $this->buildAggregate($group));
            })->values()->toArray();

            return [
                'term_id'     => (int) $termId,
                'overall'     => $overall,
                'per_program' => $perProgram,
            ];
        });
    }

    public function gpmcApplicationStatistics(Request $request, User $user): array
    {
        $programCodes = $user->getProgramCodes();
        if (empty($programCodes)) {
            return [
                'term_id'     => (int) $request->input('term_id'),
                'overall'     => $this->buildAggregate(collect()),
                'per_program' => [],
            ];
        }

        $termId = $request->input('term_id');
        $version = $this->getReportsCacheVersion();
        $cacheKey = "report:gpmc:applications:user_{$user->id}:term_{$termId}:v{$version}:"
                    . md5(json_encode($request->only(['program_code', 'college_name', 'program_level'])));

        return Cache::remember($cacheKey, 600, function () use ($request, $termId, $programCodes) {
            $query = ApplicationInfo::where('term_id', $termId)
                ->whereNotNull('admission_status')
                ->whereIn('degree_program_id', $programCodes)
                ->with(['program' => fn($q) => $q->select('code', 'label', 'level')])
                ->join('applicant_basic_info', 'application_info.applicant_basic_info_id', '=', 'applicant_basic_info.id')
                ->select('application_info.*', 'applicant_basic_info.sex', 'applicant_basic_info.citizenship');

            if ($programCode = $request->input('program_code')) {
                if (in_array($programCode, $programCodes)) {
                    $query->where('application_info.degree_program_id', $programCode);
                }
            }
            if ($collegeName = $request->input('college_name')) {
                $query->whereHas('program.facultyUnit.college', fn($q) => $q->where('name', $collegeName));
            }
            if ($programLevel = $request->input('program_level')) {
                $query->whereHas('program', fn($q) => $q->where('level', $programLevel));
            }

            $applications = $query->get();

            $overall = $this->buildAggregate($applications);

            $perProgram = $applications->groupBy('degree_program_id')->map(function ($group, $programCode) {
                $program = $group->first()->program;
                return array_merge([
                    'program' => [
                        'code'  => $program->code,
                        'label' => $program->label,
                        'level' => $program->level,
                    ],
                ], $this->buildAggregate($group));
            })->values()->toArray();

            return [
                'term_id'     => (int) $termId,
                'overall'     => $overall,
                'per_program' => $perProgram,
            ];
        });
    }

    private function buildAggregate($applications): array
    {
        $total = $applications->count();

        $byStatus = $applications->groupBy('admission_status')
            ->map(fn($items) => $items->count())
            ->filter(fn($count, $status) => !empty($status));

        $bySex = $applications->groupBy('sex')
            ->map(fn($items) => $items->count())
            ->filter();

        $byNationality = $applications->groupBy('citizenship')
            ->map(fn($items) => $items->count())
            ->filter();

        return [
            'total_applicants'     => $total,
            'by_admission_status' => $byStatus,
            'by_sex'              => $bySex,
            'by_citizenship'      => $byNationality,
        ];
    }
}