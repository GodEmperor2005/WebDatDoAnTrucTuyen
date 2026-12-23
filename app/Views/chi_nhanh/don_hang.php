<?php
$branch = $branch ?? [];
$orders = $orders ?? [];
$orderItems = $orderItems ?? [];
$countByStatus = $countByStatus ?? [];
$status = $status ?? '';

require __DIR__ . '/../bo_cuc/dau_trang.php';

$nextButtons = [
    'cho_xac_nhan' => ['dang_chuan_bi', 'Xác nhận đơn'],
    'dang_chuan_bi' => ['san_sang_giao', 'Sẵn sàng giao'],
    'san_sang_giao' => ['hoan_thanh', 'Hoàn thành'],
];
?>

<section class="section">

    <div class="section-heading">
        <div>
            <h1>Đơn hàng</h1>

            <p>Chi nhánh: <strong><?= e($branch['ten_cua_hang'] ?? '') ?></strong></p>
        </div>
    </div>

    <div class="category-list">
        <a href="index.php?route=branch/orders"
           class="category-item <?= $status === '' ? 'active' : '' ?>">
            Tất cả
        </a>

        <?php foreach (DonHang::LABELS as $key => $label): ?>
            <a href="index.php?route=branch/orders&status=<?= e($key) ?>"
               class="category-item <?= $status === $key ? 'active' : '' ?>">
                <?= e($label) ?> (<?= (int)($countByStatus[$key] ?? 0) ?>)
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($orders)): ?>

        <div class="empty-state">
            <p>Không có đơn hàng nào.</p>
        </div>

    <?php else: ?>

        <?php foreach ($orders as $order): ?>
            <?php
            $orderId = (int)$order['ma_don_hang'];
            $current = (string)$order['trang_thai_don'];
            ?>

            <div class="panel order-card">

                <div class="order-card-head">
                    <div>
                        <h2 class="panel-title">
                            Đơn #<?= $orderId ?>
                            <span class="badge <?= e(lop_huy_hieu_don($current)) ?>">
                                <?= e(nhan_trang_thai_don($current)) ?>
                            </span>
                        </h2>

                        <small class="text-muted"><?= e(dinh_dang_thoi_gian($order['ngay_tao'] ?? '')) ?></small>
                    </div>

                    <strong class="order-card-total"><?= dinh_dang_tien($order['tong_tien']) ?></strong>
                </div>

                <dl class="info-list info-grid">
                    <div>
                        <dt>Khách hàng</dt>
                        <dd><?= e($order['ten_nguoi_nhan'] ?? '') ?> - <?= e($order['so_dien_thoai_nhan'] ?? '') ?></dd>
                    </div>

                    <div>
                        <dt>Địa chỉ giao</dt>
                        <dd><?= e($order['dia_chi_giao_hang'] ?? '') ?></dd>
                    </div>

                    <div>
                        <dt>Thanh toán</dt>
                        <dd>
                            <?= $order['phuong_thuc_thanh_toan'] === 'COD' ? 'COD' : 'Internet banking' ?>
                            -
                            <?= $order['trang_thai_thanh_toan'] === 'da_thanh_toan' ? 'Đã thanh toán' : ($order['trang_thai_thanh_toan'] === 'doi_thanh_toan' ? 'Chờ thanh toán' : 'Chưa thanh toán') ?>
                        </dd>
                    </div>

                    <?php if (!empty($order['ghi_chu'])): ?>
                        <div>
                            <dt>Ghi chú</dt>
                            <dd><?= e($order['ghi_chu']) ?></dd>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($order['ly_do_huy_tu_choi'])): ?>
                        <div>
                            <dt>Lý do <?= $current === 'bi_tu_choi' ? 'từ chối' : 'hủy' ?></dt>
                            <dd><?= e($order['ly_do_huy_tu_choi']) ?></dd>
                        </div>
                    <?php endif; ?>
                </dl>

                <ul class="order-lines">
                    <?php foreach ($orderItems[$orderId] ?? [] as $item): ?>
                        <li>
                            <span><?= (int)$item['so_luong'] ?> × <?= e($item['ten_mon_an'] ?? '') ?></span>
                            <strong><?= dinh_dang_tien((int)$item['so_luong'] * (int)round((float)$item['don_gia'])) ?></strong>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if (isset($nextButtons[$current])): ?>
                    <div class="action-group order-actions">

                        <form action="index.php?route=branch/order-status" method="POST">
                            <?= o_csrf() ?>
                            <input type="hidden" name="ma_don_hang" value="<?= $orderId ?>">
                            <input type="hidden" name="status" value="<?= e($nextButtons[$current][0]) ?>">

                            <button type="submit" class="btn btn-primary">
                                <?= e($nextButtons[$current][1]) ?>
                            </button>
                        </form>

                        <?php if ($current === 'cho_xac_nhan'): ?>
                            <form action="index.php?route=branch/order-reject" method="POST" class="inline-form">
                                <?= o_csrf() ?>
                                <input type="hidden" name="ma_don_hang" value="<?= $orderId ?>">

                                <input type="text" name="ly_do" maxlength="500" required
                                       placeholder="Lý do từ chối (bắt buộc)">

                                <button type="submit" class="btn btn-danger">Từ chối</button>
                            </form>
                        <?php endif; ?>

                    </div>

                    <?php if ($current === 'cho_xac_nhan'): ?>
                        <p class="form-hint">
                            Khi xác nhận, nguyên liệu sẽ tự động được xuất kho theo công thức món.
                            Nếu không đủ nguyên liệu, hãy nhập thêm kho hoặc từ chối đơn.
                        </p>
                    <?php endif; ?>
                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>
