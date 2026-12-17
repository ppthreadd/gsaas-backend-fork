<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantBasicInfo extends Model
{
    use HasFactory;
    protected $table = 'applicant_basic_info'; 
    protected $fillable = [
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'sex',
        'date_of_birth',
        'citizenship',
        'civil_status',
        'religion'
    ];

    protected $casts = [
        'date_of_birth' => 'date:Y-m-d',
        'created_at' => 'datetime:Y-m-d H:i:s',
        'updated_at' => 'datetime:Y-m-d H:i:s',
    ];

    protected $appends = ['email', "full_name"]; 

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault([
            'email' => 'N/A',
        ]);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->middle_name} {$this->last_name} {$this->suffix}");
    }

    public function getEmailAttribute(): ?string
    {
        return $this->user->email ?? null;
    }

    public function miscInfo()
    {
        return $this->hasOne(ApplicantMiscInfo::class, 'applicant_basic_info_id');
    }

    public function addressInfo()
    {
        return $this->hasOne(ApplicantAddressInfo::class, 'applicant_basic_info_id');
    }

    public function contactInfos()
    {
        return $this->hasMany(ApplicantContactInfo::class);
    }

    public function employmentInfos()
    {
        return $this->hasMany(ApplicantEmploymentInfo::class);
    }
    
    public function organizationInfos()
    {
        return $this->hasMany(ApplicantOrganizationInfo::class);
    }

    public function scholarshipInfos()
    {
        return $this->hasMany(ApplicantScholarshipInfo::class);
    }

    public function publicationInfos()
    {
        return $this->hasMany(ApplicantPublicationInfo::class);
    }

    public function academicInfos()
    {
        return $this->hasMany(ApplicantAcademicInfo::class);
    }

    public function applicationInfos()
    {
        return $this->hasMany(ApplicationInfo::class);
    }
}