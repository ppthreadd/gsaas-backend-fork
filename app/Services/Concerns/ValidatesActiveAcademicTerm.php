<?php

namespace App\Services\Concerns;

use App\Enums\AcademicTermStatus;
use App\Models\AcademicTerm;
use App\Models\Program;
use Illuminate\Validation\ValidationException;

trait ValidatesActiveAcademicTerm
{
    /**
     * Validate that the academic term exists, is still open, and the program deadline has not lapsed more than 7 days.
     */
    protected function validateActiveAcademicTerm(int $termId, ?string $programCode = null): void
    {
        $term = AcademicTerm::find($termId);

        if (!$term) {
            throw ValidationException::withMessages([
                'term_id' => ['The selected academic term does not exist.'],
            ]);
        }

        if ($term->status === AcademicTermStatus::CLOSED) {
            throw ValidationException::withMessages([
                'term_id' => ['Applications cannot be created or submitted for a closed academic term.'],
            ]);
        }

        if ($term->status !== AcademicTermStatus::ACTIVE) {
            throw ValidationException::withMessages([
                'term_id' => ['Applications can only be created or updated during active terms.'],
            ]);
        }

        if ($programCode) {
            $program = Program::where('code', $programCode)->first();

            if (!$program) {
                throw ValidationException::withMessages([
                    'program_code' => ['The selected program does not exist.'],
                ]);
            }

            if ($program->application_deadline && now()->greaterThan($program->application_deadline->copy()->addDays(7))) {
                throw ValidationException::withMessages([
                    'program_code' => ['Applications cannot be created or submitted more than 7 days after the program application deadline.'],
                ]);
            }
        }
    }
}
