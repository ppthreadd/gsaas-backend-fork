<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AddressInfoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'street_address' => $this->street_address,
            'zip_code'       => new ZipCodeResource($this->whenLoaded('zipCode')),
        ];
    }
}