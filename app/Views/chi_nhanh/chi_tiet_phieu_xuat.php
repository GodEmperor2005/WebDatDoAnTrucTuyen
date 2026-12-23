<?php
$export = $export ?? [];
$lines = $lines ?? [];

$loaiLabels = [
    'tu_dong'  => 'Tự động (Đơn hàng)',
    'het_han'  => 'Hết hạn sử dụng',
    'hu_hong'  => 'Hư hỏng',
    'bo_di'    => 'Bỏ đi / Hao hụt',
    'thu_cong' => 'Xuất thủ công',
];
$loai = $export['loai_xuat'] ?? 'tu_dong';
$loaiText = $loaiLabels[$loai] ?? $loai;

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="section">

    <div class="section-heading">
        <div>
            <h1>Phiếu xuất PX<?= (int)$export['ma_phieu_xuat'] ?></h1>

            <p>
                Ngày xuất: <?= e(dinh_dang_thoi_gian($export['ngay_xuat'] ?? '')) ?>
                · Loại:
                <span class="badge <?= $loai === 'tu_dong' ? 'badge-ok' : 'badge-pending' ?>">
                    <?= e($loaiText) ?>
                </span>
                <?php if (!empty($export['ma_don_hang'])): ?>
                    · Theo đơn hàng #<?= (int)$export['ma_don_hang'] ?>
                <?php else: ?>
                    · Không gắn đơn hàng
                <?php endif; ?>
            </p>

            <?php if (!empty($export['ghi_chu'])): ?>
                <p><strong>Ghi chú:</strong> <?= e($export['ghi_chu']) ?></p>
            <?php endif; ?>
        </div>

        <a href="index.php?route=branch/inventory" class="btn btn-secondary">Quay lại kho</a>
    </div>

    <div class="table-responsive">
        <table class="data-table">

            <thead>
                <tr>
                    <th>Nguyên liệu</th>
                    <th>Số lượng xuất</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($lines as $line): ?>
                    <tr>
                        <td><?= e($line['ten_nguyen_lieu'] ?? '') ?></td>
                        <td><?= e(dinh_dang_so_luong($line['so_luong_xuat'])) ?> <?= e($line['don_vi_tinh'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        </table>
    </div>

    <p class="text-muted">
        <?php if (!empty($export['ma_don_hang'])): ?>
            Phiếu xuất được tạo tự động khi giao hàng thành công, theo công thức món ăn.
            Nếu đơn bị hủy sau đó, phiếu này bị hủy và nguyên liệu được hoàn lại kho.
        <?php else: ?>
            Đây là phiếu xuất kho thủ công (ghi nhận nguyên liệu hết hạn, hư hỏng, bỏ đi hoặc xuất khác).
        <?php endif; ?>
    </p>

</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>