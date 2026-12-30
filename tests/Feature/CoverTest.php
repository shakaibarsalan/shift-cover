<?php

use App\Actions\AskForCover;
use App\Actions\Refused;
use App\Actions\SayNo;
use App\Actions\SayYes;
use App\Actions\TakeBack;
use App\Models\CoverRequest;
use App\Models\CoverStatus;
use App\Models\Skill;
use App\Models\Team;
use App\Models\User;
use App\Notifications\CoverNeeded;
use App\Notifications\NobodyYet;
use App\Notifications\ShiftCovered;
use App\Rota\Candidates;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->team = Team::factory()->create();
    $this->nurse = Skill::create(['team_id' => $this->team->id, 'name' => 'Nurse']);
    $this->boss = User::factory()->for($this->team)->manager()->create(['name' => 'Ruth']);
    $this->maya = person($this->team, 'Maya', $this->nurse);
    $this->omar = person($this->team, 'Omar', $this->nurse);
    $this->shift = shift($this->maya, '2027-01-07', skill: $this->nurse);
    $this->ask = fn (?string $reason = null) => app(AskForCover::class)($this->maya, $this->shift, $reason);
});

test('only the people who may take the shift are asked', function () {
    $tired = person($this->team, 'Tired', $this->nurse);
    shift($tired, '2027-01-06', '14:00', '22:00');
    $untrained = person($this->team, 'Untrained');
    $elsewhere = person(Team::factory()->create(), 'Elsewhere');

    $request = ($this->ask)('dentist');

    expect($request->asks()->pluck('user_id')->all())->toBe([$this->omar->id]);
    Notification::assertSentTo($this->omar, CoverNeeded::class);
    Notification::assertNotSentTo([$tired, $untrained, $elsewhere, $this->maya, $this->boss], CoverNeeded::class);
});

test('the shift stays with the one who asks until somebody says yes', function () {
    $request = ($this->ask)();
    expect($this->shift->fresh()->user_id)->toBe($this->maya->id);

    app(SayYes::class)($this->omar, $request);

    expect($this->shift->fresh()->user_id)->toBe($this->omar->id)
        ->and($request->fresh())->status->toBe(CoverStatus::Covered)->covered_by->toBe($this->omar->id);
    Notification::assertSentTo([$this->maya, $this->boss], ShiftCovered::class);
    Notification::assertNotSentTo($this->omar, ShiftCovered::class);
});

test('the second yes is told who was first', function () {
    $sara = person($this->team, 'Sara', $this->nurse);
    $request = ($this->ask)();
    app(SayYes::class)($this->omar, $request);
    app(SayYes::class)($sara, $request);
})->throws(Refused::class, 'Omar said yes first. Thank you anyway!');

test('the rules are checked again at the moment of the yes', function () {
    $request = ($this->ask)();
    // Between the question and the answer Omar got another shift, the evening before.
    shift($this->omar, '2027-01-06', '14:00', '22:00');

    expect(fn () => app(SayYes::class)($this->omar, $request))
        ->toThrow(Refused::class, 'The rota says that Omar would have only 9 hours of rest.');
    expect($request->fresh()->status)->toBe(CoverStatus::Open)
        ->and($this->shift->fresh()->user_id)->toBe($this->maya->id);
});

test('somebody who was not asked can still say yes when it fits by now', function () {
    $sara = person($this->team, 'Sara', $this->nurse);
    $evening = shift($sara, '2027-01-06', '14:00', '22:00');
    $request = ($this->ask)();
    expect($request->asks()->where('user_id', $sara->id)->exists())->toBeFalse();
    $evening->delete();

    app(SayYes::class)($sara, $request);

    expect($this->shift->fresh()->user_id)->toBe($sara->id);
});

test('a night from Sunday to Monday counts for the rest before a Monday shift', function () {
    shift($this->omar, '2027-01-10', '15:00', '23:00');
    $monday = shift($this->maya, '2027-01-11', skill: $this->nurse);
    $request = app(AskForCover::class)($this->maya, $monday);
    expect($request->asks()->count())->toBe(0);
    expect(fn () => app(SayYes::class)($this->omar, $request))->toThrow(Refused::class, 'would have only 8 hours of rest');
});

test('nobody can say yes to their own shift or to one that has started', function () {
    $request = ($this->ask)();
    expect(fn () => app(SayYes::class)($this->maya, $request))->toThrow(Refused::class, 'your own shift');
    $this->travelTo('2027-01-07 07:00:01');
    expect(fn () => app(SayYes::class)($this->omar, $request))->toThrow(Refused::class, 'already started');
    expect($this->shift->fresh()->user_id)->toBe($this->maya->id);
});

test('a no can become a yes', function () {
    $request = ($this->ask)();
    app(SayNo::class)($this->omar, $request);
    app(SayYes::class)($this->omar, $request);
    expect($this->shift->fresh()->user_id)->toBe($this->omar->id)
        ->and($request->asks()->sole()->answer->value)->toBe('yes');
});

test('the managers hear of it once when the last person has said no', function () {
    $sara = person($this->team, 'Sara', $this->nurse);
    $request = ($this->ask)();
    app(SayNo::class)($this->omar, $request);
    Notification::assertNotSentTo($this->boss, NobodyYet::class);
    app(SayNo::class)($sara, $request);
    $this->travel(1)->minutes();
    app(SayNo::class)($sara, $request);
    Notification::assertSentToTimes($this->boss, NobodyYet::class, 1);
});

test('when nobody can take it the managers hear of it at once', function () {
    $this->omar->skills()->detach();
    ($this->ask)();
    Notification::assertSentToTimes($this->boss, NobodyYet::class, 1);
});

test('somebody who can come after all takes the request back', function () {
    $request = ($this->ask)();
    app(TakeBack::class)($request);
    expect($request->fresh()->status)->toBe(CoverStatus::Withdrawn);
    expect(fn () => app(SayYes::class)($this->omar, $request))->toThrow(Refused::class, 'Maya can come after all.');
    // And may ask again later.
    expect(($this->ask)()->isOpen())->toBeTrue();
});

test('a covered shift cannot be taken back', function () {
    $request = ($this->ask)();
    app(SayYes::class)($this->omar, $request);
    app(TakeBack::class)($request);
})->throws(Refused::class, 'Omar already has this shift.');

test('nobody can give away what is not theirs, what has started, or the same shift twice', function () {
    expect(fn () => app(AskForCover::class)($this->omar, $this->shift))->toThrow(Refused::class, 'not your shift');
    ($this->ask)();
    expect(fn () => ($this->ask)())->toThrow(Refused::class, 'already asked');
    $this->travelTo('2027-01-07 07:00:01');
    expect(fn () => ($this->ask)())->toThrow(Refused::class, 'already started');
});

test('the database itself allows only one open request for a shift', function () {
    ($this->ask)();
    CoverRequest::create(['shift_id' => $this->shift->id, 'asked_by' => $this->maya->id]);
})->throws(UniqueConstraintViolationException::class);

test('if a message cannot be queued, the shift does not change hands either', function () {
    $request = ($this->ask)();
    Notification::swap(new ChannelManager(app()));
    config(['queue.default' => 'database', 'queue.connections.database.table' => 'no_such_table']);

    expect(fn () => app(SayYes::class)($this->omar, $request))->toThrow(Exception::class);

    expect($this->shift->fresh()->user_id)->toBe($this->maya->id)
        ->and($request->fresh()->status)->toBe(CoverStatus::Open);
});

test('looking for candidates takes the same few queries for 5 people and for 50', function () {
    $count = function () {
        DB::enableQueryLog();
        DB::flushQueryLog();
        app(Candidates::class)->for($this->shift->fresh());

        return count(DB::getQueryLog());
    };
    $few = $count();
    for ($i = 0; $i < 45; $i++) {
        shift(person($this->team, "P$i", $this->nurse), '2027-01-05');
    }
    expect($count())->toBe($few)->toBeLessThanOrEqual(6);
});
