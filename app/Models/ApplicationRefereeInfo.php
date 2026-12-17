<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ApplicationRefereeInfo extends Model
{
        use SoftDeletes;

    protected $table = 'application_referee_info';

    protected $fillable = [
        'application_info_id',
        'name',
        'email',
        'position',
        'institution',
        'recommendation',
        'token',
        'token_email',
        'token_status',
    ];

    protected $casts = [
        'recommendation' => 'array',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(ApplicationInfo::class, 'application_info_id');
    }

    public function checkTokenStatus(): string
    {
        if ($this->token_status === 'expired') {
            return 'expired';
        }

        if (!is_null($this->recommendation) && $this->recommendation !== []) {
            return 'referred';
        }

        $application = $this->application;
        if (!$application) {
            return $this->token_status;
        }
        
        $program = $application->program;
        if (!$program) {
            return $this->token_status;
        }

        $deadline = $program->referral_deadline;

        if ($deadline) {
            $deadline = $deadline instanceof Carbon
                ? $deadline->copy()->setTimezone('Asia/Manila')
                : Carbon::parse($deadline, 'Asia/Manila');

            if ($deadline->endOfDay()->isPast()) {
                $this->update(['token_status' => 'expired']);
                return 'expired';
            }
        }

        return $this->token_status;
    }

    public function markAsReferred(): void
    {
        $this->update([
            'token_status' => 'referred'
        ]);
    }

    public function pauseToken(): void
    {
        $this->update([
            'token_status' => 'paused'
        ]);
    }

    public function expireToken(): void
    {
        $this->update([
            'token_status' => 'expired'
        ]);
    }

    public function generateToken(): string
    {
        $token = Str::random(60);
        
        $this->update([
            'token' => $token,
            'token_status' => 'pending',
            'token_email' => $this->email
        ]);

        return $token;
    }
}