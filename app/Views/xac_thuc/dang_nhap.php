<?php
$error = thong_bao('error');
$success = thong_bao('success');
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập</title>

    <link rel="stylesheet" href="public/css/xac-thuc.css">
</head>
<body>

<div class="auth-card">

    <h1>Đăng nhập</h1>

    <?php if ($error): ?>
        <div class="alert error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert success">
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?route=login">

        <?= o_csrf() ?>

        <label>Tên đăng nhập</label>
        <input
            type="text"
            name="ten_dang_nhap"
            maxlength="50"
            required
        >

        <label>Mật khẩu</label>
        <input
            type="password"
            name="mat_khau"
            required
        >

        <button type="submit">Đăng nhập</button>

    </form>

    <p>
        Chưa có tài khoản?
        <a href="index.php?route=register">Đăng ký</a>
    </p>

</div>

</body>
</html>
