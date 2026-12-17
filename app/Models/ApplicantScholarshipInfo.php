<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantScholarshipInfo extends Model
{
    use HasFactory;

    protected $table = 'applicant_scholarship_infos';

    protected $fillable = [
        'institution',
        'award',
        'year_received',
    ];

    protected $casts = [
        'year_received' => 'integer',
    ];

    public function basicInfo(): BelongsTo
    {
        return $this->belongsTo(ApplicantBasicInfo::class, 'applicant_basic_info_id');
    }
}