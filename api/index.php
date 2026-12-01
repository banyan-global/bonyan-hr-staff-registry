<?php
/**
 * Bonyan HR · نقطة الخادم الوحيدة: https://hr.bonyanglobal.com/api/
 * POST: جسم JSON فيه action (نفس بروتوكول Apps Script السابق لتعمل الواجهات كما هي)
 * GET : action=countries | file | me | backupDownload
 */
declare(strict_types=1);
require __DIR__ . '/../server/bootstrap.php';
require __DIR__ . '/../server/auth.php';
require __DIR__ . '/../server/files.php';
require __DIR__ . '/../server/mail.php';
require __DIR__ . '/../server/staff.php';
require __DIR__ . '/../server/admin.php';
require __DIR__ . '/../server/export.php';
require __DIR__ . '/../server/requests.php';
require __DIR__ . '/../server/reqtalk.php';
require __DIR__ . '/../server/passkey.php';
require __DIR__ . '/../server/hrx.php';
require __DIR__ . '/../server/hrplus.php';
require __DIR__ . '/../server/myfin.php';
require __DIR__ . '/../server/releases.php';
require __DIR__ . '/../server/sso.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: DENY');

function out(array $o, int $status = 200): void { http_response_code($status); echo json_encode($o, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE); }

/* الطلبات التي تغيّر شيئًا لا تُقبل إلا من نفس الموقع (حماية إضافية مع SameSite=Strict) */
function same_origin(): bool {
    $o = (string)($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($o === '') return true;
    $h = parse_url($o, PHP_URL_HOST);
    return $h && strcasecmp($h, (string)($_SERVER['HTTP_HOST'] ?? '')) === 0 || ($h && strcasecmp($h, (string)parse_url((string)cfg('site_url'), PHP_URL_HOST)) === 0);
}

try {
    try { data_fix_entities_2611(); } catch (Throwable $e) { }
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET') {
        $a = (string)($_GET['action'] ?? '');
        if ($a === 'countries') { header('Cache-Control: public, max-age=120'); out(countries()); }
        elseif ($a === 'file') file_serve();
        elseif ($a === 'me') out(auth_me());
        elseif ($a === 'backupDownload') backup_download();
        elseif ($a === 'exportXlsx') export_xlsx();
        elseif ($a === 'zip') staff_zip();
        elseif ($a === 'cv') cv_serve();
        elseif ($a === 'ssoCheck') sso_registered();
        elseif ($a === 'sso') sso_enter();
        else out(['ok' => true, 'service' => 'Bonyan HR · Global Staff Registry', 'v' => BHR_VERSION]);
        exit;
    }
    if ($method !== 'POST') throw new HttpError('method', 405);
    if (!same_origin()) throw new HttpError('forbidden_origin', 403);
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') throw new HttpError('empty');
    $b = json_decode($raw, true);
    if (!is_array($b)) throw new HttpError('bad_json');
    kv_gc();
    $map = [
        /* النموذج العام */
        'submit' => fn() => submit((array)($b['payload'] ?? [])), 'upload' => fn() => upload($b), 'finalize' => fn() => finalize($b), 'cardImg' => fn() => card_img($b),
        /* الدخول والحسابات */
        'authStart' => fn() => auth_start($b), 'authVerify' => fn() => auth_verify($b), 'authMe' => fn() => auth_me(), 'authLogout' => fn() => auth_logout(), 'me' => fn() => me_get(),
        'deviceHello' => fn() => device_hello(), 'deviceLogin' => fn() => device_login(), 'deviceForget' => fn() => device_forget(),
        'pkLoginStart' => fn() => pk_login_start(), 'pkLoginFinish' => fn() => pk_login_finish($b), 'pkRegStart' => fn() => pk_reg_start(), 'pkRegFinish' => fn() => pk_reg_finish($b),
        'secList' => fn() => sec_list(), 'secRemove' => fn() => sec_remove($b),
        'usersList' => fn() => users_list(), 'rolePermsSave' => fn() => role_perms_save($b), 'usersSave' => fn() => users_save($b), 'usersUnlock' => fn() => users_unlock($b), 'sessionsRevoke' => fn() => sessions_revoke($b),
        /* لوحة الموارد البشرية */
        'list' => fn() => admin_list(), 'photo' => fn() => photo($b), 'adminUpdate' => fn() => admin_update($b), 'adminUpload' => fn() => admin_upload($b),
        'adminMail' => fn() => admin_mail($b), 'message' => fn() => admin_message($b), 'messageWa' => fn() => message_wa($b), 'messages' => fn() => messages_list($b), 'audit' => fn() => audit_list($b),
        'fileHistory' => fn() => file_history($b), 'fileRestore' => fn() => file_restore($b), 'fileRemove' => fn() => file_remove($b), 'privateSetup' => fn() => private_setup($b), 'staffVerify' => fn() => staff_verify($b), 'staffMailApprove' => fn() => staff_mail_approve($b),
        'backups' => fn() => backups_list(), 'backupNow' => fn() => backup_now(), 'health' => fn() => health(),
        /* طلبات المنسوبين */
        'reqCreate' => fn() => req_create($b), 'reqList' => fn() => req_list($b), 'reqDecide' => fn() => req_decide($b), 'reqCancel' => fn() => req_cancel($b), 'reqDelete' => fn() => req_delete($b), 'payMonth' => fn() => pay_month($b),
        'reqReferCands' => fn() => req_refer_cands(), 'reqRefer' => fn() => req_refer($b), 'reqReferDone' => fn() => req_refer_done($b),
        'actList' => fn() => act_list($b), 'actSave' => fn() => act_save($b), 'actDecide' => fn() => act_decide($b), 'actAck' => fn() => act_ack($b), 'actVoid' => fn() => act_void($b),
        'pushSub' => fn() => push_sub($b), 'pushUnsub' => fn() => push_unsub($b), 'attToday' => fn() => att_today($b), 'attCheck' => fn() => att_check($b), 'attFix' => fn() => att_fix($b),
        'evList' => fn() => ev_gone(), 'evSave' => fn() => ev_gone(), 'evAck' => fn() => ev_gone(), 'evDelete' => fn() => ev_gone(),
        'jobList' => fn() => job_list($b), 'jobSave' => fn() => job_save($b), 'jobsPublic' => fn() => jobs_public($b), 'jobApply' => fn() => job_apply($b), 'appSet' => fn() => app_set($b),
        'myFin' => fn() => my_fin($b), 'payConfList' => fn() => pay_conf_list($b), 'payYearOverview' => fn() => pay_year_overview($b), 'payConfirm' => fn() => pay_confirm($b), 'paySignReset' => fn() => pay_sign_reset($b), 'paySignRetro' => fn() => pay_sign_retro($b), 'paySignReq' => fn() => pay_signreq_send($b), 'paySelfSign' => fn() => pay_self_sign($b), 'paySignReqStop' => fn() => pay_signreq_stop($b), 'payReviewSend' => fn() => pay_review_send($b), 'otpLock' => fn() => otp_lock_set($b),
    'relList' => fn() => rel_list($b), 'relSave' => fn() => rel_save($b), 'relDelete' => fn() => rel_delete($b), 'relSend' => fn() => rel_send($b), 'salHistGet' => fn() => sal_hist_get($b), 'salHistSave' => fn() => sal_hist_save($b), 'expList' => fn() => exp_list($b), 'expSave' => fn() => exp_save($b), 'expDelete' => fn() => exp_delete($b), 'cusList' => fn() => cus_list($b), 'cusSelf' => fn() => cus_self_save($b), 'cusSave' => fn() => cus_save($b), 'cusReturn' => fn() => cus_return($b), 'cusAck' => fn() => cus_ack($b), 'reqTrack' => fn() => req_track($b), 'reqForms' => fn() => req_forms(), 'reqColleagues' => fn() => req_colleagues($b), 'reqFile' => fn() => req_file_up($b), 'reqMsg' => fn() => req_msg($b), 'reqResubmit' => fn() => req_resubmit($b), 'noteList' => fn() => note_list(), 'noteRead' => fn() => note_read($b), 'reqSupsSave' => fn() => req_sups_save($b), 'reqAct' => fn() => req_act($b), 'reqActDo' => fn() => req_act_do($b),
        /* الوحدات المتكاملة */
        'siteGet' => fn() => site_get(), 'uiSave' => fn() => ui_save($b), 'siteSave' => fn() => site_save($b), 'geoResolve' => fn() => geo_resolve($b), 'myExtra' => fn() => my_extra(), 'leaveBalances' => fn() => leave_balances(),
        'attUpload' => fn() => att_upload($b), 'attImport' => fn() => att_import($b), 'attMonth' => fn() => att_month($b), 'attMy' => fn() => att_my($b), 'attUndo' => fn() => att_batch_undo($b),
        'newsList' => fn() => news_list($b), 'newsSave' => fn() => news_save($b), 'newsDelete' => fn() => news_delete($b), 'newsRead' => fn() => news_read($b), 'newsReaders' => fn() => news_readers($b), 'reqFormsSave' => fn() => req_forms_save($b), 'reqFinalsSave' => fn() => req_finals_save($b),
        /* تحديث المنسوب لبياناته */
        'selfStart' => fn() => self_start($b), 'selfUpdate' => fn() => self_update($b), 'selfUpload' => fn() => self_upload($b), 'selfFinish' => fn() => self_finish($b),
        /* الاستيراد من النظام القديم (بمفتاح مؤقت) */
        'importRow' => fn() => import_row($b), 'importFile' => fn() => import_file($b), 'importAudit' => fn() => import_audit($b), 'importMailed' => fn() => import_mailed($b), 'importStats' => fn() => import_stats($b),
    ];
    $a = (string)($b['action'] ?? '');
    if (!isset($map[$a])) throw new HttpError('unknown action');
    private_guard($b, $a);
    out($map[$a]());
    /* تنبيهات الحضور بلا مهمة مجدولة: تُفحص بعد إرسال الرد، مرة كل ٤ دقائق على الأكثر */
    if (function_exists('litespeed_finish_request')) litespeed_finish_request(); elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    run_deferred();
    try { att_push_tick(); } catch (Throwable $e) { }
    try { req_watch_digest_tick(); } catch (Throwable $e) { error_log('[bonyan-hr] digest ' . $e->getMessage()); }
    try { pay_receipt_migrate_once(); } catch (Throwable $e) { error_log('[bonyan-hr] receipt migrate ' . $e->getMessage()); }
    try { pay_unsign_system_once(); } catch (Throwable $e) { error_log('[bonyan-hr] unsign system ' . $e->getMessage()); }
    try { pay_sign_2425_once(); } catch (Throwable $e) { error_log('[bonyan-hr] sign2425 ' . $e->getMessage()); }
    try { pay_sign_pastyears_once(); } catch (Throwable $e) { error_log('[bonyan-hr] sign past ' . $e->getMessage()); }
    try { rel_sync(); } catch (Throwable $e) { error_log('[bonyan-hr] rel sync ' . $e->getMessage()); }
    try { pay_signreq_cancel_once(); } catch (Throwable $e) { error_log('[bonyan-hr] signreq cancel ' . $e->getMessage()); }
    try { pay_signreq_tick(); } catch (Throwable $e) { error_log('[bonyan-hr] signreq ' . $e->getMessage()); }
    try { pay_review_broadcast_once(); } catch (Throwable $e) { error_log('[bonyan-hr] review bcast ' . $e->getMessage()); }
    try { pay_yearreview_sendall_once(); } catch (Throwable $e) { error_log('[bonyan-hr] yr all ' . $e->getMessage()); }
} catch (HttpError $e) {
    out(['ok' => false, 'error' => $e->getMessage()], $e->status >= 500 ? $e->status : 200);
} catch (Throwable $e) {
    error_log('[bonyan-hr] ' . $e);
    try { audit_log('', 'خطأ', mb_substr($e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine(), 0, 500)); } catch (Throwable $e2) { }
    out(['ok' => false, 'error' => 'server_error'], 500);
}
