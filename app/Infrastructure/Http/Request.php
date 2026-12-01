<?php

namespace App\Infrastructure\Http;

class Request
{
    private array $body;
    private array $queryParams;

    public function __construct()
    {
        $this->queryParams = $_GET;
        $this->body = $this->parseBody();
    }

    /**
     * Retrieves the HTTP request method (e.g., GET, POST, PUT, DELETE).
     */
    public function getMethod(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * Retrieves the URI path without query parameters.
     */
    public function getUri(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        return strtok($uri, '?');
    }

    /**
     * Parses the incoming request body, handling JSON payloads seamlessly.
     */
    private function parseBody(): array
    {
        $input = file_get_contents('php://input');

        if (!empty($input)) {
            $decoded = json_decode($input, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded ?? [];
            }
        }

        return $_POST;
    }

    /**
     * Gets all parsed body parameters.
     */
    public function getBody(): array
    {
        return $this->body;
    }

    /**
     * Gets a specific input parameter from body or query parameters with a default fallback.
     */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->queryParams[$key] ?? $default;
    }

    /**
     * Retrieves all query parameters from URL ($_GET).
     */
    public function getQueryParams(): array
    {
        return $this->queryParams;
    }

    /**
     * Extracts the Authorization Bearer token from HTTP headers if present.
     */
    public function getBearerToken(): ?string
    {
        $headers = $this->getHeaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;

        if ($authHeader && preg_match('/Bearer\s(\S+)/i', $authHeader, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Fetches all HTTP request headers.
     */
    public function getHeaders(): array
    {
        if (function_exists('getallheaders')) {
            return getallheaders() ?: [];
        }

        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (str_starts_with($name, 'HTTP_')) {
                $headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))));
                $headers[$headerName] = $value;
            }
        }

        return $headers;
    }
}