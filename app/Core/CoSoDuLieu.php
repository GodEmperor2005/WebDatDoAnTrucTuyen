<?php

class CoSoDuLieu
{
    private static ?PDO $connection = null;

    public static function ketNoi(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $config = require __DIR__ . '/../../config/co_so_du_lieu.php';

        $server = trim((string)($config['server'] ?? 'localhost'));
        $database = trim((string)($config['database'] ?? ''));

        if ($server === '' || $database === '') {
            throw new RuntimeException('Chưa cấu hình SQL Server hoặc tên database.');
        }

        $username = (string)($config['username'] ?? '');
        $password = (string)($config['password'] ?? '');

        // Windows Authentication (dùng danh tính Windows của tiến trình Apache):
        // bật khi config có 'windows_auth' => true, hoặc khi không khai báo username.
        $windowsAuth = (bool)($config['windows_auth'] ?? ($username === ''));

        if ($windowsAuth) {
            $username = null;
            $password = null;
        }

        $dsn = sprintf(
            'sqlsrv:Server=%s;Database=%s;TrustServerCertificate=%s',
            $server,
            $database,
            ($config['trust_server_certificate'] ?? true) ? '1' : '0'
        );

        self::$connection = new PDO(
            $dsn,
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );

        return self::$connection;
    }

    private static function laSqlServer(): bool
    {
        return self::ketNoi()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlsrv';
    }

    // Gợi ý khóa dòng khi đọc rồi sửa (tránh hai người cùng sửa một món/kho). Chỉ SQL Server có.
    public static function khoaDong(): string
    {
        return self::laSqlServer() ? ' WITH (UPDLOCK, ROWLOCK)' : '';
    }

    // Chuỗi thời gian an toàn khi so sánh với cột DATETIME (SQL Server không phụ thuộc ngôn ngữ)
    public static function chuoiThoiGian(DateTimeInterface $date): string
    {
        return $date->format(self::laSqlServer() ? 'Ymd H:i:s' : 'Y-m-d H:i:s');
    }
}
