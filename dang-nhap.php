<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/game_password.php';
require_once __DIR__ . '/security_lib.php';

if (empty($_SESSION['login_csrf'])) $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
$error = '';
$username = '';
$activeTab = ($_GET['tab'] ?? '') === 'register' ? 'register' : 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $ipBucket = 'login_ip:' . hash('sha256', security_client_ip());
    $userBucket = 'login_user:' . hash('sha256', strtolower($username));
    $blockedSec = max(
        security_rate_limit_blocked_seconds($conn, $ipBucket),
        $username !== '' ? security_rate_limit_blocked_seconds($conn, $userBucket) : 0
    );
    if (!hash_equals($_SESSION['login_csrf'], (string)($_POST['csrf'] ?? ''))) {
        $error = 'Phiên đăng nhập không hợp lệ. Vui lòng tải lại trang.';
    } elseif ($username === '' || $password === '') {
        $error = 'Vui lòng nhập tài khoản và mật khẩu.';
    } elseif ($blockedSec > 0) {
        $waitMin = (int)ceil($blockedSec / 60);
        $error = "Bạn đã thử đăng nhập sai quá nhiều lần. Vui lòng thử lại sau {$waitMin} phút.";
    } else {
        $stmt = $conn->prepare('SELECT id, username, password, is_admin, ban FROM account WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $account = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $storedPassword = (string)($account['password'] ?? '');
        $validPassword = $account && game_password_verify($password, $storedPassword);
        if (!$validPassword) {
            security_rate_limit_hit($conn, $ipBucket, 25, 600, 600);
            security_rate_limit_hit($conn, $userBucket, 8, 600, 600);
            $error = 'Sai tài khoản hoặc mật khẩu.';
        } elseif ((int)$account['ban'] === 1) {
            $error = 'Tài khoản đã bị khóa.';
        } else {
            security_rate_limit_clear($conn, $userBucket);
            if (!str_starts_with($storedPassword, 'pbkdf2$') && password_get_info($storedPassword)['algo'] === null) {
                $upgraded = game_password_hash($password);
                $upgrade = $conn->prepare('UPDATE account SET password=? WHERE id=? AND password=?');
                $upgrade->bind_param('sis', $upgraded, $account['id'], $storedPassword);
                $upgrade->execute();
                $upgrade->close();
            }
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
        body { margin: 0; font-family: Arial, sans-serif; color: #4b2817; background: #182b56 url('/images/account-forum-background.webp') center center / cover fixed no-repeat; }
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
        .bg_top_22.goku-cover { height: 290px; background: #0f254b; border-bottom: 2px solid #d47b27; }
        .bg_top_22.goku-cover img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: center 29%; }
        .auth-card { max-width: 430px; margin: 10px auto; padding: 22px 25px; background: #fff9ee; border: 2px solid #d47b27; border-radius: 14px; box-shadow: 0 6px 18px #9d490b24; }
        .auth-tabs { display: flex; gap: 6px; margin-bottom: 22px; }
        .auth-tabs button { flex: 1; padding: 11px; border: 1px solid #c76a1c; border-radius: 7px; background: #ffe3bd; color: #813700; font: bold 15px Arial; cursor: pointer; }
        .auth-tabs button[aria-selected="true"] { background: #f45108; color: white; }
        .auth-panel[hidden] { display: none; }
        .auth-card h1 { text-align: center; border: 0; color: #c84d09; }
        .auth-card .intro { text-align: center; font-size: 13px; }
        .auth-card input { background: #fff; min-height: 43px; border-color: #d7aa76; }
        .auth-card .submit-button { border: 0; background: #f45108; }
        .auth-card .hint { color: #765e4d; font-size: 12px; margin-top: 5px; }
        .auth-card .message { margin-top: 15px; }
        #registerMessage { display: none; }
        #registerMessage.error, #registerMessage.success { display: block; }
        #registerMessage.success { background: #e4f8e7; color: #1c7330; }
        @media(max-width:480px) { .bg_top_22.goku-cover { height: 210px; } .auth-card { padding: 18px 15px; } }
    </style>
<script defer src="/view/static/js/site-guard.js?v=1"></script></head>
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
            <td><a href="/choi-ngay.php">Chơi Trên Web</a></td>
            <td><a href="https://zalo.me/g/lvulhxmnkraqeiy8jd5p" target="_blank" rel="noopener">Box Zalo</a></td>
        </tr></table>
    </div>
    <div class="bg_top_22 goku-cover"><img src="/images/goku-form-cover.webp" alt="Chú Bé Rồng Online"></div>
    <main class="login-content"><div class="auth-card">
        <div class="auth-tabs" role="tablist" aria-label="Tài khoản">
            <button id="loginTab" type="button" role="tab" aria-controls="loginPanel" aria-selected="<?= $activeTab === 'login' ? 'true' : 'false' ?>">Đăng nhập</button>
            <button id="registerTab" type="button" role="tab" aria-controls="registerPanel" aria-selected="<?= $activeTab === 'register' ? 'true' : 'false' ?>">Đăng ký</button>
        </div>
        <section id="loginPanel" class="auth-panel" role="tabpanel" aria-labelledby="loginTab" <?= $activeTab === 'register' ? 'hidden' : '' ?>>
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
            <p class="register-link">Chưa có tài khoản? <a href="/dang-nhap.php?tab=register">Đăng ký</a></p>
            <p class="register-link"><a href="/quen-mat-khau.php">Quên mật khẩu?</a></p>
        </section>
        <section id="registerPanel" class="auth-panel" role="tabpanel" aria-labelledby="registerTab" <?= $activeTab === 'login' ? 'hidden' : '' ?>>
            <h1>Đăng Ký Tài Khoản</h1>
            <p class="intro">Tạo tài khoản để tham gia Chú Bé Rồng Online.</p>
            <form id="registerForm" novalidate>
                <label for="registerUsername">Tên tài khoản</label>
                <input id="registerUsername" name="username" type="text" minlength="4" maxlength="12" pattern="[A-Za-z0-9_]{4,12}" autocomplete="username" required>
                <div class="hint">4–12 ký tự: chữ, số hoặc dấu gạch dưới.</div>
                <label for="registerPassword">Mật khẩu</label>
                <div class="password-row"><input id="registerPassword" name="password" type="password" minlength="6" autocomplete="new-password" required><button type="button" class="show-password" id="showRegisterPassword" aria-label="Hiện mật khẩu">Hiện</button></div>
                <div class="hint">Dùng đúng mật khẩu bạn đặt để đăng nhập trên web và trong game. Hệ thống lưu bản băm bảo mật, không tự đổi mật khẩu của bạn.</div>
                <label for="confirmPassword">Nhập lại mật khẩu</label>
                <input id="confirmPassword" type="password" minlength="6" autocomplete="new-password" required>
                <button class="submit-button" id="registerSubmit" type="submit">Đăng Ký</button>
                <div id="registerMessage" class="message" role="status" aria-live="polite"></div>
            </form>
            <p class="register-link">Đã có tài khoản? <a href="/dang-nhap.php">Đăng nhập</a></p>
        </section>
    </div></main>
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
function switchTab(tab, updateUrl = true) {
    const registering = tab === 'register';
    document.getElementById('loginPanel').hidden = registering;
    document.getElementById('registerPanel').hidden = !registering;
    document.getElementById('loginTab').setAttribute('aria-selected', String(!registering));
    document.getElementById('registerTab').setAttribute('aria-selected', String(registering));
    if (updateUrl) history.replaceState(null, '', registering ? '/dang-nhap.php?tab=register' : '/dang-nhap.php');
}
document.getElementById('loginTab').addEventListener('click', () => switchTab('login'));
document.getElementById('registerTab').addEventListener('click', () => switchTab('register'));
document.querySelectorAll('.register-link a[href^="/dang-nhap.php"]').forEach(link => link.addEventListener('click', event => {
    event.preventDefault();
    switchTab(link.href.includes('tab=register') ? 'register' : 'login');
}));
const registerForm = document.getElementById('registerForm');
const registerButton = document.getElementById('registerSubmit');
const registerMessage = document.getElementById('registerMessage');
const registerPassword = document.getElementById('registerPassword');
const confirmPassword = document.getElementById('confirmPassword');
document.getElementById('showRegisterPassword').addEventListener('click', function () {
    const visible = registerPassword.type === 'password';
    registerPassword.type = confirmPassword.type = visible ? 'text' : 'password';
    this.textContent = visible ? 'Ẩn' : 'Hiện';
    this.setAttribute('aria-label', visible ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
});
function registrationMessage(text, kind) {
    registerMessage.textContent = text;
    registerMessage.className = 'message ' + kind;
}
registerForm.addEventListener('submit', async function (event) {
    event.preventDefault();
    const name = document.getElementById('registerUsername').value.trim();
    if (!/^[A-Za-z0-9_]{4,12}$/.test(name)) return registrationMessage('Tên tài khoản cần 4–12 ký tự, chỉ gồm chữ, số hoặc dấu gạch dưới.', 'error');
    if (registerPassword.value.length < 6) return registrationMessage('Mật khẩu cần ít nhất 6 ký tự.', 'error');
    if (registerPassword.value !== confirmPassword.value) return registrationMessage('Hai mật khẩu không khớp.', 'error');
    registerButton.disabled = true;
    registerButton.textContent = 'Đang đăng ký...';
    try {
        const data = new FormData();
        data.set('username', name);
        data.set('password', registerPassword.value);
        data.set('token', btoa(navigator.userAgent + '|' + Date.now()));
        data.set('fp', btoa(navigator.userAgent + screen.width + screen.height + navigator.language));
        const response = await fetch('/dangky.php', {method:'POST', body:data});
        const result = await response.json();
        if (result.status === 'success') {
            registerForm.reset();
            registrationMessage('Đăng ký thành công! Chuyển sang tab đăng nhập để tiếp tục.', 'success');
        } else registrationMessage(result.message || 'Đăng ký thất bại. Vui lòng thử lại.', 'error');
    } catch (error) {
        registrationMessage('Không kết nối được máy chủ. Vui lòng thử lại.', 'error');
    } finally {
        registerButton.disabled = false;
        registerButton.textContent = 'Đăng Ký';
    }
});
</script>
<script src="/view/static/js/side-network.js?v=2" defer></script>
</body>
</html>
