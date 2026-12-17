<?php

namespace App\Http\Requests\GS;

use Illuminate\Foundation\Http\FormRequest;

class ApplicationScreeningRequest extends FormRequest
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
            'applicant_remarks' => $this->isMethod('post') && $this->routeIs('gs.return')
                ? 'required|string|max:1000'
                : 'nullable|string|max:1000',
        ];
    }
}
