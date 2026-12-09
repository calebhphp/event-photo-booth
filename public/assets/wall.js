// Photo wall: asks the server every 8 s which photos are approved.
// A new photo takes the big tile and the others slide to make room (FLIP: measure, reorder, animate the difference).
// When nothing new arrives, the big tile trades places with a small one so the wall is never a frozen picture.
// A photo taken off the wall by the team disappears on the next round.
(() => {
  const grid = document.getElementById('grid');
  const empty = document.getElementById('empty');
  const calm = 'still' in document.body.dataset || matchMedia('(prefers-reduced-motion: reduce)').matches;
  const tiles = new Map();
  grid.querySelectorAll('figure').forEach((figure) => tiles.set(figure.dataset.file, figure));
  let server = [...tiles.keys()]; // newest first, as the server sent it
  let quietRounds = 0;
  let featured = 0;

  function tile(file) {
    const figure = document.createElement('figure');
    figure.dataset.file = file;
    const img = new Image();
    img.src = `/photo.php?f=${encodeURIComponent(file)}`;
    img.alt = grid.dataset.alt;
    figure.append(img);
    return figure;
  }

  function show(order, fresh = []) {
    const before = new Map();
    tiles.forEach((figure, file) => before.set(file, figure.getBoundingClientRect()));
    tiles.forEach((figure, file) => {
      if (!order.includes(file)) { figure.remove(); tiles.delete(file); }
    });
    order.forEach((file) => {
      if (!tiles.has(file)) tiles.set(file, tile(file));
      grid.insertBefore(tiles.get(file), empty);
    });
    empty.hidden = order.length > 0;

    fresh.forEach((file) => {
      const figure = tiles.get(file);
      figure.dataset.new = grid.dataset.new;
      figure.classList.add('is-new');
      setTimeout(() => figure.classList.remove('is-new'), 12000);
    });
    if (calm) return;

    order.forEach((file, i) => {
      const figure = tiles.get(file);
      const from = before.get(file);
      const to = figure.getBoundingClientRect();
      if (!from) {
        figure.animate(
          [{ opacity: 0, transform: 'scale(.82) rotate(-3deg)' }, { opacity: 1, transform: 'none' }],
          { duration: 800, easing: 'cubic-bezier(.2,.9,.3,1.2)', delay: 250, fill: 'backwards' },
        );
        return;
      }
      const dx = from.left - to.left;
      const dy = from.top - to.top;
      const scale = from.width / to.width;
      if (Math.abs(dx) < 1 && Math.abs(dy) < 1 && Math.abs(scale - 1) < 0.01) return;
      figure.style.zIndex = scale < 1 ? 2 : 1; // the tile that grows travels on top
      figure.animate(
        [{ transform: `translate(${dx}px, ${dy}px) scale(${scale})` }, { transform: 'none' }],
        { duration: 1000, easing: 'cubic-bezier(.22,1,.36,1)', delay: i * 45, fill: 'backwards' },
      ).finished.then(() => { figure.style.zIndex = ''; }, () => {});
    });
  }

  async function refresh() {
    let photos;
    try {
      photos = (await (await fetch('/wall-data.php', { cache: 'no-store' })).json()).photos;
    } catch { return; } // offline: keep what is on screen

    if (photos.join() !== server.join()) {
      const fresh = photos.filter((file) => !server.includes(file));
      server = photos;
      quietRounds = 0;
      featured = 0;
      show(server, fresh);
      return;
    }
    quietRounds += 1;
    if (calm || server.length < 2 || quietRounds % 2) return;
    // Nothing new for two rounds: feature the next photo in the big tile.
    featured = (featured + 1) % server.length;
    const order = [...server];
    [order[0], order[featured]] = [order[featured], order[0]];
    show(order);
  }

  setInterval(refresh, 8000);
})();
