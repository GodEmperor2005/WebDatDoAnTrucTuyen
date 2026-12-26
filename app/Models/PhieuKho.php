<?php
declare(strict_types=1);

/**
 * Phiếu nhập (có giá nhập, thuộc một cửa hàng) và phiếu xuất (gắn với đơn hàng hoặc xuất thủ công).
 * Không có bảng tồn kho: tồn được tính từ tổng nhập - tổng xuất (xem NguyenLieuKho::kemTonKho).
 */
final class PhieuKho extends Model
{
    /**
     * Nhập kho. $lines: [['ma_nguyen_lieu' => int, 'so_luong' => float, 'don_gia' => int], ...]
     * @return int mã phiếu nhập
     */
    public function taoNhapKho(int $storeId, int $userId, ?string $supplier, ?string $note, array $lines): int
    {
        if ($lines === []) {
            throw new DomainException('Phiếu chưa có nguyên liệu nào.');
        }
        $seen = [];
        foreach ($lines as $l) {
            $id = (int) ($l['ma_nguyen_lieu'] ?? 0);
            if ($id <= 0) {
                throw new DomainException('Nguyên liệu không hợp lệ.');
            }
            if (isset($seen[$id])) {
                throw new DomainException('Một nguyên liệu không được xuất hiện hai lần trong cùng phiếu.');
            }
            $seen[$id] = true;
            if (!($l['so_luong'] > 0)) {
                throw new DomainException('Số lượng phải lớn hơn 0.');
            }
            if (!($l['don_gia'] >= 0)) {
                throw new DomainException('Đơn giá nhập không hợp lệ.');
            }
        }

        return (int) $this->transaction(function () use ($storeId, $userId, $supplier, $note, $lines): int {
            $ingredients = new NguyenLieuKho();
            $total = 0;
            foreach ($lines as $l) {
                if ($ingredients->tim((int) $l['ma_nguyen_lieu']) === null) {
                    throw new DomainException('Nguyên liệu không tồn tại trong danh mục.');
                }
                $total += (int) round($l['so_luong'] * $l['don_gia']);
            }

            $id = $this->insert(
                'INSERT INTO PHIEU_NHAP (ma_cua_hang, ma_nguoi_tao, nha_cung_cap, tong_tien, ghi_chu) VALUES (?, ?, ?, ?, ?)',
                [$storeId, $userId, $supplier, $total, $note]
            );
            foreach ($lines as $l) {
                $this->run(
                    'INSERT INTO CHI_TIET_PHIEU_NHAP (ma_phieu_nhap, ma_nguyen_lieu, so_luong_nhap, don_gia_nhap) VALUES (?, ?, ?, ?)',
                    [$id, $l['ma_nguyen_lieu'], $l['so_luong'], $l['don_gia']]
                );
            }
            // Nhập thêm hàng thì món đang "hết" được bán lại
            (new MonAn())->dongBoTinhTrangTheoChiNhanh($storeId);
            return $id;
        });
    }

    /**
     * Xuất nguyên liệu cho một đơn hàng theo công thức món (CONG_THUC_MON_AN x số lượng).
     * Gọi khi cửa hàng xác nhận đơn. Không đủ tồn -> ném DomainException (đơn không được xác nhận).
     * Món chưa có công thức thì không tiêu hao nguyên liệu. Gọi lại cho cùng đơn không xuất thêm.
     * @return int|null mã phiếu xuất, null nếu không có gì để xuất
     */
    public function xuatKhoChoDon(int $orderId, int $storeId): ?int
    {
        if ($this->one('SELECT 1 AS x FROM PHIEU_XUAT WHERE ma_don_hang = ?', [$orderId]) !== null) {
            return null;
        }
        $need = $this->all(
            'SELECT k.ma_nguyen_lieu, n.ten_nguyen_lieu, n.don_vi_tinh,
                    SUM(ct.so_luong * k.so_luong_tieu_hao) AS can_dung
             FROM CHI_TIET_DON_HANG ct
             JOIN CONG_THUC_MON_AN k ON k.ma_mon_an = ct.ma_mon_an
             JOIN NGUYEN_LIEU n ON n.ma_nguyen_lieu = k.ma_nguyen_lieu
             WHERE ct.ma_don_hang = ?
             GROUP BY k.ma_nguyen_lieu, n.ten_nguyen_lieu, n.don_vi_tinh',
            [$orderId]
        );

        $ingredients = new NguyenLieuKho();
        $lines = [];
        foreach ($need as $n) {
            $qty = round((float) $n['can_dung'], 2);
            if ($qty <= 0) {
                continue;
            }
            $stock = $ingredients->tonKhoCua($storeId, (int) $n['ma_nguyen_lieu']);
            if ($stock + 0.000001 < $qty) {
                throw new DomainException(sprintf(
                    'Không đủ nguyên liệu "%s": cần %s %s, còn %s. Hãy nhập kho thêm hoặc từ chối đơn.',
                    $n['ten_nguyen_lieu'], $qty, $n['don_vi_tinh'], $stock
                ));
            }
            $lines[] = [(int) $n['ma_nguyen_lieu'], $qty];
        }
        if ($lines === []) {
            return null;
        }

        $id = $this->insert(
            'INSERT INTO PHIEU_XUAT (ma_cua_hang, ma_don_hang, loai_xuat, ghi_chu) VALUES (?, ?, ?, ?)',
            [$storeId, $orderId, 'tu_dong', 'Tự động xuất khi xác nhận đơn']
        );
        foreach ($lines as [$ingredientId, $qty]) {
            $this->run(
                'INSERT INTO CHI_TIET_PHIEU_XUAT (ma_phieu_xuat, ma_nguyen_lieu, so_luong_xuat) VALUES (?, ?, ?)',
                [$id, $ingredientId, $qty]
            );
        }
        return $id;
    }

    /** Hoàn lại nguyên liệu của một đơn (khi đơn bị hủy sau khi đã xác nhận): xóa phiếu xuất của đơn. */
    public function hoanKhoChoDon(int $orderId): void
    {
        $this->run('DELETE FROM CHI_TIET_PHIEU_XUAT WHERE ma_phieu_xuat IN (SELECT ma_phieu_xuat FROM PHIEU_XUAT WHERE ma_don_hang = ?)', [$orderId]);
        $this->run('DELETE FROM PHIEU_XUAT WHERE ma_don_hang = ?', [$orderId]);
    }

    public function danhSachPhieuNhap(int $storeId, int $limit = 20): array
    {
        $rows = $this->all(
            'SELECT p.*, u.ho_ten AS nguoi_tao
             FROM PHIEU_NHAP p LEFT JOIN NGUOI_DUNG u ON u.ma_nguoi_dung = p.ma_nguoi_tao
             WHERE p.ma_cua_hang = ? ORDER BY p.ma_phieu_nhap DESC',
            [$storeId]
        );
        return array_slice($rows, 0, $limit);
    }

    /** Một phiếu nhập của cửa hàng (null nếu không có hoặc thuộc cửa hàng khác). */
    public function timPhieuNhap(int $importId, int $storeId): ?array
    {
        return $this->one(
            'SELECT p.*, u.ho_ten AS nguoi_tao
             FROM PHIEU_NHAP p LEFT JOIN NGUOI_DUNG u ON u.ma_nguoi_dung = p.ma_nguoi_tao
             WHERE p.ma_phieu_nhap = ? AND p.ma_cua_hang = ?',
            [$importId, $storeId]
        );
    }

    public function dongPhieuNhap(int $importId, int $storeId): array
    {
        return $this->all(
            'SELECT ct.so_luong_nhap, ct.don_gia_nhap, n.ten_nguyen_lieu, n.don_vi_tinh
             FROM CHI_TIET_PHIEU_NHAP ct
             JOIN PHIEU_NHAP p ON p.ma_phieu_nhap = ct.ma_phieu_nhap
             JOIN NGUYEN_LIEU n ON n.ma_nguyen_lieu = ct.ma_nguyen_lieu
             WHERE ct.ma_phieu_nhap = ? AND p.ma_cua_hang = ?',
            [$importId, $storeId]
        );
    }

    /** Các phiếu xuất của cửa hàng (gồm cả phiếu xuất tự động theo đơn và phiếu xuất thủ công). */
    public function danhSachPhieuXuat(int $storeId, int $limit = 20): array
    {
        $rows = $this->all(
            'SELECT x.ma_phieu_xuat, x.ma_don_hang, x.loai_xuat, x.ngay_xuat, x.ghi_chu,
                    (SELECT COUNT(*) FROM CHI_TIET_PHIEU_XUAT c WHERE c.ma_phieu_xuat = x.ma_phieu_xuat) AS so_dong
             FROM PHIEU_XUAT x
             LEFT JOIN DON_HANG d ON d.ma_don_hang = x.ma_don_hang
             WHERE COALESCE(x.ma_cua_hang, d.ma_cua_hang) = ?
             ORDER BY x.ma_phieu_xuat DESC',
            [$storeId]
        );
        return array_slice($rows, 0, $limit);
    }

    /** Một phiếu xuất của cửa hàng (gồm cả phiếu xuất tự động theo đơn và phiếu xuất thủ công). */
    public function timPhieuXuat(int $exportId, int $storeId): ?array
    {
        return $this->one(
            'SELECT x.ma_phieu_xuat, x.ma_don_hang, x.loai_xuat, x.ngay_xuat, x.ghi_chu
             FROM PHIEU_XUAT x
             LEFT JOIN DON_HANG d ON d.ma_don_hang = x.ma_don_hang
             WHERE x.ma_phieu_xuat = ? AND COALESCE(x.ma_cua_hang, d.ma_cua_hang) = ?',
            [$exportId, $storeId]
        );
    }

    /** Chi tiết nguyên liệu của một phiếu xuất thuộc cửa hàng. */
    public function dongPhieuXuat(int $exportId, int $storeId): array
    {
        return $this->all(
            'SELECT cx.so_luong_xuat, n.ten_nguyen_lieu, n.don_vi_tinh
             FROM CHI_TIET_PHIEU_XUAT cx
             JOIN PHIEU_XUAT x ON x.ma_phieu_xuat = cx.ma_phieu_xuat
             LEFT JOIN DON_HANG d ON d.ma_don_hang = x.ma_don_hang
             JOIN NGUYEN_LIEU n ON n.ma_nguyen_lieu = cx.ma_nguyen_lieu
             WHERE cx.ma_phieu_xuat = ? AND COALESCE(x.ma_cua_hang, d.ma_cua_hang) = ?',
            [$exportId, $storeId]
        );
    }

    /** Hàm tạo phiếu xuất thủ công. */
    public function taoXuatKhoThuCong(int $storeId, string $loaiXuat, ?string $note, array $lines): int
    {
        if ($lines === []) {
            throw new DomainException('Phiếu xuất chưa có nguyên liệu nào.');
        }
        $allowed = ['het_han', 'hu_hong', 'bo_di', 'thu_cong'];
        if (!in_array($loaiXuat, $allowed, true)) {
            throw new DomainException('Loại xuất không hợp lệ.');
        }

        return (int) $this->transaction(function () use ($storeId, $loaiXuat, $note, $lines): int {
            $ingredients = new NguyenLieuKho();
            $seen = [];
            foreach ($lines as $l) {
                $id = (int)($l['ma_nguyen_lieu'] ?? 0);
                $qty = (float)($l['so_luong'] ?? 0);
                if ($id <= 0 || $qty <= 0) {
                    throw new DomainException('Nguyên liệu hoặc số lượng không hợp lệ.');
                }
                if (isset($seen[$id])) {
                    throw new DomainException('Một nguyên liệu không được xuất hiện hai lần trong cùng phiếu.');
                }
                $seen[$id] = true;
                $stock = $ingredients->tonKhoCua($storeId, $id);
                if ($stock + 0.000001 < $qty) {
                    throw new DomainException('Không đủ tồn kho để xuất (còn ' . $stock . ').');
                }
            }

            $exportId = $this->insert(
                'INSERT INTO PHIEU_XUAT (ma_cua_hang, ma_don_hang, loai_xuat, ghi_chu) VALUES (?, NULL, ?, ?)',
                [$storeId, $loaiXuat, $note]
            );
            foreach ($lines as $l) {
                $this->run(
                    'INSERT INTO CHI_TIET_PHIEU_XUAT (ma_phieu_xuat, ma_nguyen_lieu, so_luong_xuat) VALUES (?, ?, ?)',
                    [$exportId, (int)$l['ma_nguyen_lieu'], (float)$l['so_luong']]
                );
            }

            (new MonAn())->dongBoTinhTrangTheoChiNhanh($storeId);
            return $exportId;
        });
    }
}