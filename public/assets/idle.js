// Inactivity reset: after N seconds without touch the guest gets a 15 s warning, then the kiosk
// clears the session and goes back to the start screen. Busy states (countdown, sending) pause it.
(() => {
  const dialog = document.getElementById('idle');
  if (!dialog) return;
  const limit = Number(dialog.dataset.seconds) * 1000;
  const text = dialog.querySelector('p');
  let timer;
  let ticking;

  const arm = () => {
    clearTimeout(timer);
    if (!dialog.open) timer = setTimeout(warn, limit);
  };

  function warn() {
    if (document.body.dataset.busy === '1') return arm();
    let left = 15;
    const paint = () => { text.textContent = text.dataset.text.replace('{n}', left); };
    paint();
    dialog.showModal();
    ticking = setInterval(() => {
      left -= 1;
      if (left <= 0) { window.location.href = '/reset.php'; return; }
      paint();
    }, 1000);
  }

  dialog.querySelector('[data-idle-stay]').addEventListener('click', () => dialog.close());
  dialog.addEventListener('close', () => { clearInterval(ticking); arm(); });
  ['pointerdown', 'keydown', 'input'].forEach((type) => document.addEventListener(type, arm, { passive: true }));
  arm();
})();
