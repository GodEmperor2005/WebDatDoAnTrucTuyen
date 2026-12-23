<?php

class MonAnController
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
     * Hiển thị danh sách món ăn.
     *
     * Các bộ lọc kết hợp được với nhau:
     * - branch_id   : chi nhánh
     * - category_id : danh mục
     * - keyword     : tên món ăn
     */
    public function danhSach(): void
    {
        $branch = null;
        $branchId = filter_input(INPUT_GET, 'branch_id', FILTER_VALIDATE_INT) ?: null;
        $categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT) ?: null;
        $keyword = trim((string)($_GET['keyword'] ?? ''));

        if (mb_strlen($keyword) > 100) {
            $keyword = mb_substr($keyword, 0, 100);
        }

        $products = [];
        $categories = [];
        $errorMessage = null;

        try {
            $categories = $this->categoryModel->layTatCa();

            if ($branchId !== null) {
                $branch = $this->branchModel->layTheoMa($branchId);

                // Không có hoặc cửa hàng đã ngừng hoạt động
                if (!$branch || (int)$branch['trang_thai_hoat_dong'] !== 1) {
                    dung_loi(404, 'Không tìm thấy cửa hàng.');
                }
            }

            $products = $this->productModel->loc($branchId, $categoryId, $keyword);
        } catch (PDOException $e) {
            error_log('ProductController::index - ' . $e->getMessage());
            $errorMessage = 'Không thể tải danh sách món ăn. Vui lòng thử lại sau.';
            $products = [];
        }

        require __DIR__ . '/../Views/khach_hang/mon_an.php';
    }
}
