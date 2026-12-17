<?php

namespace App\Http\Requests\Applicant;

use App\Enums\ProgramLevel;
use App\Models\Program;
use Illuminate\Support\Facades\Auth;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RefereeUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = Auth::user();
        if ($this->isMethod('get') || $this->isMethod('post')) {
            return $user && $user->basicInfo()->exists();
        }
        $applicationInfo = $this->route('applicationInfo');
        return $applicationInfo && $applicationInfo->basicInfo->user_id === $user->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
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
