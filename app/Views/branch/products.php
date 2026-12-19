<?php
$branch = $branch ?? [];
$products = $products ?? [];

require __DIR__ . '/../layouts/header.php';
?>

<section class="section">

    <div class="section-heading">
        <div>
            <h1>Quản lý thực đơn</h1>

            <p>
                Chi nhánh:
                <strong>
                    <?= htmlspecialchars($branch['ten_cua_hang'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </strong>
                · Trạng thái còn hàng/hết món tự động cập nhật theo tồn kho nguyên liệu.
            </p>
        </div>

        <a
            href="index.php?route=branch/product-create"
            class="btn btn-primary"
        >
            + Thêm món ăn
        </a>
    </div>

    <?php if (empty($products)): ?>

        <div class="empty-state">
            <p>Chi nhánh chưa có món ăn nào.</p>

            <a
                href="index.php?route=branch/product-create"
                class="btn btn-primary"
            >
                Thêm món ăn đầu tiên
            </a>
        </div>

    <?php else: ?>

        <div class="table-responsive">
            <table class="data-table">

                <thead>
                    <tr>
                        <th>Mã món</th>
                        <th>Hình ảnh</th>
                        <th>Tên món ăn</th>
                        <th>Danh mục</th>
                        <th>Giá bán</th>
                        <th>Trạng thái</th>
                        <th>Mô tả</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($products as $product): ?>

                        <tr>
                            <td>
                                <?= (int)($product['ma_mon_an'] ?? 0) ?>
                            </td>

                            <td>
                                <?php if (!empty($product['duong_dan_anh'])): ?>
                                    <img
                                        src="<?= htmlspecialchars($product['duong_dan_anh'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="Hình món ăn"
                                        class="table-product-image"
                                    >
                                <?php else: ?>
                                    <span class="text-muted">Chưa có ảnh</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($product['ten_mon_an'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($product['ten_danh_muc'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td class="nowrap">
                                <?= number_format((float)($product['gia_ban'] ?? 0), 0, ',', '.') ?> đ
                            </td>

                            <td>
                                <?php if ((int)($product['con_hang'] ?? 1) === 1): ?>
                                    <span class="badge badge-ok">Còn hàng</span>
                                <?php else: ?>
                                    <span class="badge badge-off">Hết món</span>
                                <?php endif; ?>
                            </td>

                            <td class="cell-desc">
                                <?= htmlspecialchars($product['mo_ta'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <div class="action-group">

                                    <a
                                        href="index.php?route=branch/recipes&ma_mon_an=<?= (int)($product['ma_mon_an'] ?? 0) ?>"
                                        class="btn btn-secondary btn-sm"
                                    >
                                        Công thức
                                    </a>

                                    <a
                                        href="index.php?route=branch/product-edit&id=<?= (int)($product['ma_mon_an'] ?? 0) ?>"
                                        class="btn btn-warning btn-sm"
                                    >
                                        Sửa
                                    </a>

                                    <form
                                        action="index.php?route=branch/product-delete"
                                        method="POST"
                                        onsubmit="return confirm('Bạn có chắc chắn muốn xóa món ăn này không?');"
                                    >
                                        <?= csrf_field() ?>

                                        <input
                                            type="hidden"
                                            name="ma_mon_an"
                                            value="<?= (int)($product['ma_mon_an'] ?? 0) ?>"
                                        >

                                        <button type="submit" class="btn btn-danger btn-sm">
                                            Xóa
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                </tbody>
            </table>
        </div>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>