<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Enums\AdmissionRecommendation;

class ApplicationGPMCAssessment extends Model
{
    protected $table = 'application_gpmc_assessments';

    protected $fillable = [
        'application_info_id',
        'user_id',
        'suggested_recommendation',
        'remarks'
    ];

    protected $casts = [
        'suggested_recommendation' => AdmissionRecommendation::class,
    ];

    public function application()
    {
        return $this->belongsTo(ApplicationInfo::class, 'application_info_id');
    }

    public function member()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
