/* Menu Aksesibilitas (Ctrl+U) */
(function () {
  'use strict';
  var KEY = 'a11y_settings', root = document.documentElement;
  var st = {};
  try { st = JSON.parse(localStorage.getItem(KEY)) || {}; } catch (e) {}
  var save = function () { try { localStorage.setItem(KEY, JSON.stringify(st)); } catch (e) {} };

  var ic = {
    voice: '<path d="M11 3h2v18h-2zM7 7h2v10H7zM3 10h2v4H3zM15 6h2v12h-2zM19 9h2v6h-2z"/>',
    plus: '<path d="M2 20V8h12v12h-4v-8H8v8zM12 4h10v3h-3.5v13h-3V7H12z"/>',
    minus: '<path d="M2 20V8h12v12h-4v-8H8v8zM14 4h8v3h-2.5v13h-3V7H14z" transform="scale(.9) translate(1 2)"/>',
    gray: '<path d="M10 2C7 7 4 10 4 14a6 6 0 0012 0c0-4-3-7-6-12z"/><path d="M17 8c-1 1.700-2 3-2 4.500a4 4 0 008 0c0-1.500-1-2.800-2-4.500z" opacity=".5" transform="translate(-1 3)"/>',
    contrast: '<path d="M12 2a10 10 0 100 20 10 10 0 000-20zm0 2v16a8 8 0 010-16z"/>',
    img: '<path d="M3 3l18 18-1.400 1.400L17.200 20H5a2 2 0 01-2-2V6.800L1.600 5.400zM21 18.200L5.800 3H19a2 2 0 012 2zM8 13l-2 3h8z"/>',
    align: '<path d="M3 5h18v2H3zM3 10h12v2H3zM3 15h18v2H3zM3 20h10v2H3z" transform="translate(0 -2)"/>',
    font: '<path d="M9 4h2l6 16h-2.500l-1.500-4H7.500L6 20H4zm-1 10h5L10.500 7z"/>',
    lh: '<path d="M8 5h14v2H8zM8 11h14v2H8zM8 17h14v2H8zM4 3L1 7h2v10H1l3 4 3-4H5V7h2z"/>',
    pause: '<path d="M6 2h12v2c0 3-2 5-4 6 2 1 4 3 4 6v2H6v-2c0-3 2-5 4-6-2-1-4-3-4-6z"/>',
    cursor: '<path d="M5 2l14 8-6 2 4 8-3 1-4-8-5 4z"/>',
    ls: '<path d="M8 3h8v2h-3v8h-2V5H8zM3 17l3-3v2h12v-2l3 3-3 3v-2H6v2z"/>'
  };
  var svg = function (k) { return '<svg viewBox="0 0 24 24" aria-hidden="true">' + ic[k] + '</svg>'; };

  var fab = document.createElement('button');
  fab.id = 'a11y-fab'; fab.type = 'button';
  fab.setAttribute('aria-label', 'Menu Aksesibilitas (Ctrl+U)');
  fab.innerHTML = '<svg viewBox="0 0 24 24" width="30" height="30" fill="#fff"><circle cx="12" cy="4" r="2"/><path d="M19 13v-2c-1.500 0-3.100-.4-4.300-1.200l-1.300-.9c-.4-.3-.9-.5-1.400-.5-.7 0-1.300.4-1.700.9L7 12.500c-.3.500-.1 1.100.4 1.400l2.100 1.200V20h2v-5.500l-1.100-.6 1.300-1.500c1.300 1 3.100 1.600 4.800 1.600zM5 15a5 5 0 009 3h-2.100A3 3 0 117 15z"/></svg>';

  var items = [
    ['voice', 'Mode Suara', 'voice'], ['plus', 'Perbesar Teks', 'plus'], ['minus', 'Perkecil Teks', 'minus'],
    ['gray', 'Skala Abu - Abu', 'gray'], ['contrast', 'Kontras+', 'contrast'], ['img', 'Sembunyikan Gambar', 'hideimg'],
    ['align', 'Rata Tulisan', 'align'], ['font', 'Tulisan Dapat Dibaca', 'readable'], ['lh', 'Tinggi Garis', 'lh'],
    ['pause', 'Animasi Dijeda', 'pause'], ['cursor', 'Kursor', 'cursor'], ['ls', 'Spasi Teks', 'ls']
  ];
  var panel = document.createElement('div');
  panel.id = 'a11y-panel'; panel.setAttribute('role', 'dialog'); panel.setAttribute('aria-label', 'Menu Aksesibilitas');
  panel.innerHTML = '<div class="a11y-head"><span>Menu Aksesibilitas (CTRL+U)</span><button type="button" class="a11y-close" aria-label="Tutup">&#10005;</button></div>' +
    '<div class="a11y-body"><div class="a11y-lang"><i>ID</i>Bahasa Indonesia (Indonesian)</div><div class="a11y-grid">' +
    items.map(function (i) { return '<button type="button" class="a11y-btn" data-k="' + i[2] + '">' + svg(i[0]) + '<span>' + i[1] + '</span><small></small></button>'; }).join('') +
    '</div><button type="button" class="a11y-reset">Atur Ulang</button></div>';
  // Dipasang di <html> agar tidak terkena zoom/filter body
  root.appendChild(fab); root.appendChild(panel);

  var cycles = { align: ['', 'left', 'center', 'right'], cursor: [0, 1], lh: [0, 1], ls: [0, 1] };
  var alignLbl = { '': '', left: 'Kiri', center: 'Tengah', right: 'Kanan' };

  /* Ukuran teks: skala tiap elemen teks */
  var sized = [];
  function applyScale() {
    var s = 1 + (st.scale || 0) * 0.1;
    if (!sized.length && s === 1) return;
    document.querySelectorAll('body *').forEach(function (el) {
      if (panel.contains(el) || /^(SCRIPT|STYLE|SVG|PATH|IMG|BR)$/i.test(el.tagName)) return;
      var hasText = Array.prototype.some.call(el.childNodes, function (n) { return n.nodeType === 3 && n.textContent.trim(); });
      if (!hasText && el.dataset.a11yFs === undefined) return;
      if (el.dataset.a11yFs === undefined) { el.dataset.a11yFs = parseFloat(getComputedStyle(el).fontSize); sized.push(el); }
      el.style.setProperty('font-size', (el.dataset.a11yFs * s) + 'px', s === 1 ? '' : 'important');
      if (s === 1) { el.style.removeProperty('font-size'); }
    });
  }

  /* Mode suara */
  var lastEl;
  function speak(text) {
    if (!('speechSynthesis' in window) || !text) return;
    speechSynthesis.cancel();
    var u = new SpeechSynthesisUtterance(text.trim().slice(0, 600));
    u.lang = 'id-ID'; speechSynthesis.speak(u);
  }
  function onOver(e) {
    if (!st.voice || panel.contains(e.target) && !e.target.closest('.a11y-btn')) return;
    var el = e.target.closest('a,button,h1,h2,h3,h4,h5,h6,p,li,label,td,th,span,img,input');
    if (!el || el === lastEl) return;
    if (lastEl) lastEl.classList.remove('a11y-speaking');
    lastEl = el; el.classList.add('a11y-speaking');
    speak(el.getAttribute('aria-label') || el.alt || el.placeholder || el.innerText || el.textContent);
  }
  document.addEventListener('mouseover', onOver);
  document.addEventListener('focusin', onOver);

  function render() {
    root.classList.toggle('a11y-gray', !!st.gray);
    root.classList.toggle('a11y-contrast', !!st.contrast);
    root.classList.toggle('a11y-hideimg', !!st.hideimg);
    root.classList.toggle('a11y-readable', !!st.readable);
    root.classList.toggle('a11y-lh', !!st.lh);
    root.classList.toggle('a11y-ls', !!st.ls);
    root.classList.toggle('a11y-pause', !!st.pause);
    root.classList.toggle('a11y-cursor', !!st.cursor);
    ['left', 'center', 'right'].forEach(function (a) { root.classList.toggle('a11y-align-' + a, st.align === a); });
    panel.querySelectorAll('.a11y-btn').forEach(function (b) {
      var k = b.dataset.k, on = k === 'plus' ? st.scale > 0 : k === 'minus' ? st.scale < 0 : !!st[k];
      b.classList.toggle('active', on); b.setAttribute('aria-pressed', on);
      var sm = b.querySelector('small');
      sm.textContent = k === 'align' ? alignLbl[st.align || ''] : (k === 'plus' || k === 'minus') && st.scale ? (100 + st.scale * 10) + '%' : '';
    });
    save();
  }

  panel.addEventListener('click', function (e) {
    if (e.target.closest('.a11y-close')) return toggle(false);
    if (e.target.closest('.a11y-reset')) {
      st = {}; sized.forEach(function (el) { el.style.removeProperty('font-size'); });
      speechSynthesis && speechSynthesis.cancel(); render(); return;
    }
    var b = e.target.closest('.a11y-btn'); if (!b) return;
    var k = b.dataset.k;
    if (k === 'plus') { st.scale = Math.min((st.scale || 0) + 1, 5); applyScale(); }
    else if (k === 'minus') { st.scale = Math.max((st.scale || 0) - 1, -3); applyScale(); }
    else if (k === 'align') { var c = cycles.align, i = c.indexOf(st.align || ''); st.align = c[(i + 1) % c.length]; }
    else { st[k] = !st[k]; if (k === 'voice') { if (st.voice) speak('Mode suara aktif'); else speechSynthesis && speechSynthesis.cancel(); } }
    render();
  });

  function toggle(open) {
    open = open === undefined ? !panel.classList.contains('open') : open;
    panel.classList.toggle('open', open);
    if (open) panel.querySelector('.a11y-close').focus(); else fab.focus();
  }
  fab.addEventListener('click', function () { toggle(); });
  document.addEventListener('keydown', function (e) {
    if (e.ctrlKey && (e.key === 'u' || e.key === 'U')) { e.preventDefault(); toggle(); }
    else if (e.key === 'Escape' && panel.classList.contains('open')) toggle(false);
  });

  render();
  if (st.scale) { if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', applyScale); else applyScale(); }
})();
