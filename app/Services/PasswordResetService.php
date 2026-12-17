<?php

namespace App\Services;

use App\Models\User;
use App\Models\PasswordResetToken;
use App\Models\PasswordSetToken;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Notifications\PasswordResetNotification;
use App\Notifications\GPMCPasswordSetNotification;

class PasswordResetService
{
    public function sendSetLink(string $email): void
    {
        $user = User::where('email', $email)->first();
        if (!$user) return;

        $plainToken = Str::random(64);
        $hashedToken = Hash::make($plainToken);

        $user->passwordSetToken()->updateOrCreate(
            ['email' => $user->email],
            ['token' => $hashedToken, 'created_at' => now()]
        );

        $resetUrl = config('app.frontend_url')
                    . '/reset-password?token=' . $plainToken
                    . '&email=' . urlencode($user->email);

        $user->notify(new GPMCPasswordSetNotification($resetUrl));
    }

    public function sendResetLink(string $email): void
    {
        $user = User::where('email', $email)->first();
        if (!$user) return;

        $plainToken = Str::random(64);
        $hashedToken = Hash::make($plainToken);

        $user->passwordResetToken()->updateOrCreate(
            ['email' => $user->email],
            ['token' => $hashedToken, 'created_at' => now()]
        );

        $resetUrl = config('app.frontend_url')
                    . '/reset-password?token=' . $plainToken
                    . '&email=' . urlencode($user->email);

        $user->notify(new PasswordResetNotification($resetUrl));
    }

    public function resetOrSetPassword(string $email, string $plainToken, string $newPassword): bool
    {
        // Check password_reset_tokens (expiring)
        $resetRecord = PasswordResetToken::where('email', $email)->first();
        if ($resetRecord && Hash::check($plainToken, $resetRecord->token)) {
            $expireMinutes = config('auth.passwords.users.expire', 120);
            if ($resetRecord->created_at->addMinutes($expireMinutes)->isPast()) {
                return false;
            }
            $user = $resetRecord->user;
            $user->update(['password' => Hash::make($newPassword)]);
            $resetRecord->delete();
            return true;
        }

        // Check password_set_tokens (non‑expiring)
        $setRecord = PasswordSetToken::where('email', $email)->first();
        if ($setRecord && Hash::check($plainToken, $setRecord->token)) {
            $user = $setRecord->user;
            $user->update(['password' => Hash::make($newPassword)]);
            $setRecord->delete();
            return true;
        }

        return false;
    }
}