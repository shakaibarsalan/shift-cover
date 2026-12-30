<?php

namespace App\Rota;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * A stretch of time between two moments. Lengths are real hours: a night shift from 22:00 to 06:00 is
 * 7 hours long when the clocks go forward and 9 when they go back.
 */
final readonly class Span
{
    public function __construct(public CarbonImmutable $start, public CarbonImmutable $end)
    {
        if ($end <= $start) {
            throw new InvalidArgumentException('A span must end after it starts.');
        }
    }

    /** From the times on a wall clock. An end that is not later than the start is on the next day. */
    public static function local(string $day, string $from, string $to, string $timezone): self
    {
        $start = CarbonImmutable::parse("$day $from", $timezone);
        $lastDay = $to <= $from ? CarbonImmutable::parse($day)->addDay()->toDateString() : $day;

        return new self($start, CarbonImmutable::parse("$lastDay $to", $timezone));
    }

    /** Monday to Monday, where the team is. */
    public static function week(CarbonImmutable $moment, string $timezone): self
    {
        $monday = $moment->setTimezone($timezone)->startOfWeek(CarbonImmutable::MONDAY);

        return new self($monday, $monday->addWeek());
    }

    public function hours(): float
    {
        return $this->start->diffInMinutes($this->end, true) / 60;
    }

    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    /** Hours between the two, or 0 when they touch or overlap. */
    public function gapTo(self $other): float
    {
        [$first, $second] = $this->start <= $other->start ? [$this, $other] : [$other, $this];

        return $second->start <= $first->end ? 0.0 : $first->end->diffInMinutes($second->start, true) / 60;
    }

    /** How many hours of this fall into the other. */
    public function hoursIn(self $other): float
    {
        return $this->overlaps($other)
            ? (new self($this->start->max($other->start), $this->end->min($other->end)))->hours()
            : 0.0;
    }

    public function widen(int $hours): self
    {
        return new self($this->start->subHours($hours), $this->end->addHours($hours));
    }
}
