mergeInto(LibraryManager.library, {
  NroSetLoginVisible: function (visible) {
    if (window.nroSetLoginVisible) window.nroSetLoginVisible(Boolean(visible));
  },
  NroIsTouchDevice: function () {
    return (window.matchMedia('(pointer: coarse)').matches || navigator.maxTouchPoints > 0) ? 1 : 0;
  }
});
