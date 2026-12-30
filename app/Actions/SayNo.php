<?php

namespace App\Actions;

use App\Models\Answer;
use App\Models\CoverRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** A no can still become a yes while the shift is open. When the last person has said no, the managers hear of it. */
final class SayNo
{
    public function __construct(private readonly TellManagers $tell) {}

    public function __invoke(User $person, CoverRequest $request): void
    {
        DB::transaction(function () use ($person, $request) {
            // Without this lock the last two could say no at the same moment, each still see the other as
            // undecided, and no manager would ever be told.
            $request = CoverRequest::query()->lockForUpdate()->findOrFail($request->id);
            if (! $request->isOpen()) {
                return;
            }
            $request->asks()->updateOrCreate(['user_id' => $person->id], ['answer' => Answer::No, 'answered_at' => now()]);
            if ($request->asks()->whereNull('answer')->doesntExist()) {
                $this->tell->nobodyLeft($request);
            }
        }, attempts: 3);
    }
}
