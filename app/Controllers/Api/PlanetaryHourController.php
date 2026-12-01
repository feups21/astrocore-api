<?php

namespace App\Controllers\Api;

use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;
use App\Services\PlanetaryHourService;
use Exception;

class PlanetaryHourController
{
    private PlanetaryHourService $service;

    public function __construct()
    {
        $this->service = new PlanetaryHourService();
    }

    /**
     * Calculates planetary hours based on requested date, latitude, and longitude.
     */
    public function index(Request $request): void
    {
        $date      = $request->input('date', date('Y-m-d'));
        $latitude  = $request->input('latitude');
        $longitude = $request->input('longitude');
        $timezone  = $request->input('timezone'); // Optional (ex: ?timezone=America/Sao_Paulo)

        if ($latitude === null || $longitude === null) {
            Response::json([
                'error' => 'Latitude and longitude query parameters are required.'
            ], 400);
        }

        try {
            $result = $this->service->calculate(
                (string) $date,
                (float) $latitude,
                (float) $longitude,
                $timezone ? (string) $timezone : null
            );

            Response::json([
                'status' => 'success',
                'data'   => $result
            ], 200);
        } catch (Exception $e) {
            Response::json(['error' => $e->getMessage()], 400);
        }
    }
}