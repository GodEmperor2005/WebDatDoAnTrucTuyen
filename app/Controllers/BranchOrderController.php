<?php

/**
 * Chi nhánh xử lý đơn hàng: xác nhận, cập nhật trạng thái, từ chối (kèm lý do) và xem doanh thu.
 * Chỉ thao tác trên đơn của cửa hàng mà tài khoản đang quản lý.
 */
class BranchOrderController
{
    private Order $orderModel;

    public function __construct()
    {
        $this->orderModel = new Order();
    }

    /**
     * Danh sách đơn hàng của chi nhánh, lọc theo trạng thái.
     */
    public function index(): void
    {
        $branch = managed_branch();
        $branchId = (int)$branch['ma_cua_hang'];

        $status = (string)($_GET['status'] ?? '');

        if ($status !== '' && !isset(Order::LABELS[$status])) {
            $status = '';
        }

        $orders = [];
        $orderItems = [];
        $countByStatus = [];

        try {
            $orders = $this->orderModel->forStore($branchId, $status);
            $orderItems = $this->orderModel->itemsByOrders(
                array_map(static fn($order) => (int)$order['ma_don_hang'], $orders)
            );
            $countByStatus = $this->orderModel->countByStatus($branchId);
        } catch (PDOException $e) {
            error_log('BranchOrderController::index - ' . $e->getMessage());
            $errorMessage = 'Không thể tải danh sách đơn hàng.';
        }

        require __DIR__ . '/../Views/branch/orders.php';
    }

    /**
     * Chuyển đơn sang bước kế tiếp (Đang chuẩn bị, Sẵn sàng giao, Hoàn thành).
     * Khi xác nhận (Đang chuẩn bị), nguyên liệu được tự động xuất kho theo công thức món.
     */
    public function updateStatus(): void
    {
        $branch = managed_branch();
        verify_csrf();

        $orderId = (int)($_POST['ma_don_hang'] ?? 0);
        $status = (string)($_POST['status'] ?? '');

        try {
            $this->orderModel->changeStatus($orderId, (int)$branch['ma_cua_hang'], $status);
            flash('success', 'Đã cập nhật trạng thái đơn #' . $orderId . ' thành "' . Order::label($status) . '".');
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('BranchOrderController::updateStatus - ' . $e->getMessage());
            flash('error', 'Không thể cập nhật trạng thái đơn hàng.');
        }

        redirect('index.php?route=branch/orders');
    }

    /**
     * Từ chối đơn đang chờ xác nhận, bắt buộc có lý do.
     */
    public function reject(): void
    {
        $branch = managed_branch();
        verify_csrf();

        $orderId = (int)($_POST['ma_don_hang'] ?? 0);
        $reason = trim((string)($_POST['ly_do'] ?? ''));

        if ($reason === '' || mb_strlen($reason) > 500) {
            flash('error', 'Vui lòng nhập lý do từ chối (tối đa 500 ký tự).');
            redirect('index.php?route=branch/orders');
        }

        try {
            $this->orderModel->reject($orderId, (int)$branch['ma_cua_hang'], $reason);
            flash('success', 'Đã từ chối đơn #' . $orderId . '.');
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('BranchOrderController::reject - ' . $e->getMessage());
            flash('error', 'Không thể từ chối đơn hàng.');
        }

        redirect('index.php?route=branch/orders');
    }

    /**
     * Thống kê doanh thu của riêng chi nhánh (chỉ tính đơn đã hoàn thành).
     */
    public function revenue(): void
    {
        $branch = managed_branch();

        $today = new DateTimeImmutable('today');
        $from = $this->parseDate((string)($_GET['from'] ?? '')) ?? $today->modify('first day of this month');
        $to = $this->parseDate((string)($_GET['to'] ?? '')) ?? $today;

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $stats = ['tong_doanh_thu' => 0, 'so_don' => 0, 'theo_ngay' => [], 'mon_ban_chay' => []];

        try {
            $stats = $this->orderModel->revenue((int)$branch['ma_cua_hang'], $from, $to);
        } catch (PDOException $e) {
            error_log('BranchOrderController::revenue - ' . $e->getMessage());
            $errorMessage = 'Không thể tải thống kê doanh thu.';
        }

        $fromValue = $from->format('Y-m-d');
        $toValue = $to->format('Y-m-d');

        require __DIR__ . '/../Views/branch/revenue.php';
    }

    private function parseDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return ($date !== false && $date->format('Y-m-d') === $value) ? $date : null;
    }
}
