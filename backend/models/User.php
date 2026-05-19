<?php

require_once(__DIR__ . "/../utils/db.php");

class User
{
    private $db;

    public function __construct()
    {
        $this->db = new DB();
    }

    public function findByEmail($email)
    {
        return $this->db->first(
            "SELECT * FROM users WHERE email = :email",
            [':email' => $email]
        );
    }

    public function findById($id)
    {
        $user = $this->db->first(
            "SELECT id, first_name, last_name, email FROM users WHERE id = :id",
            [':id' => $id]
        );

        if ($user) {
            $user['roles'] = $this->getRoles($id);
        }

        return $user;
    }

    public function getRoles($userId)
    {
        $sql = "SELECT r.name 
                FROM roles r 
                JOIN user_roles ur ON r.id = ur.role_id 
                WHERE ur.user_id = :user_id";
        
        $roles = $this->db->get($sql, [':user_id' => $userId]);
        return array_column($roles, 'name');
    }

    public function hasRole($userId, $roleName)
    {
        $sql = "SELECT COUNT(*) as count 
                FROM roles r 
                JOIN user_roles ur ON r.id = ur.role_id 
                WHERE ur.user_id = :user_id AND r.name = :role_name";
        
        $result = $this->db->first($sql, [
            ':user_id' => $userId,
            ':role_name' => $roleName
        ]);
        
        return ($result['count'] ?? 0) > 0;
    }

    public function create($data)
    {
        $sql = "INSERT INTO users (first_name, last_name, email, password_hash) 
                VALUES (:first_name, :last_name, :email, :password_hash)";
        
        $userId = $this->db->create($sql, [
            ':first_name' => $data['first_name'],
            ':last_name' => $data['last_name'],
            ':email' => $data['email'],
            ':password_hash' => $data['password_hash']
        ]);

        if ($userId && isset($data['roles'])) {
            foreach ($data['roles'] as $roleName) {
                $this->assignRoleByName($userId, $roleName);
            }
        }

        return $userId;
    }

    public function assignRoleByName($userId, $roleName)
    {
        $roleSql = "SELECT id FROM roles WHERE name = :name";
        $role = $this->db->first($roleSql, [':name' => $roleName]);
        
        if ($role) {
            $sql = "INSERT INTO user_roles (user_id, role_id) VALUES (:user_id, :role_id) ON CONFLICT DO NOTHING";
            return $this->db->create($sql, [
                ':user_id' => $userId,
                ':role_id' => $role['id']
            ]);
        }
        return false;
    }

    public function getAll()
    {
        // get users with their roles concatenated
        $sql = "SELECT u.id, u.first_name, u.last_name, STRING_AGG(r.name, ',') as role_names 
                FROM users u
                LEFT JOIN user_roles ur ON u.id = ur.user_id
                LEFT JOIN roles r ON ur.role_id = r.id
                GROUP BY u.id
                ORDER BY u.first_name ASC";
        return $this->db->get($sql);
    }
}
