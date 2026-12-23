<?php

class ChiNhanh
{
    private PDO $db;

    public function __construct()
    {
        $this->db = CoSoDuLieu::ketNoi();
    }

    // Lấy tất cả cửa hàng (dùng cho quản trị)
    public function layTatCa(): array
    {
        $sql = "
            SELECT
                ch.*,
                nd.ho_ten AS ten_nguoi_quan_ly
            FROM CUA_HANG ch
            LEFT JOIN NGUOI_DUNG nd
                ON ch.ma_nguoi_quan_ly = nd.ma_nguoi_dung
            ORDER BY ch.ma_cua_hang DESC
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Chỉ các cửa hàng đang hoạt động (dùng cho khách hàng)
    public function layDangHoatDong(): array
    {
        $sql = "
            SELECT *
            FROM CUA_HANG
            WHERE trang_thai_hoat_dong = 1
            ORDER BY ten_cua_hang
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy cửa hàng theo mã
    public function layTheoMa(int $id): array|false
    {
        $sql = "
            SELECT *
            FROM CUA_HANG
            WHERE ma_cua_hang = :id
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Lấy cửa hàng mà tài khoản này quản lý (mỗi tài khoản một cửa hàng) -> MỘT dòng hoặc false
    public function layTheoQuanLy(int $managerId): array|false
    {
        $sql = "
            SELECT *
            FROM CUA_HANG
            WHERE ma_nguoi_quan_ly = :manager_id
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['manager_id' => $managerId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Thêm cửa hàng
    public function them(array $data): int
    {
        $sql = "
            INSERT INTO CUA_HANG (
                ten_cua_hang,
                dia_chi,
                so_dien_thoai,
                ma_nguoi_quan_ly,
                trang_thai_hoat_dong
            )
            VALUES (
                :ten,
                :dia_chi,
                :dien_thoai,
                :quan_ly,
                :trang_thai
            )
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'ten' => $data['ten_cua_hang'],
            'dia_chi' => $data['dia_chi'],
            'dien_thoai' => $data['so_dien_thoai'],
            'quan_ly' => $data['ma_nguoi_quan_ly'] ?: null,
            'trang_thai' => $data['trang_thai_hoat_dong'] ?? 1
        ]);

        // SCOPE_IDENTITY() chạy ở câu lệnh riêng sẽ trả về NULL; dùng lastInsertId() của PDO
        return (int)$this->db->lastInsertId();
    }

    // Cập nhật cửa hàng
    public function capNhat(int $id, array $data): bool
    {
        $sql = "
            UPDATE CUA_HANG
            SET
                ten_cua_hang = :ten,
                dia_chi = :dia_chi,
                so_dien_thoai = :dien_thoai,
                ma_nguoi_quan_ly = :quan_ly,
                trang_thai_hoat_dong = :trang_thai
            WHERE ma_cua_hang = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'ten' => $data['ten_cua_hang'],
            'dia_chi' => $data['dia_chi'],
            'dien_thoai' => $data['so_dien_thoai'],
            'quan_ly' => $data['ma_nguoi_quan_ly'] ?: null,
            'trang_thai' => $data['trang_thai_hoat_dong'],
            'id' => $id
        ]);
    }

    // Cập nhật trạng thái hoạt động
    public function capNhatTrangThai(int $id, int $status): bool
    {
        $sql = "
            UPDATE CUA_HANG
            SET trang_thai_hoat_dong = :status
            WHERE ma_cua_hang = :id
        ";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'status' => $status,
            'id' => $id
        ]);
    }

    // Xóa cửa hàng.
    // Lưu ý: cửa hàng đã có đơn hàng sẽ không xóa được (khóa ngoại). Nên dùng updateStatus(id, 0) để ngừng hoạt động.
    public function xoa(int $id): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM CUA_HANG WHERE ma_cua_hang = :id"
        );

        return $stmt->execute(['id' => $id]);
    }
}
