<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApplicantAcademicInfo extends Model
{
    use HasFactory;
    protected $table = 'applicant_academic_infos';
    protected $fillable = [
        'institution_name',
        'degree_level',
        'degree_received',
        'year_received',
        'specialization_major',
        'documents'
    ];

    protected $casts = [
        'documents' => 'array',
        'year_received' => 'integer',
    ];

    public function basicInfo(): BelongsTo
    {
        return $this->belongsTo(ApplicantBasicInfo::class, 'applicant_basic_info_id');
    }
}