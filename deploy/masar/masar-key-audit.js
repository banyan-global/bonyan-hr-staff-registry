const { DatabaseSync } = require('node:sqlite');
const DB = (process.env.HOME || '') + '/domains/srv.masarbonyan.online/masar-data/masar.db';
const db = new DatabaseSync(DB);
const isEmail = s => /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(String(s || '').trim());
const rows = db.prepare("SELECT idx,data FROM rows WHERE sheet='Users'").all();
let keyEmail = 0, keyNumFixed = 0; const stillBroken = [];
for (const r of rows) {
  let a; try { a = JSON.parse(r.data); } catch (e) { continue; }
  if (!Array.isArray(a) || a.length < 4) continue;
  const key = String(a[0] || ''), email = String(a[1] || ''), name = String(a[3] || ''), active = a[7];
  if (isEmail(key)) { keyEmail++; continue; }               // was already working
  // key is NOT an email -> previously broke SSO; fixed now IF email column is valid
  if (isEmail(email)) { keyNumFixed++; }
  else { stillBroken.push({ key, email, name, active }); }
}
console.log('total_users=' + rows.length);
console.log('key_is_email (were OK)=' + keyEmail);
console.log('key_is_number WITH valid email (FIXED now)=' + keyNumFixed);
console.log('key_is_number WITHOUT valid email (STILL need a valid email)=' + stillBroken.length);
stillBroken.forEach(x => console.log('  ! key=' + x.key + ' | email=[' + x.email + '] | active=' + x.active + ' | ' + x.name));
db.close();
