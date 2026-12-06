/* Souta.co - swipeable photo carousel (Instagram-style).
 * Touch: native swipe (scroll-snap). Desktop: arrows + mouse drag.
 * Usage: initCarousels(scope?)  /  SoutaCarousel.build(images, alt) -> element */
(function () {
  function init(root) {
    if (root.dataset.ready) return;
    root.dataset.ready = '1';
    var track = root.querySelector('.carousel-track');
    if (!track) return;
    var n = track.children.length;
    if (n < 2) return;

    var dots  = root.querySelectorAll('.carousel-dots .dot');
    var count = root.querySelector('.carousel-count');
    var prev  = root.querySelector('.carousel-btn.prev');
    var next  = root.querySelector('.carousel-btn.next');
    var idx = 0;

    function current() { return Math.round(track.scrollLeft / (track.clientWidth || 1)); }
    function update() {
      for (var i = 0; i < dots.length; i++) dots[i].classList.toggle('active', i === idx);
      if (count) count.textContent = (idx + 1) + '/' + n;
      if (prev) prev.disabled = idx === 0;
      if (next) next.disabled = idx === n - 1;
    }
    function go(i) {
      i = Math.max(0, Math.min(n - 1, i));
      track.scrollTo({ left: i * track.clientWidth, behavior: 'smooth' });
    }

    track.addEventListener('scroll', function () {
      var i = current();
      if (i !== idx && i >= 0 && i < n) { idx = i; update(); }
    }, { passive: true });

    if (prev) prev.addEventListener('click', function (e) { e.stopPropagation(); go(current() - 1); });
    if (next) next.addEventListener('click', function (e) { e.stopPropagation(); go(current() + 1); });

    /* Mouse drag (touch/pen use native swipe) */
    var down = false, moved = false, startX = 0, startLeft = 0, startIdx = 0;
    track.addEventListener('pointerdown', function (e) {
      if (e.pointerType !== 'mouse' || e.button !== 0) return;
      down = true; moved = false; startX = e.clientX; startLeft = track.scrollLeft; startIdx = current();
      track.style.scrollSnapType = 'none';
      track.classList.add('dragging');
      try { track.setPointerCapture(e.pointerId); } catch (err) {}
    });
    track.addEventListener('pointermove', function (e) {
      if (!down) return;
      var dx = e.clientX - startX;
      if (Math.abs(dx) > 5) moved = true;
      track.scrollLeft = startLeft - dx;
    });
    function endDrag(e) {
      if (!down) return;
      down = false;
      track.classList.remove('dragging');
      track.style.scrollSnapType = '';
      var dx = e.clientX - startX;
      var target = Math.abs(dx) > 40 ? startIdx + (dx < 0 ? 1 : -1) : startIdx;
      go(target);
    }
    track.addEventListener('pointerup', endDrag);
    track.addEventListener('pointercancel', endDrag);
    /* a drag must not count as a click (would open the item modal) */
    track.addEventListener('click', function (e) {
      if (moved) { e.stopPropagation(); e.preventDefault(); moved = false; }
    }, true);

    update();
  }

  function initCarousels(scope) {
    (scope || document).querySelectorAll('.carousel').forEach(init);
    fixBroken(scope);
  }

  function el(tag, cls) { var e = document.createElement(tag); if (cls) e.className = cls; return e; }

  /* Same structure as renderCarousel() in item_helpers.php, built from JS (item modal). */
  function build(images, alt) {
    var wrap = el('div', 'carousel');
    var track = el('div', 'carousel-track');
    images.forEach(function (src, i) {
      var s = el('div', 'carousel-slide');
      var img = document.createElement('img');
      img.src = src; img.draggable = false;
      img.alt = (alt || '') + (images.length > 1 ? ' - photo ' + (i + 1) : '');
      s.appendChild(img); track.appendChild(s);
    });
    wrap.appendChild(track);
    if (images.length > 1) {
      var p = el('button', 'carousel-btn prev'); p.type = 'button'; p.setAttribute('aria-label', 'Previous photo'); p.innerHTML = '&#8249;';
      var nx = el('button', 'carousel-btn next'); nx.type = 'button'; nx.setAttribute('aria-label', 'Next photo'); nx.innerHTML = '&#8250;';
      var d = el('div', 'carousel-dots');
      images.forEach(function () { d.appendChild(el('span', 'dot')); });
      var c = el('span', 'carousel-count'); c.textContent = '1/' + images.length;
      wrap.appendChild(p); wrap.appendChild(nx); wrap.appendChild(d); wrap.appendChild(c);
    }
    init(wrap);
    return wrap;
  }

  /* A photo file that is missing on the server shows a tidy placeholder instead of a broken-image icon */
  function placeholder(img) {
    if (!img || !img.parentNode) return;
    var ph = document.createElement('div');
    ph.className = 'img-missing';
    ph.innerHTML = '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-8 8"/></svg><span>Photo unavailable</span>';
    img.replaceWith(ph);
  }
  function fixBroken(scope) {   // images that already failed before this script ran
    (scope || document).querySelectorAll('.carousel-slide img').forEach(function (img) {
      if (img.complete && img.naturalWidth === 0) placeholder(img);
    });
  }
  document.addEventListener('error', function (e) {   // images that fail later (lazy-loaded, popup)
    var img = e.target;
    if (img && img.tagName === 'IMG' && img.closest && img.closest('.carousel-slide')) placeholder(img);
  }, true);

  window.initCarousels = initCarousels;
  window.SoutaCarousel = { init: init, build: build };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { initCarousels(); });
  else initCarousels();
})();
