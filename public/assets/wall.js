// Photo wall: asks the server every 8 s which photos are approved and redraws only when the list changes.
// A photo taken off the wall by the team disappears on the next round.
(() => {
  const grid = document.getElementById('grid');
  const empty = document.getElementById('empty');
  const current = () => [...grid.querySelectorAll('figure')].map((f) => f.dataset.file);

  async function refresh() {
    let photos;
    try {
      photos = (await (await fetch('/wall-data.php', { cache: 'no-store' })).json()).photos;
    } catch { return; } // offline: keep what is on screen
    const before = current();
    if (photos.join() === before.join()) return;
    grid.querySelectorAll('figure').forEach((f) => f.remove());
    photos.forEach((file) => {
      const figure = document.createElement('figure');
      figure.dataset.file = file;
      if (!before.includes(file)) figure.className = 'is-new';
      const img = new Image();
      img.src = `/photo.php?f=${encodeURIComponent(file)}`;
      img.alt = grid.dataset.alt;
      figure.append(img);
      grid.insertBefore(figure, empty);
    });
    empty.hidden = photos.length > 0;
  }

  setInterval(refresh, 8000);
})();
