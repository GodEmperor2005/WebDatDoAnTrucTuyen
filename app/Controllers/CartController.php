<?php

/**
 * Giỏ hàng của khách. Mỗi khách có tối đa MỘT giỏ cho mỗi cửa hàng:
 * thêm món của cửa hàng khác sẽ tự tạo giỏ mới ứng với cửa hàng đó.
 */
class CartController
{
    private const MAX_QUANTITY = 99;

    private Cart $cartModel;
    private Product $productModel;

    public function __construct()
    {
        $this->cartModel = new Cart();
        $this->productModel = new Product();
    }

    /**
     * Danh sách giỏ hàng của khách (mỗi cửa hàng một giỏ).
     */
    public function index(): void
    {
        $user = require_role('khach_hang');

        $carts = [];

        try {
            foreach ($this->cartModel->forUser((int)$user['ma_nguoi_dung']) as $cart) {
                $items = $this->cartModel->items((int)$cart['ma_gio_hang']);
                $subtotal = 0;

                foreach ($items as $item) {
                    $subtotal += (int)$item['so_luong'] * (int)round((float)$item['gia_ban']);
                }

                $cart['items'] = $items;
                $cart['tam_tinh'] = $subtotal;
                $carts[] = $cart;
            }
        } catch (PDOException $e) {
            error_log('CartController::index - ' . $e->getMessage());
            $errorMessage = 'Không thể tải giỏ hàng. Vui lòng thử lại sau.';
        }

        require __DIR__ . '/../Views/customer/cart.php';
    }

    /**
     * Thêm món vào giỏ. Cửa hàng được suy ra từ món ăn (không tin dữ liệu từ form).
     */
    public function add(): void
    {
        $user = require_role('khach_hang');
        verify_csrf();

        $productId = (int)($_POST['ma_mon_an'] ?? 0);
        $quantity = max(1, (int)($_POST['so_luong'] ?? 1));

        $product = $this->productModel->getById($productId);

        if (!$product) {
            flash('error', 'Món ăn không tồn tại.');
            redirect('index.php?route=products');
        }

        $branchId = (int)$product['ma_cua_hang'];
        $back = 'index.php?route=products&branch_id=' . $branchId;

        $branch = (new Branch())->getById($branchId);

        if (!$branch || (int)$branch['trang_thai_hoat_dong'] !== 1) {
            flash('error', 'Cửa hàng hiện đã ngừng hoạt động.');
            redirect('index.php?route=products');
        }

        if (!Product::isAvailable($product)) {
            flash('error', 'Món "' . $product['ten_mon_an'] . '" hiện đã hết.');
            redirect($back);
        }

        // Tự tạo giỏ mới nếu đây là cửa hàng khác
        $cartId = $this->cartModel->findOrCreate((int)$user['ma_nguoi_dung'], $branchId);
        $newQuantity = $this->cartModel->itemQty($cartId, $productId) + $quantity;

        if ($newQuantity > self::MAX_QUANTITY) {
            flash('error', 'Mỗi món chỉ đặt tối đa ' . self::MAX_QUANTITY . ' phần.');
            redirect($back);
        }

        if ($product['so_luong_con'] !== null && $newQuantity > (int)$product['so_luong_con']) {
            flash('error', 'Món "' . $product['ten_mon_an'] . '" chỉ còn ' . (int)$product['so_luong_con'] . ' phần.');
            redirect($back);
        }

        $this->cartModel->setItem($cartId, $branchId, $productId, $newQuantity);

        flash('success', 'Đã thêm "' . $product['ten_mon_an'] . '" vào giỏ hàng.');
        redirect('index.php?route=cart');
    }

    /**
     * Cập nhật số lượng một dòng trong giỏ (số lượng 0 = xóa dòng).
     */
    public function update(): void
    {
        $user = require_role('khach_hang');
        verify_csrf();

        $itemId = (int)($_POST['ma_chi_tiet_gio_hang'] ?? 0);
        $quantity = (int)($_POST['so_luong'] ?? 0);

        // Chỉ thao tác được trên giỏ của chính mình
        $item = $this->cartModel->findItemForUser($itemId, (int)$user['ma_nguoi_dung']);

        if (!$item) {
            flash('error', 'Không tìm thấy món trong giỏ.');
            redirect('index.php?route=cart');
        }

        if ($quantity <= 0) {
            $this->cartModel->removeItem($itemId, (int)$item['ma_gio_hang']);
            flash('success', 'Đã xóa món khỏi giỏ hàng.');
            redirect('index.php?route=cart');
        }

        if ($quantity > self::MAX_QUANTITY) {
            flash('error', 'Mỗi món chỉ đặt tối đa ' . self::MAX_QUANTITY . ' phần.');
            redirect('index.php?route=cart');
        }

        if ($item['so_luong_con'] !== null && $quantity > (int)$item['so_luong_con']) {
            flash('error', 'Món "' . $item['ten_mon_an'] . '" chỉ còn ' . (int)$item['so_luong_con'] . ' phần.');
            redirect('index.php?route=cart');
        }

        $this->cartModel->setItemQuantity($itemId, $quantity);

        flash('success', 'Đã cập nhật giỏ hàng.');
        redirect('index.php?route=cart');
    }

    /**
     * Xóa một món khỏi giỏ.
     */
    public function remove(): void
    {
        $user = require_role('khach_hang');
        verify_csrf();

        $itemId = (int)($_POST['ma_chi_tiet_gio_hang'] ?? 0);
        $item = $this->cartModel->findItemForUser($itemId, (int)$user['ma_nguoi_dung']);

        if (!$item) {
            flash('error', 'Không tìm thấy món trong giỏ.');
            redirect('index.php?route=cart');
        }

        $this->cartModel->removeItem($itemId, (int)$item['ma_gio_hang']);

        flash('success', 'Đã xóa món khỏi giỏ hàng.');
        redirect('index.php?route=cart');
    }
}
