<?php

/**
 * Kho của chi nhánh:
 * - Nguyên liệu: danh mục dùng chung của toàn hệ thống.
 * - Phiếu nhập: do chi nhánh lập, ghi giá nhập.
 * - Phiếu xuất: TỰ ĐỘNG tạo khi chi nhánh xác nhận đơn (theo công thức món), chỉ xem.
 * - Tồn kho không lưu riêng: tồn = tổng nhập - tổng xuất.
 */
class KhoChiNhanhController
{
    private NguyenLieuKho $ingredientModel;
    private PhieuKho $stockModel;

    public function __construct()
    {
        $this->ingredientModel = new NguyenLieuKho();
        $this->stockModel = new PhieuKho();
    }

    /**
     * Tồn kho hiện tại, các phiếu nhập và phiếu xuất gần đây.
     */
    public function danhSach(): void
    {
        $branch = chi_nhanh_quan_ly();
        $branchId = (int)$branch['ma_cua_hang'];

        $ingredients = [];
        $imports = [];
        $exports = [];

        try {
            $ingredients = $this->ingredientModel->kemTonKho($branchId);
            $imports = $this->stockModel->danhSachPhieuNhap($branchId);
            $exports = $this->stockModel->danhSachPhieuXuat($branchId);
        } catch (PDOException $e) {
            error_log('BranchInventoryController::index - ' . $e->getMessage());
            $errorMessage = 'Không thể tải dữ liệu kho.';
        }

        require __DIR__ . '/../Views/chi_nhanh/ton_kho.php';
    }

    /**
     * Thêm nguyên liệu vào danh mục dùng chung.
     */
    public function luuNguyenLieu(): void
    {
        chi_nhanh_quan_ly();
        kiem_tra_csrf();

        $name = trim((string)($_POST['ten_nguyen_lieu'] ?? ''));
        $unit = trim((string)($_POST['don_vi_tinh'] ?? ''));
        $description = trim((string)($_POST['mo_ta'] ?? ''));

        if ($name === '' || mb_strlen($name) > 100 || $unit === '' || mb_strlen($unit) > 20) {
            thong_bao('error', 'Vui lòng nhập tên nguyên liệu (tối đa 100 ký tự) và đơn vị tính (tối đa 20 ký tự).');
            chuyen_huong('index.php?route=branch/inventory');
        }

        try {
            $this->ingredientModel->them($name, $unit, $description === '' ? null : $description);
            thong_bao('success', 'Đã thêm nguyên liệu "' . $name . '" vào danh mục.');
        } catch (DomainException $e) {
            thong_bao('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('BranchInventoryController::storeIngredient - ' . $e->getMessage());
            thong_bao('error', 'Không thể thêm nguyên liệu.');
        }

        chuyen_huong('index.php?route=branch/inventory');
    }

    /**
     * Form lập phiếu nhập.
     */
    public function taoPhieuNhap(): void
    {
        $branch = chi_nhanh_quan_ly();

        $ingredients = [];

        try {
            $ingredients = $this->ingredientModel->kemTonKho((int)$branch['ma_cua_hang']);
        } catch (PDOException $e) {
            error_log('BranchInventoryController::importCreate - ' . $e->getMessage());
            $errorMessage = 'Không thể tải danh sách nguyên liệu.';
        }

        // Điền lại dữ liệu nếu lần lập trước nhập sai
        $old = lay_du_lieu_cu() ?? [];

        require __DIR__ . '/../Views/chi_nhanh/lap_phieu_nhap.php';
    }

    /**
     * Lưu phiếu nhập: ghi giá nhập; tồn kho tăng tương ứng.
     */
    public function luuPhieuNhap(): void
    {
        $branch = chi_nhanh_quan_ly();
        kiem_tra_csrf();

        $ids = $this->docMang('ma_nguyen_lieu');
        $quantities = $this->docMang('so_luong');
        $prices = $this->docMang('don_gia');

        $supplier = trim((string)($_POST['nha_cung_cap'] ?? ''));
        $note = trim((string)($_POST['ghi_chu'] ?? ''));

        // Bỏ qua các dòng trống
        $lines = [];

        foreach ($ids as $i => $id) {
            $quantityText = str_replace(',', '.', $quantities[$i] ?? '');
            $priceText = $prices[$i] ?? '';

            if ($id === '' && $quantityText === '' && $priceText === '') {
                continue;
            }

            $lines[] = [
                'ma_nguyen_lieu' => (int)$id,
                'so_luong' => is_numeric($quantityText) ? (float)$quantityText : 0.0,
                'don_gia' => ctype_digit($priceText) ? (int)$priceText : -1,
            ];
        }

        $old = [
            'nha_cung_cap' => $supplier,
            'ghi_chu' => $note,
            'ma_nguyen_lieu' => $ids,
            'so_luong' => $quantities,
            'don_gia' => $prices,
        ];

        if (mb_strlen($supplier) > 150 || mb_strlen($note) > 500) {
            thong_bao('error', 'Nhà cung cấp tối đa 150 ký tự, ghi chú tối đa 500 ký tự.');
            luu_du_lieu_cu($old);
            chuyen_huong('index.php?route=branch/import-create');
        }

        try {
            $importId = $this->stockModel->taoNhapKho(
                (int)$branch['ma_cua_hang'],
                (int)nguoi_dung_hien_tai()['ma_nguoi_dung'],
                $supplier === '' ? null : $supplier,
                $note === '' ? null : $note,
                $lines
            );
        } catch (DomainException $e) {
            thong_bao('error', $e->getMessage());
            luu_du_lieu_cu($old);
            chuyen_huong('index.php?route=branch/import-create');
        } catch (PDOException $e) {
            error_log('BranchInventoryController::importStore - ' . $e->getMessage());
            thong_bao('error', 'Không thể lưu phiếu nhập. Vui lòng kiểm tra dữ liệu.');
            luu_du_lieu_cu($old);
            chuyen_huong('index.php?route=branch/import-create');
        }

        thong_bao('success', 'Đã lưu phiếu nhập #' . $importId . '.');
        chuyen_huong('index.php?route=branch/import-show&id=' . $importId);
    }

    /**
     * Chi tiết một phiếu nhập.
     */
    public function xemPhieuNhap(): void
    {
        $branch = chi_nhanh_quan_ly();
        $branchId = (int)$branch['ma_cua_hang'];

        $importId = (int)($_GET['id'] ?? 0);
        $import = $this->stockModel->timPhieuNhap($importId, $branchId);

        // Phiếu của chi nhánh khác coi như không tồn tại
        if (!$import) {
            dung_loi(404, 'Không tìm thấy phiếu nhập.');
        }

        $lines = $this->stockModel->dongPhieuNhap($importId, $branchId);

        require __DIR__ . '/../Views/chi_nhanh/chi_tiet_phieu_nhap.php';
    }

    /**
     * Chi tiết một phiếu xuất (tự động tạo khi xác nhận đơn).
     */
    public function xemPhieuXuat(): void
    {
        $branch = chi_nhanh_quan_ly();
        $branchId = (int)$branch['ma_cua_hang'];

        $exportId = (int)($_GET['id'] ?? 0);
        $export = $this->stockModel->timPhieuXuat($exportId, $branchId);

        if (!$export) {
            dung_loi(404, 'Không tìm thấy phiếu xuất.');
        }

        $lines = $this->stockModel->dongPhieuXuat($exportId, $branchId);

        require __DIR__ . '/../Views/chi_nhanh/chi_tiet_phieu_xuat.php'; 
    }

    /** @return array<int|string, string> */
    private function docMang(string $key): array
    {
        $value = $_POST[$key] ?? [];

        if (!is_array($value)) {
            return [];
        }

        return array_map(static fn($item) => is_string($item) ? trim($item) : '', $value);
    }

    public function taoPhieuXuat(): void
{
    $branch = chi_nhanh_quan_ly();
    $ingredients = $this->ingredientModel->kemTonKho((int)$branch['ma_cua_hang']);
    $old = lay_du_lieu_cu() ?? [];
    require __DIR__ . '/../Views/chi_nhanh/lap_phieu_xuat.php';
}
/**Xử lý xuất phiếu thủ công */
public function luuPhieuXuat(): void
{
    $branch = chi_nhanh_quan_ly();
    kiem_tra_csrf();

    $ids = $this->docMang('ma_nguyen_lieu');
    $quantities = $this->docMang('so_luong');
    $loaiXuat = (string)($_POST['loai_xuat'] ?? 'thu_cong');
    $note = trim((string)($_POST['ghi_chu'] ?? ''));

    $lines = [];
    foreach ($ids as $i => $id) {
        $q = str_replace(',', '.', $quantities[$i] ?? '');
        if ($id === '' && $q === '') continue;
        $lines[] = ['ma_nguyen_lieu' => (int)$id, 'so_luong' => is_numeric($q) ? (float)$q : 0.0];
    }

    try {
        $exportId = $this->stockModel->taoXuatKhoThuCong(
            (int)$branch['ma_cua_hang'],
            $loaiXuat,
            $note === '' ? null : $note,
            $lines
        );
        thong_bao('success', 'Đã lưu phiếu xuất thủ công #' . $exportId . '.');
        chuyen_huong('index.php?route=branch/export-show&id=' . $exportId);
    } catch (DomainException $e) {
        thong_bao('error', $e->getMessage());
        chuyen_huong('index.php?route=branch/export-create');
    }
}
}
