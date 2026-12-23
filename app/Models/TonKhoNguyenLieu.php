<?php

class TonKhoNguyenLieu extends Model
{
    /**
     * Lấy danh sách nguyên liệu kèm tổng nhập, tổng xuất và tồn kho của một chi nhánh.
     * Công thức: tồn kho = tổng nhập - tổng xuất
     * (Hỗ trợ cả phiếu xuất tự động gắn đơn hàng và phiếu xuất thủ công không gắn đơn hàng)
     */
    public function withStock(int $storeId): array
    {
        $sql = "
            SELECT
                n.ma_nguyen_lieu,
                n.ten_nguyen_lieu,
                n.don_vi_tinh,
                n.mo_ta,
                COALESCE(i.tong_nhap, 0) AS tong_nhap,
                COALESCE(o.tong_xuat, 0) AS tong_xuat,
                COALESCE(i.tong_nhap, 0) - COALESCE(o.tong_xuat, 0) AS so_luong_ton
            FROM NGUYEN_LIEU n
            LEFT JOIN (
                SELECT cn.ma_nguyen_lieu, SUM(cn.so_luong_nhap) AS tong_nhap
                FROM CHI_TIET_PHIEU_NHAP cn
                JOIN PHIEU_NHAP p ON p.ma_phieu_nhap = cn.ma_phieu_nhap
                WHERE p.ma_cua_hang = ?
                GROUP BY cn.ma_nguyen_lieu
            ) i ON i.ma_nguyen_lieu = n.ma_nguyen_lieu
            LEFT JOIN (
                SELECT cx.ma_nguyen_lieu, SUM(cx.so_luong_xuat) AS tong_xuat
                FROM CHI_TIET_PHIEU_XUAT cx
                JOIN PHIEU_XUAT x ON x.ma_phieu_xuat = cx.ma_phieu_xuat
                LEFT JOIN DON_HANG d ON d.ma_don_hang = x.ma_don_hang
                WHERE COALESCE(x.ma_cua_hang, d.ma_cua_hang) = ?
                GROUP BY cx.ma_nguyen_lieu
            ) o ON o.ma_nguyen_lieu = n.ma_nguyen_lieu
            ORDER BY n.ten_nguyen_lieu ASC
        ";

        return $this->all($sql, [$storeId, $storeId]);
    }

    /**
     * Lấy số lượng tồn kho hiện tại của 1 nguyên liệu tại 1 chi nhánh.
     */
    public function stockOf(int $storeId, int $ingredientId): float
    {
        $in = $this->one(
            'SELECT COALESCE(SUM(cn.so_luong_nhap), 0) AS n
             FROM CHI_TIET_PHIEU_NHAP cn
             JOIN PHIEU_NHAP p ON p.ma_phieu_nhap = cn.ma_phieu_nhap
             WHERE p.ma_cua_hang = ? AND cn.ma_nguyen_lieu = ?',
            [$storeId, $ingredientId]
        );

        $out = $this->one(
            'SELECT COALESCE(SUM(cx.so_luong_xuat), 0) AS n
             FROM CHI_TIET_PHIEU_XUAT cx
             JOIN PHIEU_XUAT x ON x.ma_phieu_xuat = cx.ma_phieu_xuat
             LEFT JOIN DON_HANG d ON d.ma_don_hang = x.ma_don_hang
             WHERE COALESCE(x.ma_cua_hang, d.ma_cua_hang) = ? AND cx.ma_nguyen_lieu = ?',
            [$storeId, $ingredientId]
        );

        return (float)($in['n'] ?? 0) - (float)($out['n'] ?? 0);
    }
}