<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicantApplicationResource extends JsonResource
{
    public function toArray(Request $request)
    {
        $data = [
            'id'                     => $this->id,
            'term_id'                => $this->term_id,
            'future_plans'           => $this->future_plans,
            'preferred_professors'   => $this->preferred_professors,
            'is_international'       => $this->is_international,
            'is_psae_applicant'      => $this->is_psae_applicant,
            'requirements'           => $this->requirements,
            'current_status'         => $this->current_status,
            'submitted_at'           => $this->submitted_at,
            'defer_semester'         => $this->defer_semester,
            'created_at'             => $this->created_at,
            'updated_at'             => $this->updated_at,
            'program'                => new ProgramResource($this->whenLoaded('program')),
            'term'                   => new AcademicTermResource($this->whenLoaded('term')),
            'referees'               => RefereeResource::collection($this->whenLoaded('refereeInfos')),

            'admission_status'       => $this->admission_status,
            'adviser_name'           => $this->adviser_name,
            'adviser_email'          => $this->adviser_email,
            'applicant_remarks'      => $this->applicant_remarks,
            'final_remarks'          => $this->final_remarks,
        ];

        // Include re-enrollment details if application is deferred
        if ($this->defer_to_term_id) {
            $data['re_enrollment_info'] = $this->getReEnrollmentInfo();
        }

        return $data;
    }
}