<?php

use App\Actions\AskForCover;
use App\Models\Shift;
use App\Models\Skill;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    $this->team = Team::factory()->create(['name' => 'Fern Road']);
    $this->boss = User::factory()->for($this->team)->manager()->create(['name' => 'Ruth']);
    $this->maya = person($this->team, 'Maya');
    $this->omar = person($this->team, 'Omar');
    $this->shift = shift($this->maya, '2027-01-07');
});

test('without a login there is only the login page', function () {
    $this->get('/')->assertRedirect('/login');
    $this->post('/login', ['email' => $this->maya->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
    $this->post('/login', ['email' => $this->maya->email, 'password' => 'password'])->assertRedirect('/');
    $this->assertAuthenticatedAs($this->maya);
});

test('a login gets a new session, so nobody can plant one before', function () {
    $this->get('/login');
    $before = session()->getId();
    $this->post('/login', ['email' => $this->maya->email, 'password' => 'password']);
    expect(session()->getId())->not->toBe($before);
});

test('passwords cannot be tried out forever', function () {
    foreach (range(1, 5) as $_) {
        $this->post('/login', ['email' => $this->maya->email, 'password' => 'wrong'])->assertRedirect();
    }
    $this->post('/login', ['email' => $this->maya->email, 'password' => 'password'])->assertTooManyRequests();
});

test('the page shows this week, the hours and what needs cover', function () {
    shift($this->omar, '2027-01-10', '22:00', '06:00');
    shift($this->omar, '2027-01-02'); // the week before
    app(AskForCover::class)($this->maya, $this->shift, 'dentist');

    $this->actingAs($this->omar)->get('/')->assertInertia(fn (Page $page) => $page->component('Rota', false)
        ->where('week.start', '2027-01-04')
        ->where('week.label', '4 January to 10 January 2027')
        ->has('people', 3)
        ->where('people.0.name', 'Omar') // I am at the top
        ->where('people.0.hours', 2) // two of the eight hours are before midnight on Sunday
        ->where('people.1.name', 'Maya')
        ->where('people.1.hours', 8)
        ->has('shifts', 2)
        ->where('shifts.0', ['id' => $this->shift->id, 'person' => $this->maya->id, 'date' => '2027-01-07', 'from' => '07:00',
            'to' => '15:00', 'skill' => null, 'over' => false, 'needsCover' => true])
        ->has('requests', 1)
        ->where('requests.0.mine', false)
        ->where('requests.0.reason', 'dentist')
        ->where('requests.0.problems', []));
});

test('the page says why I cannot take a shift', function () {
    shift($this->omar, '2027-01-06', '14:00', '22:00');
    app(AskForCover::class)($this->maya, $this->shift);
    $this->actingAs($this->omar)->get('/')
        ->assertInertia(fn (Page $page) => $page->where('requests.0.problems', ['would have only 9 hours of rest']));
});

test('the page needs the same number of queries for a small and a large team', function () {
    Notification::fake();
    $count = function () {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->actingAs($this->omar->fresh())->get('/')->assertOk();

        return count(DB::getQueryLog());
    };
    app(AskForCover::class)($this->maya, $this->shift);
    $few = $count();
    foreach (range(1, 25) as $i) {
        $person = person($this->team, "P$i");
        app(AskForCover::class)($person, shift($person, '2027-01-0'.(5 + $i % 4)));
    }
    expect($count())->toBe($few);
});

test('asking and answering on the page', function () {
    $this->actingAs($this->maya)->from('/')->post("/shifts/{$this->shift->id}/cover", ['reason' => 'dentist'])
        ->assertRedirect('/')->assertSessionHas('said', '2 colleagues have been asked. The shift is yours until somebody says yes.');
    $request = $this->shift->openRequest()->sole();
    $this->actingAs($this->omar)->from('/')->post("/cover/{$request->id}/answer", ['answer' => 'maybe'])->assertSessionHasErrors('answer');
    $this->actingAs($this->omar)->from('/')->post("/cover/{$request->id}/answer", ['answer' => 'yes'])->assertSessionHas('said');
    expect($this->shift->fresh()->user_id)->toBe($this->omar->id);
});

test('another team does not see anything, not even that it exists', function () {
    $stranger = User::factory()->manager()->create();
    $request = app(AskForCover::class)($this->maya, $this->shift);
    $this->actingAs($stranger);
    $this->get("/shifts/{$this->shift->id}/candidates")->assertNotFound();
    $this->post("/shifts/{$this->shift->id}/cover")->assertNotFound();
    $this->delete("/shifts/{$this->shift->id}")->assertNotFound();
    $this->post("/cover/{$request->id}/answer", ['answer' => 'yes'])->assertNotFound();
    $this->delete("/cover/{$request->id}")->assertNotFound();
    $this->get('/')->assertInertia(fn (Page $page) => $page->has('shifts', 0)->has('requests', 0)->has('people', 1));
});

test('only the one who asked can take a request back', function () {
    $request = app(AskForCover::class)($this->maya, $this->shift);
    $this->actingAs($this->omar)->delete("/cover/{$request->id}")->assertNotFound();
    $this->actingAs($this->maya)->delete("/cover/{$request->id}")->assertRedirect();
    expect($request->fresh()->isOpen())->toBeFalse();
});

test('colleagues hear how many can come, and only a manager reads why somebody cannot', function () {
    shift($this->omar, '2027-01-06', '14:00', '22:00');
    $this->actingAs($this->maya)->getJson("/shifts/{$this->shift->id}/candidates")
        ->assertExactJson(['can' => 1, 'of' => 2, 'people' => null]);
    $this->actingAs($this->boss)->getJson("/shifts/{$this->shift->id}/candidates")->assertJsonPath('people', [
        ['id' => $this->omar->id, 'problems' => ['would have only 9 hours of rest']],
        ['id' => $this->boss->id, 'problems' => []],
    ]);
});

describe('a manager plans a shift', function () {
    test('it lands on the rota with the time of the team\'s clock', function () {
        $skill = Skill::create(['team_id' => $this->team->id, 'name' => 'Nurse']);
        $this->omar->skills()->attach($skill);
        $this->actingAs($this->boss)->post('/shifts', ['person' => $this->omar->id, 'skill' => $skill->id, 'date' => '2027-07-05', 'from' => '22:00', 'to' => '07:00'])
            ->assertSessionHasNoErrors();
        $shift = Shift::query()->latest('id')->first();
        // Summer time: 22:00 in London is 21:00 in UTC.
        expect($shift->starts_at->format('Y-m-d H:i'))->toBe('2027-07-05 21:00')->and($shift->span()->hours())->toBe(9.0);
    });

    test('the rules hold for managers too', function () {
        $this->actingAs($this->boss)->post('/shifts', ['person' => $this->maya->id, 'date' => '2027-01-07', 'from' => '14:00', 'to' => '20:00'])
            ->assertSessionHasErrors(['person' => 'Maya already works Thu 07:00 to 15:00.']);
        expect(Shift::query()->count())->toBe(1);
    });

    test('nobody from another team can be put on it, and nobody else may plan', function () {
        $shift = ['person' => person(Team::factory()->create())->id, 'date' => '2027-01-08', 'from' => '14:00', 'to' => '20:00'];
        $this->actingAs($this->boss)->post('/shifts', $shift)->assertSessionHasErrors('person');
        $theirs = Skill::create(['team_id' => Team::factory()->create()->id, 'name' => 'Nurse']);
        $this->post('/shifts', ['person' => $this->omar->id, 'skill' => $theirs->id] + $shift)->assertSessionHasErrors('skill');
        $this->actingAs($this->omar)->post('/shifts', ['person' => $this->omar->id] + $shift)->assertForbidden();
        $this->actingAs($this->omar)->delete("/shifts/{$this->shift->id}")->assertForbidden();
        $this->actingAs($this->boss)->delete("/shifts/{$this->shift->id}")->assertRedirect();
        expect(Shift::query()->count())->toBe(0);
    });
});
