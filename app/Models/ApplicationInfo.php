<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\AdmissionRecommendation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

class ApplicationInfo extends Model
{ 
    use Searchable; 
    use SoftDeletes;

    protected $table = 'application_info';

    protected $fillable = [
        'applicant_basic_info_id',
        'degree_program_id',
        'term_id',
        'future_plans',
        'preferred_professors',
        'is_international',
        'requirements',
        'is_psae_applicant',
        'current_status',
        'applicant_remarks',
        'unit_remarks',
        'final_remarks',
        'admission_recommendation',
        'recommended_adviser_name',
        'recommended_adviser_email',
        'admission_status',
        'adviser_name',
        'adviser_email',
        'submitted_at',
        'original_term_id',
        'defer_to_term_id',
    ];

    protected $casts = [
        'is_international' => 'boolean',
        'is_psae_applicant' => 'boolean',
        'requirements' => 'array',
        'preferred_professors' => 'array',

        'submitted_at' => 'datetime',

        'current_status' => ApplicationStatus::class,
        'admission_recommendation' => AdmissionRecommendation::class,
    ];

    protected $with = [
        'program'
    ];

    public function basicInfo()
    {
        return $this->belongsTo(ApplicantBasicInfo::class, 'applicant_basic_info_id');
    }

    public function program()
    {
        return $this->belongsTo(Program::class, 'degree_program_id', 'code');
    }

    public function term()
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function originalTerm()
    {
        return $this->belongsTo(AcademicTerm::class, 'original_term_id');
    }

    public function deferToTerm()
    {
        return $this->belongsTo(AcademicTerm::class, 'defer_to_term_id');
    }

    public function refereeInfos()
    {
        return $this->hasMany(ApplicationRefereeInfo::class);
    }

    public function gpmcAssessments()
    {
        return $this->hasMany(ApplicationGPMCAssessment::class);
    }

    public function audits()
    {
        return $this->hasMany(ApplicationAudit::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    public function getProgramDisplayNameAttribute(): string
    {
        return $this->program->display_name ?? 'Not Available';
    }

    public function toSearchableArray(): array
    {
        return [
            'id'                => $this->id,
            'applicant_name'    => $this->basicInfo->full_name,
            'applicant_email'   => $this->basicInfo->user->email,
            'program_label'     => $this->program->label,
            'program_level'     => $this->program->level,
            'college_name'      => $this->program->facultyUnit->college->name ?? null,
            'is_psae_applicant' => $this->is_psae_applicant,
            'current_status'    => $this->current_status,
            'term_id'           => $this->term_id,
            'program_code'      => $this->degree_program_id,
            'submitted_at'      => $this->submitted_at?->timestamp,
        ];
    }

    protected function makeAllSearchableUsing($query)
    {
        return $query->with(['basicInfo.user', 'program.facultyUnit.college']);
    }

    /**
     * Get the effective re-enrollment deadline.
     * Re-enrollment deadline is 1 year from the original term's admission response deadline.
     * Use original_term if this is a re-deferral, otherwise use the current term.
     */
    public function getReEnrollmentDeadlineAttribute(): ?\DateTime
    {
        $baseTerm = $this->originalTerm ?? $this->term;
        if (!$baseTerm || !$baseTerm->admission_response_deadline) {
            return null;
        }
        return $baseTerm->admission_response_deadline->addYear();
    }

    /**
     * Get re-enrollment information for a deferred applicant.
     */
    public function getReEnrollmentInfo(): array
    {
        $effectiveDeadline = $this->getReEnrollmentDeadlineAttribute();
        
        return [
            'original_term_id' => $this->original_term_id,
            'original_term' => $this->originalTerm?->getLabel(),
            'original_term_frequency' => $this->originalTerm?->frequency,
            'defer_to_term_id' => $this->defer_to_term_id,
            'defer_to_term' => $this->deferToTerm?->getLabel(),
            're_enrollment_deadline' => $effectiveDeadline,
            'is_deferred' => !is_null($this->original_term_id),
        ];
    }
}