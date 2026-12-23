<?php
http_response_code(403);

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="section error-page">

    <div class="error-content">

        <h1>403</h1>

        <h2>Không có quyền truy cập</h2>

        <p>
            Bạn không có quyền xem trang này.
            Hãy đăng nhập bằng tài khoản phù hợp.
        </p>

        <a href="index.php" class="btn btn-primary">
            Quay về trang chủ
        </a>

    </div>

</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>
