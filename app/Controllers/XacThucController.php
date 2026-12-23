<?php

require_once __DIR__ . '/../Models/NguoiDung.php';
require_once __DIR__ . '/../Core/ham_ho_tro.php';

class XacThucController
{
    private NguoiDung $users;

    public function __construct()
    {
        $this->users = new NguoiDung();
    }

    // Hiển thị trang đăng nhập
    public function hienThiDangNhap(): void
    {
        require __DIR__ . '/../Views/xac_thuc/dang_nhap.php';
    }

    // Xử lý đăng nhập
    public function dangNhap(): void
    {
        kiem_tra_csrf();

        $username = trim($_POST['ten_dang_nhap'] ?? '');
        $password = $_POST['mat_khau'] ?? '';

        if ($username === '' || $password === '') {
            thong_bao('error', 'Vui lòng nhập đầy đủ thông tin.');
            chuyen_huong('index.php?route=login');
        }

        $user = $this->users->timTheoTenDangNhap($username);

        if (
            !$user ||
            !password_verify($password, $user['mat_khau'])//Kiem tra mat khau ma hoa
        ) {
            thong_bao('error', 'Tên đăng nhập hoặc mật khẩu không chính xác.');
            chuyen_huong('index.php?route=login');
        }

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'ma_nguoi_dung' => (int)$user['ma_nguoi_dung'],
            'ten_dang_nhap' => $user['ten_dang_nhap'],
            'ho_ten' => $user['ho_ten'],
            'vai_tro' => $user['vai_tro']
        ];

        if ($user['vai_tro'] === 'quan_ly_chi_nhanh') {
            chuyen_huong('index.php?route=branch');
        }

        chuyen_huong('index.php?route=home');
    }

    // Hiển thị trang đăng ký
    public function hienThiDangKy(): void
    {
        require __DIR__ . '/../Views/xac_thuc/dang_ky.php';
    }

    // Xử lý đăng ký
    public function dangKy(): void
    {
        kiem_tra_csrf();

        $data = [
            'ten_dang_nhap' => trim($_POST['ten_dang_nhap'] ?? ''),
            'mat_khau' => $_POST['mat_khau'] ?? '',
            'ho_ten' => trim($_POST['ho_ten'] ?? ''),
            'so_dien_thoai' => trim($_POST['so_dien_thoai'] ?? ''),
            'email' => trim($_POST['email'] ?? '')
        ];

        $errors = [];

        if (!preg_match('/^[A-Za-z0-9_]{4,50}$/', $data['ten_dang_nhap'])) {
            $errors[] = 'Tên đăng nhập gồm 4-50 ký tự: chữ không dấu, số hoặc dấu gạch dưới.';
        }

        // bcrypt chỉ dùng 72 ký tự đầu nên giới hạn độ dài tối đa
        if (strlen($data['mat_khau']) < 8 || strlen($data['mat_khau']) > 72) {
            $errors[] = 'Mật khẩu phải từ 8 đến 72 ký tự.';
        }

        if ($data['ho_ten'] === '' || mb_strlen($data['ho_ten']) > 100) {
            $errors[] = 'Họ tên không được để trống và tối đa 100 ký tự.';
        }

        if (!preg_match('/^\+?[0-9]{9,15}$/', $data['so_dien_thoai'])) {
            $errors[] = 'Số điện thoại không hợp lệ.';
        }

        if (
            $data['email'] !== '' &&
            (strlen($data['email']) > 100 || !filter_var($data['email'], FILTER_VALIDATE_EMAIL))
        ) {
            $errors[] = 'Email không hợp lệ.';
        }

        if (!empty($errors)) {
            thong_bao('error', implode(' ', $errors));
            chuyen_huong('index.php?route=register');
        }

        if ($this->users->tenDangNhapDaTonTai($data['ten_dang_nhap'])) {
            thong_bao('error', 'Tên đăng nhập đã tồn tại.');
            chuyen_huong('index.php?route=register');
        }

        try {
            $this->users->them($data);

            thong_bao('success', 'Đăng ký thành công. Hãy đăng nhập.');
            chuyen_huong('index.php?route=login');

        } catch (PDOException $e) {
            thong_bao('error', 'Không thể tạo tài khoản. Vui lòng thử lại.');
            chuyen_huong('index.php?route=register');
        }
    }

    // Đăng xuất
    public function dangXuat(): void
    {
        kiem_tra_csrf();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        session_destroy();

        // Mở phiên mới chỉ để hiển thị thông báo sau khi đăng xuất
        session_start();
        thong_bao('success', 'Bạn đã đăng xuất.');

        chuyen_huong('index.php?route=login');
    }
}
