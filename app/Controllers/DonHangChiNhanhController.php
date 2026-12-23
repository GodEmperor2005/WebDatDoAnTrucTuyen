<?php

/**
 * Chi nhánh xử lý đơn hàng: xác nhận, cập nhật trạng thái, từ chối (kèm lý do) và xem doanh thu.
 * Chỉ thao tác trên đơn của cửa hàng mà tài khoản đang quản lý.
 */
class DonHangChiNhanhController
{
    private DonHang $orderModel;

    public function __construct()
    {
        $this->orderModel = new DonHang();
    }

    /**
     * Danh sách đơn hàng của chi nhánh, lọc theo trạng thái.
     */
    public function danhSach(): void
    {
        $branch = chi_nhanh_quan_ly();
        $branchId = (int)$branch['ma_cua_hang'];

        $status = (string)($_GET['status'] ?? '');

        if ($status !== '' && !isset(DonHang::LABELS[$status])) {
            $status = '';
        }

        $orders = [];
        $orderItems = [];
        $countByStatus = [];

        try {
            $orders = $this->orderModel->theoCuaHang($branchId, $status);
            $orderItems = $this->orderModel->mucTheoCacDon(
                array_map(static fn($order) => (int)$order['ma_don_hang'], $orders)
            );
            $countByStatus = $this->orderModel->demTheoTrangThai($branchId);
        } catch (PDOException $e) {
            error_log('BranchOrderController::index - ' . $e->getMessage());
            $errorMessage = 'Không thể tải danh sách đơn hàng.';
        }

        require __DIR__ . '/../Views/chi_nhanh/don_hang.php';
    }

    /**
     * Chuyển đơn sang bước kế tiếp (Đang chuẩn bị, Sẵn sàng giao, Hoàn thành).
     * Khi xác nhận (Đang chuẩn bị), nguyên liệu được tự động xuất kho theo công thức món.
     */
    public function capNhatTrangThai(): void
    {
        $branch = chi_nhanh_quan_ly();
        kiem_tra_csrf();

        $orderId = (int)($_POST['ma_don_hang'] ?? 0);
        $status = (string)($_POST['status'] ?? '');

        try {
            $this->orderModel->doiTrangThai($orderId, (int)$branch['ma_cua_hang'], $status);
            thong_bao('success', 'Đã cập nhật trạng thái đơn #' . $orderId . ' thành "' . DonHang::nhan($status) . '".');
        } catch (DomainException $e) {
            thong_bao('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('BranchOrderController::updateStatus - ' . $e->getMessage());
            thong_bao('error', 'Không thể cập nhật trạng thái đơn hàng.');
        }

        chuyen_huong('index.php?route=branch/orders');
    }

    /**
     * Từ chối đơn đang chờ xác nhận, bắt buộc có lý do.
     */
    public function tuChoi(): void
    {
        $branch = chi_nhanh_quan_ly();
        kiem_tra_csrf();

        $orderId = (int)($_POST['ma_don_hang'] ?? 0);
        $reason = trim((string)($_POST['ly_do'] ?? ''));

        if ($reason === '' || mb_strlen($reason) > 500) {
            thong_bao('error', 'Vui lòng nhập lý do từ chối (tối đa 500 ký tự).');
            chuyen_huong('index.php?route=branch/orders');
        }

        try {
            $this->orderModel->tuChoi($orderId, (int)$branch['ma_cua_hang'], $reason);
            thong_bao('success', 'Đã từ chối đơn #' . $orderId . '.');
        } catch (DomainException $e) {
            thong_bao('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('BranchOrderController::reject - ' . $e->getMessage());
            thong_bao('error', 'Không thể từ chối đơn hàng.');
        }

        chuyen_huong('index.php?route=branch/orders');
    }

    /**
     * Thống kê doanh thu của riêng chi nhánh (chỉ tính đơn đã hoàn thành).
     */
    public function doanhThu(): void
    {
        $branch = chi_nhanh_quan_ly();

        $today = new DateTimeImmutable('today');
        $from = $this->phanTichNgay((string)($_GET['from'] ?? '')) ?? $today->modify('first day of this month');
        $to = $this->phanTichNgay((string)($_GET['to'] ?? '')) ?? $today;

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $stats = ['tong_doanh_thu' => 0, 'so_don' => 0, 'theo_ngay' => [], 'mon_ban_chay' => []];

        try {
            $stats = $this->orderModel->doanhThu((int)$branch['ma_cua_hang'], $from, $to);
        } catch (PDOException $e) {
            error_log('BranchOrderController::revenue - ' . $e->getMessage());
            $errorMessage = 'Không thể tải thống kê doanh thu.';
        }

        $fromValue = $from->format('Y-m-d');
        $toValue = $to->format('Y-m-d');

        require __DIR__ . '/../Views/chi_nhanh/doanh_thu.php';
    }

    private function phanTichNgay(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return ($date !== false && $date->format('Y-m-d') === $value) ? $date : null;
    }
}
