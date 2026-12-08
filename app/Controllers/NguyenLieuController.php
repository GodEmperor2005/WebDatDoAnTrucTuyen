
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
    public function index(): void
    {
        $this->kiemTraQuyen();

        $nguyenLieus = $this->nguyenLieuModel->getAll();

        require __DIR__ . '/../Views/nguyen_lieu/index.php';
    }

    // Thêm nguyên liệu
    public function create(): void
    {
        $this->kiemTraQuyen();

        if (!is_post()) {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        verify_csrf();

        try {
            $ten = trim((string)($_POST['ten_nguyen_lieu'] ?? ''));
            $donVi = trim((string)($_POST['don_vi_tinh'] ?? ''));
            $moTa = trim((string)($_POST['mo_ta'] ?? ''));

            if ($ten === '' || $donVi === '') {
                throw new Exception('Vui lòng nhập đầy đủ tên và đơn vị tính.');
            }

            if ($this->nguyenLieuModel->isNameExists($ten)) {
                throw new Exception('Tên nguyên liệu đã tồn tại.');
            }

            $this->nguyenLieuModel->create([
                'ten_nguyen_lieu' => $ten,
                'don_vi_tinh' => $donVi,
                'mo_ta' => $moTa !== '' ? $moTa : null
            ]);

            flash('success', 'Thêm nguyên liệu thành công!');

        } catch (PDOException $e) {
            error_log($e->getMessage());
            flash('error', 'Không thể thêm nguyên liệu. Vui lòng kiểm tra dữ liệu.');

        } catch (Exception $e) {
            flash('error', $e->getMessage());
        }

        redirect('index.php?route=branch/ingredients');
    }

    // Hiển thị form sửa nguyên liệu
    public function edit(): void
    {
        $this->kiemTraQuyen();

        $id = (int)($_GET['id'] ?? 0);

        $nguyenLieu = $this->nguyenLieuModel->getById($id);

        if (!$nguyenLieu) {
            flash('error', 'Nguyên liệu không tồn tại.');
            redirect('index.php?route=branch/ingredients');
        }

        require __DIR__ . '/../Views/nguyen_lieu/sua.php';
    }

    // Cập nhật nguyên liệu
    public function update(): void
    {
        $this->kiemTraQuyen();

        if (!is_post()) {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        verify_csrf();

        try {
            $id = (int)($_POST['ma_nguyen_lieu'] ?? 0);
            $ten = trim((string)($_POST['ten_nguyen_lieu'] ?? ''));
            $donVi = trim((string)($_POST['don_vi_tinh'] ?? ''));
            $moTa = trim((string)($_POST['mo_ta'] ?? ''));

            if ($id <= 0 || !$this->nguyenLieuModel->getById($id)) {
                throw new Exception('Nguyên liệu không tồn tại.');
            }

            if ($ten === '' || $donVi === '') {
                throw new Exception('Vui lòng nhập đầy đủ tên và đơn vị tính.');
            }

            if ($this->nguyenLieuModel->isNameExists($ten, $id)) {
                throw new Exception('Tên nguyên liệu đã tồn tại.');
            }

            $this->nguyenLieuModel->update($id, [
                'ten_nguyen_lieu' => $ten,
                'don_vi_tinh' => $donVi,
                'mo_ta' => $moTa !== '' ? $moTa : null
            ]);

            flash('success', 'Cập nhật nguyên liệu thành công!');

        } catch (PDOException $e) {
            error_log($e->getMessage());
            flash('error', 'Không thể cập nhật nguyên liệu.');

        } catch (Exception $e) {
            flash('error', $e->getMessage());
        }

        redirect('index.php?route=branch/ingredients');
    }

    // Xóa nguyên liệu
    public function delete(): void
    {
        $this->kiemTraQuyen();

        if (!is_post()) {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        verify_csrf();

        try {
            $id = (int)($_POST['ma_nguyen_lieu'] ?? 0);

            if ($id <= 0 || !$this->nguyenLieuModel->getById($id)) {
                throw new Exception('Nguyên liệu không tồn tại.');
            }

            $this->nguyenLieuModel->delete($id);

            flash('success', 'Xóa nguyên liệu thành công!');

        } catch (PDOException $e) {
            error_log($e->getMessage());
            flash('error', 'Không thể xóa nguyên liệu vì đang được sử dụng trong dữ liệu khác.');

        } catch (Exception $e) {
            flash('error', $e->getMessage());
        }

        redirect('index.php?route=branch/ingredients');
    }
}
