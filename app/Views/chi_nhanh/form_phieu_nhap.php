<?php
$branch = $branch ?? [];
$ingredients = $ingredients ?? [];
$old = $old ?? [];

// Số dòng hiển thị: ít nhất 5, hoặc bằng số dòng đã nhập trước đó
$oldIds = $old['ma_nguyen_lieu'] ?? [];
$rowCount = max(5, count($oldIds));

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="section">

    <div class="form-container form-wide">

        <h1>Lập phiếu nhập kho</h1>

        <p class="text-muted">
            Chi nhánh: <strong><?= e($branch['ten_cua_hang'] ?? '') ?></strong>.
            Bỏ trống các dòng không dùng. Tồn kho tăng đúng theo số lượng nhập.
        </p>

        <form action="index.php?route=branch/import-store" method="POST" class="data-form">

            <?= csrf_field() ?>

            <div class="form-group">
                <label for="nha_cung_cap">Nhà cung cấp</label>

                <input type="text" id="nha_cung_cap" name="nha_cung_cap" maxlength="150"
                       value="<?= e($old['nha_cung_cap'] ?? '') ?>" placeholder="Không bắt buộc">
            </div>

            <div class="table-responsive">
                <table class="data-table" id="import-lines">

                    <thead>
                        <tr>
                            <th>Nguyên liệu</th>
                            <th>Số lượng</th>
                            <th>Đơn giá nhập (VNĐ)</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php for ($i = 0; $i < $rowCount; $i++): ?>
                            <?php $selected = (string)($oldIds[$i] ?? ''); ?>

                            <tr>
                                <td>
                                    <select name="ma_nguyen_lieu[]">
                                        <option value="">-- Chọn nguyên liệu --</option>

                                        <?php foreach ($ingredients as $ingredient): ?>
                                            <option value="<?= (int)$ingredient['ma_nguyen_lieu'] ?>"
                                                <?= $selected === (string)$ingredient['ma_nguyen_lieu'] ? 'selected' : '' ?>>
                                                <?= e($ingredient['ten_nguyen_lieu']) ?> (<?= e($ingredient['don_vi_tinh']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>

                                <td>
                                    <input type="text" name="so_luong[]" inputmode="decimal" placeholder="0"
                                           value="<?= e($old['so_luong'][$i] ?? '') ?>">
                                </td>

                                <td>
                                    <input type="text" name="don_gia[]" inputmode="numeric" placeholder="0"
                                           value="<?= e($old['don_gia'][$i] ?? '') ?>">
                                </td>
                            </tr>
                        <?php endfor; ?>
                    </tbody>

                </table>
            </div>

            <p>
                <button type="button" class="btn btn-secondary btn-sm" id="add-row">+ Thêm dòng</button>
            </p>

            <div class="form-group">
                <label for="ghi_chu">Ghi chú</label>

                <textarea id="ghi_chu" name="ghi_chu" rows="2" maxlength="500"
                          placeholder="Không bắt buộc"><?= e($old['ghi_chu'] ?? '') ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Lưu phiếu nhập</button>

                <a href="index.php?route=branch/inventory" class="btn btn-secondary">Quay lại</a>
            </div>

        </form>

    </div>

</section>

<script>
    // Thêm một dòng nhập mới bằng cách sao chép dòng cuối
    document.getElementById('add-row').addEventListener('click', function () {
        var body = document.querySelector('#import-lines tbody');
        var row = body.lastElementChild.cloneNode(true);

        row.querySelectorAll('input').forEach(function (input) { input.value = ''; });
        row.querySelectorAll('select').forEach(function (select) { select.selectedIndex = 0; });

        body.appendChild(row);
    });
</script>

<?php require __DIR__ . '/../bo_cuc/cuoi_trang.php'; ?>
