<?php
session_start();
require_once "../config.php";
require_once __DIR__ . '/../security_lib.php';

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    security_json_error("Phương thức không hợp lệ", 405);
}

$data = security_require_admin_json_post($conn, 'admin_giftcode_create_csrf');
if(empty($data)) {
    security_json_error("Dữ liệu trống", 400);
}

// 1. Tạo mã ngẫu nhiên 6 ký tự (Chữ in hoa và số)
$characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
$randomCode = '';
$maxIdx = strlen($characters) - 1;
for ($i = 0; $i < 6; $i++) {
    $randomCode .= $characters[random_int(0, $maxIdx)];
}

// 2. Lấy ID tự tăng tiếp theo
$res = $conn->query("SELECT MAX(id) as max_id FROM giftcode");
$row = $res->fetch_assoc();
$newId = (int)($row['max_id'] ?? 0) + 1;

// 3. Chuẩn bị dữ liệu
$count_left = 9999;
$detail = json_encode($data, JSON_UNESCAPED_UNICODE);
$expired = '2030-01-01 00:00:00';

// 4. Insert trực tiếp và gửi yêu cầu reload sang máy chủ game
$stmt = $conn->prepare("INSERT INTO giftcode (id, code, count_left, detail, expired) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("isiss", $newId, $randomCode, $count_left, $detail, $expired);

if($stmt->execute()){
    $stmt->close();
    $reloadTableSql = "CREATE TABLE IF NOT EXISTS giftcode_reload_request (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, loaded_at DATETIME NULL, code_count INT NULL)";
    $conn->query($reloadTableSql);
    $conn->query("INSERT INTO giftcode_reload_request () VALUES ()");
    echo json_encode(["status" => "success", "code" => $randomCode]);
} else {
    $err = $stmt->error;
    $stmt->close();
    echo json_encode(["status" => "error", "msg" => "Lỗi: " . $err]);
}
exit;