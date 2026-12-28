<?php

namespace App\Notifications;

use App\Enums\TwoFactorEvent;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TwoFactorChanged extends Notification implements ShouldQueue
{
    use Queueable;

    /** The account may be deleted before the email leaves. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public readonly TwoFactorEvent $event) {}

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
            ->subject($this->event->subject())
            ->line($this->event->message())
            ->line(__('If this was not you, choose a new password and tell the administrator of the site.'));
    }
}
