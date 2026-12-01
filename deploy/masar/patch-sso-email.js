/* patch-sso-email.js — fix Masar ssoTicket to sign the user's real email (not the session key).
   Root cause: auth_ returns email:key; users whose key is a number (not email) got sub=number -> HR 'bad'. */
const fs = require('fs');
const HOME = process.env.HOME || '';
function firstExisting(c) { for (const p of c) { try { if (fs.existsSync(p)) return p; } catch (e) {} } return null; }
const codePath = firstExisting([
  HOME + '/domains/srv.masarbonyan.online/masar-data/app-override/Code.gs',
]);
if (!codePath) { console.log('Code.gs not found'); process.exit(2); }

let s = fs.readFileSync(codePath, 'utf8');
const orig = s;
if (s.indexOf('sub: _em') >= 0) { console.log('already patched'); process.exit(0); }

const edits = [
  {
    old: "  var priv = PropertiesService.getScriptProperties().getProperty('SSO_PRIV');\n  if (!priv) throw new Error(",
    new: "  var _em = ''; try { var _ur = userByKey_(me.email); if (_ur && _ur.email) _em = String(_ur.email).trim().toLowerCase(); } catch (e) {}\n  if (_em.indexOf('@') < 0) _em = String(me.email).trim().toLowerCase();\n  var priv = PropertiesService.getScriptProperties().getProperty('SSO_PRIV');\n  if (!priv) throw new Error(",
  },
  {
    old: "    sub: String(me.email).trim().toLowerCase(),",
    new: "    sub: _em,",
  },
];

for (const e of edits) {
  const n = s.split(e.old).length - 1;
  if (n !== 1) { console.log('ABORT: "' + e.old.slice(0, 50) + '..." found ' + n + ' times'); process.exit(1); }
  s = s.split(e.old).join(e.new);
}
fs.writeFileSync(codePath + '.bak_sso', orig);
fs.writeFileSync(codePath, s);
console.log('PATCHED OK -> ' + codePath + ' (backup .bak_sso)');
console.log('markers: sub_em=' + (s.indexOf('sub: _em') >= 0) + ' resolve=' + (s.indexOf('var _em =') >= 0));
