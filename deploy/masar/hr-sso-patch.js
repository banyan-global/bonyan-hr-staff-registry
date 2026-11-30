/* Masar <-> HR integration tweaks (served on masarbonyan.online). */

/* 1) Route any HR link through the SSO bridge (direct sign-in). */
(function(){
  document.addEventListener('click', function(e){
    var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
    if(!a) return;
    var h = a.getAttribute('href') || '';
    if(h.indexOf('hr.bonyanglobal.com') >= 0){
      e.preventDefault(); e.stopPropagation();
      if(a.getAttribute('target') === '_blank'){ window.open('/go-hr.html'); }
      else { location.assign('/go-hr.html'); }
    }
  }, true);
})();

/* 2) Login page: hide partner logos and action tiles (keep the globe). */
(function(){
  try{
    var css = '#lx3 #lxLogos,#lx3 .lx3-logos{display:none!important}#lx3 nav.lx3-tiles{display:none!important}';
    var st = document.createElement('style');
    st.setAttribute('data-masar-tweak','1');
    st.textContent = css;
    (document.head || document.documentElement).appendChild(st);
  }catch(e){}
})();

/* 3) Show the HR button only for users registered in HR. Fail-open on any error. */
(function(){
  var SRV = 'https://srv.masarbonyan.online/exec';
  var CHK = 'https://hr.bonyanglobal.com/api/?action=ssoCheck&t=';
  function token(){ try{ return localStorage.getItem('masar_token') || localStorage.getItem('token') || ''; }catch(e){ return ''; } }
  function hrLinks(){ return Array.prototype.slice.call(document.querySelectorAll('a[href*="hr.bonyanglobal.com"]')); }
  var registered = null; /* null=unknown, true, false */
  function applyHide(){
    if(registered !== false) return;
    hrLinks().forEach(function(a){
      var box = a.closest('li,.nav-item') || a;
      try{ box.style.display = 'none'; }catch(e){}
      try{ a.style.display = 'none'; }catch(e){}
    });
  }
  function ticket(){
    var t = token(); if(!t) return Promise.resolve(null);
    return fetch(SRV, {method:'POST', headers:{'Content-Type':'text/plain'}, body:JSON.stringify({action:'rpc', fn:'ssoTicket', args:[t]})})
      .then(function(r){ return r.json(); })
      .then(function(j){ return (j && j.ok && j.data && j.data.token) ? j.data.token : null; })
      .catch(function(){ return null; });
  }
  function check(){
    if(!token()) return;
    var cached = null; try{ cached = sessionStorage.getItem('hr_reg'); }catch(e){}
    if(cached === '1'){ registered = true; return; }
    if(cached === '0'){ registered = false; applyHide(); return; }
    ticket().then(function(tic){
      if(!tic) return;
      return fetch(CHK + encodeURIComponent(tic)).then(function(r){ return r.json(); }).then(function(j){
        if(j && j.ok){ registered = !!j.registered; try{ sessionStorage.setItem('hr_reg', registered ? '1' : '0'); }catch(e){} applyHide(); }
      });
    }).catch(function(){});
  }
  var mo = new MutationObserver(function(){ if(registered === false) applyHide(); });
  function start(){ try{ mo.observe(document.documentElement, {childList:true, subtree:true}); }catch(e){} check(); }
  if(document.readyState !== 'loading') start(); else document.addEventListener('DOMContentLoaded', start);
})();
