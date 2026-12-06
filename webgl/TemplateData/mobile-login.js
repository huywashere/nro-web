(function () {
  // Keep browser text fields upright when the game iframe is rotated on phones.
  let host = window;
  try { if (window.parent !== window && window.parent.document) host = window.parent; } catch (_) {}
  const doc = host.document;
  const style = doc.createElement('style');
  style.textContent = `
    #nro-mobile-login{display:none;position:fixed;z-index:20;left:50%;top:50%;transform:translate(-50%,-50%);width:min(86vw,340px);max-height:calc(100dvh - 110px);overflow:auto;box-sizing:border-box;padding:14px;border:2px solid #bb5b08;border-radius:12px;background:#ffe3ae;box-shadow:0 10px 30px #0009;font:16px Arial,sans-serif}
    #nro-mobile-login label{display:block;margin:0 0 8px;color:#6d3200;font-weight:700}
    #nro-mobile-login input{display:block;box-sizing:border-box;width:100%;height:42px;margin:4px 0 10px;padding:8px;border:1px solid #aa6f44;border-radius:6px;background:#fff;color:#222;font:16px Arial,sans-serif}
    #nro-mobile-login button{width:100%;height:42px;border:0;border-radius:7px;background:#e96b00;color:#fff;font:700 16px Arial,sans-serif}
    #nro-mobile-login a{display:block;margin-top:10px;text-align:center;color:#713300}
    #nro-mobile-login #nro-login-back{margin-top:10px;border:2px solid #a84d00;background:linear-gradient(#fff979,#f7a700);color:#4a2700;cursor:pointer}
  `;
  doc.head.appendChild(style);

  const form = doc.createElement('form');
  form.id = 'nro-mobile-login';
  form.setAttribute('autocomplete', 'on');
  form.innerHTML = '<label>Tài khoản<input name="username" autocomplete="username" autocapitalize="off" spellcheck="false" required></label>' +
    '<label>Mật khẩu<input name="password" type="password" autocomplete="current-password" required></label>' +
    '<button type="submit">Đăng nhập vào game</button>' +
    '<button type="button" id="nro-login-back">Quay lại</button>' +
    '<a href="/dang-nhap.php?tab=register" target="_blank" rel="noopener">Tạo tài khoản</a>';
  doc.body.appendChild(form);
  const back = form.querySelector('#nro-login-back');
  back.addEventListener('click', () => window.nroUnityInstance?.SendMessage('NROWebLoginBridge', 'Back'));
  const user = form.elements.username;
  const pass = form.elements.password;
  const send = (method, value) => window.nroUnityInstance?.SendMessage('NROWebLoginBridge', method, value);
  user.addEventListener('input', () => send('SetUsername', user.value));
  pass.addEventListener('input', () => send('SetPassword', pass.value));
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    send('SetUsername', user.value);
    send('SetPassword', pass.value);
    window.nroUnityInstance?.SendMessage('NROWebLoginBridge', 'Submit');
    doc.activeElement?.blur();
  });
  window.nroSetLoginVisible = (visible) => {
    const mobile = matchMedia('(pointer: coarse)').matches || navigator.maxTouchPoints > 0;
    form.style.display = visible && mobile ? 'block' : 'none';
    if (!visible) pass.value = '';
  };
})();
