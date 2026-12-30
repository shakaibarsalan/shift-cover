<?php

namespace App\Actions;

use App\Models\CoverRequest;
use App\Models\Role;
use App\Models\User;
use App\Notifications\NobodyYet;
use App\Notifications\ShiftCovered;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification;

final class TellManagers
{
    /** The person who asked hears it too: they can stay at home now. */
    public function covered(CoverRequest $request): void
    {
        $people = $this->managersOf($request)->push($request->asker)->unique('id')->whereNotIn('id', [$request->covered_by]);
        Notification::send($people, new ShiftCovered($request));
    }

    public function nobodyLeft(CoverRequest $request): void
    {
        $this->once($request, 'Everybody who could take it has said no, or nobody could.');
    }

    public function soon(CoverRequest $request): void
    {
        $this->once($request, 'It starts in less than a day and nobody has said yes yet.');
    }

    /** One message about a request is enough. The update decides who sends it when two processes try. */
    private function once(CoverRequest $request, string $why): void
    {
        $first = CoverRequest::query()->whereKey($request->id)->whereNull('manager_told_at')->update(['manager_told_at' => now()]);
        if ($first) {
            Notification::send($this->managersOf($request), new NobodyYet($request, $why));
        }
    }

    /** @return Collection<int, User> */
    private function managersOf(CoverRequest $request): Collection
    {
        return User::query()->where('team_id', $request->shift->team_id)->where('role', Role::Manager)->get();
    }
}
