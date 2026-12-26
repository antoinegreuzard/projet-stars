<?php

namespace App\Notifications;

use App\Models\Star;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StarPublished extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Star $star) {}

    /**
     * @return list<string>
     */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject("{$this->star->full_name} is published")
            ->line("An editor has published your profile of {$this->star->full_name}.")
            ->action('View the profile', route('stars.show', $this->star));
    }
}
