<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EvaluatorApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                     => $this->id,
            'term_id'                => $this->term_id,
            'future_plans'           => $this->future_plans,
            'preferred_professors'   => $this->preferred_professors,
            'is_international'       => $this->is_international,
            'is_psae_applicant'      => $this->is_psae_applicant,
            'requirements'           => $this->requirements,
            'current_status'         => $this->current_status,
            'submitted_at'           => $this->submitted_at,
            'applicant_remarks'      => $this->applicant_remarks,
            'defer_semester'         => $this->defer_semester,
            'created_at'             => $this->created_at,
            'updated_at'             => $this->updated_at,

            'applicant'              => new ApplicantProfileResource($this->whenLoaded('basicInfo')),
            'program'                => new ProgramResource($this->whenLoaded('program')),
            'term'                   => new AcademicTermResource($this->whenLoaded('term')),
            'referee_infos'          => EvaluatorRefereeResource::collection($this->whenLoaded('refereeInfos')),

            'admission_recommendation' => $this->admission_recommendation,
            'recommended_adviser_name'   => $this->recommended_adviser_name,
            'recommended_adviser_email'  => $this->recommended_adviser_email,
            'unit_remarks'                   => $this->unit_remarks,

            'admission_status'          => $this->admission_status,
            'adviser_name'              => $this->adviser_name,
            'adviser_email'             => $this->adviser_email,
            'final_remarks'             => $this->final_remarks,
            'applicant_remarks'         => $this->applicant_remarks,

            'gpmc_assessments' => $this->whenLoaded('gpmcAssessments', function () {
                return $this->gpmcAssessments->map(function ($assessment) {
                    return [
                        'id'                        => $assessment->id,
                        'email'                     => $assessment->member?->email,
                        'suggested_recommendation'  => $assessment->suggested_recommendation,
                        'remarks'                   => $assessment->remarks,
                        'created_at'                => $assessment->created_at,
                        'updated_at'                => $assessment->updated_at,
                    ];
                });
            }),

            'audit_history' => $this->whenLoaded('audits', function () {
                return $this->audits->map(function ($audit) {
                    return [
                        'id'                    => $audit->id,
                        'transaction'           => $audit->transaction,
                        'transaction_at'        => $audit->transaction_at,
                        'user'                  => $audit->user ? [
                            'id'    => $audit->user->id,
                            'name'  => $audit->user->name,
                            'email' => $audit->user->email,
                        ] : null,
                        'seconds_since_previous' => $audit->seconds_since_previous,
                        'changed_fields'         => $audit->changed_fields,
                    ];
                });
            }),

            're_enrollment_info' => $this->when($this->defer_to_term_id, function () {
                 return $this->getReEnrollmentInfo();
            })
        ];
    }
}