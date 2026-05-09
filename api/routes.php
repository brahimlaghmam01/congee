<?php

// Parse request URL
$request_uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$request_method = $_SERVER['REQUEST_METHOD'];

// Remove /api prefix if present
$request_uri = str_replace('/api', '', $request_uri);
$request_uri = trim($request_uri, '/');

// Route mapping
$routes = [
    // Auth routes
    'POST:auth/register' => ['AuthController', 'register'],
    'POST:auth/login' => ['AuthController', 'login'],
    'POST:auth/refresh-token' => ['AuthController', 'refreshToken'],
    'GET:auth/me' => ['AuthController', 'getMe'],
    'POST:auth/change-password' => ['AuthController', 'changePassword'],

    // Leave routes
    'GET:leaves/types' => ['LeaveController', 'getLeaveTypes'],
    'GET:leaves/balance' => ['LeaveController', 'getBalance'],
    'POST:leaves/request' => ['LeaveController', 'createRequest'],
    'GET:leaves/requests' => ['LeaveController', 'getRequests'],
    'GET:leaves/requests/:id' => ['LeaveController', 'getRequest'],
    'DELETE:leaves/requests/:id' => ['LeaveController', 'cancelRequest'],

    // Approval routes
    'GET:approvals/pending' => ['ApprovalController', 'getPendingApprovals'],
    'POST:approvals/requests/:id/approve' => ['ApprovalController', 'approveRequest'],
    'POST:approvals/requests/:id/reject' => ['ApprovalController', 'rejectRequest'],
];

// Find matching route (support simple params like :id)
$matchedRoute = null;
$pathParts = $request_uri === '' ? [] : explode('/', $request_uri);

foreach ($routes as $route => $handler) {
    [$routeMethod, $routePath] = explode(':', $route, 2);
    if ($routeMethod !== $request_method) {
        continue;
    }

    $routeParts = $routePath === '' ? [] : explode('/', $routePath);
    if (count($routeParts) !== count($pathParts)) {
        continue;
    }

    $routeParams = [];
    $isMatch = true;

    for ($i = 0; $i < count($routeParts); $i++) {
        $rp = $routeParts[$i];
        $pp = $pathParts[$i];

        if (strlen($rp) > 0 && $rp[0] === ':' ) {
            $routeParams[substr($rp, 1)] = $pp;
        } elseif ($rp !== $pp) {
            $isMatch = false;
            break;
        }
    }

    if ($isMatch) {
        $matchedRoute = ['handler' => $handler, 'params' => $routeParams];
        break;
    }
}

if (!$matchedRoute) {
    \utils\Response::notFound('Endpoint not found');
}

[$controller, $method] = $matchedRoute['handler'];
$controllerClass = "controllers\\$controller";

// Expose route params to controllers
$_REQUEST['route_params'] = $matchedRoute['params'];

try {
    $instance = new $controllerClass();
    $instance->$method();
} catch (\Exception $e) {
    \utils\Response::serverError($e->getMessage());
}

