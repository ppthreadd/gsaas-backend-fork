<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// UNUSED
class FacultyMember extends Model
{
    use HasFactory;

    protected $table = 'faculty_member';

    protected $fillable = [
        'name',
        'position',
        'faculty_unit_id',
    ];

    public function facultyUnit()
    {
        return $this->belongsTo(FacultyUnit::class);
    }
}