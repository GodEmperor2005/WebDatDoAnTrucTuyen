<?php

/**
 * Phía khách hàng: xác nhận đặt hàng, theo dõi đơn, hủy đơn, lịch sử mua hàng.
 */
class OrderController
{
    private Cart $cartModel;
    private Order $orderModel;
    private User $userModel;

    public function __construct()
    {
        $this->cartModel = new Cart();
        $this->orderModel = new Order();
        $this->userModel = new User();
    }

    /**
     * Trang xác nhận đặt hàng cho một giỏ: nhập địa chỉ, chọn phương thức thanh toán.
     */
    public function checkout(): void
    {
        $user = require_role('khach_hang');

        $cartId = (int)($_GET['cart_id'] ?? 0);
        $cart = $this->cartModel->findForUser($cartId, (int)$user['ma_nguoi_dung']);

        if (!$cart) {
            abort(404, 'Không tìm thấy giỏ hàng.');
        }

        $items = $this->cartModel->items($cartId);

        if ($items === []) {
            flash('error', 'Giỏ hàng đang trống.');
            redirect('index.php?route=cart');
        }

        $subtotal = 0;

        foreach ($items as $item) {
            $subtotal += (int)$item['so_luong'] * (int)round((float)$item['gia_ban']);
        }

        $fee = (int)round((float)$cart['phi_giao_hang']);
        $total = $subtotal + $fee;

        // Điền sẵn thông tin: lần nhập sai trước đó, nếu không có thì lấy từ hồ sơ khách hàng
        $profile = $this->userModel->findById((int)$user['ma_nguoi_dung']) ?: [];
        $old = pull_old();

        $form = [
            'ten_nguoi_nhan' => $old['ten_nguoi_nhan'] ?? ($profile['ho_ten'] ?? ''),
            'so_dien_thoai_nhan' => $old['so_dien_thoai_nhan'] ?? ($profile['so_dien_thoai'] ?? ''),
            'dia_chi_giao_hang' => $old['dia_chi_giao_hang'] ?? ($profile['dia_chi'] ?? ''),
            'ghi_chu' => $old['ghi_chu'] ?? '',
            'phuong_thuc_thanh_toan' => $old['phuong_thuc_thanh_toan'] ?? 'COD',
        ];

        require __DIR__ . '/../Views/customer/checkout.php';
    }

    /**
     * Đặt hàng: tạo đơn từ giỏ trong một transaction.
     */
    public function place(): void
    {
        $user = require_role('khach_hang');
        verify_csrf();

        $cartId = (int)($_GET['cart_id'] ?? 0);
        $checkoutUrl = 'index.php?route=checkout&cart_id=' . $cartId;

        $data = [
            'ten_nguoi_nhan' => trim((string)($_POST['ten_nguoi_nhan'] ?? '')),
            'so_dien_thoai_nhan' => trim((string)($_POST['so_dien_thoai_nhan'] ?? '')),
            'dia_chi_giao_hang' => trim((string)($_POST['dia_chi_giao_hang'] ?? '')),
            'ghi_chu' => trim((string)($_POST['ghi_chu'] ?? '')),
            'phuong_thuc_thanh_toan' => (string)($_POST['phuong_thuc_thanh_toan'] ?? ''),
        ];

        $errors = [];

        if ($data['ten_nguoi_nhan'] === '' || mb_strlen($data['ten_nguoi_nhan']) > 100) {
            $errors[] = 'Vui lòng nhập tên người nhận (tối đa 100 ký tự).';
        }

        if (!preg_match('/^\+?[0-9]{9,15}$/', $data['so_dien_thoai_nhan'])) {
            $errors[] = 'Số điện thoại người nhận không hợp lệ.';
        }

        if ($data['dia_chi_giao_hang'] === '' || mb_strlen($data['dia_chi_giao_hang']) > 500) {
            $errors[] = 'Vui lòng nhập địa chỉ nhận hàng (tối đa 500 ký tự).';
        }

        if (mb_strlen($data['ghi_chu']) > 500) {
            $errors[] = 'Ghi chú tối đa 500 ký tự.';
        }

        if (!in_array($data['phuong_thuc_thanh_toan'], ['COD', 'internet_banking'], true)) {
            $errors[] = 'Vui lòng chọn phương thức thanh toán.';
        }

        if ($errors !== []) {
            flash('error', implode(' ', $errors));
            remember_old($data);
            redirect($checkoutUrl);
        }

        $data['ghi_chu'] = $data['ghi_chu'] === '' ? null : $data['ghi_chu'];

        try {
            $orderId = $this->orderModel->createFromCart((int)$user['ma_nguoi_dung'], $cartId, $data);
        } catch (DomainException $e) {
            // Lỗi nghiệp vụ (món hết, vượt số lượng, cửa hàng đóng cửa...)
            flash('error', $e->getMessage());
            remember_old($data);
            redirect($checkoutUrl);
        } catch (PDOException $e) {
            error_log('OrderController::place - ' . $e->getMessage());
            flash('error', 'Không thể đặt hàng. Vui lòng thử lại sau.');
            redirect($checkoutUrl);
        }

        if ($data['phuong_thuc_thanh_toan'] === 'internet_banking') {
            flash('success', 'Đặt hàng thành công. Vui lòng thanh toán để cửa hàng xử lý đơn.');
        } else {
            flash('success', 'Đặt hàng thành công. Vui lòng chờ cửa hàng xác nhận.');
        }

        redirect('index.php?route=order&id=' . $orderId);
    }

    /**
     * Lịch sử đơn hàng của khách.
     */
    public function history(): void
    {
        $user = require_role('khach_hang');

        $orders = [];

        try {
            $orders = $this->orderModel->forUser((int)$user['ma_nguoi_dung']);
        } catch (PDOException $e) {
            error_log('OrderController::history - ' . $e->getMessage());
            $errorMessage = 'Không thể tải danh sách đơn hàng.';
        }

        require __DIR__ . '/../Views/customer/orders.php';
    }

    /**
     * Chi tiết một đơn hàng (chỉ xem được đơn của chính mình).
     */
    public function show(): void
    {
        $user = require_role('khach_hang');

        $orderId = (int)($_GET['id'] ?? 0);
        $order = $this->orderModel->findForUser($orderId, (int)$user['ma_nguoi_dung']);

        if (!$order) {
            abort(404, 'Không tìm thấy đơn hàng.');
        }

        $items = $this->orderModel->items($orderId);

        // Chỉ hủy được khi đơn chưa giao
        $canCancel = in_array($order['trang_thai_don'], Order::CUSTOMER_CANCELLABLE, true);

        $canPay = $order['phuong_thuc_thanh_toan'] === 'internet_banking'
            && $order['trang_thai_thanh_toan'] === 'doi_thanh_toan'
            && !in_array($order['trang_thai_don'], ['da_huy', 'bi_tu_choi'], true);

        require __DIR__ . '/../Views/customer/order_detail.php';
    }

    /**
     * Khách hủy đơn khi chưa giao.
     */
    public function cancel(): void
    {
        $user = require_role('khach_hang');
        verify_csrf();

        $orderId = (int)($_POST['ma_don_hang'] ?? 0);
        $reason = trim((string)($_POST['ly_do'] ?? ''));
        $back = 'index.php?route=order&id=' . $orderId;

        if (mb_strlen($reason) > 500) {
            flash('error', 'Lý do tối đa 500 ký tự.');
            redirect($back);
        }

        try {
            $this->orderModel->cancelByCustomer($orderId, (int)$user['ma_nguoi_dung'], $reason);
            flash('success', 'Đã hủy đơn hàng.');
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        }

        // Đơn của người khác sẽ không hiển thị được, nên chuyển về danh sách
        redirect($this->orderModel->findForUser($orderId, (int)$user['ma_nguoi_dung']) ? $back : 'index.php?route=orders');
    }

    /**
     * MÔ PHỎNG thanh toán internet banking (chưa nối cổng thanh toán thật).
     */
    public function pay(): void
    {
        $user = require_role('khach_hang');
        verify_csrf();

        $orderId = (int)($_POST['ma_don_hang'] ?? 0);

        try {
            $code = $this->orderModel->markPaidSimulated($orderId, (int)$user['ma_nguoi_dung']);
            flash('success', 'Thanh toán (mô phỏng) thành công. Mã giao dịch: ' . $code);
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        }

        redirect($this->orderModel->findForUser($orderId, (int)$user['ma_nguoi_dung'])
            ? 'index.php?route=order&id=' . $orderId
            : 'index.php?route=orders');
    }
}
