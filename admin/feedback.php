<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../security_lib.php';

security_require_admin($conn, false, '/dang-nhap.php', '/forum.php');
$csrfToken = security_csrf_token('admin_feedback_csrf');

$conn->query(
    'CREATE TABLE IF NOT EXISTS feedback_reports ('
    . 'id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,'
    . 'ticket_code VARCHAR(24) NOT NULL UNIQUE,'
    . 'account_id INT NULL,'
    . 'username VARCHAR(60) NOT NULL DEFAULT "",'
    . 'kind VARCHAR(16) NOT NULL,'
    . 'platform VARCHAR(24) NOT NULL DEFAULT "Khác",'
    . 'title VARCHAR(120) NOT NULL,'
    . 'content TEXT NOT NULL,'
    . 'ip_address VARCHAR(45) NOT NULL DEFAULT "",'
    . 'status VARCHAR(16) NOT NULL DEFAULT "new",'
    . 'created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,'
    . 'KEY idx_feedback_status_created (status, created_at)'
    . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

$notice = '';
$error = '';
$allowedStatuses = ['new' => 'Mới', 'reviewed' => 'Đã xem', 'resolved' => 'Đã xử lý'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!security_verify_csrf('admin_feedback_csrf', $_POST['csrf'] ?? null)) {
        $error = 'Phiên không hợp lệ. Vui lòng tải lại trang.';
    } else {
        $action = (string)($_POST['action'] ?? '');
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0 && $action === 'status') {
            $newStatus = (string)($_POST['status'] ?? '');
            if (array_key_exists($newStatus, $allowedStatuses)) {
                $stmt = $conn->prepare('UPDATE feedback_reports SET status = ? WHERE id = ? LIMIT 1');
                $stmt->bind_param('si', $newStatus, $id);
                $stmt->execute();
                $stmt->close();
                $notice = 'Đã cập nhật trạng thái phiếu #' . $id . '.';
            }
        } elseif ($id > 0 && $action === 'delete') {
            $stmt = $conn->prepare('DELETE FROM feedback_reports WHERE id = ? LIMIT 1');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $notice = 'Đã xóa phiếu #' . $id . '.';
        }
    }
}

$filter = (string)($_GET['status'] ?? 'all');
if ($filter !== 'all' && !array_key_exists($filter, $allowedStatuses)) {
    $filter = 'all';
}

if ($filter === 'all') {
    $rows = $conn->query("SELECT id, ticket_code, username, kind, platform, title, content, ip_address, status, created_at FROM feedback_reports ORDER BY FIELD(status, 'new', 'reviewed', 'resolved'), id DESC LIMIT 200")->fetch_all(MYSQLI_ASSOC);
} else {
    $stmt = $conn->prepare('SELECT id, ticket_code, username, kind, platform, title, content, ip_address, status, created_at FROM feedback_reports WHERE status = ? ORDER BY id DESC LIMIT 200');
    $stmt->bind_param('s', $filter);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

function fb_h($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Quản lý Báo lỗi &amp; Góp ý</title>
    <style>
        body { font: 15px/1.5 'Segoe UI', Arial, sans-serif; margin: 0; padding: 20px; background: #f1f5f9; color: #1e293b; }
        main { max-width: 1150px; margin: auto; background: #fff; padding: 22px; border-radius: 14px; box-shadow: 0 6px 20px rgba(15, 23, 42, 0.08); }
        h1 { margin: 8px 0 12px; color: #0f172a; }
        .filters { display: flex; gap: 8px; flex-wrap: wrap; margin: 14px 0 18px; }
        .filters a { padding: 7px 14px; border-radius: 8px; text-decoration: none; background: #e2e8f0; color: #334155; font-weight: 600; font-size: 13px; }
        .filters a.active { background: #2563eb; color: #fff; }
        .msg { padding: 10px 14px; border-radius: 8px; margin-bottom: 14px; font-weight: 600; }
        .ok { background: #dcfce7; color: #166534; }
        .err { background: #fee2e2; color: #991b1b; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px; border-bottom: 1px solid #e2e8f0; text-align: left; vertical-align: top; }
        th { background: #1e3a8a; color: #fff; white-space: nowrap; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 12px; font-weight: 700; }
        .b-bug { background: #fee2e2; color: #991b1b; }
        .b-fb { background: #dbeafe; color: #1e40af; }
        .s-new { background: #fef3c7; color: #92400e; }
        .s-reviewed { background: #e0f2fe; color: #075985; }
        .s-resolved { background: #dcfce7; color: #166534; }
        .actions form { display: inline-block; margin: 2px; }
        .actions button { border: 0; padding: 5px 9px; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: 600; background: #e2e8f0; color: #0f172a; }
        .actions button.del { background: #ef4444; color: #fff; }
        .actions button.done { background: #16a34a; color: #fff; }
    </style>
<script defer src="/view/static/js/site-guard.js?v=1"></script></head>
<body>
<main>
    <a href="/admin/panel.php" style="color:#2563eb;font-weight:700;text-decoration:none;">← Quay lại Quản trị</a>
    <h1>Danh sách Báo lỗi &amp; Góp ý</h1>
    <?php if ($notice !== ''): ?><div class="msg ok"><?= fb_h($notice) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="msg err"><?= fb_h($error) ?></div><?php endif; ?>
    <div class="filters">
        <a href="?status=all" class="<?= $filter === 'all' ? 'active' : '' ?>">Tất cả</a>
        <a href="?status=new" class="<?= $filter === 'new' ? 'active' : '' ?>">Mới</a>
        <a href="?status=reviewed" class="<?= $filter === 'reviewed' ? 'active' : '' ?>">Đã xem</a>
        <a href="?status=resolved" class="<?= $filter === 'resolved' ? 'active' : '' ?>">Đã xử lý</a>
    </div>
    <div class="table-wrap">
        <table>
            <tr>
                <th>Mã phiếu</th>
                <th>Loại</th>
                <th>Nền tảng</th>
                <th>Người gửi</th>
                <th>Nội dung</th>
                <th>Trạng thái</th>
                <th>Thời gian</th>
                <th>Xử lý</th>
            </tr>
            <?php if (!$rows): ?>
            <tr><td colspan="8" style="text-align:center;padding:24px;color:#64748b;">Chưa có báo lỗi hoặc góp ý nào.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
            <tr>
                <td><code><?= fb_h($r['ticket_code']) ?></code></td>
                <td><span class="badge <?= $r['kind'] === 'bug' ? 'b-bug' : 'b-fb' ?>"><?= $r['kind'] === 'bug' ? '🐛 Báo lỗi' : '💡 Góp ý' ?></span></td>
                <td><?= fb_h($r['platform']) ?></td>
                <td><b><?= fb_h($r['username']) ?></b><br><small style="color:#64748b;"><?= fb_h($r['ip_address']) ?></small></td>
                <td style="max-width:360px;"><b><?= fb_h($r['title']) ?></b><br><span style="white-space:pre-wrap;color:#334155;"><?= fb_h($r['content']) ?></span></td>
                <td><span class="badge s-<?= fb_h($r['status']) ?>"><?= fb_h($allowedStatuses[$r['status']] ?? $r['status']) ?></span></td>
                <td><small><?= fb_h($r['created_at']) ?></small></td>
                <td class="actions">
                    <?php foreach (['reviewed' => 'Đã xem', 'resolved' => 'Xong'] as $stKey => $stLabel): ?>
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= fb_h($csrfToken) ?>">
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <input type="hidden" name="status" value="<?= fb_h($stKey) ?>">
                        <button type="submit" class="<?= $stKey === 'resolved' ? 'done' : '' ?>"><?= fb_h($stLabel) ?></button>
                    </form>
                    <?php endforeach; ?>
                    <form method="post" onsubmit="return confirm('Xóa phiếu này?')">
                        <input type="hidden" name="csrf" value="<?= fb_h($csrfToken) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                        <button type="submit" class="del">Xóa</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</main>
</body>
</html>
