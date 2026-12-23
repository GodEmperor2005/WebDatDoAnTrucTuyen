
<?php
// Nạp Header chung của website
require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<div class="quan-ly-nguyen-lieu">

    <div class="heading-nguyen-lieu">
        <h2>Quản lý nguyên liệu</h2>

        <button type="button" class="btn btn-primary" id="btnMoPopupNguyenLieu">
            + Thêm nguyên liệu
        </button>
    </div>

    <!-- Popup thêm nguyên liệu -->
    <div class="modal-overlay" id="popupThemNguyenLieu" aria-hidden="true">

        <div class="modal-content">

            <div class="modal-header">
                <h3>Thêm nguyên liệu mới</h3>

                <button type="button" id="btnDongPopupNguyenLieu">
                    &times;
                </button>
            </div>

            <form
                action="index.php?route=branch/ingredient-create"
                method="POST"
                class="modal-form"
            >

                <?= o_csrf() ?>

                <div class="form-group">
                    <label for="ten_nguyen_lieu">Tên nguyên liệu</label>

                    <input
                        type="text"
                        id="ten_nguyen_lieu"
                        name="ten_nguyen_lieu"
                        maxlength="100"
                        placeholder="Nhập tên nguyên liệu"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="don_vi_tinh">Đơn vị tính</label>

                    <input
                        type="text"
                        id="don_vi_tinh"
                        name="don_vi_tinh"
                        maxlength="50"
                        placeholder="Ví dụ: kg, gram, ml..."
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="mo_ta">Mô tả</label>

                    <textarea
                        id="mo_ta"
                        name="mo_ta"
                        placeholder="Nhập mô tả nguyên liệu"
                    ></textarea>
                </div>

                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        id="btnHuyPopupNguyenLieu"
                    >
                        Hủy
                    </button>

                    <button type="submit" class="btn btn-primary">
                        Thêm nguyên liệu
                    </button>

                </div>

            </form>

        </div>
    </div>

    <!-- Danh sách nguyên liệu: giữ nguyên -->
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

                                    <?= o_csrf() ?>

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

<!-- JavaScript mở và đóng popup -->
<script>
(function () {

    const modal = document.getElementById('popupThemNguyenLieu');

    if (!modal) return;

    const btnOpen = document.getElementById('btnMoPopupNguyenLieu');
    const btnClose = document.getElementById('btnDongPopupNguyenLieu');
    const btnCancel = document.getElementById('btnHuyPopupNguyenLieu');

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
