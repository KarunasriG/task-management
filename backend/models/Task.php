<?php

require_once(__DIR__ . "/../utils/db.php");

class Task
{
    private $db;

    public function __construct()
    {
        $this->db = new DB();
    }

    public function create($data)
    {
        $sql = "INSERT INTO tasks (title, description, priority, due_date, created_by, assigned_to) 
                VALUES (:title, :description, :priority, :due_date, :created_by, :assigned_to) 
                RETURNING id";
        
        return $this->db->first($sql, [
            ':title' => $data['title'],
            ':description' => $data['description'] ?? null,
            ':priority' => $data['priority'] ?? 'Medium',
            ':due_date' => $data['due_date'] ?? null,
            ':created_by' => $data['created_by'],
            ':assigned_to' => $data['assigned_to'] ?? null
        ]);
    }

    public function findAll($filters = [])
    {
        $sql = "SELECT t.*, 
                       u1.first_name || ' ' || u1.last_name as creator_name,
                       u2.first_name || ' ' || u2.last_name as assignee_name
                FROM tasks t
                LEFT JOIN users u1 ON t.created_by = u1.id
                LEFT JOIN users u2 ON t.assigned_to = u2.id
                WHERE 1=1";
        
        $params = [];
        
        if (isset($filters['assigned_to'])) {
            $sql .= " AND t.assigned_to = :assigned_to";
            $params[':assigned_to'] = $filters['assigned_to'];
        }

        if (isset($filters['created_by'])) {
            $sql .= " AND t.created_by = :created_by";
            $params[':created_by'] = $filters['created_by'];
        }

        $sql .= " ORDER BY t.created_at DESC";

        return $this->db->get($sql, $params);
    }

    public function findById($id)
    {
        $sql = "SELECT t.*, 
                       u1.first_name || ' ' || u1.last_name as creator_name,
                       u2.first_name || ' ' || u2.last_name as assignee_name
                FROM tasks t
                LEFT JOIN users u1 ON t.created_by = u1.id
                LEFT JOIN users u2 ON t.assigned_to = u2.id
                WHERE t.id = :id";
        
        return $this->db->first($sql, [':id' => $id]);
    }

    public function update($id, $data)
    {
        $fields = [];
        $params = [':id' => $id];

        foreach ($data as $key => $value) {
            $fields[] = "$key = :$key";
            $params[":$key"] = $value;
        }

        if (empty($fields)) return false;

        $sql = "UPDATE tasks SET " . implode(', ', $fields) . ", updated_at = CURRENT_TIMESTAMP WHERE id = :id";
        
        return $this->db->executeQuery($sql, $params);
    }

    public function delete($id)
    {
        $sql = "DELETE FROM tasks WHERE id = :id";
        return $this->db->executeQuery($sql, [':id' => $id]);
    }
}
