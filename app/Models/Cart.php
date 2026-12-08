<?php
declare(strict_types=1);

/**
 * Giỏ hàng (GIO_HANG + CHI_TIET_GIO_HANG).
 * Mỗi khách có tối đa MỘT giỏ cho mỗi cửa hàng: thêm món của cửa hàng khác
 * sẽ tự tạo giỏ mới ứng với cửa hàng đó.
 */
final class Cart extends Model
{
    public function findOrCreate(int $userId, int $storeId): int
    {
        $row = $this->one('SELECT ma_gio_hang FROM GIO_HANG WHERE ma_nguoi_dung = ? AND ma_cua_hang = ?', [$userId, $storeId]);
        if ($row !== null) {
            return (int) $row['ma_gio_hang'];
        }
        try {
            return $this->insert('INSERT INTO GIO_HANG (ma_nguoi_dung, ma_cua_hang) VALUES (?, ?)', [$userId, $storeId]);
        } catch (PDOException $e) {
            // Hai request cùng tạo giỏ: lấy giỏ vừa được tạo bởi request kia
            $row = $this->one('SELECT ma_gio_hang FROM GIO_HANG WHERE ma_nguoi_dung = ? AND ma_cua_hang = ?', [$userId, $storeId]);
            if ($row === null) {
                throw $e;
            }
            return (int) $row['ma_gio_hang'];
        }
    }

    /** Các giỏ của khách, kèm cửa hàng và số món. */
    public function forUser(int $userId): array
    {
        return $this->all(
            'SELECT g.ma_gio_hang, g.ma_cua_hang, c.ten_cua_hang, c.phi_giao_hang,
                    (SELECT COUNT(*) FROM CHI_TIET_GIO_HANG x WHERE x.ma_gio_hang = g.ma_gio_hang) AS so_dong
             FROM GIO_HANG g JOIN CUA_HANG c ON c.ma_cua_hang = g.ma_cua_hang
             WHERE g.ma_nguoi_dung = ? ORDER BY g.ma_gio_hang',
            [$userId]
        );
    }

    public function findForUser(int $cartId, int $userId): ?array
    {
        return $this->one(
            'SELECT g.*, c.ten_cua_hang, c.phi_giao_hang, c.trang_thai_hoat_dong
             FROM GIO_HANG g JOIN CUA_HANG c ON c.ma_cua_hang = g.ma_cua_hang
             WHERE g.ma_gio_hang = ? AND g.ma_nguoi_dung = ?',
            [$cartId, $userId]
        );
    }

    /** Các dòng trong giỏ kèm thông tin món (giá hiện tại, còn/hết). */
    public function items(int $cartId): array
    {
        return $this->all(
            'SELECT ci.ma_chi_tiet_gio_hang, ci.ma_mon_an, ci.so_luong,
                    m.ten_mon_an, m.gia_ban, m.duong_dan_anh, m.con_hang, m.so_luong_con
             FROM CHI_TIET_GIO_HANG ci
             JOIN MON_AN m ON m.ma_mon_an = ci.ma_mon_an AND m.ma_cua_hang = ci.ma_cua_hang
             WHERE ci.ma_gio_hang = ? ORDER BY ci.ma_chi_tiet_gio_hang',
            [$cartId]
        );
    }

    public function itemQty(int $cartId, int $productId): int
    {
        $r = $this->one('SELECT so_luong FROM CHI_TIET_GIO_HANG WHERE ma_gio_hang = ? AND ma_mon_an = ?', [$cartId, $productId]);
        return $r === null ? 0 : (int) $r['so_luong'];
    }

    /** Đặt tổng số lượng của một món trong giỏ (thêm mới hoặc cập nhật). */
    public function setItem(int $cartId, int $storeId, int $productId, int $quantity): void
    {
        if ($this->itemQty($cartId, $productId) > 0) {
            $this->run('UPDATE CHI_TIET_GIO_HANG SET so_luong = ? WHERE ma_gio_hang = ? AND ma_mon_an = ?', [$quantity, $cartId, $productId]);
        } else {
            $this->run(
                'INSERT INTO CHI_TIET_GIO_HANG (ma_cua_hang, ma_gio_hang, ma_mon_an, so_luong) VALUES (?, ?, ?, ?)',
                [$storeId, $cartId, $productId, $quantity]
            );
        }
    }

    /** Dòng giỏ hàng thuộc về khách này (kiểm tra quyền sở hữu). */
    public function findItemForUser(int $itemId, int $userId): ?array
    {
        return $this->one(
            'SELECT ci.*, g.ma_nguoi_dung, m.so_luong_con, m.con_hang, m.ten_mon_an
             FROM CHI_TIET_GIO_HANG ci
             JOIN GIO_HANG g ON g.ma_gio_hang = ci.ma_gio_hang
             JOIN MON_AN m ON m.ma_mon_an = ci.ma_mon_an AND m.ma_cua_hang = ci.ma_cua_hang
             WHERE ci.ma_chi_tiet_gio_hang = ? AND g.ma_nguoi_dung = ?',
            [$itemId, $userId]
        );
    }

    public function setItemQuantity(int $itemId, int $quantity): void
    {
        $this->run('UPDATE CHI_TIET_GIO_HANG SET so_luong = ? WHERE ma_chi_tiet_gio_hang = ?', [$quantity, $itemId]);
    }

    /** Xóa một dòng; giỏ trống thì xóa luôn giỏ. */
    public function removeItem(int $itemId, int $cartId): void
    {
        $this->run('DELETE FROM CHI_TIET_GIO_HANG WHERE ma_chi_tiet_gio_hang = ?', [$itemId]);
        $left = $this->one('SELECT COUNT(*) AS n FROM CHI_TIET_GIO_HANG WHERE ma_gio_hang = ?', [$cartId]);
        if ((int) $left['n'] === 0) {
            $this->run('DELETE FROM GIO_HANG WHERE ma_gio_hang = ?', [$cartId]);
        }
    }
}
