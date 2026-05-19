<?php

require_once(__DIR__ . "/../models/Task.php");
require_once(__DIR__ . "/../models/User.php");
require_once(__DIR__ . "/../helpers/AuthHelper.php");

class TaskService
{
    private $taskModel;
    private $userModel;

    public function __construct()
    {
        $this->taskModel = new Task();
        $this->userModel = new User();
    }

    public function createTask($data, $payload)
    {   
        // validate assignee exists if provided
        if (!empty($data['assigned_to'])) {
            $user = $this->userModel->findById($data['assigned_to']);
            if (!$user) {
                return ["success" => false, "message" => "Assigned user not found"];
            }
        }

        // date validation: due date must be >= current date
        if (!empty($data['due_date'])) {
            $today = date('Y-m-d');
            if ($data['due_date'] < $today) {
                return ["success" => false, "message" => "Due date cannot be in the past"];
            }
        }

        $data['created_by'] = $payload['user_id'];
        $result = $this->taskModel->create($data);

        if ($result) {
            return ["success" => true, "message" => "Task created successfully", "data" => $result];
        }

        return ["success" => false, "message" => "Failed to create task"];
    }

    public function getTasks($payload)
    {
        $userId = $payload['user_id'];
        $activeRole = $payload['active_role'];

        $filters = [];

        /**
         * Visibility Rules:
         *  admin: sees all tasks.
         *  manager: sees tasks they created OR tasks assigned to them.
         *  employee: only sees tasks assigned to them.
         */
        if ($activeRole === 'employee') {
            $filters['assigned_to'] = $userId;
        }

        $tasks = $this->taskModel->findAll($filters);

        if ($activeRole === 'manager') {
            // Further filter for manager in PHP to handle OR condition if model doesn't support it complexly
            $tasks = array_filter($tasks, function($task) use ($userId) {
                return $task['created_by'] == $userId || $task['assigned_to'] == $userId;
            });
            $tasks = array_values($tasks);
        }

        return ["success" => true, "data" => $tasks];
    }

    public function updateTaskStatus($taskId, $status, $payload)
    {
        $task = $this->taskModel->findById($taskId);

        if (!$task) {
            return ["success" => false, "message" => "Task not found"];
        }

        // Permission check
        if (!AuthHelper::authorizeTaskAccess($payload, $task, 'update_status')) {
            return ["success" => false, "message" => "Unauthorized to update this task's status"];
        }

        // Status transition validation (Pending -> In Progress -> Completed)
        $statusRank = ['Pending' => 0, 'In Progress' => 1, 'Completed' => 2];
        if (isset($statusRank[$task['status']]) && isset($statusRank[$status])) {
            if ($statusRank[$status] < $statusRank[$task['status']]) {
                return ["success" => false, "message" => "Cannot move status backwards"];
            }
        }

        $result = $this->taskModel->update($taskId, ['status' => $status]);

        if ($result) {
            return ["success" => true, "message" => "Status updated successfully"];
        }

        return ["success" => false, "message" => "Failed to update status"];
    }

    public function updateTask($taskId, $data, $payload)
    {
        $task = $this->taskModel->findById($taskId);

        if (!$task) {
            return ["success" => false, "message" => "Task not found"];
        }

        // Permission check: only admin or the manager who created the task
        if (!AuthHelper::authorizeTaskAccess($payload, $task, 'edit')) {
            return ["success" => false, "message" => "Unauthorized: Only admins or the task creator can edit this task."];
        }

        // --- Date Validation: Due date must be >= current date ---
        if (!empty($data['due_date'])) {
            $today = date('Y-m-d');
            if ($data['due_date'] < $today) {
                return ["success" => false, "message" => "Due date cannot be in the past"];
            }
        }

        $result = $this->taskModel->update($taskId, $data);

        if ($result) {
            return ["success" => true, "message" => "Task updated successfully"];
        }

        return ["success" => false, "message" => "Failed to update task"];
    }

    public function deleteTask($taskId, $payload)
    {
        $task = $this->taskModel->findById($taskId);

        if (!$task) {
            return ["success" => false, "message" => "Task not found"];
        }

        // Permission check: only admin or the manager who created the task
        if (!AuthHelper::authorizeTaskAccess($payload, $task, 'delete')) {
            return ["success" => false, "message" => "Unauthorized: Only admins or the task creator can delete this task."];
        }

        $result = $this->taskModel->delete($taskId);

        if ($result) {
            return ["success" => true, "message" => "Task deleted successfully"];
        }

        return ["success" => false, "message" => "Failed to delete task"];
    }
}
