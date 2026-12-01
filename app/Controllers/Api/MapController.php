<?php

namespace App\Controllers\Api;

use App\Infrastructure\Http\Request;
use App\Middleware\AuthMiddleware;
use App\Services\MapService;
use InvalidArgumentException;
use Exception;

class MapController
{
    private MapService $mapService;
    private AuthMiddleware $authMiddleware;

    public function __construct(
        ?MapService $mapService = null,
        ?AuthMiddleware $authMiddleware = null
    ) {
        $this->mapService     = $mapService ?? new MapService();
        $this->authMiddleware = $authMiddleware ?? new AuthMiddleware();
    }

    /**
     * Handles POST /api/v1/maps
     * Calculates and creates a new natal map for the authenticated user.
     */
    public function store(): void
    {
        $authUser = $this->authMiddleware->handle();

        $rawBody = file_get_contents('php://input');
        $payload = json_decode($rawBody ?: '', true);

        if (!is_array($payload)) {
            $this->jsonResponse([
                'status'  => 'error',
                'message' => 'Invalid JSON body in request.',
            ], 400);
            return;
        }

        try {
            $mapId = $this->mapService->createMap($authUser['user_id'], $payload);

            $mapData = $this->mapService->getMapDetails($mapId, $authUser['user_id']);

            $this->jsonResponse([
                'status'  => 'success',
                'message' => 'Natal map generated successfully.',
                'data'    => $mapData
            ], 201);

        } catch (InvalidArgumentException $e) {
            $this->jsonResponse([
                'status'  => 'error',
                'message' => $e->getMessage(),
            ], $e->getCode() ?: 400);

        } catch (Exception $e) {
            $this->jsonResponse([
                'status'  => 'error',
                'message' => 'An unexpected error occurred while calculating the map.',
            ], 500);
        }
    }

    /**
     * Handles GET /api/v1/maps
     * Returns a list of all natal maps belonging to the authenticated user.
     */
    public function index(): void
    {
        $authUser = $this->authMiddleware->handle();

        try {
            $maps = $this->mapService->getUserMaps($authUser['user_id']);

            $this->jsonResponse([
                'status' => 'success',
                'data'   => $maps,
            ], 200);

        } catch (Exception $e) {
            $this->jsonResponse([
                'status'  => 'error',
                'message' => 'Failed to retrieve user maps.',
            ], 500);
        }
    }

    /**
     * Handles GET /api/v1/maps/{id}
     * Returns the full details (angles and planetary positions) of a specific map.
     */
    public function show(Request $request, int $id): void
    {
        $authUser = $this->authMiddleware->handle();

        try {
            $mapDetails = $this->mapService->getMapDetails($id, $authUser['user_id']);

            if (!$mapDetails) {
                $this->jsonResponse([
                    'status'  => 'error',
                    'message' => 'Map not found or unauthorized access.',
                ], 404);
                return;
            }

            $this->jsonResponse([
                'status' => 'success',
                'data'   => $mapDetails,
            ], 200);

        } catch (Exception $e) {
            $this->jsonResponse([
                'status'  => 'error',
                'message' => 'Failed to retrieve map details.',
            ], 500);
        }
    }

    /**
     * Renders a JSON HTTP response.
     *
     * @param array<string, mixed> $data
     */
    private function jsonResponse(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}