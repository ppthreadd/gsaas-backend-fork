<?php

namespace App\Http\Requests\Applicant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use App\Models\ApplicantBasicInfo;

class AcademicRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = Auth::user();

        if ($this->isMethod('get') || $this->isMethod('post')) {
            return $user->basicInfo()->exists();
        }

        $academicInfo = $this->route('academicInfo');
        return $academicInfo && $academicInfo->basicInfo->user_id === $user->id;
    }

    public function rules(): array
    {
        if ($this->isMethod('get') || $this->isMethod('delete')) {
            return [];
        }

        return [
            'institution_name'      => 'required|string|max:150',
            'degree_level'          => 'required|string|max:50',
            'degree_received'       => 'required|string|max:100',
            'year_received'         => 'required|integer|min:1900|max:' . date('Y'),
            'specialization_major'  => 'nullable|string|max:100',
            'documents'             => 'sometimes|array',
            'documents.*.id'        => 'required|string',
            'documents.*.type'      => 'required|string|max:50',
            'documents.*.to_delete' => 'sometimes|boolean',
            'documents.*.file'      => 'sometimes|file|max:8192|mimes:pdf,doc,docx,jpg,jpeg,png',
        ];
    }
}