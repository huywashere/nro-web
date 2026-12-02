<?php
require_once __DIR__ . '/payment_lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || payment_config('APIPAY_WEBHOOK_SECRET') === '') { http_response_code(404); exit; }
$raw = file_get_contents('php://input');
$signature = (string)($_SERVER['HTTP_APIPAY_SIGNATURE'] ?? '');
$expected = hash_hmac('sha256', $raw, payment_config('APIPAY_WEBHOOK_SECRET'));
if (!preg_match('/^[a-f0-9]{64}$/i', $signature) || !hash_equals($expected, strtolower($signature))) { http_response_code(401); exit; }
$payload = json_decode($raw, true);
if (!is_array($payload)) { http_response_code(400); exit; }
if (!empty($payload['sandbox']) || !empty($payload['liveTest']) || ($payload['event'] ?? '') !== 'transaction.in') { http_response_code(200); exit; }
if (payment_config('APIPAY_MODE') !== 'live') { http_response_code(200); exit; }
$data = $payload['data'] ?? null;
if (!is_array($data) || ($data['type'] ?? '') !== 'IN') { http_response_code(200); exit; }
$rawContent = (string)($data['content'] ?? '');
$orderId = preg_match('/(?<![A-F0-9])(NAP[A-F0-9]{24})(?![A-F0-9])/i', $rawContent, $matches) ? strtoupper($matches[1]) : '';
$transactionId = (string)($data['transactionId'] ?? '');
$amount = (string)($data['amount'] ?? '');
if ($orderId === '' || $transactionId === '' || !ctype_digit($amount)) { http_response_code(200); exit; }
$stmt = $conn->prepare('SELECT d.amount, d.method, r.bank_public_id, r.account_number FROM deposit_orders d JOIN apipay_requests r ON r.order_id=d.order_id WHERE d.order_id=?');
$stmt->bind_param('s', $orderId); $stmt->execute(); $order = $stmt->get_result()->fetch_assoc(); $stmt->close();
$expectedAcct = (string)($order['account_number'] ?? '');
$incomingAcct = (string)($data['accountNumber'] ?? '');
$incomingVa = (string)($data['vaNumber'] ?? '');
$acctMatches = $expectedAcct !== '' && (
    ($incomingAcct !== '' && hash_equals($expectedAcct, $incomingAcct)) ||
    ($incomingVa !== '' && hash_equals($expectedAcct, $incomingVa))
);
if (!$order || $order['method'] !== 'bank' || (string)$order['amount'] !== $amount ||
    !hash_equals((string)$order['bank_public_id'], (string)($data['bankAccountPublicId'] ?? '')) ||
    !$acctMatches) {
    http_response_code(200); exit;
}
try {
    payment_credit($conn, $orderId, 'APIPAY:' . $transactionId);
    $stmt = $conn->prepare('UPDATE deposit_orders SET webhook_received_at=COALESCE(webhook_received_at, NOW()) WHERE order_id=?');
    $stmt->bind_param('s', $orderId); $stmt->execute(); $stmt->close();
    http_response_code(200);
} catch (Throwable $e) { error_log('ApiPay webhook error: ' . $e->getMessage()); http_response_code(500); }
