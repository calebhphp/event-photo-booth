const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const frame = document.getElementById('frame');
const countdown = document.getElementById('countdown');
const status = document.getElementById('status');
const buttons = {
  shoot: document.getElementById('shoot'),
  retake: document.getElementById('retake'),
  send: document.getElementById('send'),
};

const show = (...names) => {
  Object.entries(buttons).forEach(([name, el]) => { el.hidden = !names.includes(name); });
};

navigator.mediaDevices.getUserMedia({ video: { width: 1280, height: 960 }, audio: false })
  .then((stream) => { video.srcObject = stream; })
  .catch(() => { status.textContent = 'Camera not available. Check the browser permission.'; });

function capture() {
  let left = 3;
  show();
  countdown.hidden = false;
  countdown.textContent = left;

  const timer = setInterval(() => {
    left -= 1;
    if (left > 0) {
      countdown.textContent = left;
      return;
    }
    clearInterval(timer);
    countdown.hidden = true;

    // Crop the camera image to the canvas ratio (4:3) instead of stretching a 16:9 stream.
    const ctx = canvas.getContext('2d');
    const scale = Math.max(canvas.width / video.videoWidth, canvas.height / video.videoHeight);
    const sw = canvas.width / scale;
    const sh = canvas.height / scale;
    ctx.drawImage(video, (video.videoWidth - sw) / 2, (video.videoHeight - sh) / 2, sw, sh, 0, 0, canvas.width, canvas.height);
    ctx.drawImage(frame, 0, 0, canvas.width, canvas.height);
    video.hidden = true;
    canvas.hidden = false;
    show('retake', 'send');
  }, 1000);
}

buttons.shoot.addEventListener('click', capture);

buttons.retake.addEventListener('click', () => {
  canvas.hidden = true;
  video.hidden = false;
  capture();
});

buttons.send.addEventListener('click', async () => {
  show();
  status.textContent = 'Sending…';
  try {
    const response = await fetch('/upload.php', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name=csrf]').content,
      },
      body: JSON.stringify({ image: canvas.toDataURL('image/png') }),
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.message);
    status.textContent = 'Done! Check your inbox.';
    setTimeout(() => { window.location.href = '/'; }, 5000);
  } catch (error) {
    status.textContent = error.message || 'Something went wrong. Please try again.';
    show('retake', 'send');
  }
});
