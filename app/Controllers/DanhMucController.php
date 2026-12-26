
<?php

class DanhMucController
{
    private DanhMuc $danhMucModel;
    private ChiNhanh $chiNhanhModel;

    public function __construct()
    {
        $this->danhMucModel = new DanhMuc();
        $this->chiNhanhModel = new ChiNhanh();
    }

    // Kiểm tra quyền quản lý chi nhánh
    private function kiemTraQuyen(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $nguoiDung = $_SESSION['user'] ?? null;

        // Kiểm tra đăng nhập và vai trò
        if (
            !$nguoiDung ||
            ($nguoiDung['vai_tro'] ?? '') !== 'quan_ly_chi_nhanh'
        ) {
            redirect('index.php?route=login');
        }

        $maNguoiDung = (int)($nguoiDung['ma_nguoi_dung'] ?? 0);

        if ($maNguoiDung <= 0) {
            http_response_code(403);
            exit('Bạn không có quyền truy cập.');
        }

        // Kiểm tra người dùng đã được gán chi nhánh chưa
        $chiNhanh = $this->chiNhanhModel->layTheoQuanLy($maNguoiDung);

        if (!$chiNhanh) {
            http_response_code(403);
            exit('Tài khoản chưa được gán quản lý chi nhánh.');
        }
    }

    // Kiểm tra tên danh mục
    private function kiemTraTenDanhMuc(string $tenDanhMuc): ?string
    {
        $tenDanhMuc = trim($tenDanhMuc);

        if ($tenDanhMuc === '') {
            return 'Vui lòng nhập tên danh mục.';
        }

        $doDai = function_exists('mb_strlen')
            ? mb_strlen($tenDanhMuc, 'UTF-8')
            : preg_match_all('/./us', $tenDanhMuc);

        if ($doDai > 100) {
            return 'Tên danh mục không được vượt quá 100 ký tự.';
        }

        return null;
    }

    // Hiển thị danh sách danh mục
    public function danhSach(): void
    {
        $this->kiemTraQuyen();

        try {
            $danhMucs = $this->danhMucModel->layTatCa();

            require __DIR__ . '/../Views/danh_muc/index.php';

        } catch (Throwable $e) {
            error_log($e->getMessage());

            http_response_code(500);
            exit('Không thể tải danh sách danh mục.');
        }
    }

    // Thêm danh mục
    public function them(): void
    {
        $this->kiemTraQuyen();

        if (!is_post()) {
            redirect('index.php?route=branch/categories');
        }

        verify_csrf();

        $tenDanhMuc = trim($_POST['ten_danh_muc'] ?? '');
        $moTa = trim($_POST['mo_ta'] ?? '');

        // Kiểm tra dữ liệu
        $loi = $this->kiemTraTenDanhMuc($tenDanhMuc);

        if ($loi !== null) {
            flash('error', $loi);
            redirect('index.php?route=branch/categories');
        }

        try {
            // Kiểm tra tên danh mục đã tồn tại chưa
            if ($this->danhMucModel->tenDaTonTai($tenDanhMuc)) {
                flash('error', 'Tên danh mục đã tồn tại.');
                redirect('index.php?route=branch/categories');
            }

            $this->danhMucModel->them([
                'ten_danh_muc' => $tenDanhMuc,
                'mo_ta' => $moTa
            ]);

            flash('success', 'Thêm danh mục thành công!');

        } catch (PDOException $e) {
            error_log($e->getMessage());

            flash('error', 'Không thể thêm danh mục. Vui lòng kiểm tra lại dữ liệu.');
        }

        redirect('index.php?route=branch/categories');
    }

    // Hiển thị form sửa danh mục
    public function hienThiSua(): void
    {
        $this->kiemTraQuyen();

        $maDanhMuc = (int)($_GET['id'] ?? 0);

        if ($maDanhMuc <= 0) {
            flash('error', 'Mã danh mục không hợp lệ.');
            redirect('index.php?route=branch/categories');
        }

        try {
            $danhMuc = $this->danhMucModel->layTheoMa($maDanhMuc);

            if (!$danhMuc) {
                flash('error', 'Danh mục không tồn tại.');
                redirect('index.php?route=branch/categories');
            }

            require __DIR__ . '/../Views/danh_muc/sua.php';

        } catch (Throwable $e) {
            error_log($e->getMessage());

            flash('error', 'Không thể tải thông tin danh mục.');
            redirect('index.php?route=branch/categories');
        }
    }

    // Cập nhật danh mục
    public function sua(): void
    {
        $this->kiemTraQuyen();

        if (!is_post()) {
            redirect('index.php?route=branch/categories');
        }

        verify_csrf();

        $maDanhMuc = (int)($_POST['ma_danh_muc'] ?? 0);
        $tenDanhMuc = trim($_POST['ten_danh_muc'] ?? '');
        $moTa = trim($_POST['mo_ta'] ?? '');

        if ($maDanhMuc <= 0) {
            flash('error', 'Mã danh mục không hợp lệ.');
            redirect('index.php?route=branch/categories');
        }

        $loi = $this->kiemTraTenDanhMuc($tenDanhMuc);

        if ($loi !== null) {
            flash('error', $loi);
            redirect('index.php?route=branch/category-edit&id=' . $maDanhMuc);
        }

        try {
            // Kiểm tra danh mục có tồn tại không
            $danhMuc = $this->danhMucModel->layTheoMa($maDanhMuc);

            if (!$danhMuc) {
                flash('error', 'Danh mục không tồn tại.');
                redirect('index.php?route=branch/categories');
            }

            // Kiểm tra tên mới có bị trùng không
            if ($this->danhMucModel->tenDaTonTai($tenDanhMuc, $maDanhMuc)) {
                flash('error', 'Tên danh mục đã tồn tại.');
                redirect('index.php?route=branch/category-edit&id=' . $maDanhMuc);
            }

            $this->danhMucModel->capNhat($maDanhMuc, [
                'ten_danh_muc' => $tenDanhMuc,
                'mo_ta' => $moTa
            ]);

            flash('success', 'Cập nhật danh mục thành công!');

        } catch (PDOException $e) {
            error_log($e->getMessage());

            flash('error', 'Không thể cập nhật danh mục.');
        }

        redirect('index.php?route=branch/categories');
    }

    // Xóa danh mục
    public function xoa(): void
    {
        $this->kiemTraQuyen();

        if (!is_post()) {
            redirect('index.php?route=branch/categories');
        }

        verify_csrf();

        $maDanhMuc = (int)($_POST['ma_danh_muc'] ?? 0);

        if ($maDanhMuc <= 0) {
            flash('error', 'Mã danh mục không hợp lệ.');
            redirect('index.php?route=branch/categories');
        }

        try {
            // Kiểm tra danh mục có tồn tại không
            $danhMuc = $this->danhMucModel->layTheoMa($maDanhMuc);

            if (!$danhMuc) {
                flash('error', 'Danh mục không tồn tại hoặc đã bị xóa.');
                redirect('index.php?route=branch/categories');
            }

            $this->danhMucModel->xoa($maDanhMuc);

            flash('success', 'Xóa danh mục thành công!');

        } catch (PDOException $e) {
            error_log($e->getMessage());

            flash('error', 'Không thể xóa danh mục.');
        }

        redirect('index.php?route=branch/categories');
    }
}
