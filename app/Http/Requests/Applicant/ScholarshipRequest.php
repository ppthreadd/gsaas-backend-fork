<?php

namespace App\Http\Requests\Applicant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use App\Models\ApplicantBasicInfo;

class ScholarshipRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = Auth::user();

        if ($this->isMethod('get') || $this->isMethod('post')) {
            return $user->basicInfo()->exists();
        }

        $scholarshipInfo = $this->route('scholarshipInfo');
        return $scholarshipInfo && $scholarshipInfo->basicInfo->user_id === Auth::id();
    }

    public function rules(): array
    {
        if ($this->isMethod('get') || $this->isMethod('delete')) {
            return [];
        }

        return [
            'institution'    => 'required|string|max:100',
            'award'          => 'required|string|max:100',
            'year_received'  => 'required|integer|min:1900|max:' . date('Y'),
        ];
    }
}