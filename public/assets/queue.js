// Photos that could not be uploaded (no network) wait here, in IndexedDB on the kiosk itself.
// Every kiosk page loads this file, so the queue keeps draining while the next guests use the booth.
const PhotoQueue = (() => {
  const open = () => new Promise((resolve, reject) => {
    const req = indexedDB.open('booth', 1);
    req.onupgradeneeded = () => req.result.createObjectStore('pending', { keyPath: 'token' });
    req.onsuccess = () => resolve(req.result);
    req.onerror = () => reject(req.error);
  });
  const run = async (mode, fn) => {
    const db = await open();
    return new Promise((resolve, reject) => {
      const req = fn(db.transaction('pending', mode).objectStore('pending'));
      req.onsuccess = () => resolve(req.result);
      req.onerror = () => reject(req.error);
    });
  };

  const csrf = () => document.querySelector('meta[name=csrf]').content;

  // Resolves with the server's answer. Rejects with a TypeError when there is no network.
  async function upload(item) {
    const response = await fetch('/upload.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf() },
      body: JSON.stringify(item),
    });
    const result = await response.json().catch(() => ({}));
    return { ok: response.ok, status: response.status, ...result };
  }

  async function badge() {
    const el = document.getElementById('queue-badge');
    if (!el) return;
    const n = (await run('readonly', (s) => s.count()).catch(() => 0)) || 0;
    el.hidden = n === 0;
    el.querySelector('span').textContent = `${n} foto(s) aguardando conexão`;
  }

  async function flush() {
    const items = await run('readonly', (s) => s.getAll()).catch(() => []);
    for (const item of items) {
      try {
        const result = await upload(item);
        // Sent, or refused for good (4xx): either way it leaves the queue. 5xx stays for the next round.
        if (result.status < 500) await run('readwrite', (s) => s.delete(item.token));
      } catch { break; }
    }
    await badge();
    return (await run('readonly', (s) => s.count()).catch(() => 0)) || 0;
  }

  const put = (item) => run('readwrite', (s) => s.put(item)).then(badge);

  window.addEventListener('online', flush);
  setInterval(flush, 15000);
  flush();

  return { put, flush, upload };
})();
