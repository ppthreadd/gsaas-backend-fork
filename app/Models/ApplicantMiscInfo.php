<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApplicantMiscInfo extends Model
{
    use HasFactory;

    protected $primaryKey = 'applicant_basic_info_id';
    protected $table = 'applicant_misc_info';
    public $incrementing = false;
    protected $keyType = 'integer';

    protected $fillable = [
        'is_applying_for_scholarship',
        'scholarships',
        'planned_enrollment_status'
    ];

    protected $casts = [
        'is_applying_for_scholarship' => 'boolean',
        'scholarships'                => 'array',
    ];

    /**
     * Get the basic info associated with this misc info.
     */
    public function basicInfo()
    {
        return $this->belongsTo(ApplicantBasicInfo::class, 'applicant_basic_info_id');
    }
}