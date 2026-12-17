<?php

namespace App\Http\Requests\GS;

use App\Models\FacultyUnit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramBulkCreationRequest extends FormRequest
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
            'programs' => 'required|array|min:1',
            'programs.*.code' => 'required|string|max:50|unique:programs,code',
            'programs.*.label' => 'required|string|max:255|unique:programs,label',
            'programs.*.level' => 'required|string|max:50',
            'programs.*.has_thesis_requirement' => 'required|boolean',
            'programs.*.faculty_unit' => ['required', Rule::exists(FacultyUnit::class, 'short_name')],
            'programs.*.application_deadline' => 'required|date_format:m-d-Y',
            'programs.*.referral_deadline' => 'required|date_format:m-d-Y',
            'programs.*.required_documents' => 'nullable|array',
            'programs.*.required_documents.*' => 'string|max:255',
        ];
    }
}
