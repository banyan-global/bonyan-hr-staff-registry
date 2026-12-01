const { DatabaseSync } = require('node:sqlite');
const DB = (process.env.HOME || '') + '/domains/srv.masarbonyan.online/masar-data/masar.db';
const db = new DatabaseSync(DB);
const rows = db.prepare("SELECT idx, data FROM rows WHERE sheet='Users'").all();
let found = 0;
for (const r of rows) {
  let a;
  try { a = JSON.parse(r.data); } catch (e) { continue; }
  if (!Array.isArray(a)) continue;
  const email = String(a[0] || '');
  const name = String(a[3] || '');
  const role = String(a[5] || '');
  const nameHit = /الغامدي|عبدالله|عبد الله/.test(name);
  const emailHit = /abdullah|alghamdi/i.test(email);
  if (nameHit || emailHit) {
    found++;
    console.log('idx=' + r.idx + ' | email=' + email + ' | name=' + name + ' | role=' + role);
  }
}
console.log('matches=' + found + ' total_masar_users=' + rows.length);
db.close();
