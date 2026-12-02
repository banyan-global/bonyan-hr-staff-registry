#!/usr/bin/env node
/* insert-enhance.js <htmlFile> [apply|revert|check]
   Inserts ONE clean external <script> tag for the login enhancement right
   before the single closing </body>. Aborts loudly if the file does not have
   exactly one </body>. Idempotent and fully reversible. No inline JS. */
'use strict';
var fs = require('fs');
var file = process.argv[2];
var mode = process.argv[3] || 'apply';
if (!file) { console.error('usage: insert-enhance.js <file> [apply|revert|check]'); process.exit(2); }
var MARK = 'masar-login-enhance.js';
var TAG = '<script src="/assets/masar-login-enhance.js?v=1" defer></script>';
var s = fs.readFileSync(file, 'utf8');
var has = s.indexOf(MARK) > -1;

if (mode === 'check') { console.log(file + ': enhance=' + (has ? 'present' : 'absent') + ' bodyTags=' + ((s.match(/<\/body>/gi) || []).length)); process.exit(0); }

if (mode === 'revert') {
  s = s.replace(/\s*<script src="\/assets\/masar-login-enhance\.js[^>]*><\/script>/g, '');
  fs.writeFileSync(file, s); console.log('REVERTED ' + file + ' bytes=' + s.length); process.exit(0);
}

/* apply */
if (has) { console.log('ALREADY present in ' + file + ' (no change)'); process.exit(0); }
var m = s.match(/<\/body>/gi) || [];
if (m.length !== 1) { console.error('ABORT: expected exactly one </body> in ' + file + ', found ' + m.length); process.exit(1); }
s = s.replace(/<\/body>/i, TAG + '</body>');
fs.writeFileSync(file, s);
console.log('INSERTED into ' + file + ' bytes=' + s.length);
