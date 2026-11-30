#!/usr/bin/env node
/* patch-remember-device.js — يضيف دعم «الجهاز الموثوق» لمسار الدخول بالبريد في مسار
   - Code.gs (app-override): emailLoginStart/Finish تدعم dev
   - app.html (public_html): ترسل masar_dev وتدخل مباشرة إن كان الجهاز موثوقًا
   آمن: يتحقق من عدد التطابقات، يصنع نسخة .bak، ولا يكتب إلا إذا تطابق كل شيء. */
const fs = require('fs');
const HOME = process.env.HOME || '';

function firstExisting(cands) { for (const p of cands) { try { if (fs.existsSync(p)) return p; } catch (e) {} } return null; }

const codePath = firstExisting([
  HOME + '/domains/srv.masarbonyan.online/masar-data/app-override/Code.gs',
  HOME + '/domains/srv.masarbonyan.online/public_html/masar-data/app-override/Code.gs',
  '/home/' + (fs.existsSync('/home') ? (fs.readdirSync('/home')[0]||'') : '') + '/domains/srv.masarbonyan.online/masar-data/app-override/Code.gs',
]);
const htmlPath = firstExisting([
  HOME + '/domains/masarbonyan.online/public_html/app.html',
  '/home/' + (fs.existsSync('/home') ? (fs.readdirSync('/home')[0]||'') : '') + '/domains/masarbonyan.online/public_html/app.html',
]);

function patchFile(path, label, edits, mode) {
  if (!path) { console.log('[' + label + '] FILE NOT FOUND'); return false; }
  let s = fs.readFileSync(path, 'utf8');
  const orig = s;
  // idempotency marker check
  if (mode === 'code' && /function emailLoginStart\(email, dev\)/.test(s)) { console.log('[' + label + '] already patched — skipped'); return true; }
  if (mode === 'html' && /getItem\('masar_dev'\)\|\|''\}catch/.test(s)) { console.log('[' + label + '] already patched — skipped'); return true; }
  for (const e of edits) {
    const n = s.split(e.old).length - 1;
    if (n !== e.count) { console.log('[' + label + '] ABORT: "' + e.old.slice(0, 45) + '..." found ' + n + ' times, expected ' + e.count); return false; }
    s = s.split(e.old).join(e.new);
  }
  fs.writeFileSync(path + '.bak_rd', orig);
  fs.writeFileSync(path, s);
  console.log('[' + label + '] PATCHED OK -> ' + path + '  (backup: ' + path + '.bak_rd)');
  return true;
}

const codeEdits = [
  { count: 1,
    old: 'function emailLoginStart(email) {',
    new: 'function emailLoginStart(email, dev) {' },
  { count: 1,
    old: "  if (u.active !== true) throw new Error('الحساب موقوف. تواصل مع مدير النظام.');\n  throttle_('emlu_' + u.key, 6, 900);",
    new: "  if (u.active !== true) throw new Error('الحساب موقوف. تواصل مع مدير النظام.');\n  if (u.tenant) { const tn = tenantById_(u.tenant); if (!tn || tn.active === false) throw new Error('هذا الكيان موقوف حالياً.'); }\n  if (dev && devOk_(u.key, dev)) { const token = newSession_(u, 'email'); if (u.mustChangePin === true) updateRow_('Users', u, { mustChangePin: false }); audit_(u.key, 'Auth', u.key, 'login', { via: 'email_trusted' }); return { trusted: true, token: token, mustChangePin: false, device: dev }; }\n  throttle_('emlu_' + u.key, 6, 900);" },
  { count: 1,
    old: 'function emailLoginFinish(email, code) {',
    new: 'function emailLoginFinish(email, code, dev) {' },
  { count: 1,
    old: "  audit_(u.key, 'Auth', u.key, 'login', { via: 'email_code' });\n  return { token: token, mustChangePin: false };",
    new: "  audit_(u.key, 'Auth', u.key, 'login', { via: 'email_code' });\n  return { token: token, mustChangePin: false, device: devIssue_(u.key) };" },
];

const htmlEdits = [
  { count: 2,
    old: "busy(btn, call('emailLoginStart', v)).then(function (r) { try { localStorage.setItem('masar_em', v); } catch (e) { } ",
    new: "busy(btn, call('emailLoginStart', v, (function(){try{return localStorage.getItem('masar_dev')||''}catch(e){return ''}})())).then(function (r) { try { localStorage.setItem('masar_em', v); } catch (e) { } if (r && r.trusted && r.token) { afterLogin(r); return; } " },
];

console.log('HOME=' + HOME);
console.log('codePath=' + codePath);
console.log('htmlPath=' + htmlPath);
const okCode = patchFile(codePath, 'Code.gs', codeEdits, 'code');
const okHtml = patchFile(htmlPath, 'app.html', htmlEdits, 'html');
console.log('RESULT: code=' + okCode + ' html=' + okHtml);
