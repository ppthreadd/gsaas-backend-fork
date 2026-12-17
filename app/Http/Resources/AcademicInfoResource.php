<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AcademicInfoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'institution_name'     => $this->institution_name,
            'degree_level'         => $this->degree_level,
            'degree_received'      => $this->degree_received,
            'year_received'        => $this->year_received,
            'specialization_major' => $this->specialization_major,
            'documents'            => $this->documents
        ];
    }
}