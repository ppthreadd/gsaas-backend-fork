<?php

namespace App\Http\Requests\Applicant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class EmploymentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = Auth::user();

        if ($this->isMethod('get') || $this->isMethod('post')) {
            return $user->basicInfo()->exists();
        }

        $employmentInfo = $this->route('employmentInfo');
        return $employmentInfo && $employmentInfo->basicInfo->user_id === $user->id;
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
            'position'                => "required|string|max:100",
            'institution'             => "required|string|max:100",
            'street_address'          => "required|string|max:255",
            'zip_code_id'             => "required|exists:zip_codes,id",
            'employer_contact_number' => "required|string|max:50",
            'employer_email'          => "required|email|max:100",
            'is_active'               => "required|boolean",
            'year_start'              => "required|integer|min:1900|max:" . (date('Y') + 1),
            'year_end'                => Rule::requiredIf(!$this->input('is_active')),'integer','min:1900','max:' . (date('Y') + 1),'nullable',
        ];
    }
}
