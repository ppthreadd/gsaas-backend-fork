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

#[Connection('redis')]
#[QueueAttribute('emails')]
class RefereeDeclinationNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public ApplicationRefereeInfo $referee;

    public function __construct(ApplicationRefereeInfo $referee)
    {
        $this->referee = $referee;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Referee Recommendation Declined – UPLB Graduate School',
        );
    }

    public function content(): Content
    {
        $basicInfo = $this->referee->application->basicInfo;
        $program = $this->referee->application->program;
        $term = $this->referee->application->term;
        $termDisplay = $term ? $term->getLabel() : 'Academic term not specified';

        return new Content(
            view: 'emails.applicant.referee-declination',
            with: [
                'applicantName' => $basicInfo->full_name ?? $basicInfo->first_name,
                'refereeName'   => $this->referee->name,
                'programName'   => $program->label ?? 'Graduate Program',
                'termDisplay'   => $termDisplay,
                'declinedAt'    => now()->timezone('Asia/Manila')->format('F j, Y, g:i a e'),
                'logoPath'      => public_path('images/gs-logo.png'),
            ]
        );
    }
}
