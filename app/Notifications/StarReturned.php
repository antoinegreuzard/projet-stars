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

    /** The profile or its author may be deleted before the email leaves. */
    public bool $deleteWhenMissingModels = true;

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
        $name = ['name' => $this->star->full_name];

        return (new MailMessage)
            ->subject(__(':name is back to draft', $name))
            ->line(__('An editor has returned your profile of :name to draft.', $name))
            ->lines($this->comment === null ? [] : [__('Their comment:'), ...Str::of($this->comment)->split('/\R+/')])
            ->action(__('Open the draft'), route('dashboard.stars.edit', $this->star));
    }
}
