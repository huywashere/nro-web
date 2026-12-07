<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <title>Chơi Trên Web - Chú Bé Rồng Online</title>
  <link rel="icon" href="/favicon.ico">
  <style>
    html,body{margin:0;width:100%;height:100%;overflow:hidden;background:#111}
    :root{--toolbar-height:max(44px,calc(env(safe-area-inset-top) + 36px))}
    .game{display:block;position:fixed;top:var(--toolbar-height);left:0;width:100vw;height:calc(100dvh - var(--toolbar-height));border:0;background:#111}
    .home{position:fixed;z-index:2;top:max(10px,env(safe-area-inset-top));left:max(10px,env(safe-area-inset-left));padding:7px 10px;border-radius:6px;background:#713300e6;color:#fff;font:700 13px Arial,sans-serif;text-decoration:none}
    .home:focus-visible{outline:3px solid #ffac40}
    .fullscreen{position:fixed;z-index:2;top:max(10px,env(safe-area-inset-top));left:max(118px,calc(env(safe-area-inset-left) + 118px));padding:7px 10px;border:0;border-radius:6px;background:#713300e6;color:#fff;font:700 13px Arial,sans-serif;cursor:pointer}
    .fullscreen:focus-visible{outline:3px solid #ffac40}
    .rotate-hint{display:none;position:fixed;inset:var(--toolbar-height) 0 0;align-items:center;justify-content:center;padding:24px;box-sizing:border-box;text-align:center;background:#142538;color:#fff;font:700 20px/1.5 Arial,sans-serif}
    @media (max-width:900px) and (orientation:portrait){.game{visibility:hidden;pointer-events:none}.rotate-hint{display:flex}}
  </style>
</head>
<body>
  <a class="home" href="/" aria-label="Quay về trang chủ">← Trang chủ</a>
  <button class="fullscreen" type="button" id="fullscreen">⛶ Toàn màn hình</button>
  <div class="rotate-hint" role="status">Xoay điện thoại sang ngang để chơi game và sử dụng các phím điều khiển.</div>
  <iframe class="game" src="/webgl/index.html?v=touchcontrols20261207" title="Ngọc Rồng 2" allow="fullscreen; autoplay" allowfullscreen></iframe>
  <script>
    const button = document.getElementById('fullscreen');
    if (!document.documentElement.requestFullscreen) button.hidden = true;
    button.addEventListener('click', async () => {
      try {
        if (document.fullscreenElement) await document.exitFullscreen();
        else {
          await document.documentElement.requestFullscreen();
          if (screen.orientation?.lock && matchMedia('(max-width:900px)').matches) {
            try { await screen.orientation.lock('landscape'); } catch (_) {}
          }
        }
      } catch (_) {}
    });
  </script>
</body>
</html>
