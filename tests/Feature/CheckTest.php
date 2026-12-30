<?php

use App\Actions\AskForCover;
use App\Models\CoverStatus;
use App\Models\Team;
use App\Models\User;
use App\Notifications\NobodyYet;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $team = Team::factory()->create();
    $this->boss = User::factory()->for($team)->manager()->create();
    $maya = person($team, 'Maya');
    person($team, 'Omar');
    $this->request = app(AskForCover::class)($maya, shift($maya, '2027-01-07'));
});

test('a day before the shift the managers are told, once', function () {
    $this->travelTo('2027-01-06 06:59:00');
    $this->artisan('cover:check');
    Notification::assertNotSentTo($this->boss, NobodyYet::class);

    $this->travelTo('2027-01-06 07:00:00');
    $this->artisan('cover:check')->expectsOutput('0 closed, 1 told');
    $this->artisan('cover:check')->expectsOutput('0 closed, 0 told');
    Notification::assertSentToTimes($this->boss, NobodyYet::class, 1);
});

test('when the shift starts the request is closed as unfilled', function () {
    $this->travelTo('2027-01-07 07:00:00');
    $this->artisan('cover:check')->expectsOutput('1 closed, 0 told');
    expect($this->request->fresh()->status)->toBe(CoverStatus::Unfilled);
});

test('the check is on the schedule', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('cover:check');
});
