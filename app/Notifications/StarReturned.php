<?php

namespace App\Notifications;

use App\Models\Star;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class StarReturned extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Star $star, public readonly ?string $comment) {}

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
            ->subject("{$this->star->full_name} is back to draft")
            ->line("An editor has returned your profile of {$this->star->full_name} to draft.")
            ->lines($this->comment === null ? [] : ['Their comment:', ...Str::of($this->comment)->split('/\R+/')])
            ->action('Open the draft', route('dashboard.stars.edit', $this->star));
    }
}
