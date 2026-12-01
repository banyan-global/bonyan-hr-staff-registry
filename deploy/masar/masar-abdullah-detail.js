const { DatabaseSync } = require('node:sqlite');
const DB = (process.env.HOME || '') + '/domains/srv.masarbonyan.online/masar-data/masar.db';
const db = new DatabaseSync(DB);
const us = db.prepare("SELECT idx,data FROM rows WHERE sheet='Users' AND lower(data) LIKE '%abdullah.m.y%'").all();
us.forEach(u => console.log('USER idx=' + u.idx + ': ' + u.data));
let KEY = '';
try { const a = JSON.parse(us[0].data); KEY = a[8] || ''; } catch (e) {}
console.log('his_key=' + KEY);
// list sheet names
const sheets = db.prepare("SELECT DISTINCT sheet FROM rows").all().map(r => r.sheet);
console.log('sheets=' + sheets.join(','));
if (KEY) {
  for (const sh of sheets) {
    if (!/sess|Sess|device|Device|login|Login/i.test(sh)) continue;
    const rows = db.prepare("SELECT data FROM rows WHERE sheet=? AND data LIKE ?").all(sh, '%' + KEY + '%');
    console.log(sh + '_rows_for_him=' + rows.length);
    rows.slice(-4).forEach(r => console.log('  ' + sh + ': ' + String(r.data).slice(0, 220)));
  }
}
db.close();
