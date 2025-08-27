<?php

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set timezone
date_default_timezone_set('UTC');

// Enable CORS for all requests
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Include required files
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/core/Controller.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/DashboardController.php';
require_once __DIR__ . '/../app/controllers/ProjectController.php';
require_once __DIR__ . '/../app/controllers/PublicationController.php';
require_once __DIR__ . '/../app/controllers/MessageController.php';
require_once __DIR__ . '/../app/controllers/FileController.php';

// Simple router class
class Router {
    private $routes = [];
    
    public function addRoute($method, $pattern, $controller, $action) {
        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'controller' => $controller,
            'action' => $action
        ];
    }
    
    public function dispatch() {
        $requestMethod = $_SERVER['REQUEST_METHOD'];
        $requestUri = $_SERVER['REQUEST_URI'];
        
        // Remove query string
        $requestUri = strtok($requestUri, '?');
        
        // Remove base path if exists
        $basePath = '/capstone4-mvc/public';
        if (strpos($requestUri, $basePath) === 0) {
            $requestUri = substr($requestUri, strlen($basePath));
        }
        
        // Ensure URI starts with /
        if (empty($requestUri) || $requestUri[0] !== '/') {
            $requestUri = '/' . $requestUri;
        }
        
        foreach ($this->routes as $route) {
            if ($route['method'] !== $requestMethod) {
                continue;
            }
            
            $pattern = $route['pattern'];
            $pattern = str_replace('/', '\/', $pattern);
            $pattern = preg_replace('/\{(\w+)\}/', '(\d+)', $pattern);
            $pattern = '/^' . $pattern . '$/';
            
            if (preg_match($pattern, $requestUri, $matches)) {
                $controller = new $route['controller']();
                $action = $route['action'];
                
                // Pass captured parameters to the action
                $params = array_slice($matches, 1);
                
                if (method_exists($controller, $action)) {
                    call_user_func_array([$controller, $action], $params);
                    return;
                } else {
                    $this->sendError('Method not found', 404);
                    return;
                }
            }
        }
        
        $this->sendError('Route not found', 404);
    }
    
    private function sendError($message, $code = 404) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $message,
            'code' => $code
        ]);
    }
}

// Initialize router
$router = new Router();

// API Routes
// Authentication routes
$router->addRoute('POST', '/api/v1/auth/login', 'AuthController', 'login');
$router->addRoute('POST', '/api/v1/auth/logout', 'AuthController', 'logout');
$router->addRoute('GET', '/api/v1/auth/me', 'AuthController', 'me');
$router->addRoute('PUT', '/api/v1/auth/profile', 'AuthController', 'updateProfile');
$router->addRoute('PUT', '/api/v1/auth/password', 'AuthController', 'changePassword');

// Dashboard routes
$router->addRoute('GET', '/api/v1/dashboard', 'DashboardController', 'index');
$router->addRoute('GET', '/api/v1/dashboard/overview', 'DashboardController', 'getOverview');
$router->addRoute('GET', '/api/v1/dashboard/stats', 'DashboardController', 'getStats');
$router->addRoute('GET', '/api/v1/dashboard/activity', 'DashboardController', 'getRecentActivity');

// Project routes
$router->addRoute('GET', '/api/v1/projects', 'ProjectController', 'index');
$router->addRoute('GET', '/api/v1/projects/{id}', 'ProjectController', 'show');
$router->addRoute('POST', '/api/v1/projects', 'ProjectController', 'create');
$router->addRoute('PUT', '/api/v1/projects/{id}', 'ProjectController', 'update');
$router->addRoute('DELETE', '/api/v1/projects/{id}', 'ProjectController', 'delete');

// Publication routes
$router->addRoute('GET', '/api/v1/publications', 'PublicationController', 'index');
$router->addRoute('GET', '/api/v1/publications/{id}', 'PublicationController', 'show');
$router->addRoute('POST', '/api/v1/publications', 'PublicationController', 'create');
$router->addRoute('PUT', '/api/v1/publications/{id}', 'PublicationController', 'update');
$router->addRoute('DELETE', '/api/v1/publications/{id}', 'PublicationController', 'delete');

// Message routes
$router->addRoute('GET', '/api/v1/messages', 'MessageController', 'index');
$router->addRoute('GET', '/api/v1/messages/{id}', 'MessageController', 'show');
$router->addRoute('PUT', '/api/v1/messages/{id}', 'MessageController', 'update');
$router->addRoute('DELETE', '/api/v1/messages/{id}', 'MessageController', 'delete');

// File upload routes
$router->addRoute('POST', '/api/v1/files/upload', 'FileController', 'upload');
$router->addRoute('DELETE', '/api/v1/files', 'FileController', 'delete');

// Health check
$router->addRoute('GET', '/api/v1/health', 'HealthController', 'check');

// Simple health controller
class HealthController {
    public function check() {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'API is running',
            'timestamp' => date('Y-m-d H:i:s'),
            'version' => '1.0.0'
        ]);
    }
}

// Dispatch the request
try {
    $router->dispatch();
} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error: ' . $e->getMessage(),
        'code' => 500
    ]);
}

