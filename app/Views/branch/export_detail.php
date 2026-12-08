<?php
$export = $export ?? [];
$lines = $lines ?? [];

require __DIR__ . '/../layouts/header.php';
?>

<section class="section">

    <div class="section-heading">
        <div>
            <h1>Phiếu xuất PX<?= (int)$export['ma_phieu_xuat'] ?></h1>

            <p>
                Ngày xuất: <?= e(format_datetime($export['ngay_xuat'] ?? '')) ?>
                · Theo đơn hàng #<?= (int)$export['ma_don_hang'] ?>
            </p>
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
                        <td><?= e(format_qty($line['so_luong_xuat'])) ?> <?= e($line['don_vi_tinh'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        </table>
    </div>

    <p class="text-muted">
        Phiếu xuất được tạo tự động khi xác nhận đơn, theo công thức món ăn.
        Nếu khách hủy đơn sau khi đã xác nhận, phiếu này bị hủy và nguyên liệu được hoàn lại kho.
    </p>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
