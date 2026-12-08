<?php

class ProductController
{
    private Branch $branchModel;
    private Category $categoryModel;
    private Product $productModel;

    public function __construct()
    {
        $this->branchModel = new Branch();
        $this->categoryModel = new Category();
        $this->productModel = new Product();
    }

    /**
     * Hiển thị danh sách món ăn.
     *
     * Các bộ lọc kết hợp được với nhau:
     * - branch_id   : chi nhánh
     * - category_id : danh mục
     * - keyword     : tên món ăn
     */
    public function index(): void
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
            $categories = $this->categoryModel->getAll();

            if ($branchId !== null) {
                $branch = $this->branchModel->getById($branchId);

                // Không có hoặc cửa hàng đã ngừng hoạt động
                if (!$branch || (int)$branch['trang_thai_hoat_dong'] !== 1) {
                    abort(404, 'Không tìm thấy cửa hàng.');
                }
            }

            $products = $this->productModel->filter($branchId, $categoryId, $keyword);
        } catch (PDOException $e) {
            error_log('ProductController::index - ' . $e->getMessage());
            $errorMessage = 'Không thể tải danh sách món ăn. Vui lòng thử lại sau.';
            $products = [];
        }

        require __DIR__ . '/../Views/customer/products.php';
    }
}
