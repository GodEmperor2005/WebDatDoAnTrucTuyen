<?php
http_response_code(419);

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="section error-page">

    <div class="error-content">

        <h1>419</h1>

        <h2>Phiên làm việc đã hết hạn</h2>

        <p>
            Yêu cầu không hợp lệ hoặc trang đã mở quá lâu.
            Vui lòng tải lại trang rồi thử lại.
        </p>

        <a href="index.php" class="btn btn-primary">
            Quay về trang chủ
        </a>

    </div>

</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>
