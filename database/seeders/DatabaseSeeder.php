<?php

namespace Database\Seeders;

use App\Actions\AskForCover;
use App\Actions\SayNo;
use App\Models\CoverRequest;
use App\Models\Role;
use App\Models\Shift;
use App\Models\Skill;
use App\Models\Team;
use App\Models\User;
use App\Rota\Span;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/** An invented team with a rota for this week and the next two. Everybody's password is "password". */
class DatabaseSeeder extends Seeder
{
    private const array TIMES = ['E' => ['07:00', '15:00'], 'L' => ['14:00', '22:00'], 'N' => ['22:00', '07:00']];

    /** Monday to Sunday. A small letter needs the first skill of the person. */
    private const array PEOPLE = [
        'Ruth Adler' => [Role::Manager, ['Nurse'], 'E E E E - - -'],
        'Maya Lind' => [Role::Member, ['Nurse'], 'e e - e e - -'],
        'Omar Said' => [Role::Member, ['Nurse'], 'l l l - - - e'],
        'Tomasz Bak' => [Role::Member, ['Nurse'], '- - - l l l -'],
        'Ines Duarte' => [Role::Member, ['Nurse', 'Driver'], 'n n - - - - n'],
        'Grace Obi' => [Role::Member, ['Driver'], '- - n n n - -'],
        'Leo Martin' => [Role::Member, [], 'L - E E - E E'],
        'Hana Sato' => [Role::Member, [], '- L L - L - L'],
    ];

    public function run(): void
    {
        if (Team::query()->exists()) {
            return; // The containers start more often than once.
        }
        $team = Team::create(['name' => 'Fern Road', 'timezone' => 'Europe/London']);
        $skills = collect(['Nurse', 'Driver'])
            ->mapWithKeys(fn (string $name) => [$name => Skill::create(['team_id' => $team->id, 'name' => $name])]);
        $monday = Span::week(CarbonImmutable::now(), $team->timezone)->start;
        $password = Hash::make('password');

        foreach (self::PEOPLE as $name => [$role, $has, $pattern]) {
            $first = strtolower(explode(' ', $name)[0]);
            $person = User::create(['team_id' => $team->id, 'name' => $name, 'email' => "$first@example.com", 'password' => $password, 'role' => $role]);
            $trained = $skills->only($has);
            $person->skills()->attach($trained->pluck('id'));
            for ($week = 0; $week < 3; $week++) {
                foreach (explode(' ', $pattern) as $day => $kind) {
                    if ($kind !== '-') {
                        $span = Span::local($monday->addDays($week * 7 + $day)->toDateString(), ...self::TIMES[strtoupper($kind)], timezone: $team->timezone);
                        Shift::create([
                            'team_id' => $team->id, 'user_id' => $person->id,
                            'skill_id' => ctype_lower($kind) ? $trained->first()?->id : null,
                            'starts_at' => $span->start->utc(), 'ends_at' => $span->end->utc(),
                        ]);
                    }
                }
            }
        }

        // Two requests to begin with: one for a nurse and one that anybody could take.
        $this->ask($team, 'Maya Lind', 'dentist');
        $request = $this->ask($team, 'Leo Martin', 'my sister gets married');
        $first = $request?->asks()->with('person')->first();
        if ($request && $first) {
            app(SayNo::class)($first->person, $request);
        }
    }

    private function ask(Team $team, string $name, string $reason): ?CoverRequest
    {
        $person = User::query()->where('name', $name)->sole();
        $shift = Shift::query()->whereBelongsTo($person, 'person')->where('starts_at', '>', now()->addDays(2))->orderBy('starts_at')->first();

        return $shift ? app(AskForCover::class)($person, $shift, $reason) : null;
    }
}
