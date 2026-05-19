<?php

require_once(__DIR__ . "/../config/pdo.php");

class DB {
    public $query = '';
    private  $pdo = null;
    private $stmt = null;

    function __construct()
    {
        $this->pdo = getPDO();   
    }

    public function query($query) {
        $this->query = $query;
    }

    public function prepare() {
        $this->stmt = $this->pdo->prepare($this->query);
    }

    public function execute($params) {
        return $this->stmt->execute($params);
    }

    public function run($query, $params = []) {
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        return $stmt;
    }

    public function first($query, $params = []) {
    return $this->run($query, $params)->fetch(PDO::FETCH_ASSOC);
    }

    public function get($query, $params = []) {
        return $this->run($query, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create($query, $params = []) {
        $this->run($query, $params);
        return $this->pdo->lastInsertId();
    }


    public function executeQuery($query, $params = []) {
    return $this->run($query, $params);
    }

    public function update($params = []) {
        $this->prepare();
        return $this->execute($params);
    }

    public function delete($params = []) {
        $this->prepare();
        return $this->execute($params);
    }
}