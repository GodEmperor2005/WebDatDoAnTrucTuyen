<?php
$import = $import ?? [];
$lines = $lines ?? [];

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="section">

    <div class="section-heading">
        <div>
            <h1>Phiếu nhập PN<?= (int)$import['ma_phieu_nhap'] ?></h1>

            <p>
                Ngày nhập: <?= e(dinh_dang_thoi_gian($import['ngay_nhap'] ?? '')) ?>
                · Người lập: <?= e($import['nguoi_tao'] ?? '—') ?>
                · Nhà cung cấp: <?= e($import['nha_cung_cap'] ?? '—') ?>
            </p>
        </div>

        <a href="index.php?route=branch/inventory" class="btn btn-secondary">Quay lại kho</a>
    </div>

    <div class="table-responsive">
        <table class="data-table">

            <thead>
                <tr>
                    <th>Nguyên liệu</th>
                    <th>Số lượng</th>
                    <th>Đơn giá nhập</th>
                    <th>Thành tiền</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($lines as $line): ?>
                    <tr>
                        <td><?= e($line['ten_nguyen_lieu'] ?? '') ?></td>
                        <td><?= e(dinh_dang_so_luong($line['so_luong_nhap'])) ?> <?= e($line['don_vi_tinh'] ?? '') ?></td>
                        <td class="nowrap"><?= dinh_dang_tien($line['don_gia_nhap']) ?></td>
                        <td class="nowrap"><?= dinh_dang_tien((float)$line['so_luong_nhap'] * (float)$line['don_gia_nhap']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        </table>
    </div>

    <div class="summary-box summary-narrow">
        <div class="summary-row summary-total">
            <span>Tổng tiền phiếu</span>
            <strong><?= dinh_dang_tien($import['tong_tien']) ?></strong>
        </div>
    </div>

    <?php if (!empty($import['ghi_chu'])): ?>
        <p class="text-muted">Ghi chú: <?= e($import['ghi_chu']) ?></p>
    <?php endif; ?>

</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>
