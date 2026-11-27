<?php

class Database
{
    private $pdo;
    private $connected = false;
    private $inTransaction = false;

    public function __construct(array $config = [])
    {
        $this->connect($config);
    }

    private function connect(array $config): void
    {
        $host = $config['host'] ?? 'server178.hosting.reg.ru';
        $port = $config['port'] ?? 3306;
        $dbname = $config['dbname'] ?? 'u1618216_olimp';
        $user = $config['user'] ?? 'u1618216_olimpuser';
        $password = $config['password'] ?? 'Chenk-_-452';

        // DSN для MySQL — не включает user/password
        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_PERSISTENT => $config['persistent'] ?? false
        ];

        try {
            $this->pdo = new PDO($dsn, $user, $password, $options);
            $this->connected = true;
            // Для MySQL SET NAMES не обязателен при указании charset в DSN,
            // но можно оставить для совместимости
            $this->pdo->exec("SET NAMES 'utf8mb4'");
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }

    public function isConnected(): bool
    {
        return $this->connected;
    }

    public function beginTransaction(): bool
    {
        if ($this->inTransaction) {
            throw new Exception("Nested transactions are not supported");
        }
        $this->inTransaction = $this->pdo->beginTransaction();
        return $this->inTransaction;
    }

    public function commit(): bool
    {
        if (!$this->inTransaction) {
            throw new Exception("No active transaction to commit");
        }
        $result = $this->pdo->commit();
        $this->inTransaction = false;
        return $result;
    }

    public function rollBack(): bool
    {
        if (!$this->inTransaction) {
            throw new Exception("No active transaction to rollback");
        }
        $result = $this->pdo->rollBack();
        $this->inTransaction = false;
        return $result;
    }

    public function execute(string $sql, array $params = []): int
    {
        return $this->runStatement($sql, $params, function ($stmt) use ($params) {
            $stmt->execute($params);
            return $stmt->rowCount();
        });
    }

    public function fetchAll(string $sql, array $params = [], int $fetchMode = PDO::FETCH_ASSOC): array
    {
        return $this->runStatement($sql, $params, function ($stmt) use ($params, $fetchMode) {
            $stmt->execute($params);
            return $stmt->fetchAll($fetchMode);
        });
    }

    public function fetchOne(string $sql, array $params = [], int $fetchMode = PDO::FETCH_ASSOC): ?array
    {
        return $this->runStatement($sql, $params, function ($stmt) use ($params, $fetchMode) {
            $stmt->execute($params);
            return $stmt->fetch($fetchMode) ?: null;
        });
    }

    public function fetchColumn(string $sql, array $params = [], int $columnIndex = 0): mixed
    {
        return $this->runStatement($sql, $params, function ($stmt) use ($params, $columnIndex) {
            $stmt->execute($params);
            return $stmt->fetchColumn($columnIndex);
        });
    }

    /**
     * В MySQL lastInsertId() вызывается без параметров
     */
    public function lastInsertId(string $sequenceName = ''): string
    {
        return $this->pdo->lastInsertId(); // Игнорируем $sequenceName для MySQL
    }

    public function quote($value, int $parameterType = PDO::PARAM_STR): string
    {
        return $this->pdo->quote($value, $parameterType);
    }

    private function runStatement(string $sql, array $params, callable $callback)
    {
        if (!$this->connected) {
            throw new Exception("Database connection is not active");
        }

        $stmt = $this->pdo->prepare($sql);
        return $callback($stmt);
    }

    public function __destruct()
    {
        if ($this->inTransaction) {
            $this->rollBack();
        }
        $this->pdo = null;
        $this->connected = false;
    }
}