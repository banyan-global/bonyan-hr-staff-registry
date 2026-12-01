<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$HR = getenv('HR_DIR') ?: '';
if ($HR === '') { foreach ([getenv('HOME') . '/domains/bonyanglobal.com/public_html/hr/server', getenv('HOME') . '/public_html/hr/server', getenv('HOME') . '/domains/hr.bonyanglobal.com/public_html/server'] as $p) if (is_file($p . '/bootstrap.php')) { $HR = $p; break; } }
if ($HR === '' || !is_file($HR . '/bootstrap.php')) { fwrite(STDERR, "HR dir not found\n"); exit(2); }
require $HR . '/bootstrap.php';
require $HR . '/auth.php';

echo "=== recent unified-login (SSO) audit entries ===\n";
foreach (q("SELECT at, ref, action, detail, actor, ip FROM audit WHERE action LIKE '%موحّد%' OR action LIKE '%مسار%' OR action LIKE '%دخول%' ORDER BY id DESC LIMIT 40") as $r) {
    echo substr((string)$r['at'], 0, 16) . ' | ' . $r['action'] . ' | why/detail=' . $r['detail'] . ' | actor=' . $r['actor'] . "\n";
}
