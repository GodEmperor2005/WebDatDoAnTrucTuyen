
<?php

class NguyenLieuController
{
    private NguyenLieu $nguyenLieuModel;

    public function __construct()
    {
        $this->nguyenLieuModel = new NguyenLieu();
    }

    // Kiểm tra quyền quản lý chi nhánh
    private function kiemTraQuyen(): void
    {
        $user = $_SESSION['user'] ?? null;

        if (!$user || ($user['vai_tro'] ?? '') !== 'quan_ly_chi_nhanh') {
            http_response_code(403);
            exit('Bạn không có quyền thực hiện chức năng này.');
        }
    }

    // Hiển thị danh sách nguyên liệu
    public function danhSach(): void
    {
        $this->kiemTraQuyen();

        $nguyenLieus = $this->nguyenLieuModel->layTatCa();

        require __DIR__ . '/../Views/nguyen_lieu/danh_sach.php';
    }

    // Thêm nguyên liệu
    public function them(): void
    {
        $this->kiemTraQuyen();

        if (!la_post()) {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        kiem_tra_csrf();

        try {
            $ten = trim((string)($_POST['ten_nguyen_lieu'] ?? ''));
            $donVi = trim((string)($_POST['don_vi_tinh'] ?? ''));
            $moTa = trim((string)($_POST['mo_ta'] ?? ''));

            if ($ten === '' || $donVi === '') {
                throw new Exception('Vui lòng nhập đầy đủ tên và đơn vị tính.');
            }

            if ($this->nguyenLieuModel->tenDaTonTai($ten)) {
                throw new Exception('Tên nguyên liệu đã tồn tại.');
            }

            $this->nguyenLieuModel->them([
                'ten_nguyen_lieu' => $ten,
                'don_vi_tinh' => $donVi,
                'mo_ta' => $moTa !== '' ? $moTa : null
            ]);

            thong_bao('success', 'Thêm nguyên liệu thành công!');

        } catch (PDOException $e) {
            error_log($e->getMessage());
            thong_bao('error', 'Không thể thêm nguyên liệu. Vui lòng kiểm tra dữ liệu.');

        } catch (Exception $e) {
            thong_bao('error', $e->getMessage());
        }

        chuyen_huong('index.php?route=branch/ingredients');
    }

    // Hiển thị form sửa nguyên liệu
    public function hienThiSua(): void
    {
        $this->kiemTraQuyen();

        $id = (int)($_GET['id'] ?? 0);

        $nguyenLieu = $this->nguyenLieuModel->layTheoMa($id);

        if (!$nguyenLieu) {
            thong_bao('error', 'Nguyên liệu không tồn tại.');
            chuyen_huong('index.php?route=branch/ingredients');
        }

        require __DIR__ . '/../Views/nguyen_lieu/sua.php';
    }

    // Cập nhật nguyên liệu
    public function capNhat(): void
    {
        $this->kiemTraQuyen();

        if (!la_post()) {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        kiem_tra_csrf();

        try {
            $id = (int)($_POST['ma_nguyen_lieu'] ?? 0);
            $ten = trim((string)($_POST['ten_nguyen_lieu'] ?? ''));
            $donVi = trim((string)($_POST['don_vi_tinh'] ?? ''));
            $moTa = trim((string)($_POST['mo_ta'] ?? ''));

            if ($id <= 0 || !$this->nguyenLieuModel->layTheoMa($id)) {
                throw new Exception('Nguyên liệu không tồn tại.');
            }

            if ($ten === '' || $donVi === '') {
                throw new Exception('Vui lòng nhập đầy đủ tên và đơn vị tính.');
            }

            if ($this->nguyenLieuModel->tenDaTonTai($ten, $id)) {
                throw new Exception('Tên nguyên liệu đã tồn tại.');
            }

            $this->nguyenLieuModel->capNhat($id, [
                'ten_nguyen_lieu' => $ten,
                'don_vi_tinh' => $donVi,
                'mo_ta' => $moTa !== '' ? $moTa : null
            ]);

            thong_bao('success', 'Cập nhật nguyên liệu thành công!');

        } catch (PDOException $e) {
            error_log($e->getMessage());
            thong_bao('error', 'Không thể cập nhật nguyên liệu.');

        } catch (Exception $e) {
            thong_bao('error', $e->getMessage());
        }

        chuyen_huong('index.php?route=branch/ingredients');
    }

    // Xóa nguyên liệu
    public function xoa(): void
    {
        $this->kiemTraQuyen();

        if (!la_post()) {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        kiem_tra_csrf();

        try {
            $id = (int)($_POST['ma_nguyen_lieu'] ?? 0);

            if ($id <= 0 || !$this->nguyenLieuModel->layTheoMa($id)) {
                throw new Exception('Nguyên liệu không tồn tại.');
            }

            $this->nguyenLieuModel->xoa($id);

            thong_bao('success', 'Xóa nguyên liệu thành công!');

        } catch (PDOException $e) {
            error_log($e->getMessage());
            thong_bao('error', 'Không thể xóa nguyên liệu vì đang được sử dụng trong dữ liệu khác.');

        } catch (Exception $e) {
            thong_bao('error', $e->getMessage());
        }

        chuyen_huong('index.php?route=branch/ingredients');
    }
}
