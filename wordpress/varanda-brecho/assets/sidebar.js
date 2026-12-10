(() => {
  'use strict';
  const sidebar = document.querySelector('#store-sidebar');
  const toggle = document.querySelector('.sidebar-toggle');
  const closer = document.querySelector('.sidebar-close');
  const backdrop = document.querySelector('.sidebar-backdrop');
  const shell = document.querySelector('.site-shell');
  if (!sidebar || !toggle || !closer || !backdrop || !shell) return;
  const mobile = matchMedia('(max-width: 960px)');
  document.documentElement.classList.add('sidebar-ready');
  function setOpen(open, restore = true) {
    const active = mobile.matches && open;
    sidebar.classList.toggle('is-open', active);
    document.body.classList.toggle('sidebar-open', active);
    toggle.setAttribute('aria-expanded', String(active));
    backdrop.hidden = !active;
    shell.inert = active;
    sidebar.inert = mobile.matches && !active;
    if (active) { sidebar.setAttribute('role', 'dialog'); sidebar.setAttribute('aria-modal', 'true'); closer.focus(); }
    else { sidebar.removeAttribute('role'); sidebar.removeAttribute('aria-modal'); if (restore && mobile.matches) toggle.focus(); }
  }
  toggle.addEventListener('click', () => setOpen(true));
  closer.addEventListener('click', () => setOpen(false));
  backdrop.addEventListener('click', () => setOpen(false));
  sidebar.addEventListener('click', e => { if (e.target.closest('a[href]') && mobile.matches) setOpen(false); });
  document.addEventListener('keydown', e => {
    if (!sidebar.classList.contains('is-open')) return;
    if (e.key === 'Escape') { e.preventDefault(); setOpen(false); }
    if (e.key === 'Tab') {
      const items = Array.from(sidebar.querySelectorAll('a[href],button:not(:disabled),summary')).filter(el=>el.getClientRects().length && el.checkVisibility?.() !== false);
      const first=items[0],last=items[items.length-1];
      if (!first) return;
      if (e.shiftKey && document.activeElement===first) { e.preventDefault(); last.focus(); }
      if (!e.shiftKey && document.activeElement===last) { e.preventDefault(); first.focus(); }
    }
  });
  mobile.addEventListener('change', () => setOpen(false, false));
  setOpen(false, false);
})();
