<?php

namespace App\Http\Requests\Applicant;

use App\Enums\ProgramLevel;
use App\Models\Program;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = Auth::user();
        if ($this->isMethod('get') || $this->isMethod('post')) {
            return $user && $user->basicInfo()->exists();
        }
        $applicationInfo = $this->route('applicationInfo');
        return $applicationInfo && $applicationInfo->basicInfo->user_id === $user->id;
    }

    protected function getExpectedRequirementTypes(): array
    {
        $programCode = $this->input('program_code');
        $isInternational = $this->input('is_international', false);

        $types = ['2x2_picture', 'proof_of_payment'];

        if ($programCode) {
            $program = Program::where('code', $programCode)->first();
            if ($program && !empty($program->required_documents)) {
                $types = array_merge($types, $program->required_documents);
            }
        }

        if ($isInternational) {
            $types = array_merge($types, [
                'toefl_or_english_certification',
                'passport_photocopy',
            ]);
        }

        return $types;
    }

    public function rules(): array
    {
        if ($this->isMethod('get') || $this->isMethod('delete') || $this->isMethod('patch')) {
            return [];
        }

        $rules = [
            'program_code'          => 'required|string|exists:programs,code',
            'term_id'               => [
                'required',
                'integer',
                'exists:academic_terms,id',
                Rule::unique('application_info', 'term_id')
                    ->where(function ($query) {
                        $user = Auth::user();
                        $basicInfo = $user->basicInfo;
                        if (!$basicInfo) {
                            return $query->whereRaw('1 = 0');
                        }
                        return $query->where('applicant_basic_info_id', $basicInfo->id)
                                    ->whereNull('deleted_at');
                    })
                    ->when($this->isMethod('put') || $this->isMethod('patch'), function ($rule) {
                        $application = $this->route('applicationInfo') ?? $this->route('application');
                        if ($application) {
                            $rule->ignore($application->id);
                        }
                        return $rule;
                    }),
            ],
            'future_plans'          => 'required|string',
            'preferred_professors'  => 'nullable|array',
            'preferred_professors.*'=> 'string|max:255',
            'is_international'      => 'required|boolean',
            'is_psae_applicant'     => 'required|boolean'
        ];

        $expectedTypes = $this->getExpectedRequirementTypes();

        $rules['requirements'] = [
            'required',
            'array',
            function ($attribute, $value, $fail) use ($expectedTypes) {
                $keys = array_keys($value);
                $missing = array_diff($expectedTypes, $keys);
                $extra = array_diff($keys, $expectedTypes);
                if (!empty($missing)) {
                    $fail('Missing requirement(s): ' . implode(', ', $missing));
                }
                if (!empty($extra)) {
                    $fail('Unexpected requirement(s): ' . implode(', ', $extra));
                }
            },
        ];

        foreach ($expectedTypes as $type) {
            $rules["requirements.{$type}"] = [
                'required',
                function ($attribute, $value, $fail) {
                    if (is_string($value) && $value === 'old') {
                        return;
                    }
                    if ($value instanceof UploadedFile) {
                        $validator = validator([$attribute => $value], [$attribute => 'file|mimes:pdf,jpg,jpeg,png|max:5120']);
                        if ($validator->fails()) {
                            $fail($validator->errors()->first($attribute));
                        }
                        return;
                    }
                    $fail("Invalid value for {$attribute}");
                },
            ];
        }

        $rules['referees'] = [
            'required',
            'array',
            function ($attribute, $value, $fail) {
                $programCode = $this->input('program_code');
                $program = Program::where('code', $programCode)->first();

                $required = match ($program?->level) {
                    ProgramLevel::DOCTORATE => 3,
                    default => 2,
                };

                $activeCount = collect($value)->filter(fn($ref) => !($ref['to_delete'] ?? false))->count();

                if ($activeCount < $required) {
                    $fail("You must provide at least {$required} referees for this program (excluding those marked for deletion).");
                }
            },
        ];
        $rules['referees.*.id']  = 'sometimes';
        $rules['referees.*.name']  = 'required|string|max:255';
        $rules['referees.*.email'] = 'required|email|max:255';
        $rules['referees.*.position']  = 'required|string|max:50';
        $rules['referees.*.institution']  = 'required|string|max:50';
        $rules['referees.*.to_delete'] = 'sometimes|boolean';

        return $rules;
    }
}