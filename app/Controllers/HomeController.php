<?php

class HomeController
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
     * Trang chủ khách hàng.
     */
    public function index(): void
    {
        // Tài khoản cửa hàng vào thẳng trang quản lý
        $user = current_user();

        if ($user !== null && ($user['vai_tro'] ?? '') === 'quan_ly_chi_nhanh') {
            redirect('index.php?route=branch');
        }

        // Luôn khởi tạo mảng để View không bị Undefined variable.
        $branches = [];
        $categories = [];
        $products = [];

        try {
            $branches = $this->branchModel->getActive();
            $categories = $this->categoryModel->getAll();
            $products = $this->productModel->getFeatured(8);
        } catch (Throwable $e) {
            error_log('HomeController::index - ' . $e->getMessage());
            $errorMessage = 'Không thể tải dữ liệu trang chủ. Vui lòng thử lại sau.';
        }

        require __DIR__ . '/../Views/customer/home.php';
    }
}
