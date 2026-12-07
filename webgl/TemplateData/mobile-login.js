(function () {
  // The game owns the login screen. Browser inputs are only a keyboard aid on phones.
  let host = window;
  try { if (window.parent !== window && window.parent.document) host = window.parent; } catch (_) {}
  const doc = host.document;
  const style = doc.createElement('style');
  style.textContent = `
    #nro-keyboard-open{display:none;position:fixed;right:max(12px,env(safe-area-inset-right));top:max(4px,env(safe-area-inset-top));z-index:20;padding:8px 12px;border:2px solid #9c4c00;border-radius:9px;background:#ffc42d;color:#4a2700;font:700 15px Arial,sans-serif;box-shadow:0 3px 12px #0008}
    #nro-mobile-login{display:none;position:fixed;z-index:21;left:50%;bottom:max(12px,env(safe-area-inset-bottom));transform:translateX(-50%);width:min(94vw,420px);box-sizing:border-box;padding:12px;border:2px solid #bb5b08;border-radius:12px;background:#ffe3ae;box-shadow:0 10px 30px #0009;font:16px Arial,sans-serif}
    #nro-mobile-login label{display:block;margin:0 0 8px;color:#6d3200;font-weight:700}
    #nro-mobile-login input{display:block;box-sizing:border-box;width:100%;height:42px;margin:4px 0 8px;padding:8px;border:1px solid #aa6f44;border-radius:6px;background:#fff;color:#222;font:16px Arial,sans-serif}
    #nro-mobile-login button{width:100%;height:40px;border:0;border-radius:7px;background:#e96b00;color:#fff;font:700 16px Arial,sans-serif}
    #nro-mobile-login #nro-keyboard-close{margin-top:8px;background:#fff2d7;color:#5a3000;border:1px solid #a84d00}
    @media (max-width:900px) and (orientation:portrait){#nro-keyboard-open{visibility:hidden}}
  `;
  doc.head.appendChild(style);
  const open = doc.createElement('button');
  open.id = 'nro-keyboard-open';
  open.type = 'button';
  open.textContent = '⌨ Nhập tài khoản';
  doc.body.appendChild(open);
  const form = doc.createElement('form');
  form.id = 'nro-mobile-login';
  form.setAttribute('autocomplete', 'on');
  form.innerHTML = '<label>Tài khoản<input name="username" autocomplete="username" autocapitalize="off" spellcheck="false" required></label>' +
    '<label>Mật khẩu<input name="password" type="password" autocomplete="current-password" required></label>' +
    '<button type="submit">Đăng nhập vào game</button>' +
    '<button type="button" id="nro-keyboard-close">Đóng bàn phím</button>';
  doc.body.appendChild(form);
  const user = form.elements.username;
  const pass = form.elements.password;
  const send = (method, value) => window.nroUnityInstance?.SendMessage('NROWebLoginBridge', method, value);
  const close = () => { form.style.display = 'none'; doc.activeElement?.blur(); };
  open.addEventListener('click', () => { form.style.display = 'block'; user.focus(); });
  form.querySelector('#nro-keyboard-close').addEventListener('click', close);
  user.addEventListener('input', () => send('SetUsername', user.value));
  pass.addEventListener('input', () => send('SetPassword', pass.value));
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    send('SetUsername', user.value);
    send('SetPassword', pass.value);
    window.nroUnityInstance?.SendMessage('NROWebLoginBridge', 'Submit');
    close();
  });
  window.nroSetLoginVisible = (visible) => {
    const mobile = matchMedia('(pointer: coarse)').matches || navigator.maxTouchPoints > 0;
    open.style.display = visible && mobile ? 'block' : 'none';
    if (!visible) { close(); pass.value = ''; }
  };
})();
