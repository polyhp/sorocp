<?php

use App\Services\PaymentCalendar;

it('shifts Sunday to Monday for first paying day and handles day after Saturday signature', function (): void {
    $calendar = new PaymentCalendar;

    // Signature un samedi (2026-12-05) -> lendemain dimanche (2026-12-06) -> 1er jour payant lundi (2026-12-07)
    expect($calendar->defaultStartDate('2026-12-05')->toDateString())->toBe('2026-12-06');
    expect($calendar->firstPayingDayAfterSignature('2026-12-05')->toDateString())->toBe('2026-12-07');

    // Signature un lundi (2026-12-07) -> 1er jour payant mardi (2026-12-08)
    expect($calendar->firstPayingDayAfterSignature('2026-12-07')->toDateString())->toBe('2026-12-08');
    expect($calendar->firstPayingDayFrom('2026-12-06')->toDateString())->toBe('2026-12-07');
    expect($calendar->isPayingDay('2026-12-06'))->toBeFalse();
    expect($calendar->isPayingDay('2026-12-07'))->toBeTrue();
});

it('skips Sundays when adding paying days across weeks and month boundaries', function (): void {
    $calendar = new PaymentCalendar;

    // Samedi 2026-12-05 + 1 jour payant -> saute dimanche 06 -> lundi 2026-12-07
    expect($calendar->addPayingDays('2026-12-05', 1)->toDateString())->toBe('2026-12-07');

    // Jeudi 2026-12-31 (fin d'année/fin de mois) : 4 jours payants -> 31 déc, 1 jan, 2 jan, (saute dim 3 jan), 4 jan
    expect($calendar->calculateEndDate('2026-12-31', 4)->toDateString())->toBe('2027-01-04');

    // Fin de mois 30 avril 2026 (jeudi) : 3 jours payants -> 30 avr (1), 1 mai (2), 2 mai (3)
    expect($calendar->calculateEndDate('2026-04-30', 3)->toDateString())->toBe('2026-05-02');
});

it('handles leap years and non-leap February end-of-month properly', function (): void {
    $calendar = new PaymentCalendar;

    // 2024 est bissextile : 28 fév 2024 (mercredi) -> 2 jours payants => 29 fév 2024 ; 3 jours => 1er mars 2024
    expect($calendar->calculateEndDate('2024-02-28', 2)->toDateString())->toBe('2024-02-29');
    expect($calendar->calculateEndDate('2024-02-28', 3)->toDateString())->toBe('2024-03-01');

    // 2026 n'est pas bissextile : 28 fév 2026 (samedi) -> saute dimanche 1er mars -> 2e jour payant = lundi 2 mars 2026
    expect($calendar->calculateEndDate('2026-02-28', 2)->toDateString())->toBe('2026-03-02');
});

it('generates a Sunday-free schedule of exact paying days length', function (): void {
    $calendar = new PaymentCalendar;

    $schedule = $calendar->schedule('2026-12-06', 7);

    expect($schedule)->toHaveCount(7);
    expect($schedule[0]->toDateString())->toBe('2026-12-07');
    expect($schedule[6]->toDateString())->toBe('2026-12-14');

    foreach ($schedule as $date) {
        expect($date->isSunday())->toBeFalse();
    }
});
