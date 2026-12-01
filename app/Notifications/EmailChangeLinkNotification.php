<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The "Request for email changing" email. It is sent to the address the
 * account currently signs in with and carries the button that opens the
 * email change form.
 */
class EmailChangeLinkNotification extends Notification
{
    public function __construct(
        public string $recipientName,
        public string $currentEmail,
        public string $newEmail,
        public string $url,
    ) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $school = Setting::current()->school_name ?: config('app.name');

        $message = (new MailMessage)
            ->subject("Request for email changing - {$school}")
            ->view('emails.auth.email-change-link', [
                'schoolName' => $school,
                'recipientName' => $this->recipientName,
                'currentEmail' => $this->currentEmail,
                'newEmail' => $this->newEmail,
                'url' => $this->url,
            ]);

        if ($fromAddress = config('mail.from.address')) {
            $message->from($fromAddress, $school);
        }

        return $message;
    }
}
