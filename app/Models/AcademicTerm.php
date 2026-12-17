<?php

namespace App\Models;

use App\Enums\AcademicTermStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicTerm extends Model
{
    protected $fillable = [
        'academic_year',
        'frequency',
        'term_position',
        'admission_response_deadline',
        'status',
    ];

    protected $casts = [
        'admission_response_deadline' => 'datetime',
        'status' => AcademicTermStatus::class,
    ];

    public function applications(): HasMany
    {
        return $this->hasMany(ApplicationInfo::class, 'term_id');
    }

    public function originalDeferrals(): HasMany
    {
        return $this->hasMany(ApplicationInfo::class, 'original_term_id');
    }

    public function deferredEnrollments(): HasMany
    {
        return $this->hasMany(ApplicationInfo::class, 'defer_to_term_id');
    }

    /**
     * Generate the label dynamically from term_position, frequency, and academic_year.
     * Examples: "First Semester A.Y. 2026-2027", "Third Trimester A.Y. 2026-2027", "Midyear A.Y. 2026-2027"
     */
    public function getLabel(): string
    {
        $positionText = match ($this->term_position) {
            '1st' => 'First',
            '2nd' => 'Second',
            '3rd' => 'Third',
            '4th' => 'Fourth',
            'midyear' => 'Midyear',
            default => $this->term_position,
        };

        $frequencyText = match ($this->frequency) {
            'semestral' => 'Semester',
            'trimestral' => 'Trimester',
            default => $this->frequency,
        };

        if ($this->term_position === 'midyear') {
            return "{$positionText} A.Y. {$this->academic_year}";
        }

        return "{$positionText} {$frequencyText} A.Y. {$this->academic_year}";
    }
}