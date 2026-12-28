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

    /** The profile or its author may be deleted before the email leaves. */
    public bool $deleteWhenMissingModels = true;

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
        $name = ['name' => $this->star->full_name];

        return (new MailMessage)
            ->subject(__(':name is published', $name))
            ->line(__('An editor has published your profile of :name.', $name))
            ->action(__('View the profile'), route('stars.show', $this->star));
    }
}
