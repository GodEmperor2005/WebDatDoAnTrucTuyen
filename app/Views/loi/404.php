<?php
http_response_code(404);

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="section error-page">

    <div class="error-content">

        <h1>404</h1>

        <h2>Không tìm thấy trang</h2>

        <p>
            Trang bạn đang truy cập không tồn tại hoặc dữ liệu đã bị xóa.
        </p>

        <a href="index.php" class="btn btn-primary">
            Quay về trang chủ
        </a>

    </div>

</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>