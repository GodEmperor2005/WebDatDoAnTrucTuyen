<?php

// Danh sách tuyến đường: tên route => controller và hàm xử lý theo phương thức
return [
    // Tài khoản
    'login' => ['controller' => 'XacThucController', 'actions' => ['GET' => 'hienThiDangNhap', 'POST' => 'dangNhap']],
    'register' => ['controller' => 'XacThucController', 'actions' => ['GET' => 'hienThiDangKy', 'POST' => 'dangKy']],
    'logout' => ['controller' => 'XacThucController', 'actions' => ['POST' => 'dangXuat']],

    // Trang chủ
    'home' => ['controller' => 'TrangChuController', 'actions' => ['GET' => 'danhSach']],

    // Thực đơn phía khách
    'products' => ['controller' => 'MonAnController', 'actions' => ['GET' => 'danhSach']],

    // Chi nhánh: món ăn
    'branch' => ['controller' => 'ChiNhanhController', 'actions' => ['GET' => 'danhSach']],
    'branch/products' => ['controller' => 'ChiNhanhController', 'actions' => ['GET' => 'danhSach']],
    'branch/product-create' => ['controller' => 'ChiNhanhController', 'actions' => ['GET' => 'them']],
    'branch/product-store' => ['controller' => 'ChiNhanhController', 'actions' => ['POST' => 'luu']],
    'branch/product-edit' => ['controller' => 'ChiNhanhController', 'actions' => ['GET' => 'hienThiSua']],
    'branch/product-update' => ['controller' => 'ChiNhanhController', 'actions' => ['POST' => 'capNhat']],
    'branch/product-delete' => ['controller' => 'ChiNhanhController', 'actions' => ['POST' => 'xoa']],

    // Chi nhánh: danh mục
    'branch/categories' => ['controller' => 'DanhMucController', 'actions' => ['GET' => 'danhSach']],
    'branch/category-create' => ['controller' => 'DanhMucController', 'actions' => ['POST' => 'them']],
    'branch/category-edit' => ['controller' => 'DanhMucController', 'actions' => ['GET' => 'hienThiSua']],
    'branch/category-update' => ['controller' => 'DanhMucController', 'actions' => ['POST' => 'sua']],
    'branch/category-delete' => ['controller' => 'DanhMucController', 'actions' => ['POST' => 'xoa']],

    // Chi nhánh: nguyên liệu
    'branch/ingredients' => ['controller' => 'NguyenLieuController', 'actions' => ['GET' => 'danhSach']],
    'branch/ingredient-create' => ['controller' => 'NguyenLieuController', 'actions' => ['POST' => 'them']],
    'branch/ingredient-edit' => ['controller' => 'NguyenLieuController', 'actions' => ['GET' => 'hienThiSua']],
    'branch/ingredient-update' => ['controller' => 'NguyenLieuController', 'actions' => ['POST' => 'capNhat']],
    'branch/ingredient-delete' => ['controller' => 'NguyenLieuController', 'actions' => ['POST' => 'xoa']],

    // Chi nhánh: công thức
    'branch/recipes' => ['controller' => 'CongThucController', 'actions' => ['GET' => 'danhSach']],
    'branch/recipe-create' => ['controller' => 'CongThucController', 'actions' => ['POST' => 'them']],
    'branch/recipe-edit' => ['controller' => 'CongThucController', 'actions' => ['GET' => 'hienThiSua']],
    'branch/recipe-update' => ['controller' => 'CongThucController', 'actions' => ['POST' => 'capNhat']],
    'branch/recipe-delete' => ['controller' => 'CongThucController', 'actions' => ['POST' => 'xoa']],

    // Khách: giỏ hàng
    'cart' => ['controller' => 'GioHangController', 'actions' => ['GET' => 'danhSach']],
    'cart-add' => ['controller' => 'GioHangController', 'actions' => ['POST' => 'themVaoGio']],
    'cart-update' => ['controller' => 'GioHangController', 'actions' => ['POST' => 'capNhat']],
    'cart-remove' => ['controller' => 'GioHangController', 'actions' => ['POST' => 'xoaKhoiGio']],

    // Khách: đơn hàng và thanh toán
    'checkout' => ['controller' => 'DonHangController', 'actions' => ['GET' => 'thanhToanDon', 'POST' => 'datHang']],
    'orders' => ['controller' => 'DonHangController', 'actions' => ['GET' => 'lichSu']],
    'order' => ['controller' => 'DonHangController', 'actions' => ['GET' => 'chiTiet']],
    'order-cancel' => ['controller' => 'DonHangController', 'actions' => ['POST' => 'huyDon']],
    'order-pay' => ['controller' => 'DonHangController', 'actions' => ['POST' => 'thanhToan']],
    'vnpay-return' => ['controller' => 'DonHangController', 'actions' => ['GET' => 'ketQuaVnpay']],

    // Chi nhánh: xử lý đơn, doanh thu
    'branch/orders' => ['controller' => 'DonHangChiNhanhController', 'actions' => ['GET' => 'danhSach']],
    'branch/order-status' => ['controller' => 'DonHangChiNhanhController', 'actions' => ['POST' => 'capNhatTrangThai']],
    'branch/order-reject' => ['controller' => 'DonHangChiNhanhController', 'actions' => ['POST' => 'tuChoi']],
    'branch/revenue' => ['controller' => 'DonHangChiNhanhController', 'actions' => ['GET' => 'doanhThu']],

    // Chi nhánh: kho
    'branch/inventory' => ['controller' => 'KhoChiNhanhController', 'actions' => ['GET' => 'danhSach']],
    'branch/ingredient-store' => ['controller' => 'KhoChiNhanhController', 'actions' => ['POST' => 'luuNguyenLieu']],
    'branch/import-create' => ['controller' => 'KhoChiNhanhController', 'actions' => ['GET' => 'taoPhieuNhap']],
    'branch/import-store' => ['controller' => 'KhoChiNhanhController', 'actions' => ['POST' => 'luuPhieuNhap']],
    'branch/import-show' => ['controller' => 'KhoChiNhanhController', 'actions' => ['GET' => 'xemPhieuNhap']],
    'branch/export-create' => ['controller' => 'KhoChiNhanhController', 'actions' => ['GET' => 'taoPhieuXuat']],
    'branch/export-store' => ['controller' => 'KhoChiNhanhController', 'actions' => ['POST' => 'luuPhieuXuat']],
    'branch/export-show' => ['controller' => 'KhoChiNhanhController', 'actions' => ['GET' => 'xemPhieuXuat']],
];
