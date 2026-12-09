// Photographer upload: any JPG/PNG is cropped to 4:3 on a canvas, gets the event frame,
// and goes to the server as PNG (the only format the server accepts).
(() => {
  const cfg = JSON.parse(document.getElementById('ph-config').textContent);
  const file = document.getElementById('file');
  if (!file) return;
  const canvas = document.getElementById('shot');
  const send = document.getElementById('send');
  const result = document.getElementById('result');
  const frame = new Image();
  frame.src = cfg.frame;

  const say = (kind, text) => {
    result.className = `notice notice--${kind}`;
    result.textContent = text;
  };

  file.addEventListener('change', async () => {
    send.disabled = true;
    result.className = '';
    result.textContent = '';
    if (!file.files[0]) return;
    let photo;
    try {
      photo = await createImageBitmap(file.files[0], { imageOrientation: 'from-image' });
      await frame.decode();
    } catch {
      return say('bad', cfg.strings.badFile);
    }
    const ctx = canvas.getContext('2d');
    const scale = Math.max(canvas.width / photo.width, canvas.height / photo.height);
    const sw = canvas.width / scale;
    const sh = canvas.height / scale;
    ctx.drawImage(photo, (photo.width - sw) / 2, (photo.height - sh) / 2, sw, sh, 0, 0, canvas.width, canvas.height);
    ctx.drawImage(frame, 0, 0, canvas.width, canvas.height);
    document.getElementById('preview').hidden = false;
    send.disabled = false;
  });

  send.addEventListener('click', async () => {
    send.disabled = true;
    say('warn', cfg.strings.sending);
    try {
      const response = await fetch('/staff-upload.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name=csrf]').content },
        body: JSON.stringify({ guest: cfg.guest, image: canvas.toDataURL('image/png') }),
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(data.message || cfg.strings.generic);
      say('ok', cfg.strings.sent);
      file.value = '';
    } catch (error) {
      say('bad', error instanceof TypeError ? cfg.strings.generic : error.message);
      send.disabled = false;
    }
  });
})();
