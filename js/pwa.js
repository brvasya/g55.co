let installPrompt;
  const installButton = document.querySelector(".install");

  addEventListener("beforeinstallprompt", e => {
    e.preventDefault();
    installPrompt = e;
    installButton.style.display = "block";
  });

  installButton.addEventListener("click", async () => {
    await installPrompt.prompt();
    installPrompt = null;
  });

  addEventListener("appinstalled", () => {
    installPrompt = null;
    installButton.style.display = "none";
  });

// In-page fullscreen for games without native iframe fullscreen support.
(() => {
  const player = document.querySelector('.game .embed');
  if (!player) return;

  const iframe = player.querySelector('iframe');
  const button = player.querySelector('.fullscreen');
  if (!iframe || !button || typeof iframe.requestFullscreen === 'function') return;

  const root = document.documentElement;
  const title = button.title;
  let scrollTop;

  function exit() {
    root.classList.remove('game-expanded');
    button.title = title;
    button.focus({ preventScroll: true });
    window.scrollTo(0, scrollTop);
    document.removeEventListener('keydown', onKey);
  }

  function onKey(event) {
    if (event.key === 'Escape') exit();
  }

  button.onclick = () => {
    if (root.classList.contains('game-expanded')) return exit();
    scrollTop = window.scrollY;
    root.classList.add('game-expanded');
    button.title = 'Exit fullscreen';
    button.focus({ preventScroll: true });
    document.addEventListener('keydown', onKey);
  };
})();
