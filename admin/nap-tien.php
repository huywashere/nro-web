<?php
session_start();
require_once __DIR__ . '/../payment_lib.php';
if (empty($_SESSION['id'])) { http_response_code(403); exit('Không có quyền'); }
$adminId = (int)$_SESSION['id'];
$stmt = $conn->prepare('SELECT is_admin FROM account WHERE id=?');
$stmt->bind_param('i', $adminId); $stmt->execute(); $admin = $stmt->get_result()->fetch_assoc(); $stmt->close();
if (!$admin || (int)$admin['is_admin'] !== 1) { http_response_code(403); exit('Không có quyền'); }
if (empty($_SESSION['admin_deposit_csrf'])) $_SESSION['admin_deposit_csrf'] = bin2hex(random_bytes(32));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['admin_deposit_csrf'], (string)($_POST['csrf'] ?? ''))) $error = 'Phiên không hợp lệ.';
    else {
        $orderId = (string)($_POST['order_id'] ?? ''); $action = (string)($_POST['action'] ?? '');
        $stmt = $conn->prepare("SELECT method, status FROM deposit_orders WHERE order_id=?");
        $stmt->bind_param('s', $orderId); $stmt->execute(); $order = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if (!$order || $order['method'] !== 'bank' || $order['status'] !== 'pending') $error = 'Đơn không còn chờ duyệt.';
        elseif ($action === 'approve') {
            try { payment_credit($conn, $orderId, null); } catch (Throwable $e) { error_log('Bank deposit approval error: ' . $e->getMessage()); $error = 'Không thể duyệt đơn.'; }
        } elseif ($action === 'reject') {
            $stmt = $conn->prepare("UPDATE deposit_orders SET status='rejected' WHERE order_id=? AND method='bank' AND status='pending'");
            $stmt->bind_param('s', $orderId); $stmt->execute(); $stmt->close();
        }
        if (!$error) { header('Location: /admin/nap-tien.php'); exit; }
    }
}
$orders = $conn->query("SELECT d.order_id,d.amount,d.created_at,a.username FROM deposit_orders d JOIN account a ON a.id=d.account_id WHERE d.method='bank' AND d.status='pending' ORDER BY d.id DESC LIMIT 100")->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Duyệt nạp tiền</title><style>body{font:16px Arial;padding:20px}main{max-width:1000px;margin:auto}table{width:100%;border-collapse:collapse}td,th{padding:10px;border-bottom:1px solid #ddd;text-align:left}form{display:inline}button{padding:8px;cursor:pointer}</style></head><body><main><a href="/admin/panel.php">← Quản trị</a><h1>Đơn chuyển khoản chờ duyệt</h1><p>Chỉ duyệt sau khi đã đối chiếu mã đơn và số tiền trên sao kê ngân hàng.</p><?php if ($error): ?><p><?= payment_h($error) ?></p><?php endif; ?><table><tr><th>Mã đơn</th><th>Tài khoản</th><th>Số tiền</th><th>Thời gian</th><th>Xử lý</th></tr><?php foreach ($orders as $item): ?><tr><td><?= payment_h($item['order_id']) ?></td><td><?= payment_h($item['username']) ?></td><td><?= number_format($item['amount'], 0, ',', '.') ?> đ</td><td><?= payment_h($item['created_at']) ?></td><td><?php foreach (['approve'=>'Duyệt','reject'=>'Từ chối'] as $action=>$label): ?><form method="post"><input type="hidden" name="csrf" value="<?= payment_h($_SESSION['admin_deposit_csrf']) ?>"><input type="hidden" name="order_id" value="<?= payment_h($item['order_id']) ?>"><input type="hidden" name="action" value="<?= $action ?>"><button type="submit"><?= $label ?></button></form> <?php endforeach; ?></td></tr><?php endforeach; ?></table></main></body></html>
