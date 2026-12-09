// Camera screen. One state at a time:
// camera -> countdown -> review -> sending -> sent | offline | error, plus nocamera.
const cfg = JSON.parse(document.getElementById('booth-config').textContent);
const $ = (id) => document.getElementById(id);
const source = $('source');
const canvas = $('shot');
const frame = $('frame');
const count = $('count');
const live = $('live');

let retakesLeft = cfg.retakesLeft;
let state = '';

function setState(next) {
  state = next;
  document.body.dataset.state = next;
  document.body.dataset.busy = ['countdown', 'sending', 'offline'].includes(next) ? '1' : '0';
  document.querySelectorAll('[data-panel]').forEach((panel) => { panel.hidden = panel.dataset.panel !== next; });

  const showsShot = ['review', 'sending', 'sent', 'offline', 'error'].includes(next);
  canvas.hidden = !showsShot;
  source.hidden = showsShot || next === 'nocamera';
  $('stage-nocam').hidden = next !== 'nocamera';
  frame.hidden = next === 'nocamera';
  $('stamp').hidden = next !== 'sent';
  $('saved').hidden = next !== 'offline';
  count.hidden = next !== 'countdown';
  $('code').hidden = ['nocamera', 'offline', 'error', 'sending'].includes(next);

  if (next === 'sent') {
    // Step 2 is done; the guest is now on step 3 (e-mail).
    const [one, two, three] = document.querySelectorAll('.steps__item');
    two.className = 'steps__item is-done';
    two.removeAttribute('aria-current');
    two.querySelector('.steps__n').innerHTML = one.querySelector('.steps__n').innerHTML;
    three.className = 'steps__item is-current';
    three.setAttribute('aria-current', 'step');
  }

  const heading = document.querySelector(`[data-panel="${next}"] h1`);
  heading.focus({ preventScroll: true });
  live.textContent = heading.textContent;
}

async function startCamera() {
  $('stage-starting').hidden = false;
  $('shoot').disabled = true;
  setState('camera');
  if (cfg.demo) {
    await source.decode().catch(() => {});
  } else {
    try {
      source.srcObject = await navigator.mediaDevices.getUserMedia({ video: { width: 1280, height: 960, facingMode: 'user' }, audio: false });
      await source.play();
    } catch {
      $('stage-starting').hidden = true;
      setState('nocamera');
      return;
    }
  }
  $('stage-starting').hidden = true;
  $('shoot').disabled = false;
}

function draw() {
  const ctx = canvas.getContext('2d');
  const w = source.videoWidth || source.naturalWidth || canvas.width;
  const h = source.videoHeight || source.naturalHeight || canvas.height;
  // Crop to 4:3 instead of stretching a 16:9 stream, and mirror so the photo matches the preview.
  const scale = Math.max(canvas.width / w, canvas.height / h);
  const sw = canvas.width / scale;
  const sh = canvas.height / scale;
  ctx.save();
  ctx.translate(canvas.width, 0);
  ctx.scale(-1, 1);
  ctx.drawImage(source, (w - sw) / 2, (h - sh) / 2, sw, sh, 0, 0, canvas.width, canvas.height);
  ctx.restore();
  ctx.drawImage(frame, 0, 0, canvas.width, canvas.height);
}

function showReview() {
  const retake = $('retake');
  retake.disabled = retakesLeft === 0;
  $('retake-note').textContent = retakesLeft === 0 ? cfg.strings.limit : cfg.strings.left.replace('{n}', retakesLeft);
  setState('review');
}

function countdown(from = 3) {
  setState('countdown');
  let left = from;
  const paint = () => {
    count.textContent = left;
    count.classList.remove('tick');
    void count.offsetWidth;
    count.classList.add('tick');
    live.textContent = cfg.strings.countSay.replace('{n}', left);
  };
  paint();
  const timer = setInterval(() => {
    left -= 1;
    if (left > 0) return paint();
    clearInterval(timer);
    draw();
    $('flash').classList.remove('go');
    void $('flash').offsetWidth;
    $('flash').classList.add('go');
    showReview();
  }, 1000);
}

function retake() {
  if (retakesLeft === 0) return;
  retakesLeft -= 1;
  // The server keeps the same count, so reloading the page does not give the retakes back.
  if (!cfg.demo) {
    fetch('/retake.php', { method: 'POST', headers: { 'X-CSRF-Token': document.querySelector('meta[name=csrf]').content } }).catch(() => {});
  }
  countdown();
}

let autoTimer;
function showSent() {
  setState('sent');
  let left = 20;
  const paint = () => { $('auto-note').textContent = cfg.strings.auto.replace('{n}', left); };
  paint();
  if (cfg.demo) return;
  autoTimer = setInterval(() => {
    left -= 1;
    if (left <= 0) { window.location.href = '/reset.php'; return; }
    paint();
  }, 1000);
}

let retryTimer;
function showOffline() {
  setState('offline');
  let left = 10;
  const paint = () => { $('retry-note').textContent = cfg.strings.retryIn.replace('{n}', left); };
  paint();
  clearInterval(retryTimer);
  if (cfg.demo) return;
  retryTimer = setInterval(() => {
    left -= 1;
    if (left <= 0) { retryQueued(); return; }
    paint();
  }, 1000);
}

async function retryQueued() {
  clearInterval(retryTimer);
  const waiting = await PhotoQueue.flush();
  if (waiting === 0) showSent(); else showOffline();
}

async function send() {
  if (cfg.demo) return showSent();
  setState('sending');
  const item = { token: cfg.token, image: canvas.toDataURL('image/png') };
  try {
    const result = await PhotoQueue.upload(item);
    if (result.ok) return showSent();
    $('error-text').textContent = result.message || cfg.strings.generic;
    setState('error');
  } catch {
    // No network: keep the photo on this device and retry until it goes through.
    await PhotoQueue.put(item);
    showOffline();
  }
}

$('shoot').addEventListener('click', () => countdown());
$('retake').addEventListener('click', retake);
$('send').addEventListener('click', send);
$('error-retry').addEventListener('click', send);
$('cam-retry').addEventListener('click', startCamera);
$('net-retry').addEventListener('click', retryQueued);
window.addEventListener('online', () => { if (state === 'offline') retryQueued(); });

(async () => {
  await startCamera();
  if (!cfg.demo || cfg.demoState === 'camera') return;
  // Demo states for screenshots.
  if (cfg.demoState === 'countdown') {
    setState('countdown');
    count.textContent = '2';
    return;
  }
  if (cfg.demoState === 'nocamera') return setState('nocamera');
  await frame.decode().catch(() => {});
  draw();
  ({ review: showReview, sent: showSent, offline: showOffline, sending: () => setState('sending'), error: () => setState('error') }[cfg.demoState] || showReview)();
})();
