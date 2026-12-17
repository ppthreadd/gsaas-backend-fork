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
class ApplicantSubmissionConfirmation extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public ApplicationInfo $application;

    /**
     * Create a new message instance.
     */
    public function __construct(ApplicationInfo $application)
    {
        $this->application = $application;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'You have successfully submitted your application',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $basicInfo = $this->application->basicInfo;
        $referees = $this->application->refereeInfos->map(fn($r) => [
            'name' => $r->name,
            'email' => $r->email,
        ]);

        $deadline = $this->application->program?->referral_deadline;
        $deadlineFormatted = $deadline ? Carbon::parse($deadline)->format('F j, Y') : null;

        $submittedAt = $this->application->submitted_at
            ? Carbon::parse($this->application->submitted_at)
                ->timezone('Asia/Manila')
                ->format('F j, Y, g:i a') . ' (Philippine Standard Time, GMT+8)'
            : now()->timezone('Asia/Manila')->format('F j, Y, g:i a') . ' (Philippine Standard Time, GMT+8)';

        return new Content(
            view: 'emails.applicant.applicant-submission',
            with: [
                'applicantName' => $basicInfo->full_name ?? $basicInfo->first_name,
                'programName'   => $this->application->program->label ?? 'Graduate Program',
                'termDisplay'   => $this->application->term->getLabel(),
                'submittedAt'   => $submittedAt,
                'referees'      => $referees,
                'deadline'      => $deadlineFormatted,
                'logoPath'      => public_path('images/gs-logo.png'),
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
