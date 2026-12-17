<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\StreamedResponse;

use App\Enums\ApplicationStatus;
use App\Models\ApplicationInfo;
use App\Models\ApplicationAudit;
use App\Models\User;

class ApplicationExportService
{
    // --- Public export entry points ---

    public function streamGsApplicationsCsv(int $termId): StreamedResponse
    {
        $applications = ApplicationInfo::where('term_id', $termId)
            ->where('current_status', '!=', ApplicationStatus::DRAFT)
            ->with($this->unifiedRelations())
            ->get();

        return $this->streamCsv(
            $applications,
            "gs_applications_term_{$termId}",
            $this->unifiedHeaders(),
            fn($app) => $this->buildUnifiedRow($app)
        );
    }

    public function streamGpmcApplicationsCsv(User $user, int $termId): StreamedResponse
    {
        $programCodes = $user->getProgramCodes();

        $applications = collect();
        if (!empty($programCodes)) {
            $applications = ApplicationInfo::where('term_id', $termId)
                ->whereNotIn('current_status', [
                    ApplicationStatus::DRAFT,
                    ApplicationStatus::GS_SCREENING,
                    ApplicationStatus::GS_RETURNED,
                ])
                ->whereIn('degree_program_id', $programCodes)
                ->with($this->unifiedRelations())
                ->get();
        }

        return $this->streamCsv(
            $applications,
            "gpmc_applications_term_{$termId}",
            $this->gpmcHeaders(),
            fn($app) => [
                ...$this->buildUnifiedRow($app),
                $app->admission_recommendation?->value ?? '',
            ]
        );
    }

    public function streamAdmissionsCsv(int $termId): StreamedResponse
    {
        $applications = ApplicationInfo::where('term_id', $termId)
            ->whereNotNull('admission_status')
            ->with($this->legacyRelations())
            ->get();

        return $this->streamCsv(
            $applications,
            "applications_term_{$termId}",
            $this->legacyHeaders(includeGsFields: true),
            fn($app) => $this->buildLegacyRow($app, includeGsFields: true)
        );
    }

    public function streamAuditLogsCsv(int $termId): StreamedResponse
    {
        $audits = ApplicationAudit::with([
                'user',
                'application' => fn($q) => $q->with('program'),
            ])
            ->whereHas('application', fn($q) => $q->where('term_id', $termId))
            ->orderBy('application_info_id')
            ->orderBy('transaction_at')
            ->get();

        return $this->streamCsv(
            $audits,
            sprintf('audit_logs_term_%d', $termId),
            $this->auditHeaders(),
            fn($audit) => $this->buildAuditRow($audit)
        );
    }

    // --- Generic CSV streamer ---

    private function streamCsv(
        Collection $records,
        string $filenamePrefix,
        array $headers,
        callable $rowBuilder
    ): StreamedResponse {
        $response = new StreamedResponse(function () use ($records, $headers, $rowBuilder) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);

            $count = 0;
            foreach ($records as $record) {
                fputcsv($handle, $rowBuilder($record));
                $count++;
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Total:', $count]);

            fclose($handle);
        });

        return $this->setResponseHeaders(
            $response,
            $filenamePrefix . '_' . now()->format('Ymd_His') . '.csv'
        );
    }

    // --- Row builders ---

    private function buildUnifiedRow(ApplicationInfo $application): array
    {
        $basic = $application->basicInfo;

        $requirementsList = $this->buildRequirementsList($application);

        $institutions = [];
        $academicDocs = [];
        foreach ($basic?->academicInfos ?? [] as $academic) {
            $institutions[] = $academic->institution_name;
            foreach ($this->transformAcademicDocuments($academic) as $doc) {
                $label = $doc['type'] ?? $doc['original_name'] ?? 'Document';
                $url   = $doc['download_url'] ?? '';
                if ($url) {
                    $academicDocs[] = "{$label} ({$academic->institution_name}): {$url}";
                }
            }
        }

        $misc = $basic?->miscInfo;

        $employmentList = [];
        foreach ($basic?->employmentInfos ?? [] as $emp) {
            $employmentList[] = trim("{$emp->position} | {$emp->institution} | {$emp->full_address}");
        }

        $orgList = [];
        foreach ($basic?->organizationInfos ?? [] as $org) {
            $orgList[] = trim("{$org->organization} | {$org->position}");
        }

        $scholarshipList = [];
        foreach ($basic?->scholarshipInfos ?? [] as $sch) {
            $scholarshipList[] = trim("{$sch->institution} | {$sch->award} | {$sch->year_received}");
        }

        $pubList = [];
        foreach ($basic?->publicationInfos ?? [] as $pub) {
            $pubList[] = trim("{$pub->title} | " . ($pub->is_published ? 'Published' : 'Unpublished') . " | {$pub->info}");
        }

        return [
            $basic?->full_name ?? '',
            $basic?->user?->email ?? '',
            $basic?->sex ?? '',
            $basic?->date_of_birth?->format('Y-m-d') ?? '',
            $basic?->citizenship ?? '',
            $basic?->civil_status ?? '',
            $basic?->religion ?? '',
            $application->program?->label ?? '',
            $application->program?->facultyUnit?->college?->name ?? '',
            $application->term?->getLabel() ?? '',
            $application->submitted_at?->format('Y-m-d H:i:s') ?? '',
            $application->is_international ? 'Yes' : 'No',
            $application->is_psae_applicant ? 'Yes' : 'No',
            $application->future_plans ?? '',
            is_array($application->preferred_professors) ? implode("\n", $application->preferred_professors) : '',
            $requirementsList,
            implode("\n", array_filter($institutions)),
            implode("\n", array_filter($academicDocs)),
            implode("\n", $employmentList),
            implode("\n", $orgList),
            implode("\n", $scholarshipList),
            implode("\n", $pubList),
            $basic?->contactInfos?->pluck('contact_details')->filter()->implode("\n") ?? '',
            $basic?->addressInfo?->full_address ?? '',
            $misc?->is_applying_for_scholarship ? 'Yes' : 'No',
            is_array($misc?->scholarships) ? implode(', ', $misc->scholarships) : '',
            $misc?->planned_enrollment_status ?? '',
        ];
    }

    private function buildLegacyRow(ApplicationInfo $application, bool $includeGsFields = false): array
    {
        $basic      = $application->basicInfo;
        $jsonEncode = fn($data) => !empty($data) ? json_encode($data, JSON_UNESCAPED_SLASHES) : '';

        $requirements  = $this->transformRequirementsWithSignedUrls($application->requirements ?? [], $application->id);
        $academicInfos = $this->transformAcademicInfosWithSignedUrls($basic?->academicInfos);

        $row = [
            $application->id,
            $application->degree_program_id,
            $application->admission_status,
            $application->program?->label ?? '',
            $application->program?->facultyUnit?->name ?? '',
            $this->resolveApplicantAcceptance($application),
            $basic?->full_name ?? '',
            $basic?->user?->email ?? '',
            $basic?->sex ?? '',
            $basic?->citizenship ?? '',
            $application->is_international ? 'Yes' : 'No',
            $application->is_psae_applicant ? 'Yes' : 'No',
        ];

        if ($includeGsFields) {
            $row[] = $application->adviser_name ?? '';
            $row[] = $application->adviser_email ?? '';
            $row[] = $application->originalTerm?->getLabel() ?? '';
            $row[] = $application->final_remarks ?? '';
        }

        return array_merge($row, [
            $jsonEncode($requirements),
            $jsonEncode($academicInfos),
            $jsonEncode($basic?->employmentInfos),
            $jsonEncode($basic?->organizationInfos),
            $jsonEncode($basic?->scholarshipInfos),
            $jsonEncode($basic?->publicationInfos),
            $jsonEncode($basic?->contactInfos),
            $jsonEncode($basic?->addressInfo),
            $jsonEncode($basic?->miscInfo),
        ]);
    }

    private function resolveApplicantAcceptance(ApplicationInfo $application): string
    {
        return match ($application->current_status) {
            ApplicationStatus::ENROLLED => 'Accepted',
            ApplicationStatus::DEFER_REQUEST, ApplicationStatus::DEFERRED => 'Deferred',
            ApplicationStatus::DECLINED => 'Declined',
            default => '',
        };
    }

    private function buildAuditRow(ApplicationAudit $audit): array
    {
        return [
            $audit->application?->term_id ?? '',
            $audit->application_info_id,
            $audit->application?->program?->label ?? '',
            $audit->user?->email ?? '',
            $audit->transaction,
            $audit->transaction_at?->format('Y-m-d H:i:s') ?? '',
            $this->formatSeconds($audit->seconds_since_previous),
        ];
    }

    // --- Headers ---

    private function unifiedHeaders(): array
    {
        return [
            'Full Name', 'Email', 'Sex', 'Date of Birth', 'Citizenship',
            'Civil Status', 'Religion', 'Degree Program', 'College',
            'Academic Term', 'Submitted At', 'Is International', 'Is PSAE Applicant',
            'Future Plans', 'Preferred Professors', 'Requirements',
            'Institutions Attended', 'Academic Documents', 'Employment',
            'Organizations', 'Scholarships', 'Publications', 'Contact Details',
            'Address', 'Is Applying for Scholarship', 'Scholarships (list)',
            'Planned Enrollment Status',
        ];
    }

    private function gpmcHeaders(): array
    {
        return [...$this->unifiedHeaders(), 'Admission Recommendation'];
    }

    private function legacyHeaders(bool $includeGsFields = false): array
    {
        $headers = [
            'Application ID', 'Program Code', 'Admission Status',
            'Degree Program', 'Faculty Unit', 'Applicant Acceptance',
            'Applicant Name', 'Email', 'Sex', 'Citizenship',
            'Is International', 'Is PSAE',
        ];

        if ($includeGsFields) {
            array_push($headers, 'Adviser Name', 'Adviser Email', 'Admission Term', 'Conditions of Admission');
        }

        return array_merge($headers, [
            'Application Requirements', 'Academic Infos', 'Employment Infos',
            'Organization Infos', 'Scholarship Infos', 'Publication Infos',
            'Contact Infos', 'Address', 'Misc Info',
        ]);
    }

    private function auditHeaders(): array
    {
        return [
            'Term ID', 'Application ID', 'Program Label', 'User',
            'Transaction Type', 'Transaction At', 'Time Since Previous Transaction',
        ];
    }

    // --- Helpers ---

    private function buildRequirementsList(ApplicationInfo $application): string
    {
        $lines = [];
        foreach ($this->transformRequirementsWithSignedUrls($application->requirements ?? [], $application->id) as $label => $req) {
            $url = $req['download_url'] ?? '';
            if ($url) $lines[] = "{$label}: {$url}";
        }
        return implode("\n", $lines);
    }

    private function transformAcademicDocuments($academic): array
    {
        return array_map(function ($doc) use ($academic) {
            $doc['download_url'] = URL::temporarySignedRoute(
                'download.academic.signed',
                now()->addHours(24),
                ['academicInfo' => $academic->id, 'documentId' => $doc['id']]
            );
            unset($doc['path']);
            return $doc;
        }, $academic->documents ?? []);
    }

    private function transformRequirementsWithSignedUrls(array $requirements, int $applicationId): array
    {
        $result = [];
        foreach ($requirements as $key => $req) {
            if (is_string($req) && str_starts_with($req, '{')) {
                $decoded = json_decode($req, true);
                if (is_array($decoded)) $req = $decoded;
            }

            if (is_array($req) && isset($req['id'])) {
                $req['download_url'] = URL::temporarySignedRoute(
                    'download.application.signed',
                    now()->addHours(2400),
                    ['application' => $applicationId, 'documentId' => $req['id']]
                );
                unset($req['path']);
                $result[$key] = $req;
            } else {
                $result[$key] = is_array($req) ? $req : [];
            }
        }
        return $result;
    }

    private function transformAcademicInfosWithSignedUrls(?Collection $academicInfos): ?Collection
    {
        return $academicInfos?->map(function ($academic) {
            $data = $academic->toArray();
            $data['documents'] = collect($data['documents'] ?? [])
                ->map(function ($doc) use ($academic) {
                    $doc['download_url'] = URL::temporarySignedRoute(
                        'download.academic.signed',
                        now()->addHours(24),
                        ['academicInfo' => $academic->id, 'documentId' => $doc['id']]
                    );
                    unset($doc['path']);
                    return $doc;
                })->toArray();
            return $data;
        });
    }

    private function formatSeconds(?int $seconds): string
    {
        if ($seconds === null) return '';

        $parts = [];
        if ($d = intdiv($seconds, 86400))       $parts[] = "{$d}d";
        if ($h = intdiv($seconds % 86400, 3600)) $parts[] = "{$h}h";
        if ($m = intdiv($seconds % 3600, 60))    $parts[] = "{$m}m";
        $s = $seconds % 60;
        if ($s || empty($parts))                 $parts[] = "{$s}s";

        return implode(' ', $parts);
    }

    private function unifiedRelations(): array
    {
        return [
            'program.facultyUnit.college',
            'term',
            'basicInfo' => fn($q) => $q->with([
                'user', 'contactInfos', 'addressInfo', 'academicInfos',
                'employmentInfos', 'organizationInfos', 'scholarshipInfos',
                'publicationInfos', 'miscInfo',
            ]),
        ];
    }

    private function legacyRelations(): array
    {
        return [
            'program.facultyUnit',
            'basicInfo' => fn($q) => $q->with([
                'user', 'contactInfos', 'addressInfo', 'academicInfos',
                'employmentInfos', 'organizationInfos', 'scholarshipInfos',
                'publicationInfos', 'miscInfo',
            ]),
        ];
    }

    private function setResponseHeaders(StreamedResponse $response, string $filename): StreamedResponse
    {
        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', "attachment; filename=\"{$filename}\"");
        return $response;
    }
}