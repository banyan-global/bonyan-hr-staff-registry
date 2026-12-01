<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$HR = getenv('HOME') . '/domains/bonyanglobal.com/public_html/hr/server';
if (!is_file($HR . '/bootstrap.php')) { foreach (glob(getenv('HOME') . '/domains/*/public_html/hr/server/bootstrap.php') as $g) { $HR = dirname($g); break; } }
require $HR . '/bootstrap.php';
require $HR . '/auth.php';
foreach (q("SELECT at, detail, ip FROM audit WHERE action='SSO_DBG' ORDER BY id DESC LIMIT 8") as $r) {
    echo substr((string)$r['at'], 0, 19) . ' | ' . $r['detail'] . ' | ip=' . $r['ip'] . "\n";
}
