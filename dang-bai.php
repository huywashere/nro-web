<?php
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/security_lib.php';

if (empty($_SESSION['id']) || empty($_SESSION['username'])) {
    header('Location: /dang-nhap.php');
    exit;
}

$accountId = (int)$_SESSION['id'];
$username = (string)$_SESSION['username'];

$auth = $conn->prepare('SELECT is_admin, ban FROM account WHERE id = ? AND username = ? LIMIT 1');
$auth->bind_param('is', $accountId, $username);
$auth->execute();
$account = $auth->get_result()->fetch_assoc();
$auth->close();

if (!$account) {
    unset($_SESSION['user'], $_SESSION['username'], $_SESSION['user_id'], $_SESSION['id'], $_SESSION['is_admin']);
    header('Location: /dang-nhap.php');
    exit;
}

$isAdmin = (int)$account['is_admin'] === 1;
$isBanned = (int)$account['ban'] === 1;
$csrfToken = security_csrf_token('user_forum_post_csrf');

$categories = [
    0 => 'Thảo luận',
    1 => 'Hỏi đáp',
    2 => 'Chia sẻ kinh nghiệm',
    3 => 'Báo lỗi & Góp ý',
];

$error = '';
$title = '';
$body = '';
$category = 0;
$pinned = false;
$maxBodyLen = $isAdmin ? 30000 : 10000;

if ($isBanned) {
    http_response_code(403);
    $error = 'Tài khoản của bạn đang bị khóa nên không thể đăng bài mới.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string)($_POST['title'] ?? ''));
    $body = trim((string)($_POST['body'] ?? ''));
    $category = isset($_POST['category']) ? (int)$_POST['category'] : 0;
    $pinned = $isAdmin && isset($_POST['pinned']);

    $userBucket = 'forum_post_u:' . hash('sha256', strtolower($username));
    $ipBucket = 'forum_post_ip:' . hash('sha256', security_client_ip());

    if (!security_verify_csrf('user_forum_post_csrf', $_POST['csrf'] ?? null)) {
        $error = 'Phiên không hợp lệ. Vui lòng tải lại trang.';
    } elseif (!array_key_exists($category, $categories)) {
        $error = 'Chuyên mục bài viết không hợp lệ.';
    } elseif (mb_strlen($title, 'UTF-8') < 3 || mb_strlen($title, 'UTF-8') > 75) {
        $error = 'Tiêu đề phải có từ 3 đến 75 ký tự.';
    } elseif (mb_strlen($body, 'UTF-8') < 10 || mb_strlen($body, 'UTF-8') > $maxBodyLen) {
        $error = 'Nội dung phải có từ 10 đến ' . number_format($maxBodyLen, 0, ',', '.') . ' ký tự.';
    } elseif (!$isAdmin && (security_rate_limit_blocked_seconds($conn, $userBucket) > 0 || security_rate_limit_blocked_seconds($conn, $ipBucket) > 0)) {
        $error = 'Bạn vừa đăng bài liên tiếp. Vui lòng chờ vài phút rồi thử lại.';
    } else {
        $pin = $pinned ? 1 : 0;
        $stmt = $conn->prepare('INSERT INTO posts (tieude, noidung, username, theloai, ghimbai) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('sssii', $title, $body, $username, $category, $pin);
        if ($stmt->execute()) {
            $postId = $stmt->insert_id;
            $stmt->close();
            if (!$isAdmin) {
                security_rate_limit_hit($conn, $userBucket, 3, 900, 900);
                security_rate_limit_hit($conn, $ipBucket, 6, 900, 900);
            }
            $_SESSION['user_forum_post_csrf'] = bin2hex(random_bytes(32));
            header('Location: /bai-viet.php?id=' . $postId, true, 303);
            exit;
        }
        $stmt->close();
        $error = 'Không thể lưu bài viết lúc này. Vui lòng thử lại.';
    }
}

function post_editor_h($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Viết bài diễn đàn - Chú Bé Rồng Online</title>
    <link rel="icon" href="/images/favicon-32x32.png">
    <link rel="stylesheet" href="/view/static/css/forum-modern.css?v=4">
    <style>
        .editor { max-width: 700px; margin: 26px auto; padding: 24px; background: #ffd1a2; border: 1px solid #e88322; border-radius: 6px; box-shadow: 0 2px 6px #81450039; }
        .editor h1 { margin: 0 0 8px; color: #743400; font-size: 22px; }
        .editor .sub { margin: 0 0 16px; font-size: 13px; color: #7a4218; }
        .editor label { display: block; font-weight: bold; margin: 15px 0 6px; color: #67320b; }
        .editor input[type=text], .editor select, .editor textarea { width: 100%; padding: 10px 12px; border: 1px solid #d68a4b; border-radius: 5px; font: inherit; background: #fff9f0; color: #3d1f0a; }
        .editor textarea { min-height: 240px; resize: vertical; line-height: 1.5; }
        .editor .pin-opt { display: flex; align-items: center; gap: 8px; font-weight: bold; margin-top: 14px; }
        .editor .pin-opt input { width: auto; }
        .editor button { border: 0; padding: 11px 22px; margin-top: 16px; border-radius: 5px; background: #ff4b53; color: #fff; font-weight: bold; font-size: 14px; cursor: pointer; }
        .editor button:hover { filter: brightness(.92); }
        .editor .error { padding: 10px 12px; border-radius: 5px; background: #ffe4e4; color: #a50000; border: 1px solid #efb4b4; margin-bottom: 12px; }
    </style>
<script defer src="/view/static/js/site-guard.js?v=1"></script></head>
<body>
<header class="topbar">
    <nav class="topbar-inner" aria-label="Điều hướng chính">
        <a class="brand" href="/"><img src="/images/logo-tet-2026.png" alt="Chú Bé Rồng Online"></a>
        <a href="/">TRANG CHỦ</a>
        <a href="/gioi-thieu.php">GIỚI THIỆU</a>
        <a class="selected" href="/forum.php">← QUAY LẠI DIỄN ĐÀN</a>
    </nav>
</header>
<div class="page">
    <main class="editor">
        <h1>Viết bài mới</h1>
        <p class="sub">Đăng bài chia sẻ, hỏi đáp hoặc thảo luận cùng cộng đồng Ngọc Rồng 2 (tài khoản: <b><?= post_editor_h($username) ?></b>).</p>
        <?php if ($error !== ''): ?><p class="error" role="alert"><?= post_editor_h($error) ?></p><?php endif; ?>
        <?php if (!$isBanned): ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= post_editor_h($csrfToken) ?>">
            <label for="category">Chuyên mục</label>
            <select id="category" name="category">
                <?php foreach ($categories as $catId => $catLabel): ?>
                <option value="<?= (int)$catId ?>" <?= $category === $catId ? 'selected' : '' ?>><?= post_editor_h($catLabel) ?></option>
                <?php endforeach; ?>
            </select>
            <label for="title">Tiêu đề (3–75 ký tự)</label>
            <input id="title" type="text" name="title" minlength="3" maxlength="75" value="<?= post_editor_h($title) ?>" placeholder="Nhập tiêu đề bài viết..." required>
            <label for="body">Nội dung</label>
            <textarea id="body" name="body" minlength="10" maxlength="<?= (int)$maxBodyLen ?>" placeholder="Viết nội dung bài đăng tại đây..." required><?= post_editor_h($body) ?></textarea>
            <?php if ($isAdmin): ?>
            <label class="pin-opt"><input type="checkbox" name="pinned" value="1" <?= $pinned ? 'checked' : '' ?>> Ghim bài viết lên đầu (Admin)</label>
            <?php endif; ?>
            <button type="submit">Đăng bài viết</button>
        </form>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
