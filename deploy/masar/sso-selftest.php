<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$HR = getenv('HR_DIR') ?: '';
if ($HR === '') { foreach ([getenv('HOME') . '/domains/bonyanglobal.com/public_html/hr/server', getenv('HOME') . '/public_html/hr/server'] as $p) if (is_file($p . '/bootstrap.php')) { $HR = $p; break; } }
if ($HR === '' || !is_file($HR . '/bootstrap.php')) { fwrite(STDERR, "HR dir not found\n"); exit(2); }
require $HR . '/bootstrap.php';
require $HR . '/auth.php';
require $HR . '/sso.php';

$email = $argv[1] ?? 'abdullah.m.y.alghamdi@gmail.com';

/* 1) read Masar SSO private key from masar.db props */
$mdbPath = getenv('HOME') . '/domains/srv.masarbonyan.online/masar-data/masar.db';
$mdb = new SQLite3($mdbPath, SQLITE3_OPEN_READONLY);
$priv = '';
$res = $mdb->query("SELECT k, v FROM props WHERE k LIKE '%SSO%' OR k LIKE '%PRIV%'");
while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
    echo 'prop: ' . $row['k'] . ' (len=' . strlen((string)$row['v']) . ")\n";
    if (stripos($row['k'], 'priv') !== false) $priv = (string)$row['v'];
}
if ($priv === '') { echo "NO SSO_PRIV found in props\n"; exit; }

/* 2) build a ticket for the email exactly like Masar ssoTicket */
$now = time();
$payload = ['typ' => 'sso', 'aud' => 'hr', 'iss' => 'masar', 'sub' => $email, 'iat' => $now, 'exp' => $now + 100, 'jti' => bin2hex(random_bytes(12))];
$pB64 = rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');
$sig = '';
$okSign = openssl_sign($pB64, $sig, $priv, OPENSSL_ALGO_SHA256);
if (!$okSign) { echo "openssl_sign FAILED (bad private key?)\n"; exit; }
$sB64 = rtrim(strtr(base64_encode($sig), '+/', '-_'), '=');
$token = $pB64 . '.' . $sB64;
echo 'token_len=' . strlen($token) . ' payload_b64_len=' . strlen($pB64) . ' sig_b64_len=' . strlen($sB64) . "\n";

/* 3) run HR sso_check on it */
try {
    $d = sso_check($token);
    echo "SSO_CHECK = OK  sub=" . $d['sub'] . "\n";
    $u = q1('SELECT email, role, active, locked_until FROM users WHERE email=?', [$d['sub']]);
    echo 'users_lookup=' . json_encode($u, JSON_UNESCAPED_UNICODE) . "\n";
    echo ($u && !empty($u['active'])) ? "RESULT: would LOGIN successfully\n" : "RESULT: no_account/inactive\n";
} catch (Throwable $e) {
    echo "SSO_CHECK = FAIL reason=" . $e->getMessage() . "\n";
}
