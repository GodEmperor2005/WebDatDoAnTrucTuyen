<?php

class ChiNhanhMonAnController
{
    private CuaHang $cuaHangModel;
    private DanhMuc $danhMucModel;
    private MonAn $monAnModel;

    public function __construct()
    {
        $this->cuaHangModel = new CuaHang();
        $this->danhMucModel = new DanhMuc();
        $this->monAnModel = new MonAn();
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
     * Không chọn file thì trả về $anhCu (giữ nguyên ảnh / đường dẫn đang có).
     */
    private function taiAnhLen(?array $file, ?string $anhCu = null): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $anhCu;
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

        $loaiChoPhep = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($loaiChoPhep[$mimeType])) {
            throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.');
        }

        $thuMuc = dirname(__DIR__, 2) . '/public/uploads/mon-an/';

        if (!is_dir($thuMuc)) {
            if (!mkdir($thuMuc, 0775, true) && !is_dir($thuMuc)) {
                throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
            }
        }

        $tenFile = bin2hex(random_bytes(16)) . '.' . $loaiChoPhep[$mimeType];

        if (!move_uploaded_file($file['tmp_name'], $thuMuc . $tenFile)) {
            throw new RuntimeException('Không thể lưu ảnh lên máy chủ.');
        }

        return 'public/uploads/mon-an/' . $tenFile;
    }

    /**
     * Xóa ảnh cũ (chỉ ảnh đã tải lên trong public/uploads/mon-an/) khi món đổi sang ảnh khác.
     */
    private function xoaAnhCu(?string $duongDan): void
    {
        if (!$duongDan || !str_starts_with($duongDan, 'public/uploads/mon-an/')) {
            return;
        }

        $filePath = dirname(__DIR__, 2) . '/public/uploads/mon-an/' . basename($duongDan);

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
        $loi = [];

        $duLieu = [
            'ten_mon_an' => trim((string)($_POST['ten_mon_an'] ?? '')),
            'ma_danh_muc' => (int)($_POST['ma_danh_muc'] ?? 0),
            'gia_ban' => trim((string)($_POST['gia_ban'] ?? '')),
            'mo_ta' => trim((string)($_POST['mo_ta'] ?? '')),
            'duong_dan_anh' => trim((string)($_POST['duong_dan_anh'] ?? '')),
            'con_hang' => isset($_POST['con_hang']) ? 1 : 0,
        ];

        if ($duLieu['ten_mon_an'] === '' || mb_strlen($duLieu['ten_mon_an']) > 100) {
            $loi[] = 'Tên món ăn không được để trống và tối đa 100 ký tự.';
        }

        if (!preg_match('/^[0-9]{1,9}$/', $duLieu['gia_ban'])) {
            $loi[] = 'Giá bán phải là số nguyên không âm (VNĐ).';
        } else {
            $duLieu['gia_ban'] = (int)$duLieu['gia_ban'];
        }

        if ($duLieu['ma_danh_muc'] <= 0 || !$this->danhMucModel->layTheoId($duLieu['ma_danh_muc'])) {
            $loi[] = 'Vui lòng chọn danh mục hợp lệ.';
        }

        if (mb_strlen($duLieu['mo_ta']) > 2000) {
            $loi[] = 'Mô tả tối đa 2000 ký tự.';
        }

        $anh = $duLieu['duong_dan_anh'];
        if ($anh !== '') {
            $laNoiBo = preg_match('#^public/(images|uploads)/[A-Za-z0-9_\-./]+$#', $anh) && !str_contains($anh, '..');
            $laUrl = filter_var($anh, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $anh);

            if (strlen($anh) > 255 || (!$laNoiBo && !$laUrl)) {
                $loi[] = 'Đường dẫn hình ảnh phải bắt đầu bằng public/images/, public/uploads/ hoặc là địa chỉ http(s) (tối đa 255 ký tự).';
            }
        }

        return [$loi, $duLieu];
    }

    /**
     * Danh sách món ăn thuộc chi nhánh đang quản lý.
     */
    public function danhSach(): void
    {
        $CuaHang = $this->layChiNhanhQuanLy();

        $products = [];
        $categories = [];
        $errorMessage = '';

        try {
            $products = $this->monAnModel->layTheoCuaHang(
                (int)$CuaHang['ma_cua_hang']
            );
        } catch (PDOException $e) {
            error_log('ChiNhanhMonAnController::danhSach - ' . $e->getMessage());
            $errorMessage = 'Không thể tải danh sách món ăn.';
        }

        try {
            $categories = $this->danhMucModel->layTatCa();
        } catch (PDOException $e) {
            error_log('ChiNhanhMonAnController::danhSach categories - ' . $e->getMessage());
            $errorMessage = 'Không thể tải danh mục món ăn.';
        }

        require __DIR__ . '/../Views/chi_nhanh/mon_an.php';
    }

    /**
     * Hiển thị form thêm món ăn.
     */
    public function formThem(): void
    {
        $CuaHang = $this->layChiNhanhQuanLy();
        $MonAn = pull_old();
        $categories = [];

        try {
            $categories = $this->danhMucModel->layTatCa();
        } catch (PDOException $e) {
            error_log('ChiNhanhMonAnController::formThem - ' . $e->getMessage());
            $errorMessage = 'Không thể tải danh mục món ăn.';
        }

        require __DIR__ . '/../Views/chi_nhanh/form_mon_an.php';
    }

    /**
     * Lưu món ăn mới.
     */
    public function them(): void
    {
        $CuaHang = $this->layChiNhanhQuanLy();
        verify_csrf();

        [$loi, $duLieu] = $this->docDuLieuMonAn();

        if ($loi !== []) {
            flash('error', implode(' ', $loi));
            remember_old($duLieu);
            redirect('index.php?route=branch/product-create');
        }

        try {
            $duLieu['ma_cua_hang'] = (int)$CuaHang['ma_cua_hang'];
            $duLieu['duong_dan_anh'] = (string)$this->taiAnhLen(
                $_FILES['hinh_anh'] ?? null,
                $duLieu['duong_dan_anh'] !== '' ? $duLieu['duong_dan_anh'] : null
            );

            $this->monAnModel->them($duLieu);

            flash('success', 'Thêm món ăn thành công.');
            redirect('index.php?route=branch/products');
        } catch (PDOException $e) {
            error_log('ChiNhanhMonAnController::them - ' . $e->getMessage());
            flash('error', 'Không thể thêm món ăn. Vui lòng kiểm tra dữ liệu.');
            remember_old($duLieu);
            redirect('index.php?route=branch/product-create');
        } catch (RuntimeException $e) {
            error_log('ChiNhanhMonAnController::them - ' . $e->getMessage());
            flash('error', $e->getMessage());
            remember_old($duLieu);
            redirect('index.php?route=branch/product-create');
        }
    }

    /**
     * Hiển thị form chỉnh sửa món ăn.
     */
    public function formSua(): void
    {
        $CuaHang = $this->layChiNhanhQuanLy();
        $maMonAn = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$maMonAn) {
            redirect('index.php?route=branch/products');
        }

        $MonAn = $this->monAnModel->layTheoId($maMonAn);

        if (
            !$MonAn ||
            (int)($MonAn['ma_cua_hang'] ?? 0) !== (int)$CuaHang['ma_cua_hang']
        ) {
            abort(404, 'Không tìm thấy món ăn.');
        }

        $old = pull_old();
        if ($old !== null) {
            $MonAn = array_merge($MonAn, $old, ['ma_mon_an' => $MonAn['ma_mon_an']]);
        }

        $categories = $this->danhMucModel->layTatCa();

        require __DIR__ . '/../Views/chi_nhanh/form_mon_an.php';
    }

    /**
     * Cập nhật món ăn.
     */
    public function sua(): void
    {
        $CuaHang = $this->layChiNhanhQuanLy();
        verify_csrf();

        $maCuaHang = (int)$CuaHang['ma_cua_hang'];
        $maMonAn = (int)($_POST['ma_mon_an'] ?? 0);
        $MonAn = $this->monAnModel->layTheoId($maMonAn);

        if (!$MonAn || (int)($MonAn['ma_cua_hang'] ?? 0) !== $maCuaHang) {
            abort(404, 'Không tìm thấy món ăn.');
        }

        $editUrl = 'index.php?route=branch/product-edit&id=' . $maMonAn;

        [$loi, $duLieu] = $this->docDuLieuMonAn();

        if ($loi !== []) {
            flash('error', implode(' ', $loi));
            remember_old($duLieu);
            redirect($editUrl);
        }

        try {
            $anhCu = (string)($MonAn['duong_dan_anh'] ?? '');
            $duLieu['duong_dan_anh'] = (string)$this->taiAnhLen(
                $_FILES['hinh_anh'] ?? null,
                $duLieu['duong_dan_anh'] !== '' ? $duLieu['duong_dan_anh'] : null
            );

            $this->monAnModel->capNhat($maMonAn, $maCuaHang, $duLieu);

            if ($duLieu['duong_dan_anh'] !== $anhCu) {
                $this->xoaAnhCu($anhCu);
            }

            flash('success', 'Cập nhật món ăn thành công.');
            redirect('index.php?route=branch/products');
        } catch (PDOException $e) {
            error_log('ChiNhanhMonAnController::sua - ' . $e->getMessage());
            flash('error', 'Không thể cập nhật món ăn.');
            remember_old($duLieu);
            redirect($editUrl);
        } catch (RuntimeException $e) {
            error_log('ChiNhanhMonAnController::sua - ' . $e->getMessage());
            flash('error', $e->getMessage());
            remember_old($duLieu);
            redirect($editUrl);
        }
    }

    /**
     * Xóa món ăn.
     */
    public function xoa(): void
    {
        $CuaHang = $this->layChiNhanhQuanLy();
        verify_csrf();

        $maCuaHang = (int)$CuaHang['ma_cua_hang'];
        $maMonAn = (int)($_POST['ma_mon_an'] ?? 0);
        $MonAn = $this->monAnModel->layTheoId($maMonAn);

        if (!$MonAn || (int)($MonAn['ma_cua_hang'] ?? 0) !== $maCuaHang) {
            abort(404, 'Không tìm thấy món ăn.');
        }

        try {
            $this->monAnModel->xoa($maMonAn, $maCuaHang);
            flash('success', 'Xóa món ăn thành công.');
        } catch (PDOException $e) {
            error_log('ChiNhanhMonAnController::xoa - ' . $e->getMessage());
            flash('error', 'Không thể xóa món ăn đã có trong giỏ hàng hoặc đơn hàng. Hãy bỏ chọn "Còn hàng" để ẩn món này.');
        }

        redirect('index.php?route=branch/products');
    }
}