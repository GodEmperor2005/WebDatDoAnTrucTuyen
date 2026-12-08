
<?php
// Nạp Header chung của website
require __DIR__ . '/../layouts/header.php';
?>

<div class="quan-ly-nguyen-lieu">

    <h2>Quản lý nguyên liệu</h2>

    <!-- Form thêm nguyên liệu -->
    <div class="khung-form">

        <h3>Thêm nguyên liệu mới</h3>

        <form
            action="index.php?route=branch/ingredient-create"
            method="POST"
        >

            <?= csrf_field() ?>

            <label for="ten_nguyen_lieu">Tên nguyên liệu</label>

            <input
                type="text"
                id="ten_nguyen_lieu"
                name="ten_nguyen_lieu"
                maxlength="100"
                placeholder="Nhập tên nguyên liệu"
                required
            >

            <label for="don_vi_tinh">Đơn vị tính</label>

            <input
                type="text"
                id="don_vi_tinh"
                name="don_vi_tinh"
                maxlength="50"
                placeholder="Ví dụ: kg, gram, ml..."
                required
            >

            <label for="mo_ta">Mô tả</label>

            <textarea
                id="mo_ta"
                name="mo_ta"
                placeholder="Nhập mô tả nguyên liệu"
            ></textarea>

            <button type="submit">
                Thêm nguyên liệu
            </button>

        </form>

    </div>

    <!-- Danh sách nguyên liệu -->
    <div class="khung-danh-sach">

        <h3>Danh sách nguyên liệu</h3>

        <table>
            <thead>
                <tr>
                    <th>Mã</th>
                    <th>Tên nguyên liệu</th>
                    <th>Đơn vị tính</th>
                    <th>Mô tả</th>
                    <th>Thao tác</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($nguyenLieus)): ?>

                    <?php foreach ($nguyenLieus as $nguyenLieu): ?>

                        <tr>
                            <td>
                                <?= e((string)$nguyenLieu['ma_nguyen_lieu']) ?>
                            </td>

                            <td>
                                <?= e($nguyenLieu['ten_nguyen_lieu']) ?>
                            </td>

                            <td>
                                <?= e($nguyenLieu['don_vi_tinh']) ?>
                            </td>

                            <td>
                                <?= e($nguyenLieu['mo_ta'] ?? '') ?>
                            </td>

                            <td>

                                <a href="index.php?route=branch/ingredient-edit&id=<?= (int)$nguyenLieu['ma_nguyen_lieu'] ?>">
                                    Sửa
                                </a>

                                <form
                                    action="index.php?route=branch/ingredient-delete"
                                    method="POST"
                                    onsubmit="return confirm('Bạn có chắc chắn muốn xóa nguyên liệu này?');"
                                >

                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="ma_nguyen_lieu"
                                        value="<?= (int)$nguyenLieu['ma_nguyen_lieu'] ?>"
                                    >

                                    <button type="submit">
                                        Xóa
                                    </button>

                                </form>

                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">
                            Chưa có nguyên liệu nào.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

</div>

<?php
// Nạp Footer chung của website
require __DIR__ . '/../layouts/footer.php';
?>
