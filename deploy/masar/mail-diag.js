'use strict';
/* mail-diag.js — read SMTP settings from masar.db (password hidden) and test TCP reachability. Read-only. */
const net = require('net');
const { DatabaseSync } = require('node:sqlite');
const DB = process.argv[2] || '/opt/masar/masar-data/masar.db';

let get;
try {
  const db = new DatabaseSync(DB);
  // discover the props table: a table containing a row whose key column holds 'SMTP_HOST'
  const tables = db.prepare("SELECT name FROM sqlite_master WHERE type='table'").all().map(r => r.name);
  let hit = null;
  for (const t of tables) {
    const cols = db.prepare(`PRAGMA table_info("${t}")`).all().map(c => c.name);
    if (cols.length < 2) continue;
    for (const kc of cols) {
      for (const vc of cols) {
        if (kc === vc) continue;
        try {
          const row = db.prepare(`SELECT "${vc}" AS v FROM "${t}" WHERE "${kc}"='SMTP_HOST' LIMIT 1`).get();
          if (row && row.v != null) { hit = { t, kc, vc }; break; }
        } catch (e) {}
      }
      if (hit) break;
    }
    if (hit) break;
  }
  if (!hit) { console.log('NO_SMTP_PROPS_FOUND. tables=' + tables.join(',')); process.exit(0); }
  console.log('props table=' + hit.t + ' (key=' + hit.kc + ', val=' + hit.vc + ')');
  get = (k) => { const r = db.prepare(`SELECT "${hit.vc}" AS v FROM "${hit.t}" WHERE "${hit.kc}"=?`).get(k); return r ? r.v : null; };
} catch (e) { console.log('DB_ERROR: ' + e.message); process.exit(1); }

const keys = ['SMTP_HOST', 'SMTP_PORT', 'SMTP_USER', 'SMTP_FROM', 'SMTP_NAME', 'SMTP_SECURE'];
const vals = {};
for (const k of keys) { vals[k] = get(k); console.log(k + ' = ' + (vals[k] == null ? '<null>' : vals[k])); }
const pass = get('SMTP_PASS');
console.log('SMTP_PASS = ' + (pass ? ('<set, len ' + String(pass).length + '>') : '<EMPTY/null>'));

const host = vals.SMTP_HOST;
const port = parseInt(vals.SMTP_PORT, 10) || 587;
if (!host) { console.log('No SMTP_HOST -> cannot test TCP'); process.exit(0); }
console.log('--- TCP test to ' + host + ':' + port + ' ---');
const sock = net.connect({ host, port, timeout: 9000 }, () => { console.log('TCP_OK ' + host + ':' + port); sock.end(); process.exit(0); });
sock.on('error', (e) => { console.log('TCP_FAIL ' + host + ':' + port + ' -> ' + e.code + ' ' + e.message); process.exit(0); });
sock.on('timeout', () => { console.log('TCP_TIMEOUT ' + host + ':' + port + ' (likely blocked outbound)'); sock.destroy(); process.exit(0); });
