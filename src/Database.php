<?php
namespace App;

use PDO;
use PDOException;

/**
 * Secure Database Connection Wrapper using PDO
 */
class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        $this->pdo = require ROOT_PATH . '/config/database.php';
    }

    /**
     * Get Database singleton instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Get raw PDO connection
     */
    public function getConnection() {
        return $this->pdo;
    }

    /**
     * Execute a statement and return statement object
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            die("Database query error: " . $e->getMessage() . " (SQL: $sql)");
        }
    }

    /**
     * Fetch a single row
     */
    public function fetch($sql, $params = []) {
        return $this->query($sql, $params)->fetch();
    }

    /**
     * Fetch all rows
     */
    public function fetchAll($sql, $params = []) {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Insert a row into a table
     */
    public function insert($table, $data) {
        $fields = array_keys($data);
        $placeholders = array_map(function($field) { return ":$field"; }, $fields);
        
        $sql = "INSERT INTO `" . $table . "` (" . implode(', ', array_map(function($f) { return "`$f`"; }, $fields)) . ") VALUES (" . implode(', ', $placeholders) . ")";
        
        $this->query($sql, $data);
        return $this->pdo->lastInsertId();
    }

    /**
     * Update rows in a table
     */
    public function update($table, $data, $where, $whereParams = []) {
        $fields = array_keys($data);
        $setClauses = array_map(function($field) {
            return "`$field` = :update_$field";
        }, $fields);
        
        $sql = "UPDATE `" . $table . "` SET " . implode(', ', $setClauses) . " WHERE " . $where;
        
        // Prepare combined parameters to avoid key conflicts
        $params = [];
        foreach ($data as $key => $val) {
            $params["update_$key"] = $val;
        }
        foreach ($whereParams as $key => $val) {
            $params[$key] = $val;
        }
        
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }

    /**
     * Delete rows from a table
     */
    public function delete($table, $where, $params = []) {
        $sql = "DELETE FROM `" . $table . "` WHERE " . $where;
        $stmt = $this->query($sql, $params);
        return $stmt->rowCount();
    }

    /**
     * Begin database transaction
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }

    /**
     * Commit database transaction
     */
    public function commit() {
        return $this->pdo->commit();
    }

    /**
     * Rollback database transaction
     */
    public function rollBack() {
        return $this->pdo->rollBack();
    }
}
