<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Confirms that the login Gmail on an account was changed, either by the
 * account owner after the one-time password check or by an administrator.
 */
class EmailChangeCompletedNotification extends Notification
{
    public function __construct(
        public string $newEmail,
        public bool $changedByAdmin = false,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'email_change_completed',
            'title' => 'Gmail updated',
            'message' => $this->changedByAdmin
                ? "The school office reset the Gmail used to sign in to {$this->newEmail}."
                : "Your login Gmail is now {$this->newEmail}.",
            'url' => route('account-settings.edit'),
        ];
    }
}
