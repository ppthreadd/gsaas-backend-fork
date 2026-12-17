<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Country extends Model
{
    use HasFactory;

    protected $table = 'countries'; 
    protected $fillable = ['label'];

    public function divisions(): HasMany
    {
        return $this->hasMany(Division::class);
    }
}