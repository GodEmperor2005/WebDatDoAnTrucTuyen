<?php

/*
 * Bảng định tuyến: index.php?route=<tên route>
 * Mỗi route khai báo controller và hàm xử lý theo từng phương thức HTTP.
 * Phương thức không khai báo sẽ bị từ chối (405).
 */
return [
    // Tài khoản
    'login' => [
        'controller' => 'XacThucController',
        'actions' => ['GET' => 'hienThiDangNhap', 'POST' => 'dangNhap'],
    ],
    'register' => [
        'controller' => 'XacThucController',
        'actions' => ['GET' => 'hienThiDangKy', 'POST' => 'dangKy'],
    ],
    'logout' => [
        'controller' => 'XacThucController',
        'actions' => ['POST' => 'dangXuat'],
    ],

    // Trang khách hàng
    'home' => [
        'controller' => 'TrangChuController',
        'actions' => ['GET' => 'danhSach'],
    ],
    'products' => [
        'controller' => 'MonAnController',
        'actions' => ['GET' => 'danhSach'],
    ],

    // Quản lý thực đơn của chi nhánh
    'branch' => [
        'controller' => 'ChiNhanhController',
        'actions' => ['GET' => 'danhSach'],
    ],
    'branch/products' => [
        'controller' => 'ChiNhanhController',
        'actions' => ['GET' => 'danhSach'],
    ],
    'branch/product-create' => [
        'controller' => 'ChiNhanhController',
        'actions' => ['GET' => 'them'],
    ],
    'branch/product-store' => [
        'controller' => 'ChiNhanhController',
        'actions' => ['POST' => 'luu'],
    ],
    'branch/product-edit' => [
        'controller' => 'ChiNhanhController',
        'actions' => ['GET' => 'hienThiSua'],
    ],
    'branch/product-update' => [
        'controller' => 'ChiNhanhController',
        'actions' => ['POST' => 'capNhat'],
    ],
    'branch/product-delete' => [
        'controller' => 'ChiNhanhController',
        'actions' => ['POST' => 'xoa'],
    ],

    // Khách hàng: giỏ hàng
    'cart' => [
        'controller' => 'GioHangController',
        'actions' => ['GET' => 'danhSach'],
    ],
    'cart-add' => [
        'controller' => 'GioHangController',
        'actions' => ['POST' => 'themVaoGio'],
    ],
    'cart-update' => [
        'controller' => 'GioHangController',
        'actions' => ['POST' => 'capNhat'],
    ],
    'cart-remove' => [
        'controller' => 'GioHangController',
        'actions' => ['POST' => 'xoaKhoiGio'],
    ],

    // Khách hàng: đặt hàng và theo dõi đơn
    'checkout' => [
        'controller' => 'DonHangController',
        'actions' => ['GET' => 'thanhToanDon', 'POST' => 'datHang'],
    ],
    'orders' => [
        'controller' => 'DonHangController',
        'actions' => ['GET' => 'lichSu'],
    ],
    'order' => [
        'controller' => 'DonHangController',
        'actions' => ['GET' => 'chiTiet'],
    ],
    'order-cancel' => [
        'controller' => 'DonHangController',
        'actions' => ['POST' => 'huyDon'],
    ],
    'order-pay' => [
        'controller' => 'DonHangController',
        'actions' => ['POST' => 'thanhToan'],
    ],

    // Chi nhánh: xử lý đơn hàng và doanh thu
    'branch/orders' => [
        'controller' => 'DonHangChiNhanhController',
        'actions' => ['GET' => 'danhSach'],
    ],
    'branch/order-status' => [
        'controller' => 'DonHangChiNhanhController',
        'actions' => ['POST' => 'capNhatTrangThai'],
    ],
    'branch/order-reject' => [
        'controller' => 'DonHangChiNhanhController',
        'actions' => ['POST' => 'tuChoi'],
    ],
    'branch/revenue' => [
        'controller' => 'DonHangChiNhanhController',
        'actions' => ['GET' => 'doanhThu'],
    ],

    // Chi nhánh: kho (nguyên liệu, phiếu nhập, phiếu xuất)
    'branch/inventory' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['GET' => 'danhSach'],
    ],
    'branch/ingredient-store' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['POST' => 'luuNguyenLieu'],
    ],
    'branch/import-create' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['GET' => 'taoPhieuNhap'],
    ],
    'branch/import-store' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['POST' => 'luuPhieuNhap'],
    ],
    'branch/import-show' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['GET' => 'xemPhieuNhap'],
    ],
    'branch/export-show' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['GET' => 'xemPhieuXuat'],
    ],

    // Chi nhánh: danh mục món ăn
    'branch/categories' => [
        'controller' => 'DanhMucController',
        'actions' => ['GET' => 'danhSach'],
    ],
    'branch/category-create' => [
        'controller' => 'DanhMucController',
        'actions' => ['POST' => 'them'],
    ],
    'branch/category-edit' => [
        'controller' => 'DanhMucController',
        'actions' => ['GET' => 'hienThiSua'],
    ],
    'branch/category-update' => [
        'controller' => 'DanhMucController',
        'actions' => ['POST' => 'sua'],
    ],
    'branch/category-delete' => [
        'controller' => 'DanhMucController',
        'actions' => ['POST' => 'xoa'],
    ],

    // Chi nhánh: quản lý danh mục nguyên liệu (thêm/sửa/xóa)
    'branch/ingredients' => [
        'controller' => 'NguyenLieuController',
        'actions' => ['GET' => 'danhSach'],
    ],
    'branch/ingredient-create' => [
        'controller' => 'NguyenLieuController',
        'actions' => ['POST' => 'them'],
    ],
    'branch/ingredient-edit' => [
        'controller' => 'NguyenLieuController',
        'actions' => ['GET' => 'hienThiSua'],
    ],
    'branch/ingredient-update' => [
        'controller' => 'NguyenLieuController',
        'actions' => ['POST' => 'capNhat'],
    ],
    'branch/ingredient-delete' => [
        'controller' => 'NguyenLieuController',
        'actions' => ['POST' => 'xoa'],
    ],

    // Chi nhánh: công thức món ăn (định lượng nguyên liệu cho mỗi món)
    'branch/recipes' => [
        'controller' => 'CongThucController',
        'actions' => ['GET' => 'danhSach'],
    ],
    'branch/recipe-create' => [
        'controller' => 'CongThucController',
        'actions' => ['POST' => 'them'],
    ],
    'branch/recipe-edit' => [
        'controller' => 'CongThucController',
        'actions' => ['GET' => 'hienThiSua'],
    ],
    'branch/recipe-update' => [
        'controller' => 'CongThucController',
        'actions' => ['POST' => 'capNhat'],
    ],
    'branch/recipe-delete' => [
        'controller' => 'CongThucController',
        'actions' => ['POST' => 'xoa'],
    ],
    'branch/export-create' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['GET' => 'taoPhieuXuat'],
    ],
    'branch/export-store' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['POST' => 'luuPhieuXuat'],
    ],
    'order-pay' => [
        'controller' => 'DonHangController',
        'actions' => ['POST' => 'thanhToan'],
    ],
    'vnpay-return' => [
        'controller' => 'DonHangController',
        'actions' => ['GET' => 'ketQuaVnpay'],
    ],
];
