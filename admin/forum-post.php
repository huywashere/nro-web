<?php
require_once __DIR__ . '/../settings.php';
if (empty($_SESSION['id']) || empty($_SESSION['username'])) {
    header('Location: /dang-nhap.php');
    exit;
}
$accountId = (int)$_SESSION['id'];
$username = (string)$_SESSION['username'];
$auth = $conn->prepare('SELECT is_admin FROM account WHERE id = ? AND username = ? LIMIT 1');
$auth->bind_param('is', $accountId, $username);
$auth->execute();
$isAdmin = (int)($auth->get_result()->fetch_assoc()['is_admin'] ?? 0) === 1;
$auth->close();
if (!$isAdmin) {
    http_response_code(403);
    exit('Không có quyền đăng bài.');
}
if (empty($_SESSION['forum_post_csrf'])) {
    $_SESSION['forum_post_csrf'] = bin2hex(random_bytes(32));
}
$error = '';
$title = '';
$body = '';
$pinned = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string)($_POST['title'] ?? ''));
    $body = trim((string)($_POST['body'] ?? ''));
    $pinned = isset($_POST['pinned']);
    if (!hash_equals($_SESSION['forum_post_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Phiên không hợp lệ. Vui lòng tải lại trang.';
    } elseif (mb_strlen($title, 'UTF-8') < 3 || mb_strlen($title, 'UTF-8') > 75) {
        $error = 'Tiêu đề phải có từ 3 đến 75 ký tự.';
    } elseif (mb_strlen($body, 'UTF-8') < 1 || mb_strlen($body, 'UTF-8') > 30000) {
        $error = 'Nội dung phải có từ 1 đến 30.000 ký tự.';
    } else {
        $pin = $pinned ? 1 : 0;
        $stmt = $conn->prepare('INSERT INTO posts (tieude, noidung, username, ghimbai) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('sssi', $title, $body, $username, $pin);
        if ($stmt->execute()) {
            $postId = $stmt->insert_id;
            $stmt->close();
            $_SESSION['forum_post_csrf'] = bin2hex(random_bytes(32));
            header('Location: /bai-viet.php?id=' . $postId);
            exit;
        }
        $stmt->close();
        $error = 'Không thể lưu bài viết. Vui lòng thử lại.';
    }
}
function forum_post_h($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Đăng bài diễn đàn</title><link rel="stylesheet" href="/view/static/css/forum-modern.css?v=4"><style>.editor{max-width:680px;margin:30px auto;padding:24px;background:#ffd1a2;border:1px solid #e88322;border-radius:6px}.editor label{display:block;font-weight:bold;margin:16px 0 6px}.editor input[type=text],.editor textarea{width:100%;padding:10px;border:1px solid #d68a4b;border-radius:4px;font:inherit}.editor textarea{min-height:260px;resize:vertical}.editor button{border:0;padding:11px 20px;border-radius:4px;background:#ff4b53;color:white;font-weight:bold}.error{color:#a50000}</style><script defer src="/view/static/js/site-guard.js?v=1"></script></head><body><header class="topbar"><nav class="topbar-inner"><a class="brand" href="/"><img src="/images/logo-tet-2026.png" alt="Chú Bé Rồng Online"></a><a href="/forum.php">← DIỄN ĐÀN</a></nav></header><div class="page"><main class="editor"><h1>Đăng bài</h1><?php if ($error): ?><p class="error" role="alert"><?= forum_post_h($error) ?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= forum_post_h($_SESSION['forum_post_csrf']) ?>"><label for="title">Tiêu đề</label><input id="title" type="text" name="title" maxlength="75" value="<?= forum_post_h($title) ?>" required><label for="body">Nội dung</label><textarea id="body" name="body" maxlength="30000" required><?= forum_post_h($body) ?></textarea><label><input type="checkbox" name="pinned" value="1" <?= $pinned ? 'checked' : '' ?>> Ghim bài viết</label><button type="submit">Đăng bài</button></form></main></div></body></html>
