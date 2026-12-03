'use strict';
/* app-mailtest.js — run the app's OWN mailer.test(to) via its real deliver() path.
   Must be run from /opt/masar/app so relative requires resolve. */
const { Store } = require('/opt/masar/app/lib/store');
const { Mailer } = require('/opt/masar/app/lib/mailer');
const store = new Store('/opt/masar/masar-data');
const m = new Mailer(store, (...a) => console.log('[mailer]', ...a.map(x => typeof x === 'string' ? x : JSON.stringify(x))));
const TO = process.argv[2] || 'osama.mo.bonyan@gmail.com';
(async () => {
  try {
    const r = await m.test(TO);
    console.log('TEST_RESULT: ' + JSON.stringify(r));
  } catch (e) {
    console.log('TEST_ERROR: ' + (e && e.message));
    console.log((e && e.stack) ? e.stack.split('\n').slice(0, 4).join('\n') : '');
  }
  process.exit(0);
})();
