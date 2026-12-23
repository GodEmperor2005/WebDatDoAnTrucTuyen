
<?php
// Nạp Header chung của website
require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<div class="quan-ly-danh-muc">

    <h2>Cập nhật danh mục</h2>

    <div class="khung-form">

        <h3>Thông tin danh mục</h3>

        <form
            action="index.php?route=branch/category-update"
            method="POST"
        >

            <?= o_csrf() ?>

            <input
                type="hidden"
                name="ma_danh_muc"
                value="<?= (int)$danhMuc['ma_danh_muc'] ?>"
            >

            <label for="ten_danh_muc">Tên danh mục</label>

            <input
                type="text"
                id="ten_danh_muc"
                name="ten_danh_muc"
                value="<?= e($danhMuc['ten_danh_muc']) ?>"
                maxlength="100"
                required
            >

            <label for="mo_ta">Mô tả</label>

            <textarea
                id="mo_ta"
                name="mo_ta"
                placeholder="Nhập mô tả danh mục"
            ><?= e($danhMuc['mo_ta'] ?? '') ?></textarea>

            <button type="submit">
                Lưu thay đổi
            </button>

            <a href="index.php?route=branch/categories">
                Quay lại
            </a>

        </form>

    </div>

</div>

<?php
// Nạp Footer chung của website
require __DIR__ . '/../bo_cuc/chan_trang.php';
?>
