<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class PaymentCalendar
{
    /**
     * Compute the default contract start date: the day after signature.
     */
    public function defaultStartDate(CarbonInterface|string $signatureDate): CarbonImmutable
    {
        return $this->toImmutable($signatureDate)->addDay();
    }

    /**
     * Determine whether a given date is a paying day (all days except Sunday).
     */
    public function isPayingDay(CarbonInterface|string $date): bool
    {
        return ! $this->toImmutable($date)->isSunday();
    }

    /**
     * Return the first paying day on or after the given date (Sunday shifts to Monday).
     */
    public function firstPayingDayFrom(CarbonInterface|string $date): CarbonImmutable
    {
        $day = $this->toImmutable($date);

        return $day->isSunday() ? $day->addDay() : $day;
    }

    /**
     * Return the first paying day after a signature date (day after signature, or Monday if Sunday).
     */
    public function firstPayingDayAfterSignature(CarbonInterface|string $signatureDate): CarbonImmutable
    {
        return $this->firstPayingDayFrom($this->defaultStartDate($signatureDate));
    }

    /**
     * Add N paying days (excluding Sundays) after the given date.
     */
    public function addPayingDays(CarbonInterface|string $date, int $payingDays): CarbonImmutable
    {
        if ($payingDays < 0) {
            throw new InvalidArgumentException('Le nombre de jours payants à ajouter doit être positif ou nul.');
        }

        $current = $this->toImmutable($date);
        $remaining = $payingDays;

        while ($remaining > 0) {
            $current = $current->addDay();

            if (! $current->isSunday()) {
                $remaining--;
            }
        }

        return $current;
    }

    /**
     * Compute the contract end date from a start date and total number of paying days.
     * The first paying day counts as day 1, and Sundays are skipped.
     */
    public function calculateEndDate(CarbonInterface|string $startDate, int $totalPayingDays): CarbonImmutable
    {
        if ($totalPayingDays < 1) {
            throw new InvalidArgumentException('La durée en jours payants doit être supérieure ou égale à 1.');
        }

        $firstPayingDay = $this->firstPayingDayFrom($startDate);

        return $this->addPayingDays($firstPayingDay, $totalPayingDays - 1);
    }

    /**
     * Generate the full list of paying dates (skipping Sundays) for a contract.
     *
     * @return list<CarbonImmutable>
     */
    public function schedule(CarbonInterface|string $startDate, int $totalPayingDays): array
    {
        if ($totalPayingDays < 1) {
            throw new InvalidArgumentException('La durée en jours payants doit être supérieure ou égale à 1.');
        }

        $dates = [];
        $current = $this->firstPayingDayFrom($startDate);
        $dates[] = $current;

        for ($i = 1; $i < $totalPayingDays; $i++) {
            $current = $this->addPayingDays($current, 1);
            $dates[] = $current;
        }

        return $dates;
    }

    private function toImmutable(CarbonInterface|string $date): CarbonImmutable
    {
        if ($date instanceof CarbonImmutable) {
            return $date->startOfDay();
        }

        if ($date instanceof CarbonInterface) {
            return CarbonImmutable::instance($date)->startOfDay();
        }

        return CarbonImmutable::parse($date)->startOfDay();
    }
}
