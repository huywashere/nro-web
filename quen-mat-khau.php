<?php
session_start();
require_once __DIR__ . '/payment_lib.php';
require_once __DIR__ . '/security_lib.php';
if (empty($_SESSION['password_reset_csrf'])) $_SESSION['password_reset_csrf'] = bin2hex(random_bytes(32));
function reset_h($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$error = '';
$ticket = (string)($_SESSION['password_reset_ticket'] ?? '');
unset($_SESSION['password_reset_ticket']);
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $ipBucket = 'pwreset_ip:' . hash('sha256', security_client_ip());
    if (!hash_equals($_SESSION['password_reset_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Phiên yêu cầu không hợp lệ. Vui lòng tải lại trang.';
    } elseif (!preg_match('/^[A-Za-z0-9_]{4,20}$/', $username)) {
        $error = 'Vui lòng nhập tên tài khoản hợp lệ.';
    } elseif (time() - (int)($_SESSION['password_reset_last'] ?? 0) < 600 || security_rate_limit_blocked_seconds($conn, $ipBucket) > 0) {
        $error = 'Bạn đã gửi yêu cầu. Vui lòng chờ 10 phút trước khi gửi lại.';
    } elseif (!telegram_enabled()) {
        $error = 'Kênh hỗ trợ đang tạm gián đoạn. Vui lòng liên hệ quản trị viên qua Box Zalo.';
    } else {
        security_rate_limit_hit($conn, $ipBucket, 5, 600, 600);
        $ticket = 'QMK-' . strtoupper(bin2hex(random_bytes(5)));
        $stmt = $conn->prepare('SELECT id FROM account WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($account) {
            $message = '🔐 <b>YÊU CẦU QUÊN MẬT KHẨU</b>' . "\n"
                . '• Mã yêu cầu: <code>' . reset_h($ticket) . '</code>' . "\n"
                . '• Tài khoản: <code>' . reset_h($username) . '</code>' . "\n"
                . '• Thời gian: <code>' . reset_h(telegram_now()) . '</code>' . "\n"
                . '⚠️ Xác minh quyền sở hữu qua kênh hỗ trợ trước khi đổi mật khẩu. Không gửi mật khẩu mới qua nhóm công khai.';
            if (!telegram_send_message($message)) {
                error_log('Password reset support notification failed');
                $error = 'Chưa gửi được yêu cầu. Vui lòng thử lại sau hoặc liên hệ quản trị viên qua Box Zalo.';
                $ticket = '';
            }
        }
        if ($error === '') {
            $_SESSION['password_reset_last'] = time();
            $_SESSION['password_reset_csrf'] = bin2hex(random_bytes(32));
            $_SESSION['password_reset_ticket'] = $ticket;
            header('Location: /quen-mat-khau.php', true, 303);
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Quên mật khẩu - Chú Bé Rồng Online</title>
<link rel="icon" href="/images/favicon-32x32.png">
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;font:14px Arial,sans-serif;color:#65310c;background:#182b56 url('/images/account-forum-background.webp') center/cover fixed no-repeat}.shell{position:relative;z-index:1;max-width:630px;min-height:100vh;margin:auto;background:#ffaf4c}.header{background:#ff5601;text-align:center;padding:15px}.header img{max-width:220px;height:85px;object-fit:contain}.nav{display:flex;background:#703400;justify-content:center;flex-wrap:wrap}.nav a{color:white;text-decoration:none;padding:11px 14px;font-weight:bold;font-size:12px}.nav a:hover{background:#f45108}main{max-width:430px;margin:28px auto;padding:25px;background:#fff9ee;border:2px solid #d47b27;border-radius:14px;box-shadow:0 6px 18px #9d490b24}h1{font-size:24px;color:#c84d09;text-align:center;margin:0 0 14px}p{line-height:1.5}label{display:block;font-weight:bold;margin:20px 0 7px}input{width:100%;padding:12px;border:1px solid #d7aa76;border-radius:7px;font:inherit}button{width:100%;padding:12px;margin-top:18px;border:0;border-radius:7px;background:#f45108;color:white;font:700 16px Arial;cursor:pointer}.notice{padding:12px;border-radius:7px;background:#ffe4e4;color:#a42525}.success{background:#e4f8e7;color:#195d2b}.ticket{font-size:20px;font-weight:bold;letter-spacing:1px}.links{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:20px}.links a{color:#9b430d;font-weight:bold;text-decoration:none}@media(max-width:480px){main{margin:18px 12px;padding:20px}}
</style><script defer src="/view/static/js/site-guard.js?v=1"></script></head><body>
<div class="shell"><header class="header"><a href="/"><img src="/images/logo-tet-2026.png" alt="Chú Bé Rồng Online"></a></header>
<nav class="nav"><a href="/">Trang chủ</a><a href="/forum.php">Diễn đàn</a><a href="/dang-nhap.php">Đăng nhập</a></nav>
<main><h1>Quên mật khẩu</h1>
<p>Nhập tên tài khoản để gửi yêu cầu cho quản trị viên. Bạn sẽ cần xác minh quyền sở hữu tài khoản trước khi được hỗ trợ đặt lại mật khẩu.</p>
<?php if ($error !== ''): ?><div class="notice" role="alert"><?= reset_h($error) ?></div><?php endif; ?>
<?php if ($ticket !== ''): ?><div class="notice success" role="status"><p>Đã ghi nhận yêu cầu. Nếu tài khoản tồn tại, quản trị viên đã nhận thông báo.</p><p>Mã yêu cầu: <span class="ticket"><?= reset_h($ticket) ?></span></p><p>Hãy giữ mã này và liên hệ hỗ trợ qua Box Zalo. Không gửi mật khẩu hoặc mã xác thực của bạn trong nhóm công khai.</p></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= reset_h($_SESSION['password_reset_csrf']) ?>"><label for="username">Tên tài khoản</label><input id="username" name="username" type="text" maxlength="20" autocomplete="username" value="<?= reset_h($username) ?>" required><button type="submit">Gửi yêu cầu hỗ trợ</button></form>
<div class="links"><a href="/dang-nhap.php">← Quay lại đăng nhập</a><a href="https://zalo.me/g/lvulhxmnkraqeiy8jd5p" target="_blank" rel="noopener">Box Zalo hỗ trợ →</a></div>
</main></div>
<script src="/view/static/js/side-network.js?v=2" defer></script>
</body></html>
