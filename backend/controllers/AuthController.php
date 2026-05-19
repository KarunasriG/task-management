<?php

require_once(__DIR__ . "/../services/AuthService.php");
require_once(__DIR__ . "/../utils/Validator.php");
require_once(__DIR__ . "/../helpers/response.php");
require_once(__DIR__ . "/../helpers/AuthHelper.php");

class AuthController
{
    private $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function register()
    {
        $data = json_decode(file_get_contents("php://input"), true);

        if (!$data) {
            sendResponse(false, "Invalid input");
        }

        // Validation
        Validator::validateRequired("First Name", $data['first_name'] ?? '');
        Validator::validateRequired("Last Name", $data['last_name'] ?? '');
        Validator::validateRequired("Email", $data['email'] ?? '');
        Validator::validateEmail($data['email'] ?? '');
        Validator::validateRequired("Password", $data['password'] ?? '');

        $result = $this->authService->register($data);

        sendResponse($result['success'], $result['message']);
    }

    public function login()
    {
        $data = json_decode(file_get_contents("php://input"), true);

        if (!$data) {
            sendResponse(false, "Invalid input");
        }

        // Validation
        Validator::validateRequired("Email", $data['email'] ?? '');
        Validator::validateEmail($data['email'] ?? '');
        Validator::validateRequired("Password", $data['password'] ?? '');

        $result = $this->authService->login($data['email'], $data['password']);

        sendResponse($result['success'], $result['message'], $result['data'] ?? null);
    }

    public function switchRole()
    {
        $payload = AuthHelper::authenticate();
        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data['role'])) {
            sendResponse(false, "Role is required");
        }

        $result = $this->authService->switchRole($payload['user_id'], $data['role']);

        sendResponse($result['success'], $result['message'], $result['data'] ?? null);
    }

    public function logout()
    {
        sendResponse(true, "Logged out successfully");
    }

    public function listUsers()
    {
        $payload = AuthHelper::authenticate();
        AuthHelper::authorizeRoles($payload, ['admin', 'manager']);
        
        $users = $this->authService->getUsers();
        sendResponse(true, "Users fetched successfully", $users);
    }
}
