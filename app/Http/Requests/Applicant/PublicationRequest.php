<?php

namespace App\Http\Requests\Applicant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use App\Models\ApplicantBasicInfo;

class PublicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = Auth::user();

        if ($this->isMethod('get') || $this->isMethod('post')) {
            return $user->basicInfo()->exists();
        }

        $publicationInfo = $this->route('publicationInfo');
        return $publicationInfo && $publicationInfo->basicInfo->user_id === $user->id;
    }

    public function rules(): array
    {
        if ($this->isMethod('get') || $this->isMethod('delete')) {
            return [];
        }

        return [
            'title'        => 'required|string|max:200',
            'is_published' => 'required|boolean',
            'info'         => 'nullable|string',
        ];
    }
}