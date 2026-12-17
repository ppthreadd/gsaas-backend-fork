<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantEmploymentInfo extends Model
{
    use HasFactory;

    protected $table = 'applicant_employment_infos';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'position',
        'institution',
        'street_address',
        'zip_code_id',
        'employer_contact_number',
        'employer_email',
        'is_active',
        'year_start',
        'year_end'
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'is_active' => 'boolean',
        'year_start' => 'integer',
        'year_end' => 'integer'
    ];

    public function basicInfo()
    {
        return $this->belongsTo(ApplicantBasicInfo::class, 'applicant_basic_info_id');
    }

    public function zipCode(): BelongsTo
    {
        return $this->belongsTo(ZipCode::class);
    }

    public function getFullAddressAttribute(): string
    {
        $zip = $this->zipCode;
        
        return implode(', ', array_filter([
            $this->street_address,
            $zip?->city?->name,
            $zip?->city?->division?->name,
            $zip?->city?->division?->country?->name,
            $zip?->code
        ]));
    }
}