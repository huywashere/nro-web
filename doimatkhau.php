<?php
session_start();
header('Content-Type: application/json');

// ===== LOAD CONFIG =====
require_once __DIR__ . "/config.php";
require_once __DIR__ . '/game_password.php';
require_once __DIR__ . '/security_lib.php';

// ===== CHECK CONNECT =====
if($conn->connect_error){
    echo json_encode(["status"=>"error","message"=>"Lỗi kết nối DB"]);
    exit;
}
// ===== GET DATA =====
$username = trim($_POST['username'] ?? '');
$oldpass  = (string)($_POST['oldpass'] ?? '');
$newpass  = (string)($_POST['newpass'] ?? '');
$captcha  = trim($_POST['captcha'] ?? '');

$ipBucket = 'pwchange_ip:' . hash('sha256', security_client_ip());
$userBucket = 'pwchange_user:' . hash('sha256', strtolower($username));
if (security_rate_limit_blocked_seconds($conn, $ipBucket) > 0 || ($username !== '' && security_rate_limit_blocked_seconds($conn, $userBucket) > 0)) {
    echo json_encode(["status"=>"error","message"=>"Bạn thao tác quá nhiều lần, vui lòng thử lại sau ít phút"]);
    exit;
}

// ===== CHECK CAPTCHA =====
$sessionCaptcha = (string)($_SESSION['captcha'] ?? '');
unset($_SESSION['captcha']);
if($sessionCaptcha === '' || !hash_equals(strtolower($sessionCaptcha), strtolower($captcha))){
    security_rate_limit_hit($conn, $ipBucket, 20, 600, 600);
    echo json_encode(["status"=>"error","message"=>"Sai captcha"]);
    exit;
}

// ===== VALIDATE =====
if(strlen($username) < 4 || strlen($username) > 20){
    echo json_encode(["status"=>"error","message"=>"Tên tài khoản không hợp lệ"]);
    exit;
}

if(strlen($newpass) < 6 || strlen($newpass) > 100){
    echo json_encode(["status"=>"error","message"=>"Mật khẩu mới phải từ 6 đến 100 ký tự"]);
    exit;
}

if($oldpass === $newpass){
    echo json_encode(["status"=>"error","message"=>"Mật khẩu mới phải khác mật khẩu cũ"]);
    exit;
}

// ===== CHECK ACCOUNT =====
$stmt = $conn->prepare("SELECT password FROM account WHERE username=? LIMIT 1");
$stmt->bind_param("s",$username);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows === 0){
    echo json_encode(["status"=>"error","message"=>"Tài khoản không tồn tại"]);
    exit;
}

$row = $result->fetch_assoc();

// ===== CHECK OLD PASSWORD (TEXT) =====
if(!game_password_verify($oldpass, (string)$row['password'])){
    security_rate_limit_hit($conn, $ipBucket, 20, 600, 600);
    security_rate_limit_hit($conn, $userBucket, 8, 600, 600);
    echo json_encode(["status"=>"error","message"=>"Sai mật khẩu cũ"]);
    exit;
}

// ===== UPDATE PASSWORD (TEXT) =====
$stmt = $conn->prepare("UPDATE account SET password=? WHERE username=?");
$storedNewPassword = game_password_hash($newpass);
$stmt->bind_param("ss",$storedNewPassword,$username);

if($stmt->execute()){
    security_rate_limit_clear($conn, $userBucket);
    echo json_encode(["status"=>"success","message"=>"Đổi mật khẩu thành công"]);
}else{
    echo json_encode(["status"=>"error","message"=>"Lỗi database"]);
}
