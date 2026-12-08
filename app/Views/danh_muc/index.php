
<?php
// Nạp Header chung của website
require __DIR__ . '/../layouts/header.php';
?>

<div class="quan-ly-danh-muc">

    <h2>Quản lý danh mục món ăn</h2>

    <!-- Form thêm danh mục -->
    <div class="khung-form">

        <h3>Thêm danh mục mới</h3>

        <form
            action="index.php?route=branch/category-create"
            method="POST"
        >

            <?= csrf_field() ?>

            <label for="ten_danh_muc">Tên danh mục</label>

            <input
                type="text"
                id="ten_danh_muc"
                name="ten_danh_muc"
                maxlength="100"
                placeholder="Nhập tên danh mục"
                required
            >

            <label for="mo_ta">Mô tả</label>

            <textarea
                id="mo_ta"
                name="mo_ta"
                placeholder="Nhập mô tả danh mục"
            ></textarea>

            <button type="submit">
                Thêm danh mục
            </button>

        </form>

    </div>

    <!-- Danh sách danh mục -->
    <div class="khung-danh-sach">

        <h3>Danh sách danh mục</h3>

        <table>
            <thead>
                <tr>
                    <th>Mã</th>
                    <th>Tên danh mục</th>
                    <th>Mô tả</th>
                    <th>Thao tác</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($danhMucs)): ?>

                    <?php foreach ($danhMucs as $danhMuc): ?>

                        <tr>
                            <td>
                                <?= e((string)$danhMuc['ma_danh_muc']) ?>
                            </td>

                            <td>
                                <?= e($danhMuc['ten_danh_muc']) ?>
                            </td>

                            <td>
                                <?= e($danhMuc['mo_ta'] ?? '') ?>
                            </td>

                            <td>

                                <a href="index.php?route=branch/category-edit&id=<?= (int)$danhMuc['ma_danh_muc'] ?>">
                                    Sửa
                                </a>

                                <form
                                    action="index.php?route=branch/category-delete"
                                    method="POST"
                                    onsubmit="return confirm('Bạn có chắc chắn muốn xóa danh mục này?');"
                                >

                                    <?= csrf_field() ?>

                                    <input
                                        type="hidden"
                                        name="ma_danh_muc"
                                        value="<?= (int)$danhMuc['ma_danh_muc'] ?>"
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
                        <td colspan="4">
                            Chưa có danh mục nào.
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
