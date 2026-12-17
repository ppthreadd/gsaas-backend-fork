<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProgramResource extends JsonResource
{
    private function serializeDeadline($value): ?string
    {
        if (!$value) {
            return null;
        }

        $deadline = $value instanceof Carbon
            ? $value->copy()->setTimezone('Asia/Manila')
            : Carbon::parse($value, 'Asia/Manila');

        return $deadline->endOfDay()->utc()->toISOString();
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request)
    {
        return [
            'code'           => $this->code,
            'label'          => $this->label,
            'level'          => $this->level,
            'faculty' => $this->whenLoaded('facultyUnit', function () {
                $facultyUnit = $this->facultyUnit;
                $college = $facultyUnit->college;
                return $facultyUnit->name . ', ' . ($college ? $college->name : '');
            }),
            'required_documents' => $this->required_documents,
            'application_deadline' => $this->serializeDeadline($this->application_deadline),
            'referral_deadline' => $this->serializeDeadline($this->referral_deadline),
            'has_thesis_requirement' => $this->has_thesis_requirement,
        ];
    }
}
