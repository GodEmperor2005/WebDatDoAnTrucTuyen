<?php

require_once __DIR__ . '/../Core/CoSoDuLieu.php';

class NguoiDung
{
    private PDO $db;

    public function __construct()
    {
        $this->db = CoSoDuLieu::ketNoi();
    }

    // Tìm người dùng theo tên đăng nhập
    public function timTheoTenDangNhap(string $username): ?array
    {
        $sql = "SELECT
                    ma_nguoi_dung,
                    ten_dang_nhap,
                    mat_khau,
                    ho_ten,
                    so_dien_thoai,
                    email,
                    vai_tro
                FROM NGUOI_DUNG
                WHERE ten_dang_nhap = :username";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'username' => $username
        ]);

        $user = $stmt->fetch();

        return $user ?: null;
    }

    // Tìm người dùng theo mã
    public function timTheoMa(int $id): ?array
    {
        $sql = "SELECT
                    ma_nguoi_dung,
                    ten_dang_nhap,
                    ho_ten,
                    so_dien_thoai,
                    email,
                    vai_tro
                FROM NGUOI_DUNG
                WHERE ma_nguoi_dung = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        $user = $stmt->fetch();

        return $user ?: null;
    }

    // Kiểm tra tên đăng nhập đã tồn tại
    public function tenDangNhapDaTonTai(string $username): bool
    {
        $sql = "SELECT COUNT(1)
                FROM NGUOI_DUNG
                WHERE ten_dang_nhap = :username";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'username' => $username
        ]);

        return (int)$stmt->fetchColumn() > 0;
    }

    // Tạo tài khoản khách hàng
    public function them(array $data): int
    {
        $sql = "INSERT INTO NGUOI_DUNG
                    (
                        ten_dang_nhap,
                        mat_khau,
                        ho_ten,
                        so_dien_thoai,
                        email,
                        vai_tro
                    )
                VALUES
                    (
                        :username,
                        :password,
                        :fullname,
                        :phone,
                        :email,
                        N'khach_hang'
                    )";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'username' => $data['ten_dang_nhap'],
            'password' => password_hash(
                $data['mat_khau'],
                PASSWORD_DEFAULT
            ),//Mã hoá pass khi tạo
            'fullname' => $data['ho_ten'],
            'phone' => $data['so_dien_thoai'],
            'email' => $data['email'] ?: null
        ]);

        return (int)$this->db->lastInsertId();
    }
}
