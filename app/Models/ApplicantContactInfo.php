<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ApplicantContactInfo extends Model
{
    use HasFactory;

    protected $table = 'applicant_contact_infos';

    protected $fillable = [
        'contact_type',
        'contact_details'
    ];

    /**
     * Get the basic info that owns this contact info
     */
    public function basicInfo()
    {
        return $this->belongsTo(ApplicantBasicInfo::class, 'applicant_basic_info_id');
    }
}