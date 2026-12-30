<?php

use App\Actions\AskForCover;
use App\Actions\SayNo;
use App\Actions\SayYes;
use App\Models\Ask;
use App\Models\Team;
use App\Models\User;
use App\Notifications\CoverNeeded;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    config(['queue.default' => 'database']);
    $this->team = Team::factory()->create();
    $this->boss = User::factory()->for($this->team)->manager()->create(['name' => 'Ruth']);
    shift($this->boss, '2027-01-07');
    $this->maya = person($this->team, 'Maya');
    $this->omar = person($this->team, 'Omar');
    $this->sara = person($this->team, 'Sara');
    $this->shift = shift($this->maya, '2027-01-07');
    $this->request = app(AskForCover::class)($this->maya, $this->shift, 'dentist');
    $this->link = function (User $person): string {
        $ask = Ask::query()->where('user_id', $person->id)->sole();

        return (new CoverNeeded($ask))->toMail($person)->actionUrl;
    };
    $this->work = fn () => $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();
    $this->subjects = fn () => Mail::mailer('array')->getSymfonyTransport()->messages()
        ->map(fn ($mail) => $mail->getOriginalMessage()->getTo()[0]->getAddress().': '.$mail->getOriginalMessage()->getSubject())->all();
});

test('the mails go out from the queue and say what it is about', function () {
    ($this->work)();
    expect(($this->subjects)())->toBe([
        "{$this->omar->email}: Can you take Thu 7 Jan, 07:00 to 15:00?",
        "{$this->sara->email}: Can you take Thu 7 Jan, 07:00 to 15:00?",
    ]);
});

test('a slow queue does not ask for a shift that is covered by now', function () {
    app(SayYes::class)($this->omar, $this->request);
    ($this->work)();
    expect(($this->subjects)())->toBe([
        "{$this->boss->email}: Covered: Thu 7 Jan, 07:00 to 15:00",
        "{$this->maya->email}: Covered: Thu 7 Jan, 07:00 to 15:00",
    ]);
});

test('a slow queue does not ask somebody who has already said no', function () {
    app(SayNo::class)($this->omar, $this->request);
    ($this->work)();
    expect(($this->subjects)())->toBe(["{$this->sara->email}: Can you take Thu 7 Jan, 07:00 to 15:00?"]);
});

test('a slow queue does not worry the managers about a shift that is covered by now', function () {
    app(SayNo::class)($this->omar, $this->request);
    app(SayNo::class)($this->sara, $this->request);
    app(SayYes::class)($this->sara, $this->request);
    ($this->work)();
    expect(($this->subjects)())->toHaveCount(2)->each->toContain('Covered:');
});

test('the link works without a login, and opening it decides nothing', function () {
    $link = ($this->link)($this->omar);
    $this->get($link)->assertOk()->assertInertia(fn (Page $page) => $page->component('Answer', false)
        ->where('shift', 'Thu 7 Jan, 07:00 to 15:00')->where('asker', 'Maya')->where('closed', null));
    expect($this->shift->fresh()->user_id)->toBe($this->maya->id);

    $this->post($link, ['answer' => 'yes'])->assertRedirect();
    expect($this->shift->fresh()->user_id)->toBe($this->omar->id);
    $this->assertGuest();
});

test('the late one sees who was first', function () {
    $late = ($this->link)($this->sara);
    $this->post(($this->link)($this->omar), ['answer' => 'yes']);
    $this->from($late)->post($late, ['answer' => 'yes'])->assertSessionHasErrors(['refused' => 'Omar said yes first. Thank you anyway!']);
    $this->get($late)->assertInertia(fn (Page $page) => $page->where('closed', 'Omar said yes first.'));
});

test('a link is for one person and one shift, and ends when the shift starts', function () {
    $link = ($this->link)($this->omar);
    $other = Ask::query()->where('user_id', $this->sara->id)->sole();
    $this->get(preg_replace('~/asks/\d+~', "/asks/{$other->id}", $link))->assertForbidden();
    $this->get(URL::route('ask.show', $other))->assertForbidden();
    $this->travelTo('2027-01-07 07:00:01');
    $this->post($link, ['answer' => 'yes'])->assertForbidden();
});
