<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FacultyUnit extends Model
{
    protected $fillable = [
        'name', 
        'short_name',
        'college_id'
    ];

    public function college() {
        return $this->belongsTo(College::class);
    }

    public function programs() {
        return $this->hasMany(Program::class);
    }
}
