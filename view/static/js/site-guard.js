(() => {
  // Browser shortcuts are only a deterrent. Keep sensitive data and checks on the server.
  const media = 'img, picture, svg, canvas';
  document.addEventListener('dragstart', (event) => {
    if (event.target instanceof Element && event.target.closest(media)) event.preventDefault();
  }, true);
  document.addEventListener('keydown', (event) => {
    const key = event.key.toLowerCase();
    const inspect = event.ctrlKey && event.shiftKey && ['i', 'j', 'c'].includes(key);
    if (event.key === 'F12' || inspect) {
      event.preventDefault();
      event.stopPropagation();
    }
  }, true);
  const style = document.createElement('style');
  style.textContent = `${media}{-webkit-user-drag:none;user-select:none;-webkit-user-select:none}`;
  document.head.appendChild(style);
})();
