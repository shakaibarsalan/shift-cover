<?php

use App\Actions\AskForCover;
use App\Models\CoverRequest;
use App\Models\Role;
use App\Models\Shift;
use App\Models\Team;
use App\Models\User;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

/**
 * Real processes against a real MySQL, all let go at the same moment.
 *
 * @param  list<array{string, User, CoverRequest}>  $presses
 * @return list<string> what each of them was told
 */
function allAtOnce(array $presses): array
{
    $moment = microtime(true) + 2.5;

    return Process::pool(function (Pool $pool) use ($presses, $moment) {
        foreach ($presses as [$answer, $person, $request]) {
            $pool->env(['QUEUE_CONNECTION' => 'database'])
                ->command([PHP_BINARY, __DIR__.'/take.php', (string) $moment, $answer, $person->id, $request->id]);
        }
    })->start()->wait()->collect()->map(fn ($result) => $result->output() ?: $result->errorOutput())->all();
}

beforeEach(function () {
    config(['queue.default' => 'database']);
    $this->team = Team::factory()->create();
    $this->day = now('Europe/London')->addWeeks(2)->startOfWeek()->addDays(2);
});

test('twelve people say yes to one shift, and one gets it', function () {
    $maya = person($this->team, 'Maya');
    $people = array_map(fn (int $i) => person($this->team, "P$i"), range(1, 12));
    $shift = shift($maya, $this->day->toDateString());
    $request = app(AskForCover::class)($maya, $shift);

    $told = allAtOnce(array_map(fn (User $person) => ['yes', $person, $request], $people));

    expect(array_count_values($told)['done'] ?? 0)->toBe(1, implode("\n", $told));
    $winner = $request->fresh()->cover;
    expect(array_count_values($told)["{$winner->name} said yes first. Thank you anyway!"] ?? 0)->toBe(11)
        ->and($shift->fresh()->user_id)->toBe($winner->id)
        ->and($request->asks()->where('answer', 'yes')->count())->toBe(1);
});

test('one person says yes to six shifts that cannot all be worked, and the rules hold', function () {
    $omar = person($this->team, 'Omar');
    // Early, late and night of two days. Any two neighbours have too little rest between them.
    $presses = [];
    foreach ([0, 1] as $day) {
        foreach ([['07:00', '15:00'], ['15:00', '23:00'], ['23:00', '07:00']] as $i => [$from, $to]) {
            $asker = person($this->team, "Asker $day$i");
            $shift = shift($asker, $this->day->addDays($day)->toDateString(), $from, $to);
            $presses[] = ['yes', $omar, app(AskForCover::class)($asker, $shift)];
        }
    }

    $told = allAtOnce($presses);

    $spans = Shift::query()->where('user_id', $omar->id)->orderBy('starts_at')->get()->map(fn (Shift $s) => $s->span());
    expect($spans->count())->toBeGreaterThanOrEqual(1)->toBe(array_count_values($told)['done'] ?? 0);
    foreach ($spans->sliding(2) as $pair) {
        expect($pair->first()->gapTo($pair->last()))->toBeGreaterThanOrEqual(11.0, implode("\n", $told));
    }
});

test('the last four say no at the same moment, and the manager is told once', function () {
    $boss = User::factory()->for($this->team)->create(['role' => Role::Manager]);
    shift($boss, $this->day->toDateString());
    $maya = person($this->team, 'Maya');
    $people = array_map(fn (int $i) => person($this->team, "P$i"), range(1, 4));
    $request = app(AskForCover::class)($maya, shift($maya, $this->day->toDateString()));

    $told = allAtOnce(array_map(fn (User $person) => ['no', $person, $request], $people));

    expect($told)->toBe(['done', 'done', 'done', 'done']);
    expect(DB::table('jobs')->where('payload', 'like', '%NobodyYet%')->count())->toBe(1);
});
