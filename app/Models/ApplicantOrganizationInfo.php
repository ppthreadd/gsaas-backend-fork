<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantOrganizationInfo extends Model
{
    use HasFactory;

    protected $table = 'applicant_organization_infos';

    protected $fillable = [
        'organization',
        'position',
        'is_active',
        'year_start',
        'year_end'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'year_start' => 'integer',
        'year_end' => 'integer',
    ];

    public function basicInfo(): BelongsTo
    {
        return $this->belongsTo(ApplicantBasicInfo::class, 'applicant_basic_info_id');
    }
}