<?php
require_once __DIR__ . '/payment_lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !payment_config('MOMO_SECRET_KEY')) { http_response_code(404); exit; }
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) { http_response_code(400); exit; }
$fields = ['accessKey' => payment_config('MOMO_ACCESS_KEY')];
foreach (['amount','extraData','message','orderId','orderInfo','orderType','partnerCode','payType','requestId','responseTime','resultCode','transId'] as $key) {
    if (!isset($data[$key]) || !is_scalar($data[$key])) { http_response_code(400); exit; }
    $fields[$key] = (string)$data[$key];
}
$parts = [];
foreach ($fields as $key => $value) $parts[] = $key . '=' . $value;
$expected = hash_hmac('sha256', implode('&', $parts), payment_config('MOMO_SECRET_KEY'));
if (!isset($data['signature']) || !hash_equals($expected, (string)$data['signature']) || $data['partnerCode'] !== payment_config('MOMO_PARTNER_CODE')) { http_response_code(403); exit; }
$stmt = $conn->prepare("SELECT amount, method, status FROM deposit_orders WHERE order_id=?");
$stmt->bind_param('s', $data['orderId']); $stmt->execute();
$order = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$order || $order['method'] !== 'momo' || (int)$order['amount'] !== (int)$data['amount'] || $data['requestId'] !== $data['orderId']) { http_response_code(400); exit; }
try {
    if ((int)$data['resultCode'] === 0) payment_credit($conn, $data['orderId'], (string)$data['transId']);
    http_response_code(204);
} catch (Throwable $e) { error_log('MoMo IPN error: ' . $e->getMessage()); http_response_code(500); }
