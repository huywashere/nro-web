<?php
require_once __DIR__ . '/config.php';

function payment_config($name) { return trim((string)getenv($name)); }
function payment_h($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function apipay_enabled() {
    return payment_config('APIPAY_ACCESS_KEY') !== '' && payment_config('APIPAY_SECRET_KEY') !== '' && payment_config('APIPAY_BANK_PUBLIC_ID') !== '' && payment_config('APIPAY_WEBHOOK_SECRET') !== '';
}
function apipay_create_request(string $orderId, int $amount): array {
    $auth = base64_encode(payment_config('APIPAY_ACCESS_KEY') . ':' . payment_config('APIPAY_SECRET_KEY'));
    $payload = json_encode(['bankPublicId' => payment_config('APIPAY_BANK_PUBLIC_ID'), 'amount' => (string)$amount, 'content' => $orderId], JSON_THROW_ON_ERROR);
    $ch = curl_init('https://app.apipay.vn/v1/client/payment-requests');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $auth, 'Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $raw = curl_exec($ch); $status = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $response = json_decode((string)$raw, true);
    $data = $response['data'] ?? null;
    if ($status !== 201 || !is_array($data) || empty($data['publicId']) || empty($data['payUrl']) || empty($data['accountNumber']) || empty($data['bankCode']) || !str_starts_with((string)$data['payUrl'], 'https://pay.apipay.vn/')) {
        throw new RuntimeException('ApiPay không tạo được yêu cầu chuyển khoản.');
    }
    if ((string)($data['amount'] ?? '') !== (string)$amount || (string)($data['content'] ?? '') !== $orderId || !hash_equals(payment_config('APIPAY_BANK_PUBLIC_ID'), (string)($data['bankPublicId'] ?? payment_config('APIPAY_BANK_PUBLIC_ID')))) {
        throw new RuntimeException('Thông tin yêu cầu ApiPay không khớp đơn nạp.');
    }
    return $data;
}
function payment_base_url() {
    $url = rtrim(payment_config('PAYMENT_BASE_URL'), '/');
    if (!preg_match('~^https://[^/]+$~i', $url)) throw new RuntimeException('PAYMENT_BASE_URL phải là địa chỉ HTTPS của website.');
    return $url;
}
function payment_credit(mysqli $conn, string $orderId, ?string $providerId = null): bool {
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare('SELECT account_id, amount, status FROM deposit_orders WHERE order_id = ? FOR UPDATE');
        $stmt->bind_param('s', $orderId); $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if (!$order || $order['status'] !== 'pending') { $conn->rollback(); return false; }
        $stmt = $conn->prepare("UPDATE deposit_orders SET status='paid', provider_transaction_id=?, paid_at=NOW() WHERE order_id=?");
        $stmt->bind_param('ss', $providerId, $orderId); $stmt->execute(); $stmt->close();
        $stmt = $conn->prepare('UPDATE account SET vnd = vnd + ?, tongnap = tongnap + ? WHERE id = ?');
        $stmt->bind_param('iii', $order['amount'], $order['amount'], $order['account_id']);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) throw new RuntimeException('Account missing');
        $stmt->close(); $conn->commit(); return true;
    } catch (Throwable $e) { $conn->rollback(); throw $e; }
}
