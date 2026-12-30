<?php

namespace Database\Factories;

use App\Models\Shift;
use App\Models\User;
use App\Rota\Span;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Shift> */
class ShiftFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'team_id' => fn (array $all) => User::query()->whereKey($all['user_id'])->sole()->team_id,
            'starts_at' => now()->addWeek()->startOfDay()->addHours(7),
            'ends_at' => now()->addWeek()->startOfDay()->addHours(15),
        ];
    }

    /** By the clock on the wall in London, where the test teams are. */
    public function at(string $day, string $from, string $to): static
    {
        $span = Span::local($day, $from, $to, 'Europe/London');

        return $this->state(['starts_at' => $span->start->utc(), 'ends_at' => $span->end->utc()]);
    }
}
