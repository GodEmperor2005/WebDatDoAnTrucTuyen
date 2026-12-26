<?php
$branch = $branch ?? [];
$products = $products ?? [];
$categories = $categories ?? [];

require __DIR__ . '/../bo_cuc/header.php';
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

        <button type="button" class="btn btn-primary js-open-add-modal">
            + Thêm món ăn
        </button>
    </div>

    <?php if (empty($products)): ?>

        <div class="empty-state">
            <p>Chi nhánh chưa có món ăn nào.</p>

            <button type="button" class="btn btn-primary js-open-add-modal">
                Thêm món ăn đầu tiên
            </button>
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
<div id="popupThemMon" class="modal-overlay" aria-hidden="true">

    <div class="modal-content">

        <div class="modal-header">
            <h2>Thêm món ăn mới</h2>

            <button type="button" id="btnDongPopup">
                &times;
            </button>
        </div>

        <form
            class="modal-form"
            action="index.php?route=branch/product-store"
            method="POST"
            enctype="multipart/form-data"
        >

            <?= csrf_field() ?>

            <div class="form-group">
                <label>Tên món ăn</label>
                <input type="text" name="ten_mon_an" required>
            </div>

            <div class="form-group">
                <label>Danh mục</label>
                <select name="ma_danh_muc" required>
                    <option value="">-- Chọn danh mục --</option>

                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int)$category['ma_danh_muc'] ?>">
                            <?= e($category['ten_danh_muc']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label>Giá bán (VNĐ)</label>
                <input type="number" name="gia_ban" min="0" required>
            </div>

            <div class="form-group">
                <label>Mô tả</label>
                <textarea name="mo_ta"></textarea>
            </div>

            <div class="form-group">
                <label>Hình ảnh món ăn</label>
                <input
                    type="file"
                    name="hinh_anh"
                    accept="image/jpeg,image/png,image/webp"
                >
            </div>

            <div class="form-group">
                <label>
                    <input type="checkbox" name="con_hang" checked>
                    Còn hàng
                </label>
            </div>

            <div class="modal-footer">
                <button type="button" id="btnHuyPopup">
                    Hủy
                </button>

                <button type="submit" class="btn btn-primary">
                    Thêm món ăn
                </button>
            </div>

        </form>

    </div>
</div>
<script>
(function () {
    const modal = document.getElementById('popupThemMon');

    if (!modal) return;

    const openButtons = document.querySelectorAll('.js-open-add-modal');
    const btnClose = document.getElementById('btnDongPopup');
    const btnCancel = document.getElementById('btnHuyPopup');

    function moHopThoai() {
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
    }

    function dongHopThoai() {
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
    }

    openButtons.forEach(function (button) {
        button.addEventListener('click', moHopThoai);
    });

    if (btnClose) {
        btnClose.addEventListener('click', dongHopThoai);
    }

    if (btnCancel) {
        btnCancel.addEventListener('click', dongHopThoai);
    }

    modal.addEventListener('click', function (event) {
        if (event.target === modal) {
            dongHopThoai();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            dongHopThoai();
        }
    });
})();
</script>

<?php require __DIR__ . '/../bo_cuc/footer.php'; ?>