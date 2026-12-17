<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Auth\Passwords\CanResetPassword as CanResetPasswordTrait;
use App\Notifications\PasswordResetNotification;

use App\Enums\ProgramRole;
use App\Enums\UserRole;

class User extends Authenticatable implements CanResetPassword
{
    use HasApiTokens, HasFactory, Notifiable, CanResetPasswordTrait;

    protected $fillable = [
        'email',
        'password',
        'user_type',
        'programs',

        'last_login_at',
        'last_login_ip',
        'last_logout_at'
    ];
    
    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'programs' => 'array',
        'last_login_at' => 'datetime',
        'last_logout_at' => 'datetime',

        'user_type' => UserRole::class,
        'programs.*.role' => ProgramRole::class
    ];

    public function passwordResetToken(){
        return $this->hasOne(PasswordResetToken::class, 'email', 'email');
    }

    public function passwordSetToken(){
        return $this->hasOne(PasswordSetToken::class, 'email', 'email');
    }

    public function sessions()
    {
        return $this->hasMany(Session::class);
    }

    public function basicInfo()
    {
        return $this->hasOne(ApplicantBasicInfo::class);
    }

    public function getProgramCodes(): array
    {
        $programs = $this->programs ?? [];

        if (is_string($programs)) {
            $programs = json_decode($programs, true) ?? [];
        }

        return array_column($programs, 'id');
    }
}