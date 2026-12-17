<?php

namespace App\Http\Requests\Applicant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use App\Models\ApplicantBasicInfo;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = Auth::user();

        if ($this->isMethod('get') || $this->isMethod('post')) {
            return $user->basicInfo()->exists();
        }

        $contactInfo = $this->route('contactInfo');
        return $contactInfo && $contactInfo->basicInfo->user_id === $user->id;
    }

    public function rules(): array
    {
        if ($this->isMethod('get') || $this->isMethod('delete')) {
            return [];
        }

        return [
            'contact_type'    => 'required|string|max:50',
            'contact_details' => 'required|string|max:255',
        ];
    }
}