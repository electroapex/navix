<?php

require_once __DIR__ . '/Database.php';

class AppDB {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        $this->pdo = Database::connect();
    }

    /**
     * Return the shared database wrapper.
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new AppDB();
        }

        return self::$instance;
    }

    /**
     * Prepare and execute a statement with bound parameters.
     */
    public function query($sql, $params = []) {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement;
    }

    /**
     * Fetch one associative row.
     */
    public function fetch($sql, $params = []) {
        return $this->query($sql, $params)->fetch();
    }

    /**
     * Fetch all associative rows.
     */
    public function fetchAll($sql, $params = []) {
        return $this->query($sql, $params)->fetchAll();
    }

    /**
     * Fetch a single column value.
     */
    public function fetchColumn($sql, $params = []) {
        return $this->query($sql, $params)->fetchColumn();
    }

    /**
     * Run an INSERT and return the new row id.
     */
    public function insert($sql, $params = []) {
        $this->query($sql, $params);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Run an UPDATE/DELETE and return the number of affected rows.
     */
    public function update($sql, $params = []) {
        return $this->query($sql, $params)->rowCount();
    }

    /**
     * Run any statement and return the affected row count.
     */
    public function execute($sql, $params = []) {
        return $this->query($sql, $params)->rowCount();
    }

    /**
     * Start a transaction.
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }

    /**
     * Commit the current transaction.
     */
    public function commit() {
        return $this->pdo->commit();
    }

    /**
     * Roll back the current transaction.
     */
    public function rollBack() {
        return $this->pdo->rollBack();
    }

    /**
     * Whether a transaction is active.
     */
    public function inTransaction() {
        return $this->pdo->inTransaction();
    }

    /**
     * Run a callback inside a transaction, rolling back on any Throwable.
     */
    public function transaction($callback) {
        $this->beginTransaction();

        try {
            $result = $callback($this);
            $this->commit();

            return $result;

        } catch (Throwable $e) {
            if ($this->inTransaction()) {
                $this->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Expose the underlying PDO for the few callers that still need it.
     */
    public function pdo() {
        return $this->pdo;
    }
}
