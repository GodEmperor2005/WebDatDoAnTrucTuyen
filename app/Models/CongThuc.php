
<?php

class CongThuc
{
    private PDO $db;

    public function __construct()
    {
        $this->db = CoSoDuLieu::ketNoi();
    }

    // Lấy danh sách món ăn của một cửa hàng
    public function layMonAnTheoCuaHang(int $maCuaHang): array
    {
        $sql = "SELECT ma_mon_an, ten_mon_an
                FROM MON_AN
                WHERE ma_cua_hang = :ma_cua_hang
                ORDER BY ten_mon_an";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['ma_cua_hang' => $maCuaHang]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy danh sách nguyên liệu trong công thức của một món
    public function layTheoMonAn(int $maMonAn, int $maCuaHang): array
    {
        $sql = "SELECT
                    CT.ma_cong_thuc,
                    CT.ma_mon_an,
                    CT.ma_nguyen_lieu,
                    CT.so_luong_tieu_hao,
                    NL.ten_nguyen_lieu,
                    NL.don_vi_tinh
                FROM CONG_THUC_MON_AN CT
                INNER JOIN NGUYEN_LIEU NL
                    ON CT.ma_nguyen_lieu = NL.ma_nguyen_lieu
                INNER JOIN MON_AN MA
                    ON CT.ma_mon_an = MA.ma_mon_an
                WHERE CT.ma_mon_an = :ma_mon_an
                  AND MA.ma_cua_hang = :ma_cua_hang
                ORDER BY NL.ten_nguyen_lieu";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'ma_mon_an' => $maMonAn,
            'ma_cua_hang' => $maCuaHang
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy một dòng công thức theo mã (chỉ khi món thuộc cửa hàng $maCuaHang)
    public function layTheoMa(int $maCongThuc, int $maCuaHang): array|false
    {
        $sql = "SELECT
                    CT.ma_cong_thuc,
                    CT.ma_mon_an,
                    CT.ma_nguyen_lieu,
                    CT.so_luong_tieu_hao,
                    MA.ten_mon_an,
                    NL.ten_nguyen_lieu,
                    NL.don_vi_tinh
                FROM CONG_THUC_MON_AN CT
                INNER JOIN NGUYEN_LIEU NL
                    ON CT.ma_nguyen_lieu = NL.ma_nguyen_lieu
                INNER JOIN MON_AN MA
                    ON CT.ma_mon_an = MA.ma_mon_an
                WHERE CT.ma_cong_thuc = :ma_cong_thuc
                  AND MA.ma_cua_hang = :ma_cua_hang";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'ma_cong_thuc' => $maCongThuc,
            'ma_cua_hang' => $maCuaHang
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Lấy nguyên liệu chưa được thêm vào công thức
    public function layNguyenLieuChuaCo(int $maMonAn, int $maCuaHang): array
    {
        $sql = "SELECT NL.ma_nguyen_lieu,
                    NL.ten_nguyen_lieu,
                    NL.don_vi_tinh
                FROM NGUYEN_LIEU NL
                WHERE NOT EXISTS (
                    SELECT 1
                    FROM CONG_THUC_MON_AN CT
                    WHERE CT.ma_nguyen_lieu = NL.ma_nguyen_lieu
                    AND CT.ma_mon_an = :ma_mon_an_1
                )
                AND EXISTS (
                    SELECT 1
                    FROM MON_AN MA
                    WHERE MA.ma_mon_an = :ma_mon_an_2
                    AND MA.ma_cua_hang = :ma_cua_hang
                )
                ORDER BY NL.ten_nguyen_lieu";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'ma_mon_an_1' => $maMonAn,
            'ma_mon_an_2' => $maMonAn,
            'ma_cua_hang' => $maCuaHang
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Thêm nguyên liệu vào công thức
    public function them(
        int $maMonAn,
        int $maNguyenLieu,
        float $soLuong,
        int $maCuaHang
    ): bool {
        $sql = "INSERT INTO CONG_THUC_MON_AN
                    (ma_mon_an, ma_nguyen_lieu, so_luong_tieu_hao)
                SELECT
                    MA.ma_mon_an,
                    NL.ma_nguyen_lieu,
                    :so_luong
                FROM MON_AN MA
                CROSS JOIN NGUYEN_LIEU NL
                WHERE MA.ma_mon_an = :ma_mon_an
                  AND MA.ma_cua_hang = :ma_cua_hang
                  AND NL.ma_nguyen_lieu = :ma_nguyen_lieu
                  AND NOT EXISTS (
                      SELECT 1
                      FROM CONG_THUC_MON_AN CT
                      WHERE CT.ma_mon_an = MA.ma_mon_an
                        AND CT.ma_nguyen_lieu = NL.ma_nguyen_lieu
                  )";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'so_luong' => $soLuong,
            'ma_mon_an' => $maMonAn,
            'ma_cua_hang' => $maCuaHang,
            'ma_nguyen_lieu' => $maNguyenLieu
        ]);

        return $stmt->rowCount() > 0;
    }

    // Cập nhật số lượng tiêu hao
    public function capNhat(
        int $maCongThuc,
        float $soLuong,
        int $maCuaHang
    ): bool {
        $sql = "UPDATE CT
                SET CT.so_luong_tieu_hao = :so_luong
                FROM CONG_THUC_MON_AN CT
                INNER JOIN MON_AN MA
                    ON CT.ma_mon_an = MA.ma_mon_an
                WHERE CT.ma_cong_thuc = :ma_cong_thuc
                  AND MA.ma_cua_hang = :ma_cua_hang";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'so_luong' => $soLuong,
            'ma_cong_thuc' => $maCongThuc,
            'ma_cua_hang' => $maCuaHang
        ]);

        return $stmt->rowCount() > 0;
    }

    // Xóa nguyên liệu khỏi công thức
    public function xoa(int $maCongThuc, int $maCuaHang): bool
    {
        $sql = "DELETE FROM CT
                FROM CONG_THUC_MON_AN CT
                INNER JOIN MON_AN MA
                    ON CT.ma_mon_an = MA.ma_mon_an
                WHERE CT.ma_cong_thuc = :ma_cong_thuc
                  AND MA.ma_cua_hang = :ma_cua_hang";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'ma_cong_thuc' => $maCongThuc,
            'ma_cua_hang' => $maCuaHang
        ]);

        return $stmt->rowCount() > 0;
    }
}
