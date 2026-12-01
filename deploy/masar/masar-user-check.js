const { DatabaseSync } = require('node:sqlite');
const DB = (process.env.HOME || '') + '/domains/srv.masarbonyan.online/masar-data/masar.db';
const db = new DatabaseSync(DB);
const rows = db.prepare("SELECT idx, data FROM rows WHERE sheet='Users'").all();
let found = 0;
for (const r of rows) {
  const d = String(r.data || '');
  if (/alghamdi|abdullah|الغامدي|عبدالله|عبد الله/i.test(d)) {
    found++;
    console.log('--- idx=' + r.idx + ' ---');
    console.log(d.slice(0, 500));
  }
}
console.log('matches=' + found + ' total_masar_users=' + rows.length);
db.close();
