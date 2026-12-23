<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$user = $_SESSION['user'] ?? null;
$isBranchManager = $user && ($user['vai_tro'] ?? '') === 'quan_ly_chi_nhanh';

$currentRoute = $_GET['route'] ?? 'home';

// Thông báo (đọc một lần rồi tự xóa)
$flashSuccess = thong_bao('success');
$flashError = thong_bao('error');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Website Đặt Đồ Ăn</title>

    <link rel="stylesheet" href="public/css/giao-dien.css">
    <link rel="stylesheet" href="public/css/danh-muc.css">
    <link rel="stylesheet" href="public/css/nguyen-lieu.css">
    <link rel="stylesheet" href="public/css/cong-thuc.css">
</head>
<body>

<header class="main-header">
    <div class="container header-container">

        <a href="index.php" class="logo">
            Đặt Đồ Ăn
        </a>

        <nav class="main-nav">
            <?php if (!$isBranchManager): ?>
                <a href="index.php"
                   class="<?= $currentRoute === 'home' ? 'active' : '' ?>">
                    Trang chủ
                </a>

                <a href="index.php?route=products"
                   class="<?= $currentRoute === 'products' ? 'active' : '' ?>">
                    Thực đơn
                </a>

                <?php if ($user): ?>
                    <a href="index.php?route=cart"
                       class="<?= in_array($currentRoute, ['cart', 'checkout'], true) ? 'active' : '' ?>">
                        Giỏ hàng
                    </a>

                    <a href="index.php?route=orders"
                       class="<?= in_array($currentRoute, ['orders', 'order'], true) ? 'active' : '' ?>">
                        Đơn của tôi
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="index.php?route=branch/products"
                   class="<?= str_starts_with($currentRoute, 'branch/product') || $currentRoute === 'branch' ? 'active' : '' ?>">
                    Món ăn
                </a>

                <a href="index.php?route=branch/orders"
                   class="<?= str_starts_with($currentRoute, 'branch/order') ? 'active' : '' ?>">
                    Đơn hàng
                </a>

                <a href="index.php?route=branch/inventory"
                   class="<?= preg_match('#^branch/(inventory|import|export|ingredient-store)#', $currentRoute) ? 'active' : '' ?>">
                    Kho
                </a>

                <a href="index.php?route=branch/categories"
                   class="<?= str_starts_with($currentRoute, 'branch/categor') ? 'active' : '' ?>">
                    Danh mục
                </a>

                <a href="index.php?route=branch/ingredients"
                   class="<?= preg_match('#^branch/ingredient(s|-(create|edit|update|delete))$#', $currentRoute) ? 'active' : '' ?>">
                    Nguyên liệu
                </a>

                <a href="index.php?route=branch/recipes"
                   class="<?= str_starts_with($currentRoute, 'branch/recipe') ? 'active' : '' ?>">
                    Công thức
                </a>

                <a href="index.php?route=branch/revenue"
                   class="<?= $currentRoute === 'branch/revenue' ? 'active' : '' ?>">
                    Doanh thu
                </a>
            <?php endif; ?>
        </nav>

        <div class="header-account">
            <?php if ($user): ?>
                <span class="header-hello">
                    Xin chào,
                    <strong><?= e($user['ho_ten'] ?? 'Người dùng') ?></strong>
                </span>

                <!-- Đăng xuất phải là form POST kèm CSRF (AuthController::logout chỉ nhận POST) -->
                <form action="index.php?route=logout" method="POST" class="logout-form">
                    <?= o_csrf() ?>
                    <button type="submit" class="btn-logout">Đăng xuất</button>
                </form>
            <?php else: ?>
                <a href="index.php?route=login">Đăng nhập</a>
                <a href="index.php?route=register" class="btn btn-primary btn-sm">Đăng ký</a>
            <?php endif; ?>
        </div>

    </div>
</header>

<main class="main-content">
    <div class="container">

        <?php if ($flashSuccess): ?>
            <div class="alert alert-success">
                <?= e($flashSuccess) ?>
            </div>
        <?php endif; ?>

        <?php if ($flashError): ?>
            <div class="alert alert-danger">
                <?= e($flashError) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errorMessage)): ?>
            <div class="alert alert-danger">
                <?= e($errorMessage) ?>
            </div>
        <?php endif; ?>
