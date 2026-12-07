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
    #nro-chat-open{display:none;position:fixed;right:max(5px,env(safe-area-inset-right));top:max(5px,env(safe-area-inset-top));z-index:18;width:48px;height:48px;padding:0;border:0;background:transparent;cursor:pointer;touch-action:manipulation}
    #nro-chat-form{display:none;position:fixed;z-index:22;left:50%;bottom:max(10px,env(safe-area-inset-bottom));transform:translateX(-50%);width:min(94vw,480px);box-sizing:border-box;padding:10px;border:2px solid #bb5b08;border-radius:12px;background:#ffe3ae;box-shadow:0 10px 30px #0009;font:16px Arial,sans-serif}
    #nro-chat-form label{display:block;margin-bottom:7px;color:#6d3200;font-weight:700}
    #nro-chat-form input{box-sizing:border-box;width:100%;height:44px;padding:8px;border:1px solid #aa6f44;border-radius:6px;background:white;color:#222;font:16px Arial,sans-serif}
    #nro-chat-form .actions{display:flex;gap:8px;margin-top:9px}
    #nro-chat-form button{flex:1;height:40px;border:0;border-radius:7px;background:#e96b00;color:#fff;font:700 15px Arial,sans-serif}
    #nro-chat-form button[type=button]{background:#8d5834}
    @media (max-width:900px) and (orientation:portrait){#nro-chat-open{visibility:hidden}}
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
    '<button type="button" id="nro-keyboard-register">Tạo tài khoản</button>' +
    '<button type="button" id="nro-keyboard-close">Đóng bàn phím</button>';
  doc.body.appendChild(form);
  const user = form.elements.username;
  const pass = form.elements.password;
  const send = (method, value) => window.nroUnityInstance?.SendMessage('NROWebLoginBridge', method, value);
  const close = () => { form.style.display = 'none'; doc.activeElement?.blur(); };
  open.addEventListener('click', () => { form.style.display = 'block'; user.focus(); });
  form.querySelector('#nro-keyboard-close').addEventListener('click', close);
  form.querySelector('#nro-keyboard-register').addEventListener('click', () => {
    if (!form.reportValidity()) return;
    if (pass.value.length < 6 || pass.value.length > 100) {
      pass.setCustomValidity('Mật khẩu cần 6-100 ký tự để tạo tài khoản.');
      pass.reportValidity();
      pass.setCustomValidity('');
      return;
    }
    send('SetUsername', user.value);
    send('SetPassword', pass.value);
    window.nroUnityInstance?.SendMessage('NROWebLoginBridge', 'Register');
    close();
  });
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
  const chatOpen = doc.createElement('button');
  chatOpen.id = 'nro-chat-open';
  chatOpen.type = 'button';
  chatOpen.setAttribute('aria-label', 'Mở bàn phím chat');
  doc.body.appendChild(chatOpen);
  const chatForm = doc.createElement('form');
  chatForm.id = 'nro-chat-form';
  chatForm.innerHTML = '<label for="nro-chat-input">Nhắn tin trong game</label><input id="nro-chat-input" maxlength="80" autocomplete="off" autocapitalize="sentences">' +
    '<div class="actions"><button type="submit">Gửi</button><button type="button">Đóng</button></div>';
  doc.body.appendChild(chatForm);
  const chatInput = chatForm.querySelector('input');
  const closeChat = () => {
    chatForm.style.display = 'none';
    chatInput.blur();
    window.nroUnityInstance?.SendMessage('NROWebLoginBridge', 'CancelChat');
  };
  chatOpen.addEventListener('click', () => {
    window.nroUnityInstance?.SendMessage('NROWebLoginBridge', 'OpenChat');
    chatForm.style.display = 'block';
    chatInput.focus();
  });
  chatForm.querySelector('button[type=button]').addEventListener('click', closeChat);
  chatForm.addEventListener('submit', (event) => {
    event.preventDefault();
    const message = chatInput.value.trim();
    if (!message) return;
    window.nroUnityInstance?.SendMessage('NROWebLoginBridge', 'SendChat', message);
    chatInput.value = '';
    closeChat();
  });
  window.nroSetChatVisible = (visible) => {
    const mobile = matchMedia('(pointer: coarse)').matches || navigator.maxTouchPoints > 0;
    chatOpen.style.display = visible && mobile ? 'block' : 'none';
    if (!visible && chatForm.style.display === 'block') closeChat();
  };
})();
