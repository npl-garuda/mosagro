(() => {
  const root = document.querySelector('[data-partners-slider]');
  if (!root) return;
  const viewport = root.querySelector('[data-partners-viewport]');
  const track = root.querySelector('[data-partners-track]');
  if (!viewport || !track) return;
  const originals = Array.from(track.children);
  if (originals.length < 2) return;
  const visibleCount = () => window.matchMedia('(min-width: 800px)').matches ? 5 : 3;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let gapSize = 0;
  let itemWidth = 0;
  let setWidth = 0;
  let offset = 0;
  let speed = 0.35;
  let paused = false;
  let dragging = false;
  let dragStartX = 0;
  let dragStartOffset = 0;
  let lastX = 0;
  let lastT = 0;
  let velocity = 0;
  let moved = false;
  let raf = 0;
  const apply = () => {
    if (setWidth > 0) {
      while (offset <= -setWidth) offset += setWidth;
      while (offset > 0) offset -= setWidth;
    }
    track.style.transform = `translate3d(${offset}px,0,0)`;
  };
  const layout = () => {
    const styles = getComputedStyle(track);
    gapSize = parseFloat(styles.columnGap || styles.gap) || 0;
    const visible = visibleCount();
    const totalGap = gapSize * Math.max(visible - 1, 0);
    itemWidth = (viewport.clientWidth - totalGap) / visible;
    Array.from(track.children).forEach((item) => {
      item.style.flex = `0 0 ${itemWidth}px`;
      item.style.width = `${itemWidth}px`;
    });
    setWidth = originals.length * (itemWidth + gapSize);
    apply();
  };
  const cloneSet = () => {
    originals.forEach((item) => {
      const clone = item.cloneNode(true);
      clone.setAttribute('aria-hidden', 'true');
      track.appendChild(clone);
    });
  };
  const tick = (now) => {
    if (!dragging && !paused && !reduceMotion) {
      offset -= speed;
      apply();
    } else if (!dragging && Math.abs(velocity) > 0.02) {
      offset += velocity;
      velocity *= 0.95;
      apply();
    } else if (!dragging) {
      velocity = 0;
    }
    raf = window.requestAnimationFrame(tick);
  };
  const onPointerDown = (e) => {
    if (e.pointerType === 'mouse' && e.button !== 0) return;
    dragging = true;
    moved = false;
    paused = true;
    velocity = 0;
    dragStartX = e.clientX;
    dragStartOffset = offset;
    lastX = e.clientX;
    lastT = performance.now();
    viewport.setPointerCapture?.(e.pointerId);
  };
  const onPointerMove = (e) => {
    if (!dragging) return;
    const dx = e.clientX - dragStartX;
    if (Math.abs(dx) > 4) moved = true;
    const now = performance.now();
    const dt = Math.max(now - lastT, 1);
    velocity = (e.clientX - lastX) / dt * 16;
    lastX = e.clientX;
    lastT = now;
    offset = dragStartOffset + dx;
    apply();
  };
  const onPointerUp = (e) => {
    if (!dragging) return;
    dragging = false;
    try { viewport.releasePointerCapture?.(e.pointerId); } catch (_) {}
    window.setTimeout(() => { paused = false; }, 1200);
  };
  viewport.addEventListener('pointerdown', onPointerDown);
  viewport.addEventListener('pointermove', onPointerMove);
  viewport.addEventListener('pointerup', onPointerUp);
  viewport.addEventListener('pointercancel', onPointerUp);
  viewport.addEventListener('pointerleave', (e) => {
    if (dragging) onPointerUp(e);
  });
  root.addEventListener('mouseenter', () => { if (!dragging) paused = true; });
  root.addEventListener('mouseleave', () => { if (!dragging) paused = false; });
  document.addEventListener('visibilitychange', () => {
    paused = document.hidden || dragging;
  });
  window.addEventListener('resize', layout);
  cloneSet();
  layout();
  raf = window.requestAnimationFrame(tick);
})();
