<?php

use App\Actions\AskForCover;
use App\Models\Team;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->team = Team::factory()->create();
    $this->maya = person($this->team, 'Maya');
    $this->omar = person($this->team, 'Omar');
    $this->shift = shift($this->maya, '2027-01-07');
});

test('a token opens the API and closes it again', function () {
    $this->getJson('/api/shifts')->assertUnauthorized();
    $this->postJson('/api/token', ['email' => $this->maya->email, 'password' => 'wrong', 'device' => 'phone'])->assertUnprocessable();
    $token = $this->postJson('/api/token', ['email' => $this->maya->email, 'password' => 'password', 'device' => 'phone'])
        ->assertCreated()->json('token');

    $this->withToken($token)->getJson('/api/shifts')->assertOk()->assertExactJson([[
        'id' => $this->shift->id,
        'starts_at' => '2027-01-07T07:00:00+00:00',
        'ends_at' => '2027-01-07T15:00:00+00:00',
        'hours' => 8,
        'skill' => null,
        'needs_cover' => false,
    ]]);

    $this->withToken($token)->deleteJson('/api/token')->assertNoContent();
    $this->app['auth']->forgetGuards();
    $this->withToken($token)->getJson('/api/shifts')->assertUnauthorized();
});

test('asking, finding and taking a shift', function () {
    Sanctum::actingAs($this->maya);
    $id = $this->postJson("/api/shifts/{$this->shift->id}/cover", ['reason' => 'dentist'])
        ->assertCreated()->assertJson(['status' => 'open', 'asked_by' => 'Maya', 'reason' => 'dentist'])->json('id');
    $this->getJson('/api/cover')->assertExactJson([]);

    Sanctum::actingAs($this->omar);
    $this->getJson('/api/cover')->assertJsonCount(1)->assertJsonPath('0.id', $id);
    $this->postJson("/api/cover/$id/answer", ['answer' => 'yes'])->assertOk()->assertJson(['status' => 'covered', 'covered_by' => 'Omar']);
    $this->getJson('/api/shifts')->assertJsonPath('0.id', $this->shift->id);
});

test('shifts of another team and shifts that have started are not offered', function () {
    $stranger = person(Team::factory()->create(), 'Stranger');
    app(AskForCover::class)($this->maya, $this->shift);
    Sanctum::actingAs($stranger);
    $this->getJson('/api/cover')->assertExactJson([]);
    Sanctum::actingAs($this->omar);
    $this->getJson('/api/cover')->assertJsonCount(1);
    $this->travelTo('2027-01-07 07:00:01');
    $this->getJson('/api/cover')->assertExactJson([]);
});

test('the API answers in JSON even when nobody asks for it', function () {
    Sanctum::actingAs($this->omar);
    $this->post("/api/shifts/{$this->shift->id}/cover")->assertConflict()->assertJson(['message' => 'This is not your shift any more.']);
});

test('a shift that does not fit is not offered, and too late is a 409 with the reason', function () {
    $request = app(AskForCover::class)($this->maya, $this->shift);
    $sara = person($this->team, 'Sara');
    $evening = shift($sara, '2027-01-06', '14:00', '22:00');
    Sanctum::actingAs($sara);
    $this->getJson('/api/cover')->assertExactJson([]);
    $this->postJson("/api/cover/{$request->id}/answer", ['answer' => 'yes'])->assertConflict()
        ->assertJson(['message' => 'You cannot take this shift. The rota says that Sara would have only 9 hours of rest.']);
    $evening->delete();
    $this->getJson('/api/cover')->assertJsonCount(1);
});
