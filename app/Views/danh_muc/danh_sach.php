
<?php
// Nạp Header chung của website
require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<div class="quan-ly-danh-muc">

    <div class="heading-danh-muc">
        <h2>Quản lý danh mục món ăn</h2>

        <button type="button" class="btn btn-primary" id="btnMoPopup">
            + Thêm danh mục
        </button>
    </div>

    <!-- Popup thêm danh mục -->
    <div class="modal-overlay" id="popupThemDanhMuc" aria-hidden="true">

        <div class="modal-content">

            <div class="modal-header">
                <h3>Thêm danh mục mới</h3>

                <button type="button" id="btnDongPopup">
                    &times;
                </button>
            </div>

            <form
                action="index.php?route=branch/category-create"
                method="POST"
                class="modal-form"
            >

                <?= o_csrf() ?>

                <div class="form-group">
                    <label for="ten_danh_muc">Tên danh mục</label>

                    <input
                        type="text"
                        id="ten_danh_muc"
                        name="ten_danh_muc"
                        maxlength="100"
                        placeholder="Nhập tên danh mục"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="mo_ta">Mô tả</label>

                    <textarea
                        id="mo_ta"
                        name="mo_ta"
                        placeholder="Nhập mô tả danh mục"
                    ></textarea>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" id="btnHuyPopup">
                        Hủy
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Thêm danh mục
                    </button>
                </div>

            </form>

        </div>
    </div>

    <!-- Danh sách danh mục: giữ nguyên -->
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

                                    <?= o_csrf() ?>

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

<!-- JavaScript mở và đóng popup -->
<script>
(function () {

    const modal = document.getElementById('popupThemDanhMuc');

    const btnOpen = document.getElementById('btnMoPopup');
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

    btnOpen.addEventListener('click', moHopThoai);
    btnClose.addEventListener('click', dongHopThoai);
    btnCancel.addEventListener('click', dongHopThoai);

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

<?php
// Nạp Footer chung của website
require __DIR__ . '/../bo_cuc/chan_trang.php';
?>
