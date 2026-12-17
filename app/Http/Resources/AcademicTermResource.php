<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AcademicTermResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->getLabel(),
            'academic_year' => $this->academic_year,
            'frequency' => $this->frequency,
            'term_position' => $this->term_position,
            'admission_response_deadline' => $this->admission_response_deadline,
            'status' => $this->status,
        ];
    }
}
