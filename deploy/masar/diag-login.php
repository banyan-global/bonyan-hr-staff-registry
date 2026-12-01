<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$HR = getenv('HR_DIR') ?: '';
if ($HR === '') { foreach ([getenv('HOME') . '/domains/bonyanglobal.com/public_html/hr/server', getenv('HOME') . '/public_html/hr/server', getenv('HOME') . '/domains/hr.bonyanglobal.com/public_html/server'] as $p) if (is_file($p . '/bootstrap.php')) { $HR = $p; break; } }
if ($HR === '' || !is_file($HR . '/bootstrap.php')) { fwrite(STDERR, "HR dir not found\n"); exit(2); }
require $HR . '/bootstrap.php';
require $HR . '/auth.php';
require $HR . '/staff.php';

echo "otp_restrict=" . (string)kv_get('otp_restrict') . "\n";
echo "=== users (login accounts) ===\n";
foreach (q('SELECT * FROM users ORDER BY id') as $u) {
    echo '· ' . ($u['email'] ?? '') . ' | role=' . ($u['role'] ?? '') . ' | active=' . ($u['active'] ?? '') . ' | locked=' . ($u['locked_until'] ?? '') . ' | staff_ref=' . ($u['staff_ref'] ?? '') . ' | name=' . ($u['name'] ?? '') . "\n";
}
echo "=== staff rows matching عبدالله / الغامدي ===\n";
foreach (q('SELECT ref, status, data FROM staff ORDER BY id') as $s) {
    $d = json_decode((string)$s['data'], true) ?: [];
    $nm = ((string)($d['fullNameAr'] ?? '')) . ' ' . ((string)($d['fullNameLatin'] ?? ''));
    if (mb_strpos($nm, 'عبدالله') !== false || mb_strpos($nm, 'عبد الله') !== false || mb_strpos($nm, 'الغامدي') !== false) {
        echo '· ref=' . $s['ref'] . ' | status=' . $s['status'] . ' | name=' . trim($nm) . ' | official=' . ($d['officialEmail'] ?? '') . ' | personal=' . ($d['personalEmail'] ?? '') . "\n";
    }
}
