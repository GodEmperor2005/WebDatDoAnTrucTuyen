<?php
$orders = $orders ?? [];

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="section">

    <div class="section-heading">
        <div>
            <h1>Đơn hàng của tôi</h1>
            <p>Theo dõi trạng thái và xem lịch sử giao dịch.</p>
        </div>
    </div>

    <?php if (empty($orders)): ?>

        <div class="empty-state">
            <p>Bạn chưa có đơn hàng nào.</p>

            <a href="index.php?route=products" class="btn btn-primary">Đặt món ngay</a>
        </div>

    <?php else: ?>

        <div class="table-responsive">
            <table class="data-table">

                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Cửa hàng</th>
                        <th>Ngày đặt</th>
                        <th>Tổng tiền</th>
                        <th>Thanh toán</th>
                        <th>Trạng thái</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?= (int)$order['ma_don_hang'] ?></td>
                            <td><?= e($order['ten_cua_hang'] ?? '') ?></td>
                            <td class="nowrap"><?= e(dinh_dang_thoi_gian($order['ngay_tao'] ?? '')) ?></td>
                            <td class="nowrap"><strong><?= dinh_dang_tien($order['tong_tien']) ?></strong></td>

                            <td>
                                <?= $order['phuong_thuc_thanh_toan'] === 'COD' ? 'COD' : 'Internet banking' ?>
                                <br>
                                <small class="text-muted">
                                    <?= $order['trang_thai_thanh_toan'] === 'da_thanh_toan' ? 'Đã thanh toán' : ($order['trang_thai_thanh_toan'] === 'doi_thanh_toan' ? 'Chờ thanh toán' : 'Chưa thanh toán') ?>
                                </small>
                            </td>

                            <td>
                                <span class="badge <?= e(lop_huy_hieu_don($order['trang_thai_don'])) ?>">
                                    <?= e(nhan_trang_thai_don($order['trang_thai_don'])) ?>
                                </span>
                            </td>

                            <td>
                                <a href="index.php?route=order&id=<?= (int)$order['ma_don_hang'] ?>"
                                   class="btn btn-secondary btn-sm">
                                    Chi tiết
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>
