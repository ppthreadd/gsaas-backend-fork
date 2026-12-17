<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Program extends Model
{
    use HasFactory;

    protected $primaryKey = 'code';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'code',
        'label',
        'level',
        'has_thesis_requirement',
        'faculty_unit_id',
        'application_deadline',
        'referral_deadline',
        'required_documents'
    ];

    protected $casts = [
        'has_thesis_requirement' => 'boolean',
        'required_documents' => 'array',
        'application_deadline' => 'datetime',
        'referral_deadline' => 'datetime',
    ];

    public function facultyUnit()
    {
        return $this->belongsTo(FacultyUnit::class);
    }
}