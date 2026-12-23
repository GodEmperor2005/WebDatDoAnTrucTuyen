<?php

/**
 * Phía khách hàng: xác nhận đặt hàng, theo dõi đơn, hủy đơn, lịch sử mua hàng, thanh toán VNPAY Sandbox.
 */
class DonHangController
{
    private GioHang $cartModel;
    private DonHang $orderModel;
    private NguoiDung $userModel;

    public function __construct()
    {
        $this->cartModel = new GioHang();
        $this->orderModel = new DonHang();
        $this->userModel = new NguoiDung();
    }

    /**
     * Trang xác nhận đặt hàng cho một giỏ: nhập địa chỉ, chọn phương thức thanh toán.
     */
    public function thanhToanDon(): void
    {
        $user = yeu_cau_vai_tro('khach_hang');

        $cartId = (int)($_GET['cart_id'] ?? 0);
        $cart = $this->cartModel->timTheoNguoiDung($cartId, (int)$user['ma_nguoi_dung']);

        if (!$cart) {
            dung_loi(404, 'Không tìm thấy giỏ hàng.');
        }

        $items = $this->cartModel->danhSachMuc($cartId);

        if ($items === []) {
            thong_bao('error', 'Giỏ hàng đang trống.');
            chuyen_huong('index.php?route=cart');
        }

        $subtotal = 0;

        foreach ($items as $item) {
            $subtotal += (int)$item['so_luong'] * (int)round((float)$item['gia_ban']);
        }

        $fee = (int)round((float)$cart['phi_giao_hang']);
        $total = $subtotal + $fee;

        // Điền sẵn thông tin: lần nhập sai trước đó, nếu không có thì lấy từ hồ sơ khách hàng
        $profile = $this->userModel->timTheoMa((int)$user['ma_nguoi_dung']) ?: [];
        $old = lay_du_lieu_cu();

        $form = [
            'ten_nguoi_nhan' => $old['ten_nguoi_nhan'] ?? ($profile['ho_ten'] ?? ''),
            'so_dien_thoai_nhan' => $old['so_dien_thoai_nhan'] ?? ($profile['so_dien_thoai'] ?? ''),
            'dia_chi_giao_hang' => $old['dia_chi_giao_hang'] ?? ($profile['dia_chi'] ?? ''),
            'ghi_chu' => $old['ghi_chu'] ?? '',
            'phuong_thuc_thanh_toan' => $old['phuong_thuc_thanh_toan'] ?? 'COD',
        ];

        require __DIR__ . '/../Views/khach_hang/thanh_toan.php';
    }

    /**
     * Đặt hàng: tạo đơn từ giỏ trong một transaction.
     */
    public function datHang(): void
    {
        $user = yeu_cau_vai_tro('khach_hang');
        kiem_tra_csrf();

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
            thong_bao('error', implode(' ', $errors));
            luu_du_lieu_cu($data);
            chuyen_huong($checkoutUrl);
        }

        $data['ghi_chu'] = $data['ghi_chu'] === '' ? null : $data['ghi_chu'];

        try {
            $orderId = $this->orderModel->taoTuGioHang((int)$user['ma_nguoi_dung'], $cartId, $data);
        } catch (DomainException $e) {
            // Lỗi nghiệp vụ (món hết, vượt số lượng, cửa hàng đóng cửa...)
            thong_bao('error', $e->getMessage());
            luu_du_lieu_cu($data);
            chuyen_huong($checkoutUrl);
        } catch (PDOException $e) {
            error_log('OrderController::place - ' . $e->getMessage());
            thong_bao('error', 'Không thể đặt hàng. Vui lòng thử lại sau.');
            chuyen_huong($checkoutUrl);
        }

        if ($data['phuong_thuc_thanh_toan'] === 'internet_banking') {
            thong_bao('success', 'Đặt hàng thành công. Vui lòng thanh toán qua VNPAY để cửa hàng xử lý đơn.');
        } else {
            thong_bao('success', 'Đặt hàng thành công. Vui lòng chờ cửa hàng xác nhận.');
        }

        chuyen_huong('index.php?route=order&id=' . $orderId);
    }

    /**
     * Lịch sử đơn hàng của khách.
     */
    public function lichSu(): void
    {
        $user = yeu_cau_vai_tro('khach_hang');

        $orders = [];

        try {
            $orders = $this->orderModel->theoNguoiDung((int)$user['ma_nguoi_dung']);
        } catch (PDOException $e) {
            error_log('OrderController::history - ' . $e->getMessage());
            $errorMessage = 'Không thể tải danh sách đơn hàng.';
        }

        require __DIR__ . '/../Views/khach_hang/don_hang.php';
    }

    /**
     * Chi tiết một đơn hàng (chỉ xem được đơn của chính mình).
     */
    public function chiTiet(): void
    {
        $user = yeu_cau_vai_tro('khach_hang');

        $orderId = (int)($_GET['id'] ?? 0);
        $order = $this->orderModel->timTheoNguoiDung($orderId, (int)$user['ma_nguoi_dung']);

        if (!$order) {
            dung_loi(404, 'Không tìm thấy đơn hàng.');
        }

        $items = $this->orderModel->danhSachMuc($orderId);

        // Chỉ hủy được khi đơn chưa giao
        $canCancel = in_array($order['trang_thai_don'], DonHang::CUSTOMER_CANCELLABLE, true);

        $canPay = $order['phuong_thuc_thanh_toan'] === 'internet_banking'
            && in_array($order['trang_thai_thanh_toan'], ['doi_thanh_toan', 'chua_thanh_toan'], true)
            && !in_array($order['trang_thai_don'], ['da_huy', 'bi_tu_choi'], true);

        require __DIR__ . '/../Views/khach_hang/chi_tiet_don_hang.php';
    }

    /**
     * Khách hủy đơn khi chưa giao.
     */
    public function huyDon(): void
    {
        $user = yeu_cau_vai_tro('khach_hang');
        kiem_tra_csrf();

        $orderId = (int)($_POST['ma_don_hang'] ?? 0);
        $reason = trim((string)($_POST['ly_do'] ?? ''));
        $back = 'index.php?route=order&id=' . $orderId;

        if (mb_strlen($reason) > 500) {
            thong_bao('error', 'Lý do tối đa 500 ký tự.');
            chuyen_huong($back);
        }

        try {
            $this->orderModel->khachHuyDon($orderId, (int)$user['ma_nguoi_dung'], $reason);
            thong_bao('success', 'Đã hủy đơn hàng.');
        } catch (DomainException $e) {
            thong_bao('error', $e->getMessage());
        }

        // Đơn của người khác sẽ không hiển thị được, nên chuyển về danh sách
        chuyen_huong($this->orderModel->timTheoNguoiDung($orderId, (int)$user['ma_nguoi_dung']) ? $back : 'index.php?route=orders');
    }

    /**
     * Khởi tạo thanh toán VNPAY Sandbox và chuyển hướng khách sang cổng VNPAY.
     */
    public function thanhToan(): void
    {
        $user = yeu_cau_vai_tro('khach_hang');
        kiem_tra_csrf();

        $orderId = (int)($_POST['ma_don_hang'] ?? 0);
        $order = $this->orderModel->timTheoNguoiDung($orderId, (int)$user['ma_nguoi_dung']);

        if (!$order) {
            thong_bao('error', 'Không tìm thấy đơn hàng.');
            chuyen_huong('index.php?route=orders');
        }

        if ($order['phuong_thuc_thanh_toan'] !== 'internet_banking'
            || $order['trang_thai_thanh_toan'] === 'da_thanh_toan'
            || in_array($order['trang_thai_don'], ['da_huy', 'bi_tu_choi'], true)) {
            thong_bao('error', 'Đơn hàng không cần hoặc không thể thanh toán online.');
            chuyen_huong('index.php?route=order&id=' . $orderId);
        }

        $vnp = require __DIR__ . '/../../config/vnpay.php';

        // tong_tien trong DB đã bao gồm phí giao hàng (subtotal + fee)
        $amount = (int)round((float)$order['tong_tien'] * 100);
        $txnRef = $orderId . '_' . time();

        $inputData = [
            'vnp_Version'    => '2.1.0',
            'vnp_TmnCode'    => $vnp['tmn_code'],
            'vnp_Amount'     => $amount,
            'vnp_Command'    => 'pay',
            'vnp_CreateDate' => date('YmdHis'),
            'vnp_CurrCode'   => 'VND',
            'vnp_IpAddr'     => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'vnp_Locale'     => 'vn',
            'vnp_OrderInfo'  => 'Thanh toan don hang #' . $orderId,
            'vnp_OrderType'  => 'other',
            'vnp_ReturnUrl'  => $vnp['return_url'],
            'vnp_TxnRef'     => $txnRef,
        ];

        ksort($inputData);
        $query = '';
        $hashData = '';
        $i = 0;
        foreach ($inputData as $key => $value) {
            if ($i === 1) {
                $hashData .= '&' . urlencode($key) . '=' . urlencode((string)$value);
            } else {
                $hashData .= urlencode($key) . '=' . urlencode((string)$value);
                $i = 1;
            }
            $query .= urlencode($key) . '=' . urlencode((string)$value) . '&';
        }

        $vnpSecureHash = hash_hmac('sha512', $hashData, $vnp['hash_secret']);
        $paymentUrl = $vnp['url'] . '?' . $query . 'vnp_SecureHash=' . $vnpSecureHash;

        header('Location: ' . $paymentUrl);
        exit;
    }

    /**
     * Đón kết quả thanh toán từ VNPAY Sandbox trả về.
     */
    public function ketQuaVnpay(): void
    {
        $user = yeu_cau_vai_tro('khach_hang');

        $vnp = require __DIR__ . '/../../config/vnpay.php';
        $inputData = [];
        foreach ($_GET as $key => $value) {
            if (str_starts_with($key, 'vnp_')) {
                $inputData[$key] = $value;
            }
        }

        $vnpSecureHash = (string)($inputData['vnp_SecureHash'] ?? '');
        unset($inputData['vnp_SecureHash'], $inputData['vnp_SecureHashType']);
        ksort($inputData);

        $hashData = '';
        $i = 0;
        foreach ($inputData as $key => $value) {
            if ($i === 1) {
                $hashData .= '&' . urlencode($key) . '=' . urlencode((string)$value);
            } else {
                $hashData .= urlencode($key) . '=' . urlencode((string)$value);
                $i = 1;
            }
        }

        $secureHash = hash_hmac('sha512', $hashData, $vnp['hash_secret']);
        $txnRef = (string)($inputData['vnp_TxnRef'] ?? '');
        $orderId = (int)explode('_', $txnRef)[0];

        if (!hash_equals($secureHash, $vnpSecureHash)) {
            thong_bao('error', 'Chữ ký VNPAY không hợp lệ.');
            chuyen_huong('index.php?route=orders');
        }

        $responseCode = (string)($inputData['vnp_ResponseCode'] ?? '');
        $transactionNo = (string)($inputData['vnp_TransactionNo'] ?? $txnRef);
        $success = ($responseCode === '00');

        $this->orderModel->capNhatThanhToan(
            $orderId,
            (int)$user['ma_nguoi_dung'],
            $transactionNo,
            $success
        );

        if ($success) {
            thong_bao('success', "Thanh toán VNPAY thành công! Mã giao dịch: {$transactionNo}");
        } else {
            thong_bao('error', "Thanh toán VNPAY thất bại (Mã lỗi: {$responseCode}). Bạn có thể thử thanh toán lại.");
        }

        chuyen_huong($this->orderModel->timTheoNguoiDung($orderId, (int)$user['ma_nguoi_dung'])
            ? 'index.php?route=order&id=' . $orderId
            : 'index.php?route=orders');
    }
}