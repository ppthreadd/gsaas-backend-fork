<?php

namespace App\Http\Requests\GS;

use Illuminate\Foundation\Http\FormRequest;

class ApplicationStatReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'term_id'       => 'required|integer|exists:academic_terms,id',
            'program_code'  => 'nullable|string|exists:programs,code',
            'college_name'  => 'nullable|string|max:255',
            'program_level' => 'nullable|string|in:master,doctorate',
        ];
    }
}