/**
 * ZestFlow - Landing page hero slider
 * Auto-advances on an interval, pauses on hover/focus/hidden tab, supports dots, arrows,
 * keyboard (left/right) and touch swipe. No autoplay for prefers-reduced-motion users.
 */
document.addEventListener('DOMContentLoaded', () => {
  const slider = document.querySelector('.hero-slider');
  if (!slider) return;

  const slides = Array.from(slider.querySelectorAll('.hero-slide'));
  const dots = Array.from(slider.querySelectorAll('.hero-dot'));
  if (slides.length < 2) return;

  const interval = parseInt(slider.dataset.interval, 10) || 6000;
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  slider.style.setProperty('--hero-interval', interval + 'ms');
  if (reduceMotion) slider.classList.add('is-static');

  let current = 0;
  let timer = null;
  let paused = false;

  const restartDotFill = (dot) => {
    // Re-trigger the CSS width transition so the progress bar restarts from zero
    dot.classList.remove('is-active');
    void dot.offsetWidth;
    dot.classList.add('is-active');
  };

  const show = (index) => {
    const next = (index + slides.length) % slides.length;

    slides.forEach((slide, i) => {
      const active = i === next;
      slide.classList.toggle('is-active', active);
      slide.setAttribute('aria-hidden', active ? 'false' : 'true');
      // Only the visible slide's buttons are reachable by keyboard
      slide.querySelectorAll('a, button').forEach((el) => {
        if (active) el.removeAttribute('tabindex');
        else el.setAttribute('tabindex', '-1');
      });
    });

    dots.forEach((dot, i) => {
      dot.classList.remove('is-active');
      dot.setAttribute('aria-selected', i === next ? 'true' : 'false');
    });
    restartDotFill(dots[next]);

    current = next;
  };

  const stop = () => {
    clearInterval(timer);
    timer = null;
  };

  const start = () => {
    stop();
    if (reduceMotion || paused) return;
    timer = setInterval(() => show(current + 1), interval);
  };

  const go = (index) => {
    show(index);
    start(); // a manual change resets the countdown
  };

  // Dots & arrows
  dots.forEach((dot) => dot.addEventListener('click', () => go(parseInt(dot.dataset.slide, 10))));
  slider.querySelectorAll('.hero-arrow').forEach((btn) =>
    btn.addEventListener('click', () => go(current + parseInt(btn.dataset.dir, 10)))
  );

  // Pause while the pointer or keyboard focus is inside the hero
  const pause = () => { paused = true; slider.classList.add('is-paused'); stop(); };
  const resume = () => { paused = false; slider.classList.remove('is-paused'); restartDotFill(dots[current]); start(); };
  slider.addEventListener('mouseenter', pause);
  slider.addEventListener('mouseleave', resume);
  slider.addEventListener('focusin', pause);
  slider.addEventListener('focusout', (e) => { if (!slider.contains(e.relatedTarget)) resume(); });

  // Don't rotate in a background tab
  document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));

  // Keyboard
  slider.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowLeft') go(current - 1);
    if (e.key === 'ArrowRight') go(current + 1);
  });

  // Touch swipe
  let touchX = null;
  slider.addEventListener('touchstart', (e) => { touchX = e.touches[0].clientX; }, { passive: true });
  slider.addEventListener('touchend', (e) => {
    if (touchX === null) return;
    const dx = e.changedTouches[0].clientX - touchX;
    if (Math.abs(dx) > 45) go(current + (dx < 0 ? 1 : -1));
    touchX = null;
  });

  show(0);
  start();
});
