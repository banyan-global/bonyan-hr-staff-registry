<?php
/* broadcast-hr-unify.php — إعلان لكل موظفي الموارد البشرية: توحيد الدخول عبر مسار + توقيع الرواتب.
   افتراضيًا: إحصاء/تجربة بلا إرسال. مرّر --send للإرسال الفعلي.
   يتوقف إن كان mail_only_to مضبوطًا (كي لا تذهب كل الرسائل لعنوان واحد). */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$HR = getenv('HR_DIR') ?: '';
if ($HR === '') {
    foreach ([getenv('HOME') . '/domains/bonyanglobal.com/public_html/hr/server',
              getenv('HOME') . '/public_html/hr/server',
              getenv('HOME') . '/domains/hr.bonyanglobal.com/public_html/server'] as $p) {
        if (is_file($p . '/bootstrap.php')) { $HR = $p; break; }
    }
}
if ($HR === '' || !is_file($HR . '/bootstrap.php')) { fwrite(STDERR, "HR server dir not found; set HR_DIR\n"); exit(2); }
require $HR . '/bootstrap.php';
require $HR . '/auth.php';
require $HR . '/mail.php';
require $HR . '/staff.php';

$SEND = in_array('--send', $argv, true);
$MASAR = 'https://masarbonyan.online/';
$SUBJECT = 'الموارد البشرية ضمن مسار · توحيد الدخول وتوقيع الرواتب';

$cfgSmtp = (array)cfg('smtp', []);
$fromAddr = (string)($cfgSmtp['from'] ?? ($cfgSmtp['user'] ?? 'noreply@bonyanglobal.com'));
$onlyTo = (string)cfg('mail_only_to');
echo 'from=' . $fromAddr . "\n";
echo 'mail_only_to=' . ($onlyTo !== '' ? $onlyTo : '(empty)') . "\n";

$priv = function_exists('private_refs') ? private_refs() : [];
$recips = [];
foreach (q('SELECT ref, status, data FROM staff ORDER BY id') as $s) {
    if (($s['status'] ?? '') !== 'مكتمل') continue;
    if (in_array($s['ref'], $priv, true)) continue;
    $d = json_decode((string)$s['data'], true) ?: [];
    $email = strtolower(trim((string)($d['officialEmail'] ?? '')));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $email = strtolower(trim((string)($d['personalEmail'] ?? '')));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
    $name = trim((string)($d['fullNameAr'] ?? '')) ?: trim((string)($d['fullNameLatin'] ?? ''));
    if (!isset($recips[$email])) $recips[$email] = ['email' => $email, 'name' => $name, 'ref' => $s['ref']];
}
$recips = array_values($recips);
echo 'recipients=' . count($recips) . "\n";
foreach ($recips as $r) { $e = $r['email']; $m = preg_replace('/^(.).*?(@.*)$/u', '$1***$2', $e); echo ' - ' . ($r['name'] ?: '(بلا اسم)') . ' · ' . $m . "\n"; }

$testTo = '';
foreach ($argv as $a) if (strpos($a, '--test=') === 0) $testTo = trim(substr($a, 7));
if ($testTo !== '' && filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
    $recips = [['email' => $testTo, 'name' => 'أسامة جنيدي', 'ref' => 'TEST']];
    $SEND = true;
    echo "TEST mode → sending one copy to $testTo\n";
}

if (!$SEND) { echo "DRY_RUN — no mail sent. Re-run with --send to send.\n"; exit; }
if ($onlyTo !== '') { fwrite(STDERR, "ABORT: mail_only_to is set ($onlyTo) — not sending to avoid one-address delivery.\n"); exit(3); }

function hr_unify_html(string $name, string $masar): string {
    $sb = function ($num, $txt, $numbg, $bg = '#F7F8FB', $bd = '#E6EAF1') {
        return '<td width="33%" valign="top" style="padding:0 3px;"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;background:' . $bg . ';border:1px solid ' . $bd . ';border-radius:16px;"><tr><td align="center" style="padding:14px 6px;">'
            . '<div style="width:26px;height:26px;line-height:26px;border-radius:13px;background:' . $numbg . ';color:#fff;font-size:13px;font-weight:800;font-family:Arial,sans-serif;margin:0 auto 8px;">' . $num . '</div>'
            . '<div style="font-size:12.5px;color:#1B2638;font-weight:700;line-height:1.6;">' . esc_html($txt) . '</div></td></tr></table></td>';
    };
    $arrow = '<td width="14" align="center" valign="middle" style="color:#C9A24B;font-size:20px;font-weight:800;font-family:Arial,sans-serif;">&#8249;</td>';
    $steps = '<div style="font-size:12.5px;font-weight:800;color:#8A6A1F;text-align:center;margin:2px 0 10px;">كيف تدخل الموارد البشرية؟</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" dir="rtl" style="border-collapse:separate;"><tr>'
        . $sb('١', 'افتح مسار وادخل بحسابك', '#14284B') . $arrow
        . $sb('٢', 'من القائمة اختر «الموارد البشرية»', '#14284B') . $arrow
        . $sb('٣', 'جاهز — أنت بالداخل', '#147A4E', '#EAF7F0', '#BCE2CD')
        . '</tr></table>';
    $salary = mx_note('نرجو منك بعد الدخول توقيع إقرار استلامك لما تمّ استلامه من رواتب. وإن وُجدت أشهرٌ لم تستلمها، فوقّع عليها بـ«لم تُستلم» — ليكون سجلّك المالي دقيقًا ومكتملًا.', 'gold', 'توقيع الرواتب — المستلمة وغير المستلمة');
    return mx_page([
        'eyebrow' => 'الموارد البشرية · إعلان',
        'title' => 'الدخول إلى الموارد البشرية صار عبر مسار',
        'tone' => 'navy', 'icon' => '📣',
        'pre' => 'توحيد الدخول عبر مسار، وتوقيع الرواتب المستلمة وغير المستلمة.',
        'lead' => 'مرحباً ' . esc_html($name !== '' ? $name : 'بك') . ' — إليك كيف تدخل في ثلاث خطوات، وأمر مهم بخصوص رواتبك.',
        'body' => $steps . $salary,
        'buttons' => [[$masar, 'الدخول عبر مسار', 'primary']],
        'foot' => 'إن واجهتك أي مشكلة في الدخول، تواصل مع إدارة الموارد البشرية.',
    ]);
}

$sent = 0; $fail = 0;
foreach ($recips as $r) {
    $html = hr_unify_html($r['name'], $MASAR);
    $text = "مرحباً " . ($r['name'] ?: 'بك') . ",\nأصبح الدخول إلى الموارد البشرية عبر مسار: $MASAR\nافتح مسار وادخل بحسابك ثم اختر «الموارد البشرية».\nكما نرجو توقيع إقرار استلامك لما تمّ استلامه من رواتب، وتوقيع ما لم تستلمه بـ«لم تُستلم».";
    try { send_mail($r['email'], $SUBJECT, $html, $text, 'الموارد البشرية · مجموعة بنيان العالمية', logo_inline()); $sent++; usleep(150000); }
    catch (Throwable $e) { $fail++; echo 'FAIL ' . $r['email'] . ': ' . $e->getMessage() . "\n"; }
}
echo "sent=$sent failed=$fail\n";
