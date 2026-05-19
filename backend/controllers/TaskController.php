<?php

require_once(__DIR__ . "/../services/TaskService.php");
require_once(__DIR__ . "/../helpers/AuthHelper.php");
require_once(__DIR__ . "/../helpers/response.php");
require_once(__DIR__ . "/../utils/Validator.php");

class TaskController
{
    private $taskService;

    public function __construct()
    {
        $this->taskService = new TaskService();
    }

    public function create()
    {
        $payload = AuthHelper::authenticate();
        AuthHelper::authorizeRoles($payload, ['admin', 'manager']);
        
        $data = json_decode(file_get_contents("php://input"), true);

        if (!$data) {
            sendResponse(false, "Invalid input");
        }

        Validator::validateRequired("Title", $data['title'] ?? '');
        Validator::validateRequired("Priority", $data['priority'] ?? '');

        $result = $this->taskService->createTask($data, $payload);
        sendResponse($result['success'], $result['message'], $result['data'] ?? null);
    }

    public function index()
    {
        $payload = AuthHelper::authenticate();
        $result = $this->taskService->getTasks($payload);
        sendResponse($result['success'], "Tasks fetched successfully", $result['data']);
    }

    public function updateStatus()
    {
        $payload = AuthHelper::authenticate();
        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data['task_id']) || !isset($data['status'])) {
            sendResponse(false, "Task ID and status are required");
        }

        $result = $this->taskService->updateTaskStatus($data['task_id'], $data['status'], $payload);
        sendResponse($result['success'], $result['message']);
    }

    public function update()
    {
        $payload = AuthHelper::authenticate();
        AuthHelper::authorizeRoles($payload, ['admin', 'manager']);
        
        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data['task_id'])) {
            sendResponse(false, "Task ID is required");
        }

        $taskId = $data['task_id'];
        unset($data['task_id']);

        $result = $this->taskService->updateTask($taskId, $data, $payload);
        sendResponse($result['success'], $result['message']);
    }

    public function delete()
    {
        $payload = AuthHelper::authenticate();
        AuthHelper::authorizeRoles($payload, ['admin', 'manager']);
        
        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data['task_id'])) {
            sendResponse(false, "Task ID is required");
        }

        $result = $this->taskService->deleteTask($data['task_id'], $payload);
        sendResponse($result['success'], $result['message']);
    }
}
