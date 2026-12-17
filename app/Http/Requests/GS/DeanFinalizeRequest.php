<?php

namespace App\Http\Requests\GS;

use App\Enums\AdmissionRecommendation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeanFinalizeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'admission_status' => [
                'required',
                Rule::in(AdmissionRecommendation::values()),
            ],
            'adviser_name' => [
                'required_unless:admission_status,' . AdmissionRecommendation::DENIED->value,
                'string',
                'max:255',
            ],
            'adviser_email' => [
                'required_unless:admission_status,' . AdmissionRecommendation::DENIED->value,
                'email',
                'max:255',
            ],
            'final_remarks' => [
                Rule::requiredIf(function () {
                    return $this->input('admission_status') !== AdmissionRecommendation::REGULAR->value;
                }),
                'string',
                'max:2000',
            ],
        ];
    }
}