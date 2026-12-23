<?php

class CongThucController
{
    private CongThuc $congThucModel;
    private ChiNhanh $branchModel;

    public function __construct()
    {
        $this->congThucModel = new CongThuc();
        $this->branchModel = new ChiNhanh();
    }

    /**
     * Kiểm tra tài khoản và lấy chi nhánh đang quản lý.
     */
    private function layChiNhanhQuanLy(): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $user = $_SESSION['user'] ?? null;

        if (
            !$user ||
            ($user['vai_tro'] ?? '') !== 'quan_ly_chi_nhanh'
        ) {
            header('Location: index.php?route=login');
            exit;
        }

        $userId = (int)($user['ma_nguoi_dung'] ?? 0);

        if ($userId <= 0) {
            http_response_code(403);
            exit('Tài khoản không hợp lệ.');
        }

        $branch = $this->branchModel->layTheoQuanLy($userId);

        if (!$branch) {
            http_response_code(403);
            exit('Tài khoản chưa được gán quản lý chi nhánh.');
        }

        return $branch;
    }

    /**
     * Kiểm tra món ăn có thuộc chi nhánh hiện tại không.
     */
    private function kiemTraMonAn(
        int $maMonAn,
        int $maCuaHang
    ): bool {
        $danhSachMon = $this->congThucModel
            ->layMonAnTheoCuaHang($maCuaHang);

        foreach ($danhSachMon as $mon) {
            if ((int)$mon['ma_mon_an'] === $maMonAn) {
                return true;
            }
        }

        return false;
    }

    /**
     * Hiển thị danh sách công thức.
     */
    public function danhSach(): void
    {
        $chiNhanh = $this->layChiNhanhQuanLy();
        $maCuaHang = (int)$chiNhanh['ma_cua_hang'];

        // Lấy danh sách món ăn của chi nhánh
        $monAns = $this->congThucModel->layMonAnTheoCuaHang($maCuaHang);

        // Lấy mã món ăn được chọn
        $maMonAn = (int)($_GET['ma_mon_an'] ?? 0);

        $congThucs = [];
        $nguyenLieus = [];

        if ($maMonAn > 0) {
            // Kiểm tra món ăn có thuộc chi nhánh hiện tại không
            $monHopLe = false;

            foreach ($monAns as $mon) {
                if ((int)$mon['ma_mon_an'] === $maMonAn) {
                    $monHopLe = true;
                    break;
                }
            }

            if ($monHopLe) {
                $congThucs = $this->congThucModel->layTheoMonAn(
                    $maMonAn,
                    $maCuaHang
                );

                $nguyenLieus = $this->congThucModel->layNguyenLieuChuaCo(
                    $maMonAn,
                    $maCuaHang
                );
            } else {
                $maMonAn = 0;
                thong_bao('error', 'Món ăn không hợp lệ.');
            }
        }

        require_once __DIR__ . '/../Views/cong_thuc/danh_sach.php';
    }

    /**
     * Thêm nguyên liệu vào công thức.
     */
    public function them(): void
    {
        if (!la_post()) {
            http_response_code(405);
            exit('Phương thức không được phép.');
        }

        kiem_tra_csrf();

        $chiNhanh = $this->layChiNhanhQuanLy();
        $maCuaHang = (int)$chiNhanh['ma_cua_hang'];

        $maMonAn = (int)($_POST['ma_mon_an'] ?? 0);
        $maNguyenLieu = (int)($_POST['ma_nguyen_lieu'] ?? 0);
        $soLuong = trim((string)($_POST['so_luong_tieu_hao'] ?? ''));

        if (
            $maMonAn <= 0 ||
            $maNguyenLieu <= 0 ||
            $soLuong === '' ||
            !is_numeric($soLuong) ||
            (float)$soLuong <= 0
        ) {
            thong_bao('error', 'Vui lòng nhập đầy đủ thông tin và định lượng phải lớn hơn 0.');
            chuyen_huong('index.php?route=branch/recipes&ma_mon_an=' . $maMonAn);
        }

        if (!$this->kiemTraMonAn($maMonAn, $maCuaHang)) {
            http_response_code(403);
            exit('Món ăn không thuộc chi nhánh của bạn.');
        }

        try {
            $ketQua = $this->congThucModel->them(
                $maMonAn,
                $maNguyenLieu,
                (float)$soLuong,
                $maCuaHang
            );

            if ($ketQua) {
                // Tự động bật/tắt con_hang theo tồn kho nguyên liệu sau khi thêm công thức
                (new MonAn())->dongBoTinhTrangTheoChiNhanh($maCuaHang);
                thong_bao('success', 'Thêm nguyên liệu vào công thức thành công.');
            } else {
                thong_bao('error', 'Không thể thêm nguyên liệu. Có thể nguyên liệu đã tồn tại trong công thức.');
            }
        } catch (PDOException $e) {
            thong_bao('error', 'Không thể thêm nguyên liệu. Vui lòng kiểm tra lại dữ liệu.');
        }

        chuyen_huong('index.php?route=branch/recipes&ma_mon_an=' . $maMonAn);
    }

    /**
     * Hiển thị trang sửa công thức.
     */
    public function hienThiSua(): void
    {
        $chiNhanh = $this->layChiNhanhQuanLy();
        $maCuaHang = (int)$chiNhanh['ma_cua_hang'];

        $maCongThuc = (int)($_GET['id'] ?? 0);

        if ($maCongThuc <= 0) {
            thong_bao('error', 'Mã công thức không hợp lệ.');
            chuyen_huong('index.php?route=branch/recipes');
        }

        $congThuc = $this->congThucModel
            ->layTheoMa($maCongThuc, $maCuaHang);

        if (!$congThuc) {
            http_response_code(404);
            exit('Không tìm thấy công thức.');
        }

        require_once __DIR__ . '/../Views/cong_thuc/sua.php';
    }

    /**
     * Cập nhật định lượng nguyên liệu.
     */
    public function capNhat(): void
    {
        if (!la_post()) {
            http_response_code(405);
            exit('Phương thức không được phép.');
        }

        kiem_tra_csrf();

        $chiNhanh = $this->layChiNhanhQuanLy();
        $maCuaHang = (int)$chiNhanh['ma_cua_hang'];

        $maCongThuc = (int)($_POST['ma_cong_thuc'] ?? 0);
        $soLuong = trim((string)($_POST['so_luong_tieu_hao'] ?? ''));

        if (
            $maCongThuc <= 0 ||
            $soLuong === '' ||
            !is_numeric($soLuong) ||
            (float)$soLuong <= 0
        ) {
            thong_bao('error', 'Định lượng phải là số lớn hơn 0.');
            chuyen_huong('index.php?route=branch/recipes');
        }

        $congThuc = $this->congThucModel
            ->layTheoMa($maCongThuc, $maCuaHang);

        if (!$congThuc) {
            http_response_code(404);
            exit('Không tìm thấy công thức.');
        }

        $maMonAn = (int)$congThuc['ma_mon_an'];

        try {
            $ketQua = $this->congThucModel->capNhat(
                $maCongThuc,
                (float)$soLuong,
                $maCuaHang
            );

            if ($ketQua) {
                // Tự động bật/tắt con_hang theo tồn kho nguyên liệu sau khi cập nhật định lượng
                (new MonAn())->dongBoTinhTrangTheoChiNhanh($maCuaHang);
                thong_bao('success', 'Cập nhật công thức thành công.');
            } else {
                thong_bao('error', 'Không có thay đổi hoặc cập nhật thất bại.');
            }
        } catch (PDOException $e) {
            thong_bao('error', 'Không thể cập nhật công thức.');
        }

        chuyen_huong('index.php?route=branch/recipes&ma_mon_an=' . $maMonAn);
    }

    /**
     * Xóa nguyên liệu khỏi công thức.
     */
    public function xoa(): void
    {
        if (!la_post()) {
            http_response_code(405);
            exit('Phương thức không được phép.');
        }

        kiem_tra_csrf();

        $chiNhanh = $this->layChiNhanhQuanLy();
        $maCuaHang = (int)$chiNhanh['ma_cua_hang'];

        $maCongThuc = (int)($_POST['ma_cong_thuc'] ?? 0);

        if ($maCongThuc <= 0) {
            thong_bao('error', 'Mã công thức không hợp lệ.');
            chuyen_huong('index.php?route=branch/recipes');
        }

        $congThuc = $this->congThucModel
            ->layTheoMa($maCongThuc, $maCuaHang);

        if (!$congThuc) {
            http_response_code(404);
            exit('Không tìm thấy công thức.');
        }

        $maMonAn = (int)$congThuc['ma_mon_an'];

        try {
            $ketQua = $this->congThucModel->xoa(
                $maCongThuc,
                $maCuaHang
            );

            if ($ketQua) {
                // Tự động bật/tắt con_hang theo tồn kho nguyên liệu sau khi xóa công thức
                (new MonAn())->dongBoTinhTrangTheoChiNhanh($maCuaHang);
                thong_bao('success', 'Xóa nguyên liệu khỏi công thức thành công.');
            } else {
                thong_bao('error', 'Xóa công thức thất bại.');
            }
        } catch (PDOException $e) {
            thong_bao('error', 'Không thể xóa công thức.');
        }

        chuyen_huong('index.php?route=branch/recipes&ma_mon_an=' . $maMonAn);
    }
}