<?php
$cart = $cart ?? [];
$items = $items ?? [];
$form = $form ?? [];

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="section">

    <div class="section-heading">
        <div>
            <h1>Xác nhận đặt hàng</h1>
            <p>Cửa hàng: <strong><?= e($cart['ten_cua_hang'] ?? '') ?></strong></p>
        </div>
    </div>

    <div class="checkout-layout">

        <div class="form-container">

            <form
                action="index.php?route=checkout&cart_id=<?= (int)($cart['ma_gio_hang'] ?? 0) ?>"
                method="POST"
                class="data-form"
            >
                <?= o_csrf() ?>

                <h2>Thông tin nhận hàng</h2>

                <div class="form-group">
                    <label for="ten_nguoi_nhan">Tên người nhận</label>
                    <input type="text" id="ten_nguoi_nhan" name="ten_nguoi_nhan" maxlength="100" required
                           value="<?= e($form['ten_nguoi_nhan'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="so_dien_thoai_nhan">Số điện thoại</label>
                    <input type="text" id="so_dien_thoai_nhan" name="so_dien_thoai_nhan" maxlength="16" required
                           value="<?= e($form['so_dien_thoai_nhan'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="dia_chi_giao_hang">Địa chỉ nhận hàng</label>
                    <input type="text" id="dia_chi_giao_hang" name="dia_chi_giao_hang" maxlength="500" required
                           value="<?= e($form['dia_chi_giao_hang'] ?? '') ?>"
                           placeholder="Số nhà, đường, phường, quận">
                </div>

                <div class="form-group">
                    <label for="ghi_chu">Ghi chú (không bắt buộc)</label>
                    <textarea id="ghi_chu" name="ghi_chu" rows="2" maxlength="500"
                              placeholder="Ví dụ: ít cay, giao giờ hành chính"><?= e($form['ghi_chu'] ?? '') ?></textarea>
                </div>

                <h2>Phương thức thanh toán</h2>

                <div class="form-group form-check">
                    <label for="pay_cod">
                        <input type="radio" id="pay_cod" name="phuong_thuc_thanh_toan" value="COD"
                               <?= ($form['phuong_thuc_thanh_toan'] ?? 'COD') === 'COD' ? 'checked' : '' ?>>
                        Thanh toán khi nhận hàng (COD)
                    </label>
                </div>

                <div class="form-group form-check">
                    <label for="pay_bank">
                        <input type="radio" id="pay_bank" name="phuong_thuc_thanh_toan" value="internet_banking"
                               <?= ($form['phuong_thuc_thanh_toan'] ?? '') === 'internet_banking' ? 'checked' : '' ?>>
                        Internet banking (mô phỏng, chưa kết nối cổng thanh toán thật)
                    </label>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Xác nhận đặt hàng</button>

                    <a href="index.php?route=cart" class="btn btn-secondary">Quay lại giỏ hàng</a>
                </div>
            </form>

        </div>

        <aside class="panel">

            <h2 class="panel-title">Đơn hàng của bạn</h2>

            <ul class="order-lines">
                <?php foreach ($items as $item): ?>
                    <li>
                        <span><?= (int)$item['so_luong'] ?> × <?= e($item['ten_mon_an'] ?? '') ?></span>
                        <strong><?= dinh_dang_tien((int)$item['so_luong'] * (int)round((float)$item['gia_ban'])) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="summary-box">
                <div class="summary-row">
                    <span>Tạm tính</span>
                    <strong><?= dinh_dang_tien($subtotal) ?></strong>
                </div>

                <div class="summary-row">
                    <span>Phí giao hàng</span>
                    <strong><?= dinh_dang_tien($fee) ?></strong>
                </div>

                <div class="summary-row summary-total">
                    <span>Tổng cộng</span>
                    <strong><?= dinh_dang_tien($total) ?></strong>
                </div>
            </div>

        </aside>

    </div>

</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>
