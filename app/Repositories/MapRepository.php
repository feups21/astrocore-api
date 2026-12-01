<?php

namespace App\Repositories;

use App\Infrastructure\Database;
use PDO;
use Exception;

class MapRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Saves a new map with its angle metadata (ASC/MC) and planet positions using a transaction.
     */
    public function createWithPositions(int $userId, array $mapData, array $positions): int
    {
        try {
            $this->db->beginTransaction();

            // 1. Insert map header with Ascendant and Midheaven metadata
            $sqlMap = '
                INSERT INTO maps (
                    user_id, title, target_date, latitude, longitude,
                    ascendant_zodiac_sign_id, ascendant_degree, ascendant_absolute_degree,
                    midheaven_zodiac_sign_id, midheaven_degree, midheaven_absolute_degree
                ) VALUES (
                    :user_id, :title, :target_date, :latitude, :longitude,
                    :ascendant_zodiac_sign_id, :ascendant_degree, :ascendant_absolute_degree,
                    :midheaven_zodiac_sign_id, :midheaven_degree, :midheaven_absolute_degree
                )
            ';

            $stmtMap = $this->db->prepare($sqlMap);
            $stmtMap->execute([
                'user_id'                   => $userId,
                'title'                      => $mapData['title'] ?? $mapData['name'],
                'target_date'               => $mapData['target_date'],
                'latitude'                  => $mapData['latitude'],
                'longitude'                 => $mapData['longitude'],
                'ascendant_zodiac_sign_id'  => $mapData['ascendant_zodiac_sign_id'] ?? null,
                'ascendant_degree'          => $mapData['ascendant_degree'] ?? null,
                'ascendant_absolute_degree' => $mapData['ascendant_absolute_degree'] ?? null,
                'midheaven_zodiac_sign_id'  => $mapData['midheaven_zodiac_sign_id'] ?? null,
                'midheaven_degree'          => $mapData['midheaven_degree'] ?? null,
                'midheaven_absolute_degree' => $mapData['midheaven_absolute_degree'] ?? null,
            ]);

            $mapId = (int) $this->db->lastInsertId();

            // 2. Insert celestial body positions
            $sqlPos = '
                INSERT INTO map_positions (map_id, planet_id, zodiac_sign_id, degree, absolute_degree) 
                VALUES (:map_id, :planet_id, :zodiac_sign_id, :degree, :absolute_degree)
            ';
            $stmtPos = $this->db->prepare($sqlPos);

            foreach ($positions as $pos) {
                $stmtPos->execute([
                    'map_id'          => $mapId,
                    'planet_id'       => $pos['planet_id'],
                    'zodiac_sign_id'  => $pos['zodiac_sign_id'],
                    'degree'          => $pos['degree'],
                    'absolute_degree' => $pos['absolute_degree'],
                ]);
            }

            $this->db->commit();
            return $mapId;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

/**
     * Lists all maps for a specific user including ASC/MC details and planetary positions.
     */
    public function findByUserId(int $userId): array
    {
        // 1. Retrieves the headers for all of the user's maps
        $sql = '
            SELECT 
                m.*,
                asc_sign.name AS ascendant_sign_name,
                asc_sign.slug AS ascendant_sign_slug,
                mc_sign.name AS midheaven_sign_name,
                mc_sign.slug AS midheaven_sign_slug
            FROM maps m
            LEFT JOIN zodiac_signs asc_sign ON m.ascendant_zodiac_sign_id = asc_sign.id
            LEFT JOIN zodiac_signs mc_sign ON m.midheaven_zodiac_sign_id = mc_sign.id
            WHERE m.user_id = :user_id 
            ORDER BY m.created_at DESC
        ';

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        $maps = $stmt->fetchAll();

        if (empty($maps)) {
            return [];
        }

        // 2. Extracts map IDs for search
        $mapIds = array_column($maps, 'id');
        $placeholders = implode(',', array_fill(0, count($mapIds), '?'));

        // 3. Retrieves all planetary positions associated with these charts in a single query
        $positionsSql = "
            SELECT 
                mp.map_id,
                mp.planet_id,
                p.name AS planet_name,
                p.slug AS planet_slug,
                mp.zodiac_sign_id,
                zs.name AS zodiac_sign_name,
                zs.slug AS zodiac_sign_slug,
                mp.degree,
                mp.absolute_degree
            FROM map_positions mp
            INNER JOIN planets p ON mp.planet_id = p.id
            INNER JOIN zodiac_signs zs ON mp.zodiac_sign_id = zs.id
            WHERE mp.map_id IN ($placeholders)
            ORDER BY mp.map_id ASC, p.id ASC
        ";

        $stmtPositions = $this->db->prepare($positionsSql);
        $stmtPositions->execute($mapIds);
        $allPositions = $stmtPositions->fetchAll();

        // 4. Groups the positions by map_id
        $positionsByMapId = [];
        foreach ($allPositions as $pos) {
            $mapId = $pos['map_id'];
            unset($pos['map_id']); // Remove o map_id duplicado de dentro do objeto do astro
            $positionsByMapId[$mapId][] = $pos;
        }

        // 5. Attaches the array of positions to each corresponding map
        foreach ($maps as &$map) {
            $map['positions'] = $positionsByMapId[$map['id']] ?? [];
        }

        return $maps;
    }

    /**
     * Retrieves the complete details of a map (header, angles, and planets).
     */
    public function getMapDetails(int $mapId, int $userId): ?array
    {
        // 1. Fetch map header with ASC and MC sign details
        $sqlMap = '
            SELECT 
                m.*,
                asc_sign.name AS ascendant_sign_name,
                asc_sign.slug AS ascendant_sign_slug,
                mc_sign.name AS midheaven_sign_name,
                mc_sign.slug AS midheaven_sign_slug
            FROM maps m
            LEFT JOIN zodiac_signs asc_sign ON m.ascendant_zodiac_sign_id = asc_sign.id
            LEFT JOIN zodiac_signs mc_sign ON m.midheaven_zodiac_sign_id = mc_sign.id
            WHERE m.id = :id AND m.user_id = :user_id 
            LIMIT 1
        ';

        $stmtMap = $this->db->prepare($sqlMap);
        $stmtMap->execute(['id' => $mapId, 'user_id' => $userId]);
        $map = $stmtMap->fetch();

        if (!$map) {
            return null;
        }

        // 2. Fetch linked planet positions
        $sqlPos = '
            SELECT 
                mp.*, 
                p.name AS planet_name, 
                p.slug AS planet_slug,
                zs.name AS zodiac_sign_name,
                zs.slug AS zodiac_sign_slug
            FROM map_positions mp
            INNER JOIN planets p ON mp.planet_id = p.id
            INNER JOIN zodiac_signs zs ON mp.zodiac_sign_id = zs.id
            WHERE mp.map_id = :map_id
            ORDER BY p.id ASC
        ';

        $stmtPos = $this->db->prepare($sqlPos);
        $stmtPos->execute(['map_id' => $mapId]);

        $map['positions'] = $stmtPos->fetchAll();
        return $map;
    }
}