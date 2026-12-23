<?php
$branch = $branch ?? [];
$ingredients = $ingredients ?? [];
$imports = $imports ?? [];
$exports = $exports ?? [];

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="section">

    <div class="section-heading">
        <div>
            <h1>Kho nguyên liệu</h1>

            <p>
                Chi nhánh: <strong><?= e($branch['ten_cua_hang'] ?? '') ?></strong>.
                Tồn kho = tổng nhập − tổng xuất.
            </p>
        </div>

        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="index.php?route=branch/import-create" class="btn btn-primary">+ Lập phiếu nhập</a>
            <a href="index.php?route=branch/export-create" class="btn btn-danger" style="background:#dc3545; color:#fff;">- Lập phiếu xuất thủ công</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table">

            <thead>
                <tr>
                    <th>Nguyên liệu</th>
                    <th>Đơn vị</th>
                    <th>Tổng nhập</th>
                    <th>Tổng xuất</th>
                    <th>Tồn kho</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($ingredients)): ?>
                    <tr><td colspan="5" class="text-muted">Chưa có nguyên liệu nào trong danh mục.</td></tr>
                <?php endif; ?>

                <?php foreach ($ingredients as $ingredient): ?>
                    <?php $stock = (float)$ingredient['so_luong_ton']; ?>

                    <tr>
                        <td><strong><?= e($ingredient['ten_nguyen_lieu'] ?? '') ?></strong></td>
                        <td><?= e($ingredient['don_vi_tinh'] ?? '') ?></td>
                        <td><?= e(dinh_dang_so_luong($ingredient['tong_nhap'])) ?></td>
                        <td><?= e(dinh_dang_so_luong($ingredient['tong_xuat'])) ?></td>
                        <td>
                            <span class="badge <?= $stock <= 0 ? 'badge-cancel' : ($stock < 5 ? 'badge-pending' : 'badge-ok') ?>">
                                <?= e(dinh_dang_so_luong($stock)) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        </table>
    </div>

    <div class="panel">
        <h2 class="panel-title">Thêm nguyên liệu vào danh mục</h2>

        <form action="index.php?route=branch/ingredient-store" method="POST" class="inline-form form-wrap">
            <?= o_csrf() ?>

            <input type="text" name="ten_nguyen_lieu" maxlength="100" required placeholder="Tên nguyên liệu">
            <input type="text" name="don_vi_tinh" maxlength="20" required placeholder="Đơn vị (kg, hộp...)" class="input-sm">
            <input type="text" name="mo_ta" maxlength="500" placeholder="Mô tả (không bắt buộc)">

            <button type="submit" class="btn btn-secondary">Thêm</button>
        </form>

        <p class="form-hint">Danh mục nguyên liệu dùng chung cho mọi chi nhánh; tồn kho thì tính riêng cho từng chi nhánh.</p>
    </div>

</section>

<section class="section">

    <div class="section-heading">
        <h2>Phiếu nhập gần đây</h2>
    </div>

    <?php if (empty($imports)): ?>
        <div class="empty-state"><p>Chưa có phiếu nhập nào.</p></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Ngày nhập</th>
                        <th>Nhà cung cấp</th>
                        <th>Người lập</th>
                        <th>Tổng tiền</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($imports as $import): ?>
                        <tr>
                            <td>PN<?= (int)$import['ma_phieu_nhap'] ?></td>
                            <td class="nowrap"><?= e(dinh_dang_thoi_gian($import['ngay_nhap'] ?? '')) ?></td>
                            <td><?= e($import['nha_cung_cap'] ?? '—') ?></td>
                            <td><?= e($import['nguoi_tao'] ?? '—') ?></td>
                            <td class="nowrap"><strong><?= dinh_dang_tien($import['tong_tien']) ?></strong></td>
                            <td>
                                <a href="index.php?route=branch/import-show&id=<?= (int)$import['ma_phieu_nhap'] ?>"
                                   class="btn btn-secondary btn-sm">Chi tiết</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

</section>

<section class="section">

    <div class="section-heading">
        <div>
            <h2>Phiếu xuất gần đây</h2>
            <p>Gồm phiếu xuất tự động khi giao hàng thành công (theo công thức món) và phiếu xuất thủ công (hết hạn, hư hỏng, bỏ đi).</p>
        </div>
    </div>

    <?php if (empty($exports)): ?>
        <div class="empty-state"><p>Chưa có phiếu xuất nào.</p></div>
    <?php else: ?>
        <?php
        $loaiLabels = [
            'tu_dong'  => 'Tự động (Đơn hàng)',
            'het_han'  => 'Hết hạn',
            'hu_hong'  => 'Hư hỏng',
            'bo_di'    => 'Bỏ đi',
            'thu_cong' => 'Thủ công',
        ];
        ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Ngày xuất</th>
                        <th>Loại xuất</th>
                        <th>Đơn hàng</th>
                        <th>Số nguyên liệu</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($exports as $export): ?>
                        <?php $loai = $export['loai_xuat'] ?? 'tu_dong'; ?>
                        <tr>
                            <td>PX<?= (int)$export['ma_phieu_xuat'] ?></td>
                            <td class="nowrap"><?= e(dinh_dang_thoi_gian($export['ngay_xuat'] ?? '')) ?></td>
                            <td>
                                <span class="badge <?= $loai === 'tu_dong' ? 'badge-ok' : 'badge-pending' ?>">
                                    <?= e($loaiLabels[$loai] ?? $loai) ?>
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($export['ma_don_hang'])): ?>
                                    #<?= (int)$export['ma_don_hang'] ?>
                                <?php else: ?>
                                    <span class="text-muted">Không gắn đơn</span>
                                <?php endif; ?>
                            </td>
                            <td><?= (int)$export['so_dong'] ?></td>
                            <td>
                                <a href="index.php?route=branch/export-show&id=<?= (int)$export['ma_phieu_xuat'] ?>"
                                   class="btn btn-secondary btn-sm">Chi tiết</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>