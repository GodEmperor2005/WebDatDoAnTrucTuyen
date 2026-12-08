<?php
$carts = $carts ?? [];

require __DIR__ . '/../layouts/header.php';
?>

<section class="section">

    <div class="section-heading">
        <div>
            <h1>Giỏ hàng</h1>
            <p>Mỗi cửa hàng có một giỏ riêng. Mỗi đơn hàng chỉ gồm món của một cửa hàng.</p>
        </div>

        <a href="index.php?route=products" class="btn btn-secondary">
            Tiếp tục chọn món
        </a>
    </div>

    <?php if (empty($carts)): ?>

        <div class="empty-state">
            <p>Giỏ hàng của bạn đang trống.</p>

            <a href="index.php?route=products" class="btn btn-primary">
                Xem thực đơn
            </a>
        </div>

    <?php else: ?>

        <?php foreach ($carts as $cart): ?>
            <?php
            $fee = (int)round((float)$cart['phi_giao_hang']);
            $hasUnavailable = false;
            ?>

            <div class="panel">

                <h2 class="panel-title">
                    <?= e($cart['ten_cua_hang'] ?? '') ?>
                </h2>

                <div class="table-responsive">
                    <table class="data-table">

                        <thead>
                            <tr>
                                <th>Món ăn</th>
                                <th>Đơn giá</th>
                                <th>Số lượng</th>
                                <th>Thành tiền</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($cart['items'] as $item): ?>
                                <?php
                                $available = Product::isAvailable($item);
                                $hasUnavailable = $hasUnavailable || !$available;
                                $lineTotal = (int)$item['so_luong'] * (int)round((float)$item['gia_ban']);
                                ?>

                                <tr>
                                    <td>
                                        <strong><?= e($item['ten_mon_an'] ?? '') ?></strong>

                                        <?php if (!$available): ?>
                                            <span class="badge badge-cancel">Hết món</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="nowrap"><?= money($item['gia_ban']) ?></td>

                                    <td>
                                        <form action="index.php?route=cart-update" method="POST" class="inline-form">
                                            <?= csrf_field() ?>

                                            <input type="hidden" name="ma_chi_tiet_gio_hang"
                                                   value="<?= (int)$item['ma_chi_tiet_gio_hang'] ?>">

                                            <input type="number" name="so_luong" class="qty-input"
                                                   value="<?= (int)$item['so_luong'] ?>" min="0" max="99"
                                                   aria-label="Số lượng">

                                            <button type="submit" class="btn btn-secondary btn-sm">Cập nhật</button>
                                        </form>
                                    </td>

                                    <td class="nowrap"><strong><?= money($lineTotal) ?></strong></td>

                                    <td>
                                        <form action="index.php?route=cart-remove" method="POST"
                                              onsubmit="return confirm('Xóa món này khỏi giỏ hàng?');">
                                            <?= csrf_field() ?>

                                            <input type="hidden" name="ma_chi_tiet_gio_hang"
                                                   value="<?= (int)$item['ma_chi_tiet_gio_hang'] ?>">

                                            <button type="submit" class="btn btn-danger btn-sm">Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>

                    </table>
                </div>

                <div class="summary-box">
                    <div class="summary-row">
                        <span>Tạm tính</span>
                        <strong><?= money($cart['tam_tinh']) ?></strong>
                    </div>

                    <div class="summary-row">
                        <span>Phí giao hàng</span>
                        <strong><?= money($fee) ?></strong>
                    </div>

                    <div class="summary-row summary-total">
                        <span>Tổng cộng</span>
                        <strong><?= money($cart['tam_tinh'] + $fee) ?></strong>
                    </div>

                    <?php if ($hasUnavailable): ?>
                        <p class="form-hint">Có món đã hết. Hãy xóa món đó khỏi giỏ trước khi đặt hàng.</p>
                    <?php else: ?>
                        <a href="index.php?route=checkout&cart_id=<?= (int)$cart['ma_gio_hang'] ?>"
                           class="btn btn-primary btn-block">
                            Đặt hàng
                        </a>
                    <?php endif; ?>
                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
