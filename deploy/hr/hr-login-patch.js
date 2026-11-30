/* Bonyan HR login page: employees sign in via Masar only.
   - remove the "متابعة طلب" tab
   - show a prominent "الدخول عن طريق مسار" button on the login tab
   - hide the email/OTP/biometric methods behind a discreet "دخول الحسابات الإدارية" link
   Runs only on the login tab (guarded by #lnext), so the registration tab is untouched. */
(function(){
  var MASAR = 'https://masarbonyan.online/';
  var revealed = false;
  function hide(el){ if(el){ try{ el.style.display = 'none'; }catch(e){} } }
  function show(el){ if(el){ try{ el.style.display = ''; }catch(e){} } }
  function loginEls(){
    var lnext = document.getElementById('lnext');
    if(!lnext) return null; /* not on the login tab */
    var card = lnext.closest('.lcard') || document;
    var mail = document.getElementById('lmail');
    return {
      lnext: lnext,
      qpk: document.getElementById('qpk'),
      lerr: document.getElementById('lerr'),
      mailWrap: mail ? mail.closest('.lf') : null,
      lor: card.querySelector('.lor'),
      h2: card.querySelector('h2'),
      lp: card.querySelector('p.lp'),
      steps: card.querySelector('.steps'),
      feat: document.querySelector('.lfeat')
    };
  }
  function ensureMasar(bar){
    if(!bar || document.getElementById('masarLoginBtn')) return;
    var wrap = document.createElement('div'); wrap.id = 'masarLoginWrap'; wrap.style.cssText = 'margin:16px 0 2px';
    var a = document.createElement('a'); a.id = 'masarLoginBtn'; a.href = MASAR; a.setAttribute('rel','noopener');
    a.innerHTML = '<span style="font-size:17px;line-height:0">↗</span><span>الدخول عن طريق مسار</span>';
    a.style.cssText = 'display:flex;align-items:center;justify-content:center;gap:8px;padding:14px 18px;border-radius:14px;background:linear-gradient(140deg,#e3c485,#caa25f);color:#13264a;font-family:Tajawal,sans-serif;font-weight:800;font-size:15.5px;text-decoration:none;box-shadow:0 6px 18px rgba(201,162,95,.28);cursor:pointer';
    var hint = document.createElement('div'); hint.style.cssText = 'text-align:center;color:#6b7a90;font-size:12.5px;margin-top:9px';
    hint.textContent = 'دخول المنسوبين عبر مسار فقط';
    var admin = document.createElement('a'); admin.href = '#'; admin.id = 'adminRevealLink';
    admin.textContent = 'دخول الحسابات الإدارية';
    admin.style.cssText = 'display:block;text-align:center;color:#8a97a8;font-size:12px;margin-top:8px;text-decoration:underline;cursor:pointer';
    admin.addEventListener('click', function(e){
      e.preventDefault(); revealed = true;
      var x = loginEls();
      if(x){ show(x.steps); show(x.h2); show(x.lp); show(x.mailWrap); show(x.lerr); show(x.lnext); show(x.lor); show(x.qpk); show(x.feat); }
      admin.style.display = 'none';
    });
    wrap.appendChild(a); wrap.appendChild(hint); wrap.appendChild(admin);
    bar.parentNode.insertBefore(wrap, bar.nextSibling);
  }
  function apply(){
    var bar = document.querySelector('.ltabs');
    if(bar){ Array.prototype.forEach.call(bar.querySelectorAll('button'), function(b){ if((b.textContent||'').trim() === 'متابعة طلب') b.style.display = 'none'; }); }
    var els = loginEls();
    if(!els) return; /* registration tab or not ready -> leave everything alone */
    ensureMasar(bar);
    if(revealed) return;
    hide(els.steps); hide(els.h2); hide(els.lp); hide(els.mailWrap); hide(els.lerr); hide(els.lnext); hide(els.lor); hide(els.qpk); hide(els.feat);
  }
  var n = 0, iv = setInterval(function(){ n++; apply(); if(n > 30) clearInterval(iv); }, 400);
  if(document.readyState !== 'loading') apply(); else document.addEventListener('DOMContentLoaded', apply);
  window.addEventListener('hashchange', function(){ setTimeout(apply, 200); });
})();
