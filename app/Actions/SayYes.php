<?php

namespace App\Actions;

use App\Models\Answer;
use App\Models\CoverRequest;
use App\Models\CoverStatus;
use App\Models\Shift;
use App\Models\User;
use App\Rota\Candidates;
use App\Rota\Problem;
use Illuminate\Support\Facades\DB;

/** The first yes gets the shift, if the rules still allow it. */
final class SayYes
{
    public function __construct(private readonly Candidates $candidates, private readonly TellManagers $tell) {}

    public function __invoke(User $person, CoverRequest $request): CoverRequest
    {
        return DB::transaction(function () use ($person, $request) {
            // Two locks, always in this order.
            // The request: whoever comes second waits here and then sees that the shift is gone.
            // The person: somebody can say yes to two shifts at once. Each may be fine and both together too much.
            // Nothing may be read before them. MySQL freezes what a transaction sees at its first ordinary read,
            // so a check that came earlier would not see what the others have just saved.
            $request = CoverRequest::query()->lockForUpdate()->findOrFail($request->id);
            $person = User::query()->lockForUpdate()->findOrFail($person->id);

            if (! $request->isOpen()) {
                throw new Refused($this->whyClosed($request, $person));
            }
            $shift = $request->shift;
            if ($shift->hasStarted()) {
                throw new Refused('This shift has already started.');
            }
            if ($shift->user_id === $person->id) {
                throw new Refused('This is your own shift. Take the request back instead.');
            }
            if ($problems = $this->candidates->problemsOf($person, $shift)) {
                $reasons = implode(' and ', array_map(fn (Problem $p) => $p->text, $problems));
                throw new Refused("You cannot take this shift. The rota says that {$person->name} $reasons.");
            }

            $shift->update(['user_id' => $person->id]);
            $request->asks()->updateOrCreate(['user_id' => $person->id], ['answer' => Answer::Yes, 'answered_at' => now()]);
            $request->update(['status' => CoverStatus::Covered, 'covered_by' => $person->id, 'settled_at' => now()]);

            $this->tell->covered($request);

            return $request;
        }, attempts: 3);
    }

    private function whyClosed(CoverRequest $request, User $person): string
    {
        return match (true) {
            $request->covered_by === $person->id => 'You already have this shift.',
            $request->status === CoverStatus::Covered => "{$request->cover?->name} said yes first. Thank you anyway!",
            $request->status === CoverStatus::Withdrawn => "{$request->asker->name} can come after all.",
            default => 'This shift has already started.',
        };
    }
}
