<?php
/** @var array $branch */
/** @var array|null $product */
/** @var array $categories */

$branch = $branch ?? [];
$product = $product ?? null;
$categories = $categories ?? [];

// Sửa món: có mã món. Thêm mới (kể cả khi điền lại dữ liệu đã nhập): không có mã món.
$isEdit = is_array($product) && !empty($product['ma_mon_an']);
$productId = $isEdit ? (int)($product['ma_mon_an'] ?? 0) : 0;

// Món mới mặc định là "còn hàng"
$conHang = $product === null ? 1 : (int)($product['con_hang'] ?? 0);

require __DIR__ . '/../bo_cuc/dau_trang.php';
?>

<section class="section">

    <div class="form-container">

        <h1>
            <?= $isEdit ? 'Cập nhật món ăn' : 'Thêm món ăn mới' ?>
        </h1>

        <form
            action="index.php?route=<?= $isEdit ? 'branch/product-update' : 'branch/product-store' ?>"
            method="POST"
            class="data-form"
            enctype="multipart/form-data"
        >

            <?= o_csrf() ?>

            <?php if ($isEdit): ?>
                <input
                    type="hidden"
                    name="ma_mon_an"
                    value="<?= $productId ?>"
                >
            <?php endif; ?>

            <div class="form-group">
                <label for="ten_mon_an">
                    Tên món ăn
                </label>

                <input
                    type="text"
                    id="ten_mon_an"
                    name="ten_mon_an"
                    maxlength="100"
                    required
                    value="<?= htmlspecialchars($product['ten_mon_an'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Nhập tên món ăn"
                >
            </div>

            <div class="form-group">
                <label for="ma_danh_muc">
                    Danh mục
                </label>

                <select
                    id="ma_danh_muc"
                    name="ma_danh_muc"
                    required
                >
                    <option value="">-- Chọn danh mục --</option>

                    <?php foreach ($categories as $category): ?>
                        <?php
                        $selectedCategory = (int)($product['ma_danh_muc'] ?? 0);
                        $currentCategory = (int)($category['ma_danh_muc'] ?? 0);
                        ?>

                        <option
                            value="<?= $currentCategory ?>"
                            <?= $selectedCategory === $currentCategory ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($category['ten_danh_muc'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </div>

            <div class="form-group">
                <label for="gia_ban">
                    Giá bán (VNĐ)
                </label>

                <!-- step="1": giá như 25500 vẫn hợp lệ (step="1000" làm trình duyệt chặn giá lẻ) -->
                <input
                    type="number"
                    id="gia_ban"
                    name="gia_ban"
                    min="0"
                    max="999999999"
                    step="1"
                    required
                    value="<?= htmlspecialchars((string)($product['gia_ban'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Nhập giá bán"
                >
            </div>

            <div class="form-group">
                <label for="mo_ta">
                    Mô tả món ăn
                </label>

                <textarea
                    id="mo_ta"
                    name="mo_ta"
                    rows="4"
                    maxlength="2000"
                    placeholder="Nhập mô tả món ăn"
                ><?= htmlspecialchars($product['mo_ta'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>

            <div class="form-group">
                <label for="hinh_anh">
                    Tải hình ảnh lên
                </label>

                <input
                    type="file"
                    id="hinh_anh"
                    name="hinh_anh"
                    accept="image/jpeg, image/png, image/webp"
                >
                <small class="form-hint">
                    JPG, PNG hoặc WEBP, tối đa 5 MB. Nếu chọn ảnh, ảnh này sẽ thay cho đường dẫn bên dưới.
                </small>
            </div>

            <div class="form-group">
                <label for="duong_dan_anh">
                    Đường dẫn hình ảnh
                </label>

                <input
                    type="text"
                    id="duong_dan_anh"
                    name="duong_dan_anh"
                    maxlength="255"
                    value="<?= htmlspecialchars($product['duong_dan_anh'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Ví dụ: public/images/mon-an.jpg"
                >
                <small class="form-hint">
                    Để trống nếu chưa có ảnh. Dùng đường dẫn bắt đầu bằng <code>public/images/</code>, <code>public/uploads/</code> hoặc địa chỉ http(s).
                </small>
            </div>

            <?php if (!empty($product['duong_dan_anh'])): ?>
                <div class="form-group">
                    <label>Hình ảnh hiện tại</label>

                    <img
                        src="<?= htmlspecialchars($product['duong_dan_anh'], ENT_QUOTES, 'UTF-8') ?>"
                        alt="Hình món ăn"
                        class="form-preview-image"
                    >
                </div>
            <?php endif; ?>

            <div class="form-group form-check">
                <input type="hidden" name="con_hang" value="<?= $conHang ?>">
                <label for="con_hang" style="cursor: not-allowed; opacity: 0.85;">
                    <input
                        type="checkbox"
                        id="con_hang"
                        value="1"
                        disabled
                        <?= $conHang === 1 ? 'checked' : '' ?>
                    >
                    Còn hàng (khách hàng nhìn thấy và đặt được món này)
                </label>
                <small class="form-hint" style="display:block; margin-top:4px;">
                    Trạng thái còn hàng/hết hàng được hệ thống tự động bật/tắt dựa trên tồn kho nguyên liệu theo công thức.
                    <?php if ($isEdit): ?>
                        <a href="index.php?route=branch/recipes&ma_mon_an=<?= $productId ?>">
                            Cài đặt công thức cho món này →
                        </a>
                    <?php endif; ?>
                </small>
            </div>

            <div class="form-actions">

                <button type="submit" class="btn btn-primary">
                    <?= $isEdit ? 'Lưu thay đổi' : 'Thêm món ăn' ?>
                </button>

                <a
                    href="index.php?route=branch/products"
                    class="btn btn-secondary"
                >
                    Quay lại
                </a>

            </div>

        </form>

    </div>

</section>

<?php require __DIR__ . '/../bo_cuc/chan_trang.php'; ?>