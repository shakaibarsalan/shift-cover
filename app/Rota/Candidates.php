<?php

namespace App\Rota;

use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as Models;
use Illuminate\Support\Collection;

/** Who could work a shift. The same check runs for the whole team and again for the one person who says yes. */
final class Candidates
{
    /**
     * Everybody in the team except the one who has the shift now.
     *
     * @return Collection<int, Candidate>
     */
    public function for(Shift $shift): Collection
    {
        $people = User::query()
            ->where('team_id', $shift->team_id)
            ->when($shift->user_id, fn (Builder $query) => $query->whereKeyNot($shift->user_id))
            ->with('skills')
            ->orderBy('name')
            ->get();
        $booked = $this->booked($people, [$shift]);

        return $people->toBase()->map(fn (User $person) => new Candidate(
            $person,
            $this->problems($person, $shift, $booked->get($person->id) ?? new Models),
        ))->values();
    }

    /** @return list<Problem> */
    public function problemsOf(User $person, Shift $shift): array
    {
        return $this->problems($person, $shift, $this->booked([$person], [$shift])->get($person->id) ?? new Models);
    }

    /**
     * The same for several shifts with one query, for the list of everything that needs cover.
     *
     * @param  iterable<Shift>  $shifts
     * @return array<int, list<Problem>> by the id of the shift
     */
    public function problemsOfEach(User $person, iterable $shifts): array
    {
        $shifts = array_values([...$shifts]);
        $booked = $shifts ? $this->booked([$person], $shifts)->get($person->id) ?? new Models : new Models;
        $problems = [];
        foreach ($shifts as $shift) {
            $problems[$shift->id] = $this->problems($person, $shift, $booked);
        }

        return $problems;
    }

    /**
     * @param  Models<int, Shift>  $booked  all shifts of this person that can matter, and maybe more
     * @return list<Problem>
     */
    private function problems(User $person, Shift $shift, Models $booked): array
    {
        $others = $booked->reject(fn (Shift $other) => $other->is($shift))->map(fn (Shift $other) => $other->span());
        $problems = Rules::of($shift->team)->problems($shift->span(), $others);
        if ($shift->skill && ! $person->loadMissing('skills')->skills->contains($shift->skill)) {
            array_unshift($problems, new Problem(Reason::Skill, "is not trained for {$shift->skill->name}"));
        }

        return $problems;
    }

    /**
     * What these people work around these shifts. One query, however many there are of both.
     *
     * @param  iterable<User>  $people
     * @param  non-empty-list<Shift>  $shifts
     * @return Collection<int, Models<int, Shift>> by the id of the person
     */
    private function booked(iterable $people, array $shifts): Collection
    {
        $windows = array_map(fn (Shift $shift) => Rules::of($shift->team)->window($shift->span()), $shifts);
        $window = new Span(
            min(array_map(fn (Span $w) => $w->start, $windows)),
            max(array_map(fn (Span $w) => $w->end, $windows)),
        );

        /** @var Collection<int, Models<int, Shift>> */
        return Shift::query()
            ->whereIn('user_id', collect($people)->pluck('id'))
            ->during($window)
            ->orderBy('starts_at')
            ->get()
            ->groupBy('user_id')
            ->toBase();
    }
}
