<?php

namespace App\Notifications;

use App\Models\ApplicationRefereeInfo;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue as QueueAttribute;
use Illuminate\Queue\SerializesModels;
use Carbon\Carbon;

#[Connection('redis')]
#[QueueAttribute('emails')]
class RefereeRecommendationNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public ApplicationRefereeInfo $referee;

    public function __construct(ApplicationRefereeInfo $referee)
    {
        $this->referee = $referee;
    }

    public function envelope(): Envelope
    {
        $basicInfo = $this->referee->application->basicInfo;
        return new Envelope(
            subject: 'Referee Recommendation Request: ' . $basicInfo->full_name,
        );
    }

    public function content(): Content
    {
        $application = $this->referee->application;
        $basicInfo = $application->basicInfo;
        $program = $application->program;
        $deadline = $program->referral_deadline;
        $expiration = $deadline ? Carbon::parse($deadline)->format('F j, Y') : 'No expiration set';

        return new Content(
            view: 'emails.referee.referee_notification',
            with: [
                'logoPath' => public_path('images/gs-logo.png'),
                'applicantFullName' => $basicInfo->full_name,
                'applicantFirstName' => $basicInfo->first_name,
                'course' => $program->label ?? 'Graduate Program',
                'confirmationLink' => config('app.frontend_url') . '/referee/' . $this->referee->token,
                'expiration' => $expiration,
            ]
        );
    }
}
