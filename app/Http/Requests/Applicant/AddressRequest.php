<?php

namespace App\Http\Requests\Applicant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class AddressRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = Auth::user();
        $basicInfo = $user->basicInfo;

        if (!$basicInfo) {
            return false;
        }

        if ($this->isMethod('post')) {
            return !$basicInfo->addressInfo()->exists();
        }

        return $basicInfo->addressInfo()->exists();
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
            'street_address' => 'required|string|max:255',
            'zip_code_id'    => 'required|exists:zip_codes,id',
        ];
    }
}
