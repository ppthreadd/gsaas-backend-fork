<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmploymentInfoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                      => $this->id,
            'position'                => $this->position,
            'institution'             => $this->institution,
            'street_address'          => $this->street_address,
            'zip_code'                => new ZipCodeResource($this->whenLoaded('zipCode')),
            'employer_contact_number' => $this->employer_contact_number,
            'employer_email'          => $this->employer_email,
            'is_active'               => $this->is_active,
            'year_start'              => $this->year_start,
            'year_end'                => $this->year_end,
        ];
    }
}
