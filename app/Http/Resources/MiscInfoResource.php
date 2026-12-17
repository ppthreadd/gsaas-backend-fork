<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MiscInfoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'is_applying_for_scholarship' => $this->is_applying_for_scholarship,
            'scholarships'                 => $this->scholarships,
            'planned_enrollment_status'   => $this->planned_enrollment_status,
        ];
    }
}
