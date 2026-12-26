<?php

class MonAn
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    // Món còn bán được: đang bật và (không giới hạn số lượng hoặc còn số lượng)
    public static function conBan(array $product): bool
    {
        return (int)$product['con_hang'] === 1
            && ($product['so_luong_con'] === null || (int)$product['so_luong_con'] > 0);
    }

    // Khung SELECT dùng chung cho phía khách hàng
    private const CUSTOMER_SELECT = "
        SELECT
            ma.*,
            ch.ten_cua_hang,
            dm.ten_danh_muc
        FROM MON_AN ma
        INNER JOIN CUA_HANG ch
            ON ma.ma_cua_hang = ch.ma_cua_hang
        LEFT JOIN DANH_MUC dm
            ON ma.ma_danh_muc = dm.ma_danh_muc
    ";

    // Lấy tất cả món ăn kèm thông tin cửa hàng và danh mục (kể cả món đã ẩn)
    public function layTatCa(): array
    {
        $sql = self::CUSTOMER_SELECT . " ORDER BY ma.ma_mon_an DESC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Món ăn hiển thị cho khách hàng: chỉ món đang bán của cửa hàng đang hoạt động.
     * Có thể kết hợp NHIỀU điều kiện cùng lúc: chi nhánh, danh mục và từ khóa.
     */
    public function loc(?int $branchId = null, ?int $categoryId = null, string $keyword = ''): array
    {
        $sql = self::CUSTOMER_SELECT . "
            WHERE ch.trang_thai_hoat_dong = 1
              AND ma.con_hang = 1
        ";
        $params = [];

        if ($branchId !== null) {
            $sql .= " AND ma.ma_cua_hang = :branch_id";
            $params['branch_id'] = $branchId;
        }

        if ($categoryId !== null) {
            $sql .= " AND ma.ma_danh_muc = :category_id";
            $params['category_id'] = $categoryId;
        }

        if ($keyword !== '') {
            $sql .= " AND ma.ten_mon_an LIKE :keyword";
            $params['keyword'] = '%' . $keyword . '%';
        }

        $sql .= " ORDER BY ch.ten_cua_hang, dm.ten_danh_muc, ma.ten_mon_an";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Món nổi bật cho trang chủ (mới nhất, chỉ món đang bán)
    public function layNoiBat(int $limit = 8): array
    {
        $limit = max(1, min($limit, 50));

        $sql = self::CUSTOMER_SELECT . "
            WHERE ch.trang_thai_hoat_dong = 1
              AND ma.con_hang = 1
            ORDER BY ma.ma_mon_an DESC
        ";

        // Cắt ở PHP để câu SQL dùng được trên mọi hệ quản trị
        return array_slice($this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC), 0, $limit);
    }

    // Lấy món ăn theo mã
    public function layTheoMa(int $id): array|false
    {
        $sql = self::CUSTOMER_SELECT . " WHERE ma.ma_mon_an = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Lấy TOÀN BỘ món của một cửa hàng (kể cả món đã ẩn) - dùng cho trang quản lý của chi nhánh
    public function layTheoChiNhanh(int $branchId): array
    {
        $sql = "
            SELECT
                ma.*,
                dm.ten_danh_muc
            FROM MON_AN ma
            LEFT JOIN DANH_MUC dm
                ON ma.ma_danh_muc = dm.ma_danh_muc
            WHERE ma.ma_cua_hang = :branch_id
            ORDER BY ma.ma_mon_an DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['branch_id' => $branchId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Lấy món ăn theo danh mục (phía khách hàng)
    public function layTheoDanhMuc(int $categoryId): array
    {
        return $this->loc(null, $categoryId);
    }

    // Tìm kiếm món ăn theo tên (có thể giới hạn trong một chi nhánh)
    public function timKiem(string $keyword, ?int $branchId = null): array
    {
        return $this->loc($branchId, null, $keyword);
    }

    // Thêm món ăn
    public function them(array $data): int
    {
        $sql = "
            INSERT INTO MON_AN (
                ma_cua_hang,
                ma_danh_muc,
                ten_mon_an,
                gia_ban,
                mo_ta,
                duong_dan_anh,
                con_hang
            )
            VALUES (
                :cua_hang,
                :danh_muc,
                :ten,
                :gia,
                :mo_ta,
                :anh,
                :con_hang
            )
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'cua_hang' => $data['ma_cua_hang'],
            'danh_muc' => $data['ma_danh_muc'] ?: null,
            'ten' => $data['ten_mon_an'],
            'gia' => $data['gia_ban'],
            'mo_ta' => ($data['mo_ta'] ?? '') !== '' ? $data['mo_ta'] : null,
            'anh' => ($data['duong_dan_anh'] ?? '') !== '' ? $data['duong_dan_anh'] : null,
            'con_hang' => !empty($data['con_hang']) ? 1 : 0
        ]);

        // SCOPE_IDENTITY() chạy ở câu lệnh riêng sẽ trả về NULL; dùng lastInsertId() của PDO
        return (int)$this->db->lastInsertId();
    }

    /**
     * Cập nhật món ăn. Chỉ cập nhật khi món thuộc đúng cửa hàng $branchId.
     * @return bool true nếu có dòng được cập nhật
     */
    public function capNhat(int $id, int $branchId, array $data): bool
    {
        $sql = "
            UPDATE MON_AN
            SET
                ma_danh_muc = :danh_muc,
                ten_mon_an = :ten,
                gia_ban = :gia,
                mo_ta = :mo_ta,
                duong_dan_anh = :anh,
                con_hang = :con_hang
            WHERE ma_mon_an = :id
              AND ma_cua_hang = :cua_hang
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'danh_muc' => $data['ma_danh_muc'] ?: null,
            'ten' => $data['ten_mon_an'],
            'gia' => $data['gia_ban'],
            'mo_ta' => ($data['mo_ta'] ?? '') !== '' ? $data['mo_ta'] : null,
            'anh' => ($data['duong_dan_anh'] ?? '') !== '' ? $data['duong_dan_anh'] : null,
            'con_hang' => !empty($data['con_hang']) ? 1 : 0,
            'id' => $id,
            'cua_hang' => $branchId
        ]);

        return $stmt->rowCount() > 0;
    }

    // Xóa món ăn thuộc cửa hàng
    // (món đã nằm trong giỏ hàng/đơn hàng sẽ không xóa được: hãy đánh dấu hết món thay vì xóa)
    public function xoa(int $id, int $branchId): bool
    {
        $sql = "
            DELETE FROM MON_AN
            WHERE ma_mon_an = :id
              AND ma_cua_hang = :cua_hang
        ";

        // Xóa công thức của món trước (khóa ngoại); nếu không xóa được món thì hoàn tác cả hai
        $this->db->beginTransaction();

        try {
            $this->db->prepare(
                "DELETE FROM CONG_THUC_MON_AN
                 WHERE ma_mon_an IN (SELECT ma_mon_an FROM MON_AN WHERE ma_mon_an = :id AND ma_cua_hang = :cua_hang)"
            )->execute(['id' => $id, 'cua_hang' => $branchId]);

            $stmt = $this->db->prepare($sql);
            $stmt->execute(['id' => $id, 'cua_hang' => $branchId]);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $stmt->rowCount() > 0;
    }

    // Tự động bật/tắt con_hang cho tất cả món ăn của một chi nhánh dựa trên tồn kho nguyên liệu
public function dongBoTinhTrangTheoChiNhanh(int $branchId): void
{
    $ingredientModel = new NguyenLieuKho();
    $stocks = [];
    foreach ($ingredientModel->kemTonKho($branchId) as $row) {
        $stocks[(int)$row['ma_nguyen_lieu']] = (float)$row['so_luong_ton'];
    }

    // Lấy toàn bộ món của chi nhánh
    $stmt = $this->db->prepare("SELECT ma_mon_an FROM MON_AN WHERE ma_cua_hang = :branch_id");
    $stmt->execute(['branch_id' => $branchId]);
    $products = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $recipeStmt = $this->db->prepare(
        "SELECT ma_nguyen_lieu, so_luong_tieu_hao FROM CONG_THUC_MON_AN WHERE ma_mon_an = :product_id"
    );
    $updateStmt = $this->db->prepare(
        "UPDATE MON_AN SET con_hang = :con_hang WHERE ma_mon_an = :id AND ma_cua_hang = :branch_id"
    );

    foreach ($products as $productId) {
        $recipeStmt->execute(['product_id' => $productId]);
        $recipes = $recipeStmt->fetchAll(PDO::FETCH_ASSOC);

        // Nếu món có công thức thì kiểm tra từng nguyên liệu; chưa có công thức thì mặc định còn hàng
        $conHang = 1;
        foreach ($recipes as $r) {
            $ton = $stocks[(int)$r['ma_nguyen_lieu']] ?? 0.0;
            if ($ton + 0.000001 < (float)$r['so_luong_tieu_hao']) {
                $conHang = 0;
                break;
            }
        }

        $updateStmt->execute([
            'con_hang' => $conHang,
            'id' => $productId,
            'branch_id' => $branchId
        ]);
    }
}
}
