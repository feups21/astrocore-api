<?php

namespace App\Core;

use DateTimeInterface;

class HouseCalculator
{
    /**
     * Calculates the Ascendant (ASC) and Midheaven (MC) for a given coordinate and UTC date/time.
     *
     * @return array{
     *     ascendant: array{zodiac_sign_id: int, degree: float, absolute_degree: float},
     *     midheaven: array{zodiac_sign_id: int, degree: float, absolute_degree: float}
     * }
     */
    public function calculateAngles(DateTimeInterface $dateTimeUtc, float $latitude, float $longitude): array
    {
        // 1. Convert DateTime to Julian Day (JD)
        $year  = (int) $dateTimeUtc->format('Y');
        $month = (int) $dateTimeUtc->format('n');
        $day   = (int) $dateTimeUtc->format('j');
        $hour  = (float) $dateTimeUtc->format('G') 
               + ((float) $dateTimeUtc->format('i') / 60.0) 
               + ((float) $dateTimeUtc->format('s') / 3600.0);

        $jd = $this->calculateJulianDay($year, $month, $day, $hour);

        // 2. Julian centuries since J2000.0
        $t = ($jd - 2451545.0) / 36525.0;

        // 3. Greenwich Mean Sidereal Time (GMST) in degrees
        $gmst = 280.46061837 + 360.98564736629 * ($jd - 2451545.0) + 0.000387933 * ($t ** 2);
        $gmst = fmod($gmst, 360.0);
        if ($gmst < 0) {
            $gmst += 360.0;
        }

        // 4. Local Sidereal Time (LST / RAMC) in degrees
        $lst = fmod($gmst + $longitude, 360.0);
        if ($lst < 0) {
            $lst += 360.0;
        }

        // 5. Mean Obliquity of the Ecliptic (eps) in radians
        $epsDeg = 23.4392911 - (0.0130042 * $t);
        $eps    = deg2rad($epsDeg);
        $ramc   = deg2rad($lst);
        $latRad = deg2rad($latitude);

        // 6. Calculate Midheaven (MC / Medium Coeli)
        // tan(MC) = tan(RAMC) / cos(eps)
        $mcRad = atan2(sin($ramc), cos($ramc) * cos($eps));
        $mcDeg = fmod(rad2deg($mcRad), 360.0);
        if ($mcDeg < 0) {
            $mcDeg += 360.0;
        }

        // 7. Calculate Ascendant (ASC)
        // tan(ASC) = cos(RAMC) / (-sin(eps)*tan(lat) - cos(eps)*sin(RAMC))
        $y = cos($ramc);
        $x = -sin($eps) * tan($latRad) - (cos($eps) * sin($ramc));
        $ascRad = atan2($y, $x);
        $ascDeg = fmod(rad2deg($ascRad), 360.0);
        if ($ascDeg < 0) {
            $ascDeg += 360.0;
        }

        return [
            'ascendant' => $this->formatDegreeToSign($ascDeg),
            'midheaven' => $this->formatDegreeToSign($mcDeg),
        ];
    }

    /**
     * Calculates the Julian Day for UTC time.
     */
    private function calculateJulianDay(int $year, int $month, int $day, float $hour): float
    {
        if ($month <= 2) {
            $year -= 1;
            $month += 12;
        }

        $a = floor($year / 100.0);
        $b = 2 - $a + floor($a / 4.0);

        return floor(365.25 * ($year + 4716)) 
             + floor(30.6001 * ($month + 1)) 
             + $day + ($hour / 24.0) + $b - 1524.5;
    }

    /**
     * Converts absolute degrees (0° to 360°) into zodiac sign ID (1 to 12) and relative degree (0° to 30°).
     *
     * @return array{zodiac_sign_id: int, degree: float, absolute_degree: float}
     */
    private function formatDegreeToSign(float $absoluteDegree): array
    {
        $normalized = fmod($absoluteDegree, 360.0);
        if ($normalized < 0) {
            $normalized += 360.0;
        }

        $signIndex = (int) floor($normalized / 30.0); // 0 to 11
        $degree    = round(fmod($normalized, 30.0), 2);

        return [
            'zodiac_sign_id'  => $signIndex + 1, // IDs from 1 (Aries) to 12 (Pisces)
            'degree'          => $degree,
            'absolute_degree' => round($normalized, 2),
        ];
    }
}