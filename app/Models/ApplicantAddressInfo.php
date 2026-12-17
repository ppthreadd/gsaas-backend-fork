<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantAddressInfo extends Model
{
    use HasFactory;

    protected $table = 'applicant_address_info';
    protected $primaryKey = 'applicant_basic_info_id';
    public $incrementing = false;
    protected $keyType = 'integer';
    
    protected $fillable = [
        'street_address',
        'zip_code_id'
    ];

    public function basicInfo(): BelongsTo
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