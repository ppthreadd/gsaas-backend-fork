<?php

namespace App\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class PersonalAccessToken extends SanctumPersonalAccessToken
{
    protected $casts = [
        'abilities' => 'json',
        'meta'      => 'json',
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];
}