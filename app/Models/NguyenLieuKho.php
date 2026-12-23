<?php

declare(strict_types=1);

/**
 * Nguyên liệu là danh mục DÙNG CHUNG (không thuộc cửa hàng nào).
 * Tồn kho của một cửa hàng được TÍNH, không lưu:
 *   tồn = tổng nhập (phiếu nhập của cửa hàng) - tổng xuất (phiếu xuất của các đơn hàng thuộc cửa hàng).
 */
final class NguyenLieuKho extends MoHinh
{
    /** Toàn bộ nguyên liệu kèm tổng nhập, tổng xuất và tồn của MỘT cửa hàng. */
    public function kemTonKho(int $storeId): array
    {
        return $this->layTatCaDong(
            'SELECT n.ma_nguyen_lieu, n.ten_nguyen_lieu, n.don_vi_tinh, n.mo_ta,
                    COALESCE(i.tong_nhap, 0) AS tong_nhap,
                    COALESCE(o.tong_xuat, 0) AS tong_xuat,
                    COALESCE(i.tong_nhap, 0) - COALESCE(o.tong_xuat, 0) AS so_luong_ton
             FROM NGUYEN_LIEU n
             LEFT JOIN (
                 SELECT ct.ma_nguyen_lieu, SUM(ct.so_luong_nhap) AS tong_nhap
                 FROM CHI_TIET_PHIEU_NHAP ct
                 JOIN PHIEU_NHAP p ON p.ma_phieu_nhap = ct.ma_phieu_nhap
                 WHERE p.ma_cua_hang = ?
                 GROUP BY ct.ma_nguyen_lieu
             ) i ON i.ma_nguyen_lieu = n.ma_nguyen_lieu
             LEFT JOIN (
            SELECT cx.ma_nguyen_lieu, SUM(cx.so_luong_xuat) AS tong_xuat
            FROM CHI_TIET_PHIEU_XUAT cx
            JOIN PHIEU_XUAT x ON x.ma_phieu_xuat = cx.ma_phieu_xuat
            LEFT JOIN DON_HANG d ON d.ma_don_hang = x.ma_don_hang
            WHERE COALESCE(x.ma_cua_hang, d.ma_cua_hang) = ?
            GROUP BY cx.ma_nguyen_lieu
) o ON o.ma_nguyen_lieu = n.ma_nguyen_lieu
             ORDER BY n.ten_nguyen_lieu',
            [$storeId, $storeId]
        );
    }

    /** Tồn hiện tại của một nguyên liệu tại một cửa hàng. */
    public function tonKhoCua(int $storeId, int $ingredientId): float
    {
        $in = $this->layMotDong(
            'SELECT COALESCE(SUM(ct.so_luong_nhap), 0) AS n
             FROM CHI_TIET_PHIEU_NHAP ct JOIN PHIEU_NHAP p ON p.ma_phieu_nhap = ct.ma_phieu_nhap
             WHERE p.ma_cua_hang = ? AND ct.ma_nguyen_lieu = ?',
            [$storeId, $ingredientId]
        );
        $out = $this->layMotDong(
    'SELECT COALESCE(SUM(cx.so_luong_xuat), 0) AS n
     FROM CHI_TIET_PHIEU_XUAT cx
     JOIN PHIEU_XUAT x ON x.ma_phieu_xuat = cx.ma_phieu_xuat
     LEFT JOIN DON_HANG d ON d.ma_don_hang = x.ma_don_hang
     WHERE COALESCE(x.ma_cua_hang, d.ma_cua_hang) = ? AND cx.ma_nguyen_lieu = ?',
    [$storeId, $ingredientId]
);
        return round((float) $in['n'] - (float) $out['n'], 2);
    }

    public function tim(int $id): ?array
    {
        return $this->layMotDong('SELECT * FROM NGUYEN_LIEU WHERE ma_nguyen_lieu = ?', [$id]);
    }

    /** Thêm nguyên liệu vào danh mục chung (tên không được trùng). */
    public function them(string $name, string $unit, ?string $description): int
    {
        if ($this->layMotDong('SELECT 1 AS x FROM NGUYEN_LIEU WHERE ten_nguyen_lieu = ?', [$name]) !== null) {
            throw new DomainException('Nguyên liệu "' . $name . '" đã có trong danh mục.');
        }
        return $this->chen(
            'INSERT INTO NGUYEN_LIEU (ten_nguyen_lieu, don_vi_tinh, mo_ta) VALUES (?, ?, ?)',
            [$name, $unit, $description]
        );
    }
}
