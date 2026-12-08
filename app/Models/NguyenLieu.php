
<?php

class NguyenLieu
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    // Lấy danh sách tất cả nguyên liệu
    public function getAll(): array
    {
        $sql = "SELECT *
                FROM NGUYEN_LIEU
                ORDER BY ma_nguyen_lieu DESC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy nguyên liệu theo mã
    public function getById(int $id): array|false
    {
        $sql = "SELECT *
                FROM NGUYEN_LIEU
                WHERE ma_nguyen_lieu = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Kiểm tra tên nguyên liệu đã tồn tại
    public function isNameExists(string $ten, int $excludeId = 0): bool
    {
        $sql = "SELECT COUNT(*)
                FROM NGUYEN_LIEU
                WHERE ten_nguyen_lieu = :ten";

        $params = ['ten' => $ten];

        if ($excludeId > 0) {
            $sql .= " AND ma_nguyen_lieu != :id";
            $params['id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn() > 0;
    }

    // Thêm nguyên liệu
    public function create(array $data): bool
    {
        $sql = "INSERT INTO NGUYEN_LIEU
                    (ten_nguyen_lieu, don_vi_tinh, mo_ta)
                VALUES
                    (:ten, :don_vi, :mo_ta)";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'ten' => $data['ten_nguyen_lieu'],
            'don_vi' => $data['don_vi_tinh'],
            'mo_ta' => $data['mo_ta'] ?? null
        ]);
    }

    // Cập nhật nguyên liệu
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE NGUYEN_LIEU
                SET ten_nguyen_lieu = :ten,
                    don_vi_tinh = :don_vi,
                    mo_ta = :mo_ta
                WHERE ma_nguyen_lieu = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'ten' => $data['ten_nguyen_lieu'],
            'don_vi' => $data['don_vi_tinh'],
            'mo_ta' => $data['mo_ta'] ?? null,
            'id' => $id
        ]);
    }

    // Xóa nguyên liệu
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM NGUYEN_LIEU
                WHERE ma_nguyen_lieu = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute(['id' => $id]);
    }
}
