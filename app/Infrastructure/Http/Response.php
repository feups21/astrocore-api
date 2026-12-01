<?php

namespace App\Infrastructure\Http;

class Response
{
    /**
     * Outputs a JSON response with appropriate headers and halts execution.
     *
     * @param mixed $data The response payload to be encoded as JSON.
     * @param int $status The HTTP status code (defaults to 200 OK).
     * @return void
     */
    public static function json(mixed $data = [], int $status = 200): void
    {
        // Clear any previous output buffers to prevent corrupted JSON output
        if (ob_get_length()) {
            ob_clean();
        }

        // Set standard HTTP headers for JSON APIs and CORS support
        header('Content-Type: application/json; charset=utf-8');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

        // Handle CORS preflight request
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }

        http_response_code($status);
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}