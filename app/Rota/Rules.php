<?php

namespace App\Rota;

use App\Models\Team;

/**
 * What a team has agreed on about working times. The defaults follow the EU's working time directive
 * (2003/88/EC): 11 hours of rest in a row and 48 hours a week. The directive allows the 48 as an average
 * over some months. Here it is a limit for every week, which is stricter and easier to explain.
 */
final readonly class Rules
{
    public function __construct(
        public int $minRestHours,
        public int $maxWeekHours,
        public string $timezone,
    ) {}

    public static function of(Team $team): self
    {
        return new self($team->min_rest_hours, $team->max_week_hours, $team->timezone);
    }

    /**
     * What stands against this shift for somebody who already works the others.
     *
     * @param  iterable<Span>  $booked
     * @return list<Problem>
     */
    public function problems(Span $shift, iterable $booked): array
    {
        $booked = [...$booked];
        foreach ($booked as $other) {
            if ($shift->overlaps($other)) {
                // Rest and hours say nothing useful about somebody who is at work at that time anyway.
                return [new Problem(Reason::Busy, "already works {$this->clock($other)}")];
            }
        }

        return array_values(array_filter([$this->restProblem($shift, $booked), $this->hoursProblem($shift, $booked)]));
    }

    /** @param  array<Span>  $booked */
    private function restProblem(Span $shift, array $booked): ?Problem
    {
        if (! $booked) {
            return null;
        }
        $shortest = min(array_map($shift->gapTo(...), $booked));

        return match (true) {
            $shortest >= $this->minRestHours => null,
            $shortest === 0.0 => new Problem(Reason::Rest, 'would have no rest in between'),
            default => new Problem(Reason::Rest, "would have only {$this->number($shortest)} hours of rest"),
        };
    }

    /** @param  array<Span>  $booked */
    private function hoursProblem(Span $shift, array $booked): ?Problem
    {
        // A shift over Sunday night counts in both weeks.
        $weeks = [Span::week($shift->start, $this->timezone), Span::week($shift->end->subMinute(), $this->timezone)];
        $most = max(array_map(fn (Span $week) => $this->hoursIn($week, [...$booked, $shift]), $weeks));

        return $most > $this->maxWeekHours
            ? new Problem(Reason::Hours, "would work {$this->number($most)} hours that week")
            : null;
    }

    /** @param  iterable<Span>  $spans */
    public function hoursIn(Span $week, iterable $spans): float
    {
        $hours = 0.0;
        foreach ($spans as $span) {
            $hours += $span->hoursIn($week);
        }

        return $hours;
    }

    /** Everything that can matter for this shift: its week or weeks, and the rest on both sides. */
    public function window(Span $shift): Span
    {
        $weeks = new Span(
            Span::week($shift->start, $this->timezone)->start,
            Span::week($shift->end->subMinute(), $this->timezone)->end,
        );

        return $weeks->widen($this->minRestHours);
    }

    private function clock(Span $span): string
    {
        return $span->start->setTimezone($this->timezone)->format('D H:i')
            .' to '.$span->end->setTimezone($this->timezone)->format('H:i');
    }

    private function number(float $hours): string
    {
        return rtrim(rtrim(number_format($hours, 1), '0'), '.');
    }
}
