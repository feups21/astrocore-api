<?php

namespace App\Infrastructure\Http;

class Router
{
    private array $routes = [];

    /**
     * Registers a new route in the router table.
     */
    public function add(string $method, string $path, string $controller, string $action): void
    {
        $this->routes[] = [
            'method'     => strtoupper($method),
            'path'       => $path,
            'controller' => $controller,
            'action'     => $action
        ];
    }

    /**
     * Dispatches the incoming HTTP request to the matching controller and action.
     */
    public function dispatch(): void
    {
        $request = new Request();
        $method  = $request->getMethod();
        $uri     = $request->getUri();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            // Converts placeholders like {id} into Regex pattern ([^/]+)
            $pattern = preg_replace('/\{[a-zA-Z0-9_]+\}/', '([^/]+)', $route['path']);
            $pattern = "#^" . $pattern . "$#";

            // Checks if the requested URL matches the route pattern
            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches); // Removes the full string match

                $controllerClass = "App\\Controllers\\" . $route['controller'];
                
                if (!class_exists($controllerClass)) {
                    Response::json(['error' => 'Controller class not found.'], 500);
                }

                $controller = new $controllerClass();
                $action     = $route['action'];

                if (!method_exists($controller, $action)) {
                    Response::json(['error' => 'Action method not found.'], 500);
                }

                // Injects the Request object as first argument, followed by route parameters ({id}, etc)
                $arguments = array_merge([$request], $matches);
                call_user_func_array([$controller, $action], $arguments);
                return;
            }
        }

        Response::json(['error' => 'Endpoint not found.'], 404);
    }
}