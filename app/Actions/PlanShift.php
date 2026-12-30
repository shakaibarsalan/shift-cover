<?php

namespace App\Actions;

use App\Models\Shift;
use App\Models\User;
use App\Rota\Candidates;
use App\Rota\Problem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** A manager puts a shift on the rota. The rules are the same as for somebody who covers one. */
final class PlanShift
{
    public function __construct(private readonly Candidates $candidates) {}

    public function __invoke(Shift $shift): Shift
    {
        return DB::transaction(function () use ($shift) {
            // The same lock as in SayYes: the person may be taking another shift right now.
            $person = User::query()->lockForUpdate()->findOrFail($shift->user_id);
            if ($problems = $this->candidates->problemsOf($person, $shift)) {
                $reasons = implode(' and ', array_map(fn (Problem $p) => $p->text, $problems));
                throw ValidationException::withMessages(['person' => "{$person->name} $reasons."]);
            }
            $shift->save();

            return $shift;
        }, attempts: 3);
    }
}
