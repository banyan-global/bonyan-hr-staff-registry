/* ============================================================================
   مسار — تحسين واجهة الدخول (بأسلوب الموارد البشرية، بدون بصمة)
   يحافظ على واجهة مسار كما هي ويحسّن لوحة الدخول فقط:
   - بطاقة «مرحبًا مجددًا» على الجهاز الموثوق + «دخول سريع» بلا رمز
   - فاصل «أو» ثم «الدخول بالباركود على الجهاز» + «تسجيل جديد»
   - إخفاء زر البصمة/الوجه
   - طمأنة «تذكّر هذا الجهاز» في خطوة الرمز
   - صفحة «الأجهزة الموثوقة» في قائمة الحساب
   دفاعي بالكامل: أي خطأ يترك شاشة الدخول الأصلية كما هي.
   قابل للإلغاء بإزالة سطر <script> واحد.
   ============================================================================ */
(function () {
  'use strict';
  if (window.__MX_LOGIN_PATCH__) return; window.__MX_LOGIN_PATCH__ = 1;

  var LS = window.localStorage;
  function devTok() { try { return LS.getItem('masar_dev') || ''; } catch (e) { return ''; } }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
  function rpc(fn) { var a = Array.prototype.slice.call(arguments, 1); return (typeof window.call === 'function') ? window.call.apply(null, [fn].concat(a)) : Promise.reject(new Error('rpc')); }
  function arpc(fn) { var a = Array.prototype.slice.call(arguments, 1); return (typeof window.api === 'function') ? window.api.apply(null, [fn].concat(a)) : Promise.reject(new Error('api')); }
  function finishLogin(r) {
    try { if (typeof window.afterLogin === 'function') { window.afterLogin(r); return; } } catch (e) {}
    try { if (r && r.token) { LS.setItem('masar_token', r.token); if (r.device) LS.setItem('masar_dev', r.device); } } catch (e) {}
    location.reload();
  }
  function toast(t) { try { if (typeof window.toast === 'function') return window.toast(t); } catch (e) {} }
  function goRegister() {
    try { if (typeof window.go === 'function') { window.go('register'); return; } } catch (e) {}
    var a = document.querySelector('[data-go="register"]'); if (a) { a.click(); return; }
    try { location.href = 'register.html'; } catch (e) {}
  }
  function openQr() {
    try { if (typeof window.qrLoginModal === 'function') { window.qrLoginModal(); return; } } catch (e) {}
    toast('الدخول بالباركود غير متاح حالياً');
  }

  /* ---------- CSS ---------- */
  function injectCSS() {
    if (document.getElementById('mxLoginCSS')) return;
    var st = document.createElement('style'); st.id = 'mxLoginCSS';
    st.textContent =
      '#pkBtn,.em-pk{display:none!important}' +
      '#mxW .mx-hi{color:#9fb6c4;font-size:13px;font-weight:700;margin-bottom:9px}' +
      '#mxW .mx-id{display:flex;align-items:center;gap:13px;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.02));border:1px solid rgba(214,171,87,.22);border-radius:18px;padding:14px 15px;margin-bottom:16px}' +
      '#mxW .mx-av{width:56px;height:56px;border-radius:50%;flex:none;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:23px;color:#fff;background:linear-gradient(135deg,#1f9f82,#13304a);box-shadow:0 0 0 3px rgba(214,171,87,.28)}' +
      '#mxW .mx-nm{color:#f1e7cf;font-size:17.5px;font-weight:900;line-height:1.2}' +
      '#mxW .mx-em{color:#93a7b5;font-size:12.5px;direction:ltr;margin-top:3px;text-align:right}' +
      '#mxW .mx-trust{display:inline-flex;align-items:center;gap:5px;margin-top:7px;font-size:11px;font-weight:800;color:#3fc79e;background:rgba(47,174,143,.12);border:1px solid rgba(47,174,143,.32);border-radius:999px;padding:2px 10px}' +
      '#mxW .mx-quick{width:100%;border:none;border-radius:15px;padding:15px;font-family:inherit;font-weight:800;font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:9px;color:#13264a;background:linear-gradient(180deg,#f3e2b2,#d9ad5e);box-shadow:0 12px 26px rgba(201,162,95,.32)}' +
      '#mxW .mx-quick[disabled]{opacity:.7;cursor:default}' +
      '.mx-links{display:flex;justify-content:space-between;margin-top:13px}' +
      '.mx-links a{display:inline-flex;align-items:center;gap:6px;color:#9fb3c2;font-size:12.5px;font-weight:700;text-decoration:none;cursor:pointer;transition:.15s}' +
      '.mx-links a:hover{color:#e6c784}' +
      '.mx-or{display:flex;align-items:center;gap:12px;margin:17px 0;color:#6f8593;font-size:12px}' +
      '.mx-or:before,.mx-or:after{content:"";flex:1;height:1px;background:linear-gradient(90deg,transparent,rgba(255,255,255,.15),transparent)}' +
      '.mx-qr{width:100%;border-radius:14px;padding:13px;font-family:inherit;font-weight:700;font-size:14px;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:9px;color:#dfe9ef;background:rgba(255,255,255,.035);border:1px solid #2b3e4a;transition:.15s}' +
      '.mx-qr:hover{border-color:rgba(214,171,87,.55);color:#f1e7cf}' +
      '.mx-reg{display:block;text-align:center;margin-top:15px;color:#9fb3c2;font-size:13px;text-decoration:none;cursor:pointer}' +
      '.mx-reg b{color:#e6c784;font-weight:800}' +
      '.mx-note{display:flex;gap:7px;align-items:flex-start;color:#8ea3b0;font-size:12.5px;line-height:1.7;margin-top:12px}' +
      '.mx-note .i{color:#d6ab57;margin-top:1px}' +
      '.mx-dev-row{display:flex;align-items:center;gap:12px;background:rgba(255,255,255,.03);border:1px solid rgba(255,255,255,.09);border-radius:14px;padding:12px;margin-bottom:9px}' +
      '.mx-dev-ic{width:40px;height:40px;border-radius:11px;flex:none;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#2563eb,#13264a);color:#fff;font-size:17px}' +
      '.mx-dev-row.cur .mx-dev-ic{background:linear-gradient(135deg,#f0d99b,#d6ab57);color:#13264a}' +
      '.mx-dev-row b{color:#f1e7cf;font-size:14px;font-weight:800}' +
      '.mx-dev-row small{display:block;color:#8097a4;font-size:11.5px;margin-top:2px}' +
      '.mx-badge{display:inline-block;font-size:10.5px;font-weight:800;color:#13264a;background:#f0d99b;border-radius:999px;padding:1px 8px;margin-inline-start:6px;vertical-align:middle}' +
      '.mx-rm{margin-inline-start:auto;border:1px solid #6b3a3a;color:#e0726a;background:transparent;border-radius:10px;padding:7px 12px;font-size:12.5px;font-weight:700;cursor:pointer;font-family:inherit}' +
      '.mx-rm[disabled]{opacity:.5}' +
      '.mx-qrbtn{width:100%;border-radius:14px;padding:13px;font-family:inherit;font-weight:700;font-size:14px;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:9px;color:#dfe9ef;background:rgba(255,255,255,.035);border:1px solid #2b3e4a;margin-top:12px;transition:.15s}' +
      '.mx-qrbtn:hover{border-color:rgba(214,171,87,.55);color:#f1e7cf}';
    (document.head || document.documentElement).appendChild(st);
  }

  /* ---------- login screen ---------- */
  var welcomeTried = false;
  function enhanceLogin() {
    injectCSS();
    var box = document.getElementById('emIn');
    if (!box) return;
    var pk = document.getElementById('pkBtn'); if (pk) pk.style.display = 'none';

    // code step reassurance
    var emB = document.getElementById('emB');
    if (emB && !emB.querySelector('.mx-note')) {
      var sub = emB.querySelector('.em-sub');
      var note = document.createElement('div'); note.className = 'mx-note';
      note.innerHTML = '<i class="fa-solid fa-shield-halved i"></i><span>سيُحفظ هذا الجهاز بعد الدخول، فلا يُطلب منك الرمز في المرة القادمة. لا تفعّله على جهاز مشترك.</span>';
      if (sub && sub.parentNode) sub.parentNode.insertBefore(note, sub); else emB.appendChild(note);
    }

    // add QR option to the normal (new-device) email view, once
    var emA = document.getElementById('emA');
    if (emA && !document.getElementById('mxQrNew') && !document.getElementById('mxW')) {
      var qb = document.createElement('button');
      qb.id = 'mxQrNew'; qb.type = 'button'; qb.className = 'mx-qrbtn';
      qb.innerHTML = '<i class="fa-solid fa-qrcode"></i> الدخول بالباركود على الجهاز';
      qb.onclick = openQr;
      emA.appendChild(qb);
    }

    // welcome-back card on trusted device
    if (welcomeTried || document.getElementById('mxW')) return;
    var dev = devTok(); if (!dev) return;
    welcomeTried = true;
    rpc('deviceHello', dev).then(function (h) {
      if (!h || !h.ok) return;
      var cur = document.getElementById('emIn'); if (!cur || document.getElementById('mxW')) return;
      var emA2 = document.getElementById('emA');
      var subs = cur.querySelectorAll(':scope > .em-sub');
      var hidden = [];
      Array.prototype.forEach.call(cur.children, function (ch) {
        if (ch.id === 'mxW') return;
        if (ch === emA2 || ch.classList.contains('em-sub') || (ch.querySelector && ch.querySelector('h2'))) { hidden.push([ch, ch.style.display]); ch.style.display = 'none'; }
      });
      var initial = esc((String(h.name || '؟').replace(/^(د|أ|م|م\.)\s*/, '').charAt(0)) || '؟');
      var card = document.createElement('div'); card.id = 'mxW';
      card.innerHTML =
        '<div class="mx-hi">مرحبًا مجددًا 👋</div>' +
        '<div class="mx-id"><span class="mx-av">' + initial + '</span><div style="min-width:0">' +
          '<div class="mx-nm">' + esc(h.name || '') + '</div><div class="mx-em">' + esc(h.masked || '') + '</div>' +
          '<span class="mx-trust"><i class="fa-solid fa-shield-halved"></i> جهاز موثوق</span></div></div>' +
        '<button class="mx-quick" id="mxQuick"><i class="fa-solid fa-right-to-bracket"></i> دخول سريع</button>' +
        '<div class="mx-links"><a id="mxOther"><i class="fa-regular fa-user"></i> حساب آخر</a><a id="mxForget"><i class="fa-solid fa-xmark"></i> نسيان هذا الجهاز</a></div>' +
        '<div class="mx-or">أو</div>' +
        '<button class="mx-qr" id="mxQr"><i class="fa-solid fa-qrcode"></i> الدخول بالباركود على الجهاز</button>' +
        '<a class="mx-reg" id="mxReg">موظف جديد؟ <b>سجّل الآن</b></a>';
      cur.insertBefore(card, cur.firstChild);

      function restore() {
        var c = document.getElementById('mxW'); if (c) c.remove();
        hidden.forEach(function (p) { p[0].style.display = p[1] || ''; });
        var E = document.getElementById('emE2'); if (E) { try { E.focus(); } catch (e) {} }
      }
      var quick = document.getElementById('mxQuick');
      quick.onclick = function () {
        quick.disabled = true; quick.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> جارٍ الدخول…';
        rpc('deviceLogin', devTok()).then(finishLogin).catch(function (e) {
          quick.disabled = false; quick.innerHTML = '<i class="fa-solid fa-right-to-bracket"></i> دخول سريع';
          toast((e && e.message) || 'تعذّر الدخول السريع'); restore();
        });
      };
      document.getElementById('mxOther').onclick = function (e) { e.preventDefault(); restore(); };
      document.getElementById('mxForget').onclick = function (e) { e.preventDefault(); try { LS.removeItem('masar_dev'); } catch (x) {} toast('نُسي هذا الجهاز على هذا المتصفح'); restore(); };
      document.getElementById('mxQr').onclick = openQr;
      document.getElementById('mxReg').onclick = function (e) { e.preventDefault(); goRegister(); };
    }).catch(function () {});
  }

  /* ---------- trusted-devices panel ---------- */
  function devicesModal() {
    var html = '<h3><i class="fa-solid fa-shield-halved" style="background:linear-gradient(135deg,#f0d99b,#d6ab57);color:#13264a"></i> الأجهزة الموثوقة</h3>' +
      '<p class="muted" style="margin-top:0">الأجهزة التي تدخل منها بدون رمز. أزِل أي جهاز لا تعرفه أو فقدته.</p>' +
      '<div id="mxDevList"><div class="loading" style="padding:20px;text-align:center"><i class="fa-solid fa-circle-notch fa-spin"></i></div></div>' +
      '<div class="row" style="margin-top:12px"><button class="btn" id="mxDevAllOut" style="color:#dc2626"><i class="fa-solid fa-power-off"></i> تسجيل الخروج من كل الأجهزة</button><button class="btn" data-close>إغلاق</button></div>';
    var m = (typeof window.modal === 'function') ? window.modal(html, true) : null;
    if (!m) return;
    var listEl = m.querySelector('#mxDevList');
    function fdate(iso) { if (!iso) return '—'; try { return new Date(iso).toLocaleDateString('ar', { year: 'numeric', month: 'short', day: 'numeric' }); } catch (e) { return '—'; } }
    function load() {
      arpc('deviceList', devTok()).then(function (list) {
        if (!list || !list.length) { listEl.innerHTML = '<p class="muted" style="text-align:center;padding:14px">لا توجد أجهزة محفوظة.</p>'; return; }
        listEl.innerHTML = list.map(function (d) {
          return '<div class="mx-dev-row' + (d.current ? ' cur' : '') + '"><span class="mx-dev-ic"><i class="fa-solid ' + (d.current ? 'fa-mobile-screen' : 'fa-shield-halved') + '"></i></span>' +
            '<div style="min-width:0"><b>' + esc(d.label || 'جهاز موثوق') + (d.current ? '<span class="mx-badge">هذا الجهاز</span>' : '') + '</b>' +
            '<small>آخر دخول ' + fdate(d.lastSeen) + ' · يبقى محفوظًا حتى ' + fdate(d.expires) + '</small></div>' +
            (d.current ? '' : '<button class="mx-rm" data-rm="' + esc(d.id) + '">إزالة</button>') + '</div>';
        }).join('');
        listEl.querySelectorAll('[data-rm]').forEach(function (b) {
          b.onclick = function () { b.disabled = true; b.textContent = '...'; arpc('deviceForgetOne', b.getAttribute('data-rm')).then(function () { toast('أُزيل الجهاز'); load(); }).catch(function (e) { b.disabled = false; b.textContent = 'إزالة'; toast((e && e.message) || 'تعذّر'); }); };
        });
      }).catch(function (e) { listEl.innerHTML = '<p class="muted" style="text-align:center;padding:14px">' + esc((e && e.message) || 'تعذّر تحميل الأجهزة') + '</p>'; });
    }
    var allOut = m.querySelector('#mxDevAllOut');
    if (allOut) allOut.onclick = function () { allOut.disabled = true; arpc('deviceForgetAll').then(function () { try { LS.removeItem('masar_dev'); } catch (x) {} if (typeof window.logout === 'function') window.logout(); else location.reload(); }).catch(function (e) { allOut.disabled = false; toast((e && e.message) || 'تعذّر'); }); };
    load();
  }

  function enhanceAccountMenu(dd) {
    if (!dd || dd.querySelector('#mxDevMenu')) return;
    var anchor = dd.querySelector('[data-m="profile"]') || dd.querySelector('[data-m]');
    var btn = document.createElement('button'); btn.className = 'ddi'; btn.id = 'mxDevMenu';
    btn.innerHTML = '<i class="fa-solid fa-shield-halved"></i>الأجهزة الموثوقة';
    btn.onclick = function (e) { e.stopPropagation(); try { if (typeof window.closeDD === 'function') window.closeDD(); } catch (x) {} devicesModal(); };
    if (anchor && anchor.parentNode) anchor.parentNode.insertBefore(btn, anchor.nextSibling); else dd.appendChild(btn);
  }

  /* ---------- observe ---------- */
  var mo = new MutationObserver(function () {
    try {
      if (document.getElementById('emIn')) enhanceLogin();
      var p = document.querySelector('.dd [data-m="profile"]');
      if (p) enhanceAccountMenu(p.closest('.dd'));
    } catch (e) {}
  });
  function boot() {
    injectCSS();
    try { if (document.getElementById('emIn')) enhanceLogin(); } catch (e) {}
    try { mo.observe(document.body, { childList: true, subtree: true }); } catch (e) {}
  }
  if (document.readyState !== 'loading') boot(); else document.addEventListener('DOMContentLoaded', boot);
})();
