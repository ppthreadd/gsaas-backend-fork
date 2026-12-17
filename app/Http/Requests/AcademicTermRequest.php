<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AcademicTermRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if (in_array($this->method(), ['PATCH'])) {
            return [
                'admission_response_deadline' => 'required|date',
                'status' => 'required|string|in:closed,active,future',
            ];
        }

        return [
            'academic_year' => 'required|string|regex:/^\d{4}-\d{4}$/',
            'frequency' => 'required|string|in:semestral,trimestral',
            'term_position' => 'required|string|in:1st,2nd,3rd,midyear',
            'admission_response_deadline' => 'required|date',
            'status' => 'required|string|in:closed,active,future',
        ];
    }

    public function messages(): array
    {
        return [
            'academic_year.required' => 'The academic year is required.',
            'academic_year.regex' => 'The academic year must be in format: YYYY-YYYY (e.g., 2026-2027).',
            'frequency.required' => 'The term frequency is required.',
            'frequency.in' => 'The frequency must be one of: semestral or trimestral.',
            'term_position.required' => 'The term position is required.',
            'term_position.in' => 'The term position must be one of: 1st, 2nd, 3rd, or midyear.',
            'admission_response_deadline.required' => 'The admission response deadline is required.',
            'admission_response_deadline.date' => 'The admission response deadline must be a valid date.',
            'status.required' => 'The status is required.',
            'status.in' => 'The status must be one of: closed, active, or future.',
        ];
    }
}
