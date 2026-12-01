<?php
// ===== DATABASE CONFIG =====
define("DB_HOST", getenv('DB_HOST') ?: 'localhost');
define("DB_USER", getenv('DB_USER') ?: 'root');
define("DB_PASS", getenv('DB_PASS') === false ? '' : getenv('DB_PASS'));
define("DB_NAME", getenv('DB_NAME') ?: 'game');

// ===== CONNECT (chỉ tạo 1 lần) =====
if (!isset($conn)) {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conn->set_charset("utf8mb4");
    } catch (mysqli_sql_exception $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(503);
        exit('Không thể kết nối cơ sở dữ liệu.');
    }
}
?>
