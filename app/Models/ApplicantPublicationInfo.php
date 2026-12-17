<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantPublicationInfo extends Model
{
    use HasFactory;

    protected $table = 'applicant_publication_infos';

    protected $fillable = [
        'title',
        'is_published',
        'info'
    ];

    protected $casts = [
        'is_published' => 'boolean',
    ];

    public function basicInfo(): BelongsTo
    {
        return $this->belongsTo(ApplicantBasicInfo::class, 'applicant_basic_info_id');
    }
}