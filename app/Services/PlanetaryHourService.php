<?php

namespace App\Services;

use App\Core\PlanetaryHour;
use App\Core\DateTimeResolver;
use Exception;

class PlanetaryHourService
{
    private PlanetaryHour $planetaryHourCore;
    private DateTimeResolver $dateTimeResolver;

    public function __construct(
        ?PlanetaryHour $planetaryHourCore = null,
        ?DateTimeResolver $dateTimeResolver = null
    ) {
        $this->planetaryHourCore = $planetaryHourCore ?? new PlanetaryHour();
        $this->dateTimeResolver = $dateTimeResolver ?? new DateTimeResolver();
    }

    /**
     * Orchestrates planetary hour calculation workflow.
     *
     * @param string $date Format YYYY-MM-DD
     * @param float $latitude Geographical latitude (-90 to 90)
     * @param float $longitude Geographical longitude (-180 to 180)
     * @param string|null $customTimezone Optional explicit IANA timezone (e.g., 'America/Sao_Paulo')
     * @return array Calculated hours metadata and grid
     * @throws Exception
     */
    public function calculate(string $date, float $latitude, float $longitude, ?string $customTimezone = null): array
    {
        $timestamp = strtotime($date);
        if (!$timestamp) {
            throw new Exception('Invalid date format provided. Expected YYYY-MM-DD.');
        }

        $timezone = $this->dateTimeResolver->getTimezone($longitude, $customTimezone);

        $sunInfo = date_sun_info($timestamp, $latitude, $longitude);
        $nextDaySunInfo = date_sun_info(strtotime('+1 day', $timestamp), $latitude, $longitude);

        $sunrise = $sunInfo['sunrise'];
        $sunset = $sunInfo['sunset'];
        $nextSunrise = $nextDaySunInfo['sunrise'];

        if ($sunrise === false || $sunset === false || $nextSunrise === false) {
            throw new Exception('Unable to calculate sunrise/sunset for the given coordinates and date.');
        }

        $dayOfWeek = (int) date('w', $timestamp);

        // Delegate pure domain calculation to Core
        $rawHours = $this->planetaryHourCore->computeHours($sunrise, $sunset, $nextSunrise, $dayOfWeek);

        // Format timestamps into local time strings
        $formattedHours = array_map(function (array $hour) use ($timezone) {
            $hour['start_time'] = $this->dateTimeResolver->formatLocalTime($hour['start_time'], $timezone);
            $hour['end_time']   = $this->dateTimeResolver->formatLocalTime($hour['end_time'], $timezone);
            return $hour;
        }, $rawHours);

        return [
            'date'            => $date,
            'latitude'        => $latitude,
            'longitude'       => $longitude,
            'timezone'        => $timezone->getName(),
            'sunrise'         => $this->dateTimeResolver->formatLocalTime($sunrise, $timezone),
            'sunset'          => $this->dateTimeResolver->formatLocalTime($sunset, $timezone),
            'next_sunrise'    => $this->dateTimeResolver->formatLocalTime($nextSunrise, $timezone),
            'planetary_hours' => $formattedHours,
        ];
    }
}