<?php
declare(strict_types=1);

/**
 * index.php - điểm vào duy nhất của ứng dụng.
 * Định tuyến: index.php?route=<tên route> (xem routes/web.php).
 */

// Chế độ gỡ lỗi: đặt biến môi trường APP_DEBUG=0 khi chạy thật để không lộ thông tin lỗi.
define('APP_DEBUG', (getenv('APP_DEBUG') ?: '1') === '1');

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Header bảo mật cơ bản
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// Session an toàn
if (session_status() === PHP_SESSION_NONE) {
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');

    session_name('QLDDA_SID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $scriptDir === '' ? '/' : $scriptDir . '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

require_once __DIR__ . '/app/Core/CoSoDuLieu.php';
require_once __DIR__ . '/app/Core/ham_ho_tro.php';

require_once __DIR__ . '/app/Core/MoHinh.php';

require_once __DIR__ . '/app/Models/NguoiDung.php';
require_once __DIR__ . '/app/Models/ChiNhanh.php';
require_once __DIR__ . '/app/Models/DanhMuc.php';
require_once __DIR__ . '/app/Models/MonAn.php';
require_once __DIR__ . '/app/Models/GioHang.php';
require_once __DIR__ . '/app/Models/DonHang.php';
require_once __DIR__ . '/app/Models/NguyenLieuKho.php';
require_once __DIR__ . '/app/Models/PhieuKho.php';
require_once __DIR__ . '/app/Models/NguyenLieu.php';
require_once __DIR__ . '/app/Models/CongThuc.php';

try {
    $routes = require __DIR__ . '/routes/tuyen_duong.php';

    $route = $_GET['route'] ?? 'home';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if (!is_string($route) || !isset($routes[$route])) {
        dung_loi(404);
    }

    $definition = $routes[$route];
    $action = $definition['actions'][$method] ?? null;

    if ($action === null) {
        dung_loi(405, 'Phương thức yêu cầu không được hỗ trợ.');
    }

    // Tên controller chỉ lấy từ routes/web.php (không lấy từ người dùng)
    $class = $definition['controller'];
    require_once __DIR__ . '/app/Controllers/' . $class . '.php';

    (new $class())->$action();
} catch (Throwable $e) {
    error_log($e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());

    http_response_code(500);

    // Trang lỗi 500 dạng thẻ (public/css/error.css); chi tiết lỗi chỉ hiện khi APP_DEBUG bật.
    $showDetails = APP_DEBUG;
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Đã xảy ra lỗi</title>
        <link rel="stylesheet" href="public/css/loi.css">
    </head>
    <body>
        <main class="error-card">
            <div class="error-icon">!</div>
            <p class="error-code">HTTP 500</p>
            <h1>Đã xảy ra lỗi</h1>
            <p class="error-message">Ứng dụng không thể xử lý yêu cầu. Vui lòng kiểm tra cấu hình và nhật ký lỗi PHP.</p>
            <?php if ($showDetails): ?>
                <section class="debug-panel">
                    <h2>Chi tiết dành cho nhà phát triển</h2>
                    <p><strong><?= htmlspecialchars(get_class($e), ENT_QUOTES, 'UTF-8') ?></strong></p>
                    <pre><?= htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') ?></pre>
                    <p class="debug-location"><?= htmlspecialchars($e->getFile(), ENT_QUOTES, 'UTF-8') ?> : <?= (int)$e->getLine() ?></p>
                </section>
            <?php endif; ?>
            <a class="back-link" href="index.php">Quay lại trang chủ</a>
        </main>
    </body>
    </html>
    <?php
}
