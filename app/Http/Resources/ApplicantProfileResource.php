<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApplicantProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'basic_info'         => new BasicInfoResource($this),

            'contact_infos'      => ContactInfoResource::collection($this->whenLoaded('contactInfos')),

            'address_info'            => new AddressInfoResource($this->whenLoaded('addressInfo')),

            'academic_infos'     => AcademicInfoResource::collection($this->whenLoaded('academicInfos')),

            'employment_infos'   => EmploymentInfoResource::collection($this->whenLoaded('employmentInfos')),

            'organization_infos' => OrganizationInfoResource::collection($this->whenLoaded('organizationInfos')),

            'scholarship_infos'  => ScholarshipInfoResource::collection($this->whenLoaded('scholarshipInfos')),

            'publication_infos'  => PublicationInfoResource::collection($this->whenLoaded('publicationInfos')),

            'misc_info'          => new MiscInfoResource($this->whenLoaded('miscInfo')),
        ];
    }
}