<?php

// Chống XSS khi hiển thị dữ liệu
function e(?string $value): string
{
    return htmlspecialchars(
        $value ?? '',
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// Chuyển hướng trang
function chuyen_huong(string $path): never
{
    header('Location: ' . $path);
    exit;
}

// Kiểm tra phương thức POST
function la_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// Hiển thị trang lỗi (403, 404, 405, 419...) rồi dừng
function dung_loi(int $code, string $message = ''): never
{
    http_response_code($code);

    $view = __DIR__ . '/../Views/loi/' . $code . '.php';

    if (is_file($view) && filesize($view) > 0) {
        $errorMessage = $message; // header.php sẽ hiển thị biến này
        require $view;
    } else {
        header('Content-Type: text/plain; charset=UTF-8');
        echo $code . ' - ' . ($message !== '' ? $message : 'Lỗi');
    }

    exit;
}

// Tạo CSRF token
function ma_csrf(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

// Tạo input CSRF (đặt trong mọi form POST)
function o_csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' .
        e(ma_csrf()) . '">';
}

// Kiểm tra CSRF token
function kiem_tra_csrf(): void
{
    $sent = $_POST['_csrf'] ?? '';
    $known = $_SESSION['_csrf'] ?? '';

    if (
        !is_string($sent) ||
        !is_string($known) ||
        $known === '' ||
        !hash_equals($known, $sent)
    ) {
        dung_loi(419, 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.');
    }
}

// Lưu và lấy thông báo (đọc một lần rồi tự xóa)
function thong_bao(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }

    $value = $_SESSION['_flash'][$key] ?? null;

    unset($_SESSION['_flash'][$key]);

    return $value;
}

// Dữ liệu form người dùng đã nhập (để điền lại khi nhập sai)
function luu_du_lieu_cu(array $data): void
{
    $_SESSION['_old'] = $data;
}

function lay_du_lieu_cu(): ?array
{
    $old = $_SESSION['_old'] ?? null;

    unset($_SESSION['_old']);

    return is_array($old) ? $old : null;
}

// Người dùng đang đăng nhập (hoặc null)
function nguoi_dung_hien_tai(): ?array
{
    return $_SESSION['user'] ?? null;
}

// Yêu cầu đăng nhập với một vai trò. Chưa đăng nhập -> trang đăng nhập; sai vai trò -> 403.
function yeu_cau_vai_tro(string $role): array
{
    $user = nguoi_dung_hien_tai();

    if ($user === null) {
        thong_bao('error', 'Vui lòng đăng nhập để tiếp tục.');
        chuyen_huong('index.php?route=login');
    }

    if (($user['vai_tro'] ?? '') !== $role) {
        dung_loi(403, 'Bạn không có quyền truy cập trang này.');
    }

    return $user;
}

// Cửa hàng mà tài khoản quản lý đang đăng nhập phụ trách (mỗi tài khoản một cửa hàng).
// Luôn dùng hàm này để lấy mã cửa hàng, KHÔNG lấy từ form hoặc URL.
function chi_nhanh_quan_ly(): array
{
    $user = yeu_cau_vai_tro('quan_ly_chi_nhanh');

    $branch = (new ChiNhanh())->layTheoQuanLy((int)($user['ma_nguoi_dung'] ?? 0));

    if (!$branch) {
        dung_loi(403, 'Tài khoản chưa được gán quản lý cửa hàng nào.');
    }

    return $branch;
}

// Định dạng tiền VNĐ: 45.000 đ
function dinh_dang_tien(mixed $amount): string
{
    return number_format((float)$amount, 0, ',', '.') . ' đ';
}

// Định dạng số lượng, bỏ số 0 thừa: 20,5 / 19,8 / 20
function dinh_dang_so_luong(mixed $quantity): string
{
    return rtrim(rtrim(number_format((float)$quantity, 2, ',', '.'), '0'), ',');
}

// Tên trạng thái đơn hàng hiển thị cho người dùng
function nhan_trang_thai_don(string $status): string
{
    return DonHang::nhan($status);
}

// Lớp CSS của huy hiệu trạng thái đơn hàng
function lop_huy_hieu_don(string $status): string
{
    return match ($status) {
        'cho_xac_nhan' => 'badge-pending',
        'dang_chuan_bi' => 'badge-prepare',
        'san_sang_giao' => 'badge-ready',
        'hoan_thanh' => 'badge-ok',
        'da_huy', 'bi_tu_choi' => 'badge-cancel',
        default => 'badge-off',
    };
}

// Thời gian hiển thị: 14/11/2026 15:30
function dinh_dang_thoi_gian(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }

    $time = strtotime($value);

    return $time === false ? $value : date('d/m/Y H:i', $time);
}

