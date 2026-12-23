<?php
$ingredients = $ingredients ?? [];

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="section">

    <div class="section-heading">
        <div>
            <h1>Lập phiếu xuất kho thủ công</h1>
            <p>Ghi nhận nguyên liệu hết hạn, hư hỏng, hao hụt hoặc xuất khác.</p>
        </div>

        <a href="index.php?route=branch/inventory" class="btn btn-secondary">← Quay lại kho</a>
    </div>

    <div class="panel">
        <form action="index.php?route=branch/export-store" method="POST">
            <?= o_csrf() ?>

            <div class="form-group" style="margin-bottom:16px;">
                <label for="loai_xuat"><strong>Lý do / Loại xuất:</strong></label>
                <select name="loai_xuat" id="loai_xuat" required style="width:100%; padding:8px; margin-top:6px;">
                    <option value="het_han">Hết hạn sử dụng</option>
                    <option value="hu_hong">Hư hỏng</option>
                    <option value="bo_di">Bỏ đi / Hao hụt</option>
                    <option value="thu_cong">Xuất thủ công khác</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom:20px;">
                <label for="ghi_chu"><strong>Ghi chú chi tiết:</strong></label>
                <textarea name="ghi_chu" id="ghi_chu" rows="3" maxlength="500"
                          placeholder="Ví dụ: Thịt bò hết hạn ngày 19/12..."
                          style="width:100%; padding:8px; margin-top:6px;"></textarea>
            </div>

            <h2 class="panel-title">Danh sách nguyên liệu xuất</h2>

            <div class="table-responsive" style="margin-bottom:12px;">
                <table class="data-table" id="export-lines">
                    <thead>
                        <tr>
                            <th>Nguyên liệu (Tồn hiện tại)</th>
                            <th style="width:200px;">Số lượng xuất</th>
                            <th style="width:60px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <select name="ma_nguyen_lieu[]" style="width:100%; padding:8px;" required>
                                    <option value="">-- Chọn nguyên liệu --</option>
                                    <?php foreach ($ingredients as $ing): ?>
                                        <option value="<?= (int)$ing['ma_nguyen_lieu'] ?>">
                                            <?= e($ing['ten_nguyen_lieu']) ?> (Tồn: <?= e(dinh_dang_so_luong($ing['so_luong_ton'])) ?> <?= e($ing['don_vi_tinh']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <input type="number" name="so_luong[]" step="0.01" min="0.01" placeholder="0.00" style="width:100%; padding:8px;" required>
                            </td>
                            <td style="text-align:center;">
                                <button type="button" class="btn btn-danger btn-sm btn-remove-line" title="Xóa dòng">X</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-top:16px;">
                <button type="button" id="add-line" class="btn btn-secondary">+ Thêm dòng nguyên liệu</button>
                <button type="submit" class="btn btn-primary">Lưu phiếu xuất</button>
            </div>
        </form>
    </div>

</section>

<script>
const tbody = document.querySelector('#export-lines tbody');

document.getElementById('add-line').addEventListener('click', function () {
    const firstRow = tbody.querySelector('tr');
    const newRow = firstRow.cloneNode(true);
    newRow.querySelector('select').value = '';
    newRow.querySelector('input').value = '';
    tbody.appendChild(newRow);
});

tbody.addEventListener('click', function (e) {
    if (e.target.classList.contains('btn-remove-line')) {
        if (tbody.querySelectorAll('tr').length <= 1) {
            alert('Phiếu xuất cần ít nhất 1 dòng nguyên liệu.');
            return;
        }
        e.target.closest('tr').remove();
    }
});
</script>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>