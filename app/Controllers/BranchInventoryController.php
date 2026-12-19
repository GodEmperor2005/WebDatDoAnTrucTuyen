<?php

/**
 * Kho của chi nhánh:
 * - Nguyên liệu: danh mục dùng chung của toàn hệ thống.
 * - Phiếu nhập: do chi nhánh lập, ghi giá nhập.
 * - Phiếu xuất: TỰ ĐỘNG tạo khi chi nhánh xác nhận đơn (theo công thức món), chỉ xem.
 * - Tồn kho không lưu riêng: tồn = tổng nhập - tổng xuất.
 */
class BranchInventoryController
{
    private Ingredient $ingredientModel;
    private StockReceipt $stockModel;

    public function __construct()
    {
        $this->ingredientModel = new Ingredient();
        $this->stockModel = new StockReceipt();
    }

    /**
     * Tồn kho hiện tại, các phiếu nhập và phiếu xuất gần đây.
     */
    public function index(): void
    {
        $branch = managed_branch();
        $branchId = (int)$branch['ma_cua_hang'];

        $ingredients = [];
        $imports = [];
        $exports = [];

        try {
            $ingredients = $this->ingredientModel->withStock($branchId);
            $imports = $this->stockModel->imports($branchId);
            $exports = $this->stockModel->exports($branchId);
        } catch (PDOException $e) {
            error_log('BranchInventoryController::index - ' . $e->getMessage());
            $errorMessage = 'Không thể tải dữ liệu kho.';
        }

        require __DIR__ . '/../Views/branch/inventory.php';
    }

    /**
     * Thêm nguyên liệu vào danh mục dùng chung.
     */
    public function storeIngredient(): void
    {
        managed_branch();
        verify_csrf();

        $name = trim((string)($_POST['ten_nguyen_lieu'] ?? ''));
        $unit = trim((string)($_POST['don_vi_tinh'] ?? ''));
        $description = trim((string)($_POST['mo_ta'] ?? ''));

        if ($name === '' || mb_strlen($name) > 100 || $unit === '' || mb_strlen($unit) > 20) {
            flash('error', 'Vui lòng nhập tên nguyên liệu (tối đa 100 ký tự) và đơn vị tính (tối đa 20 ký tự).');
            redirect('index.php?route=branch/inventory');
        }

        try {
            $this->ingredientModel->create($name, $unit, $description === '' ? null : $description);
            flash('success', 'Đã thêm nguyên liệu "' . $name . '" vào danh mục.');
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
        } catch (PDOException $e) {
            error_log('BranchInventoryController::storeIngredient - ' . $e->getMessage());
            flash('error', 'Không thể thêm nguyên liệu.');
        }

        redirect('index.php?route=branch/inventory');
    }

    /**
     * Form lập phiếu nhập.
     */
    public function importCreate(): void
    {
        $branch = managed_branch();

        $ingredients = [];

        try {
            $ingredients = $this->ingredientModel->withStock((int)$branch['ma_cua_hang']);
        } catch (PDOException $e) {
            error_log('BranchInventoryController::importCreate - ' . $e->getMessage());
            $errorMessage = 'Không thể tải danh sách nguyên liệu.';
        }

        // Điền lại dữ liệu nếu lần lập trước nhập sai
        $old = pull_old() ?? [];

        require __DIR__ . '/../Views/branch/import_form.php';
    }

    /**
     * Lưu phiếu nhập: ghi giá nhập; tồn kho tăng tương ứng.
     */
    public function importStore(): void
    {
        $branch = managed_branch();
        verify_csrf();

        $ids = $this->readArray('ma_nguyen_lieu');
        $quantities = $this->readArray('so_luong');
        $prices = $this->readArray('don_gia');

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
            flash('error', 'Nhà cung cấp tối đa 150 ký tự, ghi chú tối đa 500 ký tự.');
            remember_old($old);
            redirect('index.php?route=branch/import-create');
        }

        try {
            $importId = $this->stockModel->createImport(
                (int)$branch['ma_cua_hang'],
                (int)current_user()['ma_nguoi_dung'],
                $supplier === '' ? null : $supplier,
                $note === '' ? null : $note,
                $lines
            );
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
            remember_old($old);
            redirect('index.php?route=branch/import-create');
        } catch (PDOException $e) {
            error_log('BranchInventoryController::importStore - ' . $e->getMessage());
            flash('error', 'Không thể lưu phiếu nhập. Vui lòng kiểm tra dữ liệu.');
            remember_old($old);
            redirect('index.php?route=branch/import-create');
        }

        flash('success', 'Đã lưu phiếu nhập #' . $importId . '.');
        redirect('index.php?route=branch/import-show&id=' . $importId);
    }

    /**
     * Chi tiết một phiếu nhập.
     */
    public function importShow(): void
    {
        $branch = managed_branch();
        $branchId = (int)$branch['ma_cua_hang'];

        $importId = (int)($_GET['id'] ?? 0);
        $import = $this->stockModel->findImport($importId, $branchId);

        // Phiếu của chi nhánh khác coi như không tồn tại
        if (!$import) {
            abort(404, 'Không tìm thấy phiếu nhập.');
        }

        $lines = $this->stockModel->importLines($importId, $branchId);

        require __DIR__ . '/../Views/branch/import_detail.php';
    }

    /**
     * Chi tiết một phiếu xuất (tự động tạo khi xác nhận đơn).
     */
    public function exportShow(): void
    {
        $branch = managed_branch();
        $branchId = (int)$branch['ma_cua_hang'];

        $exportId = (int)($_GET['id'] ?? 0);
        $export = $this->stockModel->findExport($exportId, $branchId);

        if (!$export) {
            abort(404, 'Không tìm thấy phiếu xuất.');
        }

        $lines = $this->stockModel->exportLines($exportId, $branchId);

        require __DIR__ . '/../Views/branch/export_detail.php'; 
    }

    /** @return array<int|string, string> */
    private function readArray(string $key): array
    {
        $value = $_POST[$key] ?? [];

        if (!is_array($value)) {
            return [];
        }

        return array_map(static fn($item) => is_string($item) ? trim($item) : '', $value);
    }

    public function exportCreate(): void
{
    $branch = managed_branch();
    $ingredients = $this->ingredientModel->withStock((int)$branch['ma_cua_hang']);
    $old = pull_old() ?? [];
    require __DIR__ . '/../Views/branch/export_form.php';
}
/**Xử lý xuất phiếu thủ công */
public function exportStore(): void
{
    $branch = managed_branch();
    verify_csrf();

    $ids = $this->readArray('ma_nguyen_lieu');
    $quantities = $this->readArray('so_luong');
    $loaiXuat = (string)($_POST['loai_xuat'] ?? 'thu_cong');
    $note = trim((string)($_POST['ghi_chu'] ?? ''));

    $lines = [];
    foreach ($ids as $i => $id) {
        $q = str_replace(',', '.', $quantities[$i] ?? '');
        if ($id === '' && $q === '') continue;
        $lines[] = ['ma_nguyen_lieu' => (int)$id, 'so_luong' => is_numeric($q) ? (float)$q : 0.0];
    }

    try {
        $exportId = $this->stockModel->createManualExport(
            (int)$branch['ma_cua_hang'],
            $loaiXuat,
            $note === '' ? null : $note,
            $lines
        );
        flash('success', 'Đã lưu phiếu xuất thủ công #' . $exportId . '.');
        redirect('index.php?route=branch/export-show&id=' . $exportId);
    } catch (DomainException $e) {
        flash('error', $e->getMessage());
        redirect('index.php?route=branch/export-create');
    }
}
}
