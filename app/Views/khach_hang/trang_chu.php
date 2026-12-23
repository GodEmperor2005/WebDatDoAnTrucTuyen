<?php
// Bảo đảm các biến luôn là mảng trước khi lặp.
$branches = $branches ?? [];
$categories = $categories ?? [];
$products = $products ?? [];

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="hero">
    <div class="hero-content">
        <h1>Đặt món ngon, giao tận nơi</h1>
        <p>Khám phá thực đơn và lựa chọn món ăn yêu thích của bạn.</p>

        <a href="index.php?route=products" class="btn btn-primary">
            Xem thực đơn
        </a>
    </div>
</section>

<!-- Danh sách chi nhánh -->
<section class="section">
    <div class="section-heading">
        <h2>Danh sách cửa hàng</h2>
    </div>

    <?php if (empty($branches)): ?>
        <p>Hiện chưa có cửa hàng nào.</p>
    <?php else: ?>
        <div class="card-grid">

            <?php foreach ($branches as $branch): ?>
                <article class="branch-card">

                    <h3>
                        <?= htmlspecialchars($branch['ten_cua_hang'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </h3>

                    <p>
                        Địa chỉ:
                        <?= htmlspecialchars($branch['dia_chi'] ?? 'Chưa cập nhật', ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <p>
                        Điện thoại:
                        <?= htmlspecialchars($branch['so_dien_thoai'] ?? 'Chưa cập nhật', ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <a
                        href="index.php?route=products&branch_id=<?= (int)($branch['ma_cua_hang'] ?? 0) ?>"
                        class="btn btn-primary"
                    >
                        Xem thực đơn
                    </a>

                </article>
            <?php endforeach; ?>

        </div>
    <?php endif; ?>
</section>

<!-- Danh sách danh mục -->
<section class="section">
    <div class="section-heading">
        <h2>Danh mục món ăn</h2>
    </div>

    <?php if (empty($categories)): ?>
        <p>Chưa có danh mục món ăn.</p>
    <?php else: ?>
        <div class="category-list">

            <?php foreach ($categories as $category): ?>
                <a
                    class="category-item"
                    href="index.php?route=products&category_id=<?= (int)($category['ma_danh_muc'] ?? 0) ?>"
                >
                    <?= htmlspecialchars($category['ten_danh_muc'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>

        </div>
    <?php endif; ?>
</section>

<!-- Món ăn -->
<section class="section">
    <div class="section-heading">
        <h2>Món ăn nổi bật</h2>

        <a href="index.php?route=products">
            Xem tất cả
        </a>
    </div>

    <?php if (empty($products)): ?>
        <p>Hiện chưa có món ăn nào.</p>
    <?php else: ?>
        <div class="product-grid">

            <?php foreach ($products as $product): ?>
                <article class="product-card">

                    <?php if (!empty($product['duong_dan_anh'])): ?>
                        <img
                            src="<?= htmlspecialchars($product['duong_dan_anh'], ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($product['ten_mon_an'] ?? 'Món ăn', ENT_QUOTES, 'UTF-8') ?>"
                            class="product-image"
                        >
                    <?php else: ?>
                        <div class="product-image-placeholder">
                            Chưa có hình ảnh
                        </div>
                    <?php endif; ?>

                    <div class="product-info">
                        <h3>
                            <?= htmlspecialchars($product['ten_mon_an'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </h3>

                        <p class="product-store">
                            <?= htmlspecialchars($product['ten_cua_hang'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <p class="product-desc">
                            <?= htmlspecialchars($product['mo_ta'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <strong class="product-price">
                            <?= number_format((float)($product['gia_ban'] ?? 0), 0, ',', '.') ?> đ
                        </strong>

                        <a
                            href="index.php?route=products&branch_id=<?= (int)($product['ma_cua_hang'] ?? 0) ?>"
                            class="btn btn-primary"
                        >
                            Xem tại cửa hàng
                        </a>
                    </div>

                </article>
            <?php endforeach; ?>

        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>