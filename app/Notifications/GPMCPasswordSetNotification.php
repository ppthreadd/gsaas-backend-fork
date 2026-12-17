<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue as QueueAttribute;

#[Connection('redis')]
#[QueueAttribute('emails')]
class GPMCPasswordSetNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function viaQueues(): array
    {
        return ['mail' => 'emails'];
    }

    public $tokenLink;

    /**
     * Create a new notification instance.
     */
    public function __construct($tokenLink)
    {
        $this->tokenLink = $tokenLink;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('GPMC Account Created - Please Set Your Password')
            ->view('emails.password-reset.gpmc-password-set', [
                'tokenLink' => $this->tokenLink,
                'logoPath' => public_path('images/gs-logo.png'),
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
