<?php

namespace App\Services;

use App\Core\AspectCalculator;
use App\Core\SkyPosition;
use DateTimeImmutable;
use Exception;

class AstroService
{
    private SkyPosition $skyPosition;
    private AspectCalculator $aspectCalculator;

    public function __construct(
        ?SkyPosition $skyPosition = null,
        ?AspectCalculator $aspectCalculator = null
    ) {
        $this->skyPosition = $skyPosition ?? new SkyPosition();
        $this->aspectCalculator = $aspectCalculator ?? new AspectCalculator();
    }

    /**
     * Generates planetary positions and major aspects for a specified date and time.
     *
     * @param string|DateTimeImmutable|null $date Input date string (ISO 8601 / Y-m-d H:i:s), DateTime object, or null for current time
     * @return array Standardized payload containing chart metadata, positions, and aspects
     * @throws Exception If date string resolution fails
     */
    public function getSkyChart(string|DateTimeImmutable|null $date = null): array
    {
        $dateTime = $this->resolveDateTime($date);

        // 1. Calculate planet longitudes, signs, and degrees
        $positions = $this->skyPosition->calculate($dateTime);

        // 2. Calculate planetary aspects based on angular distances
        $aspects = $this->aspectCalculator->calculate($positions);

        // 3. Assemble response array
        return [
            'meta' => [
                'calculated_at' => $dateTime->format(DateTimeImmutable::ATOM),
                'timestamp'     => $dateTime->getTimestamp(),
                'planets_count' => count($positions),
                'aspects_count' => count($aspects),
            ],
            'positions' => $positions,
            'aspects'   => $aspects,
        ];
    }

    /**
     * Resolves flexible date inputs into a DateTimeImmutable instance.
     */
    private function resolveDateTime(string|DateTimeImmutable|null $date): DateTimeImmutable
    {
        if ($date instanceof DateTimeImmutable) {
            return $date;
        }

        if (is_string($date) && trim($date) !== '') {
            return new DateTimeImmutable($date);
        }

        return new DateTimeImmutable('now');
    }
}