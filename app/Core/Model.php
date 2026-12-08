<?php

/**
 * Lớp cha cho các model của phần bán hàng và kho:
 * gói gọn truy vấn PDO và transaction (lỗi thì tự rollback).
 */
abstract class Model
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    protected function all(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    protected function one(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    // Trả về số dòng bị ảnh hưởng
    protected function run(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount();
    }

    // Chèn một dòng và trả về mã vừa sinh
    protected function insert(string $sql, array $params = []): int
    {
        $this->run($sql, $params);

        return (int)$this->db->lastInsertId();
    }

    // Chạy $fn trong transaction; có lỗi thì rollback rồi ném lại lỗi
    public function transaction(callable $fn): mixed
    {
        if ($this->db->inTransaction()) {
            return $fn();
        }

        $this->db->beginTransaction();

        try {
            $result = $fn();
            $this->db->commit();

            return $result;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
}
