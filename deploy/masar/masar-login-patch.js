/* ============================================================================
   مسار — تحسين الدخول بأسلوب الموارد البشرية (بدون بصمة)
   - بطاقة «مرحبًا مجددًا» على الجهاز المحفوظ + «دخول سريع» بلا رمز
   - إخفاء زر البصمة/الوجه
   - طمأنة «تذكّر هذا الجهاز» في خطوة الرمز
   - صفحة «الأجهزة الموثوقة» في قائمة الحساب (عرض/إزالة/خروج من الكل)
   دفاعي بالكامل: أي خطأ يترك شاشة الدخول الأصلية كما هي.
   قابل للإلغاء بإزالة سطر <script> واحد.
   ============================================================================ */
(function () {
  'use strict';
  if (window.__MX_LOGIN_PATCH__) return; window.__MX_LOGIN_PATCH__ = 1;

  var LS = window.localStorage;
  function devTok() { try { return LS.getItem('masar_dev') || ''; } catch (e) { return ''; } }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
  function rpc(fn) { /* pre-auth call; args after fn */
    var args = Array.prototype.slice.call(arguments, 1);
    if (typeof window.call === 'function') return window.call.apply(null, [fn].concat(args));
    return Promise.reject(new Error('rpc unavailable'));
  }
  function arpc(fn) { /* authed call via app's api() */
    var args = Array.prototype.slice.call(arguments, 1);
    if (typeof window.api === 'function') return window.api.apply(null, [fn].concat(args));
    return Promise.reject(new Error('api unavailable'));
  }
  function finishLogin(r) {
    try {
      if (typeof window.afterLogin === 'function') { window.afterLogin(r); return; }
      if (r && r.token) { try { LS.setItem('masar_token', r.token); if (r.device) LS.setItem('masar_dev', r.device); } catch (e) {} location.reload(); }
    } catch (e) { if (r && r.token) { try { LS.setItem('masar_token', r.token); } catch (x) {} location.reload(); } }
  }

  /* ---------- CSS: إخفاء البصمة دائماً + تنسيق بطاقة الترحيب ---------- */
  function injectCSS() {
    if (document.getElementById('mxLoginCSS')) return;
    var st = document.createElement('style'); st.id = 'mxLoginCSS';
    st.textContent =
      '#pkBtn,.em-pk{display:none!important}' +
      '.mx-wb{display:flex;flex-direction:column;gap:14px;margin:2px 0 4px}' +
      '.mx-wb-id{display:flex;align-items:center;gap:12px;background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.10);border-radius:16px;padding:14px 14px}' +
      '.mx-wb-av{width:52px;height:52px;border-radius:50%;flex:none;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:22px;color:#13264a;background:linear-gradient(135deg,#f0d79a,#d9ad5e)}' +
      '.mx-wb-id b{display:block;font-size:17px;font-weight:900;line-height:1.3}' +
      '.mx-wb-id small{display:block;font-size:12.5px;opacity:.72;margin-top:2px}' +
      '.mx-wb-hi{font-size:12.5px;opacity:.7;margin-bottom:1px}' +
      '.mx-note{font-size:12.5px;opacity:.72;margin-top:8px;display:flex;gap:7px;align-items:flex-start;line-height:1.7}' +
      '.mx-dev-row{display:flex;align-items:center;gap:12px;padding:12px;border:1px solid var(--line,rgba(0,0,0,.12));border-radius:14px;margin-bottom:9px}' +
      '.mx-dev-ic{width:40px;height:40px;border-radius:11px;flex:none;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#2563eb,#13264a);color:#fff;font-size:17px}' +
      '.mx-dev-row.cur .mx-dev-ic{background:linear-gradient(135deg,#f0d79a,#d9ad5e);color:#13264a}' +
      '.mx-dev-row b{font-size:14.5px;font-weight:800}' +
      '.mx-dev-row small{display:block;font-size:12px;opacity:.68;margin-top:2px}' +
      '.mx-badge{display:inline-block;font-size:11px;font-weight:800;color:#13264a;background:#f0d79a;border-radius:999px;padding:1px 9px;margin-inline-start:6px;vertical-align:middle}' +
      '.mx-rm{margin-inline-start:auto;border:1px solid var(--rose,#dc2626);color:var(--rose,#dc2626);background:transparent;border-radius:10px;padding:7px 13px;font-size:13px;font-weight:700;cursor:pointer}' +
      '.mx-rm[disabled]{opacity:.5;cursor:default}';
    (document.head || document.documentElement).appendChild(st);
  }

  /* ---------- بطاقة «مرحبًا مجددًا» ---------- */
  var welcomeTried = false;
  function enhanceLogin() {
    injectCSS();
    var box = document.getElementById('emIn');
    if (!box) return;
    // hide biometric button if present
    var pk = document.getElementById('pkBtn'); if (pk) pk.style.display = 'none';
    // reassurance on code step
    var emB = document.getElementById('emB');
    if (emB && !emB.querySelector('.mx-note')) {
      var sub = emB.querySelector('.em-sub');
      var note = document.createElement('div'); note.className = 'mx-note';
      note.innerHTML = '<i class="fa-solid fa-shield-halved" style="margin-top:2px;color:#d9ad5e"></i><span>سيُحفظ هذا الجهاز بعد الدخول، فلا يُطلب منك الرمز في المرة القادمة. لا تفعّل هذا على جهاز مشترك.</span>';
      if (sub && sub.parentNode) sub.parentNode.insertBefore(note, sub); else emB.appendChild(note);
    }
    // welcome-back card (only once, only if a saved device token exists)
    if (welcomeTried || document.getElementById('mxWelcome')) return;
    var dev = devTok(); if (!dev) return;
    welcomeTried = true;
    rpc('deviceHello', dev).then(function (h) {
      if (!h || !h.ok) { try { /* expired/invalid: drop stale token so normal login shows */ } catch (e) {} return; }
      var cur = document.getElementById('emIn'); if (!cur || document.getElementById('mxWelcome')) return;
      var emA = document.getElementById('emA');
      var intro = cur.firstElementChild; // the "أهلاً بك" heading block
      var subs = cur.querySelectorAll(':scope > .em-sub');
      var card = document.createElement('div');
      card.id = 'mxWelcome'; card.className = 'mx-wb';
      var initial = esc((String(h.name || '؟').replace(/^(د|أ|م|م\.)\s*/, '').charAt(0)) || '؟');
      card.innerHTML =
        '<div><div class="mx-wb-hi">مرحبًا مجددًا 👋</div>' +
        '<div class="mx-wb-id"><span class="mx-wb-av">' + initial + '</span><div style="min-width:0"><b>' + esc(h.name || '') + '</b><small dir="ltr" style="text-align:start">' + esc(h.masked || '') + '</small></div></div></div>' +
        '<button type="button" class="btn pri" id="mxQuick" style="justify-content:center;font-size:16px"><i class="fa-solid fa-right-to-bracket"></i> دخول سريع</button>' +
        '<div class="em-sub"><a href="#" id="mxOther">الدخول بحساب آخر</a><a href="#" id="mxForget">نسيان هذا الجهاز</a></div>' +
        '<div class="mx-note"><i class="fa-solid fa-shield-halved" style="margin-top:2px;color:#d9ad5e"></i><span>هذا الجهاز محفوظ لحسابك، فلا يلزمك رمز البريد. إن كان مشتركًا فاضغط «نسيان هذا الجهاز».</span></div>';
      cur.insertBefore(card, cur.firstChild);
      // collapse the standard form to keep focus on one clear action
      if (intro && intro !== card) intro.style.display = 'none';
      if (emA) emA.style.display = 'none';
      Array.prototype.forEach.call(subs, function (s) { s.style.display = 'none'; });

      var quick = document.getElementById('mxQuick');
      quick.onclick = function () {
        quick.disabled = true; quick.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> جارٍ الدخول…';
        rpc('deviceLogin', devTok()).then(function (r) { finishLogin(r); }).catch(function (e) {
          quick.disabled = false; quick.innerHTML = '<i class="fa-solid fa-right-to-bracket"></i> دخول سريع';
          if (typeof window.toast === 'function') window.toast((e && e.message) || 'تعذّر الدخول السريع');
          // token likely expired → fall back to normal login
          showOther();
        });
      };
      function showOther() {
        var c = document.getElementById('mxWelcome'); if (c) c.remove();
        if (intro) intro.style.display = '';
        if (emA) emA.style.display = '';
        Array.prototype.forEach.call(subs, function (s) { s.style.display = ''; });
        var E = document.getElementById('emE2'); if (E) { try { E.focus(); } catch (e) {} }
      }
      document.getElementById('mxOther').onclick = function (e) { e.preventDefault(); showOther(); };
      document.getElementById('mxForget').onclick = function (e) {
        e.preventDefault();
        try { LS.removeItem('masar_dev'); } catch (x) {}
        if (typeof window.toast === 'function') window.toast('نُسي هذا الجهاز على هذا المتصفح');
        showOther();
      };
    }).catch(function () { /* silent: keep normal login */ });
  }

  /* ---------- صفحة «الأجهزة الموثوقة» ---------- */
  function devicesModal() {
    var overlay = typeof window.modal === 'function';
    var html = '<h3><i class="fa-solid fa-shield-halved" style="background:linear-gradient(135deg,#f0d79a,#d9ad5e);color:#13264a"></i> الأجهزة الموثوقة</h3>' +
      '<p class="muted" style="margin-top:0">الأجهزة التي تدخل منها بدون رمز. أزِل أي جهاز لا تعرفه أو فقدته.</p>' +
      '<div id="mxDevList"><div class="loading" style="padding:20px;text-align:center"><i class="fa-solid fa-circle-notch fa-spin"></i></div></div>' +
      '<div class="row" style="margin-top:12px"><button class="btn" id="mxDevAllOut" style="color:var(--rose,#dc2626)"><i class="fa-solid fa-power-off"></i> تسجيل الخروج من كل الأجهزة</button><button class="btn" data-close>إغلاق</button></div>';
    var m = overlay ? window.modal(html, true) : fallbackModal(html);
    var listEl = m.querySelector('#mxDevList');
    function fdate(iso) { if (!iso) return '—'; try { return new Date(iso).toLocaleDateString('ar', { year: 'numeric', month: 'short', day: 'numeric' }); } catch (e) { return '—'; } }
    function load() {
      arpc('deviceList', devTok()).then(function (list) {
        if (!list || !list.length) { listEl.innerHTML = '<p class="muted" style="text-align:center;padding:14px">لا توجد أجهزة محفوظة.</p>'; return; }
        listEl.innerHTML = list.map(function (d) {
          var lbl = d.label || 'جهاز موثوق';
          return '<div class="mx-dev-row' + (d.current ? ' cur' : '') + '">' +
            '<span class="mx-dev-ic"><i class="fa-solid ' + (d.current ? 'fa-mobile-screen' : 'fa-shield-halved') + '"></i></span>' +
            '<div style="min-width:0"><b>' + esc(lbl) + (d.current ? '<span class="mx-badge">هذا الجهاز</span>' : '') + '</b>' +
            '<small>آخر دخول ' + fdate(d.lastSeen) + ' · يبقى محفوظًا حتى ' + fdate(d.expires) + '</small></div>' +
            '<button class="mx-rm" data-rm="' + esc(d.id) + '">إزالة</button></div>';
        }).join('');
        listEl.querySelectorAll('[data-rm]').forEach(function (b) {
          b.onclick = function () {
            b.disabled = true; b.textContent = '...';
            arpc('deviceForgetOne', b.getAttribute('data-rm')).then(function () {
              if (typeof window.toast === 'function') window.toast('أُزيل الجهاز');
              load();
            }).catch(function (e) { b.disabled = false; b.textContent = 'إزالة'; if (window.toast) window.toast((e && e.message) || 'تعذّر'); });
          };
        });
      }).catch(function (e) { listEl.innerHTML = '<p class="muted" style="text-align:center;padding:14px">' + esc((e && e.message) || 'تعذّر تحميل الأجهزة') + '</p>'; });
    }
    var allOut = m.querySelector('#mxDevAllOut');
    if (allOut) allOut.onclick = function () {
      allOut.disabled = true;
      arpc('deviceForgetAll').then(function () {
        try { LS.removeItem('masar_dev'); } catch (x) {}
        if (typeof window.logout === 'function') window.logout(); else location.reload();
      }).catch(function (e) { allOut.disabled = false; if (window.toast) window.toast((e && e.message) || 'تعذّر'); });
    };
    load();
  }
  function fallbackModal(html) {
    var ov = document.createElement('div');
    ov.style.cssText = 'position:fixed;inset:0;z-index:99999;background:rgba(8,18,38,.6);display:flex;align-items:center;justify-content:center;padding:18px';
    var card = document.createElement('div');
    card.style.cssText = 'background:#fff;color:#13264a;max-width:440px;width:100%;border-radius:18px;padding:22px;max-height:88vh;overflow:auto;direction:rtl;font-family:Tajawal,sans-serif';
    card.innerHTML = html; ov.appendChild(card); document.body.appendChild(ov);
    ov.addEventListener('click', function (e) { if (e.target === ov || e.target.closest('[data-close]')) ov.remove(); });
    return card;
  }

  /* ---------- إدراج «الأجهزة الموثوقة» في قائمة الحساب ---------- */
  function enhanceAccountMenu(dd) {
    if (!dd || dd.querySelector('#mxDevMenu')) return;
    var prof = dd.querySelector('[data-m="profile"]');
    var btn = document.createElement('button');
    btn.className = 'ddi'; btn.id = 'mxDevMenu';
    btn.innerHTML = '<i class="fa-solid fa-shield-halved"></i>الأجهزة الموثوقة';
    btn.onclick = function (e) { e.stopPropagation(); if (typeof window.closeDD === 'function') window.closeDD(); devicesModal(); };
    if (prof && prof.parentNode) prof.parentNode.insertBefore(btn, prof.nextSibling);
    else dd.insertBefore(btn, dd.firstChild);
  }

  /* ---------- مراقبة التغييرات ---------- */
  var mo = new MutationObserver(function () {
    try {
      if (document.getElementById('emIn')) enhanceLogin();
      var dd = document.querySelector('.dd [data-m="profile"]');
      if (dd) enhanceAccountMenu(dd.closest('.dd'));
    } catch (e) { /* never break the app */ }
  });
  function boot() {
    injectCSS();
    try { if (document.getElementById('emIn')) enhanceLogin(); } catch (e) {}
    try { mo.observe(document.body, { childList: true, subtree: true }); } catch (e) {}
  }
  if (document.readyState !== 'loading') boot(); else document.addEventListener('DOMContentLoaded', boot);
})();
