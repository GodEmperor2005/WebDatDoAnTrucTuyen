
<?php
require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<div class="quan-ly-cong-thuc">

    <div class="khung-form">
        <h2>Chỉnh sửa công thức món ăn</h2>

        <form action="index.php?route=branch/recipe-update" method="POST">

            <?= o_csrf() ?>

            <input
                type="hidden"
                name="ma_cong_thuc"
                value="<?= (int)$congThuc['ma_cong_thuc'] ?>"
            >

            <input
                type="hidden"
                name="ma_mon_an"
                value="<?= (int)$congThuc['ma_mon_an'] ?>"
            >

            <div class="form-group">
                <label>Món ăn:</label>

                <input
                    type="text"
                    value="<?= e($congThuc['ten_mon_an']) ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label>Nguyên liệu:</label>

                <input
                    type="text"
                    value="<?= e($congThuc['ten_nguyen_lieu']) ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label for="so_luong_tieu_hao">
                    Số lượng tiêu hao cho một phần:
                </label>

                <input
                    type="number"
                    name="so_luong_tieu_hao"
                    id="so_luong_tieu_hao"
                    value="<?= e((string)$congThuc['so_luong_tieu_hao']) ?>"
                    min="0.01"
                    step="0.01"
                    required
                >

                <small>
                    Đơn vị tính: <?= e($congThuc['don_vi_tinh']) ?>
                </small>
            </div>

            <div class="nhom-nut">
                <button type="submit" class="btn-sua">
                    Lưu thay đổi
                </button>

                <a
                    href="index.php?route=branch/recipes&ma_mon_an=<?= (int)$congThuc['ma_mon_an'] ?>"
                    class="btn-quay-lai"
                >
                    Quay lại
                </a>
            </div>

        </form>
    </div>

</div>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>
