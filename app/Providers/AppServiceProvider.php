<?php

namespace App\Providers;

use App\Notifications\ApplicantSubmissionConfirmation;
use App\Notifications\ApplicationScreenedNotification;
use App\Notifications\ApplicationReturnedNotification;
use App\Notifications\EvaluatedByUnitNotification;
use App\Notifications\AdmittedNotification;
use App\Notifications\DeniedAdmissionNotification;
use App\Notifications\GPMCPasswordSetNotification;
use App\Notifications\PasswordResetNotification;
use App\Notifications\RefereeDeclinationNotification;
use App\Notifications\RefereeRecommendationNotification;
use App\Models\Program;
use App\Models\ApplicationInfo;
use App\Models\PersonalAccessToken;
use App\Observers\ApplicationInfoObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
    }

    public function boot(): void
    {
        $this->app->booted(function () {
            ApplicationInfo::observe(ApplicationInfoObserver::class);
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('guest', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        Queue::route([
            ApplicantSubmissionConfirmation::class   => ['redis', 'emails'],
            ApplicationScreenedNotification::class   => ['redis', 'emails'],
            ApplicationReturnedNotification::class   => ['redis', 'emails'],
            EvaluatedByUnitNotification::class       => ['redis', 'emails'],
            AdmittedNotification::class              => ['redis', 'emails'],
            DeniedAdmissionNotification::class       => ['redis', 'emails'],
            PasswordResetNotification::class         => ['redis', 'emails'],
            GPMCPasswordSetNotification::class       => ['redis', 'emails'],
            RefereeRecommendationNotification::class => ['redis', 'emails'],
            RefereeDeclinationNotification::class    => ['redis', 'emails'],
        ]);
    }
}