<?php

namespace App\Http\Requests\GS;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Enums\ApplicationStatus;

class ApplicationSearchRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => 'nullable|string|max:255',
            'status' => ['nullable', 'string', Rule::in(array_column(ApplicationStatus::cases(), 'value'))],
            'term_id' => 'nullable|integer|exists:academic_terms,id',
            'program_code' => 'nullable|string|exists:programs,code',
            'college_name' => 'nullable|string|max:255',
            'program_level' => 'nullable|string|max:255',
            'is_psae_applicant' => 'nullable|boolean',
            'per_page' => 'nullable|integer|min:1|max:100',
        ];
    }
}