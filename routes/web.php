<?php

/*
 * Bảng định tuyến: index.php?route=<tên route>
 * Mỗi route khai báo controller và hàm xử lý theo từng phương thức HTTP.
 * Phương thức không khai báo sẽ bị từ chối (405).
 */
return [
    // Tài khoản
    'login' => [
        'controller' => 'AuthController',
        'actions' => ['GET' => 'showLogin', 'POST' => 'login'],
    ],
    'register' => [
        'controller' => 'AuthController',
        'actions' => ['GET' => 'showRegister', 'POST' => 'register'],
    ],
    'logout' => [
        'controller' => 'AuthController',
        'actions' => ['POST' => 'logout'],
    ],

    // Trang khách hàng
    'home' => [
        'controller' => 'HomeController',
        'actions' => ['GET' => 'index'],
    ],
    'products' => [
        'controller' => 'ProductController',
        'actions' => ['GET' => 'index'],
    ],

    // Quản lý thực đơn của chi nhánh
    'branch' => [
        'controller' => 'BranchController',
        'actions' => ['GET' => 'index'],
    ],
    'branch/products' => [
        'controller' => 'BranchController',
        'actions' => ['GET' => 'index'],
    ],
    'branch/product-create' => [
        'controller' => 'BranchController',
        'actions' => ['GET' => 'create'],
    ],
    'branch/product-store' => [
        'controller' => 'BranchController',
        'actions' => ['POST' => 'store'],
    ],
    'branch/product-edit' => [
        'controller' => 'BranchController',
        'actions' => ['GET' => 'edit'],
    ],
    'branch/product-update' => [
        'controller' => 'BranchController',
        'actions' => ['POST' => 'update'],
    ],
    'branch/product-delete' => [
        'controller' => 'BranchController',
        'actions' => ['POST' => 'delete'],
    ],

    // Khách hàng: giỏ hàng
    'cart' => [
        'controller' => 'CartController',
        'actions' => ['GET' => 'index'],
    ],
    'cart-add' => [
        'controller' => 'CartController',
        'actions' => ['POST' => 'add'],
    ],
    'cart-update' => [
        'controller' => 'CartController',
        'actions' => ['POST' => 'update'],
    ],
    'cart-remove' => [
        'controller' => 'CartController',
        'actions' => ['POST' => 'remove'],
    ],

    // Khách hàng: đặt hàng và theo dõi đơn
    'checkout' => [
        'controller' => 'OrderController',
        'actions' => ['GET' => 'checkout', 'POST' => 'place'],
    ],
    'orders' => [
        'controller' => 'OrderController',
        'actions' => ['GET' => 'history'],
    ],
    'order' => [
        'controller' => 'OrderController',
        'actions' => ['GET' => 'show'],
    ],
    'order-cancel' => [
        'controller' => 'OrderController',
        'actions' => ['POST' => 'cancel'],
    ],
    'order-pay' => [
        'controller' => 'OrderController',
        'actions' => ['POST' => 'pay'],
    ],

    // Chi nhánh: xử lý đơn hàng và doanh thu
    'branch/orders' => [
        'controller' => 'BranchOrderController',
        'actions' => ['GET' => 'index'],
    ],
    'branch/order-status' => [
        'controller' => 'BranchOrderController',
        'actions' => ['POST' => 'updateStatus'],
    ],
    'branch/order-reject' => [
        'controller' => 'BranchOrderController',
        'actions' => ['POST' => 'reject'],
    ],
    'branch/revenue' => [
        'controller' => 'BranchOrderController',
        'actions' => ['GET' => 'revenue'],
    ],

    // Chi nhánh: kho (nguyên liệu, phiếu nhập, phiếu xuất)
    'branch/inventory' => [
        'controller' => 'BranchInventoryController',
        'actions' => ['GET' => 'index'],
    ],
    'branch/ingredient-store' => [
        'controller' => 'BranchInventoryController',
        'actions' => ['POST' => 'storeIngredient'],
    ],
    'branch/import-create' => [
        'controller' => 'BranchInventoryController',
        'actions' => ['GET' => 'importCreate'],
    ],
    'branch/import-store' => [
        'controller' => 'BranchInventoryController',
        'actions' => ['POST' => 'importStore'],
    ],
    'branch/import-show' => [
        'controller' => 'BranchInventoryController',
        'actions' => ['GET' => 'importShow'],
    ],
    'branch/export-show' => [
        'controller' => 'BranchInventoryController',
        'actions' => ['GET' => 'exportShow'],
    ],

    // Chi nhánh: danh mục món ăn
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

    // Chi nhánh: quản lý danh mục nguyên liệu (thêm/sửa/xóa)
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

    // Chi nhánh: công thức món ăn (định lượng nguyên liệu cho mỗi món)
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
    'branch/export-create' => [
        'controller' => 'BranchInventoryController',
        'actions' => ['GET' => 'exportCreate'],
    ],
    'branch/export-store' => [
        'controller' => 'BranchInventoryController',
        'actions' => ['POST' => 'exportStore'],
    ],
    'order-pay' => [
        'controller' => 'OrderController',
        'actions' => ['POST' => 'pay'],
    ],
    'vnpay-return' => [
        'controller' => 'OrderController',
        'actions' => ['GET' => 'vnpayReturn'],
    ],
];
