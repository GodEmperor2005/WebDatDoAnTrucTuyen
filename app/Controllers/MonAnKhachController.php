<?php

class MonAnKhachController
{
    private CuaHang $cuaHangModel;
    private DanhMuc $danhMucModel;
    private MonAn $monAnModel;

    public function __construct()
    {
        $this->cuaHangModel = new CuaHang();
        $this->danhMucModel = new DanhMuc();
        $this->monAnModel = new MonAn();
    }

    public function danhSach(): void
    {
        $branchId = isset($_GET['branch']) && $_GET['branch'] !== '' ? (int)$_GET['branch'] : null;
        $categoryId = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : null;
        $keyword = trim((string)($_GET['q'] ?? ''));

        $branches = $this->cuaHangModel->layDangHoatDong();
        $categories = $this->danhMucModel->layTatCa();
        $products = $this->monAnModel->loc($branchId, $categoryId, $keyword);

        require __DIR__ . '/../Views/khach_hang/mon_an.php';
    }
}