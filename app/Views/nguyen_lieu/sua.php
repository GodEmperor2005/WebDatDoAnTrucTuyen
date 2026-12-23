
<?php
// Nạp Header chung của website
require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<div class="quan-ly-nguyen-lieu">

    <h2>Chỉnh sửa nguyên liệu</h2>

    <div class="khung-form">

        <h3>Cập nhật thông tin nguyên liệu</h3>

        <form
            action="index.php?route=branch/ingredient-update"
            method="POST"
        >

            <?= o_csrf() ?>

            <input
                type="hidden"
                name="ma_nguyen_lieu"
                value="<?= (int)$nguyenLieu['ma_nguyen_lieu'] ?>"
            >

            <label for="ten_nguyen_lieu">Tên nguyên liệu</label>

            <input
                type="text"
                id="ten_nguyen_lieu"
                name="ten_nguyen_lieu"
                maxlength="100"
                value="<?= e($nguyenLieu['ten_nguyen_lieu']) ?>"
                required
            >

            <label for="don_vi_tinh">Đơn vị tính</label>

            <input
                type="text"
                id="don_vi_tinh"
                name="don_vi_tinh"
                maxlength="50"
                value="<?= e($nguyenLieu['don_vi_tinh']) ?>"
                required
            >

            <label for="mo_ta">Mô tả</label>

            <textarea
                id="mo_ta"
                name="mo_ta"
            ><?= e($nguyenLieu['mo_ta'] ?? '') ?></textarea>

            <button type="submit">
                Lưu thay đổi
            </button>

            <a href="index.php?route=branch/ingredients">
                Quay lại
            </a>

        </form>

    </div>

</div>

<?php
// Nạp Footer chung của website
require __DIR__ . '/../bo_cuc/chan_trang.php';
?>
