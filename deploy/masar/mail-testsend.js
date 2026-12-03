'use strict';
/* mail-testsend.js — send ONE diagnostic email via the configured SMTP (creds from masar.db).
   Recipient fixed to the admin's own address. Never prints the password. */
const tls = require('tls');
const crypto = require('crypto');
const { DatabaseSync } = require('node:sqlite');
const DB = '/opt/masar/masar-data/masar.db';
const TO = 'osama.mo.bonyan@gmail.com';

const db = new DatabaseSync(DB);
const tables = db.prepare("SELECT name FROM sqlite_master WHERE type='table'").all().map(r => r.name);
let hit = null;
for (const t of tables) { const cols = db.prepare(`PRAGMA table_info("${t}")`).all().map(c => c.name); for (const kc of cols) for (const vc of cols) { if (kc === vc) continue; try { const row = db.prepare(`SELECT "${vc}" AS v FROM "${t}" WHERE "${kc}"='SMTP_HOST' LIMIT 1`).get(); if (row && row.v != null) hit = { t, kc, vc }; } catch (e) {} if (hit) break; } if (hit) break; }
const g = (k) => { const r = db.prepare(`SELECT "${hit.vc}" AS v FROM "${hit.t}" WHERE "${hit.kc}"=?`).get(k); return r ? r.v : null; };
const host = g('SMTP_HOST'), port = parseInt(g('SMTP_PORT'), 10) || 465, user = g('SMTP_USER'), pass = g('SMTP_PASS'), from = g('SMTP_FROM') || user, name = g('SMTP_NAME') || 'Masar';

const ts = new Date().toISOString();
const msgId = '<' + crypto.randomBytes(8).toString('hex') + '@masarbonyan.online>';
const subject = 'Masar delivery test ' + ts;
const body = 'This is a delivery diagnostic from Masar sent at ' + ts + '. If you received this, Masar->Hostinger->Gmail delivery works.';
const data = [
  'From: ' + name + ' <' + from + '>',
  'To: ' + TO,
  'Subject: ' + subject,
  'Message-ID: ' + msgId,
  'Date: ' + new Date().toUTCString(),
  'MIME-Version: 1.0',
  'Content-Type: text/plain; charset=utf-8',
  '', body, ''
].join('\r\n').replace(/\r\n\./g, '\r\n..'); // dot-stuffing

const b64 = (s) => Buffer.from(String(s)).toString('base64');
const seq = [
  { expect: '220' },
  { send: 'EHLO masarbonyan.online', expect: '250' },
  { send: 'AUTH LOGIN', expect: '334' },
  { send: b64(user), label: '<user>', expect: '334' },
  { send: b64(pass), label: '<pass>', expect: '235' },
  { send: 'MAIL FROM:<' + from + '>', expect: '250' },
  { send: 'RCPT TO:<' + TO + '>', expect: '250' },
  { send: 'DATA', expect: '354' },
  { send: data + '\r\n.', label: '<message>', expect: '250' },
  { send: 'QUIT', expect: '221' }
];
let i = 0, buf = '';
const s = tls.connect({ host, port, servername: host }, () => {});
s.setEncoding('utf8'); s.setTimeout(20000);
function step() {
  const st = seq[i];
  if (st.send !== undefined) { console.log('> ' + (st.label || st.send.split('\r\n')[0])); s.write(st.send + '\r\n'); }
}
s.on('data', (d) => {
  buf += d; if (!/\r\n$/.test(buf)) return;
  const resp = buf.trim(); buf = '';
  const code = resp.slice(0, 3);
  console.log('< ' + resp.split('\n').pop());
  const st = seq[i];
  if (st.expect && code !== st.expect) { console.log('RESULT: FAIL at step ' + i + ' expected ' + st.expect + ' got ' + code + ' :: ' + resp); s.destroy(); process.exit(0); }
  i++;
  if (i >= seq.length) { console.log('RESULT: SENT_OK — accepted by ' + host + ' for ' + TO + ' (msgid ' + msgId + ')'); s.end(); process.exit(0); }
  step();
});
s.on('timeout', () => { console.log('RESULT: TIMEOUT at step ' + i); s.destroy(); process.exit(0); });
s.on('error', (e) => { console.log('RESULT: ERROR ' + e.message); process.exit(0); });
