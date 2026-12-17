(() => {
  'use strict';
  document.querySelectorAll('[data-campaign-carousel]').forEach(root => {
    const slides = Array.from(root.querySelectorAll('[data-campaign-slide]'));
    const controls = root.querySelector('[data-campaign-controls]');
    if (slides.length < 2 || !controls) return;
    const dots = Array.from(controls.querySelectorAll('[data-campaign-dot]'));
    const prev = controls.querySelector('[data-campaign-prev]');
    const next = controls.querySelector('[data-campaign-next]');
    const status = controls.querySelector('[data-campaign-status]');
    if (!prev || !next || !status || dots.length !== slides.length) return;
    let current = 0;
    function show(index, announce = true) {
      current = (index + slides.length) % slides.length;
      slides.forEach((slide, i) => { slide.hidden = i !== current; });
      dots.forEach((dot, i) => {
        if (i === current) dot.setAttribute('aria-current', 'true');
        else dot.removeAttribute('aria-current');
      });
      if (announce) {
        const title = slides[current].querySelector('h2');
        status.textContent = 'Campanha ' + (current + 1) + ' de ' + slides.length + (title ? ': ' + title.textContent : '');
      }
    }
    prev.addEventListener('click', () => show(current - 1));
    next.addEventListener('click', () => show(current + 1));
    dots.forEach((dot, i) => dot.addEventListener('click', () => show(i)));
    controls.addEventListener('keydown', event => {
      const key = event.key;
      if (key === 'ArrowLeft' || key === 'ArrowRight' || key === 'Home' || key === 'End') {
        event.preventDefault();
        show(key === 'Home' ? 0 : key === 'End' ? slides.length - 1 : current + (key === 'ArrowLeft' ? -1 : 1));
        if (event.target.closest('[data-campaign-dot]')) dots[current].focus();
      }
    });
    // No auto-rotation: customers can read each campaign without timing pressure.
    show(0, false);
    root.classList.add('is-enhanced');
    controls.hidden = false;
  });
})();
