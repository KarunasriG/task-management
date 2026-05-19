<?php

require_once(__DIR__ . "/../utils/JWTHelper.php");
require_once(__DIR__ . "/response.php");

class AuthHelper
{
    /**
     * authenticates the request using JWT.
     * returns the decoded payload if valid, otherwise terminates with 401.
     */
    public static function authenticate()
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;

        if (!$authHeader || strpos($authHeader, 'Bearer ') !== 0) {
            sendResponse(false, "Authorization token missing or invalid format", null, 401);
            exit;
        }

        $token = substr($authHeader, 7);
        $payload = JWTHelper::decode($token);

        if (!$payload) {
            sendResponse(false, "Invalid or expired token", null, 401);
            exit;
        }

        return $payload;
    }

    /**
     * Authorizes the user based on allowed roles.
     * Checks the 'active_role' from the JWT payload.
     */
    public static function authorizeRoles($payload, $allowedRoles)
    {
        $activeRole = $payload['active_role'] ?? null;

        if (!$activeRole || !in_array($activeRole, $allowedRoles)) {
            sendResponse(false, "Forbidden: Your current role (" . ($activeRole ?: 'none') . ") does not have permission to perform this action", null, 403);
            exit;
        }
    }

    /**
     * Verifies if the current user owns the task or has higher permissions.
     */
  public static function authorizeTaskAccess($payload, $task, $permission)
{
    if (!$task) {
        return false;
    }

    $userId = $payload['user_id'];
    $role = $payload['active_role'];

    switch ($role) {

        case 'admin':
            return true;

        case 'manager':

            switch ($permission) {

                case 'task.view':
                    return true;

                case 'task.edit':
                case 'task.delete':
                    return $task['created_by'] == $userId;

                default:
                    return false;
            }

        case 'employee':

            switch ($permission) {

                case 'task.view':
                case 'task.update_status':
                    return $task['assigned_to'] == $userId;

                default:
                    return false;
            }

        default:
            return false;
    }
}
}

