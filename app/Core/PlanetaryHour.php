<?php

namespace App\Core;

class PlanetaryHour
{
    /**
     * Chaldean order of planets from slowest to fastest.
     */
    private array $chaldeanOrder = [
        'Saturn',
        'Jupiter',
        'Mars',
        'Sun',
        'Venus',
        'Mercury',
        'Moon'
    ];

    /**
     * Maps PHP date('w') values (0 = Sunday, 1 = Monday, ..., 6 = Saturday)
     * to the Chaldean array index of the planet that rules the first hour of that day.
     */
    private array $dayRulers = [
        0 => 3, // Sunday    -> Sun (index 3)
        1 => 6, // Monday    -> Moon (index 6)
        2 => 2, // Tuesday   -> Mars (index 2)
        3 => 5, // Wednesday -> Mercury (index 5)
        4 => 1, // Thursday  -> Jupiter (index 1)
        5 => 4, // Friday    -> Venus (index 4)
        6 => 0, // Saturday  -> Saturn (index 0)
    ];

    /**
     * Calculates raw 24 planetary hour time ranges and planet assignments.
     *
     * @param int $sunrise Unix timestamp of sunrise
     * @param int $sunset Unix timestamp of sunset
     * @param int $nextSunrise Unix timestamp of next day sunrise
     * @param int $dayOfWeek Day index (0 = Sunday, 6 = Saturday)
     * @return array List of raw planetary hours with Unix timestamps
     */
    public function computeHours(int $sunrise, int $sunset, int $nextSunrise, int $dayOfWeek): array
    {
        $dayHourDuration = ($sunset - $sunrise) / 12;
        $nightHourDuration = ($nextSunrise - $sunset) / 12;

        $currentRulerIndex = $this->dayRulers[$dayOfWeek];
        $hours = [];

        // 1. Calculate 12 Daytime Hours
        for ($i = 1; $i <= 12; $i++) {
            $startTime = $sunrise + (($i - 1) * $dayHourDuration);
            $endTime = $sunrise + ($i * $dayHourDuration);

            $hours[] = [
                'hour'       => $i,
                'period'     => 'day',
                'planet'     => $this->chaldeanOrder[$currentRulerIndex],
                'start_time' => (int) $startTime,
                'end_time'   => (int) $endTime,
            ];

            $currentRulerIndex = ($currentRulerIndex + 1) % 7;
        }

        // 2. Calculate 12 Nighttime Hours
        for ($i = 1; $i <= 12; $i++) {
            $startTime = $sunset + (($i - 1) * $nightHourDuration);
            $endTime = $sunset + ($i * $nightHourDuration);

            $hours[] = [
                'hour'       => $i + 12,
                'period'     => 'night',
                'planet'     => $this->chaldeanOrder[$currentRulerIndex],
                'start_time' => (int) $startTime,
                'end_time'   => (int) $endTime,
            ];

            $currentRulerIndex = ($currentRulerIndex + 1) % 7;
        }

        return $hours;
    }
}