<?php
declare(strict_types=1);
$release = '/download/';
$launcherRelease = '/download/Nro2Launcher.exe';
$windowsRelease = '/download/Nro2-Windows-20261206.zip';
$androidRelease = '/download/Nro2-Android-20261206.apk';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tải game Ngọc Rồng 2</title>
    <style>
        body { font: 16px/1.6 system-ui, sans-serif; margin: 0; background: #fff7e8; color: #33210d; }
        main { max-width: 850px; margin: 32px auto; padding: 20px; }
        h1 { color: #a93e00; }
        .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; }
        article { padding: 20px; border: 1px solid #e6c49b; border-radius: 12px; background: white; }
        .button { display: inline-block; padding: 9px 15px; border-radius: 8px; background: #d64d00; color: white; text-decoration: none; font-weight: 700; }
        .note { background: #fff0d4; padding: 12px; border-radius: 8px; }
        code { overflow-wrap: anywhere; }
    </style>
    <link rel="stylesheet" href="/view/static/css/site-background.css?v=1">
<script defer src="/view/static/js/site-guard.js?v=1"></script></head>
<body class="download-page"><main>
    <p><a href="/forum.php">← Về trang chủ</a></p>
    <h1>Tải game Ngọc Rồng 2</h1>
    <p>Cả 3 bản Windows, Android và iOS dưới đây đã được đồng bộ trỏ về cùng một máy chủ game chính thức và dùng chung cơ sở dữ liệu tài khoản, nhân vật và tiến trình.</p>
    <p class="note"><b>Để vào game:</b> <a href="/dang-ky.php">Đăng ký tài khoản</a> trên web, sau đó mở bản đã tải, chọn <b>Đổi tài khoản</b> và đăng nhập bằng đúng tài khoản vừa tạo. Nút <b>Chơi mới/Chơi thử</b> của các bản cài đặt cũ không hỗ trợ chơi khách trên máy chủ này.</p>
    <div class="cards">
        <article id="pc"><h2>Windows</h2><p>Tải một file EXE, mở lên để tự tải, cài và cập nhật game mỗi khi có bản mới.</p><a class="button" href="<?= htmlspecialchars($launcherRelease, ENT_QUOTES) ?>">Tải game Windows (EXE)</a><p><a href="<?= htmlspecialchars($windowsRelease, ENT_QUOTES) ?>">Hoặc tải bản ZIP đầy đủ (48 MB)</a></p></article>
        <article id="android"><h2>Android</h2><p>APK hỗ trợ cả ARM 32-bit và 64-bit (Android 5.1 trở lên). Nếu máy báo không thể cập nhật do chữ ký khác bản cũ, hãy gỡ bản cũ rồi cài bản này. Dữ liệu nhân vật lưu trên máy chủ.</p><a class="button" href="<?= htmlspecialchars($androidRelease, ENT_QUOTES) ?>">Tải bản Android</a><p>42,1 MB</p></article>
        <article id="ios"><h2>iPhone / iPad</h2><p>Bản IPA chưa ký (iOS 12.0+, bundle <code>com.DefaultCompany.DragonBoy002</code>). Cài đặt qua Sideloadly, AltStore, SideStore, ESign, Scarlet hoặc TrollStore.</p><a class="button" href="<?= htmlspecialchars($release . 'Nro2-iOS-unsigned-20261206.ipa', ENT_QUOTES) ?>">Tải bản iOS (IPA)</a><p>30,7 MB</p></article>
        <article id="java"><h2>Java</h2><p>Chưa có client Java hợp lệ. Tệp JAR cũ trước đây là chương trình server, không chạy như game client. Vui lòng chọn bản Windows, Android hoặc iOS ở trên.</p></article>
    </div>
    <p class="note">Đây là các gói client; dữ liệu tài khoản và nhân vật được lưu tập trung trên máy chủ game và cơ sở dữ liệu web, không nằm trong tệp tải. Nếu trước đây bạn từng mở bản cũ bị lưu địa chỉ cục bộ, hãy bấm <b>Xóa dữ liệu</b> trên màn hình đăng nhập trong game để cập nhật lại địa chỉ máy chủ.</p>
</main></body></html>
