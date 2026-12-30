<?php

namespace App\Rota;

use App\Models\CoverRequest;
use App\Models\CoverStatus;
use App\Models\Shift;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** What the rota page shows for one week, seen by one person. Five or six queries for a team of any size. */
final readonly class Week
{
    public function __construct(private Candidates $candidates) {}

    /** @return array<string, mixed> */
    public function for(User $viewer, CarbonImmutable $moment): array
    {
        $team = $viewer->team;
        $rules = Rules::of($team);
        $week = Span::week($moment, $team->timezone);
        $people = $team->people()->with('skills')->orderBy('name')->get();
        $shifts = $team->shifts()->during($week)->with(['skill', 'openRequest'])->orderBy('starts_at')->get()
            ->each(fn (Shift $shift) => $shift->setRelation('team', $team));

        return [
            'team' => [
                'name' => $team->name,
                'rest' => $team->min_rest_hours,
                'hours' => $team->max_week_hours,
                'skills' => $team->skills()->orderBy('name')->get(['id', 'name']),
            ],
            'week' => [
                'start' => $week->start->toDateString(),
                'previous' => $week->start->subWeek()->toDateString(),
                'next' => $week->end->toDateString(),
                'days' => array_map(fn (int $day) => [
                    'date' => $week->start->addDays($day)->toDateString(),
                    'name' => $week->start->addDays($day)->format('D'),
                    'number' => $week->start->addDays($day)->format('j'),
                    'today' => $week->start->addDays($day)->isSameDay(now($team->timezone)),
                ], range(0, 6)),
                'label' => $week->start->format('j F').' to '.$week->end->subDay()->format('j F Y'),
            ],
            'people' => $people->map(fn (User $person) => [
                'id' => $person->id,
                'name' => $person->name,
                'skills' => $person->skills->pluck('name'),
                'hours' => round($rules->hoursIn($week, $shifts->where('user_id', $person->id)->map(fn (Shift $s) => $s->span())), 1),
            ]),
            // A night shift from Sunday is part of Monday's hours, but it is drawn on the day it starts.
            'shifts' => $shifts->filter(fn (Shift $shift) => $shift->starts_at >= $week->start)
                ->map(fn (Shift $shift) => $this->shift($shift))->values(),
            'requests' => $this->requests($viewer, $team),
        ];
    }

    /** @return array<string, mixed> */
    private function shift(Shift $shift): array
    {
        $start = $shift->starts_at->setTimezone($shift->team->timezone);

        return [
            'id' => $shift->id,
            'person' => $shift->user_id,
            'date' => $start->toDateString(),
            'from' => $start->format('H:i'),
            'to' => $shift->ends_at->setTimezone($shift->team->timezone)->format('H:i'),
            'skill' => $shift->skill?->name,
            'over' => $shift->hasStarted(),
            'needsCover' => $shift->openRequest !== null,
        ];
    }

    /** @return list<array<string, mixed>> everything that still needs somebody, in whatever week it is */
    private function requests(User $viewer, Team $team): array
    {
        $requests = CoverRequest::query()
            ->where('status', CoverStatus::Open)
            ->whereHas('shift', fn (Builder $shift) => $shift->where('team_id', $team->id)->where('starts_at', '>', now()))
            ->with(['shift.skill', 'asker', 'asks.person'])
            ->get()
            ->each(fn (CoverRequest $request) => $request->shift->setRelation('team', $team))
            ->sortBy('shift.starts_at');
        $problems = $this->candidates->problemsOfEach($viewer, $requests->pluck('shift')->where('user_id', '!=', $viewer->id));

        return array_values($requests->map(fn (CoverRequest $request) => [
            'id' => $request->id,
            'shift' => $request->shift->id,
            'label' => $request->shift->label(),
            'skill' => $request->shift->skill?->name,
            'reason' => $request->reason,
            'asker' => $request->asker->name,
            'mine' => $request->asked_by === $viewer->id,
            'asked' => $request->asks->map(fn ($ask) => ['name' => $ask->person->name, 'answer' => $ask->answer?->value])->values(),
            'answer' => $request->asks->firstWhere('user_id', $viewer->id)?->answer?->value,
            'problems' => array_map(fn (Problem $p) => $p->text, $problems[$request->shift->id] ?? []),
        ])->all());
    }
}
