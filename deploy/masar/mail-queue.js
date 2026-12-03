'use strict';
/* mail-queue.js — inspect the mail queue table(s) in masar.db. Read-only. Masks emails, truncates long fields. */
const { DatabaseSync } = require('node:sqlite');
const db = new DatabaseSync('/opt/masar/masar-data/masar.db');
const tables = db.prepare("SELECT name FROM sqlite_master WHERE type='table'").all().map(r => r.name);
console.log('all tables: ' + tables.join(', '));
const cands = tables.filter(t => /mail|queue|outbox|msg|email/i.test(t));
console.log('mail-ish tables: ' + (cands.join(', ') || '(none)'));
const mask = (v) => {
  if (typeof v !== 'string') return v;
  let s = v.replace(/([^@\s,;]{2})[^@\s,;]*(@[^\s,;]+)/g, '$1***$2');
  if (s.length > 90) s = s.slice(0, 90) + '…';
  return s;
};
for (const t of cands) {
  try {
    const cols = db.prepare(`PRAGMA table_info("${t}")`).all().map(c => c.name);
    const n = db.prepare(`SELECT COUNT(*) AS c FROM "${t}"`).get().c;
    console.log('\n===== ' + t + '  (rows=' + n + ')');
    console.log('cols: ' + cols.join(', '));
    const statusCol = cols.find(c => /^(status|state|sent|ok|done|fail|sentat|senton)$/i.test(c)) || cols.find(c => /stat|state|sent|fail/i.test(c));
    if (statusCol) {
      const g = db.prepare(`SELECT "${statusCol}" AS s, COUNT(*) AS c FROM "${t}" GROUP BY "${statusCol}"`).all();
      console.log('by ' + statusCol + ': ' + JSON.stringify(g));
    }
    const ordCol = cols.find(c => /^id$/i.test(c)) || cols.find(c => /created|_at$|^at$|ts|time|id/i.test(c)) || cols[0];
    const rows = db.prepare(`SELECT * FROM "${t}" ORDER BY "${ordCol}" DESC LIMIT 6`).all();
    console.log('latest ' + rows.length + ' rows (newest first):');
    for (const r of rows) { const o = {}; for (const k of Object.keys(r)) o[k] = mask(r[k]); console.log('  ' + JSON.stringify(o)); }
  } catch (e) { console.log('  ERR on ' + t + ': ' + e.message); }
}
