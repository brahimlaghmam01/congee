<?php

namespace config;

class Database {
    private static $instance = null;
    private $connection;

    private function __construct() {
        $this->connect();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function connect() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ":" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $this->connection = new \PDO($dsn, DB_USER, DB_PASSWORD);
            $this->connection->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $this->connection->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');

            // Keep message developer-friendly in dev mode, otherwise hide details.
            $message = 'Database connection failed';
            if (defined('ENVIRONMENT') && ENVIRONMENT === 'development') {
                $message .= ': ' . $e->getMessage();
            }

            die(json_encode(['success' => false, 'message' => $message]));
        }
    }


    public function getConnection() {
        return $this->connection;
    }

    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (\PDOException $e) {
            throw new \Exception('Query error: ' . $e->getMessage());
        }
    }

    public function fetch($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetch();
    }

    public function fetchAll($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        return $stmt->fetchAll();
    }

    public function insert($table, $data) {
        $columns = array_keys($data);
        $values = array_values($data);
        $placeholders = array_fill(0, count($columns), '?');

        $sql = "INSERT INTO $table (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";

        try {
            $this->query($sql, $values);
            return $this->connection->lastInsertId();
        } catch (\Exception $e) {
            throw new \Exception('Insert error: ' . $e->getMessage());
        }
    }

    public function update($table, $data, $where) {
        $set = [];
        $values = [];

        foreach ($data as $key => $value) {
            $set[] = "$key = ?";
            $values[] = $value;
        }

        $whereClause = [];
        foreach ($where as $key => $value) {
            $whereClause[] = "$key = ?";
            $values[] = $value;
        }

        $sql = "UPDATE $table SET " . implode(', ', $set) . " WHERE " . implode(' AND ', $whereClause);

        try {
            $this->query($sql, $values);
            return true;
        } catch (\Exception $e) {
            throw new \Exception('Update error: ' . $e->getMessage());
        }
    }

    public function delete($table, $where) {
        $whereClause = [];
        $values = [];

        foreach ($where as $key => $value) {
            $whereClause[] = "$key = ?";
            $values[] = $value;
        }

        $sql = "DELETE FROM $table WHERE " . implode(' AND ', $whereClause);

        try {
            $this->query($sql, $values);
            return true;
        } catch (\Exception $e) {
            throw new \Exception('Delete error: ' . $e->getMessage());
        }
    }

    // Prevent cloning
    private function __clone() {}

    // Prevent unserialize
    public function __wakeup() {}
}
