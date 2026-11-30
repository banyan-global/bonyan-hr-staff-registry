<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$HR = getenv('HR_DIR') ?: '';
if ($HR === '') { foreach ([getenv('HOME') . '/domains/bonyanglobal.com/public_html/hr/server', getenv('HOME') . '/public_html/hr/server', getenv('HOME') . '/domains/hr.bonyanglobal.com/public_html/server'] as $p) if (is_file($p . '/bootstrap.php')) { $HR = $p; break; } }
if ($HR === '' || !is_file($HR . '/bootstrap.php')) { fwrite(STDERR, "HR dir not found\n"); exit(2); }
require $HR . '/bootstrap.php';
require $HR . '/auth.php';
require $HR . '/staff.php';

$rows = [];
foreach (q('SELECT ref, status, data FROM staff ORDER BY id') as $r) $rows[] = $r;
echo 'total_staff=' . count($rows) . "\n";
$st = []; $emailKeys = []; $withAny = 0;
foreach ($rows as $r) {
    $s = (string)($r['status'] ?? '');
    $st[$s] = ($st[$s] ?? 0) + 1;
    $d = json_decode((string)$r['data'], true) ?: [];
    foreach ($d as $k => $v) {
        if (is_string($v) && strpos($v, '@') !== false && filter_var(trim($v), FILTER_VALIDATE_EMAIL)) {
            $emailKeys[$k] = ($emailKeys[$k] ?? 0) + 1;
        }
    }
    $hasEmail = false;
    foreach ($d as $v) { if (is_string($v) && filter_var(trim($v), FILTER_VALIDATE_EMAIL)) { $hasEmail = true; break; } }
    if ($hasEmail) $withAny++;
}
echo 'statuses=' . json_encode($st, JSON_UNESCAPED_UNICODE) . "\n";
echo 'emailKeys=' . json_encode($emailKeys, JSON_UNESCAPED_UNICODE) . "\n";
echo 'rows_with_any_valid_email=' . $withAny . "\n";
if ($rows) {
    $d = json_decode((string)$rows[0]['data'], true) ?: [];
    echo 'sample_row0_keys=' . implode(',', array_slice(array_keys($d), 0, 40)) . "\n";
    echo 'sample_row0_status=' . (string)($rows[0]['status'] ?? '') . "\n";
}
