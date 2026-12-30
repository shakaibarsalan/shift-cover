<?php

namespace App\Actions;

use App\Models\Ask;
use App\Models\CoverRequest;
use App\Models\Shift;
use App\Models\User;
use App\Notifications\CoverNeeded;
use App\Rota\Candidate;
use App\Rota\Candidates;
use Illuminate\Support\Facades\DB;

/**
 * Somebody cannot come. Everybody who may take the shift is asked, and nobody else is bothered.
 *
 * The messages go into the queue inside the transaction. The queue is a table in the same database, so either
 * the request and its messages are both saved or neither is. With a queue somewhere else this would have to change.
 */
final class AskForCover
{
    public function __construct(private readonly Candidates $candidates, private readonly TellManagers $tell) {}

    public function __invoke(User $asker, Shift $shift, ?string $reason = null): CoverRequest
    {
        return DB::transaction(function () use ($asker, $shift, $reason) {
            $shift = Shift::query()->lockForUpdate()->findOrFail($shift->id);
            if ($shift->user_id !== $asker->id) {
                throw new Refused('This is not your shift any more.');
            }
            if ($shift->hasStarted()) {
                throw new Refused('This shift has already started. Please call your manager.');
            }
            if ($shift->openRequest()->exists()) {
                throw new Refused('You have already asked for this shift.');
            }

            $request = CoverRequest::create(['shift_id' => $shift->id, 'asked_by' => $asker->id, 'reason' => $reason]);
            $request->asks()->createMany(
                $this->candidates->for($shift)
                    ->filter(fn (Candidate $c) => $c->canTakeIt())
                    ->map(fn (Candidate $c) => ['user_id' => $c->person->id]),
            );

            $asks = $request->asks()->with('person')->get();
            $asks->each(fn (Ask $ask) => $ask->person->notify(new CoverNeeded($ask)));
            if ($asks->isEmpty()) {
                $this->tell->nobodyLeft($request);
            }

            return $request;
        }, attempts: 3);
    }
}
