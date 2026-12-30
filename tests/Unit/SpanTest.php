<?php

use App\Rota\Span;
use Carbon\CarbonImmutable;

$london = fn (string $day, string $from, string $to) => Span::local($day, $from, $to, 'Europe/London');

test('an end before the start is on the next day', function () use ($london) {
    $night = $london('2027-01-05', '22:00', '06:00');
    expect($night->hours())->toBe(8.0)->and($night->end->toDateString())->toBe('2027-01-06');
});

test('a night shift is an hour shorter when the clocks go forward and an hour longer when they go back', function () use ($london) {
    expect($london('2027-03-27', '22:00', '06:00')->hours())->toBe(7.0)
        ->and($london('2027-10-30', '22:00', '06:00')->hours())->toBe(9.0);
});

test('shifts that only touch do not overlap, and there is no rest between them', function () use ($london) {
    $early = $london('2027-01-05', '07:00', '15:00');
    $late = $london('2027-01-05', '15:00', '22:00');
    expect($early->overlaps($late))->toBeFalse()->and($early->gapTo($late))->toBe(0.0)
        ->and($early->overlaps($london('2027-01-05', '14:59', '22:00')))->toBeTrue();
});

test('the gap is the same from both sides', function () use ($london) {
    $late = $london('2027-01-05', '14:00', '22:00');
    $early = $london('2027-01-06', '07:00', '15:00');
    expect($late->gapTo($early))->toBe(9.0)->and($early->gapTo($late))->toBe(9.0);
});

test('a week runs from Monday to Monday where the team is, not in London', function () {
    // 20:00 on Sunday in London is Monday already in Karachi.
    $week = Span::week(CarbonImmutable::parse('2027-01-10 20:00', 'UTC'), 'Asia/Karachi');
    expect($week->start->toIso8601String())->toBe('2027-01-11T00:00:00+05:00');
});

test('a span cannot end before it starts', function () {
    new Span(CarbonImmutable::parse('2027-01-05 10:00'), CarbonImmutable::parse('2027-01-05 10:00'));
})->throws(InvalidArgumentException::class);
