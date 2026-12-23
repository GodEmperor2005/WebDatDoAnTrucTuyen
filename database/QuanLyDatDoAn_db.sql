/* =====================================================================
   QuanLyDatDoAn_db  -  Cơ sở dữ liệu website đặt đồ ăn trực tuyến (SQL Server)
   14 bảng:  NGUOI_DUNG, CUA_HANG, DANH_MUC, MON_AN, NGUYEN_LIEU, CONG_THUC_MON_AN,
             PHIEU_NHAP, CHI_TIET_PHIEU_NHAP, PHIEU_XUAT, CHI_TIET_PHIEU_XUAT,
             GIO_HANG, CHI_TIET_GIO_HANG, DON_HANG, CHI_TIET_DON_HANG
   Quy ước:
   - 2 vai trò: khach_hang, quan_ly_chi_nhanh (tài khoản cấp cửa hàng).
   - Mỗi đơn hàng / giỏ hàng chỉ chứa món của MỘT cửa hàng (khóa ngoại kép theo ma_cua_hang).
   - Không xóa cứng cửa hàng: dùng trang_thai_hoat_dong = 0.
   - Tiền VND dùng DECIMAL(12,0). Mật khẩu lưu bằng password_hash của PHP.
   - NGUYEN_LIEU là danh mục dùng chung (không thuộc cửa hàng nào).
   - Không có bảng tồn kho: tồn kho của một cửa hàng = tổng nhập (PHIEU_NHAP của cửa hàng đó)
     - tổng xuất (PHIEU_XUAT của các đơn hàng thuộc cửa hàng đó). Mỗi phiếu xuất gắn với đúng một đơn hàng.
   - Không có bảng lịch sử: DON_HANG chỉ lưu trạng thái hiện tại.
   ===================================================================== */

USE master;
GO
IF DB_ID(N'QuanLyDatDoAn_db') IS NULL
    CREATE DATABASE QuanLyDatDoAn_db COLLATE Vietnamese_CI_AS;
GO

USE QuanLyDatDoAn_db;
GO

-- 1. Người dùng (khách hàng và tài khoản cửa hàng)
IF OBJECT_ID(N'dbo.NGUOI_DUNG', N'U') IS NULL
CREATE TABLE NGUOI_DUNG (
    ma_nguoi_dung INT IDENTITY(1,1) PRIMARY KEY,
    ten_dang_nhap VARCHAR(50) NOT NULL UNIQUE,
    mat_khau VARCHAR(255) NOT NULL,
    ho_ten NVARCHAR(100) NOT NULL,
    so_dien_thoai VARCHAR(20) NOT NULL,
    email VARCHAR(100) NULL,
    dia_chi NVARCHAR(500) NULL, -- địa chỉ mặc định, khách có thể sửa trong thông tin cá nhân
    vai_tro NVARCHAR(50) NOT NULL DEFAULT N'khach_hang'
        CHECK (vai_tro IN (N'khach_hang', N'quan_ly_chi_nhanh')),
    ngay_tao DATETIME NOT NULL DEFAULT GETDATE()
);

-- 2. Cửa hàng / chi nhánh
IF OBJECT_ID(N'dbo.CUA_HANG', N'U') IS NULL
CREATE TABLE CUA_HANG (
    ma_cua_hang INT IDENTITY(1,1) PRIMARY KEY,
    ten_cua_hang NVARCHAR(100) NOT NULL,
    dia_chi NVARCHAR(500) NOT NULL,
    so_dien_thoai VARCHAR(20) NOT NULL,
    phi_giao_hang DECIMAL(12,0) NOT NULL DEFAULT 0 CHECK (phi_giao_hang >= 0),
    ma_nguoi_quan_ly INT NULL,
    trang_thai_hoat_dong BIT NOT NULL DEFAULT 1, -- 1: hoạt động, 0: ngừng
    CONSTRAINT FK_CuaHang_NguoiDung FOREIGN KEY (ma_nguoi_quan_ly)
        REFERENCES NGUOI_DUNG(ma_nguoi_dung) ON DELETE SET NULL
);
-- Mỗi tài khoản quản lý chỉ phụ trách một cửa hàng

-- 3. Danh mục món (dùng chung, nhập sẵn dữ liệu)
IF OBJECT_ID(N'dbo.DANH_MUC', N'U') IS NULL
CREATE TABLE DANH_MUC (
    ma_danh_muc INT IDENTITY(1,1) PRIMARY KEY,
    ten_danh_muc NVARCHAR(100) NOT NULL UNIQUE,
    mo_ta NVARCHAR(MAX) NULL
);

-- 4. Món ăn (thực đơn riêng của từng cửa hàng)
IF OBJECT_ID(N'dbo.MON_AN', N'U') IS NULL
CREATE TABLE MON_AN (
    ma_mon_an INT IDENTITY(1,1) PRIMARY KEY,
    ma_cua_hang INT NOT NULL,
    ma_danh_muc INT NULL,
    ten_mon_an NVARCHAR(100) NOT NULL,
    gia_ban DECIMAL(12,0) NOT NULL CHECK (gia_ban >= 0),
    mo_ta NVARCHAR(MAX) NULL,
    duong_dan_anh VARCHAR(255) NULL,
    con_hang BIT NOT NULL DEFAULT 1,                                   -- 1: còn, 0: hết món
    so_luong_con INT NULL CHECK (so_luong_con IS NULL OR so_luong_con >= 0), -- NULL: không giới hạn
    CONSTRAINT UQ_MonAn_CuaHang UNIQUE (ma_mon_an, ma_cua_hang),
    CONSTRAINT FK_MonAn_CuaHang FOREIGN KEY (ma_cua_hang) REFERENCES CUA_HANG(ma_cua_hang),
    CONSTRAINT FK_MonAn_DanhMuc FOREIGN KEY (ma_danh_muc) REFERENCES DANH_MUC(ma_danh_muc) ON DELETE SET NULL
);

-- 5. Nguyên liệu (của từng cửa hàng)
IF OBJECT_ID(N'dbo.NGUYEN_LIEU', N'U') IS NULL
CREATE TABLE NGUYEN_LIEU (
    ma_nguyen_lieu INT IDENTITY(1,1) PRIMARY KEY,
    ten_nguyen_lieu NVARCHAR(100) NOT NULL UNIQUE,
    don_vi_tinh NVARCHAR(20) NOT NULL,
    mo_ta NVARCHAR(MAX) NULL
);

-- 6. Công thức món ăn (món tiêu hao bao nhiêu nguyên liệu cho 1 phần)
IF OBJECT_ID(N'dbo.CONG_THUC_MON_AN', N'U') IS NULL
CREATE TABLE CONG_THUC_MON_AN (
    ma_cong_thuc INT IDENTITY(1,1) PRIMARY KEY,
    ma_mon_an INT NOT NULL,
    ma_nguyen_lieu INT NOT NULL,
    so_luong_tieu_hao DECIMAL(12,2) NOT NULL CHECK (so_luong_tieu_hao > 0),
    CONSTRAINT UQ_MonAn_NguyenLieu UNIQUE (ma_mon_an, ma_nguyen_lieu),
    CONSTRAINT FK_CongThuc_MonAn FOREIGN KEY (ma_mon_an) REFERENCES MON_AN(ma_mon_an) ON DELETE CASCADE,
    CONSTRAINT FK_CongThuc_NguyenLieu FOREIGN KEY (ma_nguyen_lieu) REFERENCES NGUYEN_LIEU(ma_nguyen_lieu)
);

-- 7. Phiếu nhập (hóa đơn nhập nguyên liệu của một cửa hàng, ghi lại giá nhập)
IF OBJECT_ID(N'dbo.PHIEU_NHAP', N'U') IS NULL
CREATE TABLE PHIEU_NHAP (
    ma_phieu_nhap INT IDENTITY(1,1) PRIMARY KEY,
    ma_cua_hang INT NOT NULL,
    ma_nguoi_tao INT NULL,
    nha_cung_cap NVARCHAR(150) NULL,
    ngay_nhap DATETIME NOT NULL DEFAULT GETDATE(),
    tong_tien DECIMAL(14,0) NOT NULL DEFAULT 0 CHECK (tong_tien >= 0),
    ghi_chu NVARCHAR(500) NULL,
    CONSTRAINT FK_PhieuNhap_CuaHang FOREIGN KEY (ma_cua_hang) REFERENCES CUA_HANG(ma_cua_hang),
    CONSTRAINT FK_PhieuNhap_NguoiDung FOREIGN KEY (ma_nguoi_tao) REFERENCES NGUOI_DUNG(ma_nguoi_dung) ON DELETE SET NULL
);

-- 8. Chi tiết phiếu nhập
IF OBJECT_ID(N'dbo.CHI_TIET_PHIEU_NHAP', N'U') IS NULL
CREATE TABLE CHI_TIET_PHIEU_NHAP (
    ma_chi_tiet_phieu_nhap INT IDENTITY(1,1) PRIMARY KEY,
    ma_phieu_nhap INT NOT NULL,
    ma_nguyen_lieu INT NOT NULL,
    so_luong_nhap DECIMAL(12,2) NOT NULL CHECK (so_luong_nhap > 0),
    don_gia_nhap DECIMAL(12,0) NOT NULL CHECK (don_gia_nhap >= 0),
    CONSTRAINT UQ_PhieuNhap_NguyenLieu UNIQUE (ma_phieu_nhap, ma_nguyen_lieu),
    CONSTRAINT FK_CTPN_PhieuNhap FOREIGN KEY (ma_phieu_nhap) REFERENCES PHIEU_NHAP(ma_phieu_nhap) ON DELETE CASCADE,
    CONSTRAINT FK_CTPN_NguyenLieu FOREIGN KEY (ma_nguyen_lieu) REFERENCES NGUYEN_LIEU(ma_nguyen_lieu)
);

IF OBJECT_ID(N'dbo.GIO_HANG', N'U') IS NULL
CREATE TABLE GIO_HANG (
    ma_gio_hang INT IDENTITY(1,1) PRIMARY KEY,
    ma_nguoi_dung INT NOT NULL,
    ma_cua_hang INT NOT NULL,
    ngay_tao DATETIME NOT NULL DEFAULT GETDATE(),
    CONSTRAINT UQ_GioHang_NguoiDung_CuaHang UNIQUE (ma_nguoi_dung, ma_cua_hang),
    CONSTRAINT UQ_GioHang_CuaHang UNIQUE (ma_gio_hang, ma_cua_hang),
    CONSTRAINT FK_GioHang_NguoiDung FOREIGN KEY (ma_nguoi_dung) REFERENCES NGUOI_DUNG(ma_nguoi_dung),
    CONSTRAINT FK_GioHang_CuaHang FOREIGN KEY (ma_cua_hang) REFERENCES CUA_HANG(ma_cua_hang)
);

-- 11. Chi tiết giỏ hàng (món phải thuộc đúng cửa hàng của giỏ)
IF OBJECT_ID(N'dbo.CHI_TIET_GIO_HANG', N'U') IS NULL
CREATE TABLE CHI_TIET_GIO_HANG (
    ma_chi_tiet_gio_hang INT IDENTITY(1,1) PRIMARY KEY,
    ma_cua_hang INT NOT NULL,
    ma_gio_hang INT NOT NULL,
    ma_mon_an INT NOT NULL,
    so_luong INT NOT NULL DEFAULT 1 CHECK (so_luong > 0),
    CONSTRAINT UQ_GioHang_MonAn UNIQUE (ma_gio_hang, ma_mon_an),
    CONSTRAINT FK_CTGH_GioHang FOREIGN KEY (ma_gio_hang, ma_cua_hang)
        REFERENCES GIO_HANG(ma_gio_hang, ma_cua_hang) ON DELETE CASCADE,
    CONSTRAINT FK_CTGH_MonAn FOREIGN KEY (ma_mon_an, ma_cua_hang)
        REFERENCES MON_AN(ma_mon_an, ma_cua_hang)
);

-- 12. Đơn hàng (đã gộp thông tin thanh toán)
--   tong_tien = tổng tiền món + phi_giao_hang
--   Hủy đơn của khách và từ chối đơn của cửa hàng: ghi lý do ở ly_do_huy_tu_choi
IF OBJECT_ID(N'dbo.DON_HANG', N'U') IS NULL
CREATE TABLE DON_HANG (
    ma_don_hang INT IDENTITY(1,1) PRIMARY KEY,
    ma_nguoi_dung INT NOT NULL,
    ma_cua_hang INT NOT NULL,
    ten_nguoi_nhan NVARCHAR(100) NOT NULL,
    so_dien_thoai_nhan VARCHAR(20) NOT NULL,
    dia_chi_giao_hang NVARCHAR(500) NOT NULL,
    ghi_chu NVARCHAR(500) NULL,
    phi_giao_hang DECIMAL(12,0) NOT NULL DEFAULT 0 CHECK (phi_giao_hang >= 0),
    tong_tien DECIMAL(12,0) NOT NULL CHECK (tong_tien >= 0),
    trang_thai_don NVARCHAR(50) NOT NULL DEFAULT N'cho_xac_nhan'
        CHECK (trang_thai_don IN (N'cho_xac_nhan', N'dang_chuan_bi', N'san_sang_giao',
                                  N'hoan_thanh', N'da_huy', N'bi_tu_choi')),
    ly_do_huy_tu_choi NVARCHAR(500) NULL,
    phuong_thuc_thanh_toan NVARCHAR(50) NOT NULL DEFAULT N'COD'
        CHECK (phuong_thuc_thanh_toan IN (N'COD', N'internet_banking')),
    trang_thai_thanh_toan NVARCHAR(50) NOT NULL DEFAULT N'chua_thanh_toan'
        CHECK (trang_thai_thanh_toan IN (N'da_thanh_toan', N'chua_thanh_toan', N'doi_thanh_toan')),
    ma_giao_dich VARCHAR(100) NULL,  -- chỉ có khi thanh toán internet banking
    trang_thai_giao_dich BIT NULL,   -- 1: thành công, 0: thất bại, NULL: COD
    ngay_tao DATETIME NOT NULL DEFAULT GETDATE(),
    ngay_cap_nhat DATETIME NOT NULL DEFAULT GETDATE(),
    CONSTRAINT CK_DonHang_GiaoDich CHECK (
        phuong_thuc_thanh_toan = N'internet_banking'
        OR (ma_giao_dich IS NULL AND trang_thai_giao_dich IS NULL)),
    CONSTRAINT UQ_DonHang_CuaHang UNIQUE (ma_don_hang, ma_cua_hang),
    CONSTRAINT FK_DonHang_NguoiDung FOREIGN KEY (ma_nguoi_dung) REFERENCES NGUOI_DUNG(ma_nguoi_dung),
    CONSTRAINT FK_DonHang_CuaHang FOREIGN KEY (ma_cua_hang) REFERENCES CUA_HANG(ma_cua_hang)
);

-- 13. Chi tiết đơn hàng (món phải cùng cửa hàng với đơn; don_gia là giá tại thời điểm đặt)
IF OBJECT_ID(N'dbo.CHI_TIET_DON_HANG', N'U') IS NULL
CREATE TABLE CHI_TIET_DON_HANG (
    ma_chi_tiet_don_hang INT IDENTITY(1,1) PRIMARY KEY,
    ma_cua_hang INT NOT NULL,
    ma_don_hang INT NOT NULL,
    ma_mon_an INT NOT NULL,
    so_luong INT NOT NULL CHECK (so_luong > 0),
    don_gia DECIMAL(12,0) NOT NULL CHECK (don_gia >= 0),
    CONSTRAINT UQ_DonHang_MonAn UNIQUE (ma_don_hang, ma_mon_an),
    CONSTRAINT FK_CTDH_DonHang FOREIGN KEY (ma_don_hang, ma_cua_hang)
        REFERENCES DON_HANG(ma_don_hang, ma_cua_hang) ON DELETE CASCADE,
    CONSTRAINT FK_CTDH_MonAn FOREIGN KEY (ma_mon_an, ma_cua_hang)
        REFERENCES MON_AN(ma_mon_an, ma_cua_hang)
);

-- 14. Lịch sử trạng thái đơn (để khách theo dõi tiến độ)
-- Phiếu xuất: nguyên liệu tiêu hao khi cửa hàng nhận làm một đơn hàng.
-- Mỗi đơn có tối đa MỘT phiếu xuất; cửa hàng được suy ra từ DON_HANG.
IF OBJECT_ID(N'dbo.PHIEU_XUAT', N'U') IS NULL
CREATE TABLE PHIEU_XUAT (
    ma_phieu_xuat INT IDENTITY(1,1) PRIMARY KEY,
    ma_don_hang INT NOT NULL UNIQUE,
    ngay_xuat DATETIME NOT NULL DEFAULT GETDATE(),
    ghi_chu NVARCHAR(500) NULL,
    CONSTRAINT FK_PhieuXuat_DonHang FOREIGN KEY (ma_don_hang) REFERENCES DON_HANG(ma_don_hang)
);

-- Chi tiết phiếu xuất
IF OBJECT_ID(N'dbo.CHI_TIET_PHIEU_XUAT', N'U') IS NULL
CREATE TABLE CHI_TIET_PHIEU_XUAT (
    ma_chi_tiet_phieu_xuat INT IDENTITY(1,1) PRIMARY KEY,
    ma_phieu_xuat INT NOT NULL,
    ma_nguyen_lieu INT NOT NULL,
    so_luong_xuat DECIMAL(12,2) NOT NULL CHECK (so_luong_xuat > 0),
    CONSTRAINT UQ_PhieuXuat_NguyenLieu UNIQUE (ma_phieu_xuat, ma_nguyen_lieu),
    CONSTRAINT FK_CTPX_PhieuXuat FOREIGN KEY (ma_phieu_xuat) REFERENCES PHIEU_XUAT(ma_phieu_xuat) ON DELETE CASCADE,
    CONSTRAINT FK_CTPX_NguyenLieu FOREIGN KEY (ma_nguyen_lieu) REFERENCES NGUYEN_LIEU(ma_nguyen_lieu)
);
GO

/* ---------- Chỉ mục ---------- */
-- Mỗi tài khoản quản lý chỉ phụ trách một cửa hàng
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'UX_CuaHang_QuanLy' AND object_id = OBJECT_ID(N'dbo.CUA_HANG'))
    CREATE UNIQUE INDEX UX_CuaHang_QuanLy ON CUA_HANG(ma_nguoi_quan_ly) WHERE ma_nguoi_quan_ly IS NOT NULL;
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_MonAn_CuaHang' AND object_id = OBJECT_ID(N'dbo.MON_AN'))
    CREATE INDEX IX_MonAn_CuaHang ON MON_AN(ma_cua_hang, ma_danh_muc);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_DonHang_NguoiDung' AND object_id = OBJECT_ID(N'dbo.DON_HANG'))
    CREATE INDEX IX_DonHang_NguoiDung ON DON_HANG(ma_nguoi_dung, ngay_tao DESC);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_DonHang_CuaHang_Ngay' AND object_id = OBJECT_ID(N'dbo.DON_HANG'))
    CREATE INDEX IX_DonHang_CuaHang_Ngay ON DON_HANG(ma_cua_hang, ngay_tao) INCLUDE (tong_tien, trang_thai_don);
-- Tính tồn kho = tổng nhập - tổng xuất nên cần truy vấn nhanh theo nguyên liệu
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_PhieuNhap_CuaHang' AND object_id = OBJECT_ID(N'dbo.PHIEU_NHAP'))
    CREATE INDEX IX_PhieuNhap_CuaHang ON PHIEU_NHAP(ma_cua_hang);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_CTPN_NguyenLieu' AND object_id = OBJECT_ID(N'dbo.CHI_TIET_PHIEU_NHAP'))
    CREATE INDEX IX_CTPN_NguyenLieu ON CHI_TIET_PHIEU_NHAP(ma_nguyen_lieu) INCLUDE (ma_phieu_nhap, so_luong_nhap);
IF NOT EXISTS (SELECT 1 FROM sys.indexes WHERE name = N'IX_CTPX_NguyenLieu' AND object_id = OBJECT_ID(N'dbo.CHI_TIET_PHIEU_XUAT'))
    CREATE INDEX IX_CTPX_NguyenLieu ON CHI_TIET_PHIEU_XUAT(ma_nguyen_lieu) INCLUDE (ma_phieu_xuat, so_luong_xuat);
GO

/* =====================================================================
   DỮ LIỆU MẪU (chỉ thêm khi bảng còn trống)
   Mật khẩu của cả 3 tài khoản mẫu:  Matkhau123
     chuA   : quản lý "Chi nhánh Quận 1"
     chuB   : quản lý "Chi nhánh Quận 3"
     khach1 : khách hàng
   ===================================================================== */

IF NOT EXISTS (SELECT 1 FROM DANH_MUC)
INSERT INTO DANH_MUC (ten_danh_muc) VALUES
    (N'Món chính'), (N'Món ăn kèm'), (N'Đồ uống'), (N'Tráng miệng'), (N'Ăn vặt');

IF NOT EXISTS (SELECT 1 FROM NGUOI_DUNG)
INSERT INTO NGUOI_DUNG (ten_dang_nhap, mat_khau, ho_ten, so_dien_thoai, email, dia_chi, vai_tro) VALUES
    ('chuA',   '$2y$10$WkVrvPparOFXtKSC8CEIQOCbV8CzEkxY0txz9.yu.id/DvlW1dBcS', N'Quản lý Chi nhánh Quận 1', '0900000001', NULL, NULL, N'quan_ly_chi_nhanh'),
    ('chuB',   '$2y$10$WkVrvPparOFXtKSC8CEIQOCbV8CzEkxY0txz9.yu.id/DvlW1dBcS', N'Quản lý Chi nhánh Quận 3', '0900000002', NULL, NULL, N'quan_ly_chi_nhanh'),
    ('khach1', '$2y$10$WkVrvPparOFXtKSC8CEIQOCbV8CzEkxY0txz9.yu.id/DvlW1dBcS', N'Nguyễn Văn Khách',         '0912345678', 'khach1@example.com', N'45 Nguyễn Huệ, Quận 1, TP.HCM', N'khach_hang');

IF NOT EXISTS (SELECT 1 FROM CUA_HANG)
INSERT INTO CUA_HANG (ten_cua_hang, dia_chi, so_dien_thoai, phi_giao_hang, ma_nguoi_quan_ly) VALUES
    (N'Chi nhánh Quận 1', N'12 Lê Lợi, Quận 1, TP.HCM',        '02811111111', 15000, (SELECT ma_nguoi_dung FROM NGUOI_DUNG WHERE ten_dang_nhap = 'chuA')),
    (N'Chi nhánh Quận 3', N'88 Nam Kỳ Khởi Nghĩa, Quận 3, TP.HCM', '02822222222', 20000, (SELECT ma_nguoi_dung FROM NGUOI_DUNG WHERE ten_dang_nhap = 'chuB'));

IF NOT EXISTS (SELECT 1 FROM MON_AN)
INSERT INTO MON_AN (ma_cua_hang, ma_danh_muc, ten_mon_an, gia_ban, mo_ta, con_hang, so_luong_con)
SELECT c.ma_cua_hang, d.ma_danh_muc, v.ten_mon_an, v.gia_ban, v.mo_ta, v.con_hang, NULL
FROM (
    SELECT N'Chi nhánh Quận 1' AS cua_hang, N'Món chính'   AS danh_muc, N'Cơm gà xối mỡ'    AS ten_mon_an, 45000 AS gia_ban, N'Cơm gà giòn da, kèm nước mắm' AS mo_ta, 1 AS con_hang
    UNION ALL SELECT N'Chi nhánh Quận 1', N'Món chính',   N'Bún bò Huế',      50000, N'Bún bò cay đậm vị Huế', 1
    UNION ALL SELECT N'Chi nhánh Quận 1', N'Đồ uống',     N'Trà đào cam sả',  25000, N'Trà đào mát lạnh', 1
    UNION ALL SELECT N'Chi nhánh Quận 1', N'Tráng miệng', N'Chè khúc bạch',   28000, N'Đang tạm hết (ví dụ món hết)', 0
    UNION ALL SELECT N'Chi nhánh Quận 3', N'Món chính',   N'Phở bò tái',      60000, N'Phở bò tái nạm', 1
    UNION ALL SELECT N'Chi nhánh Quận 3', N'Ăn vặt',      N'Bánh mì chả lụa', 20000, N'Bánh mì nóng giòn', 1
    UNION ALL SELECT N'Chi nhánh Quận 3', N'Đồ uống',     N'Cà phê sữa đá',   22000, N'Cà phê pha phin', 1
    UNION ALL SELECT N'Chi nhánh Quận 3', N'Món ăn kèm',  N'Gỏi cuốn',        35000, N'Gỏi cuốn tôm thịt (2 cuốn)', 1
) v
JOIN CUA_HANG c ON c.ten_cua_hang = v.cua_hang
JOIN DANH_MUC d ON d.ten_danh_muc = v.danh_muc;

-- Danh mục nguyên liệu dùng chung
IF NOT EXISTS (SELECT 1 FROM NGUYEN_LIEU)
INSERT INTO NGUYEN_LIEU (ten_nguyen_lieu, don_vi_tinh) VALUES
    (N'Gạo', N'kg'), (N'Thịt gà', N'kg'), (N'Thịt bò', N'kg'), (N'Bún', N'kg'),
    (N'Bánh phở', N'kg'), (N'Cà phê bột', N'kg'), (N'Sữa đặc', N'hộp');

-- Nhập kho ban đầu cho mỗi cửa hàng (20 đơn vị mỗi nguyên liệu) -> đây chính là tồn kho ban đầu
IF NOT EXISTS (SELECT 1 FROM PHIEU_NHAP)
INSERT INTO PHIEU_NHAP (ma_cua_hang, ma_nguoi_tao, nha_cung_cap, tong_tien, ghi_chu)
SELECT ma_cua_hang, ma_nguoi_quan_ly, N'Nhà cung cấp mẫu', 0, N'Nhập kho ban đầu' FROM CUA_HANG;

IF NOT EXISTS (SELECT 1 FROM CHI_TIET_PHIEU_NHAP)
INSERT INTO CHI_TIET_PHIEU_NHAP (ma_phieu_nhap, ma_nguyen_lieu, so_luong_nhap, don_gia_nhap)
SELECT p.ma_phieu_nhap, n.ma_nguyen_lieu, 20, v.don_gia
FROM (
    SELECT N'Chi nhánh Quận 1' AS cua_hang, N'Gạo' AS nguyen_lieu, 18000 AS don_gia
    UNION ALL SELECT N'Chi nhánh Quận 1', N'Thịt gà',    90000
    UNION ALL SELECT N'Chi nhánh Quận 1', N'Thịt bò',   250000
    UNION ALL SELECT N'Chi nhánh Quận 1', N'Bún',        20000
    UNION ALL SELECT N'Chi nhánh Quận 3', N'Thịt bò',   250000
    UNION ALL SELECT N'Chi nhánh Quận 3', N'Bánh phở',   22000
    UNION ALL SELECT N'Chi nhánh Quận 3', N'Cà phê bột', 180000
    UNION ALL SELECT N'Chi nhánh Quận 3', N'Sữa đặc',    25000
) v
JOIN CUA_HANG c ON c.ten_cua_hang = v.cua_hang
JOIN PHIEU_NHAP p ON p.ma_cua_hang = c.ma_cua_hang
JOIN NGUYEN_LIEU n ON n.ten_nguyen_lieu = v.nguyen_lieu;

UPDATE PHIEU_NHAP SET tong_tien =
    (SELECT SUM(x.so_luong_nhap * x.don_gia_nhap) FROM CHI_TIET_PHIEU_NHAP x WHERE x.ma_phieu_nhap = PHIEU_NHAP.ma_phieu_nhap)
WHERE tong_tien = 0;

-- Công thức mẫu (số nguyên liệu tiêu hao cho 1 phần)
IF NOT EXISTS (SELECT 1 FROM CONG_THUC_MON_AN)
INSERT INTO CONG_THUC_MON_AN (ma_mon_an, ma_nguyen_lieu, so_luong_tieu_hao)
SELECT m.ma_mon_an, n.ma_nguyen_lieu, v.so_luong
FROM (
    SELECT N'Cơm gà xối mỡ' AS mon, N'Gạo' AS nguyen_lieu, 0.2 AS so_luong
    UNION ALL SELECT N'Cơm gà xối mỡ', N'Thịt gà',   0.25
    UNION ALL SELECT N'Bún bò Huế',    N'Bún',       0.2
    UNION ALL SELECT N'Bún bò Huế',    N'Thịt bò',   0.15
    UNION ALL SELECT N'Phở bò tái',    N'Bánh phở',  0.2
    UNION ALL SELECT N'Phở bò tái',    N'Thịt bò',   0.12
) v
JOIN MON_AN m ON m.ten_mon_an = v.mon
JOIN NGUYEN_LIEU n ON n.ten_nguyen_lieu = v.nguyen_lieu;
GO

 --USE master;
 --GO
 --ALTER DATABASE QuanLyDatDoAn_db SET SINGLE_USER WITH ROLLBACK IMMEDIATE;
 --DROP DATABASE QuanLyDatDoAn_db;