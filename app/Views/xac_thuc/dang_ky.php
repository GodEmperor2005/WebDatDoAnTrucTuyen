<?php
$error = thong_bao('error');
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký tài khoản</title>

    <link rel="stylesheet" href="public/css/xac-thuc.css">
</head>
<body>

<div class="auth-card">

    <h1>Đăng ký tài khoản</h1>

    <?php if ($error): ?>
        <div class="alert error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="index.php?route=register">

        <?= o_csrf() ?>

        <label>Họ tên</label>
        <input
            type="text"
            name="ho_ten"
            maxlength="100"
            required
        >

        <label>Số điện thoại</label>
        <input
            type="text"
            name="so_dien_thoai"
            maxlength="20"
            required
        >

        <label>Email</label>
        <input
            type="email"
            name="email"
            maxlength="100"
        >

        <label>Tên đăng nhập</label>
        <input
            type="text"
            name="ten_dang_nhap"
            minlength="4"
            maxlength="50"
            required
        >

        <label>Mật khẩu</label>
        <input
            type="password"
            name="mat_khau"
            minlength="8"
            required
        >

        <button type="submit">Đăng ký</button>

    </form>

    <p>
        Đã có tài khoản?
        <a href="index.php?route=login">Đăng nhập</a>
    </p>

</div>

</body>
</html>
