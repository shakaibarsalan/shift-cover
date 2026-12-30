<?php

namespace App\Notifications;

use App\Models\Ask;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

final class CoverNeeded extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Ask $ask) {}

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    /** The queue may be slow. Nobody should be asked for a shift that is already covered. */
    public function shouldSend(): bool
    {
        return $this->ask->request->isOpen() && $this->ask->answer === null;
    }

    public function toMail(User $person): MailMessage
    {
        $request = $this->ask->request;
        $shift = $request->shift;
        // The link only opens a page with two buttons. Mail programs open links on their own to check them,
        // and that must not give anybody a shift.
        $link = URL::temporarySignedRoute('ask.show', $shift->starts_at, ['ask' => $this->ask]);

        return (new MailMessage)
            ->subject("Can you take {$shift->label()}?")
            ->greeting("Hello {$person->name},")
            ->line("{$request->asker->name} cannot work {$shift->label()}".($shift->skill ? " ({$shift->skill->name})." : '.'))
            ->line('You are free then and it fits your hours. The first yes gets the shift.')
            ->action('Yes or no', $link);
    }
}
