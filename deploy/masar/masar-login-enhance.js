/* ============================================================================
   مسار — تحسين واجهة الدخول (نسخة مركّزة وآمنة)
   يُبقي الواجهة الحالية (lx3) كما هي تمامًا، ويضيف فقط:
     1) الدخول السريع للعائدين: على جهاز موثوق تظهر بطاقة «مرحبًا مجددًا [الاسم]»
        مع زر «دخول سريع» بنقرة واحدة (deviceHello / deviceLogin)، ورابط
        «حساب آخر» يُعيد النموذج الأصلي كاملاً.
     2) لمسات بصرية طفيفة (CSS إضافي فقط) على الأزرار والحقول والبطاقات.
   لا يُخفي البصمة ولا الباركود ولا يحذف أي عنصر. للأجهزة الجديدة لا يغيّر شيئاً.
   معاينة: أضِف ?mxdemo=1 لرؤية بطاقة الترحيب بمستخدم وهمي.
   دفاعي بالكامل، وقابل للإلغاء بإزالة سطر <script> واحد.
   ============================================================================ */
(function () {
  'use strict';
  if (window.__MX_LOGIN_ENHANCE__) return; window.__MX_LOGIN_ENHANCE__ = 1;

  var LS = window.localStorage;
  function endpoint() {
    try { var u = ((window.MASAR || {}).APP_URL || '').trim(); if (u) return u; } catch (e) {}
    return location.origin + '/exec';
  }
  function devTok() { try { return LS.getItem('masar_dev') || ''; } catch (e) { return ''; } }
  function scope() { try { return sessionStorage.getItem('masar_scope') || ''; } catch (e) { return ''; } }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
  function isDemo() { try { return /[?&]mxdemo=1/.test(location.search); } catch (e) { return false; } }

  function rpc(fn) {
    var args = Array.prototype.slice.call(arguments, 1);
    return fetch(endpoint(), { method: 'POST', headers: { 'Content-Type': 'text/plain;charset=utf-8' }, body: JSON.stringify({ action: 'rpc', fn: fn, args: args, ten: scope() }) })
      .then(function (r) { return r.text(); })
      .then(function (t) { var j; try { j = JSON.parse(t); } catch (e) { throw new Error('تعذّر الاتصال بالخادم'); } if (!j || j.ok !== true) throw new Error((j && j.error) || 'تعذّر'); return j.data; });
  }
  function finishLogin(r) {
    try { if (r && r.token) { LS.setItem('masar_token', r.token); if (r.device) LS.setItem('masar_dev', r.device); sessionStorage.removeItem('masar_token'); } } catch (e) {}
    location.href = location.origin + (location.pathname || '/');
  }
  function toast(msg) {
    var t = document.getElementById('mxToast');
    if (!t) { t = document.createElement('div'); t.id = 'mxToast'; t.style.cssText = 'position:fixed;bottom:40px;left:50%;transform:translateX(-50%);z-index:2147483647;background:#14284b;color:#fff;padding:11px 18px;border-radius:12px;font:700 13.5px Tajawal,system-ui,sans-serif;box-shadow:0 10px 30px rgba(0,0,0,.4);opacity:0;transition:.25s;pointer-events:none;direction:rtl'; document.body.appendChild(t); }
    t.textContent = msg; t.style.opacity = '1'; clearTimeout(t._t); t._t = setTimeout(function () { t.style.opacity = '0'; }, 2300);
  }
  function clickRegister() {
    var a = document.querySelector('[data-go="register"]'); if (a) { a.click(); return; }
    var tabs = document.querySelectorAll('.ltabs button, .em-tabs button, [data-lt]');
    for (var i = 0; i < tabs.length; i++) { if (/سجّل|تسجيل جديد|جديد/.test(tabs[i].textContent || '')) { tabs[i].click(); return; } }
  }

  /* ---------- CSS: welcome card + subtle polish (additive only) ---------- */
  function injectCSS() {
    if (document.getElementById('mxEnhCSS')) return;
    var st = document.createElement('style'); st.id = 'mxEnhCSS';
    st.textContent =
      /* welcome-back card (matches lx3 navy/gold) */
      '#mxW{animation:mxFade .3s ease}' +
      '@keyframes mxFade{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}' +
      '#mxW .mx-hi{color:#9fb6c4;font-size:13px;font-weight:700;margin-bottom:9px}' +
      '#mxW .mx-id{display:flex;align-items:center;gap:13px;background:linear-gradient(180deg,rgba(255,255,255,.07),rgba(255,255,255,.02));border:1px solid rgba(214,171,87,.22);border-radius:18px;padding:14px 15px;margin-bottom:16px}' +
      '#mxW .mx-av{width:56px;height:56px;border-radius:50%;flex:none;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:23px;color:#fff;background:linear-gradient(135deg,#1f9f82,#13304a);box-shadow:0 0 0 3px rgba(214,171,87,.28)}' +
      '#mxW .mx-nm{color:#f1e7cf;font-size:17.5px;font-weight:900;line-height:1.2}' +
      '#mxW .mx-em{color:#93a7b5;font-size:12.5px;direction:ltr;margin-top:3px;text-align:right}' +
      '#mxW .mx-trust{display:inline-flex;align-items:center;gap:5px;margin-top:7px;font-size:11px;font-weight:800;color:#3fc79e;background:rgba(47,174,143,.12);border:1px solid rgba(47,174,143,.32);border-radius:999px;padding:2px 10px}' +
      '#mxW .mx-quick{width:100%;border:none;border-radius:15px;padding:15px;font-family:inherit;font-weight:800;font-size:16px;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:9px;color:#13264a;background:linear-gradient(180deg,#f3e2b2,#d9ad5e);box-shadow:0 12px 26px rgba(201,162,95,.32);transition:transform .14s ease,box-shadow .2s ease,filter .2s ease}' +
      '#mxW .mx-quick:hover{transform:translateY(-1.5px);filter:brightness(1.03)}' +
      '#mxW .mx-quick:active{transform:translateY(0)}' +
      '#mxW .mx-quick[disabled]{opacity:.7;cursor:default;transform:none}' +
      '#mxW .mx-links{display:flex;justify-content:space-between;margin-top:13px}' +
      '#mxW .mx-links a{display:inline-flex;align-items:center;gap:6px;color:#9fb3c2;font-size:12.5px;font-weight:700;text-decoration:none;cursor:pointer;transition:color .15s}' +
      '#mxW .mx-links a:hover{color:#e6c784}' +
      /* subtle polish — additive, does not alter the existing look */
      '.lx3-card .btn.pri{transition:transform .14s ease,box-shadow .22s ease,filter .2s ease}' +
      '.lx3-card .btn.pri:hover{transform:translateY(-1.5px);filter:brightness(1.03)}' +
      '.lx3-card .btn.pri:active{transform:translateY(0)}' +
      '.lx3-card #emE2,.lx3-card #emC2,.lx3-card #le,.lx3-card #lp{transition:border-color .18s ease,box-shadow .18s ease}' +
      '.lx3-card #emE2:focus,.lx3-card #emC2:focus,.lx3-card #le:focus,.lx3-card #lp:focus{box-shadow:0 0 0 3px rgba(214,171,87,.18)}' +
      '.lx3-card #pkBtn,.lx3-card .btn.qrb,.lx3-card #emPin{transition:border-color .16s ease,color .16s ease,background-color .16s ease}' +
      '.lx3-tile{transition:transform .16s ease,border-color .2s ease,box-shadow .2s ease}' +
      '.lx3-tile:hover{transform:translateY(-2px)}';
    (document.head || document.documentElement).appendChild(st);
  }

  /* ---------- welcome-back quick login (returning trusted device) ---------- */
  var welcomeTried = false;
  function enhanceLogin() {
    injectCSS();
    var box = document.getElementById('emIn');
    if (!box) return;
    if (welcomeTried || document.getElementById('mxW')) return;

    var dev = devTok();
    var demo = isDemo();
    if (!dev && !demo) return;          /* new device → leave the form exactly as-is */
    welcomeTried = true;

    var hello = demo
      ? Promise.resolve({ ok: true, name: 'م. أسامة جنيدي', masked: 'osama••••@gmail.com' })
      : rpc('deviceHello', dev);

    hello.then(function (h) {
      if (!h || !h.ok) return;
      var cur = document.getElementById('emIn'); if (!cur || document.getElementById('mxW')) return;

      /* hide (not remove) the existing form pieces while the welcome card is shown */
      var hidden = [];
      Array.prototype.forEach.call(cur.children, function (ch) {
        if (ch.id === 'mxW') return;
        hidden.push([ch, ch.style.display]); ch.style.display = 'none';
      });
      function restore() { var c = document.getElementById('mxW'); if (c) c.remove(); hidden.forEach(function (p) { p[0].style.display = p[1] || ''; }); welcomeTried = false; }

      var nm = String(h.name || '').trim();
      var initial = esc((nm.replace(/^(د|أ|م|م\.)\s*/, '').charAt(0)) || '؟');
      var card = document.createElement('div'); card.id = 'mxW';
      card.innerHTML =
        '<div class="mx-hi">مرحبًا مجددًا 👋</div>' +
        '<div class="mx-id"><span class="mx-av">' + initial + '</span><div style="min-width:0">' +
          '<div class="mx-nm">' + esc(nm) + '</div><div class="mx-em">' + esc(h.masked || '') + '</div>' +
          '<span class="mx-trust"><i class="fa-solid fa-shield-halved"></i> جهاز موثوق</span></div></div>' +
        '<button class="mx-quick" id="mxQuick"><i class="fa-solid fa-right-to-bracket"></i> دخول سريع</button>' +
        '<div class="mx-links"><a id="mxOther"><i class="fa-regular fa-user"></i> حساب آخر</a><a id="mxForget"><i class="fa-solid fa-xmark"></i> نسيان هذا الجهاز</a></div>';
      cur.insertBefore(card, cur.firstChild);

      var quick = document.getElementById('mxQuick');
      quick.onclick = function () {
        if (demo) { toast('معاينة فقط — الدخول السريع يعمل على جهازك الموثوق'); return; }
        quick.disabled = true; quick.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i> جارٍ الدخول…';
        rpc('deviceLogin', devTok()).then(finishLogin).catch(function (e) {
          quick.disabled = false; quick.innerHTML = '<i class="fa-solid fa-right-to-bracket"></i> دخول سريع';
          toast((e && e.message) || 'تعذّر الدخول السريع'); restore();
        });
      };
      document.getElementById('mxOther').onclick = function (e) { e.preventDefault(); restore(); };
      document.getElementById('mxForget').onclick = function (e) { e.preventDefault(); try { LS.removeItem('masar_dev'); } catch (x) {} toast('نُسي هذا الجهاز على هذا المتصفح'); restore(); };
    }).catch(function () { welcomeTried = false; });
  }

  /* ---------- observe (login is rendered by the app's JS) ---------- */
  var mo = new MutationObserver(function () { try { if (document.getElementById('emIn')) enhanceLogin(); } catch (e) {} });
  function boot() {
    injectCSS();
    try { if (document.getElementById('emIn')) enhanceLogin(); } catch (e) {}
    try { mo.observe(document.documentElement, { childList: true, subtree: true }); } catch (e) {}
  }
  if (document.readyState !== 'loading') boot(); else document.addEventListener('DOMContentLoaded', boot);
})();
