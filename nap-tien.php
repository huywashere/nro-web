<?php
session_start();
require_once __DIR__ . '/payment_lib.php';
if (empty($_SESSION['id'])) { header('Location: /dang-nhap.php'); exit; }
$accountId = (int)$_SESSION['id'];
if (empty($_SESSION['deposit_csrf'])) $_SESSION['deposit_csrf'] = bin2hex(random_bytes(32));
$error = ''; $notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_INT);
    $method = (string)($_POST['method'] ?? '');
    if (!hash_equals($_SESSION['deposit_csrf'], (string)($_POST['csrf'] ?? ''))) $error = 'Phiên không hợp lệ. Tải lại trang.';
    elseif ($amount === false || $amount === null || $amount < 10000 || $amount > 1000000) $error = 'Số tiền phải từ 10.000 đến 1.000.000 đồng.';
    elseif (!in_array($method, ['momo', 'bank'], true)) $error = 'Phương thức không hợp lệ.';
    elseif ($method === 'bank' && (payment_config('APIPAY_ACCESS_KEY') !== '' || payment_config('APIPAY_SECRET_KEY') !== '' || payment_config('APIPAY_BANK_PUBLIC_ID') !== '') && !apipay_enabled()) $error = 'Cấu hình ApiPay chưa đầy đủ.';
    elseif ($method === 'bank' && !apipay_enabled() && (!payment_config('BANK_NAME') || !payment_config('BANK_ACCOUNT') || !payment_config('BANK_HOLDER'))) $error = 'Chuyển khoản chưa được cấu hình.';
    elseif ($method === 'momo' && !momo_enabled()) $error = 'MoMo chưa được cấu hình.';
    else {
        try {
            $orderId = 'NAP' . strtoupper(bin2hex(random_bytes(12)));
            $stmt = $conn->prepare('INSERT INTO deposit_orders (order_id, account_id, method, amount) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('sisi', $orderId, $accountId, $method, $amount); $stmt->execute(); $stmt->close();
            if ($method === 'bank') {
                $isApipay = apipay_enabled();
                if ($isApipay) {
                    try {
                        $payment = apipay_create_request($orderId, $amount);
                        $expiresAt = isset($payment['expiresAt']) ? strtotime((string)$payment['expiresAt']) : false;
                        if ($expiresAt === false || $expiresAt <= time()) throw new RuntimeException('ApiPay không cung cấp thời hạn QR hợp lệ.');
                        $stmt = $conn->prepare('INSERT INTO apipay_requests (order_id, public_id, bank_public_id, bank_code, account_number, pay_url, expires_at_unix) VALUES (?, ?, ?, ?, ?, ?, ?)');
                        $bankId = payment_config('APIPAY_BANK_PUBLIC_ID');
                        $stmt->bind_param('ssssssi', $orderId, $payment['publicId'], $bankId, $payment['bankCode'], $payment['accountNumber'], $payment['payUrl'], $expiresAt);
                        $stmt->execute(); $stmt->close();
                    } catch (Throwable $e) {
                        $stmt = $conn->prepare("UPDATE deposit_orders SET status='rejected' WHERE order_id=? AND status='pending'");
                        $stmt->bind_param('s', $orderId); $stmt->execute(); $stmt->close();
                        throw $e;
                    }
                }
                telegram_notify_new_order($conn, $accountId, $orderId, 'bank', $amount, $isApipay);
                header('Location: /nap-tien.php?order=' . urlencode($orderId)); exit;
            }
            $base = payment_base_url();
            $payload = [
                'partnerCode' => payment_config('MOMO_PARTNER_CODE'), 'requestType' => 'captureWallet',
                'ipnUrl' => $base . '/momo-ipn.php', 'redirectUrl' => $base . '/nap-tien.php?order=' . rawurlencode($orderId),
                'orderId' => $orderId, 'amount' => (string)$amount, 'orderInfo' => 'Nap tai khoan ' . $accountId,
                'requestId' => $orderId, 'extraData' => '', 'lang' => 'vi'
            ];
            $keys = ['accessKey' => payment_config('MOMO_ACCESS_KEY'), 'amount' => $payload['amount'], 'extraData' => '', 'ipnUrl' => $payload['ipnUrl'], 'orderId' => $orderId, 'orderInfo' => $payload['orderInfo'], 'partnerCode' => $payload['partnerCode'], 'redirectUrl' => $payload['redirectUrl'], 'requestId' => $orderId, 'requestType' => 'captureWallet'];
            $parts = []; foreach ($keys as $key => $value) $parts[] = $key . '=' . $value;
            $payload['signature'] = hash_hmac('sha256', implode('&', $parts), payment_config('MOMO_SECRET_KEY'));
            $endpoint = payment_config('MOMO_ENV') === 'production' ? 'https://payment.momo.vn/v2/gateway/api/create' : 'https://test-payment.momo.vn/v2/gateway/api/create';
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload), CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
            $response = curl_exec($ch); $http = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
            $result = json_decode((string)$response, true);
            if ($http !== 200 || !is_array($result) || (int)($result['resultCode'] ?? -1) !== 0 || !filter_var($result['payUrl'] ?? '', FILTER_VALIDATE_URL) || !str_starts_with($result['payUrl'], 'https://')) throw new RuntimeException('Không tạo được yêu cầu thanh toán MoMo.');
            telegram_notify_new_order($conn, $accountId, $orderId, 'momo', $amount, false);
            header('Location: ' . $result['payUrl']); exit;
        } catch (Throwable $e) { error_log('Deposit create error: ' . $e->getMessage()); $error = 'Không thể tạo đơn nạp. Vui lòng thử lại sau.'; }
    }
}
$order = null;
if (isset($_GET['order'])) {
    $id = (string)$_GET['order'];
    $stmt = $conn->prepare('SELECT d.order_id, d.method, d.amount, d.status, d.webhook_received_at, a.vnd, r.bank_code, r.account_number, r.pay_url, r.public_id, r.expires_at_unix FROM deposit_orders d JOIN account a ON a.id=d.account_id LEFT JOIN apipay_requests r ON r.order_id=d.order_id WHERE d.order_id=? AND d.account_id=?');
    $stmt->bind_param('si', $id, $accountId); $stmt->execute(); $order = $stmt->get_result()->fetch_assoc(); $stmt->close();
}
$qrUrl = null;
$qrExpiry = $order && !empty($order['expires_at_unix']) ? (int)$order['expires_at_unix'] : null;
$qrExpired = $qrExpiry !== null && $qrExpiry <= time();
if ($order && $order['method'] === 'bank' && $order['status'] === 'pending' && !$qrExpired && !empty($order['pay_url']) && preg_match('/\A[A-Za-z0-9_-]{1,100}\z/D', (string)($order['public_id'] ?? ''))) {
    $qrUrl = 'https://app.apipay.vn/v1/payment-requests/' . rawurlencode($order['public_id']) . '/qr-image';
}
$stmt = $conn->prepare('SELECT order_id, method, amount, status, created_at FROM deposit_orders WHERE account_id=? ORDER BY id DESC LIMIT 20');
$stmt->bind_param('i', $accountId); $stmt->execute(); $history = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Nạp Tiền - Chú Bé Rồng Online</title><link rel="icon" href="/favicon.ico"><link rel="stylesheet" href="/view/static/css/template.css?v=1.10"><link rel="stylesheet" href="/view/static/css/site-fixes.css?v=7"><style>
.deposit-content{background:#ffaf4c;padding:18px 16px 26px;color:#4b2817;min-height:400px}.deposit-card{max-width:520px;margin:6px auto 18px;padding:20px 22px;background:#fff9ee;border:2px solid #d47b27;border-radius:14px;box-shadow:0 6px 18px #9d490b24;overflow:hidden}.deposit-history{max-width:520px;margin:0 auto}.form-cover{margin:-20px -22px 16px;height:220px;background:#182b56;border-bottom:2px solid #d47b27;overflow:hidden}.form-cover img{display:block;width:100%;height:100%;object-fit:cover;object-position:center 30%}.deposit-content h1{font-size:24px;color:#c84d09;margin:0 0 10px;border-bottom:1px solid #d5883b;padding-bottom:8px;text-align:center}.deposit-content h2{font-size:19px;color:#743400;margin:18px 0 8px}.deposit-content p{line-height:1.5}.deposit-content label{display:block;margin:15px 0 6px;font-weight:bold}.deposit-content input,.deposit-content select{font:inherit;padding:10px;width:100%;box-sizing:border-box;border:1px solid #d7aa76;border-radius:5px;background:#fff}.deposit-content button{font:inherit;padding:11px 16px;width:100%;background:#f45108;color:white;border:0;border-radius:7px;margin-top:17px;cursor:pointer;font-weight:bold}.deposit-content button:hover{background:#d94b0d}.deposit-content .error{color:#a0180a;font-weight:bold}.deposit-content .notice{background:#fff3d5;padding:13px;border:1px solid #d5883b;border-radius:6px;line-height:1.7}.deposit-content .table-wrap{overflow-x:auto}.deposit-content table{width:100%;border-collapse:collapse;background:#ffbc67;border-radius:8px;overflow:hidden}.deposit-content td,.deposit-content th{padding:9px;border-bottom:1px solid #d5883b;text-align:left}.deposit-content small{color:#68432e}.deposit-content a{color:#873309}
.deposit-content .preset-amounts{display:grid;grid-template-columns:repeat(auto-fit,minmax(95px,1fr));gap:8px;margin-top:10px}.deposit-content .preset-amounts button{width:auto;margin:0;padding:8px;background:#fff8e9;color:#873309;border:1px solid #b56b2e}.deposit-content .preset-amounts button[aria-pressed="true"]{background:#d94b0d;color:#fff;border-color:#a6370a}
.deposit-content .payment-qr{text-align:center;margin:14px 0}.deposit-content .payment-qr img{display:block;width:240px;max-width:100%;height:auto;margin:8px auto;padding:8px;background:#fff;border:1px solid #d5883b;border-radius:6px}
@media(max-width:480px){.deposit-card{padding:18px 15px}.form-cover{margin:-18px -15px 14px;height:175px}}
</style><link rel="stylesheet" href="/view/static/css/site-background.css?v=1"></head><body><div class="body_body"><div class="div-12"><img height="12" src="/images/18-1.png" alt=""> Dành cho người chơi trên 18 tuổi. Chơi quá 180 phút mỗi ngày sẽ hại sức khỏe.</div><div class="left_top"></div><div class="bg_top"><div class="right_top"></div></div><div class="body-content"><div class="bg-content2"><h1 class="a"><a href="/index.php"><img height="90" src="/images/logo-tet-2026.png" alt="Chú Bé Rồng Online"></a></h1><div class="menu2"><table width="100%" cellspacing="4"><tr class="menu"><td><a href="/index.php">Trang Chủ</a></td><td><a href="/gioi-thieu.php">Giới Thiệu</a></td><td><a href="/forum.php">Diễn Đàn</a></td><td id="selected"><a href="/nap-tien.php">Nạp Tiền</a></td><td><a href="/dang-nhap.php">Đăng Nhập</a></td><td><a href="https://zalo.me/g/lvulhxmnkraqeiy8jd5p" target="_blank" rel="noopener">Box Zalo</a></td></tr></table></div><div class="bg_top_22"><img src="/images/banner_Summer.png" width="100%" alt="Chú Bé Rồng Online"></div><main class="deposit-content"><div class="deposit-card"><div class="form-cover"><img src="/images/goku-form-cover.gif" alt="Chú Bé Rồng Online"></div><h1>Nạp Tiền</h1><p>Số dư chỉ được cộng sau khi thanh toán được xác nhận. Mỗi đơn chuyển khoản cần đúng số tiền và nội dung.</p>
<?php if ($error): ?><p class="error"><?= payment_h($error) ?></p><?php endif; ?>
<?php if ($order): ?><div class="notice"><b>Đơn <?= payment_h($order['order_id']) ?></b> — <?= number_format($order['amount'], 0, ',', '.') ?> đ<br>Trạng thái: <?= payment_h($order['status']) ?>
<?php if ($order['method'] === 'bank' && $order['pay_url']): ?><br>Webhook ApiPay: <?= $order['webhook_received_at'] ? 'Đã nhận' : 'Chưa nhận' ?> — <a href="https://my.apipay.vn/webhooks" target="_blank" rel="noopener noreferrer">Quản lý Webhooks trên ApiPay</a> (dành cho quản trị)<?php if ($qrExpiry): ?><br>QR hết hạn lúc: <?= payment_h((new DateTimeImmutable('@' . $qrExpiry))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('d/m/Y H:i:s')) ?> (giờ Việt Nam)<?php if ($order['status'] === 'pending'): ?> — <span id="qr-countdown" data-expires-at="<?= $qrExpiry ?>"><?= $qrExpired ? 'Đã hết hạn' : 'Đang tính thời gian còn lại' ?></span><?php endif; ?><br><small>Thời hạn QR do ApiPay trả về khi tạo đơn; website không tự đặt thời hạn này.</small><?php endif; ?><?php endif; ?>
<?php if ($order['status'] === 'paid'): ?><br><strong>Đã cộng <?= number_format($order['amount'], 0, ',', '.') ?> đ. Số dư hiện tại: <?= number_format($order['vnd'], 0, ',', '.') ?> đ.</strong><?php endif; ?>
<?php if ($order['method'] === 'bank' && $order['status'] === 'pending'): ?>
<?php if ($order['pay_url']): ?><?php if ($qrExpired): ?><br><strong>Mã QR đã hết hạn. Vui lòng tạo đơn mới và không chuyển tiền theo mã này.</strong><?php else: ?><div id="qr-payment-details"><br>Ngân hàng: <?= payment_h($order['bank_code']) ?><br>Số tài khoản: <?= payment_h($order['account_number']) ?><br>Nội dung chuyển khoản: <b><?= payment_h($order['order_id']) ?></b><?php if ($qrUrl): ?><div class="payment-qr"><strong>Quét mã QR bằng ứng dụng ngân hàng</strong><img src="<?= payment_h($qrUrl) ?>" alt="Mã QR chuyển khoản cho đơn <?= payment_h($order['order_id']) ?>" referrerpolicy="no-referrer"></div><?php endif; ?><a href="<?= payment_h($order['pay_url']) ?>" target="_blank" rel="noopener">Mở trang thanh toán ApiPay</a><br><small>Đơn tự xác nhận khi ApiPay báo tiền vào hợp lệ.</small></div><?php endif; ?>
<?php else: ?><br>Ngân hàng: <?= payment_h(payment_config('BANK_NAME')) ?><br>Số tài khoản: <?= payment_h(payment_config('BANK_ACCOUNT')) ?><br>Chủ tài khoản: <?= payment_h(payment_config('BANK_HOLDER')) ?><br>Nội dung chuyển khoản: <b><?= payment_h($order['order_id']) ?></b><br><small>Đơn sẽ được duyệt sau khi quản trị viên đối chiếu sao kê.</small><?php endif; ?><?php endif; ?></div><?php endif; ?>
<?php if ($order && $order['status'] === 'pending'): ?><p id="payment-live-status" role="status" aria-live="polite">Đang chờ xác nhận thanh toán. Trang sẽ tự cập nhật khi đơn hoàn tất.</p><script>
(() => {
    const orderId = <?= json_encode($order['order_id'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const statusText = document.getElementById('payment-live-status');
    const countdown = document.getElementById('qr-countdown');
    function updateCountdown() {
        if (!countdown) return;
        const remaining = Number(countdown.dataset.expiresAt) - Math.floor(Date.now() / 1000);
        if (remaining <= 0) { countdown.textContent = 'Đã hết hạn'; document.getElementById('qr-payment-details')?.remove(); return; }
        const days = Math.floor(remaining / 86400);
        const hours = Math.floor((remaining % 86400) / 3600);
        const minutes = Math.floor((remaining % 3600) / 60);
        countdown.textContent = 'Còn ' + (days ? days + ' ngày ' : '') + hours + ' giờ ' + minutes + ' phút';
    }
    updateCountdown(); setInterval(updateCountdown, 30000);
    let stopped = false;
    async function checkPayment() {
        if (stopped) return;
        if (!document.hidden) {
            try {
                const response = await fetch('/deposit-status.php?order=' + encodeURIComponent(orderId), {cache: 'no-store', credentials: 'same-origin'});
                if (response.status === 401) { stopped = true; statusText.textContent = 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.'; return; }
                if (response.ok) {
                    const data = await response.json();
                    if (data.status === 'paid' || data.status === 'rejected') { stopped = true; location.reload(); return; }
                }
            } catch (_) { statusText.textContent = 'Đang chờ kết nối để kiểm tra thanh toán...'; }
        }
        setTimeout(checkPayment, 3000);
    }
    setTimeout(checkPayment, 3000);
})();
</script><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= payment_h($_SESSION['deposit_csrf']) ?>"><label for="amount">Số tiền (đồng)</label><input id="amount" name="amount" type="number" min="10000" max="1000000" step="1000" value="10000" required><div class="preset-amounts" role="group" aria-label="Chọn nhanh số tiền"><button type="button" data-amount="10000" aria-pressed="true">10.000đ</button><button type="button" data-amount="20000" aria-pressed="false">20.000đ</button><button type="button" data-amount="50000" aria-pressed="false">50.000đ</button><button type="button" data-amount="100000" aria-pressed="false">100.000đ</button><button type="button" data-amount="200000" aria-pressed="false">200.000đ</button><button type="button" data-amount="500000" aria-pressed="false">500.000đ</button><button type="button" data-amount="1000000" aria-pressed="false">1.000.000đ</button></div><label for="method">Phương thức</label><select id="method" name="method"><option value="bank">Chuyển khoản ngân hàng</option><?php if (momo_enabled()): ?><option value="momo">MoMo</option><?php endif; ?></select><button type="submit">Tạo đơn nạp</button></form>
<script>
const amountInput = document.getElementById('amount');
const presetButtons = document.querySelectorAll('.preset-amounts button');
function syncPresetAmount() {
    presetButtons.forEach(button => button.setAttribute('aria-pressed', button.dataset.amount === amountInput.value ? 'true' : 'false'));
}
presetButtons.forEach(button => button.addEventListener('click', () => {
    amountInput.value = button.dataset.amount;
    syncPresetAmount();
}));
amountInput.addEventListener('input', syncPresetAmount);
</script>
</div><div class="deposit-history"><h2>Đơn gần đây</h2><div class="table-wrap"><table><tr><th>Mã đơn</th><th>Phương thức</th><th>Số tiền</th><th>Trạng thái</th></tr><?php foreach ($history as $item): ?><tr><td><a href="?order=<?= rawurlencode($item['order_id']) ?>"><?= payment_h($item['order_id']) ?></a></td><td><?= payment_h($item['method']) ?></td><td><?= number_format($item['amount'], 0, ',', '.') ?> đ</td><td><?= payment_h($item['status']) ?></td></tr><?php endforeach; ?></table></div></div></main></div></div></div></body></html>

