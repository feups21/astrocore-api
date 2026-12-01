<?php

namespace App\Controllers\Api;

use App\Infrastructure\Http\Request;
use App\Infrastructure\Http\Response;
use App\Services\AstroService;
use Exception;

class SkyPositionController
{
    private AstroService $astroService;

    public function __construct(?AstroService $astroService = null)
    {
        $this->astroService = $astroService ?? new AstroService();
    }

    /**
     * Retrieves sky positions and planetary aspects for the current or requested date.
     */
    public function index(Request $request): void
    {
        $date = $request->input('date');

        try {
            $skyChart = $this->astroService->getSkyChart($date ? (string) $date : null);

            Response::json([
                'status' => 'success',
                'data'   => $skyChart,
            ], 200);
        } catch (Exception $e) {
            Response::json([
                'error' => 'Failed to calculate sky chart: ' . $e->getMessage(),
            ], 400);
        }
    }
}