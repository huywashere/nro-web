<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/payment_lib.php';
require_once __DIR__ . '/security_lib.php';

function feedback_ensure_table(mysqli $conn): void {
    static $ensured = false;
    if ($ensured) {
        return;
    }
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
    $ensured = true;
}

function feedback_wants_json(): bool {
    $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
    $xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    return str_contains($accept, 'application/json') || $xhr === 'fetch' || $xhr === 'xmlhttprequest';
}

function feedback_respond_json(array $payload, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

$feedbackCsrf = security_csrf_token('feedback_csrf');
$loggedAccountId = isset($_SESSION['id']) ? (int)$_SESSION['id'] : null;
$loggedUsername = trim((string)($_SESSION['username'] ?? ''));

$allowedKinds = ['bug' => 'Báo lỗi', 'feedback' => 'Góp ý'];
$allowedPlatforms = ['Windows', 'Android', 'iOS', 'Website', 'Khác'];

$error = '';
$ticket = trim((string)($_SESSION['feedback_flash_ticket'] ?? ''));
$flashKind = (string)($_SESSION['feedback_flash_kind'] ?? '');
unset($_SESSION['feedback_flash_ticket'], $_SESSION['feedback_flash_kind']);

$kind = 'bug';
$platform = 'Windows';
$contact = $loggedUsername;
$title = '';
$content = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $wantsJson = feedback_wants_json();
    $rawBody = str_contains(strtolower((string)($_SERVER['CONTENT_TYPE'] ?? '')), 'application/json')
        ? json_decode((string)file_get_contents('php://input'), true)
        : $_POST;
    if (!is_array($rawBody)) {
        $rawBody = [];
    }

    $csrf = (string)($rawBody['csrf'] ?? '');
    $kind = (string)($rawBody['kind'] ?? 'bug');
    $platform = (string)($rawBody['platform'] ?? 'Khác');
    $contact = trim((string)($rawBody['contact'] ?? $loggedUsername));
    $title = trim((string)($rawBody['title'] ?? ''));
    $content = trim((string)($rawBody['content'] ?? ''));

    $ipBucket = 'feedback_ip:' . hash('sha256', security_client_ip());

    if (!security_verify_csrf('feedback_csrf', $csrf)) {
        $error = 'Phiên gửi phản hồi không hợp lệ. Vui lòng tải lại trang.';
    } elseif (!array_key_exists($kind, $allowedKinds)) {
        $error = 'Vui lòng chọn đúng loại phản hồi (Báo lỗi hoặc Góp ý).';
    } elseif (!in_array($platform, $allowedPlatforms, true)) {
        $error = 'Nền tảng không hợp lệ.';
    } elseif (mb_strlen($contact, 'UTF-8') > 50) {
        $error = 'Tên tài khoản / liên hệ tối đa 50 ký tự.';
    } elseif (mb_strlen($title, 'UTF-8') < 5 || mb_strlen($title, 'UTF-8') > 100) {
        $error = 'Tiêu đề cần từ 5 đến 100 ký tự.';
    } elseif (mb_strlen($content, 'UTF-8') < 10 || mb_strlen($content, 'UTF-8') > 2000) {
        $error = 'Nội dung chi tiết cần từ 10 đến 2.000 ký tự.';
    } elseif (security_rate_limit_blocked_seconds($conn, $ipBucket) > 0) {
        $error = 'Bạn đã gửi quá nhiều phản hồi liên tiếp. Vui lòng chờ ít phút trước khi gửi tiếp.';
    } else {
        try {
            feedback_ensure_table($conn);
            $ticketCode = 'FB-' . strtoupper(bin2hex(random_bytes(4)));
            $senderName = $contact !== '' ? $contact : ($loggedUsername !== '' ? $loggedUsername : 'Khách');
            $ip = security_client_ip();

            $stmt = $conn->prepare(
                'INSERT INTO feedback_reports (ticket_code, account_id, username, kind, platform, title, content, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('sissssss', $ticketCode, $loggedAccountId, $senderName, $kind, $platform, $title, $content, $ip);
            $stmt->execute();
            $stmt->close();

            security_rate_limit_hit($conn, $ipBucket, 5, 600, 600);

            if (telegram_enabled()) {
                $emoji = $kind === 'bug' ? '🐛 <b>BÁO LỖI MỚI</b>' : '💡 <b>GÓP Ý MỚI</b>';
                $snippet = mb_strlen($content, 'UTF-8') > 600
                    ? mb_substr($content, 0, 600, 'UTF-8') . '...'
                    : $content;
                $tgMsg = $emoji . "\n"
                    . '• Mã phiếu: <code>' . payment_h($ticketCode) . "</code>\n"
                    . '• Nền tảng: <code>' . payment_h($platform) . "</code>\n"
                    . '• Người gửi: <code>' . payment_h($senderName) . "</code>\n"
                    . '• Tiêu đề: <b>' . payment_h($title) . "</b>\n"
                    . '• Nội dung: ' . payment_h($snippet) . "\n"
                    . '• Thời gian: <code>' . payment_h(telegram_now()) . "</code>\n"
                    . '👉 Xem tại: <code>/admin/feedback.php</code>';
                telegram_send_message($tgMsg);
            }

            if ($wantsJson) {
                feedback_respond_json([
                    'status' => 'success',
                    'ticket' => $ticketCode,
                    'message' => "Đã tiếp nhận {$allowedKinds[$kind]} thành công! Mã phiếu: {$ticketCode}.",
                ]);
            }
            $_SESSION['feedback_flash_ticket'] = $ticketCode;
            $_SESSION['feedback_flash_kind'] = $allowedKinds[$kind];
            header('Location: /bao-loi-gop-y.php', true, 303);
            exit;
        } catch (Throwable $e) {
            error_log('Feedback submit failed: ' . $e->getMessage());
            $error = 'Không thể lưu phản hồi lúc này. Vui lòng thử lại sau.';
        }
    }

    if ($wantsJson) {
        feedback_respond_json(['status' => 'error', 'message' => $error], 400);
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Báo Lỗi &amp; Góp Ý - Chú Bé Rồng Online</title>
    <link rel="icon" href="/favicon.ico?v=3" type="image/x-icon">
    <link rel="stylesheet" href="/view/static/css/template.css?v=1.10">
    <link rel="stylesheet" href="/view/static/css/site-fixes.css?v=9">
    <style>
        .fb-wrap { background: #ffaf4c; padding: 18px 16px 28px; color: #4b2817; min-height: 420px; }
        .fb-tabs { display: flex; max-width: 608px; margin: 0 auto 12px; border-bottom: 2px solid #a54c14; gap: 4px; }
        .fb-tabs a { display: inline-block; padding: 10px 15px; color: #66320f; text-decoration: none; font-weight: bold; border-radius: 7px 7px 0 0; }
        .fb-tabs a.active { background: #fff9ee; color: #b74108; }
        .fb-card { max-width: 560px; margin: 10px auto; padding: 20px 22px; background: #fff9ee; border: 2px solid #d47b27; border-radius: 14px; box-shadow: 0 6px 18px #9d490b24; }
        .fb-card h1 { margin: 0 0 8px; color: #c84d09; font-size: 22px; text-align: center; }
        .fb-card .intro { margin: 0 0 16px; text-align: center; font-size: 13px; color: #6a442c; line-height: 1.5; }
        .fb-card label { display: block; font-weight: bold; margin: 12px 0 6px; font-size: 13px; }
        .fb-card input, .fb-card select, .fb-card textarea { box-sizing: border-box; width: 100%; padding: 9px 11px; border: 1px solid #d7aa76; border-radius: 6px; font: inherit; background: #fff; color: #3d210f; }
        .fb-card textarea { min-height: 120px; resize: vertical; }
        .fb-kinds { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 6px; }
        .fb-kind-opt { display: flex; align-items: center; justify-content: center; gap: 6px; padding: 9px; border: 1px solid #d7aa76; border-radius: 8px; background: #fff4df; cursor: pointer; font-weight: bold; }
        .fb-kind-opt input { width: auto; margin: 0; }
        .fb-btn { width: 100%; margin-top: 16px; padding: 11px; border: 0; border-radius: 8px; background: #f45108; color: #fff; font: bold 15px Arial, sans-serif; cursor: pointer; }
        .fb-btn:hover { background: #d64400; }
        .fb-alert { padding: 11px 13px; border-radius: 8px; margin-bottom: 14px; font-size: 13px; line-height: 1.5; }
        .fb-alert.err { background: #ffe4e4; color: #9c1f1f; border: 1px solid #efb4b4; }
        .fb-alert.ok { background: #e4f8e7; color: #195d2b; border: 1px solid #a8dfB0; }
        @media (max-width: 480px) { .fb-card { padding: 16px 14px; } }
    </style>
<script defer src="/view/static/js/site-guard.js?v=1"></script></head>
<body>
<div class="body_body">
    <div class="div-12"><img height="12" src="/images/18-1.png" alt=""> Dành cho người chơi trên 18 tuổi. Chơi quá 180 phút mỗi ngày sẽ hại sức khỏe.</div>
    <div class="left_top"></div><div class="bg_top"><div class="right_top"></div></div>
    <div class="body-content"><div class="bg-content2">
        <h1 class="a"><a href="/"><img height="90" src="/images/logo-tet-2026.png" alt="Chú Bé Rồng Online"></a></h1>
        <div class="menu2">
            <table width="100%" cellspacing="4"><tr class="menu">
                <td><a href="/index.php">Trang Chủ</a></td>
                <td><a href="/gioi-thieu.php">Giới Thiệu</a></td>
                <td><a href="/forum.php">Diễn Đàn</a></td>
                <td><a href="/nap-tien.php">Nạp Tiền</a></td>
                <td><a href="/dang-nhap.php">Đăng Nhập</a></td>
                <td><a href="https://zalo.me/g/lvulhxmnkraqeiy8jd5p" target="_blank" rel="noopener">Box Zalo</a></td>
            </tr></table>
        </div>
        <main class="fb-wrap">
            <nav class="fb-tabs" aria-label="Tab diễn đàn"><a href="/forum.php">Diễn đàn</a><a class="active" href="/bao-loi-gop-y.php" aria-current="page">Báo lỗi &amp; Góp ý</a></nav>
            <div class="fb-card">
                <h1>Báo Lỗi &amp; Góp Ý</h1>
                <p class="intro">Gửi lỗi game/web hoặc đề xuất tính năng trực tiếp cho đội ngũ quản trị.</p>
                <?php if ($error !== ''): ?><div class="fb-alert err" role="alert"><?= payment_h($error) ?></div><?php endif; ?>
                <?php if ($ticket !== ''): ?><div class="fb-alert ok" role="status">Đã gửi <?= payment_h($flashKind ?: 'phản hồi') ?> thành công! Mã phiếu: <b><?= payment_h($ticket) ?></b>. Cảm ơn bạn đã đóng góp cho máy chủ.</div><?php endif; ?>
                <form method="post" action="/bao-loi-gop-y.php">
                    <input type="hidden" name="csrf" value="<?= payment_h($feedbackCsrf) ?>">
                    <label>Loại phản hồi</label>
                    <div class="fb-kinds">
                        <label class="fb-kind-opt"><input type="radio" name="kind" value="bug" <?= $kind === 'bug' ? 'checked' : '' ?>> 🐛 Báo lỗi</label>
                        <label class="fb-kind-opt"><input type="radio" name="kind" value="feedback" <?= $kind === 'feedback' ? 'checked' : '' ?>> 💡 Góp ý</label>
                    </div>
                    <label for="fbPlatform">Nền tảng</label>
                    <select id="fbPlatform" name="platform">
                        <?php foreach ($allowedPlatforms as $p): ?>
                        <option value="<?= payment_h($p) ?>" <?= $platform === $p ? 'selected' : '' ?>><?= payment_h($p) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label for="fbContact">Tên tài khoản / nhân vật (không bắt buộc)</label>
                    <input id="fbContact" name="contact" type="text" maxlength="50" value="<?= payment_h($contact) ?>" placeholder="VD: tên tài khoản hoặc nhân vật để admin hỗ trợ">
                    <label for="fbTitle">Tiêu đề ngắn</label>
                    <input id="fbTitle" name="title" type="text" minlength="5" maxlength="100" value="<?= payment_h($title) ?>" placeholder="VD: Lỗi kẹt map / Góp ý sự kiện mới" required>
                    <label for="fbContent">Mô tả chi tiết</label>
                    <textarea id="fbContent" name="content" minlength="10" maxlength="2000" placeholder="Mô tả rõ lỗi gặp phải (map, NPC, thao tác...) hoặc nội dung góp ý của bạn..." required><?= payment_h($content) ?></textarea>
                    <button class="fb-btn" type="submit">Gửi Báo Lỗi / Góp Ý</button>
                </form>
                <p style="text-align:center;margin:14px 0 0;font-size:13px;"><a href="/forum.php" style="color:#9b430d;font-weight:bold;">← Quay lại diễn đàn</a> &bull; <a href="/" style="color:#9b430d;font-weight:bold;">Trang chủ</a></p>
            </div>
        </main>
    </div></div>
</div>
<script src="/view/static/js/side-network.js?v=2" defer></script>
</body>
</html>
