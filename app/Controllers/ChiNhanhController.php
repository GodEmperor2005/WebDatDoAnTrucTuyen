<?php

class ChiNhanhController
{
    private ChiNhanh $branchModel;
    private DanhMuc $categoryModel;
    private MonAn $productModel;

    public function __construct()
    {
        $this->branchModel = new ChiNhanh();
        $this->categoryModel = new DanhMuc();
        $this->productModel = new MonAn();
    }

    /**
     * Chỉ tài khoản quản lý chi nhánh mới vào được, và luôn chỉ thao tác trên
     * cửa hàng của chính tài khoản đó (xem managed_branch() trong helpers.php).
     */
    private function layChiNhanhQuanLy(): array
    {
        return managed_branch();
    }

    /**
     * Tải ảnh món ăn lên public/uploads/mon-an/.
     * Không chọn file thì trả về $oldImage (giữ nguyên ảnh / đường dẫn đang có).
     */
    private function taiAnhLen(?array $file, ?string $oldImage = null): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $oldImage;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Có lỗi xảy ra khi tải ảnh lên.');
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            throw new RuntimeException('Ảnh không được vượt quá 5 MB.');
        }

        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('File tải lên không hợp lệ.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($allowedTypes[$mimeType])) {
            throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.');
        }

        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/mon-an/';

        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
                throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
            }
        }

        // Tên ảnh ngẫu nhiên
        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];

        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
            throw new RuntimeException('Không thể lưu ảnh lên máy chủ.');
        }

        return 'public/uploads/mon-an/' . $fileName;
    }

    /**
     * Xóa ảnh cũ (chỉ ảnh đã tải lên trong public/uploads/mon-an/) khi món đổi sang ảnh khác.
     */
    private function xoaAnhCu(?string $imagePath): void
    {
        if (!$imagePath || !str_starts_with($imagePath, 'public/uploads/mon-an/')) {
            return;
        }

        $filePath = dirname(__DIR__, 2) . '/public/uploads/mon-an/' . basename($imagePath);

        if (is_file($filePath)) {
            unlink($filePath);
        }
    }

    /**
     * Đọc và kiểm tra dữ liệu form món ăn.
     * @return array{0: string[], 1: array} [danh sách lỗi, dữ liệu đã làm sạch]
     */
    private function docDuLieuMonAn(): array
    {
        $errors = [];

        $data = [
            'ten_mon_an' => trim((string)($_POST['ten_mon_an'] ?? '')),
            'ma_danh_muc' => (int)($_POST['ma_danh_muc'] ?? 0),
            'gia_ban' => trim((string)($_POST['gia_ban'] ?? '')),
            'mo_ta' => trim((string)($_POST['mo_ta'] ?? '')),
            'duong_dan_anh' => trim((string)($_POST['duong_dan_anh'] ?? '')),
            'con_hang' => isset($_POST['con_hang']) ? 1 : 0,
        ];

        if ($data['ten_mon_an'] === '' || mb_strlen($data['ten_mon_an']) > 100) {
            $errors[] = 'Tên món ăn không được để trống và tối đa 100 ký tự.';
        }

        // Giá là số nguyên (VNĐ), tối đa 9 chữ số
        if (!preg_match('/^[0-9]{1,9}$/', $data['gia_ban'])) {
            $errors[] = 'Giá bán phải là số nguyên không âm (VNĐ).';
        } else {
            $data['gia_ban'] = (int)$data['gia_ban'];
        }

        if ($data['ma_danh_muc'] <= 0 || !$this->categoryModel->layTheoMa($data['ma_danh_muc'])) {
            $errors[] = 'Vui lòng chọn danh mục hợp lệ.';
        }

        if (mb_strlen($data['mo_ta']) > 2000) {
            $errors[] = 'Mô tả tối đa 2000 ký tự.';
        }

        // Ảnh: để trống, hoặc đường dẫn nội bộ public/images/... hay public/uploads/..., hoặc địa chỉ http(s)
        $image = $data['duong_dan_anh'];
        if ($image !== '') {
            $isLocal = preg_match('#^public/(images|uploads)/[A-Za-z0-9_\-./]+$#', $image) && !str_contains($image, '..');
            $isUrl = filter_var($image, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $image);

            if (strlen($image) > 255 || (!$isLocal && !$isUrl)) {
                $errors[] = 'Đường dẫn hình ảnh phải bắt đầu bằng public/images/, public/uploads/ hoặc là địa chỉ http(s) (tối đa 255 ký tự).';
            }
        }

        return [$errors, $data];
    }

    /**
     * Danh sách món ăn thuộc chi nhánh đang quản lý.
     */
    public function danhSach(): void
    {
    $branch = $this->layChiNhanhQuanLy();

    $products = [];
    $categories = [];
    $errorMessage = '';

    // Lấy danh sách món ăn của chi nhánh
    try {
        $products = $this->productModel->layTheoChiNhanh(
            (int)$branch['ma_cua_hang']
        );
    } catch (PDOException $e) {
        error_log('BranchController::index - ' . $e->getMessage());
        $errorMessage = 'Không thể tải danh sách món ăn.';
    }

    // Lấy danh sách danh mục dùng chung
    try {
        $categories = $this->categoryModel->layTatCa();
    } catch (PDOException $e) {
        error_log('BranchController::index categories - ' . $e->getMessage());
        $errorMessage = 'Không thể tải danh mục món ăn.';
    }

        require __DIR__ . '/../Views/chi_nhanh/mon_an.php';
    }

    /**
     * Hiển thị form thêm món ăn.
     */
    public function them(): void
    {
        $branch = $this->layChiNhanhQuanLy();

        // Điền lại dữ liệu đã nhập nếu lần trước nhập sai
        $product = pull_old();
        $categories = [];

        try {
            $categories = $this->categoryModel->layTatCa();
        } catch (PDOException $e) {
            error_log('BranchController::create - ' . $e->getMessage());
            $errorMessage = 'Không thể tải danh mục món ăn.';
        }

        require __DIR__ . '/../Views/chi_nhanh/form_mon_an.php';
    }

    /**
     * Lưu món ăn mới.
     */
    public function luu(): void
    {
        $branch = $this->layChiNhanhQuanLy();
        verify_csrf();

        [$errors, $data] = $this->docDuLieuMonAn();

        if ($errors !== []) {
            flash('error', implode(' ', $errors));
            remember_old($data);
            redirect('index.php?route=branch/product-create');
        }

        try {
            $data['ma_cua_hang'] = (int)$branch['ma_cua_hang'];

            // Có chọn file thì dùng ảnh tải lên, không thì giữ đường dẫn nhập tay (nếu có)
            $data['duong_dan_anh'] = (string)$this->taiAnhLen(
                $_FILES['hinh_anh'] ?? null,
                $data['duong_dan_anh'] !== '' ? $data['duong_dan_anh'] : null
            );

            $this->productModel->them($data);
            $this->productModel->dongBoTinhTrangTheoChiNhanh($data['ma_cua_hang']);

            flash('success', 'Thêm món ăn thành công.');
            redirect('index.php?route=branch/products');
        } catch (PDOException $e) {
            error_log('BranchController::store - ' . $e->getMessage());
            flash('error', 'Không thể thêm món ăn. Vui lòng kiểm tra dữ liệu.');
            remember_old($data);
            redirect('index.php?route=branch/product-create');
        } catch (RuntimeException $e) {
            // Lỗi tải ảnh (thông báo đã viết sẵn cho người dùng)
            error_log('BranchController::store - ' . $e->getMessage());
            flash('error', $e->getMessage());
            remember_old($data);
            redirect('index.php?route=branch/product-create');
        }
    }

    /**
     * Hiển thị form chỉnh sửa món ăn.
     */
    public function hienThiSua(): void
    {
        $branch = $this->layChiNhanhQuanLy();

        $productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$productId) {
            redirect('index.php?route=branch/products');
        }

        $product = $this->productModel->layTheoMa($productId);

        // Không cho quản lý sửa món của chi nhánh khác.
        if (
            !$product ||
            (int)($product['ma_cua_hang'] ?? 0) !== (int)$branch['ma_cua_hang']
        ) {
            abort(404, 'Không tìm thấy món ăn.');
        }

        // Nếu lần lưu trước nhập sai thì hiển thị lại dữ liệu đã nhập
        $old = pull_old();
        if ($old !== null) {
            $product = array_merge($product, $old, ['ma_mon_an' => $product['ma_mon_an']]);
        }

        $categories = $this->categoryModel->layTatCa();

        require __DIR__ . '/../Views/chi_nhanh/form_mon_an.php';
    }

    /**
     * Cập nhật món ăn.
     */
    public function capNhat(): void
    {
        $branch = $this->layChiNhanhQuanLy();
        verify_csrf();

        $branchId = (int)$branch['ma_cua_hang'];
        $productId = (int)($_POST['ma_mon_an'] ?? 0);
        $product = $this->productModel->layTheoMa($productId);

        if (!$product || (int)($product['ma_cua_hang'] ?? 0) !== $branchId) {
            abort(404, 'Không tìm thấy món ăn.');
        }

        $editUrl = 'index.php?route=branch/product-edit&id=' . $productId;

        [$errors, $data] = $this->docDuLieuMonAn();

        if ($errors !== []) {
            flash('error', implode(' ', $errors));
            remember_old($data);
            redirect($editUrl);
        }

        try {
            // Có chọn file thì dùng ảnh mới, không thì giữ đường dẫn trong ô nhập (mặc định là ảnh cũ)
            $oldImage = (string)($product['duong_dan_anh'] ?? '');
            $data['duong_dan_anh'] = (string)$this->taiAnhLen(
                $_FILES['hinh_anh'] ?? null,
                $data['duong_dan_anh'] !== '' ? $data['duong_dan_anh'] : null
            );

            // Truyền cả mã món và mã chi nhánh để giới hạn quyền cập nhật.
            $this->productModel->capNhat($productId, $branchId, $data);
            $this->productModel->dongBoTinhTrangTheoChiNhanh($branchId);

            // Đã đổi sang ảnh khác thì xóa file ảnh cũ đã tải lên
            if ($data['duong_dan_anh'] !== $oldImage) {
                $this->xoaAnhCu($oldImage);
            }

            flash('success', 'Cập nhật món ăn thành công.');
            redirect('index.php?route=branch/products');
        } catch (PDOException $e) {
            error_log('BranchController::update - ' . $e->getMessage());
            flash('error', 'Không thể cập nhật món ăn.');
            remember_old($data);
            redirect($editUrl);
        } catch (RuntimeException $e) {
            // Lỗi tải ảnh (thông báo đã viết sẵn cho người dùng)
            error_log('BranchController::update - ' . $e->getMessage());
            flash('error', $e->getMessage());
            remember_old($data);
            redirect($editUrl);
        }
    }

    /**
     * Xóa món ăn.
     */
    public function xoa(): void
    {
        $branch = $this->layChiNhanhQuanLy();
        verify_csrf();

        $branchId = (int)$branch['ma_cua_hang'];
        $productId = (int)($_POST['ma_mon_an'] ?? 0);
        $product = $this->productModel->layTheoMa($productId);

        if (!$product || (int)($product['ma_cua_hang'] ?? 0) !== $branchId) {
            abort(404, 'Không tìm thấy món ăn.');
        }

        try {
            $this->productModel->xoa($productId, $branchId);

            flash('success', 'Xóa món ăn thành công.');
        } catch (PDOException $e) {
            error_log('BranchController::delete - ' . $e->getMessage());
            flash('error', 'Không thể xóa món ăn đã có trong giỏ hàng hoặc đơn hàng. Món đã bán cần được giữ lại để lưu lịch sử đơn hàng.');
        }

        redirect('index.php?route=branch/products');
    }
}
