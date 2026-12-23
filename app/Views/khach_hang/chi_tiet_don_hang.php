<?php
/** @var array $order */
/** @var array $items */
/** @var bool $canPay */
/** @var bool $canCancel */

require __DIR__ . '/../bo_cuc/dau_trang.php';

$paymentText = match ($order['trang_thai_thanh_toan'] ?? '') {
    'da_thanh_toan'  => 'Đã thanh toán',
    'doi_thanh_toan' => 'Chờ thanh toán',
    'da_hoan_tien'   => 'Đã hoàn tiền',
    default          => 'Chưa thanh toán',
};
?>

<section class="section">

    <div class="section-heading">
        <div>
            <h1>Đơn hàng #<?= (int)$order['ma_don_hang'] ?></h1>

            <p>
                <span class="badge <?= e(lop_huy_hieu_don($order['trang_thai_don'])) ?>">
                    <?= e(nhan_trang_thai_don($order['trang_thai_don'])) ?>
                </span>
                &nbsp;Đặt lúc <?= e(dinh_dang_thoi_gian($order['ngay_tao'] ?? '')) ?>
            </p>
        </div>

        <a href="index.php?route=orders" class="btn btn-secondary">Quay lại danh sách</a>
    </div>

    <?php if (!empty($order['ly_do_huy_tu_choi'])): ?>
        <div class="alert alert-danger">
            <?= $order['trang_thai_don'] === 'bi_tu_choi' ? 'Cửa hàng từ chối đơn' : 'Lý do hủy' ?>:
            <?= e($order['ly_do_huy_tu_choi']) ?>
        </div>
    <?php endif; ?>

    <div class="checkout-layout">

        <div class="panel">

            <h2 class="panel-title">Các món đã đặt</h2>

            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Món ăn</th>
                            <th>Đơn giá</th>
                            <th>Số lượng</th>
                            <th>Thành tiền</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= e($item['ten_mon_an'] ?? '') ?></td>
                                <td class="nowrap"><?= dinh_dang_tien($item['don_gia']) ?></td>
                                <td><?= (int)$item['so_luong'] ?></td>
                                <td class="nowrap"><strong><?= dinh_dang_tien($item['thanh_tien']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="summary-box">
                <div class="summary-row">
                    <span>Phí giao hàng</span>
                    <strong><?= dinh_dang_tien($order['phi_giao_hang']) ?></strong>
                </div>

                <div class="summary-row summary-total">
                    <span>Tổng cộng</span>
                    <strong><?= dinh_dang_tien($order['tong_tien']) ?></strong>
                </div>
            </div>

        </div>

        <aside class="panel">

            <h2 class="panel-title">Thông tin</h2>

            <dl class="info-list">
                <dt>Cửa hàng</dt>
                <dd>
                    <?= e($order['ten_cua_hang'] ?? '') ?>
                    <br><small class="text-muted"><?= e($order['sdt_cua_hang'] ?? '') ?></small>
                </dd>

                <dt>Người nhận</dt>
                <dd>
                    <?= e($order['ten_nguoi_nhan'] ?? '') ?>
                    <br><small class="text-muted"><?= e($order['so_dien_thoai_nhan'] ?? '') ?></small>
                </dd>

                <dt>Địa chỉ nhận hàng</dt>
                <dd><?= e($order['dia_chi_giao_hang'] ?? '') ?></dd>

                <?php if (!empty($order['ghi_chu'])): ?>
                    <dt>Ghi chú</dt>
                    <dd><?= e($order['ghi_chu']) ?></dd>
                <?php endif; ?>

                <dt>Thanh toán</dt>
                <dd>
                    <?= $order['phuong_thuc_thanh_toan'] === 'COD' ? 'Khi nhận hàng (COD)' : 'Internet banking (VNPAY)' ?>
                    <br><small class="text-muted"><?= e($paymentText) ?></small>

                    <?php if (!empty($order['ma_giao_dich'])): ?>
                        <br><small class="text-muted">Mã giao dịch: <?= e($order['ma_giao_dich']) ?></small>
                        <?php if ($order['trang_thai_giao_dich'] !== null): ?>
                            <br><small class="text-muted">
                                Kết quả: <?= (int)$order['trang_thai_giao_dich'] === 1 ? 'Thành công' : 'Thất bại' ?>
                            </small>
                        <?php endif; ?>
                    <?php endif; ?>
                </dd>
            </dl>

            <?php if ($canPay): ?>
                <form action="index.php?route=order-pay" method="POST">
                    <?= o_csrf() ?>
                    <input type="hidden" name="ma_don_hang" value="<?= (int)$order['ma_don_hang'] ?>">

                    <button type="submit" class="btn btn-primary btn-block">
                        <?= $order['trang_thai_thanh_toan'] === 'chua_thanh_toan' ? 'Thanh toán lại qua VNPAY' : 'Thanh toán qua VNPAY' ?>
                    </button>
                </form>
            <?php endif; ?>

            <?php if ($canCancel): ?>
                <form action="index.php?route=order-cancel" method="POST" class="cancel-form"
                      onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?');">
                    <?= o_csrf() ?>
                    <input type="hidden" name="ma_don_hang" value="<?= (int)$order['ma_don_hang'] ?>">

                    <input type="text" name="ly_do" maxlength="500" placeholder="Lý do hủy (không bắt buộc)">

                    <button type="submit" class="btn btn-danger btn-block">Hủy đơn hàng</button>
                </form>
            <?php else: ?>
                <?php if (in_array($order['trang_thai_don'] ?? '', ['san_sang_giao', 'hoan_thanh'], true)): ?>
                    <p class="form-hint">Đơn đã được chuẩn bị xong nên không thể hủy.</p>
                <?php endif; ?>
            <?php endif; ?>

        </aside>

    </div>

</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>