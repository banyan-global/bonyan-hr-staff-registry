#!/usr/bin/env node
/* Masar: additive backend for the HR-style trusted-devices experience.
   Adds (no change to existing login): deviceHello, deviceLogin (quick, no code),
   deviceList, deviceForgetOne, deviceForgetAll. Idempotent; makes a .bak_dev backup.
   Usage:  node patch-devices.js <path-to-app-override/Code.gs>
           node patch-devices.js <path> check     (report only)
           node patch-devices.js <path> revert    (restore .bak_dev) */
'use strict';
var fs = require('fs');
var file = process.argv[2];
var mode = process.argv[3] || 'apply';
if (!file) { console.error('ERR no file arg'); process.exit(2); }
var src = fs.readFileSync(file, 'utf8');
var MARK = 'MASAR_DEVICES_PATCH_v1';

if (mode === 'check') {
  console.log('present=' + (src.indexOf(MARK) >= 0));
  console.log('has_deviceHello=' + /function deviceHello\b/.test(src));
  console.log('has_deviceLogin=' + /function deviceLogin\b/.test(src));
  console.log('has_deviceList=' + /function deviceList\b/.test(src));
  process.exit(0);
}
if (mode === 'revert') {
  if (!fs.existsSync(file + '.bak_dev')) { console.error('ERR no .bak_dev backup'); process.exit(2); }
  fs.copyFileSync(file + '.bak_dev', file);
  console.log('REVERTED from .bak_dev');
  process.exit(0);
}

if (src.indexOf(MARK) >= 0) { console.log('ALREADY PRESENT; nothing to do'); process.exit(0); }

var block = [
'',
'/* ===== ' + MARK + ': HR-style trusted devices (welcome-back, quick login, device management). Additive only. ===== */',
'function devUserByToken_(t) {',
'  t = String(t || ""); if (t.length < 30) return null;',
'  var th = devHash_(t);',
'  var r = tableAll_("Devices").filter(function (x) { return x.th === th && x.revoked !== true; })[0];',
'  if (!r) return null;',
'  var last = r.lastSeen instanceof Date ? r.lastSeen.getTime() : (r.created instanceof Date ? r.created.getTime() : 0);',
'  if (Date.now() - last > 90 * 864e5) return null;',
'  var u = tableAll_("Users").filter(function (z) { return z.key === r.key; })[0];',
'  if (!u || u.active !== true) return null;',
'  return { row: r, user: u };',
'}',
'function deviceHello(dev) {',
'  var x = devUserByToken_(dev); if (!x) return { ok: false };',
'  return { ok: true, name: x.user.name || "", masked: maskEmail_(x.user.email || ""), key: x.user.key };',
'}',
'function deviceLogin(dev) {',
'  var x = devUserByToken_(dev); if (!x) throw new Error("انتهت صلاحية حفظ هذا الجهاز. ادخل بالرمز مرة واحدة.");',
'  var u = x.user;',
'  if (u.tenant) { var tn = tenantById_(u.tenant); if (!tn || tn.active === false) throw new Error("هذا الكيان موقوف حالياً."); }',
'  try { updateRow_("Devices", x.row, { lastSeen: new Date() }); } catch (e) {}',
'  var s = sessFor_(u.key, "device");',
'  return { token: s.token, mustChangePin: s.mustChangePin, device: dev };',
'}',
'function deviceList(token, curDev) {',
'  var me = auth_(token); var key = me.email;',
'  var curTh = (String(curDev || "").length >= 30) ? devHash_(curDev) : "";',
'  var L = tableAll_("Devices").filter(function (x) { return x.key === key && x.revoked !== true; });',
'  return L.map(function (r) {',
'    var last = r.lastSeen instanceof Date ? r.lastSeen : (r.created instanceof Date ? r.created : null);',
'    var exp = last ? new Date(last.getTime() + 90 * 864e5) : null;',
'    return { id: r.th, label: String(r.label || r.agent || ""), lastSeen: last ? last.toISOString() : "", created: r.created instanceof Date ? r.created.toISOString() : "", expires: exp ? exp.toISOString() : "", current: !!(curTh && r.th === curTh) };',
'  }).sort(function (a, b) { return (b.lastSeen || "").localeCompare(a.lastSeen || ""); });',
'}',
'function deviceForgetOne(token, id) {',
'  var me = auth_(token); var key = me.email; id = String(id || "");',
'  var r = tableAll_("Devices").filter(function (x) { return x.key === key && x.th === id && x.revoked !== true; })[0];',
'  if (!r) return { ok: false };',
'  updateRow_("Devices", r, { revoked: true });',
'  try { audit_(key, "Auth", key, "device_forget", {}); } catch (e) {}',
'  return { ok: true };',
'}',
'function deviceForgetAll(token) {',
'  var me = auth_(token); var key = me.email; var n = 0;',
'  tableAll_("Devices").forEach(function (r) { if (r.key === key && r.revoked !== true) { updateRow_("Devices", r, { revoked: true }); n++; } });',
'  try { audit_(key, "Auth", key, "device_forget_all", { n: n }); } catch (e) {}',
'  return { ok: true, n: n };',
'}',
'Object.assign(RPC_, { deviceHello: deviceHello, deviceLogin: deviceLogin, deviceList: deviceList, deviceForgetOne: deviceForgetOne, deviceForgetAll: deviceForgetAll });',
'UNSCOPED_CALLS_.deviceHello = true; UNSCOPED_CALLS_.deviceLogin = true;',
'/* ===== end ' + MARK + ' ===== */',
''
].join('\n');

fs.writeFileSync(file + '.bak_dev', src);
fs.writeFileSync(file, src + '\n' + block);
console.log('PATCHED OK (+' + block.length + ' chars). backup=.bak_dev');
