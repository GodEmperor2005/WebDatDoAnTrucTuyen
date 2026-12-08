
<?php
require __DIR__ . '/../layouts/header.php';
?>

<div class="quan-ly-cong-thuc">

    <h2>Quản lý công thức món ăn</h2>

    <!-- Chọn món ăn -->
    <div class="khung-form">
        <h3>Chọn món ăn</h3>

        <form action="index.php" method="GET">
            <input type="hidden" name="route" value="branch/recipes">

            <label for="ma_mon_an">Món ăn:</label>

            <select name="ma_mon_an" id="ma_mon_an" required>
                <option value="">-- Chọn món ăn --</option>

                <?php foreach ($monAns as $mon): ?>
                    <option
                        value="<?= (int)$mon['ma_mon_an'] ?>"
                        <?= isset($maMonAn) && (int)$maMonAn === (int)$mon['ma_mon_an'] ? 'selected' : '' ?>
                    >
                        <?= e($mon['ten_mon_an']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="btn-tim">Xem công thức</button>
        </form>
    </div>

    <?php if (!empty($maMonAn)): ?>

        <!-- Form thêm nguyên liệu -->
        <div class="khung-form">
            <h3>Thêm nguyên liệu vào công thức</h3>

            <form action="index.php?route=branch/recipe-create" method="POST">

                <?= csrf_field() ?>

                <input
                    type="hidden"
                    name="ma_mon_an"
                    value="<?= (int)$maMonAn ?>"
                >

                <div class="form-group">
                    <label for="ma_nguyen_lieu">Nguyên liệu:</label>

                    <select name="ma_nguyen_lieu" id="ma_nguyen_lieu" required>
                        <option value="">-- Chọn nguyên liệu --</option>

                        <?php foreach ($nguyenLieus as $nguyenLieu): ?>
                            <option value="<?= (int)$nguyenLieu['ma_nguyen_lieu'] ?>">
                                <?= e($nguyenLieu['ten_nguyen_lieu']) ?>
                                (<?= e($nguyenLieu['don_vi_tinh']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="so_luong_tieu_hao">
                        Số lượng tiêu hao cho một phần:
                    </label>

                    <input
                        type="number"
                        name="so_luong_tieu_hao"
                        id="so_luong_tieu_hao"
                        min="0.01"
                        step="0.01"
                        required
                        placeholder="Ví dụ: 0.25"
                    >
                </div>

                <button type="submit" class="btn-them">
                    Thêm công thức
                </button>

            </form>
        </div>

        <!-- Danh sách công thức -->
        <div class="khung-danh-sach">
            <h3>Danh sách nguyên liệu trong công thức</h3>

            <?php if (!empty($congThucs)): ?>

                <div class="bang-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Mã công thức</th>
                                <th>Nguyên liệu</th>
                                <th>Đơn vị tính</th>
                                <th>Số lượng tiêu hao</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($congThucs as $congThuc): ?>
                                <tr>
                                    <td><?= (int)$congThuc['ma_cong_thuc'] ?></td>

                                    <td><?= e($congThuc['ten_nguyen_lieu']) ?></td>

                                    <td><?= e($congThuc['don_vi_tinh']) ?></td>

                                    <td>
                                        <?= e((string)$congThuc['so_luong_tieu_hao']) ?>
                                    </td>

                                    <td class="cot-thao-tac">

                                        <a
                                            href="index.php?route=branch/recipe-edit&id=<?= (int)$congThuc['ma_cong_thuc'] ?>"
                                            class="btn-sua"
                                        >
                                            Sửa
                                        </a>

                                        <form
                                            action="index.php?route=branch/recipe-delete"
                                            method="POST"
                                            onsubmit="return confirm('Bạn có chắc muốn xóa nguyên liệu này khỏi công thức?');"
                                        >
                                            <?= csrf_field() ?>

                                            <input
                                                type="hidden"
                                                name="ma_cong_thuc"
                                                value="<?= (int)$congThuc['ma_cong_thuc'] ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="ma_mon_an"
                                                value="<?= (int)$maMonAn ?>"
                                            >

                                            <button type="submit" class="btn-xoa">
                                                Xóa
                                            </button>
                                        </form>

                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>

                <p class="thong-bao-trong">
                    Món ăn này chưa có nguyên liệu trong công thức.
                </p>

            <?php endif; ?>
        </div>

    <?php endif; ?>

</div>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
