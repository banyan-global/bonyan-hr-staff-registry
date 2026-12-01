<?php
/* patch-sso-debug.php — adds failure-path logging to sso_enter (captures the real bad token).
   run: php patch-sso-debug.php          -> patch (backup .bak_dbg)
        php patch-sso-debug.php revert    -> restore original */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$f = getenv('HOME') . '/domains/bonyanglobal.com/public_html/hr/server/sso.php';
if (!is_file($f)) { foreach (glob(getenv('HOME') . '/domains/*/public_html/hr/server/sso.php') as $g) { $f = $g; break; } }
if (!is_file($f)) { echo "sso.php not found\n"; exit(2); }

if (($argv[1] ?? '') === 'revert') {
    if (is_file($f . '.bak_dbg')) { file_put_contents($f, file_get_contents($f . '.bak_dbg')); echo "REVERTED\n"; echo shell_exec('php -l ' . escapeshellarg($f) . ' 2>&1'); }
    else echo "no backup found\n";
    exit;
}

$s = file_get_contents($f);
if (strpos($s, 'SSO_DBG') !== false) { echo "ALREADY_PATCHED\n"; exit(0); }
$old = 'catch (Throwable $e) { $fail($e->getMessage()); return; }';
$n = substr_count($s, $old);
if ($n !== 1) { echo "MATCH_COUNT=$n (abort)\n"; exit(1); }
$new = "catch (Throwable \$e) { \$__t=(string)(\$_GET['t']??''); \$__p=explode('.',\$__t,2); \$__pj=json_decode(sso_b64url_decode(\$__p[0]??''),true); \$__d='len='.strlen(\$__t).' dot='.(strpos(\$__t,'.')!==false?'y':'n'); if(is_array(\$__pj)){\$__d.=' sub=['.(\$__pj['sub']??'?').'] jti='.(\$__pj['jti']??'?').' iat='.(\$__pj['iat']??'?').' exp='.(\$__pj['exp']??'?').' typ='.(\$__pj['typ']??'?').' aud='.(\$__pj['aud']??'?');}else{\$__d.=' payloadDecodeFail p0len='.strlen(\$__p[0]??'').' p0head='.substr(\$__p[0]??'',0,24);} audit_log('','SSO_DBG',\$e->getMessage().' | '.\$__d); \$fail(\$e->getMessage()); return; }";
file_put_contents($f . '.bak_dbg', $s);
file_put_contents($f, str_replace($old, $new, $s));
echo "PATCHED ok -> $f (backup .bak_dbg)\n";
echo shell_exec('php -l ' . escapeshellarg($f) . ' 2>&1');
