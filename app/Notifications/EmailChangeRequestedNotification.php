<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the administration that a student or guardian asked to change the
 * Gmail address they use to sign in. The Users table carries the "Reset
 * Gmail" action that resolves the request.
 */
class EmailChangeRequestedNotification extends Notification
{
    public function __construct(
        public string $requesterName,
        public string $requesterRole,
        public string $currentEmail,
        public string $newEmail,
        public int $emailChangeRequestId,
        public string $reviewUrl,
    ) {}

    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'email_change_request',
            'title' => 'Gmail change request',
            'message' => "{$this->requesterName} ({$this->requesterRole}) asked to change the login Gmail from {$this->currentEmail} to {$this->newEmail}.",
            'email_change_request_id' => $this->emailChangeRequestId,
            'url' => $this->reviewUrl,
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $school = Setting::current()->school_name ?: config('app.name');

        $message = (new MailMessage)
            ->subject("Gmail change request - {$this->requesterName}")
            ->greeting('Gmail change request')
            ->line("{$this->requesterName} ({$this->requesterRole}) asked to change the Gmail used to sign in.")
            ->line("Current Gmail: {$this->currentEmail}")
            ->line("Requested Gmail: {$this->newEmail}")
            ->action('Review in the Users table', $this->reviewUrl)
            ->line('Use the Reset Gmail action on that row to apply or clear the request.');

        if ($fromAddress = config('mail.from.address')) {
            $message->from($fromAddress, $school);
        }

        return $message;
    }
}
