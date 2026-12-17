<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScholarshipInfoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'institution'   => $this->institution,
            'award'         => $this->award,
            'year_received' => $this->year_received,
        ];
    }
}
