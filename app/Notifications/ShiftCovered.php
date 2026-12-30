<?php

namespace App\Notifications;

use App\Models\CoverRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class ShiftCovered extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public CoverRequest $request) {}

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(User $person): MailMessage
    {
        $shift = $this->request->shift;
        $whose = $person->is($this->request->asker) ? 'your shift' : "the shift of {$this->request->asker->name}";

        return (new MailMessage)
            ->subject("Covered: {$shift->label()}")
            ->greeting("Hello {$person->name},")
            ->line("{$this->request->cover?->name} takes $whose on {$shift->label()}. The rota is up to date.")
            ->action('Open the rota', route('rota'));
    }
}
