<?php

namespace App\Http\Requests\Applicant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\ApplicantBasicInfo;

class OrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = Auth::user();

        if ($this->isMethod('get') || $this->isMethod('post')) {
            return $user->basicInfo()->exists();
        }

        $organizationInfo = $this->route('organizationInfo');
        return $organizationInfo && $organizationInfo->basicInfo->user_id === $user->id;
    }

    public function rules(): array
    {
        if ($this->isMethod('get') || $this->isMethod('delete')) {
            return [];
        }

        return [
            'organization' => 'required|string|max:100',
            'position'     => 'required|string|max:100',
            'is_active'    => 'required|boolean',
            'year_start'   => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'year_end'     => Rule::requiredIf(!$this->input('is_active')),'integer','min:1900','max:' . (date('Y') + 1),'nullable',
        ];
    }
}