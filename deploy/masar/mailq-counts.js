'use strict';
const { DatabaseSync } = require('node:sqlite');
const d = new DatabaseSync('/opt/masar/masar-data/masar.db');
const pending = d.prepare('SELECT COUNT(*) n FROM mailq WHERE tries<8').get().n;
const poison = d.prepare('SELECT COUNT(*) n FROM mailq WHERE tries>=8').get().n;
const np = d.prepare('SELECT MAX(at) a FROM mailq WHERE tries<8').get().a;
console.log('pending(tries<8)=' + pending + '  poison(tries>=8)=' + poison + '  newest_pending=' + np);
console.log('--- pending rows (newest 10) ---');
for (const r of d.prepare('SELECT id,tries,at,last,substr(err,1,50) err FROM mailq WHERE tries<8 ORDER BY id DESC LIMIT 10').all()) {
  console.log(JSON.stringify(r));
}
