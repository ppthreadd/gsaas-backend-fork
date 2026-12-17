<?php

namespace App\Notifications;

use App\Models\ApplicationInfo;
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
class DeniedAdmissionNotification extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public ApplicationInfo $application;

    public function __construct(ApplicationInfo $application)
    {
        $this->application = $application;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Application Decision – UPLB Graduate School',
        );
    }

    public function content(): Content
    {
        $basicInfo = $this->application->basicInfo;
        $program = $this->application->program;
        $term = $this->application->term;

        return new Content(
            view: 'emails.applicant.application-denied',
            with: [
                'applicantName' => $basicInfo->full_name ?? $basicInfo->first_name,
                'programName'   => $program->label ?? 'Graduate Program',
                'termDisplay'   => $term->getLabel(),
                'applicationId' => $this->application->id,
                'logoPath'      => public_path('images/gs-logo.png'),
            ]
        );
    }
}
