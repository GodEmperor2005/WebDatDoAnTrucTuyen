
<?php

/**
 * Giỏ hàng của khách. Mỗi khách có tối đa MỘT giỏ cho mỗi cửa hàng:
 * thêm món của cửa hàng khác sẽ tự tạo giỏ mới ứng với cửa hàng đó.
 */
class GioHangController
{
    // Số lượng tối đa của một món ăn được đặt là 99 phần.
    private const MAX_QUANTITY = 99;

    // Khai báo Model giỏ hàng và Model món ăn.
    private GioHang $cartModel;
    private MonAn $productModel;

    // Khởi tạo các Model để Controller sử dụng.
    public function __construct()
    {
        $this->cartModel = new GioHang();
        $this->productModel = new MonAn();
    }

    /**
     * Hiển thị danh sách giỏ hàng của khách hàng.
     * Mỗi cửa hàng sẽ có một giỏ hàng riêng.
     */
    public function danhSach(): void
    {
        // Kiểm tra người dùng hiện tại có vai trò khách hàng hay không.
        $user = yeu_cau_vai_tro('khach_hang');

        // Khởi tạo mảng lưu danh sách giỏ hàng.
        $carts = [];

        try {
            // Lấy tất cả giỏ hàng thuộc về khách hàng hiện tại.
            foreach ($this->cartModel->theoNguoiDung((int)$user['ma_nguoi_dung']) as $cart) {

                // Lấy danh sách món ăn trong từng giỏ hàng.
                $items = $this->cartModel->danhSachMuc((int)$cart['ma_gio_hang']);

                // Khởi tạo tổng tiền tạm tính của giỏ.
                $subtotal = 0;

                // Duyệt qua từng món trong giỏ hàng.
                foreach ($items as $item) {

                    // Tính thành tiền từng món = số lượng * giá bán.
                    // Sau đó cộng vào tổng tiền tạm tính.
                    $subtotal += (int)$item['so_luong'] * (int)round((float)$item['gia_ban']);
                }

                // Gắn danh sách món ăn vào dữ liệu giỏ hàng.
                $cart['items'] = $items;

                // Gắn tổng tiền tạm tính vào dữ liệu giỏ hàng.
                $cart['tam_tinh'] = $subtotal;

                // Thêm giỏ hàng đã xử lý vào danh sách kết quả.
                $carts[] = $cart;
            }
        } catch (PDOException $e) {

            // Ghi lỗi cơ sở dữ liệu vào log để phục vụ kiểm tra.
            error_log('CartController::index - ' . $e->getMessage());
            
            $errorMessage = 'Không thể tải giỏ hàng. Vui lòng thử lại sau.';
        }

        // Nạp giao diện hiển thị giỏ hàng của khách hàng.
        require __DIR__ . '/../Views/khach_hang/gio_hang.php';
    }

    /**
     * Thêm món ăn vào giỏ hàng.
     * Cửa hàng được xác định từ món ăn trong cơ sở dữ liệu.
     */
    public function themVaoGio(): void
    {
        // Chỉ cho phép khách hàng thực hiện thao tác.
        $user = yeu_cau_vai_tro('khach_hang');

        // Kiểm tra mã CSRF để bảo vệ yêu cầu gửi từ form.
        kiem_tra_csrf();

        // Lấy mã món ăn từ form và chuyển thành số nguyên.
        $productId = (int)($_POST['ma_mon_an'] ?? 0);

        // Lấy số lượng từ form, tối thiểu là 1.
        $quantity = max(1, (int)($_POST['so_luong'] ?? 1));

        // Truy vấn thông tin món ăn theo mã món.
        $product = $this->productModel->layTheoMa($productId);

        // Nếu món ăn không tồn tại thì thông báo và quay lại danh sách món.
        if (!$product) {
            thong_bao('error', 'Món ăn không tồn tại.');
            chuyen_huong('index.php?route=products');
        }

        // Lấy mã cửa hàng từ dữ liệu món ăn trong cơ sở dữ liệu.
        $branchId = (int)$product['ma_cua_hang'];

        // Tạo đường dẫn quay lại danh sách món của cửa hàng.
        $back = 'index.php?route=products&branch_id=' . $branchId;

        // Truy vấn thông tin cửa hàng chứa món ăn.
        $branch = (new ChiNhanh())->layTheoMa($branchId);

        // Kiểm tra cửa hàng tồn tại và đang hoạt động.
        if (!$branch || (int)$branch['trang_thai_hoat_dong'] !== 1) {
            thong_bao('error', 'Cửa hàng hiện đã ngừng hoạt động.');
            chuyen_huong('index.php?route=products');
        }

        // Kiểm tra món ăn có đang được phép đặt hay còn hàng không.
        if (!MonAn::conBan($product)) {
            thong_bao('error', 'Món "' . $product['ten_mon_an'] . '" hiện đã hết.');
            chuyen_huong($back);
        }

        // Tìm giỏ hàng của khách tại cửa hàng này.
        // Nếu chưa có thì tạo mới.
        $cartId = $this->cartModel->timHoacTao((int)$user['ma_nguoi_dung'], $branchId);

        // Tính số lượng mới = số lượng đã có trong giỏ + số lượng vừa thêm.
        $newQuantity = $this->cartModel->soLuongMuc($cartId, $productId) + $quantity;

        // Kiểm tra không vượt quá số lượng tối đa cho phép.
        if ($newQuantity > self::MAX_QUANTITY) {
            thong_bao('error', 'Mỗi món chỉ đặt tối đa ' . self::MAX_QUANTITY . ' phần.');
            chuyen_huong($back);
        }

        // Nếu số lượng tồn kho có giới hạn thì kiểm tra số lượng đặt.
        if ($product['so_luong_con'] !== null && $newQuantity > (int)$product['so_luong_con']) {
            thong_bao('error', 'Món "' . $product['ten_mon_an'] . '" chỉ còn ' . (int)$product['so_luong_con'] . ' phần.');
            chuyen_huong($back);
        }

        // Lưu số lượng món ăn mới vào giỏ hàng.
        $this->cartModel->datMuc($cartId, $branchId, $productId, $newQuantity);

        // Thông báo thêm món thành công.
        thong_bao('success', 'Đã thêm "' . $product['ten_mon_an'] . '" vào giỏ hàng.');

        // Chuyển khách hàng đến trang giỏ hàng.
        chuyen_huong('index.php?route=cart');
    }

    /**
     * Cập nhật số lượng một món trong giỏ hàng.
     * Nếu số lượng bằng 0 hoặc nhỏ hơn 0 thì xóa dòng món đó.
     */
    public function capNhat(): void
    {
        // Kiểm tra quyền khách hàng.
        $user = yeu_cau_vai_tro('khach_hang');

        // Kiểm tra mã CSRF.
        kiem_tra_csrf();

        // Lấy mã chi tiết giỏ hàng từ form.
        $itemId = (int)($_POST['ma_chi_tiet_gio_hang'] ?? 0);

        // Lấy số lượng mới mà khách hàng muốn cập nhật.
        $quantity = (int)($_POST['so_luong'] ?? 0);

        // Kiểm tra chi tiết giỏ hàng có thuộc về khách hàng này không.
        $item = $this->cartModel->timMucCuaNguoiDung($itemId, (int)$user['ma_nguoi_dung']);

        // Nếu không tìm thấy thì không cho thao tác.
        if (!$item) {
            thong_bao('error', 'Không tìm thấy món trong giỏ.');
            chuyen_huong('index.php?route=cart');
        }

        // Nếu số lượng <= 0 thì xóa món khỏi giỏ.
        if ($quantity <= 0) {
            $this->cartModel->xoaMuc($itemId, (int)$item['ma_gio_hang']);
            thong_bao('success', 'Đã xóa món khỏi giỏ hàng.');
            chuyen_huong('index.php?route=cart');
        }

        // Kiểm tra giới hạn số lượng tối đa.
        if ($quantity > self::MAX_QUANTITY) {
            thong_bao('error', 'Mỗi món chỉ đặt tối đa ' . self::MAX_QUANTITY . ' phần.');
            chuyen_huong('index.php?route=cart');
        }

        // Kiểm tra số lượng cập nhật không vượt quá tồn kho.
        if ($item['so_luong_con'] !== null && $quantity > (int)$item['so_luong_con']) {
            thong_bao('error', 'Món "' . $item['ten_mon_an'] . '" chỉ còn ' . (int)$item['so_luong_con'] . ' phần.');
            chuyen_huong('index.php?route=cart');
        }

        // Cập nhật số lượng món ăn trong cơ sở dữ liệu.
        $this->cartModel->datSoLuongMuc($itemId, $quantity);

        // Thông báo cập nhật thành công.
        thong_bao('success', 'Đã cập nhật giỏ hàng.');

        // Quay lại trang giỏ hàng.
        chuyen_huong('index.php?route=cart');
    }

    /**
     * Xóa một món ăn khỏi giỏ hàng.
     */
    public function xoaKhoiGio(): void
    {
        // Kiểm tra quyền khách hàng.
        $user = yeu_cau_vai_tro('khach_hang');

        // Kiểm tra mã CSRF.
        kiem_tra_csrf();

        // Lấy mã chi tiết giỏ hàng từ form.
        $itemId = (int)($_POST['ma_chi_tiet_gio_hang'] ?? 0);

        // Kiểm tra món có thuộc giỏ hàng của khách hiện tại không.
        $item = $this->cartModel->timMucCuaNguoiDung($itemId, (int)$user['ma_nguoi_dung']);

        // Nếu không tìm thấy món hợp lệ thì báo lỗi.
        if (!$item) {
            thong_bao('error', 'Không tìm thấy món trong giỏ.');
            chuyen_huong('index.php?route=cart');
        }

        // Xóa món khỏi giỏ hàng.
        $this->cartModel->xoaMuc($itemId, (int)$item['ma_gio_hang']);

        // Thông báo xóa thành công.
        thong_bao('success', 'Đã xóa món khỏi giỏ hàng.');

        // Chuyển về trang giỏ hàng.
        chuyen_huong('index.php?route=cart');
    }
}
