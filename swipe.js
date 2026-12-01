'use strict';

function setupHeaderSwipe(header, links, current) {
  if (!header || links.length < 2 || current < 0) return;

  const swipeLockThreshold = 16;
  const swipeCommitThreshold = 60;
  let startX = null;
  let startY = null;
  let pointerId = null;
  let horizontal = false;
  let locked = false;
  let suppressClick = false;

  const reset = () => {
    startX = null;
    startY = null;
    pointerId = null;
    horizontal = false;
    locked = false;
  };
  header.style.touchAction = 'pan-y';
  header.addEventListener('dragstart', event => {
    if (event.target.closest('.heading a')) event.preventDefault();
  });
  header.addEventListener('pointerdown', event => {
    if (event.pointerType === 'mouse' && event.button !== 0) return;
    if (pointerId !== null) return;
    if (event.target.closest('#toc, #settings-panel, button, input, textarea, select, [role="button"], .no-swipe')) return;
    if (event.target.isContentEditable || event.target.closest('canvas, table')) return;
    const link = event.target.closest('a');
    if (link && !link.matches('.heading a')) return;
    pointerId = event.pointerId;
    startX = event.clientX;
    startY = event.clientY;
    suppressClick = false;
    // Capture immediately, as on Pekosoft. Keep ordinary logo clicks on the link.
    const captureTarget = link || header;
    if (typeof captureTarget.setPointerCapture === 'function') {
      try { captureTarget.setPointerCapture(pointerId); } catch (_) {}
    }
  });
  header.addEventListener('pointermove', event => {
    if (startX === null || event.pointerId !== pointerId) return;
    const dx = event.clientX - startX;
    const dy = event.clientY - startY;
    if (!locked && (Math.abs(dx) >= swipeLockThreshold || Math.abs(dy) >= swipeLockThreshold)) {
      locked = true;
      horizontal = Math.abs(dx) > Math.abs(dy);
    }
    if (horizontal) event.preventDefault();
  });
  header.addEventListener('pointerup', event => {
    if (startX === null || event.pointerId !== pointerId) return;
    const dx = event.clientX - startX;
    const dy = event.clientY - startY;
    const committed = horizontal && Math.abs(dx) > Math.abs(dy) && Math.abs(dx) >= swipeCommitThreshold;
    suppressClick = horizontal;
    reset();
    if (committed) {
      localStorage.removeItem('global.site_play_active');
      window.location.href = links[(current + (dx < 0 ? 1 : -1) + links.length) % links.length].href;
    }
  });
  header.addEventListener('click', event => {
    if (suppressClick && event.detail !== 0) {
      event.preventDefault();
      event.stopPropagation();
      suppressClick = false;
    }
  }, true);
  for (const name of ['pointercancel', 'lostpointercapture']) {
    header.addEventListener(name, event => { if (event.pointerId === pointerId) reset(); });
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const header = document.querySelector('.top-heading');
  if (header) {
    const links = Array.from(document.querySelectorAll('#toc a[href]'));
    const home = header.querySelector('.heading a[href="/"]');
    if (home && !links.some(link => new URL(link.href).pathname === '/')) links.unshift(home);

    const normalize = path => path.replace(/\/index(?:\.php)?\/?$/, '/').replace(/\.php$/, '').replace(/\/$/, '') || '/';
    const aliases = {
      '/event': '/events',
      '/event-entry': '/events',
      '/release': '/releases',
      '/releases_details': '/releases',
      '/releases_grid': '/releases',
      '/disco': '/releases',
      '/disco_details': '/releases',
      '/disco_grid': '/releases',
      '/disco_table': '/releases'
    };
    const path = normalize(window.location.pathname);
    const currentPath = aliases[path] || path;
    const selected = links.findIndex(link => link.hasAttribute('aria-current'));
    const current = selected >= 0 ? selected : links.findIndex(link => {
      const url = new URL(link.href);
      if (normalize(url.pathname) !== currentPath) return false;
      for (const [key, value] of url.searchParams) {
        if (new URLSearchParams(window.location.search).get(key) !== value) return false;
      }
      return !url.search && (currentPath !== '/' || !new URLSearchParams(window.location.search).has('brand')) || !!url.search;
    });

    setupHeaderSwipe(header, links, current);
  }
  const artistHeader = document.querySelector('#artist-heading');
  const artistLinks = Array.from(document.querySelectorAll('#artist-swipe-pages a[href]'));
  const currentArtist = artistLinks.findIndex(link => link.hasAttribute('aria-current'));
  setupHeaderSwipe(artistHeader, artistLinks, currentArtist);
  const releaseHeader = document.querySelector('#release-heading');
  const releaseLinks = Array.from(document.querySelectorAll('#release-swipe-pages a[href]'));
  const currentRelease = releaseLinks.findIndex(link => link.hasAttribute('aria-current'));
  setupHeaderSwipe(releaseHeader, releaseLinks, currentRelease);
});
