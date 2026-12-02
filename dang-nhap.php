<?php
session_start();
require_once __DIR__ . '/config.php';

if (empty($_SESSION['login_csrf'])) $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    if (!hash_equals($_SESSION['login_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Phiên đăng nhập không hợp lệ. Vui lòng tải lại trang.';
    } elseif ($username === '' || $password === '') {
        $error = 'Vui lòng nhập tài khoản và mật khẩu.';
    } else {
        $stmt = $conn->prepare('SELECT id, username, password, is_admin, ban FROM account WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $storedPassword = (string)($account['password'] ?? '');
        $validPassword = $account && (hash_equals($storedPassword, $password) ||
            (password_get_info($storedPassword)['algo'] !== null && password_verify($password, $storedPassword)));
        if (!$validPassword) {
            $error = 'Sai tài khoản hoặc mật khẩu.';
        } elseif ((int)$account['ban'] === 1) {
            $error = 'Tài khoản đã bị khóa.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = $account['username'];
            $_SESSION['username'] = $account['username'];
            $_SESSION['id'] = (int)$account['id'];
            $_SESSION['user_id'] = (int)$account['id'];
            $_SESSION['is_admin'] = (int)$account['is_admin'];
            unset($_SESSION['login_csrf']);
            header('Location: ' . ((int)$account['is_admin'] === 1 ? '/admin/panel.php' : '/forum.php'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng Nhập - Chú Bé Rồng Online</title>
    <link rel="icon" href="/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="/view/static/css/template.css?v=1.10">
    <link rel="stylesheet" href="/view/static/css/site-fixes.css?v=7">
    <style>
        body { margin: 0; font-family: Arial, sans-serif; color: #4b2817; }
        .login-content { background: #ffaf4c; padding: 18px 16px 28px; min-height: 350px; box-sizing: border-box; }
        .login-content h1 { margin: 0 0 10px; padding-bottom: 8px; border-bottom: 1px solid #d5883b; color: #e85213; font-size: 24px; text-align: left; }
        .login-content .intro { margin: 0 0 18px; line-height: 1.5; }
        .login-content label { display: block; font-weight: bold; margin: 15px 0 7px; }
        .login-content input { box-sizing: border-box; width: 100%; min-height: 38px; padding: 8px 10px; border: 1px solid #b56b2e; border-radius: 5px; font: inherit; background: #fff8e9; }
        .login-content input:focus { outline: 2px solid #e85213; outline-offset: 1px; }
        .password-row { position: relative; }
        .password-row input { padding-right: 72px; }
        .show-password { position: absolute; right: 5px; top: 5px; width: 59px; height: 33px; padding: 0; border: 0; background: transparent; color: #9b430d; cursor: pointer; }
        .submit-button { display: block; width: 100%; margin-top: 20px; padding: 11px; border: 2px solid #b8420d; border-radius: 7px; background: #f16816; color: #fff; font: bold 16px Arial, sans-serif; cursor: pointer; }
        .submit-button:hover { background: #d94b0d; }
        .message { margin: 0 0 12px; padding: 11px; border-radius: 8px; background: #ffe6e6; color: #9d1e1e; line-height: 1.4; }
        .register-link { margin: 20px 0 0; }
        .register-link a { color: #873309; font-weight: bold; }
    </style>
</head>
<body>
<div class="body_body">
    <div class="div-12"><img height="12" src="/images/18-1.png" alt=""> Dành cho người chơi trên 18 tuổi. Chơi quá 180 phút mỗi ngày sẽ hại sức khỏe.</div>
    <div class="left_top"></div><div class="bg_top"><div class="right_top"></div></div>
    <div class="body-content"><div class="bg-content2">
    <h1 class="a"><a href="/index.php"><img height="90" src="/images/logo-tet-2026.png" alt="Chú Bé Rồng Online"></a></h1>
    <div class="menu2">
        <table width="100%" cellspacing="4"><tr class="menu">
            <td><a href="/index.php">Trang Chủ</a></td>
            <td><a href="/gioi-thieu.php">Giới Thiệu</a></td>
            <td><a href="/forum.php">Diễn Đàn</a></td>
            <td><a href="/nap-tien.php">Nạp Tiền</a></td>
            <td id="selected"><a href="/dang-nhap.php">Đăng Nhập</a></td>
            <td><a href="https://zalo.me/g/hfaysi616" target="_blank" rel="noopener">Box Zalo</a></td>
        </tr></table>
    </div>
    <div class="bg_top_22"><img src="/images/banner_Summer.png" width="100%" alt="Chú Bé Rồng Online"></div>
    <main class="login-content">
            <h1>Đăng Nhập</h1>
            <p class="intro">Đăng nhập để vào diễn đàn hoặc trang quản trị.</p>
            <?php if ($error !== ''): ?><div class="message" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <form method="post" action="/dang-nhap.php">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                <label for="username">Tên tài khoản</label>
                <input id="username" name="username" type="text" maxlength="20" value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>" autocomplete="username" required>
                <label for="password">Mật khẩu</label>
                <div class="password-row">
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                    <button type="button" class="show-password" id="showPassword" aria-label="Hiện mật khẩu">Hiện</button>
                </div>
                <button class="submit-button" type="submit">Đăng Nhập</button>
            </form>
            <p class="register-link">Chưa có tài khoản? <a href="/dang-ky.php">Đăng ký</a></p>
    </main>
</div></div>
</div>
<script>
document.getElementById('showPassword').addEventListener('click', function () {
    const password = document.getElementById('password');
    const visible = password.type === 'password';
    password.type = visible ? 'text' : 'password';
    this.textContent = visible ? 'Ẩn' : 'Hiện';
    this.setAttribute('aria-label', visible ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
});
</script>
</body>
</html>
