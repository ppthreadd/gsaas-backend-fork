<?php

namespace App\Http\Requests\Applicant;

use Illuminate\Foundation\Http\FormRequest;

class AdmissionResponseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'response' => 'required|string|in:accept,defer,decline',
            'valid_id' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:8192', // 8MB
        ];

        // Additional validation for deferral
        if ($this->input('response') === 'defer') {
            $rules['deferral_proof_of_payment'] = 'required|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:8192'; // 8MB
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'response.required' => 'The response is required.',
            'response.in' => 'The response must be one of: accept, defer, or decline.',
            'valid_id.file' => 'The valid ID file must be a valid file.',
            'valid_id.mimes' => 'The valid ID file must be a PDF, image, or document.',
            'valid_id.max' => 'The valid ID file must not exceed 10MB.',
            'deferral_proof_of_payment.required' => 'Proof of deferral payment is required.',
            'deferral_proof_of_payment.file' => 'The proof of payment must be a valid file.',
            'deferral_proof_of_payment.mimes' => 'The proof of payment must be a PDF, image, or document.',
            'deferral_proof_of_payment.max' => 'The proof of payment must not exceed 10MB.',
        ];
    }
}
