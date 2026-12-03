<?php
session_start();
require_once __DIR__ . '/../payment_lib.php';
if (empty($_SESSION['id'])) { http_response_code(403); exit('Không có quyền'); }
$adminId = (int)$_SESSION['id'];
$stmt = $conn->prepare('SELECT username, is_admin FROM account WHERE id=?');
$stmt->bind_param('i', $adminId); $stmt->execute(); $admin = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$admin || (int)$admin['is_admin'] !== 1) { http_response_code(403); exit('Không có quyền'); }
if (empty($_SESSION['admin_deposit_csrf'])) $_SESSION['admin_deposit_csrf'] = bin2hex(random_bytes(32));
$error = '';
$notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['admin_deposit_csrf'], (string)($_POST['csrf'] ?? ''))) $error = 'Phiên không hợp lệ.';
    else {
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'test_telegram') {
            if (!telegram_enabled()) {
                $error = 'Chưa cấu hình TELEGRAM_BOT_TOKEN và TELEGRAM_CHAT_ID trên máy chủ.';
            } else {
                $ok = telegram_send_message(
                    "🔔 <b>KIỂM TRA KẾT NỐI TELEGRAM</b>\n"
                    . "• Hệ thống: <code>nro2.online</code>\n"
                    . "• Admin thực hiện: <code>" . payment_h((string)$admin['username']) . "</code>\n"
                    . "• Thời gian: <code>" . telegram_now() . "</code>"
                );
                if ($ok) $notice = 'Đã gửi thử thông báo tới Telegram thành công!';
                else $error = 'Gửi thử Telegram thất bại. Vui lòng kiểm tra Bot Token / Chat ID / log Apache.';
            }
        } else {
            $orderId = (string)($_POST['order_id'] ?? '');
            $stmt = $conn->prepare("SELECT account_id, amount, method, status FROM deposit_orders WHERE order_id=?");
            $stmt->bind_param('s', $orderId); $stmt->execute(); $order = $stmt->get_result()->fetch_assoc(); $stmt->close();
            if (!$order || $order['method'] !== 'bank' || $order['status'] !== 'pending') $error = 'Đơn không còn chờ duyệt.';
            elseif ($action === 'approve') {
                try { payment_credit($conn, $orderId, null); } catch (Throwable $e) { error_log('Bank deposit approval error: ' . $e->getMessage()); $error = 'Không thể duyệt đơn.'; }
            } elseif ($action === 'reject') {
                $stmt = $conn->prepare("UPDATE deposit_orders SET status='rejected' WHERE order_id=? AND method='bank' AND status='pending'");
                $stmt->bind_param('s', $orderId); $stmt->execute();
                $rejected = $stmt->affected_rows === 1;
                $stmt->close();
                if ($rejected) {
                    telegram_notify_rejected_order($conn, (int)$order['account_id'], $orderId, (string)$order['method'], (int)$order['amount'], (string)$admin['username']);
                }
            }
            if (!$error && $action !== 'test_telegram') { header('Location: /admin/nap-tien.php'); exit; }
        }
    }
}
$orders = $conn->query("SELECT d.order_id,d.amount,d.created_at,a.username FROM deposit_orders d JOIN account a ON a.id=d.account_id WHERE d.method='bank' AND d.status='pending' ORDER BY d.id DESC LIMIT 100")->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Duyệt nạp tiền</title><style>body{font:16px Arial;padding:20px}main{max-width:1000px;margin:auto}table{width:100%;border-collapse:collapse}td,th{padding:10px;border-bottom:1px solid #ddd;text-align:left}form{display:inline}button{padding:8px;cursor:pointer}.tg-box{background:#f5f7fb;border:1px solid #d7e0ef;border-radius:8px;padding:12px;margin:14px 0;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.ok{color:#15803d;font-weight:bold}.err{color:#b91c1c;font-weight:bold}</style><script defer src="/view/static/js/site-guard.js?v=1"></script></head><body><main><a href="/admin/panel.php">← Quản trị</a><h1>Đơn chuyển khoản chờ duyệt</h1><p>Chỉ duyệt sau khi đã đối chiếu mã đơn và số tiền trên sao kê ngân hàng.</p><div class="tg-box"><div><b>Thông báo Telegram:</b> <?= telegram_enabled() ? '<span class="ok">Đã cấu hình</span>' : '<span class="err">Chưa cấu hình TELEGRAM_BOT_TOKEN / TELEGRAM_CHAT_ID</span>' ?></div><form method="post"><input type="hidden" name="csrf" value="<?= payment_h($_SESSION['admin_deposit_csrf']) ?>"><input type="hidden" name="action" value="test_telegram"><button type="submit">Gửi thử Telegram</button></form></div><?php if ($notice): ?><p class="ok"><?= payment_h($notice) ?></p><?php endif; ?><?php if ($error): ?><p class="err"><?= payment_h($error) ?></p><?php endif; ?><table><tr><th>Mã đơn</th><th>Tài khoản</th><th>Số tiền</th><th>Thời gian</th><th>Xử lý</th></tr><?php foreach ($orders as $item): ?><tr><td><?= payment_h($item['order_id']) ?></td><td><?= payment_h($item['username']) ?></td><td><?= number_format($item['amount'], 0, ',', '.') ?> đ</td><td><?= payment_h($item['created_at']) ?></td><td><?php foreach (['approve'=>'Duyệt','reject'=>'Từ chối'] as $action=>$label): ?><form method="post"><input type="hidden" name="csrf" value="<?= payment_h($_SESSION['admin_deposit_csrf']) ?>"><input type="hidden" name="order_id" value="<?= payment_h($item['order_id']) ?>"><input type="hidden" name="action" value="<?= $action ?>"><button type="submit"><?= $label ?></button></form> <?php endforeach; ?></td></tr><?php endforeach; ?></table></main></body></html>
