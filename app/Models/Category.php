<?php

class Category
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    // Lấy tất cả danh mục
    public function getAll(): array
    {
        $sql = "
            SELECT *
            FROM DANH_MUC
            ORDER BY ten_danh_muc
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Tìm danh mục theo mã
    public function getById(int $id): array|false
    {
        $sql = "
            SELECT *
            FROM DANH_MUC
            WHERE ma_danh_muc = :id
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Kiểm tra tên danh mục đã tồn tại chưa ($excludeId: bỏ qua chính danh mục đang sửa)
    public function isNameExists(string $name, int $excludeId = 0): bool
    {
        $sql = "SELECT COUNT(*) FROM DANH_MUC WHERE ten_danh_muc = :ten";
        $params = ['ten' => trim($name)];

        if ($excludeId > 0) {
            $sql .= " AND ma_danh_muc != :id";
            $params['id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn() > 0;
    }

    // Thêm danh mục
    public function create(array $data): int
    {
        $sql = "
            INSERT INTO DANH_MUC (
                ten_danh_muc,
                mo_ta
            )
            VALUES (
                :ten,
                :mo_ta
            )
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'ten' => $data['ten_danh_muc'],
            'mo_ta' => ($data['mo_ta'] ?? '') !== '' ? $data['mo_ta'] : null
        ]);

        // SCOPE_IDENTITY() chạy ở câu lệnh riêng sẽ trả về NULL; dùng lastInsertId() của PDO
        return (int)$this->db->lastInsertId();
    }

    // Cập nhật danh mục
    public function update(int $id, array $data): bool
    {
        $sql = "
            UPDATE DANH_MUC
            SET
                ten_danh_muc = :ten,
                mo_ta = :mo_ta
            WHERE ma_danh_muc = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'ten' => $data['ten_danh_muc'],
            'mo_ta' => ($data['mo_ta'] ?? '') !== '' ? $data['mo_ta'] : null,
            'id' => $id
        ]);
    }

    // Xóa danh mục
    public function delete(int $id): bool
    {
        $sql = "
            DELETE FROM DANH_MUC
            WHERE ma_danh_muc = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute(['id' => $id]);
    }
}
