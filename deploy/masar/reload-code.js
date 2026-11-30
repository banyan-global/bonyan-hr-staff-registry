#!/usr/bin/env node
/* reload-code.js — يحفّز إعادة تحميل Code.gs في مسار دون إعادة تشغيل:
   يحسب hashOf(الملف) = sha256(content).slice(0,16) ويضبط props.__CODE_HASH عليه.
   الخادم يرى الاختلاف فيعيد التحميل على أول طلب (وإن فشل يُبقي القديم). */
const fs = require('fs'), crypto = require('crypto');
const HOME = process.env.HOME || '';
const DATA = process.env.MASAR_DATA || (HOME + '/domains/srv.masarbonyan.online/masar-data');
const OVR = DATA + '/app-override/Code.gs';
const DB = DATA + '/masar.db';

const code = fs.readFileSync(OVR, 'utf8');
const newhash = crypto.createHash('sha256').update(code).digest('hex').slice(0, 16);
const verM = /version:\s*'(\d+)\.(\d+)\.(\d+)'/.exec(code);
console.log('override version:', verM ? verM.slice(1, 4).join('.') : '(none)');
console.log('target __CODE_HASH:', newhash);

let DatabaseSync;
try { ({ DatabaseSync } = require('node:sqlite')); }
catch (e) { console.log('node:sqlite unavailable:', e.message); process.exit(2); }

const db = new DatabaseSync(DB);
try { db.exec('PRAGMA busy_timeout=5000'); } catch (e) {}

const cols = db.prepare("PRAGMA table_info('props')").all().map(c => c.name);
console.log('props cols:', cols.join(','));
const likeRows = db.prepare("SELECT k,v FROM props WHERE k LIKE '%CODE_HASH%'").all();
console.log('CODE_HASH rows:', JSON.stringify(likeRows));

const row = db.prepare("SELECT k,v FROM props WHERE k=?").get('__CODE_HASH');
if (!row) {
  db.prepare("INSERT INTO props(k,v) VALUES(?,?)").run('__CODE_HASH', newhash);
  console.log('ACTION: inserted __CODE_HASH');
} else if (row.v !== newhash) {
  db.prepare("UPDATE props SET v=? WHERE k=?").run(newhash, '__CODE_HASH');
  console.log('ACTION: updated __CODE_HASH  (was ' + row.v + ')');
} else {
  console.log('ACTION: none — __CODE_HASH already equals newhash (code already current)');
}
const after = db.prepare("SELECT v FROM props WHERE k=?").get('__CODE_HASH');
console.log('after __CODE_HASH:', after ? after.v : '(none)');
db.close();
console.log('DONE_RELOAD_TRIGGER');
