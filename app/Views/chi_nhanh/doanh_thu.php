<?php
$branch = $branch ?? [];
$stats = $stats ?? ['tong_doanh_thu' => 0, 'so_don' => 0, 'theo_ngay' => [], 'mon_ban_chay' => []];

$average = $stats['so_don'] > 0 ? (int)round($stats['tong_doanh_thu'] / $stats['so_don']) : 0;

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="section">

    <div class="section-heading">
        <div>
            <h1>Doanh thu</h1>

            <p>
                Chi nhánh: <strong><?= e($branch['ten_cua_hang'] ?? '') ?></strong>.
                Chỉ tính các đơn đã hoàn thành.
            </p>
        </div>
    </div>

    <form action="index.php" method="GET" class="search-form">
        <input type="hidden" name="route" value="branch/revenue">

        <label class="inline-label">
            Từ ngày
            <input type="date" name="from" value="<?= e($fromValue) ?>">
        </label>

        <label class="inline-label">
            Đến ngày
            <input type="date" name="to" value="<?= e($toValue) ?>">
        </label>

        <button type="submit" class="btn btn-primary">Xem</button>
    </form>

    <div class="stat-grid">
        <div class="stat-card">
            <span>Tổng doanh thu</span>
            <strong><?= dinh_dang_tien($stats['tong_doanh_thu']) ?></strong>
        </div>

        <div class="stat-card">
            <span>Số đơn hoàn thành</span>
            <strong><?= (int)$stats['so_don'] ?></strong>
        </div>

        <div class="stat-card">
            <span>Trung bình mỗi đơn</span>
            <strong><?= dinh_dang_tien($average) ?></strong>
        </div>
    </div>

    <div class="two-columns">

        <div>
            <h2>Theo ngày</h2>

            <?php if (empty($stats['theo_ngay'])): ?>
                <div class="empty-state"><p>Không có đơn hoàn thành trong khoảng này.</p></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr><th>Ngày</th><th>Số đơn</th><th>Doanh thu</th></tr>
                        </thead>

                        <tbody>
                            <?php foreach ($stats['theo_ngay'] as $day => $row): ?>
                                <tr>
                                    <td><?= e(date('d/m/Y', strtotime($day))) ?></td>
                                    <td><?= (int)$row['so_don'] ?></td>
                                    <td class="nowrap"><strong><?= dinh_dang_tien($row['doanh_thu']) ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div>
            <h2>Món bán chạy</h2>

            <?php if (empty($stats['mon_ban_chay'])): ?>
                <div class="empty-state"><p>Chưa có dữ liệu.</p></div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr><th>Món ăn</th><th>Đã bán</th><th>Doanh thu món</th></tr>
                        </thead>

                        <tbody>
                            <?php foreach ($stats['mon_ban_chay'] as $dish): ?>
                                <tr>
                                    <td><?= e($dish['ten_mon_an'] ?? '') ?></td>
                                    <td><?= (int)$dish['so_luong_ban'] ?></td>
                                    <td class="nowrap"><?= dinh_dang_tien($dish['doanh_thu']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>

</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>
