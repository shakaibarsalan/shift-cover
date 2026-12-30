<?php

use App\Rota\Problem;
use App\Rota\Rules;
use App\Rota\Span;

function texts(array $shifts, array $new): array
{
    $span = fn (array $shift) => Span::local($shift[0], $shift[1], $shift[2], 'Europe/London');
    $rules = new Rules(minRestHours: 11, maxWeekHours: 48, timezone: 'Europe/London');

    return array_map(fn (Problem $p) => $p->text, $rules->problems($span($new), array_map($span, $shifts)));
}

test('somebody with an empty week can take anything', function () {
    expect(texts([], ['2027-01-05', '07:00', '15:00']))->toBe([]);
});

test('nobody can be in two places', function () {
    expect(texts([['2027-01-05', '14:00', '22:00']], ['2027-01-05', '07:00', '15:00']))
        ->toBe(['already works Tue 14:00 to 22:00']);
});

test('eleven hours of rest are enough, and one minute less is not', function () {
    expect(texts([['2027-01-05', '12:00', '20:00']], ['2027-01-06', '07:00', '15:00']))->toBe([])
        ->and(texts([['2027-01-05', '12:00', '20:01']], ['2027-01-06', '07:00', '15:00']))
        ->toBe(['would have only 11 hours of rest'])
        ->and(texts([['2027-01-05', '14:00', '22:00']], ['2027-01-06', '07:00', '15:00']))
        ->toBe(['would have only 9 hours of rest'])
        ->and(texts([['2027-01-05', '14:00', '22:00']], ['2027-01-05', '22:00', '06:00']))
        ->toBe(['would have no rest in between']);
});

test('the rest after the shift counts as much as the rest before it', function () {
    expect(texts([['2027-01-07', '02:00', '08:00']], ['2027-01-06', '10:00', '18:00']))
        ->toBe(['would have only 8 hours of rest']);
});

test('the night when the clocks go forward takes an hour of rest away', function () {
    // On the wall it looks like 11 hours, from 20:00 to 07:00.
    expect(texts([['2027-03-27', '12:00', '20:00']], ['2027-03-28', '07:00', '15:00']))
        ->toBe(['would have only 10 hours of rest']);
});

test('48 hours in a week are allowed and 49 are not', function () {
    $five = array_map(fn (int $day) => ["2027-01-0$day", '08:00', '16:00'], [4, 5, 6, 7, 8]);
    expect(texts($five, ['2027-01-09', '08:00', '16:00']))->toBe([])
        ->and(texts($five, ['2027-01-09', '08:00', '17:00']))->toBe(['would work 49 hours that week']);
});

test('a shift over Sunday night counts in both weeks, each with its own part', function () {
    // 44 hours from Monday on. The new shift adds 6 of its 8 hours to that week.
    $next = array_map(fn (int $day) => ["2027-01-1$day", '10:00', '21:00'], [2, 3, 4, 5]);
    expect(texts($next, ['2027-01-10', '22:00', '06:00']))->toBe(['would work 50 hours that week']);
});

test('all reasons are given, not only the first one', function () {
    $five = array_map(fn (int $day) => ["2027-01-0$day", '12:00', '22:00'], [4, 5, 6, 7, 8]);
    expect(texts($five, ['2027-01-09', '07:00', '15:00']))
        ->toBe(['would have only 9 hours of rest', 'would work 58 hours that week']);
});
