<?php

use App\Models\CoverRequest;
use App\Models\Shift;
use App\Models\User;
use App\Rota\Candidates;

test('the demo rota keeps its own rules, whatever day it is made on', function (string $now) {
    $this->travelTo($now);
    $this->seed();
    $this->seed(); // a second start of the containers changes nothing

    expect(User::query()->count())->toBe(8)->and(CoverRequest::query()->count())->toBe(2);
    foreach (Shift::query()->with(['team', 'skill', 'person.skills'])->get() as $shift) {
        expect(app(Candidates::class)->problemsOf($shift->person, $shift))->toBe([], "{$shift->person->name}, {$shift->label()}");
    }
})->with(['a Monday' => '2027-01-04 09:00', 'a Sunday night' => '2027-01-10 23:30', 'the week the clocks change' => '2027-03-24 12:00']);
