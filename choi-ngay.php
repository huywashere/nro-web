<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Chơi Trên Web - Chú Bé Rồng Online</title>
  <link rel="icon" href="/favicon.ico">
  <style>
    *{box-sizing:border-box}html,body{margin:0;min-height:100%;font-family:Arial,sans-serif;background:#ff992b;color:#5f2a00}
    header{background:#713300;color:#fff}nav{max-width:1100px;margin:auto;display:flex;align-items:center;gap:18px;padding:8px 16px;flex-wrap:wrap}
    nav img{width:96px;height:auto}nav a{color:#fff;text-decoration:none;font-weight:bold;font-size:14px}nav a.active{background:#ffab40;color:#5f2a00;padding:10px;border-radius:5px}
    main{max-width:1100px;margin:18px auto;padding:0 12px}h1{text-align:center;font-size:24px;margin:8px 0 14px}
    .game{width:100%;height:min(80vh,760px);min-height:520px;border:3px solid #8b4109;border-radius:8px;background:#111}
    .note{text-align:center;font-size:13px;margin:12px 0 20px}
    @media(max-width:700px){nav{gap:10px}nav img{width:72px}.game{height:75vh;min-height:460px}h1{font-size:20px}}
  </style>
</head>
<body>
  <header><nav aria-label="Điều hướng chính">
    <a href="/"><img src="/images/logo-tet-2026.png" alt="Chú Bé Rồng Online"></a>
    <a href="/">Trang Chủ</a><a class="active" href="/choi-ngay.php" aria-current="page">Chơi Trên Web</a>
    <a href="/forum.php">Diễn Đàn</a><a href="/tai-game.php">Tải Game</a><a href="/dang-nhap.php">Tài Khoản</a>
  </nav></header>
  <main><h1>Chơi Ngọc Rồng 2 trên web</h1>
    <iframe class="game" src="/webgl/index.html" title="Ngọc Rồng 2" allow="fullscreen; autoplay" allowfullscreen></iframe>
    <p class="note">Dùng tài khoản game hiện có để tiếp tục nhân vật của bạn.</p>
  </main>
</body>
</html>
