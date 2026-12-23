<?php

return [
    // Tài khoản (XacThucController)
    'login' => [
        'controller' => 'XacThucController',
        'actions' => ['GET' => 'formDangNhap', 'POST' => 'dangNhap'],
    ],
    'register' => [
        'controller' => 'XacThucController',
        'actions' => ['GET' => 'formDangKy', 'POST' => 'dangKy'],
    ],
    'logout' => [
        'controller' => 'XacThucController',
        'actions' => ['POST' => 'dangXuat'],
    ],

    // Trang khách hàng
    'home' => [
        'controller' => 'TrangChuController',
        'actions' => ['GET' => 'trangChu'],
    ],
    'products' => [
        'controller' => 'MonAnKhachController',
        'actions' => ['GET' => 'danhSach'],
    ],

    // Quản lý thực đơn của chi nhánh (ChiNhanhMonAnController)
    'branch' => [
        'controller' => 'ChiNhanhMonAnController',
        'actions' => ['GET' => 'danhSach'],
    ],
    'branch/products' => [
        'controller' => 'ChiNhanhMonAnController',
        'actions' => ['GET' => 'danhSach'],
    ],
    'branch/product-create' => [
        'controller' => 'ChiNhanhMonAnController',
        'actions' => ['GET' => 'formThem'],
    ],
    'branch/product-store' => [
        'controller' => 'ChiNhanhMonAnController',
        'actions' => ['POST' => 'them'],
    ],
    'branch/product-edit' => [
        'controller' => 'ChiNhanhMonAnController',
        'actions' => ['GET' => 'formSua'],
    ],
    'branch/product-update' => [
        'controller' => 'ChiNhanhMonAnController',
        'actions' => ['POST' => 'sua'],
    ],
    'branch/product-delete' => [
        'controller' => 'ChiNhanhMonAnController',
        'actions' => ['POST' => 'xoa'],
    ],

    // Quản lý danh mục (DanhMucController)
    'branch/categories' => [
        'controller' => 'DanhMucController',
        'actions' => ['GET' => 'index'],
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

    // Quản lý nguyên liệu (NguyenLieuController)
    'branch/ingredients' => [
        'controller' => 'NguyenLieuController',
        'actions' => ['GET' => 'index'],
    ],
    'branch/ingredient-create' => [
        'controller' => 'NguyenLieuController',
        'actions' => ['POST' => 'create'],
    ],
    'branch/ingredient-edit' => [
        'controller' => 'NguyenLieuController',
        'actions' => ['GET' => 'edit'],
    ],
    'branch/ingredient-update' => [
        'controller' => 'NguyenLieuController',
        'actions' => ['POST' => 'update'],
    ],
    'branch/ingredient-delete' => [
        'controller' => 'NguyenLieuController',
        'actions' => ['POST' => 'delete'],
    ],

    // Quản lý công thức món ăn (CongThucController)
    'branch/recipes' => [
        'controller' => 'CongThucController',
        'actions' => ['GET' => 'index'],
    ],
    'branch/recipe-create' => [
        'controller' => 'CongThucController',
        'actions' => ['POST' => 'create'],
    ],
    'branch/recipe-edit' => [
        'controller' => 'CongThucController',
        'actions' => ['GET' => 'edit'],
    ],
    'branch/recipe-update' => [
        'controller' => 'CongThucController',
        'actions' => ['POST' => 'update'],
    ],
    'branch/recipe-delete' => [
        'controller' => 'CongThucController',
        'actions' => ['POST' => 'delete'],
    ],

    // Khách hàng: giỏ hàng (GioHangController)
    'cart' => [
        'controller' => 'GioHangController',
        'actions' => ['GET' => 'danhSach'],
    ],
    'cart-add' => [
        'controller' => 'GioHangController',
        'actions' => ['POST' => 'them'],
    ],
    'cart-update' => [
        'controller' => 'GioHangController',
        'actions' => ['POST' => 'capNhat'],
    ],
    'cart-remove' => [
        'controller' => 'GioHangController',
        'actions' => ['POST' => 'xoa'],
    ],

    // Khách hàng: đặt hàng và theo dõi đơn (DonHangController)
    'checkout' => [
        'controller' => 'DonHangController',
        'actions' => ['GET' => 'thanhToan', 'POST' => 'datHang'],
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
        'actions' => ['POST' => 'huy'],
    ],
    'order-pay' => [
        'controller' => 'DonHangController',
        'actions' => ['POST' => 'thanhToanOnline'],
    ],

    // Chi nhánh: xử lý đơn hàng và doanh thu (DonHangChiNhanhController)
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

    // Chi nhánh: kho (KhoChiNhanhController)
    'branch/inventory' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['GET' => 'danhSach'],
    ],
    'branch/ingredient-store' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['POST' => 'themNguyenLieu'],
    ],
    'branch/import-create' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['GET' => 'formPhieuNhap'],
    ],
    'branch/import-store' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['POST' => 'luuPhieuNhap'],
    ],
    'branch/import-show' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['GET' => 'chiTietPhieuNhap'],
    ],
    'branch/export-create' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['GET' => 'formPhieuXuat'],
    ],
    'branch/export-store' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['POST' => 'luuPhieuXuat'],
    ],
    'branch/export-show' => [
        'controller' => 'KhoChiNhanhController',
        'actions' => ['GET' => 'chiTietPhieuXuat'],
    ],
];