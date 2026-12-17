<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganizationInfoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'organization' => $this->organization,
            'position'   => $this->position,
            'is_active'  => $this->is_active,
            'year_start' => $this->year_start,
            'year_end'   => $this->year_end,
        ];
    }
}
