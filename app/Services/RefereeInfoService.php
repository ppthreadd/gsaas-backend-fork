<?php

namespace App\Services;

use App\Models\ApplicationInfo;
use App\Models\ApplicationRefereeInfo;
use App\Notifications\RefereeDeclinationNotification;
use App\Notifications\RefereeRecommendationNotification;
use App\Services\Concerns\ClearsApplicantCache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class RefereeInfoService
{
    use ClearsApplicantCache;

    public function syncReferees(ApplicationInfo $application, array $inputReferees): void
    {
        foreach ($inputReferees as $ref) {
            $id = $ref['id'] ?? null;
            $toDelete = !empty($ref['to_delete']);

            if ($id && $id !== 'new' && $toDelete) {
                $application->refereeInfos()->where('id', $id)->delete();
                continue;
            } elseif ($id === 'new' || !$id) {
                $application->refereeInfos()->create([
                    'name'        => $ref['name'],
                    'email'       => $ref['email'],
                    'position'    => $ref['position'],
                    'institution' => $ref['institution'],
                ]);
                continue;
            } elseif ($id && !$toDelete) {
                $referee = $application->refereeInfos()->find($id);
                if ($referee) {
                    $referee->update([
                        'name'        => $ref['name'],
                        'email'       => $ref['email'],
                        'position'    => $ref['position'],
                        'institution' => $ref['institution'],
                    ]);
                }
                continue;
            }
        }
    }

    public function sendRefereeMail(ApplicationRefereeInfo $referee, ApplicationInfo $application): void
    {
        Mail::to($referee->email)->send(new RefereeRecommendationNotification($referee));
    }

    public function getRefereeByToken(string $token): ?ApplicationRefereeInfo
    {
        return ApplicationRefereeInfo::where('token', $token)
            ->with('application.program')
            ->first();
    }

    public function canSubmit(ApplicationRefereeInfo $referee): bool
    {
        $status = $referee->checkTokenStatus();
        return $status === 'pending';
    }

    public function submitRecommendation(ApplicationRefereeInfo $referee, array $data): ApplicationRefereeInfo
    {
        $attributes = [
            'recommendation' => $data,
            'token_status'   => 'referred',
        ];

        if ($referee->exists) {
            $referee->update($attributes);
        } else {
            $referee->fill($attributes);
        }

        $basicInfo = $referee->application?->basicInfo;
        if ($basicInfo) {
            $this->bumpApplicantCacheVersion($basicInfo);
        }

        Log::info('Recommendation submitted', ['referee_id' => $referee->id]);

        return $referee->exists ? $referee->fresh() : $referee;
    }

    public function declineRecommendation(ApplicationRefereeInfo $referee): void
    {
        $attributes = [
            'token_status'   => 'expired',
            'recommendation' => null,
        ];

        if ($referee->exists) {
            $referee->update($attributes);
        } else {
            $referee->fill($attributes);
        }

        Log::info('Recommendation declined', ['referee_id' => $referee->id, 'email' => $referee->email]);

        $basicInfo = $referee->application?->basicInfo;
        if ($basicInfo) {
            $this->bumpApplicantCacheVersion($basicInfo);

            // Send notification to applicant
            $applicantEmail = $basicInfo->user->email;
            Mail::to($applicantEmail)->send(new RefereeDeclinationNotification($referee));
        }
    }
}