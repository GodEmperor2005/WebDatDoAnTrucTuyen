<?php
declare(strict_types=1);

/**
 * Đơn hàng (DON_HANG, CHI_TIET_DON_HANG). Chỉ lưu trạng thái HIỆN TẠI, không có lịch sử.
 * Các lỗi nghiệp vụ được ném dưới dạng DomainException (controller hiển thị cho người dùng).
 */
final class DonHang extends MoHinh
{
    public const LABELS = [
        'cho_xac_nhan'  => 'Chờ xác nhận',
        'dang_chuan_bi' => 'Đang chuẩn bị',
        'san_sang_giao' => 'Sẵn sàng giao',
        'hoan_thanh'    => 'Đã hoàn thành',
        'da_huy'        => 'Đã hủy',
        'bi_tu_choi'    => 'Bị từ chối',
    ];

    /** Cửa hàng chỉ được chuyển trạng thái theo đúng thứ tự (từ chối xử lý riêng bằng reject()). */
    public const NEXT = [
        'cho_xac_nhan'  => ['dang_chuan_bi'],
        'dang_chuan_bi' => ['san_sang_giao'],
        'san_sang_giao' => ['hoan_thanh'],
    ];

    /** Khách chỉ được hủy khi đơn chưa giao (chưa sẵn sàng giao). */
    public const CUSTOMER_CANCELLABLE = ['cho_xac_nhan', 'dang_chuan_bi'];

    public static function nhan(string $status): string
    {
        return self::LABELS[$status] ?? $status;
    }

    /* ------------------------------------------------------------------ */
    /* Đặt hàng                                                            */
    /* ------------------------------------------------------------------ */

    /**
     * Tạo đơn từ giỏ hàng trong một transaction:
     * kiểm tra món, kiểm tra tồn nguyên liệu theo công thức, trừ số lượng còn, ghi đơn giá tại thời điểm đặt, xóa giỏ.
     * $d: ten_nguoi_nhan, so_dien_thoai_nhan, dia_chi_giao_hang, ghi_chu|null, phuong_thuc_thanh_toan
     */
    public function taoTuGioHang(int $userId, int $cartId, array $d): int
    {
        return (int) $this->giaoDich(function () use ($userId, $cartId, $d): int {
            $cart = $this->layMotDong(
                'SELECT g.ma_gio_hang, g.ma_cua_hang, c.ten_cua_hang, c.phi_giao_hang, c.trang_thai_hoat_dong
                 FROM GIO_HANG g JOIN CUA_HANG c ON c.ma_cua_hang = g.ma_cua_hang
                 WHERE g.ma_gio_hang = ? AND g.ma_nguoi_dung = ?',
                [$cartId, $userId]
            );
            if ($cart === null) {
                throw new DomainException('Giỏ hàng không tồn tại.');
            }
            if ((int) $cart['trang_thai_hoat_dong'] !== 1) {
                throw new DomainException('Cửa hàng hiện đã ngừng hoạt động.');
            }
            $storeId = (int) $cart['ma_cua_hang'];

            $lock = CoSoDuLieu::khoaDong();
            $items = $this->layTatCaDong(
                "SELECT ci.ma_mon_an, ci.so_luong, m.ten_mon_an, m.gia_ban, m.con_hang, m.so_luong_con
                 FROM CHI_TIET_GIO_HANG ci
                 JOIN MON_AN m{$lock} ON m.ma_mon_an = ci.ma_mon_an AND m.ma_cua_hang = ci.ma_cua_hang
                 WHERE ci.ma_gio_hang = ?",
                [$cartId]
            );
            if ($items === []) {
                throw new DomainException('Giỏ hàng đang trống.');
            }

            $subtotal = 0;
            foreach ($items as $it) {
                $qty = (int) $it['so_luong'];
                if (!MonAn::conBan($it)) {
                    throw new DomainException('Món "' . $it['ten_mon_an'] . '" hiện đã hết.');
                }
                if ($it['so_luong_con'] !== null && $qty > (int) $it['so_luong_con']) {
                    throw new DomainException('Món "' . $it['ten_mon_an'] . '" chỉ còn ' . (int) $it['so_luong_con'] . ' phần.');
                }
                $subtotal += $qty * (int) round((float) $it['gia_ban']);
            }

            // Kiểm tra tổng nguyên liệu cần dùng cho cả giỏ hàng so với tồn kho hiện tại
            $ingredientModel = new NguyenLieuKho();
            $need = [];
            foreach ($items as $it) {
                $recipes = $this->layTatCaDong(
                    'SELECT ma_nguyen_lieu, so_luong_tieu_hao FROM CONG_THUC_MON_AN WHERE ma_mon_an = ?',
                    [$it['ma_mon_an']]
                );
                foreach ($recipes as $r) {
                    $nid = (int) $r['ma_nguyen_lieu'];
                    $need[$nid] = ($need[$nid] ?? 0.0) + ((int) $it['so_luong'] * (float) $r['so_luong_tieu_hao']);
                }
            }
            foreach ($need as $nid => $qtyNeeded) {
                $stock = $ingredientModel->tonKhoCua($storeId, $nid);
                if ($stock + 0.000001 < $qtyNeeded) {
                    throw new DomainException('Nguyên liệu trong kho hiện không đủ để đáp ứng đơn hàng.');
                }
            }

            $fee = (int) round((float) $cart['phi_giao_hang']);
            $method = $d['phuong_thuc_thanh_toan'];
            $orderId = $this->chen(
                'INSERT INTO DON_HANG (ma_nguoi_dung, ma_cua_hang, ten_nguoi_nhan, so_dien_thoai_nhan, dia_chi_giao_hang,
                                       ghi_chu, phi_giao_hang, tong_tien, trang_thai_don,
                                       phuong_thuc_thanh_toan, trang_thai_thanh_toan)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$userId, $storeId, $d['ten_nguoi_nhan'], $d['so_dien_thoai_nhan'], $d['dia_chi_giao_hang'],
                 $d['ghi_chu'], $fee, $subtotal + $fee, 'cho_xac_nhan',
                 $method, $method === 'internet_banking' ? 'doi_thanh_toan' : 'chua_thanh_toan']
            );

            foreach ($items as $it) {
                $this->chay(
                    'INSERT INTO CHI_TIET_DON_HANG (ma_cua_hang, ma_don_hang, ma_mon_an, so_luong, don_gia) VALUES (?, ?, ?, ?, ?)',
                    [$storeId, $orderId, $it['ma_mon_an'], $it['so_luong'], (int) round((float) $it['gia_ban'])]
                );
                if ($it['so_luong_con'] !== null) {
                    $this->chay(
                        'UPDATE MON_AN SET so_luong_con = so_luong_con - ? WHERE ma_mon_an = ? AND ma_cua_hang = ?',
                        [$it['so_luong'], $it['ma_mon_an'], $storeId]
                    );
                }
            }

            $this->chay('DELETE FROM CHI_TIET_GIO_HANG WHERE ma_gio_hang = ?', [$cartId]);
            $this->chay('DELETE FROM GIO_HANG WHERE ma_gio_hang = ?', [$cartId]);
            return $orderId;
        });
    }

    /* ------------------------------------------------------------------ */
    /* Truy vấn                                                            */
    /* ------------------------------------------------------------------ */

    public function theoNguoiDung(int $userId): array
    {
        return $this->layTatCaDong(
            'SELECT d.*, c.ten_cua_hang
             FROM DON_HANG d JOIN CUA_HANG c ON c.ma_cua_hang = d.ma_cua_hang
             WHERE d.ma_nguoi_dung = ? ORDER BY d.ma_don_hang DESC',
            [$userId]
        );
    }

    public function timTheoNguoiDung(int $orderId, int $userId): ?array
    {
        return $this->layMotDong(
            'SELECT d.*, c.ten_cua_hang, c.so_dien_thoai AS sdt_cua_hang
             FROM DON_HANG d JOIN CUA_HANG c ON c.ma_cua_hang = d.ma_cua_hang
             WHERE d.ma_don_hang = ? AND d.ma_nguoi_dung = ?',
            [$orderId, $userId]
        );
    }

    public function theoCuaHang(int $storeId, string $status = ''): array
    {
        $sql = 'SELECT d.*, u.ho_ten AS ten_khach, u.so_dien_thoai AS sdt_khach
                FROM DON_HANG d JOIN NGUOI_DUNG u ON u.ma_nguoi_dung = d.ma_nguoi_dung
                WHERE d.ma_cua_hang = ?';
        $params = [$storeId];
        if ($status !== '' && isset(self::LABELS[$status])) {
            $sql .= ' AND d.trang_thai_don = ?';
            $params[] = $status;
        }
        return $this->layTatCaDong($sql . ' ORDER BY d.ma_don_hang DESC', $params);
    }

    public function danhSachMuc(int $orderId): array
    {
        return $this->layTatCaDong(
            'SELECT ct.*, m.ten_mon_an, (ct.so_luong * ct.don_gia) AS thanh_tien
             FROM CHI_TIET_DON_HANG ct JOIN MON_AN m ON m.ma_mon_an = ct.ma_mon_an
             WHERE ct.ma_don_hang = ? ORDER BY ct.ma_chi_tiet_don_hang',
            [$orderId]
        );
    }

    /** Các món của nhiều đơn cùng lúc, nhóm theo mã đơn (tránh truy vấn lặp). */
    public function mucTheoCacDon(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }
        $in = implode(',', array_fill(0, count($orderIds), '?'));
        $rows = $this->layTatCaDong(
            "SELECT ct.ma_don_hang, ct.so_luong, ct.don_gia, m.ten_mon_an
             FROM CHI_TIET_DON_HANG ct JOIN MON_AN m ON m.ma_mon_an = ct.ma_mon_an
             WHERE ct.ma_don_hang IN ($in) ORDER BY ct.ma_chi_tiet_don_hang",
            array_values($orderIds)
        );
        $grouped = [];
        foreach ($rows as $r) {
            $grouped[(int) $r['ma_don_hang']][] = $r;
        }
        return $grouped;
    }

    /** @return array<string,int> trạng thái => số đơn */
    public function demTheoTrangThai(int $storeId): array
    {
        $out = array_fill_keys(array_keys(self::LABELS), 0);
        $rows = $this->layTatCaDong(
            'SELECT trang_thai_don, COUNT(*) AS n FROM DON_HANG WHERE ma_cua_hang = ? GROUP BY trang_thai_don',
            [$storeId]
        );
        foreach ($rows as $r) {
            $out[$r['trang_thai_don']] = (int) $r['n'];
        }
        return $out;
    }

    /* ------------------------------------------------------------------ */
    /* Thay đổi trạng thái                                                 */
    /* ------------------------------------------------------------------ */

    /** Cửa hàng xác nhận / chuyển sang bước tiếp theo. */
    public function doiTrangThai(int $orderId, int $storeId, string $to): void
    {
        $this->giaoDich(function () use ($orderId, $storeId, $to): void {
            if ($to === 'hoan_thanh') {
                // Tuần tự hóa các lần hoàn thành đơn trong cùng cửa hàng để kiểm tra tồn kho không bị chạy đua
                $this->layMotDong('SELECT ma_cua_hang FROM CUA_HANG' . CoSoDuLieu::khoaDong() . ' WHERE ma_cua_hang = ?', [$storeId]);
            }
            $o = $this->layMotDong(
                'SELECT trang_thai_don, phuong_thuc_thanh_toan FROM DON_HANG WHERE ma_don_hang = ? AND ma_cua_hang = ?',
                [$orderId, $storeId]
            );
            if ($o === null) {
                throw new DomainException('Không tìm thấy đơn hàng.');
            }
            $from = (string) $o['trang_thai_don'];
            if (!in_array($to, self::NEXT[$from] ?? [], true)) {
                throw new DomainException('Không thể chuyển từ "' . self::nhan($from) . '" sang "' . self::nhan($to) . '".');
            }

            $sql = 'UPDATE DON_HANG SET trang_thai_don = ?, ngay_cap_nhat = CURRENT_TIMESTAMP';
            if ($to === 'hoan_thanh' && $o['phuong_thuc_thanh_toan'] === 'COD') {
                $sql .= ", trang_thai_thanh_toan = 'da_thanh_toan'"; // COD: thu tiền khi giao xong
            }
            $sql .= ' WHERE ma_don_hang = ? AND ma_cua_hang = ? AND trang_thai_don = ?';
            if ($this->chay($sql, [$to, $orderId, $storeId, $from]) === 0) {
                throw new DomainException('Đơn hàng vừa được thay đổi, vui lòng tải lại trang.');
            }
            if ($to === 'hoan_thanh') {
                // Giao hàng thành công = tự động xuất nguyên liệu theo công thức; thiếu nguyên liệu thì rollback
                (new PhieuKho())->xuatKhoChoDon($orderId, $storeId);
            }
        });
    }

    /** Cửa hàng từ chối đơn (chỉ khi đang chờ xác nhận), bắt buộc có lý do. */
    public function tuChoi(int $orderId, int $storeId, string $reason): void
    {
        $this->dongDon('ma_cua_hang', $storeId, $orderId, ['cho_xac_nhan'], 'bi_tu_choi', $reason,
            'Chỉ có thể từ chối đơn đang chờ xác nhận.');
    }

    /** Khách hủy đơn khi chưa giao. */
    public function khachHuyDon(int $orderId, int $userId, string $reason): void
    {
        $this->dongDon('ma_nguoi_dung', $userId, $orderId, self::CUSTOMER_CANCELLABLE, 'da_huy', $reason,
            'Đơn hàng đã được giao hoặc không thể hủy.');
    }

    /** Hủy/từ chối: đổi trạng thái, hoàn tiền (nếu đã thanh toán), hoàn số lượng món và nguyên liệu. */
    private function dongDon(string $ownerColumn, int $ownerId, int $orderId, array $fromStatuses,
                                string $to, string $reason, string $failMessage): void
    {
        if (!in_array($ownerColumn, ['ma_cua_hang', 'ma_nguoi_dung'], true)) {
            throw new InvalidArgumentException('Cột không hợp lệ.');
        }
        $this->giaoDich(function () use ($ownerColumn, $ownerId, $orderId, $fromStatuses, $to, $reason, $failMessage): void {
            $in = implode(',', array_fill(0, count($fromStatuses), '?'));
            $n = $this->chay(
                "UPDATE DON_HANG
                 SET trang_thai_don = ?,
                     ly_do_huy_tu_choi = ?,
                     trang_thai_thanh_toan = CASE
                         WHEN trang_thai_thanh_toan = 'da_thanh_toan' THEN 'da_hoan_tien'
                         ELSE trang_thai_thanh_toan
                     END,
                     ngay_cap_nhat = CURRENT_TIMESTAMP
                 WHERE ma_don_hang = ? AND {$ownerColumn} = ? AND trang_thai_don IN ($in)",
                array_merge([$to, $reason === '' ? null : $reason, $orderId, $ownerId], $fromStatuses)
            );
            if ($n === 0) {
                throw new DomainException($failMessage);
            }
            foreach ($this->danhSachMuc($orderId) as $it) {
                $this->chay(
                    'UPDATE MON_AN SET so_luong_con = so_luong_con + ?
                     WHERE ma_mon_an = ? AND ma_cua_hang = ? AND so_luong_con IS NOT NULL',
                    [$it['so_luong'], $it['ma_mon_an'], $it['ma_cua_hang']]
                );
            }
            (new PhieuKho())->hoanKhoChoDon($orderId); // đơn đã xuất mà bị hủy: trả lại nguyên liệu
        });
    }

    /**
     * Cập nhật kết quả thanh toán VNPAY / Internet Banking vào bảng DON_HANG.
     */
    public function capNhatThanhToan(
        int $orderId,
        int $userId,
        string $transactionCode,
        bool $success
    ): bool {
        $n = $this->chay(
            "UPDATE DON_HANG
             SET trang_thai_thanh_toan = ?,
                 ma_giao_dich = ?,
                 trang_thai_giao_dich = ?,
                 ngay_cap_nhat = CURRENT_TIMESTAMP
             WHERE ma_don_hang = ?
               AND ma_nguoi_dung = ?
               AND phuong_thuc_thanh_toan = 'internet_banking'
               AND trang_thai_don NOT IN ('da_huy', 'bi_tu_choi')",
            [
                $success ? 'da_thanh_toan' : 'chua_thanh_toan',
                $transactionCode,
                $success ? 1 : 0,
                $orderId,
                $userId,
            ]
        );
        return $n > 0;
    }

    /**
     * MÔ PHỎNG thanh toán internet banking (không kết nối cổng thanh toán thật).
     * Sau này thay bằng callback của VNPay/MoMo sandbox.
     */
    public function danhDauThanhToanThu(int $orderId, int $userId): string
    {
        $code = 'SIM' . strtoupper(bin2hex(random_bytes(5)));
        $n = $this->chay(
            "UPDATE DON_HANG SET trang_thai_thanh_toan = 'da_thanh_toan', ma_giao_dich = ?, trang_thai_giao_dich = 1,
                                 ngay_cap_nhat = CURRENT_TIMESTAMP
             WHERE ma_don_hang = ? AND ma_nguoi_dung = ? AND phuong_thuc_thanh_toan = 'internet_banking'
               AND trang_thai_thanh_toan = 'doi_thanh_toan' AND trang_thai_don NOT IN ('da_huy', 'bi_tu_choi')",
            [$code, $orderId, $userId]
        );
        if ($n === 0) {
            throw new DomainException('Đơn hàng không cần hoặc không thể thanh toán.');
        }
        return $code;
    }

    /* ------------------------------------------------------------------ */
    /* Thống kê doanh thu của một cửa hàng (chỉ tính đơn đã hoàn thành)     */
    /* ------------------------------------------------------------------ */

    /** @return array{tong_doanh_thu:int, so_don:int, theo_ngay:array, mon_ban_chay:array} */
    public function doanhThu(int $storeId, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $start = CoSoDuLieu::chuoiThoiGian($from->setTime(0, 0, 0));
        $end = CoSoDuLieu::chuoiThoiGian($to->setTime(0, 0, 0)->modify('+1 day')); // không bao gồm

        $rows = $this->layTatCaDong(
            "SELECT ngay_tao, tong_tien FROM DON_HANG
             WHERE ma_cua_hang = ? AND trang_thai_don = 'hoan_thanh' AND ngay_tao >= ? AND ngay_tao < ?",
            [$storeId, $start, $end]
        );
        $byDay = [];
        $total = 0;
        foreach ($rows as $r) {
            $day = substr((string) $r['ngay_tao'], 0, 10);
            $amount = (int) round((float) $r['tong_tien']);
            $byDay[$day]['so_don'] = ($byDay[$day]['so_don'] ?? 0) + 1;
            $byDay[$day]['doanh_thu'] = ($byDay[$day]['doanh_thu'] ?? 0) + $amount;
            $total += $amount;
        }
        ksort($byDay);

        $top = $this->layTatCaDong(
            "SELECT m.ten_mon_an, SUM(ct.so_luong) AS so_luong_ban, SUM(ct.so_luong * ct.don_gia) AS doanh_thu
             FROM CHI_TIET_DON_HANG ct
             JOIN DON_HANG d ON d.ma_don_hang = ct.ma_don_hang
             JOIN MON_AN m ON m.ma_mon_an = ct.ma_mon_an
             WHERE d.ma_cua_hang = ? AND d.trang_thai_don = 'hoan_thanh' AND d.ngay_tao >= ? AND d.ngay_tao < ?
             GROUP BY m.ma_mon_an, m.ten_mon_an
             ORDER BY SUM(ct.so_luong) DESC",
            [$storeId, $start, $end]
        );

        return [
            'tong_doanh_thu' => $total,
            'so_don'         => count($rows),
            'theo_ngay'      => $byDay,
            'mon_ban_chay'   => array_slice($top, 0, 10),
        ];
    }
}