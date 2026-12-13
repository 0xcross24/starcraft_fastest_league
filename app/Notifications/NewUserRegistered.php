<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Emailed to the owner account(s) whenever someone creates an account.
 */
class NewUserRegistered extends Notification
{
    public function __construct(
        public User $user,
        public ?string $ip = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("SFL: new account {$this->user->player_name}")
            ->line("A new account was created on the site.")
            ->line("Player name: {$this->user->player_name}")
            ->line("Email: {$this->user->email}")
            // Shown in the owner's time zone (EST/EDT), not the app's UTC.
            ->line('Created: ' . $this->user->created_at?->copy()->setTimezone('America/New_York')->format('D, M j, Y g:i A T'))
            ->line('IP address: ' . ($this->ip ?? 'unknown'))
            ->action('Open in admin', route('admin.users.edit', $this->user));
    }
}
