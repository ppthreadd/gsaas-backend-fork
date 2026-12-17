<?php

namespace App\Http\Requests\Referee;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RecommendationRequest extends FormRequest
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
        $rules = [
            'action' => 'required|in:accept,decline',
        ];

        if ($this->input('action') === 'accept') {
            $rules = array_merge($rules, [
            'relationship_professor_years'        => 'nullable|integer|min:0',
            'relationship_research_advisor_years' => 'nullable|integer|min:0',
            'relationship_employer_years'         => 'nullable|integer|min:0',
            'relationship_others'                 => 'nullable|array',
            'relationship_others.*.relationship'  => 'required|string|max:255',
            'relationship_others.*.years'         => 'required|integer|min:0',

            'classes_taken'                       => 'nullable|string',
            'teaching_research_potential_rating'  => 'required|in:1,2,3,4,5,no_basis',
            'teaching_research_potential_remarks' => 'nullable|string',
            'best_quality'                        => 'required|string',
            'main_weakness'                       => 'required|string',
            'professional_experience_rating'      => 'required|in:1,2,3,4,5,no_basis',
            'professional_experience_remarks'     => 'nullable|string',
            'collaborative_situation'             => 'nullable|string',
            'essential_skills_rating'             => 'required|in:1,2,3,4,5,no_basis',
            'essential_skills_remarks'            => 'nullable|string',
            'additional_info'                     => 'nullable|string',
            'overall_endorsement'                 => 'required|in:Outstanding,Above Average,Satisfactory,Some Reservations,Marginal,Unsatisfactory',

            'intellectual_capacity'               => 'required|in:1,2,3,4,5,no_basis',
            'critical_thinking_ability'           => 'required|in:1,2,3,4,5,no_basis',
            'desire_to_achieve_ambition'          => 'required|in:1,2,3,4,5,no_basis',
            'desire_for_lifelong_learning'        => 'required|in:1,2,3,4,5,no_basis',
            'potential_for_success'               => 'required|in:1,2,3,4,5,no_basis',
            'professionalism_ethical_behavior'    => 'required|in:1,2,3,4,5,no_basis',
            'emotional_maturity'                  => 'required|in:1,2,3,4,5,no_basis',
            'enthusiasm'                          => 'required|in:1,2,3,4,5,no_basis',
            'initiative'                          => 'required|in:1,2,3,4,5,no_basis',
            'resourcefulness'                     => 'required|in:1,2,3,4,5,no_basis',
            'creativity'                          => 'required|in:1,2,3,4,5,no_basis',
            'resilience_grit'                     => 'required|in:1,2,3,4,5,no_basis',
            'ability_to_take_responsibility'      => 'required|in:1,2,3,4,5,no_basis',
            'ability_to_work_independently'       => 'required|in:1,2,3,4,5,no_basis',
            'carefulness_in_work'                 => 'required|in:1,2,3,4,5,no_basis',
            'tidiness_in_work'                    => 'required|in:1,2,3,4,5,no_basis',
            'accuracy_precision'                  => 'required|in:1,2,3,4,5,no_basis',
            'efficiency_in_work'                  => 'required|in:1,2,3,4,5,no_basis',
            'originality_ingenuity'               => 'required|in:1,2,3,4,5,no_basis',
            'equitable_treatment'                 => 'required|in:1,2,3,4,5,no_basis',
            'ability_to_work_with_others'         => 'required|in:1,2,3,4,5,no_basis',
            'ability_to_adjust'                   => 'required|in:1,2,3,4,5,no_basis',
            'leadership_qualities'                => 'required|in:1,2,3,4,5,no_basis',
            'written_expression_skills'           => 'required|in:1,2,3,4,5,no_basis',
            'oral_expression_skills'              => 'required|in:1,2,3,4,5,no_basis',
            'time_management_skills'              => 'required|in:1,2,3,4,5,no_basis'
            ]);
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Please indicate whether you accept or decline to provide a recommendation.',
            'action.in'       => 'The action must be either accept or decline.',
        ];
    }
}
