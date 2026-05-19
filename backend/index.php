<?php

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

require_once(__DIR__ . "/controllers/AuthController.php");
require_once(__DIR__ . "/controllers/TaskController.php");

$path = trim($_GET['path'] ?? '', '/');
$method = $_SERVER['REQUEST_METHOD'];

$authController = new AuthController();
$taskController = new TaskController();

if (empty($path)) {
    sendResponse(true, "Secure Task Management API is running", [
        "endpoints" => [
            "POST auth/register",
            "POST auth/login",
            "POST auth/switch-role",
            "POST auth/logout",
            "GET auth/users",
            "GET tasks",
            "POST tasks/create",
            "POST tasks/update-status",
            "POST tasks/update",
            "POST tasks/delete"
        ]
    ]);
}

switch ($path) {
    case 'auth/register':
        if ($method === 'POST') {
            $authController->register();
        } else {
            sendResponse(false, "Method not allowed. Use POST.");
        }
        break;
    
    case 'auth/login':
        if ($method === 'POST') {
            $authController->login();
        } else {
            sendResponse(false, "Method not allowed. Use POST.");
        }
        break;

    case 'auth/switch-role':
        if ($method === 'POST') {
            $authController->switchRole();
        } else {
            sendResponse(false, "Method not allowed. Use POST.");
        }
        break;

    case 'auth/logout':
        if ($method === 'POST') {
            $authController->logout();
        } else {
            sendResponse(false, "Method not allowed. Use POST.");
        }
        break;

    case 'auth/users':
        if ($method === 'GET') {
            $authController->listUsers();
        } else {
            sendResponse(false, "Method not allowed. Use GET.");
        }
        break;

    case 'tasks':
        if ($method === 'GET') {
            $taskController->index();
        } else {
            sendResponse(false, "Method not allowed. Use GET.");
        }
        break;

    case 'tasks/create':
        if ($method === 'POST') {
            $taskController->create();
        } else {
            sendResponse(false, "Method not allowed. Use POST.");
        }
        break;

    case 'tasks/update-status':
        if ($method === 'POST') {
            $taskController->updateStatus();
        } else {
            sendResponse(false, "Method not allowed. Use POST.");
        }
        break;

    case 'tasks/update':
        if ($method === 'POST') {
            $taskController->update();
        } else {
            sendResponse(false, "Method not allowed. Use POST.");
        }
        break;

    case 'tasks/delete':
        if ($method === 'POST') {
            $taskController->delete();
        } else {
            sendResponse(false, "Method not allowed. Use POST.");
        }
        break;

    default:
        http_response_code(404);
        sendResponse(false, "Endpoint not found: " . $path);
        break;
}
