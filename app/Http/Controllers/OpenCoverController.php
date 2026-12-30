<?php

namespace App\Http\Controllers;

use App\Http\Resources\CoverRequestResource;
use App\Models\CoverRequest;
use App\Models\CoverStatus;
use App\Models\User;
use App\Rota\Candidates;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** For the API: the open shifts that I could take. */
class OpenCoverController extends Controller
{
    public function __invoke(#[CurrentUser] User $user, Candidates $candidates): AnonymousResourceCollection
    {
        $open = CoverRequest::query()
            ->where('status', CoverStatus::Open)
            ->where('asked_by', '!=', $user->id)
            ->whereHas('shift', fn (Builder $shift) => $shift->where('team_id', $user->team_id)->where('starts_at', '>', now()))
            ->with(['shift.team', 'shift.skill', 'asker', 'cover'])
            ->get();
        $problems = $candidates->problemsOfEach($user, $open->pluck('shift'));

        return CoverRequestResource::collection(
            $open->filter(fn (CoverRequest $r) => $problems[$r->shift_id] === [])->sortBy('shift.starts_at')->values(),
        );
    }
}
