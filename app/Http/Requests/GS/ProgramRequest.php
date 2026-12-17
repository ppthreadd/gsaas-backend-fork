<?php

namespace App\Http\Requests\GS;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProgramRequest extends FormRequest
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
        $rules = [
            'label' => 'required|string|max:255',
            'level' => 'required|string|max:50',
            'has_thesis_requirement' => 'required|boolean',
            'faculty_unit_id' => 'required|exists:faculty_units,id',
            'application_deadline' => 'required|date_format:Y-m-d',
            'referral_deadline' => 'required|date_format:Y-m-d',
            'required_documents' => 'nullable|array',
            'required_documents.*' => 'string|max:255',
        ];

        if ($this->isMethod('post')) {
            $rules['label'] = 'required|string|max:255|unique:programs,label';
            $rules['code'] = 'required|string|max:20|unique:programs,code';
        } elseif ($this->isMethod('put')) {
            $program = $this->route('program');
            $rules['code'] = [
                'sometimes',
                'string',
                'max:20',
                Rule::unique('programs', 'code')->ignore($program?->code, 'code'),
            ];
        }

        return $rules;
    }
}
