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
function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

// Kiểm tra phương thức POST
function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

// Hiển thị trang lỗi (403, 404, 405, 419...) rồi dừng
function abort(int $code, string $message = ''): never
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
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf'];
}

// Tạo input CSRF (đặt trong mọi form POST)
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' .
        e(csrf_token()) . '">';
}

// Kiểm tra CSRF token
function verify_csrf(): void
{
    $sent = $_POST['_csrf'] ?? '';
    $known = $_SESSION['_csrf'] ?? '';

    if (
        !is_string($sent) ||
        !is_string($known) ||
        $known === '' ||
        !hash_equals($known, $sent)
    ) {
        abort(419, 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.');
    }
}

// Lưu và lấy thông báo (đọc một lần rồi tự xóa)
function flash(string $key, ?string $message = null): ?string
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
function remember_old(array $data): void
{
    $_SESSION['_old'] = $data;
}

function pull_old(): ?array
{
    $old = $_SESSION['_old'] ?? null;

    unset($_SESSION['_old']);

    return is_array($old) ? $old : null;
}

// Người dùng đang đăng nhập (hoặc null)
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

// Yêu cầu đăng nhập với một vai trò. Chưa đăng nhập -> trang đăng nhập; sai vai trò -> 403.
function require_role(string $role): array
{
    $user = current_user();

    if ($user === null) {
        flash('error', 'Vui lòng đăng nhập để tiếp tục.');
        redirect('index.php?route=login');
    }

    if (($user['vai_tro'] ?? '') !== $role) {
        abort(403, 'Bạn không có quyền truy cập trang này.');
    }

    return $user;
}

// Cửa hàng mà tài khoản quản lý đang đăng nhập phụ trách (mỗi tài khoản một cửa hàng).
// Luôn dùng hàm này để lấy mã cửa hàng, KHÔNG lấy từ form hoặc URL.
function managed_branch(): array
{
    $user = require_role('quan_ly_chi_nhanh');

    $branch = (new ChiNhanh())->layTheoQuanLy((int)($user['ma_nguoi_dung'] ?? 0));

    if (!$branch) {
        abort(403, 'Tài khoản chưa được gán quản lý cửa hàng nào.');
    }

    return $branch;
}

// Định dạng tiền VNĐ: 45.000 đ
function money(mixed $amount): string
{
    return number_format((float)$amount, 0, ',', '.') . ' đ';
}

// Định dạng số lượng, bỏ số 0 thừa: 20,5 / 19,8 / 20
function format_qty(mixed $quantity): string
{
    return rtrim(rtrim(number_format((float)$quantity, 2, ',', '.'), '0'), ',');
}

// Tên trạng thái đơn hàng hiển thị cho người dùng
function order_status_label(string $status): string
{
    return DonHang::nhan($status);
}

// Lớp CSS của huy hiệu trạng thái đơn hàng
function order_badge_class(string $status): string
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
function format_datetime(?string $value): string
{
    if ($value === null || $value === '') {
        return '';
    }

    $time = strtotime($value);

    return $time === false ? $value : date('d/m/Y H:i', $time);
}

