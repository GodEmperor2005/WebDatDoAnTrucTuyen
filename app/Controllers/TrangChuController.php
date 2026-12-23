<?php

class TrangChuController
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
     * Trang chủ khách hàng.
     */
    public function danhSach(): void
    {
        // Tài khoản cửa hàng vào thẳng trang quản lý
        $user = nguoi_dung_hien_tai();

        if ($user !== null && ($user['vai_tro'] ?? '') === 'quan_ly_chi_nhanh') {
            chuyen_huong('index.php?route=branch');
        }

        // Luôn khởi tạo mảng để View không bị Undefined variable.
        $branches = [];
        $categories = [];
        $products = [];

        try {
            $branches = $this->branchModel->layDangHoatDong();
            $categories = $this->categoryModel->layTatCa();
            $products = $this->productModel->layNoiBat(8);
        } catch (Throwable $e) {
            error_log('HomeController::index - ' . $e->getMessage());
            $errorMessage = 'Không thể tải dữ liệu trang chủ. Vui lòng thử lại sau.';
        }

        require __DIR__ . '/../Views/khach_hang/trang_chu.php';
    }
}
