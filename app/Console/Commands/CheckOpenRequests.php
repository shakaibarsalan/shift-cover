<?php

namespace App\Console\Commands;

use App\Actions\TellManagers;
use App\Models\CoverRequest;
use App\Models\CoverStatus;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/** Runs every five minutes. Running it twice, or an hour late, does no harm. */
final class CheckOpenRequests extends Command
{
    protected $signature = 'cover:check';

    protected $description = 'Tell the managers about shifts that start soon and are not covered, and close the ones that have started';

    public function handle(TellManagers $tell): int
    {
        $closed = CoverRequest::query()
            ->where('status', CoverStatus::Open)
            ->whereHas('shift', fn (Builder $shift) => $shift->where('starts_at', '<=', now()))
            ->update(['status' => CoverStatus::Unfilled, 'settled_at' => now()]);

        $soon = CoverRequest::query()
            ->where('status', CoverStatus::Open)
            ->whereNull('manager_told_at')
            ->whereHas('shift', fn (Builder $shift) => $shift->where('starts_at', '<=', now()->addDay()))
            ->with('shift.team')
            ->get()
            ->each($tell->soon(...));

        $this->info("{$closed} closed, {$soon->count()} told");

        return self::SUCCESS;
    }
}
