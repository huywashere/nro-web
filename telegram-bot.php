<?php
declare(strict_types=1);

require_once __DIR__ . '/payment_lib.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(404);
    exit;
}

$secret = payment_config('TELEGRAM_WEBHOOK_SECRET');
$provided = (string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
if ($secret === '' || $provided === '' || !hash_equals($secret, $provided)) {
    http_response_code(403);
    exit;
}

$raw = file_get_contents('php://input', false, null, 0, 16385);
if ($raw === false || strlen($raw) > 16384) {
    http_response_code(413);
    exit;
}
$update = json_decode($raw, true);
if (!is_array($update)) {
    http_response_code(400);
    exit;
}

$message = $update['message'] ?? null;
if (!is_array($message) || !is_array($message['chat'] ?? null)) {
    http_response_code(204);
    exit;
}
$chat = $message['chat'];
$chatId = (string)($chat['id'] ?? '');
$allowed = preg_split('/[\s,;]+/', payment_config('TELEGRAM_ADMIN_CHAT_IDS'), -1, PREG_SPLIT_NO_EMPTY) ?: [];
if (($chat['type'] ?? '') !== 'private' || !in_array($chatId, $allowed, true)) {
    http_response_code(204);
    exit;
}

$command = strtolower(trim((string)($message['text'] ?? '')));
$command = preg_split('/\s+/', $command, 2)[0] ?? '';
$command = explode('@', $command, 2)[0];
if ($command === '/tongnap') {
    try {
        $result = $conn->query("SELECT COUNT(*) AS paid_count, COALESCE(SUM(amount), 0) AS total_vnd FROM deposit_orders WHERE status='paid'");
        $row = $result->fetch_assoc();
        $text = "Tổng nạp đã xác nhận: " . number_format((int)$row['total_vnd'], 0, ',', '.') . " VND\n"
            . "Số đơn thành công: " . (int)$row['paid_count'] . "\n"
            . "Cập nhật: " . telegram_now();
    } catch (Throwable $e) {
        error_log('Telegram total deposit query failed: ' . $e->getMessage());
        http_response_code(500);
        exit;
    }
} elseif ($command === '/start' || $command === '/help') {
    $text = "Gõ /tongnap để xem tổng tiền đã nạp và được xác nhận trên hệ thống.";
} else {
    http_response_code(204);
    exit;
}

$token = payment_config('TELEGRAM_BOT_TOKEN');
$ch = curl_init('https://api.telegram.org/bot' . $token . '/sendMessage');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['chat_id' => $chatId, 'text' => $text]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 5,
    CURLOPT_TIMEOUT => 8,
]);
$response = curl_exec($ch);
$status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($response === false || $status !== 200 || !(json_decode((string)$response, true)['ok'] ?? false)) {
    error_log('Telegram total deposit reply failed: HTTP ' . $status);
    http_response_code(500);
    exit;
}
http_response_code(204);
