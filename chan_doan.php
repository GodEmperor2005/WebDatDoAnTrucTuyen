<?php
declare(strict_types=1);

$host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$isLocal = in_array(explode(':', $host)[0], ['localhost', '127.0.0.1', '::1'], true);
if (!$isLocal) { http_response_code(404); exit; }

require_once __DIR__ . '/app/Core/CoSoDuLieu.php';

function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); }
$checks = [];
$checks[] = ['PHP version', PHP_VERSION];
$checks[] = ['PDO loaded', extension_loaded('pdo') ? 'YES' : 'NO'];
$checks[] = ['PDO_SQLSRV loaded', extension_loaded('pdo_sqlsrv') ? 'YES' : 'NO'];
$checks[] = ['PDO drivers', implode(', ', PDO::getAvailableDrivers()) ?: '(none)'];
try {
    $pdo = CoSoDuLieu::ketNoi();
    $row = $pdo->query('SELECT SUSER_SNAME() AS login_name, USER_NAME() AS database_user, DB_NAME() AS database_name')->fetch(PDO::FETCH_ASSOC);
    $checks[] = ['SQL Server connection', 'SUCCESS'];
    $checks[] = ['Windows/SQL login', (string)($row['login_name'] ?? '')];
    $checks[] = ['Database user', (string)($row['database_user'] ?? '')];
    $checks[] = ['Connected database', (string)($row['database_name'] ?? '')];
    $tables = $pdo->query("SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
    $checks[] = ['Tables found', (string)count($tables) . ($tables ? ': ' . implode(', ', $tables) : '')];
} catch (Throwable $e) {
    $checks[] = ['SQL Server connection', 'FAILED'];
    $checks[] = ['Exception', get_class($e) . ': ' . $e->getMessage()];
}
?>
<!doctype html><html lang="vi"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Chẩn đoán kết nối</title>
<style>body{font:15px/1.6 Arial,sans-serif;background:#f4f6fa;color:#182235;padding:24px}.wrap{max-width:900px;margin:auto;background:white;padding:26px;border-radius:16px;box-shadow:0 10px 35px #18223512}h1{margin-top:0}table{width:100%;border-collapse:collapse}td{padding:12px;border-bottom:1px solid #e8edf3;vertical-align:top}td:first-child{width:230px;font-weight:bold}td:last-child{overflow-wrap:anywhere} .note{color:#687386;font-size:13px}</style>
<div class="wrap"><h1>Chẩn đoán WAMP – SQL Server</h1><p class="note">Trang này chỉ truy cập được từ localhost. Gửi kết quả cho người hỗ trợ; không gửi mật khẩu.</p><table><?php foreach($checks as [$label,$value]): ?><tr><td><?=h((string)$label)?></td><td><?=h((string)$value)?></td></tr><?php endforeach; ?></table><p>Sau khi chẩn đoán xong, hãy xóa file <code>diagnose.php</code>.</p></div></html>
