<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BasicInfoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'email'              => $this->email,
            'first_name'         => $this->first_name,
            'middle_name'        => $this->middle_name,
            'last_name'          => $this->last_name,
            'suffix'             => $this->suffix,
            'full_name'          => $this->full_name,
            'sex'                => $this->sex,
            'date_of_birth'      => $this->date_of_birth->toDateString(),
            'citizenship'        => $this->citizenship,
            'civil_status'       => $this->civil_status,
            'religion'           => $this->religion,
        ];
    }
}
