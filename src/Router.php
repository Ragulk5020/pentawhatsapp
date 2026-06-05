<?php
namespace App;

/**
 * Lightweight MVC Router
 */
class Router {
    private $routes = [];
    private $notFoundHandler;

    public function __construct() {
        $this->notFoundHandler = function() {
            http_response_code(404);
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Route not found']);
            } else {
                include ROOT_PATH . '/src/Views/errors/404.php';
            }
        };
    }

    /**
     * Register a GET route
     */
    public function get($route, $handler) {
        $this->routes['GET'][$route] = $handler;
    }

    /**
     * Register a POST route
     */
    public function post($route, $handler) {
        $this->routes['POST'][$route] = $handler;
    }

    /**
     * Dispatch the current request
     */
    public function dispatch() {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        
        // Handle POST spoofing (if needed)
        if ($method === 'POST' && isset($_POST['_method'])) {
            $method = strtoupper($_POST['_method']);
        }

        // Get URI path
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        
        // Resolve subdirectory mapping
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        
        // Since front controller is in public/, the actual app base is one level up
        $baseDir = dirname(dirname($scriptName)); 
        $baseDir = str_replace('\\', '/', $baseDir);
        
        // Strip trailing slash from baseDir just in case
        $baseDir = rtrim($baseDir, '/');
        
        if ($baseDir !== '' && $baseDir !== '/' && strpos($uri, $baseDir) === 0) {
            $uri = substr($uri, strlen($baseDir));
        }
        
        $uri = '/' . trim($uri, '/');
        
        // Query Parameter Fallback (e.g. index.php?route=/chat)
        if (isset($_GET['route'])) {
            $uri = '/' . trim($_GET['route'], '/');
        }

        // Search for matching route
        $matched = false;
        $handler = null;
        $params = [];

        if (isset($this->routes[$method])) {
            foreach ($this->routes[$method] as $routePattern => $routeHandler) {
                // Convert route pattern to regex (e.g., /chat/{id} -> ^/chat/([^/]+)$)
                $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '([^/]+)', $routePattern);
                $pattern = '#^' . $pattern . '$#';
                
                if (preg_match($pattern, $uri, $matches)) {
                    $matched = true;
                    $handler = $routeHandler;
                    
                    // Extract param names
                    preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $routePattern, $paramNames);
                    if (!empty($paramNames[1])) {
                        foreach ($paramNames[1] as $index => $name) {
                            $params[$name] = urldecode($matches[$index + 1]);
                        }
                    }
                    break;
                }
            }
        }

        if ($matched && $handler) {
            $this->executeHandler($handler, $params);
        } else {
            // Try matching general static route exactly
            if (isset($this->routes[$method][$uri])) {
                $this->executeHandler($this->routes[$method][$uri], $params);
            } else {
                call_user_func($this->notFoundHandler);
            }
        }
    }

    /**
     * Execute the matched handler
     */
    private function executeHandler($handler, $params) {
        if (is_callable($handler)) {
            call_user_func_array($handler, [$params]);
        } elseif (is_string($handler)) {
            // E.g., 'App\Controllers\AuthController@login'
            list($controllerClass, $method) = explode('@', $handler);
            if (class_exists($controllerClass)) {
                $controller = new $controllerClass();
                if (method_exists($controller, $method)) {
                    // Call the method with params
                    call_user_func_array([$controller, $method], [$params]);
                } else {
                    die("Method $method not found in controller $controllerClass");
                }
            } else {
                die("Controller class $controllerClass not found");
            }
        }
    }
}
