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
            ->line('Created: ' . $this->user->created_at?->toDayDateTimeString() . ' (' . config('app.timezone') . ')')
            ->line('IP address: ' . ($this->ip ?? 'unknown'))
            ->action('Open in admin', route('admin.users.edit', $this->user));
    }
}
