// Small shared effects: confetti and a short toast. Both stay out of the way of touch
// (pointer-events: none) and confetti is skipped when the guest prefers reduced motion.
const Fx = (() => {
  const calm = () => 'still' in document.body.dataset || matchMedia('(prefers-reduced-motion: reduce)').matches;

  function confetti(x, y) {
    if (calm()) return;
    const canvas = document.createElement('canvas');
    canvas.className = 'confetti';
    canvas.width = innerWidth;
    canvas.height = innerHeight;
    document.body.append(canvas);
    const ctx = canvas.getContext('2d');
    const colors = getComputedStyle(document.body).getPropertyValue('--confetti').split(',').map((c) => c.trim());
    const parts = Array.from({ length: 110 }, (_, i) => {
      const angle = Math.random() * Math.PI * 2;
      const speed = 250 + Math.random() * 750;
      return {
        x, y, vx: Math.cos(angle) * speed, vy: Math.sin(angle) * speed - 380,
        w: 8 + Math.random() * 10, h: 5 + Math.random() * 6,
        spin: Math.random() * 6, vspin: (Math.random() - 0.5) * 14, color: colors[i % colors.length],
      };
    });
    const life = 2;
    let last = performance.now();
    let age = 0;
    requestAnimationFrame(function step(now) {
      const dt = Math.min(0.033, (now - last) / 1000);
      last = now;
      age += dt;
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      ctx.globalAlpha = Math.min(1, (life - age) * 2);
      for (const p of parts) {
        p.vy += 1500 * dt;
        p.vx *= 0.985;
        p.x += p.vx * dt;
        p.y += p.vy * dt;
        p.spin += p.vspin * dt;
        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.rotate(p.spin);
        ctx.fillStyle = p.color;
        ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h * Math.abs(Math.cos(p.spin * 1.3)) + 1);
        ctx.restore();
      }
      if (age < life) requestAnimationFrame(step); else canvas.remove();
    });
  }

  function toast(text) {
    document.querySelector('.toast')?.remove();
    const el = document.createElement('p');
    el.className = 'toast';
    el.setAttribute('role', 'status');
    el.textContent = text;
    document.body.append(el);
    setTimeout(() => el.remove(), 3600);
  }

  return { calm, confetti, toast };
})();
