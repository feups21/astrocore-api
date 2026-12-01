<?php

namespace App\Services;

use App\Core\AspectCalculator;
use App\Core\DateTimeResolver;
use App\Core\HouseCalculator;
use App\Core\SkyPosition;
use App\Repositories\MapRepository;
use DateTimeImmutable;
use InvalidArgumentException;
use Exception;

class MapService
{
    private MapRepository $mapRepository;
    private HouseCalculator $houseCalculator;
    private SkyPosition $skyPosition;
    private DateTimeResolver $dateTimeResolver;
    private AspectCalculator $aspectCalculator;

    public function __construct(
        ?MapRepository $mapRepository = null,
        ?HouseCalculator $houseCalculator = null,
        ?SkyPosition $skyPosition = null,
        ?DateTimeResolver $dateTimeResolver = null,
        ?AspectCalculator $aspectCalculator = null
    ) {
        $this->mapRepository    = $mapRepository ?? new MapRepository();
        $this->houseCalculator  = $houseCalculator ?? new HouseCalculator();
        $this->skyPosition      = $skyPosition ?? new SkyPosition();
        $this->dateTimeResolver = $dateTimeResolver ?? new DateTimeResolver();
        $this->aspectCalculator = $aspectCalculator ?? new AspectCalculator();
    }

    /**
     * Calculates planetary positions and angles, then persists the natal map.
     *
     * @param array{
     *     title?: string,
     *     name?: string,
     *     target_date: string,
     *     latitude: float,
     *     longitude: float,
     *     timezone?: string|null
     * } $data
     * @throws InvalidArgumentException
     */
    public function createMap(int $userId, array $data): int
    {
        $title     = trim($data['title'] ?? $data['name'] ?? '');
        $dateStr   = trim($data['target_date'] ?? '');
        $latitude  = (float) ($data['latitude'] ?? 0);
        $longitude = (float) ($data['longitude'] ?? 0);
        $timezone  = $data['timezone'] ?? null;

        if (empty($title) || empty($dateStr)) {
            throw new InvalidArgumentException('Map title/name and target date are required fields.', 400);
        }

        if ($latitude < -90.0 || $latitude > 90.0 || $longitude < -180.0 || $longitude > 180.0) {
            throw new InvalidArgumentException('Coordinates out of valid range (Lat: -90 to 90, Long: -180 to 180).', 400);
        }

        try {
            // Converts the local birth time to UTC by adjusting for the time zone.
            $dateTimeUtcMutable = $this->dateTimeResolver->parseToUtc($dateStr, $longitude, $timezone);
            $dateTimeUtc = DateTimeImmutable::createFromMutable($dateTimeUtcMutable);
        } catch (Exception $e) {
            throw new InvalidArgumentException('Invalid target_date or timezone format.', 400);
        }

        // 1. Calculate Ascendant and Midheaven angles via Core (using adjusted UTC time)
        $angles = $this->houseCalculator->calculateAngles($dateTimeUtc, $latitude, $longitude);

        // 2. Calculate celestial body positions via SkyPosition
        $positions = $this->skyPosition->calculate($dateTimeUtc);

        // 3. Prepare payload for the map header
        $mapData = [
            'title'                     => $title,
            'target_date'               => $dateTimeUtc->format('Y-m-d H:i:s'),
            'latitude'                  => $latitude,
            'longitude'                 => $longitude,
            'ascendant_zodiac_sign_id'  => $angles['ascendant']['zodiac_sign_id'],
            'ascendant_degree'          => $angles['ascendant']['degree'],
            'ascendant_absolute_degree' => $angles['ascendant']['absolute_degree'],
            'midheaven_zodiac_sign_id'  => $angles['midheaven']['zodiac_sign_id'],
            'midheaven_degree'          => $angles['midheaven']['degree'],
            'midheaven_absolute_degree' => $angles['midheaven']['absolute_degree'],
        ];

        // 4. Persist map header and positions inside a single transaction
        return $this->mapRepository->createWithPositions($userId, $mapData, $positions);
    }

    /**
     * Retrieves all maps belonging to the specified user.
     */
    public function getUserMaps(int $userId): array
    {
        return $this->mapRepository->findByUserId($userId);
    }

    /**
     * Retrieves full details of a single map, including positions and dynamically computed aspects.
     */
    public function getMapDetails(int $mapId, int $userId): ?array
    {
        $map = $this->mapRepository->getMapDetails($mapId, $userId);

        if (!$map) {
            return null;
        }

        // Calculates aspects on-the-fly using the stored planetary positions
        $map['aspects'] = $this->aspectCalculator->calculate($map['positions'] ?? []);

        return $map;
    }
}