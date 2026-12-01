<?php
declare(strict_types=1);
$release = 'https://github.com/huywashere/nro2-online/releases/download/v2026.12.02/';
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
</head>
<body><main>
    <p><a href="/forum.php">← Về trang chủ</a></p>
    <h1>Tải game Ngọc Rồng 2</h1>
    <p>Các bản dưới đây được kiểm tra trong gói có địa chỉ máy chủ <code>180.93.36.20:14445</code>. Khi các bản client kết nối cùng máy chủ và cùng cơ sở dữ liệu tài khoản, nhân vật và tiến trình có thể dùng chung. Việc này chưa được kiểm thử trực tiếp trên từng thiết bị.</p>
    <div class="cards">
        <article><h2>Windows</h2><p>Giải nén toàn bộ tệp ZIP, sau đó chạy <code>Ngọc Rồng 2/Nro2.online.exe</code>.</p><a class="button" href="<?= htmlspecialchars($release . 'Nro2-online-Windows.zip', ENT_QUOTES) ?>">Tải bản Windows</a><p>49,3 MB</p></article>
        <article><h2>Android</h2><p>Tải APK và cài đặt trên thiết bị Android.</p><a class="button" href="<?= htmlspecialchars($release . 'Nro2-online-Android.apk', ENT_QUOTES) ?>">Tải bản Android</a><p>42,1 MB</p></article>
        <article id="ios"><h2>iPhone / iPad</h2><p>Gói IPA chưa có chữ ký và hồ sơ cài đặt. Bạn có thể tải tệp để kiểm tra kỹ thuật, nhưng chưa thể cài trực tiếp để chơi.</p><a class="button" href="<?= htmlspecialchars($release . 'Nro2-online-iOS-unsigned.ipa', ENT_QUOTES) ?>">Tải IPA chưa ký</a><p>30,7 MB</p></article>
        <article id="java"><h2>Java</h2><p>Chưa có client Java hợp lệ. Tệp JAR cũ trên máy chủ web là chương trình server, không chạy như game client. Vui lòng chọn bản Windows hoặc Android ở trên.</p></article>
    </div>
    <p class="note">Đây là các gói client; dữ liệu tài khoản và nhân vật nằm trên máy chủ game, không nằm trong tệp tải. Khả năng đăng nhập và chơi thực tế trên từng thiết bị vẫn cần được kiểm thử.</p>
</main></body></html>
