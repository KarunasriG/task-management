<?php

require_once(__DIR__ . "/../models/User.php");
require_once(__DIR__ . "/../utils/JWTHelper.php");

class AuthService
{
    private $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    public function register($data)
    {
        $existingUser = $this->userModel->findByEmail($data['email']);
        if ($existingUser) {
            return ["success" => false, "message" => "Email already exists"];
        }

        $data['password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT);
      
        if (!isset($data['roles']) || empty($data['roles'])) {
            $data['roles'] = ['employee'];
        }

        $userId = $this->userModel->create($data);

        if ($userId) {
            return ["success" => true, "message" => "User registered successfully"];
        }

        return ["success" => false, "message" => "Registration failed"];
    }

    public function login($email, $password)
    {
        $user = $this->userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ["success" => false, "message" => "Invalid credentials"];
        }

        $roles = $this->userModel->getRoles($user['id']);
        
        if (empty($roles)) {
            return ["success" => false, "message" => "User has no assigned roles"];
        }

    
        $activeRole = $roles[0];
        if (in_array('admin', $roles)) $activeRole = 'admin';
        elseif (in_array('manager', $roles)) $activeRole = 'manager';

        // generate token
        $payload = [
            'user_id' => $user['id'],
            'active_role' => $activeRole,
            'exp' => time() + (24 * 60 * 60) // 24 hours
        ];
        
        $token = JWTHelper::encode($payload);

        $responseData = [
            "user_id" => $user['id'],
            "first_name" => $user['first_name'],
            "last_name" => $user['last_name'],
            "roles" => $roles,
            "active_role" => $activeRole,
            "token" => $token
        ];

        return [
            "success" => true,
            "message" => "Login successful",
            "data" => $responseData
        ];
    }

    public function switchRole($userId, $newRole)
    {
        if (!$this->userModel->hasRole($userId, $newRole)) {
            return ["success" => false, "message" => "Unauthorized: You do not have this role assigned."];
        }

        $payload = [
            'user_id' => $userId,
            'active_role' => $newRole,
            'exp' => time() + (24 * 60 * 60)
        ];
        
        $token = JWTHelper::encode($payload);
        
        $user = $this->userModel->findById($userId);

        $responseData = [
            "user_id" => $user['id'],
            "first_name" => $user['first_name'],
            "last_name" => $user['last_name'],
            "roles" => $user['roles'],
            "active_role" => $newRole,
            "token" => $token
        ];

        return [
            "success" => true,
            "message" => "Role switched to " . $newRole,
            "data" => $responseData
        ];
    }

    public function getUsers()
    {
        return $this->userModel->getAll();
    }
}
