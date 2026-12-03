'use strict';
/* mail-authtest.js — real SMTP AUTH LOGIN test using creds from masar.db. Never prints the password. */
const tls = require('tls');
const net = require('net');
const { DatabaseSync } = require('node:sqlite');
const DB = '/opt/masar/masar-data/masar.db';

const db = new DatabaseSync(DB);
const tables = db.prepare("SELECT name FROM sqlite_master WHERE type='table'").all().map(r => r.name);
let hit = null;
for (const t of tables) {
  const cols = db.prepare(`PRAGMA table_info("${t}")`).all().map(c => c.name);
  for (const kc of cols) for (const vc of cols) {
    if (kc === vc) continue;
    try { const row = db.prepare(`SELECT "${vc}" AS v FROM "${t}" WHERE "${kc}"='SMTP_HOST' LIMIT 1`).get(); if (row && row.v != null) hit = { t, kc, vc }; } catch (e) {}
    if (hit) break;
  }
  if (hit) break;
}
if (!hit) { console.log('NO SMTP props'); process.exit(1); }
const g = (k) => { const r = db.prepare(`SELECT "${hit.vc}" AS v FROM "${hit.t}" WHERE "${hit.kc}"=?`).get(k); return r ? r.v : null; };
const host = g('SMTP_HOST'), port = parseInt(g('SMTP_PORT'), 10) || 465, user = g('SMTP_USER'), pass = g('SMTP_PASS');
console.log('AUTH test -> ' + host + ':' + port + ' as ' + user);

const implicit = (port === 465);
let step = 0;
const b64 = (s) => Buffer.from(String(s)).toString('base64');
function run(sock) {
  let buf = '';
  sock.setEncoding('utf8');
  sock.setTimeout(15000);
  const send = (line, label) => { console.log('> ' + (label || line)); sock.write(line + '\r\n'); };
  sock.on('data', (d) => {
    buf += d;
    if (!/\r\n$/.test(buf)) return;
    const resp = buf.trim(); buf = '';
    const code = resp.slice(0, 3);
    console.log('< ' + resp.split('\n').pop());
    if (step === 0) { send('EHLO test.local'); step = 1; return; }
    if (step === 1) { send('AUTH LOGIN'); step = 2; return; }
    if (step === 2) { send(b64(user), '<user b64>'); step = 3; return; }
    if (step === 3) { send(b64(pass), '<pass b64>'); step = 4; return; }
    if (step === 4) {
      if (code === '235') console.log('RESULT: AUTH_OK — mailbox credentials are valid.');
      else console.log('RESULT: AUTH_FAIL (' + code + ') — ' + resp);
      try { sock.write('QUIT\r\n'); } catch (e) {}
      sock.end(); process.exit(0);
    }
  });
  sock.on('timeout', () => { console.log('RESULT: TIMEOUT at step ' + step); sock.destroy(); process.exit(0); });
  sock.on('error', (e) => { console.log('RESULT: SOCKET_ERROR ' + e.code + ' ' + e.message); process.exit(0); });
}
if (implicit) { const s = tls.connect({ host, port, servername: host }, () => run(s)); s.on('error', e => { console.log('TLS_ERROR ' + e.message); process.exit(0); }); }
else { const s = net.connect({ host, port }, () => run(s)); s.on('error', e => { console.log('NET_ERROR ' + e.message); process.exit(0); }); }
