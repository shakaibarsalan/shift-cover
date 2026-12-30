<?php

use App\Models\Shift;
use App\Models\Skill;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)
    ->beforeEach(function () {
        // A Monday morning in London. Everything below happens in the week after it.
        $this->travelTo('2027-01-04 09:00:00');
    })
    ->in('Feature');

// Several processes have to see the same rows, so nothing here can hide in one open transaction.
pest()->extend(TestCase::class)->use(DatabaseTruncation::class)->in('Race');

function person(Team $team, string $name = 'Omar', ?Skill $skill = null): User
{
    $person = User::factory()->for($team)->create(['name' => $name]);
    if ($skill) {
        $person->skills()->attach($skill);
    }

    return $person;
}

function shift(User $person, string $day, string $from = '07:00', string $to = '15:00', ?Skill $skill = null): Shift
{
    return Shift::factory()->for($person, 'person')->at($day, $from, $to)->create(['skill_id' => $skill?->id]);
}
