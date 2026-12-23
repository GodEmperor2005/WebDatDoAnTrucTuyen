<?php
// Khởi tạo dữ liệu mặc định để tránh Undefined variable.
$branch = $branch ?? null;
$products = $products ?? [];
$categories = $categories ?? [];
$keyword = $keyword ?? '';
$categoryId = $categoryId ?? null;

$currentUser = nguoi_dung_hien_tai();
$isLoggedIn = $currentUser !== null;
$isCustomer = $isLoggedIn && ($currentUser['vai_tro'] ?? '') === 'khach_hang';

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="section">

    <div class="section-heading">
        <div>
            <h1>Thực đơn món ăn</h1>

            <?php if ($branch): ?>
                <p>
                    Cửa hàng:
                    <strong>
                        <?= htmlspecialchars($branch['ten_cua_hang'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </strong>
                </p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tìm kiếm món ăn -->
    <form action="index.php" method="GET" class="search-form">
        <input type="hidden" name="route" value="products">

        <?php if ($branch): ?>
            <input
                type="hidden"
                name="branch_id"
                value="<?= (int)$branch['ma_cua_hang'] ?>"
            >
        <?php endif; ?>

        <?php if ($categoryId): ?>
            <input type="hidden" name="category_id" value="<?= (int)$categoryId ?>">
        <?php endif; ?>

        <input
            type="text"
            name="keyword"
            placeholder="Nhập tên món ăn cần tìm..."
            value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8') ?>"
        >

        <button type="submit" class="btn btn-primary">
            Tìm kiếm
        </button>
    </form>

    <!-- Lọc danh mục -->
    <div class="category-list">
        <a
            href="index.php?route=products<?= $branch ? '&branch_id=' . (int)$branch['ma_cua_hang'] : '' ?>"
            class="category-item <?= !$categoryId ? 'active' : '' ?>"
        >
            Tất cả
        </a>

        <?php foreach ($categories as $category): ?>
            <a
                href="index.php?route=products&category_id=<?= (int)($category['ma_danh_muc'] ?? 0) ?><?= $branch ? '&branch_id=' . (int)$branch['ma_cua_hang'] : '' ?>"
                class="category-item <?= (int)$categoryId === (int)($category['ma_danh_muc'] ?? 0) ? 'active' : '' ?>"
            >
                <?= htmlspecialchars($category['ten_danh_muc'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Danh sách món -->
    <div class="product-grid">

        <?php if (empty($products)): ?>

            <p>Không tìm thấy món ăn phù hợp.</p>

        <?php else: ?>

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

                        <p class="product-desc">
                            <?= htmlspecialchars($product['mo_ta'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <strong class="product-price">
                            <?= number_format((float)($product['gia_ban'] ?? 0), 0, ',', '.') ?> đ
                        </strong>

                        <p class="product-store">
                            <a href="index.php?route=products&branch_id=<?= (int)($product['ma_cua_hang'] ?? 0) ?>">
                                <?= htmlspecialchars($product['ten_cua_hang'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </p>

                        <?php if ($isCustomer): ?>
                            <form action="index.php?route=cart-add" method="POST" class="add-to-cart-form">
                                <?= o_csrf() ?>

                                <input
                                    type="hidden"
                                    name="ma_mon_an"
                                    value="<?= (int)($product['ma_mon_an'] ?? 0) ?>"
                                >

                                <input
                                    type="number"
                                    name="so_luong"
                                    value="1"
                                    min="1"
                                    max="99"
                                    class="qty-input"
                                    aria-label="Số lượng"
                                >

                                <button type="submit" class="btn btn-primary">
                                    Thêm vào giỏ
                                </button>
                            </form>
                        <?php elseif (!$isLoggedIn): ?>
                            <a href="index.php?route=login" class="btn btn-secondary">
                                Đăng nhập để đặt món
                            </a>
                        <?php endif; ?>

                    </div>
                </article>
            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>