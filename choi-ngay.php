<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#111111">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <link rel="apple-touch-icon" href="/images/favicon.png">
  <title>Chơi Trên Web - Chú Bé Rồng Online</title>
  <link rel="icon" href="/favicon.ico">
  <style>
    html,body{margin:0;width:100%;height:100%;overflow:hidden;background:#111}
    .game{display:block;position:fixed;inset:0;width:100vw;height:100vh;height:100dvh;border:0;background:#111}
    .controls-toggle{position:fixed;z-index:5;top:max(6px,env(safe-area-inset-top));left:50%;transform:translateX(-50%);width:36px;height:32px;border:1px solid #ffb557;border-radius:8px;background:#713300e6;color:#fff;font:700 20px Arial,sans-serif;cursor:pointer}
    .controls-panel{position:fixed;z-index:5;top:max(42px,calc(env(safe-area-inset-top) + 36px));left:50%;transform:translateX(-50%);display:flex;gap:6px;padding:6px;border-radius:8px;background:#1d130ee8;white-space:nowrap}
    .controls-panel[hidden],.fullscreen-help[hidden]{display:none}
    .controls-panel a,.controls-panel button,.fullscreen-help button{padding:8px 10px;border:1px solid #a7510a;border-radius:6px;background:#713300;color:#fff;font:700 13px Arial,sans-serif;text-decoration:none;cursor:pointer}
    .controls-toggle:focus-visible,.controls-panel a:focus-visible,.controls-panel button:focus-visible{outline:3px solid #ffac40}
    .rotate-hint{display:none;position:fixed;z-index:3;inset:0;align-items:center;justify-content:center;padding:24px;box-sizing:border-box;text-align:center;background:#142538;color:#fff;font:700 20px/1.5 Arial,sans-serif}
    .fullscreen-help{position:fixed;z-index:6;inset:0;display:flex;align-items:center;justify-content:center;padding:20px;background:#000b}
    .fullscreen-help section{max-width:420px;padding:20px;border:2px solid #d97819;border-radius:12px;background:#ffe3ae;color:#4a2700;font:16px/1.5 Arial,sans-serif}
    .fullscreen-help h2{margin:0 0 8px;font-size:21px}.fullscreen-help p{margin:0 0 14px}
    @media (max-width:900px) and (orientation:portrait){.game{visibility:hidden;pointer-events:none}.rotate-hint{display:flex}}
  </style>
</head>
<body>
  <button class="controls-toggle" id="controls-toggle" type="button" aria-label="Mở menu game" aria-expanded="false">☰</button>
  <nav class="controls-panel" id="controls-panel" aria-label="Điều khiển trang chơi" hidden>
    <a href="/" aria-label="Quay về trang chủ">← Trang chủ</a>
    <button type="button" id="fullscreen">⛶ Toàn màn hình</button>
  </nav>
  <div class="fullscreen-help" id="fullscreen-help" hidden>
    <section role="dialog" aria-modal="true" aria-labelledby="fullscreen-title">
      <h2 id="fullscreen-title">Mở game toàn màn hình trên iPhone</h2>
      <p>Trong Safari, chạm nút Chia sẻ, chọn “Thêm vào Màn hình chính”, rồi mở game từ biểu tượng vừa thêm. Sau đó xoay điện thoại sang ngang để chơi.</p>
      <button type="button" id="close-help">Đã hiểu</button>
    </section>
  </div>
  <div class="rotate-hint" role="status">Xoay điện thoại sang ngang để chơi game và sử dụng các phím điều khiển.</div>
  <iframe class="game" src="/webgl/index.html?v=touchcontrols20261207" title="Ngọc Rồng 2" allow="fullscreen; autoplay" allowfullscreen></iframe>
  <script>
    const button = document.getElementById('fullscreen');
    const toggle = document.getElementById('controls-toggle');
    const panel = document.getElementById('controls-panel');
    const help = document.getElementById('fullscreen-help');
    toggle.addEventListener('click', () => {
      panel.hidden = !panel.hidden;
      toggle.setAttribute('aria-expanded', String(!panel.hidden));
    });
    document.getElementById('close-help').addEventListener('click', () => { help.hidden = true; });
    const enterFullscreen = document.documentElement.requestFullscreen || document.documentElement.webkitRequestFullscreen;
    if (!enterFullscreen) button.textContent = 'Cách mở toàn màn hình';
    button.addEventListener('click', async () => {
      panel.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
      try {
        if (document.fullscreenElement) await document.exitFullscreen();
        else if (enterFullscreen) {
          await enterFullscreen.call(document.documentElement);
          if (screen.orientation?.lock && matchMedia('(max-width:900px)').matches) {
            try { await screen.orientation.lock('landscape'); } catch (_) {}
          }
        } else help.hidden = false;
      } catch (_) { help.hidden = false; }
    });
  </script>
</body>
</html>
