<?php

namespace App\Core;

use DateTimeImmutable;

class SkyPosition
{
    /**
     * Static mapping of zodiac signs aligned with the order_index of the 'zodiac_signs' table.
     */
    private array $zodiacMap = [
        1  => ['name' => 'Aries',       'slug' => 'aries'],
        2  => ['name' => 'Taurus',      'slug' => 'taurus'],
        3  => ['name' => 'Gemini',      'slug' => 'gemini'],
        4  => ['name' => 'Cancer',      'slug' => 'cancer'],
        5  => ['name' => 'Leo',         'slug' => 'leo'],
        6  => ['name' => 'Virgo',       'slug' => 'virgo'],
        7  => ['name' => 'Libra',       'slug' => 'libra'],
        8  => ['name' => 'Scorpio',     'slug' => 'scorpio'],
        9  => ['name' => 'Sagittarius', 'slug' => 'sagittarius'],
        10 => ['name' => 'Capricorn',   'slug' => 'capricorn'],
        11 => ['name' => 'Aquarius',    'slug' => 'aquarius'],
        12 => ['name' => 'Pisces',      'slug' => 'pisces'],
    ];

    /**
     * Static table of planets aligned with the IDs from the 'planets' table.
     */
    private array $planetMap = [
        1  => ['name' => 'Sun',     'slug' => 'sun'],
        2  => ['name' => 'Moon',    'slug' => 'moon'],
        3  => ['name' => 'Mercury', 'slug' => 'mercury'],
        4  => ['name' => 'Venus',   'slug' => 'venus'],
        5  => ['name' => 'Mars',    'slug' => 'mars'],
        6  => ['name' => 'Jupiter', 'slug' => 'jupiter'],
        7  => ['name' => 'Saturn',  'slug' => 'saturn'],
        8  => ['name' => 'Uranus',  'slug' => 'uranus'],
        9  => ['name' => 'Neptune', 'slug' => 'neptune'],
        10 => ['name' => 'Pluto',   'slug' => 'pluto'],
    ];

    /**
     * Calculates absolute and relative celestial positions for all 10 planets.
     *
     * @param DateTimeImmutable $dateTime Date and time of the query.
     * @return array
     */
    public function calculate(DateTimeImmutable $dateTime): array
    {
        $julianCenturies = $this->toJulianCenturies($dateTime);
        $positions = [];

        foreach ($this->planetMap as $planetId => $planetData) {
            $absoluteDegree = $this->calculateEclipticLongitude($planetId, $julianCenturies);
            
            // Ensures that the longitude remains within the range of 0.00 to 359.99.
            $absoluteDegree = fmod($absoluteDegree, 360.0);
            if ($absoluteDegree < 0) {
                $absoluteDegree += 360.0;
            }

            $zodiacSignId = (int) floor($absoluteDegree / 30.0) + 1;
            if ($zodiacSignId > 12) {
                $zodiacSignId = 1;
            }

            $relativeDegree = fmod($absoluteDegree, 30.0);

            $positions[] = [
                'planet_id'        => $planetId,
                'planet_name'      => $planetData['name'],
                'planet_slug'      => $planetData['slug'],
                'zodiac_sign_id'   => $zodiacSignId,
                'zodiac_sign_name' => $this->zodiacMap[$zodiacSignId]['name'],
                'zodiac_sign_slug' => $this->zodiacMap[$zodiacSignId]['slug'],
                'degree'           => round($relativeDegree, 2),
                'absolute_degree'  => round($absoluteDegree, 2),
            ];
        }

        return $positions;
    }

    /**
     * Converts DateTimeImmutable to Julian centuries from the J2000.0 epoch.
     */
    private function toJulianCenturies(DateTimeImmutable $dateTime): float
    {
        $unixTimestamp = $dateTime->getTimestamp();
        $julianDay = ($unixTimestamp / 86400.0) + 2440587.5;
        return ($julianDay - 2451545.0) / 36525.0;
    }

    /**
     * Returns the approximate heliocentric longitude and the average distance from the Sun in astronomical units.
     */
    private function getHeliocentricData(int $planetId, float $T): array
    {
        return match ($planetId) {
            3  => [252.251 + 149472.674 * $T, 0.387], // Mercury
            4  => [181.979 + 58517.815 * $T,  0.723], // Venus
            5  => [355.433 + 19140.299 * $T,  1.524], // Mars
            6  => [34.351  + 3034.906 * $T,   5.204], // Jupiter
            7  => [50.077  + 1222.114 * $T,   9.582], // Saturn
            8  => [314.055 + 428.466 * $T,   19.201], // Uranus
            9  => [304.349 + 218.486 * $T,   30.047], // Neptune
            10 => [238.960 + 145.180 * $T,   39.482], // Pluto
            default => [0.0, 1.0],
        };
    }

    /**
     * Converts heliocentric coordinates to geocentric coordinates.
     */
    private function heliocentricToGeocentric(
        float $lP, float $bP, float $rP,
        float $lE, float $bE, float $rE): float 
        {
            
            $lPRad = deg2rad($lP);
            $bPRad = deg2rad($bP);
            $lERad = deg2rad($lE);
            $bERad = deg2rad($bE);

            // Heliocentric Cartesian Coordinates of the Planet
            $xP = $rP * cos($bPRad) * cos($lPRad);
            $yP = $rP * cos($bPRad) * sin($lPRad);

            // Heliocentric Cartesian Coordinates of Earth
            $xE = $rE * cos($bERad) * cos($lERad);
            $yE = $rE * cos($bERad) * sin($lERad);

            // Geocentric Vector (Planet viewed from Earth)
            $dx = $xP - $xE;
            $dy = $yP - $yE;

            // Angle as seen from Earth
            $geoLongDeg = rad2deg(atan2($dy, $dx));

            return fmod($geoLongDeg + 360.0, 360.0);
        }

    /**
     * Keplerian algorithm for calculating approximate heliocentric/geocentric ecliptic longitude.
     */
    private function calculateEclipticLongitude(int $planetId, float $T): float
    {
        // 1. The Sun and Moon are already geocentric by nature in the formulas.
        if ($planetId === 1) { // Sun
            $L0 = 280.46646 + 36000.76983 * $T;
            $M  = 357.52911 + 35999.05029 * $T;
            $C  = (1.914602 - 0.004817 * $T) * sin(deg2rad($M)) + (0.019993 - 0.000101 * $T) * sin(deg2rad(2 * $M));
            return $L0 + $C;
        }

        if ($planetId === 2) { // Moon
            $L = 218.316 + 481267.8813 * $T;
            $M = 134.963 + 477198.8675 * $T;
            return $L + 6.289 * sin(deg2rad($M));
        }

        // 2. For the other planets (3 to 10), we obtain the heliocentric position of Earth.
        $sunGeocentricLong = $this->calculateEclipticLongitude(1, $T);
        $earthHeliocentricLong = fmod($sunGeocentricLong + 180.0, 360.0);

        // 3. Heliocentric position of the planet and its mean orbital radius in AU (Astronomical Units)
        [$planetHelioLong, $radiusUA] = $this->getHeliocentricData($planetId, $T);

        // 4. THIS IS WHERE THE CONVERSION COMES IN: Converts Heliocentric -> Geocentric
        return $this->heliocentricToGeocentric(
            $planetHelioLong, 0.0, $radiusUA,        // Planeta (longitude, lat, raio)
            $earthHeliocentricLong, 0.0, 1.00       // Earth (longitude, lat, raio)
        );
    }
}