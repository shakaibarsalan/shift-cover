<?php

namespace App\Actions;

use App\Models\CoverRequest;
use App\Models\CoverStatus;
use Illuminate\Support\Facades\DB;

/** "I can come after all." Works until somebody has said yes. */
final class TakeBack
{
    public function __invoke(CoverRequest $request): void
    {
        DB::transaction(function () use ($request) {
            $request = CoverRequest::query()->lockForUpdate()->findOrFail($request->id);
            if (! $request->isOpen()) {
                throw new Refused($request->cover ? "{$request->cover->name} already has this shift." : 'This request is closed.');
            }
            $request->update(['status' => CoverStatus::Withdrawn, 'settled_at' => now()]);
        }, attempts: 3);
    }
}
