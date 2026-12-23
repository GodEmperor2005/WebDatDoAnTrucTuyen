<?php
declare(strict_types=1);

/**
 * Giỏ hàng (GIO_HANG + CHI_TIET_GIO_HANG).
 * Mỗi khách có tối đa MỘT giỏ cho mỗi cửa hàng: thêm món của cửa hàng khác
 * sẽ tự tạo giỏ mới ứng với cửa hàng đó.
 */

final class GioHang extends MoHinh
{
    /**
     * Tìm giỏ hàng của khách tại cửa hàng.
     * Nếu chưa có thì tạo mới.
     */
    public function timHoacTao(int $userId, int $storeId): int
    {
        // Tìm giỏ hàng theo mã khách hàng và mã cửa hàng.
        $row = $this->layMotDong(
            'SELECT ma_gio_hang FROM GIO_HANG WHERE ma_nguoi_dung = ? AND ma_cua_hang = ?',
            [$userId, $storeId]
        );

        // Nếu tìm thấy giỏ hàng thì trả về mã giỏ hàng.
        if ($row !== null) {
            return (int) $row['ma_gio_hang'];
        }

        try {
            // Nếu chưa có giỏ thì thêm mới vào bảng GIO_HANG.
            // Hàm insert trả về mã giỏ hàng vừa tạo.
            return $this->chen(
                'INSERT INTO GIO_HANG (ma_nguoi_dung, ma_cua_hang) VALUES (?, ?)',
                [$userId, $storeId]
            );
        } catch (PDOException $e) {

            // Trường hợp hai request đồng thời tạo giỏ hàng:
            // một request có thể đã tạo giỏ trước request còn lại.
            // Truy vấn lại để lấy giỏ hàng đã được tạo.
            $row = $this->layMotDong(
                'SELECT ma_gio_hang FROM GIO_HANG WHERE ma_nguoi_dung = ? AND ma_cua_hang = ?',
                [$userId, $storeId]
            );

            // Nếu vẫn không tìm thấy giỏ thì ném lại lỗi ban đầu.
            if ($row === null) {
                throw $e;
            }

            // Trả về mã giỏ hàng đã được request khác tạo.
            return (int) $row['ma_gio_hang'];
        }
    }

    /** Các giỏ của khách, kèm cửa hàng và số món. */
    public function theoNguoiDung(int $userId): array
    {
        // Lấy danh sách giỏ hàng của khách.
        return $this->layTatCaDong(
            'SELECT g.ma_gio_hang, g.ma_cua_hang, c.ten_cua_hang, c.phi_giao_hang,
                    (SELECT COUNT(*) FROM CHI_TIET_GIO_HANG x WHERE x.ma_gio_hang = g.ma_gio_hang) AS so_dong
             FROM GIO_HANG g JOIN CUA_HANG c ON c.ma_cua_hang = g.ma_cua_hang
             WHERE g.ma_nguoi_dung = ? ORDER BY g.ma_gio_hang',
            [$userId]
        );
    }

    // Tìm một giỏ hàng cụ thể, đồng thời kiểm tra giỏ thuộc về khách hàng.
    public function timTheoNguoiDung(int $cartId, int $userId): ?array
    {
        return $this->layMotDong(
            // Lấy dữ liệu giỏ hàng và thông tin cửa hàng.
            'SELECT g.*, c.ten_cua_hang, c.phi_giao_hang, c.trang_thai_hoat_dong
             FROM GIO_HANG g JOIN CUA_HANG c ON c.ma_cua_hang = g.ma_cua_hang
             WHERE g.ma_gio_hang = ? AND g.ma_nguoi_dung = ?',
            [$cartId, $userId]
        );
    }

    /** Các dòng trong giỏ kèm thông tin món (giá hiện tại, còn/hết). */
    public function danhSachMuc(int $cartId): array
    {
        // Lấy danh sách món ăn thuộc một giỏ hàng.
        return $this->layTatCaDong(
            'SELECT ci.ma_chi_tiet_gio_hang, ci.ma_mon_an, ci.so_luong,
                    m.ten_mon_an, m.gia_ban, m.duong_dan_anh, m.con_hang, m.so_luong_con
             FROM CHI_TIET_GIO_HANG ci
             JOIN MON_AN m ON m.ma_mon_an = ci.ma_mon_an AND m.ma_cua_hang = ci.ma_cua_hang
             WHERE ci.ma_gio_hang = ? ORDER BY ci.ma_chi_tiet_gio_hang',
            [$cartId]
        );
    }

    // Lấy số lượng hiện có của một món trong giỏ.
    public function soLuongMuc(int $cartId, int $productId): int
    {
        // Truy vấn số lượng theo mã giỏ hàng và mã món ăn.
        $r = $this->layMotDong(
            'SELECT so_luong FROM CHI_TIET_GIO_HANG WHERE ma_gio_hang = ? AND ma_mon_an = ?',
            [$cartId, $productId]
        );

        // Nếu chưa có món trong giỏ thì trả về 0.
        // Nếu có thì trả về số lượng hiện tại.
        return $r === null ? 0 : (int) $r['so_luong'];
    }

    /** Đặt tổng số lượng của một món trong giỏ (thêm mới hoặc cập nhật). */
    public function datMuc(int $cartId, int $storeId, int $productId, int $quantity): void
    {
        // Kiểm tra món đã tồn tại trong giỏ hay chưa.
        if ($this->soLuongMuc($cartId, $productId) > 0) {

            // Nếu đã có thì cập nhật số lượng.
            $this->chay(
                'UPDATE CHI_TIET_GIO_HANG SET so_luong = ? WHERE ma_gio_hang = ? AND ma_mon_an = ?',
                [$quantity, $cartId, $productId]
            );
        } else {

            // Nếu chưa có thì thêm dòng chi tiết giỏ hàng mới.
            $this->chay(
                'INSERT INTO CHI_TIET_GIO_HANG (ma_cua_hang, ma_gio_hang, ma_mon_an, so_luong) VALUES (?, ?, ?, ?)',
                [$storeId, $cartId, $productId, $quantity]
            );
        }
    }

    /** Dòng giỏ hàng thuộc về khách này (kiểm tra quyền sở hữu). */
    public function timMucCuaNguoiDung(int $itemId, int $userId): ?array
    {
        // Tìm chi tiết giỏ hàng theo mã dòng và mã khách hàng.
        return $this->layMotDong(
            'SELECT ci.*, g.ma_nguoi_dung, m.so_luong_con, m.con_hang, m.ten_mon_an
             FROM CHI_TIET_GIO_HANG ci
             JOIN GIO_HANG g ON g.ma_gio_hang = ci.ma_gio_hang
             JOIN MON_AN m ON m.ma_mon_an = ci.ma_mon_an AND m.ma_cua_hang = ci.ma_cua_hang
             WHERE ci.ma_chi_tiet_gio_hang = ? AND g.ma_nguoi_dung = ?',
            [$itemId, $userId]
        );
    }

    // Cập nhật số lượng món trong một dòng chi tiết giỏ hàng.
    public function datSoLuongMuc(int $itemId, int $quantity): void
    {
        // Thay đổi số lượng theo mã chi tiết giỏ hàng.
        $this->chay(
            'UPDATE CHI_TIET_GIO_HANG SET so_luong = ? WHERE ma_chi_tiet_gio_hang = ?',
            [$quantity, $itemId]
        );
    }

    /** Xóa một dòng; giỏ trống thì xóa luôn giỏ. */
    public function xoaMuc(int $itemId, int $cartId): void
    {
        // Xóa món ăn khỏi bảng chi tiết giỏ hàng.
        $this->chay(
            'DELETE FROM CHI_TIET_GIO_HANG WHERE ma_chi_tiet_gio_hang = ?',
            [$itemId]
        );

        // Đếm số dòng món ăn còn lại trong giỏ.
        $left = $this->layMotDong(
            'SELECT COUNT(*) AS n FROM CHI_TIET_GIO_HANG WHERE ma_gio_hang = ?',
            [$cartId]
        );

        // Nếu giỏ không còn món nào thì xóa giỏ hàng.
        if ((int) $left['n'] === 0) {
            $this->chay(
                'DELETE FROM GIO_HANG WHERE ma_gio_hang = ?',
                [$cartId]
            );
        }
    }
}
