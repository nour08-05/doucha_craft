/* main.js — Doucha's Craft */
document.addEventListener('DOMContentLoaded', function () {
  initStickyHeader();
  initMobileMenu();
  initScrollReveal();
  initSearchIcon();
  updateAccountNav();
  if (typeof updateBadge === 'function') updateBadge();
});
 
function initStickyHeader() {
  var h = document.querySelector('header');
  if (!h) return;
  window.addEventListener('scroll', function () {
    h.classList.toggle('scrolled', window.scrollY > 50);
  });
}
 
function initMobileMenu() {
  var hi = document.querySelector('.header-inner');
  if (!hi) return;
  var btn = document.createElement('button');
  btn.className = 'hamburger';
  btn.setAttribute('aria-label', 'Menu');
  btn.innerHTML = '<span></span><span></span><span></span>';
  hi.appendChild(btn);
  var nav = document.querySelector('nav');
  btn.addEventListener('click', function () {
    btn.classList.toggle('open');
    nav.classList.toggle('nav-open');
    document.body.classList.toggle('no-scroll');
  });
  nav.querySelectorAll('a').forEach(function (a) {
    a.addEventListener('click', function () {
      btn.classList.remove('open');
      nav.classList.remove('nav-open');
      document.body.classList.remove('no-scroll');
    });
  });
}
 
function initScrollReveal() {
  var els = document.querySelectorAll('.product-card,.feature-card,.section-header');
  if (!window.IntersectionObserver) return;
  var obs = new IntersectionObserver(function (entries) {
    entries.forEach(function (e) {
      if (e.isIntersecting) { e.target.classList.add('revealed'); obs.unobserve(e.target); }
    });
  }, { threshold: .1 });
  els.forEach(function (el) { el.classList.add('reveal-hidden'); obs.observe(el); });
}
 
function initSearchIcon() {
  var nav = document.querySelector('nav');
  if (!nav) return;
  var wrap = document.createElement('div');
  wrap.className = 'search-icon-wrap';
  wrap.innerHTML =
    '<button id="srch-btn" aria-label="Rechercher"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></button>' +
    '<div class="search-flyout" id="srch-flyout"><input type="text" id="srch-input" placeholder="Rechercher..." autocomplete="off"><button id="srch-go">→</button></div>';
 
  var panier = nav.querySelector('a[href="panier.html"]');
  if (panier && panier.nextSibling) nav.insertBefore(wrap, panier.nextSibling);
  else if (panier) panier.after(wrap);
  else nav.appendChild(wrap);
 
  var btn = document.getElementById('srch-btn'),
      flyout = document.getElementById('srch-flyout'),
      input = document.getElementById('srch-input'),
      go = document.getElementById('srch-go'),
      open = false;
 
  function openS() { open = true; flyout.classList.add('open'); btn.classList.add('active'); setTimeout(function () { input.focus(); }, 150); }
  function closeS() { open = false; flyout.classList.remove('open'); btn.classList.remove('active'); input.value = ''; removeSugg(); }
  function doSearch() { var q = input.value.trim(); if (q.length >= 2) window.location.href = 'recherche.html?q=' + encodeURIComponent(q); }
 
  btn.addEventListener('click', function (e) { e.stopPropagation(); if (open) closeS(); else openS(); });
  go.addEventListener('click', doSearch);
  input.addEventListener('keydown', function (e) { if (e.key === 'Enter') doSearch(); if (e.key === 'Escape') closeS(); });
  document.addEventListener('click', function (e) { if (!wrap.contains(e.target)) closeS(); });
 
  var debT;
  input.addEventListener('input', function () {
    clearTimeout(debT);
    var q = input.value.trim();
    if (q.length < 2) { removeSugg(); return; }
    debT = setTimeout(function () {
      fetch('php/search.php?q=' + encodeURIComponent(q) + '&limit=5')
        .then(function (r) { return r.json(); })
        .then(function (d) { showSugg(d.results || [], q); })
        .catch(function () {});
    }, 300);
  });
 
  function showSugg(res, q) {
    removeSugg();
    if (!res.length) return;
    var box = document.createElement('div');
    box.id = 'srch-sugg';
    box.style.cssText = 'position:absolute;top:100%;left:0;right:0;background:white;border-radius:0 0 12px 12px;box-shadow:0 8px 24px rgba(0,0,0,.12);z-index:2000;overflow:hidden;margin-top:2px';
    res.forEach(function (r) {
      var a = document.createElement('a');
      a.href = 'produit.html';
      a.style.cssText = 'display:flex;align-items:center;gap:.7rem;padding:.65rem 1rem;text-decoration:none;color:inherit;border-bottom:1px solid #f5f0fa;transition:background .15s';
      a.onmouseover = function () { this.style.background = '#f9f5ff'; };
      a.onmouseout = function () { this.style.background = ''; };
      a.innerHTML =
        '<img src="' + escH(r.image || '') + '" style="width:34px;height:34px;border-radius:6px;object-fit:cover;background:#f5f0fa" onerror="this.style.display=\'none\'">' +
        '<div style="flex:1;min-width:0"><div style="font-size:.83rem;font-weight:600;color:#2d1b4e;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + r.name + '</div></div>' +
        '<span style="font-size:.8rem;font-weight:700;color:#6b3fa0;white-space:nowrap">' + r.price_fmt + '</span>';
      box.appendChild(a);
    });
    var footer = document.createElement('div');
    footer.style.cssText = 'padding:.55rem 1rem;text-align:center;background:#f9f5ff';
    footer.innerHTML = '<a href="recherche.html?q=' + encodeURIComponent(q) + '" style="font-size:.78rem;color:#6b3fa0;text-decoration:none;font-weight:500">Voir tous les résultats →</a>';
    box.appendChild(footer);
    flyout.style.position = 'relative';
    flyout.appendChild(box);
  }
 
  function removeSugg() { var s = document.getElementById('srch-sugg'); if (s) s.remove(); }
  function escH(s) { return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
}
 
/* ✅ updateAccountNav — avec menu déroulant + déconnexion */
async function updateAccountNav() {
  var link = document.querySelector('.nav-compte');
  if (!link) return;
  try {
    var fd = new FormData();
    fd.append('action', 'check');
    var r = await fetch('php/auth.php', { method: 'POST', body: fd });
    var d = await r.json();
 
    if (d.success) {
      var prenom = d.name.split(' ')[0];
 
      /* Créer un wrapper avec bouton + menu déroulant */
      var wrap = document.createElement('div');
      wrap.id = 'nav-user-wrap';
      wrap.style.cssText = 'position:relative;display:inline-block;';
 
      wrap.innerHTML =
        '<button id="nav-user-btn" style="' +
          'background:var(--primary,#c49a6c);color:white;border:none;border-radius:20px;' +
          'padding:.38rem 1rem;cursor:pointer;font-size:.85rem;font-weight:600;' +
          'display:flex;align-items:center;gap:.4rem;transition:opacity .2s' +
        '">' +
          '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">' +
            '<path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>' +
          '</svg>' +
          prenom +
          '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="margin-left:2px"><polyline points="6 9 12 15 18 9"/></svg>' +
        '</button>' +
        '<div id="nav-user-menu" style="' +
          'display:none;position:absolute;top:calc(100% + 8px);right:0;' +
          'background:white;border-radius:12px;box-shadow:0 8px 28px rgba(0,0,0,.13);' +
          'min-width:170px;z-index:3000;overflow:hidden;border:1px solid #f0eaf8' +
        '">' +
          '<div style="padding:.65rem 1rem .4rem;border-bottom:1px solid #f5f0fa">' +
            '<div style="font-size:.8rem;font-weight:700;color:#2d1b4e">' + d.name + '</div>' +
            '<div style="font-size:.72rem;color:#999;margin-top:.1rem">' + (d.email || '') + '</div>' +
          '</div>' +
          '<a href="mon-compte.html" id="nav-menu-compte" style="' +
            'display:flex;align-items:center;gap:.6rem;padding:.65rem 1rem;' +
            'font-size:.85rem;color:#333;text-decoration:none;transition:background .15s' +
          '">' +
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' +
              '<path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/>' +
            '</svg>' +
            'Mon espace' +
          '</a>' +
          '<button id="nav-menu-logout" style="' +
            'width:100%;text-align:left;display:flex;align-items:center;gap:.6rem;' +
            'padding:.65rem 1rem;font-size:.85rem;color:#e74c3c;background:none;' +
            'border:none;border-top:1px solid #f5f0fa;cursor:pointer;transition:background .15s' +
          '">' +
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' +
              '<path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>' +
            '</svg>' +
            'Se déconnecter' +
          '</button>' +
        '</div>';
 
      /* Remplacer le lien "Mon Compte" par le widget */
      link.replaceWith(wrap);
 
      /* Toggle menu */
      var menuBtn = document.getElementById('nav-user-btn');
      var menu = document.getElementById('nav-user-menu');
 
      menuBtn.addEventListener('click', function (e) {
        e.stopPropagation();
        var isOpen = menu.style.display === 'block';
        menu.style.display = isOpen ? 'none' : 'block';
      });
 
      /* Hover styles */
      document.getElementById('nav-menu-compte').addEventListener('mouseover', function () { this.style.background = '#f9f5ff'; });
      document.getElementById('nav-menu-compte').addEventListener('mouseout', function () { this.style.background = ''; });
      document.getElementById('nav-menu-logout').addEventListener('mouseover', function () { this.style.background = '#fff5f5'; });
      document.getElementById('nav-menu-logout').addEventListener('mouseout', function () { this.style.background = ''; });
 
      /* Fermer si clic ailleurs */
      document.addEventListener('click', function () {
        if (menu) menu.style.display = 'none';
      });
 
      /* Déconnexion */
      document.getElementById('nav-menu-logout').addEventListener('click', function () {
        doLogoutGlobal();
      });
    }
  } catch (e) {}
}
 
/* ✅ Fonction de déconnexion globale (utilisable depuis n'importe quelle page) */
window.doLogoutGlobal = async function () {
  try {
    var fd = new FormData();
    fd.append('action', 'logout');
    await fetch('php/auth.php', { method: 'POST', body: fd });
  } catch (e) {}
  window.location.href = 'index.html';
};
 
/* Toast notifications */
var _toastWrap;
window.showToast = function (msg, type, dur) {
  type = type || 'success';
  dur = dur || 3000;
  if (!_toastWrap) {
    _toastWrap = document.createElement('div');
    _toastWrap.id = 'toast-container';
    document.body.appendChild(_toastWrap);
  }
  var t = document.createElement('div');
  t.className = 'toast toast-' + type;
  var icons = { success: '✓', error: '✕', info: 'ℹ', warning: '⚠' };
  t.innerHTML =
    '<span class="toast-icon">' + (icons[type] || '✓') + '</span>' +
    '<span class="toast-msg">' + msg + '</span>' +
    '<button class="toast-close" onclick="this.parentElement.remove()">×</button>';
  _toastWrap.appendChild(t);
  requestAnimationFrame(function () { t.classList.add('show'); });
  setTimeout(function () { t.classList.remove('show'); setTimeout(function () { t.remove(); }, 400); }, dur);
};