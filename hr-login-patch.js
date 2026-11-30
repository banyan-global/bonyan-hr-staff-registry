/* Bonyan HR: the login page is a gateway to Masar.
   On the (unauthenticated) login page, show a branded modal explaining that HR
   is accessed from inside Masar, with a button that opens Masar. Everyone signs
   in through Masar only. A small link keeps first-time registration reachable.
   Never shows once the user is authenticated (no .lcard present). */
(function(){
  var MASAR = 'https://masarbonyan.online/';
  var REDIRECT_SECONDS = 8;
  function logoSrc(){
    try{ if(window.BONYAN_LOGOS && window.BONYAN_LOGOS.markWhite) return window.BONYAN_LOGOS.markWhite.src; }catch(e){}
    var img = document.querySelector('.lhead img, .lcard img');
    return img ? img.src : '';
  }
  function onLoginPage(){ return !!(document.querySelector('.lcard') || document.getElementById('lnext')); }
  function hideTrackTab(){
    var bar = document.querySelector('.ltabs');
    if(bar){ Array.prototype.forEach.call(bar.querySelectorAll('button'), function(b){ if((b.textContent||'').trim() === 'متابعة طلب') b.style.display = 'none'; }); }
  }
  var timer = null;
  function openRegister(){
    if(timer){ clearInterval(timer); timer = null; }
    var ov = document.getElementById('masarGate'); if(ov) ov.remove();
    var bar = document.querySelector('.ltabs');
    if(bar){ var b = Array.prototype.slice.call(bar.querySelectorAll('button')).filter(function(x){ return /سجّل بياناتك/.test(x.textContent||''); })[0]; if(b) b.click(); }
  }
  function build(){
    hideTrackTab();
    if(document.getElementById('masarGate') || !onLoginPage()) return;
    var ov = document.createElement('div');
    ov.id = 'masarGate';
    ov.style.cssText = 'position:fixed;inset:0;z-index:999999;background:rgba(8,18,38,.74);backdrop-filter:blur(5px);-webkit-backdrop-filter:blur(5px);display:flex;align-items:center;justify-content:center;padding:18px;direction:rtl;font-family:Tajawal,system-ui,sans-serif';
    var lg = logoSrc();
    ov.innerHTML =
      '<div style="position:relative;overflow:hidden;width:100%;max-width:440px;background:linear-gradient(165deg,#15305c 0%,#0e2347 55%,#0b1c3b 100%);border:1px solid #2d4e82;border-radius:26px;padding:36px 28px 26px;text-align:center;box-shadow:0 30px 80px rgba(2,8,20,.6)">'
      + '<svg viewBox="0 0 440 420" fill="none" style="position:absolute;inset:0;width:100%;height:100%;pointer-events:none;opacity:.5"><circle cx="60" cy="40" r="150" stroke="#e3c485" stroke-width="1" opacity="0.30"/><circle cx="60" cy="40" r="250" stroke="#e3c485" stroke-width="1" opacity="0.18"/><circle cx="400" cy="400" r="170" stroke="#7fa0d6" stroke-width="1" opacity="0.14"/></svg>'
      + '<div style="position:absolute;top:-40px;right:50%;transform:translateX(50%);width:210px;height:210px;background:radial-gradient(circle,rgba(227,196,133,.22),transparent 65%);pointer-events:none"></div>'
      + (lg ? '<div style="position:relative;width:88px;height:88px;margin:2px auto 2px;display:flex;align-items:center;justify-content:center"><img alt="بنيان" src="' + lg + '" style="width:80px;height:auto;filter:drop-shadow(0 6px 16px rgba(0,0,0,.4))"></div>' : '')
      + '<div style="display:inline-block;color:#e7cf9c;font-weight:700;font-size:12px;border:1px solid rgba(227,196,133,.35);background:rgba(227,196,133,.08);padding:5px 14px;border-radius:999px;margin:8px 0 10px">مجموعة بنيان العالمية</div>'
      + '<div style="color:#fff;font-weight:900;font-size:23px;margin:2px 0 0">منصة بنيان للموارد البشرية</div>'
      + '<div style="width:64px;height:3px;border-radius:3px;background:linear-gradient(90deg,#e3c485,rgba(227,196,133,0));margin:12px auto 15px"></div>'
      + '<p style="color:#c3d2ea;font-size:14.5px;line-height:1.85;margin:0 auto 14px;max-width:350px">منصّة واحدة تجمع منسوبي المجموعة: ملفّك وبطاقتك وإجازاتك وطلباتك ورواتبك.</p>'
      + '<div style="color:#e7cf9c;font-weight:700;font-size:14.5px;margin:2px 0 16px">الدخول إلى الموارد البشرية يكون من داخل مسار — وكل ما تحتاجه تجده في مسار.</div>'
      + '<a id="masarGoBtn" href="' + MASAR + '" style="display:flex;align-items:center;justify-content:center;gap:9px;width:100%;max-width:340px;margin:0 auto;background:linear-gradient(135deg,#f0d79a,#d9ad5e);color:#1a2b4d;font-weight:800;font-size:16.5px;border-radius:16px;padding:16px 18px;text-decoration:none;box-shadow:0 12px 26px rgba(201,162,95,.35)">↗ الدخول عن طريق مسار</a>'
      + '<div id="masarCountdown" style="color:#9fb2d2;font-size:12.5px;margin:12px 0 2px"></div>'
      + '<a id="masarRegLink" href="#" style="display:inline-block;color:#8aa0c4;font-size:12px;margin-top:8px;text-decoration:underline;cursor:pointer">منسوب جديد؟ سجّل بياناتك أولاً</a>'
      + '</div>';
    document.body.appendChild(ov);
    document.getElementById('masarRegLink').addEventListener('click', function(e){ e.preventDefault(); openRegister(); });
    var left = REDIRECT_SECONDS;
    var cd = document.getElementById('masarCountdown');
    cd.textContent = 'يتم تحويلك إلى مسار خلال ' + left + ' ثوانٍ…';
    timer = setInterval(function(){
      left--;
      if(left <= 0){ clearInterval(timer); timer = null; location.href = MASAR; return; }
      cd.textContent = 'يتم تحويلك إلى مسار خلال ' + left + ' ثوانٍ…';
    }, 1000);
  }
  var n = 0, iv = setInterval(function(){ n++; build(); if(n > 30) clearInterval(iv); }, 350);
  if(document.readyState !== 'loading') build(); else document.addEventListener('DOMContentLoaded', build);
})();
