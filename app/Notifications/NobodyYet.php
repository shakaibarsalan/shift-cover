<?php

namespace App\Notifications;

use App\Models\CoverRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class NobodyYet extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public CoverRequest $request, public string $why) {}

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function shouldSend(): bool
    {
        return $this->request->isOpen();
    }

    public function toMail(User $manager): MailMessage
    {
        $shift = $this->request->shift;

        return (new MailMessage)
            ->subject("Still open: {$shift->label()}")
            ->greeting("Hello {$manager->name},")
            ->line("{$this->request->asker->name} cannot work {$shift->label()}. {$this->why}")
            ->action('See who could be asked', route('rota'));
    }
}
