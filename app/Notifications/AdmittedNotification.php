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
class AdmittedNotification extends Mailable implements ShouldQueue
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
            subject: 'Congratulations! You Have Been Admitted – UPLB Graduate School',
        );
    }

    public function content(): Content
    {
        $basicInfo = $this->application->basicInfo;
        $program = $this->application->program;
        $term = $this->application->term;
        $admissionDeadline = $term->admission_response_deadline
            ? Carbon::parse($term->admission_response_deadline)
                ->timezone('Asia/Manila')
                ->format('F j, Y, g:i a') . ' (Philippine Standard Time, GMT+8)'
            : null;

        return new Content(
            view: 'emails.applicant.application-admitted',
            with: [
                'applicantName'             => $basicInfo->full_name ?? $basicInfo->first_name,
                'programName'               => $program->label ?? 'Graduate Program',
                'termDisplay'               => $term->getLabel(),
                'admissionResponseDeadline' => $term->admission_response_deadline,
                'adviser'                   => $this->application->adviser_name,
                'adviserEmail'              => $this->application->adviser_email,
                'admissionDeadline'         => $admissionDeadline,
                'applicationId'             => $this->application->id,
                'logoPath'                  => public_path('images/gs-logo.png'),
            ]
        );
    }
}
