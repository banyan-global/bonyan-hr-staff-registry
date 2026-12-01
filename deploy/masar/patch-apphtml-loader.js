#!/usr/bin/env node
/* Adds a flag-gated loader for masar-login-patch.js into app.html.
   Default (no flag): employees see NO change.
   Visiting the site with ?mxlogin=1 (once per tab session) loads the patch.
   Usage:
     node patch-apphtml-loader.js <app.html> [apply|check|revert|golive]
       apply  : insert the flag-gated loader (default)
       golive : insert an UNGATED loader (everyone gets the patch)
       check  : report state
       revert : restore .bak_login backup
   Idempotent. Makes .bak_login backup. */
'use strict';
var fs = require('fs');
var file = process.argv[2];
var mode = process.argv[3] || 'apply';
if (!file) { console.error('ERR no file'); process.exit(2); }
var src = fs.readFileSync(file, 'utf8');
var MARK = 'MX_LOGIN_LOADER_v1';
/* The app rebuilds the DOM on boot and can drop a script appended during parse,
   so we append AFTER window load (and keep re-adding if removed). */
var ADD = "function mxAdd(){if(document.getElementById('mxLoginPatchTag'))return;var s=document.createElement('script');s.id='mxLoginPatchTag';s.src='/assets/masar-login-patch.js?v=3';(document.head||document.documentElement).appendChild(s);}function mxArm(){mxAdd();var n=0,iv=setInterval(function(){n++;if(!window.__MX_LOGIN_PATCH__)mxAdd();if(window.__MX_LOGIN_PATCH__||n>20)clearInterval(iv);},400);}if(document.readyState==='complete')mxArm();else window.addEventListener('load',mxArm);";
var GATED =
  '<script>/*' + MARK + '*/(function(){try{' +
  "if(location.search.indexOf('mxlogin=1')>-1)sessionStorage.setItem('mxlogin','1');" +
  "if(sessionStorage.getItem('mxlogin')!=='1')return;" + ADD +
  '}catch(e){}})();</script>';
var LIVE =
  '<script>/*' + MARK + '*/(function(){try{' + ADD + '}catch(e){}})();</script>';

if (mode === 'check') {
  console.log('present=' + (src.indexOf(MARK) >= 0));
  console.log('gated=' + (src.indexOf("mxlogin=1") >= 0));
  process.exit(0);
}
if (mode === 'revert') {
  if (!fs.existsSync(file + '.bak_login')) { console.error('ERR no .bak_login'); process.exit(2); }
  fs.copyFileSync(file + '.bak_login', file); console.log('REVERTED'); process.exit(0);
}

var snippet = (mode === 'golive') ? LIVE : GATED;
// remove any existing loader line first (idempotent / mode switch)
var cleaned = src.replace(new RegExp('<script>/\\*' + MARK + '\\*/[\\s\\S]*?</script>'), '');
if (cleaned.indexOf('</body>') < 0) { console.error('ERR no </body>'); process.exit(1); }
if (!fs.existsSync(file + '.bak_login')) fs.writeFileSync(file + '.bak_login', src);
var out = cleaned.replace('</body>', snippet + '\n</body>');
fs.writeFileSync(file, out);
console.log((mode === 'golive' ? 'GOLIVE (ungated) ' : 'APPLIED (gated) ') + 'loader into ' + file);
console.log('backup=.bak_login');
