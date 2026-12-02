<?php
require_once __DIR__ . '/config.php';

function payment_config($name) { return trim((string)getenv($name)); }
function payment_h($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function apipay_enabled() {
    return payment_config('APIPAY_ACCESS_KEY') !== '' && payment_config('APIPAY_SECRET_KEY') !== '' && payment_config('APIPAY_BANK_PUBLIC_ID') !== '' && payment_config('APIPAY_WEBHOOK_SECRET') !== '';
}
function momo_enabled(): bool {
    return payment_config('MOMO_PARTNER_CODE') !== '' && payment_config('MOMO_ACCESS_KEY') !== '' && payment_config('MOMO_SECRET_KEY') !== '';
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
        $stmt = $conn->prepare('SELECT account_id, amount, method, status FROM deposit_orders WHERE order_id = ? FOR UPDATE');
        $stmt->bind_param('s', $orderId); $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if (!$order || $order['status'] !== 'pending') { $conn->rollback(); return false; }
        $stmt = $conn->prepare("UPDATE deposit_orders SET status='paid', provider_transaction_id=?, paid_at=NOW() WHERE order_id=?");
        $stmt->bind_param('ss', $providerId, $orderId); $stmt->execute(); $stmt->close();
        $stmt = $conn->prepare('UPDATE account SET vnd = vnd + ?, tongnap = tongnap + ? WHERE id = ?');
        $stmt->bind_param('iii', $order['amount'], $order['amount'], $order['account_id']);
        $stmt->execute();
        if ($stmt->affected_rows !== 1) throw new RuntimeException('Account missing');
        $stmt->close(); $conn->commit();
    } catch (Throwable $e) { $conn->rollback(); throw $e; }

    try {
        telegram_notify_paid_order($conn, (int)$order['account_id'], $orderId, (string)$order['method'], (int)$order['amount'], $providerId);
    } catch (Throwable $e) {
        error_log('Telegram notify paid order failed: ' . $e->getMessage());
    }
    return true;
}

function telegram_enabled(): bool {
    return payment_config('TELEGRAM_BOT_TOKEN') !== '' && payment_config('TELEGRAM_CHAT_ID') !== '';
}

function telegram_notify_pending_enabled(): bool {
    return telegram_enabled() && payment_config('TELEGRAM_NOTIFY_PENDING') !== '0';
}

function telegram_send_message(string $htmlMessage): bool {
    if (!telegram_enabled() || !function_exists('curl_init')) return false;
    $token = trim(payment_config('TELEGRAM_BOT_TOKEN'));
    if (!preg_match('/^[0-9]+:[A-Za-z0-9_-]+$/', $token)) {
        error_log('Telegram send skipped: invalid TELEGRAM_BOT_TOKEN format');
        return false;
    }
    $chatIds = preg_split('/[\s,;]+/', payment_config('TELEGRAM_CHAT_ID'), -1, PREG_SPLIT_NO_EMPTY);
    if (!$chatIds) return false;
    $endpoint = 'https://api.telegram.org/bot' . $token . '/sendMessage';
    $allOk = true;
    foreach ($chatIds as $chatId) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query([
                'chat_id' => $chatId,
                'text' => $htmlMessage,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => 'true',
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 8,
        ]);
        $raw = curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);
        $decoded = json_decode((string)$raw, true);
        if ($http !== 200 || !is_array($decoded) || empty($decoded['ok'])) {
            error_log('Telegram send failed (chat=' . $chatId . ', http=' . $http . ', err=' . $curlErr . '): ' . (string)$raw);
            $allOk = false;
        }
    }
    return $allOk;
}

function telegram_fetch_account_summary(mysqli $conn, int $accountId): array {
    $fallback = ['username' => 'ID#' . $accountId, 'vnd' => 0, 'tongnap' => 0, 'player_name' => ''];
    try {
        $stmt = $conn->prepare('SELECT a.username, a.vnd, a.tongnap, p.name AS player_name FROM account a LEFT JOIN player p ON p.account_id = a.id WHERE a.id = ? LIMIT 1');
        if (!$stmt) return $fallback;
        $stmt->bind_param('i', $accountId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: $fallback;
    } catch (Throwable $e) {
        error_log('Telegram account summary failed: ' . $e->getMessage());
        return $fallback;
    }
}

function telegram_method_label(string $method, ?string $providerId = null, bool $isApipay = false): string {
    if ($method === 'momo') return 'Ví MoMo';
    if ($providerId !== null && str_starts_with($providerId, 'APIPAY:')) return 'Ngân hàng (ApiPay tự động)';
    if ($isApipay) return 'Ngân hàng (ApiPay QR)';
    return 'Ngân hàng (Chuyển khoản)';
}

function telegram_now(): string {
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('d/m/Y H:i:s');
}

function telegram_notify_new_order(mysqli $conn, int $accountId, string $orderId, string $method, int $amount, bool $isApipay): void {
    if (!telegram_notify_pending_enabled()) return;
    try {
        $acc = telegram_fetch_account_summary($conn, $accountId);
        $playerLine = !empty($acc['player_name']) ? ' (NV: <b>' . payment_h($acc['player_name']) . '</b>)' : '';
        $lines = [
            '🧾 <b>ĐƠN NẠP MỚI CHỜ XỬ LÝ</b>',
            '• Tài khoản: <code>' . payment_h($acc['username']) . '</code>' . $playerLine,
            '• Số tiền: <b>' . number_format($amount, 0, ',', '.') . ' đ</b>',
            '• Kênh: ' . payment_h(telegram_method_label($method, null, $isApipay)),
            '• Mã đơn: <code>' . payment_h($orderId) . '</code>',
            '• Thời gian: <code>' . telegram_now() . '</code>',
        ];
        if ($method === 'bank' && !$isApipay) {
            $lines[] = '👉 Duyệt tại: <code>/admin/nap-tien.php</code>';
        }
        telegram_send_message(implode("\n", $lines));
    } catch (Throwable $e) {
        error_log('Telegram notify new order failed: ' . $e->getMessage());
    }
}

function telegram_notify_paid_order(mysqli $conn, int $accountId, string $orderId, string $method, int $amount, ?string $providerId): void {
    if (!telegram_enabled()) return;
    $acc = telegram_fetch_account_summary($conn, $accountId);
    $playerLine = !empty($acc['player_name']) ? ' (NV: <b>' . payment_h($acc['player_name']) . '</b>)' : '';
    $lines = [
        '✅ <b>NẠP TIỀN THÀNH CÔNG</b>',
        '• Tài khoản: <code>' . payment_h($acc['username']) . '</code>' . $playerLine,
        '• Cộng tiền: <b>+' . number_format($amount, 0, ',', '.') . ' đ</b>',
        '• Kênh: ' . payment_h(telegram_method_label($method, $providerId, false)),
        '• Mã đơn: <code>' . payment_h($orderId) . '</code>',
    ];
    if ($providerId !== null && $providerId !== '') {
        $lines[] = '• Mã GD: <code>' . payment_h($providerId) . '</code>';
    }
    $lines[] = '• Số dư mới: <b>' . number_format((int)$acc['vnd'], 0, ',', '.') . ' VND</b> | Tổng nạp: <b>' . number_format((int)$acc['tongnap'], 0, ',', '.') . ' VND</b>';
    $lines[] = '• Thời gian: <code>' . telegram_now() . '</code>';
    telegram_send_message(implode("\n", $lines));
}

function telegram_notify_rejected_order(mysqli $conn, int $accountId, string $orderId, string $method, int $amount, string $adminUser): void {
    if (!telegram_enabled()) return;
    try {
        $acc = telegram_fetch_account_summary($conn, $accountId);
        $lines = [
            '❌ <b>ĐƠN NẠP BỊ TỪ CHỐI</b>',
            '• Tài khoản: <code>' . payment_h($acc['username']) . '</code>',
            '• Số tiền: <b>' . number_format($amount, 0, ',', '.') . ' đ</b>',
            '• Kênh: ' . payment_h(telegram_method_label($method)),
            '• Mã đơn: <code>' . payment_h($orderId) . '</code>',
            '• Người xử lý: <code>' . payment_h($adminUser) . '</code>',
            '• Thời gian: <code>' . telegram_now() . '</code>',
        ];
        telegram_send_message(implode("\n", $lines));
    } catch (Throwable $e) {
        error_log('Telegram notify rejected order failed: ' . $e->getMessage());
    }
}
