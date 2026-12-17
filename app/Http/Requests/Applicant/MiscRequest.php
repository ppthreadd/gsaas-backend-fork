<?php

namespace App\Http\Requests\Applicant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class MiscRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = Auth::user();
        $basicInfo = $user->basicInfo;

        if ($this->isMethod('post')) {
            return !$basicInfo->miscInfo()->exists();
        }

        return $basicInfo->miscInfo()->exists();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->isMethod('get') || $this->isMethod('delete')) {
            return [];
        }

        return [
            'is_applying_for_scholarship' => 'required|boolean',
            'scholarships'                => [
                Rule::requiredIf($this->boolean('is_applying_for_scholarship')),
                'nullable',
                'array',
            ],
            'scholarships.*'              => 'string|max:255',
            'planned_enrollment_status'   => 'required|string|max:100',
        ];
    }
}
