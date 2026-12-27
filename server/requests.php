<?php
/**
 * طلبات المنسوبين: إجازة · أمر إركاب · تعريف بالراتب
 * - لكل طلب رقم ثابت (LV-2026-0001) ومسار اعتماد، ويُسجَّل كل قرار باسم صاحبه ووقته
 * - المنسوب يقدّم من صفحته، والموارد البشرية تستطيع التقديم نيابة عنه
 * - الإجازة بآلية النظام السابق: المسؤول المباشر (يختاره المنسوب) يعتمد أو يعدّل أو يرفض، ثم المدير العام،
 *   ورسائل البريد السبع بقالبها، وأزرار البريد تفتح صفحة القرار ولا تنفّذ شيئًا بمجرد فتح الرابط
 * - المتابعة متاحة بلا دخول برقم الطلب والبريد المسجّل (دون تفاصيل حساسة)
 */
declare(strict_types=1);

const REQ_TYPES = [
    'leave'  => ['LV', 'طلب إجازة', 'BNY-F-HR-05'],
    'travel' => ['TR', 'أمر إركاب / مهمة رسمية', 'BNY-F-HR-08'],
    'cert'   => ['CR', 'تعريف بالراتب أو شهادة خبرة', 'BNY-F-HR-16'],
    'perm'   => ['PM', 'طلب استئذان', 'BNY-F-HR-06'],
    'ot'     => ['OT', 'طلب عمل إضافي', 'BNY-F-HR-07'],
    'loan'   => ['LN', 'طلب سلفة على الراتب', 'BNY-F-HR-09'],
    'resume' => ['RS', 'إشعار مباشرة عمل', 'BNY-F-HR-10'],
    'train'  => ['TN', 'طلب تدريب', 'BNY-F-HR-11'],
    'resign' => ['RG', 'طلب استقالة', 'BNY-F-HR-12'],
    'clear'  => ['CL', 'إخلاء طرف', 'BNY-F-HR-13'],
    'hire'   => ['HN', 'طلب احتياج وظيفي', 'BNY-F-HR-14'],
    'access' => ['AC', 'طلب صلاحية على نظام', 'BNY-F-HR-17'],
    'safety' => ['SF', 'بلاغ سلامة وصحة مهنية', 'BNY-F-HR-18'],
    'med'    => ['MD', 'طلب علاج', 'BNY-F-HR-19'],
    'dues'   => ['DU', 'طلب مستحقات مالية', 'BNY-F-HR-20'],
    'service' => ['SV', 'طلب خدمة', 'BNY-F-HR-21'],
];
/* الأنواع المبنية بمخطط حقول: [المفتاح، الاسم، النوع، إلزامي، خيارات أو حدود، تلميح]
   الأنواع: text · area · date · time · month · int · money · seg · reqref (طلب إجازة/إركاب معتمد للمنسوب نفسه)
   · country (اسم دولة من القائمة) · city (مدينة، وخياره مفتاح حقل الدولة لاقتراح مدنها)
   القوائم التي تزيد على أربعة خيارات تظهر في النموذج قائمةً منسدلة بدل الأزرار (حتى لا تزدحم على الجوال) */
const REQ_SCHEMA = [
    /* أمر الإركاب: بيانات الجواز والميلاد والتواصل والجهة تُؤخذ من ملف المنسوب، فلا يُعاد طلبها (كانت في النظام السابق) */
    'travel' => [['kind', 'نوع السفر', 'seg', 1, ['مهمة رسمية', 'سفر في إجازة']], ['fromCountry', 'دولة الانطلاق', 'country', 1], ['fromCity', 'مدينة الانطلاق', 'city', 1, 'fromCountry'], ['toCountry', 'دولة الوجهة', 'country', 1], ['toCity', 'مدينة الوجهة', 'city', 1, 'toCountry'],
        ['from', 'تاريخ الرحلة', 'date', 1], ['to', 'تاريخ العودة', 'date', 1], ['transport', 'وسيلة السفر', 'seg', 1, ['طيران', 'بري', 'لا يلزم']], ['stay', 'السكن', 'seg', 1, ['يلزم سكن', 'لا يلزم']],
        ['family', 'هل يرافقك أحد من أسرتك؟', 'seg', 0, ['لا', 'نعم']], ['companions', 'المرافقون من الأسرة', 'people', 0],
        ['advance', 'سلفة مصاريف المهمة (ر.س)', 'money', 0, [0, 1000000]], ['purpose', 'الغرض من السفر', 'area', 1, [3, 1500], 'مثال: زيارة إشرافية لمراكز التدريب، أو قضاء الإجازة السنوية مع الأسرة'],
        ['booking', 'ملاحظات الحجز', 'area', 0, [0, 600], 'اختياري: موعد أو رحلة مفضّلة، شركة طيران، مقعد أو وجبة خاصة']],
    'cert' => [['kind', 'نوع الخطاب', 'seg', 1, ['تعريف بالراتب', 'تعريف بدون راتب', 'شهادة خبرة']], ['purpose', 'الغرض من الخطاب', 'seg', 1, ['بنك', 'سفارة', 'جهة حكومية', 'أخرى']],
        ['to', 'الجهة الموجّه إليها', 'text', 1, [2, 160], 'مثال: البنك الأهلي، سفارة إندونيسيا'], ['lang', 'لغة الخطاب', 'seg', 1, ['العربية', 'الإنجليزية']], ['note', 'ملاحظات', 'area', 0, [0, 800]]],
    'access' => [['system', 'النظام', 'text', 1, [2, 120], 'مثال: منصة مسار، البريد الرسمي، نظام المحاسبة'], ['perm', 'الصلاحية المطلوبة', 'text', 1, [2, 200], 'مثال: اطلاع على تقارير الحضور'],
        ['dur', 'مدة الصلاحية', 'seg', 1, ['دائمة', 'مؤقتة']], ['until', 'تنتهي في (للمؤقتة)', 'date', 0], ['reason', 'المبرر', 'area', 1, [3, 800]]],
    'safety' => [['kind', 'نوع البلاغ', 'seg', 1, ['حادث أو إصابة', 'حادث وشيك', 'خطر محتمل', 'سلامة الحريق', 'جولة تفتيش', 'تمرين إخلاء']], ['level', 'درجة الخطورة', 'seg', 1, ['منخفضة', 'متوسطة', 'مرتفعة', 'حرجة']],
        ['title', 'وصف مختصر', 'text', 1, [3, 160], 'مثال: تسرب مياه قرب لوحة الكهرباء'], ['place', 'الموقع', 'text', 1, [2, 160], 'المبنى والطابق أو القاعة'], ['day', 'تاريخ الحدث', 'date', 1],
        ['hurt', 'المصابون', 'text', 0, [0, 200], 'اتركه فارغًا إن لم توجد إصابات'], ['details', 'التفاصيل', 'area', 1, [3, 1500]]],
    'perm' => [['kind', 'نوع الاستئذان', 'seg', 1, ['تأخر صباحي', 'خروج مبكر', 'خروج أثناء الدوام']], ['day', 'التاريخ', 'date', 1], ['fromT', 'من الساعة', 'time', 1], ['toT', 'إلى الساعة', 'time', 1],
        ['reason', 'السبب', 'area', 1, [3, 800], 'مثال: مراجعة مستشفى']],
    'ot' => [['day', 'التاريخ', 'date', 1], ['fromT', 'من الساعة', 'time', 1], ['toT', 'إلى الساعة', 'time', 1], ['tasks', 'المهام المنجزة أو المطلوبة', 'area', 1, [3, 1200], 'ما الذي أُنجز في هذا الوقت؟']],
    'loan' => [['amount', 'مبلغ السلفة', 'money', 1, [100, 200000]], ['months', 'عدد الأقساط الشهرية', 'int', 1, [1, 24]], ['start', 'شهر بداية الخصم', 'month', 1], ['reason', 'سبب السلفة', 'area', 1, [3, 800]]],
    'resume' => [['kind', 'نوع المباشرة', 'seg', 1, ['عودة من إجازة', 'عودة من مهمة رسمية', 'تعيين جديد']], ['link', 'الطلب المرتبط', 'reqref', 0, ['leave', 'travel']], ['day', 'تاريخ المباشرة الفعلي', 'date', 1], ['note', 'ملاحظات', 'area', 0, [0, 800]]],
    'train' => [['program', 'اسم البرنامج التدريبي', 'text', 1, [3, 160]], ['provider', 'الجهة المنفذة', 'text', 1, [2, 160]], ['mode', 'طريقة التنفيذ', 'seg', 1, ['حضوري', 'عن بعد', 'مدمج']], ['from', 'تاريخ البداية', 'date', 1], ['to', 'تاريخ النهاية', 'date', 1],
        ['cost', 'التكلفة التقديرية (ر.س)', 'money', 0, [0, 1000000]], ['url', 'رابط البرنامج أو إعلانه', 'url', 0, [0, 300], 'اختياري: https://…'], ['benefit', 'العائد المتوقع على العمل', 'area', 1, [3, 1200]]],
    'resign' => [['lastDay', 'آخر يوم عمل مقترح', 'date', 1], ['reason', 'أسباب الاستقالة', 'area', 1, [3, 1500]], ['note', 'ملاحظات للتسليم', 'area', 0, [0, 800], 'المهام التي ستسلّمها ولمن']],
    'clear' => [['why', 'سبب إخلاء الطرف', 'seg', 1, ['استقالة', 'انتهاء العقد', 'إنهاء خدمة', 'نقل إلى جهة أخرى']], ['link', 'طلب الاستقالة المرتبط', 'reqref', 0, ['resign']], ['lastDay', 'آخر يوم عمل', 'date', 1],
        ['dues', 'المستحقات والالتزامات', 'area', 0, [0, 1200], 'مثال: رصيد إجازات، سلفة متبقية، مكافأة نهاية الخدمة'], ['note', 'ملاحظات', 'area', 0, [0, 800]]],
    'hire' => [['title', 'المسمى الوظيفي المطلوب', 'text', 1, [2, 120]], ['entity', 'الجهة', 'entity', 1, [2, 120]], ['country', 'دولة العمل', 'country', 1], ['department', 'الإدارة أو القسم', 'text', 0, [0, 120]], ['count', 'العدد المطلوب', 'int', 1, [1, 50]],
        ['contract', 'نوع العقد', 'seg', 1, ['دوام كامل', 'دوام جزئي', 'مؤقت', 'تعاقد']], ['needBy', 'تاريخ الاحتياج', 'date', 1], ['budget', 'الراتب أو الميزانية التقديرية', 'money', 0, [0, 10000000]],
        ['quals', 'المؤهلات والخبرات المطلوبة', 'area', 1, [3, 1500]], ['reason', 'مبرر الاحتياج', 'area', 1, [3, 1500]]],
    /* طلب علاج: للموظف أو أحد أفراد أسرته — ما المطلوب (خطاب تحويل، تغطية، تعويض) مع التقرير أو الفاتورة */
    'med' => [['kind', 'نوع العلاج', 'seg', 1, ['مراجعة طبية', 'علاج أسنان', 'عملية أو تنويم', 'فحوصات أو تحاليل', 'صرف أدوية', 'علاج طبيعي', 'أخرى']],
        ['forWhom', 'المستفيد', 'seg', 1, ['الموظف نفسه', 'أحد أفراد أسرته']], ['patient', 'اسم المستفيد وصلة قرابته', 'text', 0, [0, 120], 'مثال: محمد (ابن)'],
        ['need', 'المطلوب', 'seg', 1, ['خطاب تحويل للمستشفى', 'تغطية تكلفة العلاج', 'تعويض عن مبلغ دفعته']],
        ['facility', 'المستشفى أو الجهة الطبية', 'text', 1, [2, 160], 'مثال: مستشفى الحمادي'], ['city', 'المدينة', 'text', 0, [0, 80]],
        ['date', 'تاريخ العلاج أو موعده', 'date', 1], ['cost', 'التكلفة أو المبلغ (ر.س)', 'money', 0, [0, 1000000]],
        ['file', 'التقرير الطبي أو الفاتورة', 'file', 0], ['details', 'وصف الحالة والعلاج المطلوب', 'area', 1, [5, 1500]]],
    /* مستحقات مالية: ما يطالب به الموظف من راتب أو بدل أو مكافأة أو تعويض، بالمبلغ والعملة والفترة */
    'dues' => [['kind', 'نوع المستحق', 'seg', 1, ['راتب متأخر أو ناقص', 'بدل سكن أو نقل أو اتصال', 'مكافأة أو حافز', 'عمل إضافي غير مصروف', 'تعويض عن مصروفات', 'مستحقات نهاية الخدمة', 'أخرى']],
        ['amount', 'المبلغ المطالب به', 'num', 1, [1, 10000000]], ['cur', 'العملة', 'seg', 1, ['ريال سعودي', 'روبية إندونيسية', 'دولار أمريكي', 'أخرى']],
        ['month', 'عن شهر أو أكثر', 'months', 0], ['method', 'طريقة الصرف المفضلة', 'seg', 0, ['مع الراتب القادم', 'تحويل بنكي مستقل']],
        ['file', 'مستند داعم (فاتورة أو كشف)', 'file', 0], ['details', 'تفاصيل المطالبة وسببها', 'area', 1, [5, 1500]]],
    /* طلب خدمة: نموذج مفتوح لأي احتياج لا يغطّيه نموذج آخر — حقول تنظيمية في البداية ثم وصف حر لما يطلبه الموظف */
    'service' => [['kind', 'نوع الخدمة', 'seg', 1, ['خدمة تقنية (أنظمة أو أجهزة أو حسابات)', 'خدمة إدارية', 'موارد ومستلزمات مكتبية', 'صيانة ومرافق', 'خدمة مالية أو محاسبية', 'وثائق وخطابات', 'دعم وتدريب', 'أخرى']],
        ['title', 'عنوان الطلب', 'text', 1, [3, 160], 'عبارة مختصرة توضّح المطلوب، مثال: تجهيز حساب بريد لموظف جديد'],
        ['priority', 'الأولوية', 'seg', 1, ['عادية', 'مهمة', 'عاجلة']],
        ['forEntity', 'الجهة المعنية بالتنفيذ', 'text', 0, [0, 120], 'اختياري: القسم أو الجهة التي يُتوقع أن تنفّذ الطلب إن عُرِفت'],
        ['needBy', 'تاريخ الحاجة', 'date', 0],
        ['file', 'مرفق داعم', 'file', 0],
        ['details', 'تفاصيل الطلب — ماذا تحتاج بالضبط؟', 'area', 1, [5, 2000], 'اشرح طلبك بحرية: ما المطلوب، ولماذا، وأي معلومات تساعد على تنفيذه']]
];
/* مسار الاعتماد الافتراضي لكل نوع: [نوع الخطوة، القيمة، اسم الخطوة]
   manager = المسؤول المباشر الذي يختاره المنسوب من قائمة المسؤولين (كما في النظام السابق) */
const REQ_CHAINS = [
    'leave'  => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'travel' => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'cert'   => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'perm'   => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'ot'     => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'loan'   => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'resume' => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'train'  => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'resign' => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'clear'  => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'hire'   => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'access' => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'safety' => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'med'    => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'dues'   => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
    'service' => [['manager', '', 'المسؤول المباشر'], ['role', 'hr', 'الموارد البشرية']],
];
/* إصدار المسار الموحّد: عند تغييره يُعاد ضبط مسارات كل النماذج على المسار الافتراضي أعلاه مرة واحدة (مع إبقاء حالة التفعيل) */
const REQ_FLOW_VER = '2';
/* نماذج أُوقفت: لا تُقدَّم ولا تظهر في القوائم، وتبقى طلباتها السابقة كما هي */
const REQ_RETIRED = ['train'];
const REQ_ST = ['pending' => 'قيد الإجراء', 'returned' => 'بانتظار تعديل الموظف', 'approved' => 'معتمد', 'rejected' => 'مرفوض', 'cancelled' => 'ملغى'];
/* أنواع الإجازة الستة في النظام السابق، و«بدون راتب» التي كانت في المنصة */
const LEAVE_KINDS = ['اعتيادية (سنوية)', 'تعويضية', 'مرضية', 'دراسة / تدريب', 'طارئة (اضطرارية)', 'أمومة', 'حج', 'زواج', 'وفاة قريب', 'بدون راتب', 'أخرى'];
/* الأنواع التي لها رصيد مستقل لا يُتجاوز (المرضية تُتجاوز بأجر مخفّض فتُنبّه ولا تُمنع) */
const LEAVE_RELATIONS = ['الأب أو الأم', 'الزوج أو الزوجة', 'الابن أو الابنة', 'الأخ أو الأخت', 'الجد أو الجدة', 'قريب آخر'];
const LEAVE_STRICT = ['طارئة (اضطرارية)', 'أمومة', 'حج', 'زواج', 'وفاة قريب'];
const LEAVE_KIND_OLD = ['اعتيادية' => 'اعتيادية (سنوية)', 'اضطرارية' => 'طارئة (اضطرارية)'];
const CERT_KINDS = ['تعريف بالراتب', 'شهادة خبرة', 'تعريف بدون راتب'];
const REQ_LINK_DAYS = 30; /* صلاحية روابط القرار في البريد */

function req_str($v, int $max = 300): string { return mb_substr(safe_text($v ?? ''), 0, $max); }
function req_date($v): string { $v = trim((string)$v); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && checkdate((int)substr($v, 5, 2), (int)substr($v, 8, 2), (int)substr($v, 0, 4)) ? $v : ''; }
/* أيام تقويمية شاملة اليومين (كالنظام السابق) */
function req_days(string $a, string $b): int { if (!$a || !$b) return 0; $d = (int)round((strtotime($b) - strtotime($a)) / 86400) + 1; return max(0, $d); }
function leave_kind_norm(string $k): string { return LEAVE_KIND_OLD[$k] ?? $k; }

/* بيانات الإجازة: $strict للتقديم الجديد، والتعديل يتسامح مع الطلبات القديمة التي ليس فيها كل الحقول */
function req_clean_leave(array $d, bool $strict = true): array {
    $k = leave_kind_norm((string)($d['kind'] ?? ''));
    $o = ['kind' => in_array($k, LEAVE_KINDS, true) ? $k : '', 'from' => req_date($d['from'] ?? ''), 'to' => req_date($d['to'] ?? ''),
        'reason' => req_str($d['reason'] ?? ($d['note'] ?? ''), 1500),
        'substitute' => req_str($d['substitute'] ?? '', 120), 'subTitle' => req_str($d['subTitle'] ?? '', 120), 'subNo' => req_str($d['subNo'] ?? '', 40),
        'contact' => req_str($d['contact'] ?? '', 40), 'address' => req_str($d['address'] ?? '', 250),
        'supervisor' => req_str($d['supervisor'] ?? '', 40), 'supName' => req_str($d['supName'] ?? '', 120)];
    /* الإجازة المرضية: الجهة الطبية ورقم التقرير (كنموذج HR-02 في مسار) */
    if ($o['kind'] === 'مرضية') { $o['medOrg'] = req_str($d['medOrg'] ?? '', 160); $o['medNo'] = req_str($d['medNo'] ?? '', 60); }
    /* إجازة الوفاة تختلف مدتها بدرجة القرابة، والسفر خارج البلد قد يلزمه تأشيرة خروج وعودة وتذاكر */
    if ($o['kind'] === 'وفاة قريب') { $o['relation'] = in_array($d['relation'] ?? '', LEAVE_RELATIONS, true) ? (string)$d['relation'] : ''; if ($o['relation'] === 'قريب آخر') $o['relationOther'] = req_str($d['relationOther'] ?? '', 120); }
    if ($o['kind'] === 'أخرى') $o['kindOther'] = req_str($d['kindOther'] ?? '', 120);
    $o['abroad'] = in_array($d['abroad'] ?? '', ['لا', 'داخل البلد', 'خارج البلد'], true) ? (string)$d['abroad'] : '';
    if ($o['abroad'] === 'خارج البلد') $o['exitVisa'] = in_array($d['exitVisa'] ?? '', ['نعم', 'لا'], true) ? (string)$d['exitVisa'] : '';
    if (!$o['kind']) throw new HttpError('اختر نوع الإجازة');
    if (!$o['from'] || !$o['to'] || $o['to'] < $o['from']) throw new HttpError('تاريخ النهاية يجب أن يكون في يوم البداية أو بعده');
    $o['days'] = req_days($o['from'], $o['to']);
    if ($o['days'] > 120) throw new HttpError('مدة الإجازة أطول من المسموح في طلب واحد');
    if ($strict || $o['reason'] !== '') if (mb_strlen(trim($o['reason'])) < 3) throw new HttpError('اكتب سبب الإجازة (3 أحرف على الأقل)');
    if ($strict) {
        if ($o['substitute'] === '' || $o['subTitle'] === '') throw new HttpError('اكتب اسم الموظف البديل ومسماه الوظيفي');
        if (strlen(preg_replace('/\D/', '', to_ascii_digits($o['contact']))) < 6) throw new HttpError('اكتب رقم تواصل صحيحًا مع رمز الدولة');
        if ($o['kind'] === 'مرضية' && mb_strlen(trim($o['medOrg'])) < 2) throw new HttpError('اكتب الجهة الطبية التي أصدرت التقرير');
        if ($o['kind'] === 'وفاة قريب' && ($o['relation'] ?? '') === '') throw new HttpError('اختر صلة القرابة بالمتوفى');
        if (($o['relation'] ?? '') === 'قريب آخر' && mb_strlen(trim($o['relationOther'] ?? '')) < 2) throw new HttpError('حدّد صلة القرابة بالمتوفى');
        if ($o['kind'] === 'أخرى' && mb_strlen(trim($o['kindOther'] ?? '')) < 2) throw new HttpError('حدّد نوع الإجازة (أخرى)');
        if ($o['abroad'] === '') throw new HttpError('حدّد هل ستسافر أثناء الإجازة');
    }
    return $o;
}
/* رقم الطلب الجاري تعديله (عند إعادة الإرسال) حتى لا يُعدّ متداخلًا مع نفسه */
function req_except(): string { return (string)($GLOBALS['REQ_EXCEPT_NO'] ?? ''); }
function req_mins(string $t): ?int { return preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $t, $m) ? (int)$m[1] * 60 + (int)$m[2] : null; }
/* بيانات الأنواع المبنية بالمخطط: التحقق ثم الحقول المحسوبة */
function req_clean_schema(string $type, array $d, string $ref = ''): array {
    $o = [];
    foreach (REQ_SCHEMA[$type] as $f) {
        [$k, $lab, $kind, $req] = $f; $opt = $f[4] ?? null; $v = $d[$k] ?? '';
        if ($kind === 'date') $v = req_date($v);
        elseif ($kind === 'time') $v = req_mins(trim((string)$v)) === null ? '' : trim((string)$v);
        elseif ($kind === 'month') $v = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', trim((string)$v)) ? trim((string)$v) : '';
        elseif ($kind === 'months') { $ok = []; foreach (array_filter(array_map('trim', explode(',', to_ascii_digits((string)$v)))) as $p) if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p) && !in_array($p, $ok, true)) $ok[] = $p; rsort($ok); $v = implode(',', array_slice($ok, 0, 12)); }
        elseif ($kind === 'int' || $kind === 'money' || $kind === 'num') {
            $raw = str_replace(['٫', '٬', ','], ['.', '', ''], trim(to_ascii_digits((string)$v)));
            if ($raw !== '' && !preg_match($kind === 'int' ? '/^\d+$/' : '/^\d+(\.\d+)?$/', $raw)) throw new HttpError('اكتب ' . $lab . ' بالأرقام فقط');
            $v = $raw === '' ? '' : ($kind === 'int' ? (int)$raw : round((float)$raw, 2));
            if ($v !== '' && is_array($opt) && ($v < $opt[0] || $v > $opt[1])) throw new HttpError($lab . ': القيمة بين ' . $opt[0] . ' و' . $opt[1]);
        } elseif ($kind === 'seg') {
            $v = in_array($v, (array)$opt, true) ? $v : '';
            /* «أخرى»: يُكتب التحديد في خانة مرافقة */
            if ($v === 'أخرى') { $ot = req_str($d[$k . 'Other'] ?? '', 160); if (mb_strlen(trim($ot)) < 2) throw new HttpError('حدّد ' . $lab . ' (أخرى)'); $o[$k . 'Other'] = $ot; }
        }
        elseif ($kind === 'people') $v = req_clean_people($v, $ref);
        elseif ($kind === 'file') { $v = (string)$v; if ($v !== '' && (!preg_match('/^[a-f0-9]{32}$/', $v) || !q1("SELECT id FROM files WHERE id=? AND ref=? AND kind='_reqcmp' AND archived_at IS NULL", [$v, $ref]))) $v = ''; if ($req && $v === '') throw new HttpError('أرفق ' . $lab); }
        elseif ($kind === 'url') { $v = req_str(trim((string)$v), 300); if ($v !== '' && !preg_match('~^https?://[^\s<>"]+$~i', $v)) throw new HttpError($lab . ': اكتب رابطًا كاملًا يبدأ بـ https://'); }
        elseif ($kind === 'reqref') {
            $v = strtoupper(trim((string)$v));
            if ($v !== '') { $x = q1("SELECT * FROM requests WHERE no=? AND ref=? AND status='approved'", [$v, $ref]); if (!$x || !in_array($x['type'], (array)$opt, true)) throw new HttpError('الطلب المرتبط غير صحيح'); }
        } else {
            $max = is_array($opt) ? (int)$opt[1] : ($kind === 'area' ? 1200 : 160); $v = req_str($v, $max);
            if ($v !== '' && is_array($opt) && mb_strlen(trim($v)) < (int)$opt[0]) throw new HttpError('اكتب ' . $lab . ' (' . $opt[0] . ' أحرف على الأقل)');
        }
        if ($req && ($v === '' || $v === null || $v === [])) throw new HttpError(($kind === 'seg' || $kind === 'reqref' ? 'اختر ' : 'اكتب ') . $lab);
        $o[$k] = $v;
    }
    $o['supervisor'] = req_str($d['supervisor'] ?? '', 40); $o['supName'] = '';
    $today = date('Y-m-d');
    if ($type === 'perm' || $type === 'ot') {
        $a = req_mins($o['fromT']); $b = req_mins($o['toT']); $m = $b - $a;
        if ($type === 'ot' && $m < 0) $m += 1440; /* عمل إضافي يمتد بعد منتصف الليل */
        if ($m <= 0) throw new HttpError('وقت النهاية يجب أن يكون بعد وقت البداية');
        if ($type === 'perm' && $m > 300) throw new HttpError('الاستئذان خمس ساعات على الأكثر؛ للمدة الأطول قدّم طلب إجازة');
        if ($type === 'ot' && $m > 720) throw new HttpError('العمل الإضافي 12 ساعة على الأكثر في اليوم');
        $o['mins'] = $m;
        if ($o['day'] < date('Y-m-d', strtotime('-45 days'))) throw new HttpError('التاريخ أقدم من 45 يومًا؛ تواصل مع الموارد البشرية');
        $w = (int)date('w', strtotime($o['day']));
        if ($type === 'perm' && in_array($w, site()['work']['weekend'], true)) throw new HttpError('هذا اليوم عطلة نهاية أسبوع؛ لا يلزم استئذان');
        if ($type === 'ot') $o['weekend'] = in_array($w, site()['work']['weekend'], true);
        /* لا يتداخل مع طلب من النوع نفسه في اليوم نفسه (حتى لا يُحتسب الإضافي مرتين) */
        $a0 = req_mins($o['fromT']); $b0 = $a0 + $o['mins'];
        foreach (q("SELECT no, data FROM requests WHERE ref=? AND type=? AND status IN ('pending','returned','approved') AND no<>?", [$ref, $type, req_except()])->fetchAll() as $x) {
            $xd = json_decode($x['data'], true) ?: []; if (($xd['day'] ?? '') !== $o['day']) continue;
            $xa = req_mins((string)($xd['fromT'] ?? '')); $xb = $xa + (int)($xd['mins'] ?? 0);
            if ($xa !== null && $a0 < $xb && $xa < $b0) throw new HttpError('يتداخل هذا الوقت مع الطلب ' . $x['no'] . ' (' . ($xd['fromT'] ?? '') . '–' . ($xd['toT'] ?? '') . ')');
        }
        if ($type === 'perm') foreach (q("SELECT no, data FROM requests WHERE ref=? AND type IN ('leave','travel') AND status IN ('pending','returned','approved') AND no<>?", [$ref, req_except()])->fetchAll() as $x) {
            $xd = json_decode($x['data'], true) ?: []; if (($xd['from'] ?? '') <= $o['day'] && ($xd['to'] ?? '') >= $o['day']) throw new HttpError('هذا اليوم ضمن الطلب ' . $x['no'] . '؛ لا يلزم استئذان');
        }
    }
    if ($type === 'med') {
        if ($o['forWhom'] === 'أحد أفراد أسرته') { if (mb_strlen(trim((string)$o['patient'])) < 3) throw new HttpError('اكتب اسم المستفيد وصلة قرابته'); } else $o['patient'] = '';
        if ($o['need'] === 'تعويض عن مبلغ دفعته' && !($o['cost'] > 0)) throw new HttpError('اكتب المبلغ الذي دفعته');
    }
    if ($type === 'loan') {
        if ($o['start'] < date('Y-m')) throw new HttpError('شهر بداية الخصم لا يكون في الماضي');
        $o['inst'] = round($o['amount'] / max(1, $o['months']), 2);
        $o['end'] = date('Y-m', strtotime($o['start'] . '-01 +' . ($o['months'] - 1) . ' month'));
        foreach (q("SELECT no, data FROM requests WHERE ref=? AND type='loan' AND status IN ('pending','returned','approved') AND no<>?", [$ref, req_except()])->fetchAll() as $x) {
            $xd = json_decode($x['data'], true) ?: []; if (($xd['end'] ?? '') >= date('Y-m')) throw new HttpError('لديك سلفة قائمة (' . $x['no'] . ') لم تُسدَّد بعد');
        }
    }
    if ($type === 'resume') {
        if ($o['day'] > $today) throw new HttpError('تاريخ المباشرة لا يكون في المستقبل؛ قدّم الإشعار يوم مباشرتك أو بعده');
        $o['lateDays'] = 0; $o['linkTo'] = '';
        if ($o['link'] !== '') {
            $x = q1('SELECT * FROM requests WHERE no=?', [$o['link']]); $xd = json_decode($x['data'], true) ?: [];
            $o['linkTo'] = (string)($xd['to'] ?? ''); $back = date('Y-m-d', strtotime($o['linkTo'] . ' +1 day'));
            /* أيام التأخر عن العودة: أيام العمل بين اليوم التالي لنهاية الإجازة ويوم المباشرة */
            for ($t = strtotime($back); $t < strtotime($o['day']); $t += 86400) if (!in_array((int)date('w', $t), site()['work']['weekend'], true)) $o['lateDays']++;
            if ($o['day'] < $o['linkTo']) throw new HttpError('تاريخ المباشرة قبل نهاية ' . ($x['type'] === 'leave' ? 'الإجازة' : 'المهمة') . ' المرتبطة');
            $dup = q1("SELECT no FROM requests WHERE ref=? AND type='resume' AND status IN ('pending','returned','approved') AND data LIKE ? AND no<>?", [$ref, '%"link":"' . $o['link'] . '"%', req_except()]);
            if ($dup) throw new HttpError('سبق تقديم إشعار مباشرة لهذا الطلب: ' . $dup['no']);
        } elseif ($o['kind'] !== 'تعيين جديد') throw new HttpError('اختر الإجازة أو المهمة التي عدت منها');
    }
    if ($type === 'train') {
        if ($o['to'] < $o['from']) throw new HttpError('تاريخ النهاية يجب أن يكون في يوم البداية أو بعده');
        $o['days'] = req_days($o['from'], $o['to']);
    }
    if ($type === 'resign') {
        if ($o['lastDay'] < $today) throw new HttpError('آخر يوم عمل لا يكون في الماضي');
        $o['notice'] = req_days($today, $o['lastDay']) - 1;
        $dup = q1("SELECT no FROM requests WHERE ref=? AND type='resign' AND status IN ('pending','returned','approved') AND no<>?", [$ref, req_except()]); if ($dup) throw new HttpError('سبق تقديم طلب استقالة: ' . $dup['no']);
    }
    if ($type === 'clear') {
        $dup = q1("SELECT no FROM requests WHERE ref=? AND type='clear' AND status IN ('pending','returned','approved') AND no<>?", [$ref, req_except()]); if ($dup) throw new HttpError('سبق فتح إخلاء طرف لهذا المنسوب: ' . $dup['no']);
    }
    if ($type === 'hire' && $o['needBy'] < $today) throw new HttpError('تاريخ الاحتياج لا يكون في الماضي');
    if ($type === 'travel') {
        if ($o['to'] < $o['from']) throw new HttpError('تاريخ العودة يجب أن يكون في يوم الرحلة أو بعده');
        if ($o['from'] < date('Y-m-d', strtotime('-30 days'))) throw new HttpError('تاريخ الرحلة أقدم من 30 يومًا؛ تواصل مع الموارد البشرية');
        $o['days'] = req_days($o['from'], $o['to']);
        if ($o['days'] > 180) throw new HttpError('مدة السفر أطول من المسموح في طلب واحد');
        if ($o['kind'] === 'سفر في إجازة') $o['advance'] = ''; /* سلفة المصاريف للمهمات الرسمية فقط */
        $o['scope'] = $o['fromCountry'] === $o['toCountry'] ? 'داخلية' : 'خارجية';
        $o['origin'] = $o['fromCity'] . '، ' . $o['fromCountry']; $o['dest'] = $o['toCity'] . '، ' . $o['toCountry'];
        $o['hotel'] = $o['stay'] === 'يلزم سكن';
        /* الجواز من ملف المنسوب: لا يُقبل سفر خارجي بجواز ينتهي قبل العودة، ويُنبَّه إن بقي أقل من ستة أشهر */
        $o['passNote'] = '';
        if ($o['scope'] === 'خارجية') {
            $sd = (staff_get($ref) ?: ['data' => []])['data']; $pn = trim((string)($sd['passportNo'] ?? '')); $pe = req_date($sd['passportExpiry'] ?? '');
            if ($pn === '') $o['passNote'] = 'لا يوجد رقم جواز في ملف المنسوب؛ يلزم تحديث بياناته قبل الحجز';
            elseif ($pe && $pe < $o['to']) throw new HttpError('جواز السفر في ملفك ينتهي في ' . $pe . '، قبل تاريخ العودة. جدّده وحدّث بياناتك أولًا.');
            elseif ($pe && $pe < date('Y-m-d', strtotime($o['to'] . ' +6 months'))) $o['passNote'] = 'ينتهي الجواز في ' . $pe . '، أي قبل مرور ستة أشهر على العودة؛ تشترط دول كثيرة صلاحية ستة أشهر';
            elseif (!$pe) $o['passNote'] = 'تاريخ انتهاء الجواز غير مسجّل في ملف المنسوب';
        }
        /* لا تعارض بين أمر الإركاب وأي طلب آخر (قد تكون التذكرة لسفر الإجازة نفسها) */
        if (($o['family'] ?? '') !== 'نعم') { $o['family'] = 'لا'; $o['companions'] = []; }
        elseif (!$o['companions']) throw new HttpError('أضف بيانات من يرافقك من أسرتك (مرافق واحد على الأقل)');
    }
    if ($type === 'access') {
        if ($o['dur'] === 'مؤقتة') { if (!$o['until']) throw new HttpError('حدد تاريخ انتهاء الصلاحية المؤقتة'); if ($o['until'] < $today) throw new HttpError('تاريخ انتهاء الصلاحية لا يكون في الماضي'); }
        else $o['until'] = '';
    }
    if ($type === 'safety' && $o['day'] > $today) throw new HttpError('تاريخ الحدث لا يكون في المستقبل');
    return $o;
}
const REQ_RELATIONS = ['الزوجة', 'الزوج', 'ابن', 'ابنة', 'الأب', 'الأم', 'أخ', 'أخت', 'أخرى'];
/* المرافقون في أمر الإركاب: الاسم كما في الجواز وصلة القرابة وتاريخ الميلاد ورقم الجواز أو الهوية (تكفي للحجز) */
function req_clean_people($v, string $ref = ''): array {
    $out = [];
    foreach (array_slice(is_array($v) ? $v : [], 0, 8) as $i => $p) {
        if (!is_array($p)) continue; $n = $i + 1;
        $name = req_str($p['name'] ?? '', 80); $rel = (string)($p['rel'] ?? ''); $birth = req_date($p['birth'] ?? ''); $doc = strtoupper(req_str(to_ascii_digits((string)($p['doc'] ?? '')), 30));
        if ($name === '' && $rel === '' && !$birth && $doc === '') continue;
        if (mb_strlen($name) < 3) throw new HttpError('المرافق ' . $n . ': اكتب الاسم كما في الجواز');
        if (!in_array($rel, REQ_RELATIONS, true)) throw new HttpError('المرافق ' . $n . ': اختر صلة القرابة');
        $relO = $rel === 'أخرى' ? req_str($p['relOther'] ?? '', 60) : ''; if ($rel === 'أخرى' && mb_strlen(trim($relO)) < 2) throw new HttpError('المرافق ' . $n . ': حدّد صلة القرابة');
        if (!$birth || $birth > date('Y-m-d')) throw new HttpError('المرافق ' . $n . ': اكتب تاريخ الميلاد');
        if (!preg_match('/^[A-Z0-9\- ]{5,30}$/', $doc)) throw new HttpError('المرافق ' . $n . ': اكتب رقم الجواز أو الهوية بالحروف الإنجليزية والأرقام');
        /* صورة الجواز: ملف رُفع مسبقًا لنفس المنسوب (خانة مخفية عن ملفه) */
        $pass = (string)($p['pass'] ?? '');
        if (!preg_match('/^[a-f0-9]{32}$/', $pass) || !q1("SELECT id FROM files WHERE id=? AND ref=? AND kind='_reqcmp' AND archived_at IS NULL", [$pass, $ref])) throw new HttpError('المرافق ' . $n . ': أرفق صورة واضحة من جوازه');
        $out[] = ['name' => $name, 'rel' => $relO !== '' ? $relO : $rel, 'birth' => $birth, 'doc' => $doc, 'pass' => $pass];
    }
    return $out;
}
function req_age_txt(int $a): string { return $a < 2 ? 'رضيع (أقل من سنتين)' : ($a === 2 ? 'سنتان' : ($a <= 10 ? $a . ' سنوات' : $a . ' سنة')); }
function req_age(string $birth, string $at): int { return max(0, (int)date_diff(date_create($birth), date_create($at ?: 'today'))->y); }
/* رفع صورة جواز مرافق قبل تقديم أمر الإركاب (للمنسوب نفسه، أو للموارد البشرية نيابة عنه) */
function req_file_up(array $b): array {
    $u = current_user(); if (!$u) throw new HttpError('auth_required', 401);
    $mine = (string)my_staff_ref($u); $ref = (string)($b['ref'] ?? '') ?: $mine;
    if ($ref === '' || ($ref !== $mine && !has_perm($u, 'staff.edit'))) throw new HttpError('forbidden', 403);
    if (!staff_get($ref)) throw new HttpError('not_found', 404);
    upload_budget($ref, (string)($b['data'] ?? ''));
    $f = file_store($ref, '_reqcmp', (string)($b['data'] ?? ''), 1, 'جواز مرافق - ' . (clean_name($b['name'] ?? '') ?: 'مرافق'), (string)($u['_label'] ?? $u['email']), false);
    return ['ok' => true, 'file' => $f];
}
/* من يرى صورة جواز مرافق: من يعتمد الطلب الذي يحملها (بحسابه أو برابط القرار) */
function req_file_allowed(array $f, ?array $u): bool {
    $rt = (string)($_GET['rt'] ?? ''); $tok = null;
    if (preg_match('/^[a-f0-9]{48}$/', $rt)) $tok = json_decode((string)(kv_get('ract:' . hash('sha256', $rt)) ?? ''), true);
    foreach (q("SELECT * FROM requests WHERE ref=? AND data LIKE ?", [$f['ref'], '%' . $f['id'] . '%'])->fetchAll() as $r) {
        if ($u && (req_can_decide($u, $r) || req_is_final((string)$u['email']))) return true;
        if (is_array($tok) && (string)($tok['no'] ?? '') === $r['no']) return true;
    }
    return false;
}
/* يتحقق من بيانات كل نوع ويعيدها نظيفة */
function req_clean(string $type, array $d, string $ref = ''): array {
    if ($type === 'leave') return req_clean_leave($d, true);
    return req_clean_schema($type, $d, $ref);
}
/* منع التداخل: لا تُقبل إجازة تتقاطع مع إجازة أخرى للمنسوب نفسه قيد الإجراء أو معتمدة */
function req_leave_overlap(string $ref, array $o, string $exceptNo = ''): void {
    foreach (q("SELECT no, data FROM requests WHERE ref=? AND type='leave' AND status IN ('pending','returned','approved') AND no<>?", [$ref, $exceptNo])->fetchAll() as $x) {
        $d = json_decode($x['data'], true) ?: [];
        if (($d['from'] ?? '') && ($d['to'] ?? '') && $d['from'] <= $o['to'] && $d['to'] >= $o['from'])
            throw new HttpError('تتداخل هذه الفترة مع الطلب ' . $x['no'] . ' (من ' . $d['from'] . ' إلى ' . $d['to'] . '). عدّل التاريخين أو ألغِ الطلب السابق.');
    }
}
/* رقم الطلب: تسلسل سنوي لكل نوع، تحت قفل حتى لا يتكرر لو قُدّم طلبان في اللحظة نفسها */
function req_next_no(string $type): string {
    $p = REQ_TYPES[$type][0] . '-' . date('Y') . '-';
    $r = q1('SELECT no FROM requests WHERE no LIKE ? ORDER BY no DESC LIMIT 1', [$p . '%']);
    /* لا يُعاد استعمال رقم طلب محذوف (حتى لا تعمل روابطه القديمة على طلب جديد) */
    $floor = json_decode((string)(setting('req_seq_floor') ?: ''), true); $floor = is_array($floor) ? (int)($floor[$p] ?? 0) : 0;
    return $p . str_pad((string)(max((int)($r ? substr($r['no'], -4) : 0), $floor) + 1), 4, '0', STR_PAD_LEFT);
}
function req_staff_email(?array $s): string { return $s ? staff_approved_email((array)($s['data'] ?? [])) : ''; }
/* اسم صاحب (أصحاب) الدور المعتمِد لعرضه في مسار الطلب — مثل «الموارد البشرية» → اسم مديرها */
function req_role_who(string $role): string {
    static $cache = [];
    if ($role === '') return '';
    if (!array_key_exists($role, $cache)) {
        $names = array_values(array_filter(array_map(fn($u) => trim((string)($u['name'] ?: $u['email'])), req_step_people(['role' => $role])), 'strlen'));
        $cache[$role] = $names ? implode(' أو ', array_unique($names)) : '';
    }
    return $cache[$role];
}
function req_row(array $r, bool $full = true): array {
    $s = staff_get($r['ref']); $d = $s ? $s['data'] : [];
    $chain = array_map(function ($c) {
        unset($c['email']);
        if (($c['kind'] ?? '') === 'role' && empty($c['who'])) { $w = req_role_who((string)($c['role'] ?? '')); if ($w !== '') $c['who'] = $w; }
        return $c;
    }, json_decode($r['chain'], true) ?: []);
    $o = ['no' => $r['no'], 'ref' => $r['ref'], 'type' => $r['type'], 'typeName' => REQ_TYPES[$r['type']][1], 'form' => REQ_TYPES[$r['type']][2],
        'status' => $r['status'], 'statusName' => REQ_ST[$r['status']] ?? $r['status'], 'stage' => (int)$r['stage'],
        'chain' => $chain, 'createdAt' => substr($r['created_at'], 0, 16), 'updatedAt' => substr($r['updated_at'], 0, 16),
        'name' => $s ? staff_name($s) : $r['ref'], 'sum' => req_summary($r)];
    if ($full) {
        $o['view'] = req_view_rows($r);
        $o['data'] = json_decode($r['data'], true) ?: [];
        if ($r['type'] === 'leave' && isset($o['data']['kind'])) $o['data']['kind'] = leave_kind_norm((string)$o['data']['kind']);
        $o['createdBy'] = $r['created_by'];
        foreach (REQ_SCHEMA[$r['type']] ?? [] as $f) if ($f[2] === 'file' && !empty($o['data'][$f[0]])) $o['atts'][] = ['n' => $f[1], 'id' => (string)$o['data'][$f[0]]];
        if ($r['type'] === 'travel') foreach ((array)($o['data']['companions'] ?? []) as $i => $p) if (!empty($p['pass'])) $o['atts'][] = ['n' => 'جواز المرافق ' . ($i + 1) . ' · ' . ($p['name'] ?? ''), 'id' => (string)$p['pass']];
        $o['staff'] = ['entity' => (string)($d['entity'] ?? ''), 'jobTitle' => (string)($d['jobTitle'] ?? ''), 'department' => (string)($d['department'] ?? ''),
            'manager' => (string)($d['manager'] ?? ''), 'mobile' => (string)($d['mobile'] ?? ''), 'email' => req_staff_email($s),
            'employeeNo' => (string)($d['employeeNo'] ?? ''), 'workCountry' => (string)($d['workCountry'] ?? '')];
        /* أمر الإركاب: بيانات الجواز من الملف للحجز (كانت تُكتب يدويًا في النظام السابق) */
        if ($r['type'] === 'travel') $o['staff'] += ['nameLatin' => (string)($d['fullNameLatin'] ?? ''), 'passportNo' => (string)($d['passportNo'] ?? ''), 'passportExpiry' => (string)($d['passportExpiry'] ?? ''),
            'passportCountry' => (string)($d['passportCountry'] ?? ''), 'birthDate' => (string)($d['birthDate'] ?? '')];
    }
    return $o;
}

/* ============ المسؤولون المباشرون (قائمة يديرها مدير النظام بدل كتابتها في الكود) ============ */
function req_sups(): array {
    $v = json_decode((string)(setting('leave_sups') ?: ''), true);
    return array_values(array_filter(is_array($v) ? $v : [], fn($s) => is_array($s) && !empty($s['id']) && !empty($s['email'])));
}
function req_sup(string $id): ?array { foreach (req_sups() as $s) if ($s['id'] === $id) return $s; return null; }
function req_sups_save(array $b): array {
    $me = require_perm('requests.forms');
    $in = is_array($b['sups'] ?? null) ? $b['sups'] : [];
    if (count($in) > 80) throw new HttpError('القائمة أطول من المسموح');
    $old = []; foreach (req_sups() as $s) $old[$s['id']] = $s;
    $out = []; $seen = []; $entSeen = [];
    foreach ($in as $s) {
        $name = req_str($s['name'] ?? '', 80); $email = strtolower(trim((string)($s['email'] ?? ''))); $title = req_str($s['title'] ?? '', 80);
        if (mb_strlen($name) < 2) throw new HttpError('اكتب اسم كل مسؤول');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new HttpError('بريد غير صحيح: ' . $name);
        if (isset($seen[$email])) throw new HttpError('البريد نفسه مكرر: ' . $email); $seen[$email] = 1;
        $id = preg_match('/^[a-f0-9]{8}$/', (string)($s['id'] ?? '')) ? (string)$s['id'] : bin2hex(random_bytes(4));
        /* الجهات التي يكون مسؤولها المباشر الافتراضي (يُختار تلقائيًا لمنسوبيها، ويبقى لهم تغييره) */
        $ents = [];
        foreach (array_slice(is_array($s['ents'] ?? null) ? $s['ents'] : [], 0, 30) as $e) {
            $e = req_str($e, 120); if ($e === '') continue;
            if (isset($entSeen[$e])) throw new HttpError('الجهة «' . $e . '» مربوطة بأكثر من مسؤول'); $entSeen[$e] = 1; $ents[] = $e;
        }
        $o = ['id' => $id, 'name' => $name, 'email' => $email, 'title' => $title]; if ($ents) $o['ents'] = $ents;
        $out[] = $o;
    }
    setting_set('leave_sups', json_encode($out, JSON_UNESCAPED_UNICODE));
    if (is_array($b['watchers'] ?? null) && function_exists('req_watchers_save')) { req_watchers_save($b['watchers']); audit_log('', 'تحديث متابعي الطلبات', count(req_watchers()) . ' متابعًا', $me['_label']); }
    if (is_array($b['routes'] ?? null)) {
        $fin = array_column(req_finals(), 'name', 'email'); $R = [];
        foreach (array_slice($b['routes'], 0, 40, true) as $e => $r) {
            $e = $e === '*' ? '*' : req_route_key(req_str($e, 120)); if ($e === '' || !is_array($r)) continue;
            $top = array_values(array_unique(array_filter(array_map(fn($x) => strtolower(trim((string)$x)), (array)($r['top'] ?? [])), fn($x) => isset($fin[$x]))));
            $R[$e] = ['mgr' => !empty($r['mgr']), 'hr' => !empty($r['hr']), 'top' => $top];
        }
        setting_set('ent_routes', json_encode($R, JSON_UNESCAPED_UNICODE));
        audit_log('', 'تحديث مسارات الاعتماد حسب الجهة', count($R) . ' مسارًا', $me['_label']);
    }
    $added = array_filter($out, fn($s) => !isset($old[$s['id']])); $gone = array_diff_key($old, array_column($out, null, 'id'));
    audit_log('', 'تحديث قائمة المسؤولين المباشرين', count($out) . ' مسؤولًا' . ($added ? ' · أُضيف: ' . implode('، ', array_column($added, 'name')) : '') . ($gone ? ' · حُذف: ' . implode('، ', array_column($gone, 'name')) : ''), $me['_label']);
    return req_forms();
}

/* ============ النماذج الإدارية ومسؤولو اعتمادها (يحددهم مدير النظام) ============
   الخطوة: «دور» (كل حساب بهذا الدور ولديه صلاحية الاعتماد) أو «حساب محدد» أو «شخص بالبريد» (بلا حساب، يعتمد من رابط البريد)
   أو «المسؤول المباشر» (للإجازة: يختاره المنسوب من القائمة). التعديل يسري على الطلبات الجديدة فقط. */
const REQ_FORM_INFO = [
    'leave'  => 'إجازة اعتيادية أو تعويضية أو مرضية أو دراسية أو طارئة، بتاريخ البداية والنهاية والسبب والموظف البديل، والجهة الطبية للمرضية.',
    'travel' => 'أمر إركاب لمهمة رسمية أو لسفر في إجازة: من أين وإلى أين، وتاريخا الرحلة والعودة، والغرض، ووسيلة السفر والسكن والسلفة، ومن يرافقه من أسرته. بيانات الجواز والميلاد والتواصل تُؤخذ من ملف المنسوب.',
    'cert'   => 'خطاب تعريف بالراتب أو بدونه أو شهادة خبرة، بغرضه والجهة الموجّه إليها ولغته.',
    'perm'   => 'تأخر صباحي أو خروج مبكر أو خروج أثناء الدوام، بالتاريخ والساعات والسبب. الاستئذان المعتمد يبرّر التأخير في كشف الحضور الشهري.',
    'ot'     => 'ساعات عمل خارج الدوام بالتاريخ والوقت والمهام. تظهر الساعات المعتمدة في الحضور وفي مستحقات الشهر بالرواتب.',
    'loan'   => 'سلفة من الراتب بالمبلغ وعدد الأقساط وشهر البداية. تظهر أقساطها في استقطاعات كل شهر بالرواتب حتى السداد.',
    'resume' => 'إشعار بالعودة إلى العمل بعد إجازة أو مهمة، أو المباشرة بعد التعيين. يحدد يوم العودة الفعلي، وأيام التأخر تُخصم من الرصيد السنوي.',
    'train'  => 'ترشيح لبرنامج تدريبي: البرنامج والجهة والتواريخ والتكلفة والعائد المتوقع.',
    'resign' => 'استقالة المنسوب بآخر يوم عمل مقترح وأسبابها. بعد اعتمادها يصل الموارد البشرية تنبيه لفتح إخلاء الطرف.',
    'clear'  => 'إخلاء طرف عند انتهاء الخدمة: لا يكتمل حتى تُسلَّم كل العهد المسجّلة على المنسوب، وبعد اعتماده يصبح ملفه «منتهية خدمته» ويبقى في السجل.',
    'hire'   => 'احتياج إدارة إلى موظف: المسمى والعدد ونوع العقد والمؤهلات والمبرر. بعد اعتماده تُعلن الوظيفة من صفحة التوظيف.',
    'access' => 'طلب صلاحية على نظام من أنظمة المجموعة: النظام والصلاحية ومدتها (دائمة أو مؤقتة) والمبرر.',
    'med'    => 'طلب علاج للموظف أو أحد أفراد أسرته: نوع العلاج والجهة الطبية والموعد، والمطلوب (خطاب تحويل أو تغطية أو تعويض)، مع التقرير أو الفاتورة.',
    'dues'   => 'مطالبة بمستحقات مالية: راتب متأخر أو بدل أو مكافأة أو تعويض مصروفات، بالمبلغ والعملة والفترة، مع مستند داعم.',
    'safety' => 'بلاغ سلامة وصحة مهنية: حادث أو إصابة أو خطر محتمل، بدرجة الخطورة والموقع والتاريخ والمصابين.',
    'service' => 'نموذج مفتوح لأي خدمة أو احتياج لا يغطّيه نموذج آخر: اختر نوع الخدمة وعنوانها وأولويتها وتاريخ الحاجة، ثم اشرح ما تريده بحرية مع مرفق داعم إن وُجد.',
];
const REQ_STEP_ROLES = ['hr', 'ceo', 'admin']; /* «اطلاع فقط» لا يملك صلاحية الاعتماد؛ لشخص بعينه اختر «حساب محدد» */
function req_flow(): array {
    $saved = json_decode((string)(setting('req_flow') ?: ''), true); $saved = is_array($saved) ? $saved : [];
    /* توحيد المسار (نوفمبر 2026): المسؤول المباشر ثم الموارد البشرية لكل النماذج، مرة واحدة، مع حفظ المسار السابق */
    if ((string)setting('req_flow_ver', '') !== REQ_FLOW_VER) {
        if ($saved) setting_set('req_flow_v1', json_encode($saved, JSON_UNESCAPED_UNICODE));
        $re = []; foreach (REQ_CHAINS as $t => $def) $re[$t] = ['on' => isset($saved[$t]['on']) ? (bool)$saved[$t]['on'] : true, 'steps' => array_map(fn($c) => ['kind' => $c[0], 'v' => $c[1], 'label' => $c[2]], $def)];
        setting_set('req_flow', json_encode($re, JSON_UNESCAPED_UNICODE)); setting_set('req_flow_ver', REQ_FLOW_VER); $saved = $re;
        try { audit_log('', 'توحيد مسارات الاعتماد', 'كل النماذج: المسؤول المباشر ثم الموارد البشرية، مع الاعتماد النهائي المباشر للإدارة العليا'); } catch (Throwable $e) { }
    }
    $out = [];
    foreach (REQ_CHAINS as $t => $def) {
        $f = $saved[$t] ?? null;
        $steps = is_array($f['steps'] ?? null) && $f['steps'] ? $f['steps'] : array_map(fn($c) => ['kind' => $c[0], 'v' => $c[1], 'label' => $c[2]], $def);
        $out[$t] = ['on' => isset($f['on']) ? (bool)$f['on'] : true, 'steps' => array_values($steps)];
    }
    return $out;
}

/* ============ الاعتماد النهائي المباشر ============
   أشخاص من الإدارة العليا يعتمدون أي طلب قيد الإجراء اعتمادًا نهائيًا في أي مرحلة، فتُتخطّى بقية الخطوات وتُسجَّل كذلك.
   القائمة يديرها مدير النظام من «النماذج الإدارية»، والعناوين لا تُكتب في الكود. أول مرة تُبنى من:
   الحسابات بدور «الرئيس التنفيذي»، ومن اسمه «عبدالله الغامدي» أو «آل زنان» في الحسابات وقائمة المسؤولين المباشرين، ومعتمد «المدير العام» في المسار السابق */
function req_finals(): array {
    $v = setting('req_finals');
    if ($v !== null) { $a = json_decode($v, true); return is_array($a) ? array_values(array_filter($a, fn($x) => !empty($x['email']))) : []; }
    $o = []; $add = function (string $e, string $n) use (&$o) { $e = strtolower(trim($e)); if (filter_var($e, FILTER_VALIDATE_EMAIL) && !isset($o[$e])) $o[$e] = ['email' => $e, 'name' => trim($n) ?: $e]; };
    $hit = fn(string $n) => (mb_strpos($n, 'عبدالله') !== false && mb_strpos($n, 'الغامدي') !== false) || mb_strpos($n, 'زنان') !== false;
    foreach (q("SELECT * FROM users WHERE active=1")->fetchAll() as $u) if ($u['role'] === 'ceo' || $hit((string)$u['name'])) $add((string)$u['email'], (string)$u['name']);
    foreach (req_sups() as $x) if ($hit((string)$x['name'])) $add((string)$x['email'], (string)$x['name']);
    $old = json_decode((string)(setting('req_flow_v1') ?: ''), true);
    foreach ((array)($old['leave']['steps'] ?? []) as $i => $st) if ($i > 0 && ($st['kind'] ?? '') === 'person') $add((string)$st['v'], (string)($st['label'] ?? ''));
    $o = array_values($o); setting_set('req_finals', json_encode($o, JSON_UNESCAPED_UNICODE));
    return $o;
}
function req_is_final(string $email): bool { $e = strtolower(trim($email)); if ($e === '') return false; foreach (req_finals() as $f) if ($f['email'] === $e) return true; return false; }
function req_final_name(string $email): string { $e = strtolower(trim($email)); foreach (req_finals() as $f) if ($f['email'] === $e) return (string)$f['name']; return ''; }
/* هل صاحب هذه الخطوة (المسؤول المباشر مثلًا) من الإدارة العليا؟ فاعتماده يُنهي الطلب مباشرة */
function req_step_is_final(array $step): bool {
    if (!empty($step['email']) && req_is_final((string)$step['email'])) return true;
    if (!empty($step['emails'])) foreach (array_keys(array_change_key_case((array)$step['emails'])) as $e) if (req_is_final($e)) return true;
    return false;
}
/* من رابط البريد أو من المنصة: طلب قيد الإجراء، وليس طلب الشخص نفسه */
function req_can_final_mail(string $email, array $r): bool { return $r['status'] === 'pending' && req_is_final($email) && !in_array(strtolower(trim($email)), req_staff_emails($r['ref']), true); }
function req_can_final(array $u, array $r): bool { if ($r['status'] !== 'pending' || my_staff_ref($u) === $r['ref']) return false; return req_can_final_mail((string)$u['email'], $r); }
/* هل الحساب من الإدارة العليا بأيٍّ من عناوين بريده (لمعالجة انفصال البريد)؟ */
function req_is_final_user(array $u): bool { foreach (req_my_emails($u) as $e) if (req_is_final($e)) return true; return false; }
/* توجيه وإغلاق إداري: من صلاحية الإدارة العليا (أو مدير النظام)، على طلب قيد الإجراء وليس طلبه هو */
function req_can_close(array $u, array $r): bool {
    if ($r['status'] !== 'pending' || my_staff_ref($u) === $r['ref']) return false;
    if (staff_private((string)$r['ref']) && !is_owner($u)) return false;
    if (in_array(strtolower((string)$u['email']), req_staff_emails($r['ref']), true)) return false;
    return req_is_final_user($u) || is_owner($u) || has_perm($u, 'requests.override');
}
function req_finals_save(array $b): array {
    $me = require_perm('requests.forms');
    $in = is_array($b['list'] ?? null) ? $b['list'] : []; if (count($in) > 8) throw new HttpError('ثمانية أشخاص على الأكثر');
    $o = [];
    foreach ($in as $x) {
        $e = strtolower(trim((string)($x['email'] ?? ''))); if (!filter_var($e, FILTER_VALIDATE_EMAIL)) throw new HttpError('اكتب بريدًا صحيحًا لكل شخص');
        $n = req_str($x['name'] ?? '', 120); if (mb_strlen(trim($n)) < 2) { $u = q1('SELECT name FROM users WHERE LOWER(email)=?', [$e]); $n = $u && $u['name'] ? $u['name'] : ''; }
        if (mb_strlen(trim($n)) < 2) throw new HttpError('اكتب اسم صاحب البريد ' . $e);
        $o[$e] = ['email' => $e, 'name' => $n];
    }
    setting_set('req_finals', json_encode(array_values($o), JSON_UNESCAPED_UNICODE));
    audit_log('', 'تحديد أصحاب الاعتماد النهائي المباشر', $o ? implode('، ', array_column($o, 'name')) : 'لا أحد', $me['_label']);
    return req_forms();
}
/* ============ مسار الاعتماد حسب الجهة ============
   لكل جهة: هل يمر الطلب بالمسؤول المباشر؟ ثم بالموارد البشرية؟ ثم بمن من الإدارة العليا (من أصحاب الاعتماد النهائي)؟
   «*» = باقي الجهات. إن لم تُضبط المسارات يعمل مسار كل نموذج كما هو. والإدارة العليا تعتمد نهائيًا في أي مرحلة كالمعتاد. */
function req_routes(): array {
    $v = json_decode((string)(setting('ent_routes') ?: ''), true); if (!is_array($v)) return [];
    $o = [];
    foreach ($v as $e => $r) if (is_array($r)) $o[(string)$e] = ['mgr' => !empty($r['mgr']), 'hr' => !empty($r['hr']), 'top' => array_values(array_filter(array_map(fn($x) => strtolower(trim((string)$x)), (array)($r['top'] ?? []))))];
    return $o;
}
function req_route_key(string $entity): string { return preg_replace('/\s+/u', ' ', trim($entity)); }
function req_route_for(string $ref): ?array {
    $R = req_routes(); if (!$R) return null;
    $s = staff_get($ref); $e = req_route_key((string)($s['data']['entity'] ?? ''));
    foreach ($R as $k => $r) if ($k !== '*' && req_route_key($k) === $e) return $r;
    return $R['*'] ?? ['mgr' => true, 'hr' => true, 'top' => []];
}
/* خطوات الطلب الجديد لهذا المنسوب: مسار جهته إن ضُبطت المسارات، وإلا مسار النموذج */
function req_steps_for(string $type, string $ref): array {
    $rt = $ref !== '' ? req_route_for($ref) : null;
    if (!$rt) return req_flow()[$type]['steps'];
    $st = [];
    if ($rt['mgr']) $st[] = ['kind' => 'manager', 'v' => '', 'label' => 'المسؤول المباشر'];
    if ($rt['hr']) $st[] = ['kind' => 'role', 'v' => 'hr', 'label' => 'الموارد البشرية'];
    if ($rt['top']) $st[] = ['kind' => 'top', 'v' => $rt['top'], 'label' => 'الإدارة العليا'];
    return $st ?: [['kind' => 'role', 'v' => 'hr', 'label' => 'الموارد البشرية']];
}
/* سلسلة الطلب الجديد من الإعداد الحالي (المسؤول المباشر يُثبَّت فيها ببريده واسمه) */
function req_new_chain(string $type, ?array $sup = null, string $ref = ''): array {
    $fin = []; foreach (req_finals() as $f) $fin[$f['email']] = (string)$f['name'];
    $mine = $ref !== '' ? req_staff_emails($ref) : [];
    $out = [];
    foreach (req_steps_for($type, $ref) as $s) {
        $c = ['label' => (string)$s['label'], 'kind' => (string)($s['kind'] ?? 'role'), 'decision' => '', 'by' => '', 'at' => '', 'note' => '', 'role' => ''];
        if ($c['kind'] === 'user') $c['user'] = (int)$s['v'];
        elseif ($c['kind'] === 'person') { $c['email'] = strtolower((string)$s['v']); $c['who'] = (string)$s['label']; }
        elseif ($c['kind'] === 'manager') { if (!$sup) throw new HttpError('اختر المسؤول المباشر'); $c['email'] = $sup['email']; $c['who'] = $sup['name']; $c['mgr'] = 1; }
        elseif ($c['kind'] === 'top') {
            /* الإدارة العليا: لا يُكرَّر من اعتمد بصفته المسؤول المباشر، ولا يعتمد أحد طلبه */
            $em = [];
            foreach ((array)$s['v'] as $e) { $e = strtolower((string)$e); if (isset($fin[$e]) && !in_array($e, $mine, true) && !($sup && strtolower($sup['email']) === $e)) $em[$e] = $fin[$e]; }
            if (!$em) continue;
            if (count($em) === 1) { $c['email'] = array_key_first($em); $c['who'] = reset($em); }
            else { $c['emails'] = $em; $c['who'] = implode(' أو ', array_values($em)); }
        }
        else { $c['kind'] = 'role'; $c['role'] = (string)$s['v']; }
        $out[] = $c;
    }
    return $out ?: [['label' => 'الموارد البشرية', 'kind' => 'role', 'role' => 'hr', 'decision' => '', 'by' => '', 'at' => '', 'note' => '']];
}
/* من يعتمد هذه الخطوة؟ (حسابات نشطة) */
function req_step_people(array $step): array {
    if (!empty($step['email'])) return array_values(array_filter(q('SELECT * FROM users WHERE active=1 AND LOWER(email)=?', [strtolower((string)$step['email'])])->fetchAll()));
    if (!empty($step['emails'])) { $em = array_keys((array)$step['emails']); return q('SELECT * FROM users WHERE active=1 AND LOWER(email) IN (' . implode(',', array_fill(0, count($em), '?')) . ')', $em)->fetchAll(); }
    if (!empty($step['user'])) { $u = q1('SELECT * FROM users WHERE id=? AND active=1', [(int)$step['user']]); return $u ? [$u] : []; }
    return array_values(array_filter(q('SELECT * FROM users WHERE active=1 AND role=?', [(string)($step['role'] ?? '')])->fetchAll(), fn($u) => in_array('requests.approve', user_perms($u), true)));
}
/* عناوين البريد التي تُرسل إليها روابط القرار لهذه الخطوة */
function req_step_emails(array $step): array {
    if (!empty($step['email'])) return [strtolower((string)$step['email']) => (string)($step['who'] ?? $step['label'])];
    if (!empty($step['emails'])) return array_change_key_case(array_map('strval', (array)$step['emails']));
    $o = []; foreach (req_step_people($step) as $u) $o[strtolower((string)$u['email'])] = (string)($u['name'] ?: $step['label']); return $o;
}
/* هل يستطيع هذا الحساب اتخاذ القرار في الخطوة الحالية؟ مدير النظام يستطيع دائمًا (للطوارئ) */
function req_can_decide(array $u, array $r): bool {
    if ($r['status'] !== 'pending') return false;
    if (staff_private((string)$r['ref']) && !is_owner($u)) return false; /* السجل الخاص يعتمده المالك وحده */
    $chain = json_decode($r['chain'], true) ?: []; $step = $chain[(int)$r['stage']] ?? null;
    if (!$step) return false;
    /* لا يعتمد أحد طلبه هو، ولا حتى مدير النظام */
    static $mine = []; $uid = (int)$u['id']; if (!array_key_exists($uid, $mine)) $mine[$uid] = my_staff_ref($u);
    if ($mine[$uid] === $r['ref']) return false;
    static $em = []; if (!isset($em[$r['ref']])) $em[$r['ref']] = req_staff_emails($r['ref']);
    if (in_array(strtolower((string)$u['email']), $em[$r['ref']], true)) return false;
    if (has_perm($u, 'requests.override')) return true;
    /* من اعتمد خطوة سابقة لا يعتمد خطوة أخرى في الطلب نفسه (إلا مدير النظام عند الطوارئ) */
    foreach ($chain as $i => $c) if ($i < (int)$r['stage'] && (int)($c['uid'] ?? 0) === $uid) return false;
    $myEmails = req_my_emails($u);
    if (!empty($step['email'])) return in_array(strtolower((string)$step['email']), $myEmails, true);
    if (!empty($step['emails'])) { foreach (array_keys(array_change_key_case((array)$step['emails'])) as $e) if (in_array($e, $myEmails, true)) return true; return false; }
    if (!empty($step['user'])) return (int)$step['user'] === (int)$u['id'];
    return has_perm($u, 'requests.approve') && $u['role'] === ($step['role'] ?? '');
}
/* التعديل قبل الاعتماد: للمسؤول المباشر في خطوته فقط (كالنظام السابق) */
function req_step_can_edit(array $r): bool {
    if ($r['type'] !== 'leave' || $r['status'] !== 'pending') return false;
    $chain = json_decode($r['chain'], true) ?: []; return !empty($chain[(int)$r['stage']]['mgr']);
}
function req_forms(): array {
    $u = current_user(); if (!$u) throw new HttpError('auth_required', 401);
    $flow = req_flow(); $isAdmin = has_perm($u, 'requests.forms'); $forms = [];
    $cnt = []; foreach (q('SELECT type, status, COUNT(*) n FROM requests GROUP BY type, status')->fetchAll() as $r) $cnt[$r['type']][$r['status']] = (int)$r['n'];
    $sups = req_sups();
    foreach (REQ_TYPES as $t => $T) {
        if (in_array($t, REQ_RETIRED, true)) continue;
        $steps = array_map(function ($s) use ($sups, $isAdmin) {
            $k = (string)($s['kind'] ?? 'role');
            if ($k === 'manager') $people = array_map(fn($p) => ['id' => 0, 'name' => $p['name']], $sups);
            elseif ($k === 'person') $people = [['id' => 0, 'name' => $isAdmin ? (string)$s['v'] : mask_email((string)$s['v'])]];
            else {
                $c = $k === 'user' ? ['user' => (int)$s['v']] : ['role' => (string)$s['v']];
                $people = array_map(fn($p) => ['id' => (int)$p['id'], 'name' => $p['name'] ?: mask_email((string)$p['email'])], req_step_people($c));
            }
            return ['kind' => $k, 'v' => $k === 'person' && !$isAdmin ? '' : $s['v'], 'label' => $s['label'], 'people' => $people];
        }, $flow[$t]['steps']);
        $forms[] = ['type' => $t, 'code' => $T[2], 'prefix' => $T[0], 'name' => $T[1], 'info' => REQ_FORM_INFO[$t] ?? '', 'on' => $flow[$t]['on'], 'steps' => $steps,
            'fields' => REQ_SCHEMA[$t] ?? null, 'mgrOk' => true,
            'total' => array_sum($cnt[$t] ?? []), 'pending' => $cnt[$t]['pending'] ?? 0];
    }
    /* المنسوب يرى أسماء المسؤولين فقط ليختار منها؛ البريد لمن يدير النماذج */
    $supsOut = array_map(fn($s) => $isAdmin ? $s : ['id' => $s['id'], 'name' => $s['name'], 'title' => $s['title'] ?? '', 'ents' => $s['ents'] ?? []], $sups);
    $finals = array_map(fn($f) => $isAdmin ? $f : ['email' => '', 'name' => $f['name']], req_finals());
    return ['ok' => true, 'forms' => $forms, 'roles' => array_intersect_key(ROLE_NAMES, array_flip(REQ_STEP_ROLES)), 'canEdit' => $isAdmin, 'sups' => $supsOut, 'leaveKinds' => LEAVE_KINDS, 'finals' => $finals, 'iAmFinal' => req_is_final((string)$u['email']),
        /* مسارات الجهات: كاملة لمن يدير النماذج، ولغيره هل يمر الطلب بالمسؤول المباشر فقط */
        'watchers' => function_exists('req_watchers') ? ($isAdmin ? req_watchers() : array_map(fn($w) => ['name' => $w['name']], req_watchers())) : [], 'watchCands' => $isAdmin && function_exists('req_watch_cands') ? array_values(req_watch_cands()) : [], 'iWatch' => function_exists('req_is_watcher') && req_is_watcher((string)$u['email']),
        'routes' => $isAdmin ? (object)req_routes() : (object)array_map(fn($r) => ['mgr' => $r['mgr']], req_routes())];
}
function req_forms_save(array $b): array {
    $me = require_perm('requests.forms');
    $t = (string)($b['type'] ?? ''); if (!isset(REQ_TYPES[$t])) throw new HttpError('نوع النموذج غير معروف');
    $in = is_array($b['steps'] ?? null) ? $b['steps'] : [];
    if (!$in) throw new HttpError('أضف خطوة اعتماد واحدة على الأقل');
    if (count($in) > 5) throw new HttpError('خمس خطوات على الأكثر');
    $steps = []; $seen = [];
    foreach ($in as $i => $s) {
        $kind = in_array($s['kind'] ?? '', ['user', 'person', 'manager'], true) ? $s['kind'] : 'role';
        $label = req_str($s['label'] ?? '', 60);
        if ($kind === 'user') {
            $u = q1("SELECT * FROM users WHERE id=? AND active=1 AND role <> 'staff'", [(int)($s['v'] ?? 0)]);
            if (!$u) throw new HttpError('اختر حسابًا نشطًا لكل خطوة');
            if (!in_array('requests.approve', user_perms($u), true)) throw new HttpError('الحساب «' . ($u['name'] ?: $u['email']) . '» لا يملك صلاحية «اعتماد الطلبات»؛ أضفها له من الحسابات أولًا');
            $v = (int)$u['id']; if ($label === '') $label = $u['title'] ?: $u['name'];
        } elseif ($kind === 'person') {
            $v = strtolower(trim((string)($s['v'] ?? ''))); if (!filter_var($v, FILTER_VALIDATE_EMAIL)) throw new HttpError('اكتب بريدًا صحيحًا للخطوة ' . ($i + 1));
        } elseif ($kind === 'manager') {
            if ($i !== 0) throw new HttpError('«المسؤول المباشر» يكون الخطوة الأولى في المسار');
            $v = ''; if ($label === '') $label = 'المسؤول المباشر';
        } else {
            $v = (string)($s['v'] ?? ''); if (!in_array($v, REQ_STEP_ROLES, true)) throw new HttpError('اختر المسؤول عن كل خطوة');
            if ($label === '') $label = ROLE_NAMES[$v];
            if (!req_step_people(['role' => $v])) throw new HttpError('لا يوجد حساب نشط بدور «' . ROLE_NAMES[$v] . '» يملك صلاحية الاعتماد، فتتوقف الطلبات عند خطوة «' . $label . '». اختر حسابًا محددًا أو أضف الصلاحية أولًا.');
        }
        if (mb_strlen($label) < 2) throw new HttpError('اكتب اسمًا لكل خطوة');
        $k = $kind . ':' . $v; if (isset($seen[$k])) throw new HttpError('المسؤول نفسه مكرر في خطوتين'); $seen[$k] = 1;
        $steps[] = ['kind' => $kind, 'v' => $v, 'label' => $label];
    }
    $flow = req_flow(); $flow[$t] = ['on' => !isset($b['on']) || (bool)$b['on'], 'steps' => $steps];
    setting_set('req_flow', json_encode($flow, JSON_UNESCAPED_UNICODE));
    audit_log('', 'تحديد مسؤولي اعتماد ' . REQ_TYPES[$t][1], ($flow[$t]['on'] ? '' : 'النموذج موقوف · ') . implode(' ← ', array_column($steps, 'label')), $me['_label']);
    return req_forms();
}
/* الوقت بنظام ١٢ ساعة: 13:00 ← 1:00 م */
function req_t12(string $v): string {
    if (!preg_match('/^(\d{1,2}):(\d{2})/', $v, $m)) return $v;
    $h = (int)$m[1]; return (($h % 12) ?: 12) . ':' . $m[2] . ' ' . ($h >= 12 ? 'م' : 'ص');
}
/* اسم الشهر الميلادي بالعربية من YYYY-MM */
function req_month_ar(string $ym): string { static $M = ['01' => 'يناير', '02' => 'فبراير', '03' => 'مارس', '04' => 'أبريل', '05' => 'مايو', '06' => 'يونيو', '07' => 'يوليو', '08' => 'أغسطس', '09' => 'سبتمبر', '10' => 'أكتوبر', '11' => 'نوفمبر', '12' => 'ديسمبر']; return preg_match('/^(\d{4})-(\d{2})$/', $ym, $m) ? (($M[$m[2]] ?? $m[2]) . ' ' . $m[1]) : $ym; }
function req_summary(array $r): string {
    $d = json_decode($r['data'], true) ?: [];
    if ($r['type'] === 'leave') return 'إجازة ' . leave_kind_norm((string)($d['kind'] ?? '')) . ' · ' . ar_days((int)($d['days'] ?? 0)) . ' · من ' . ($d['from'] ?? '') . ' إلى ' . ($d['to'] ?? '');
    if ($r['type'] === 'travel') return (($d['kind'] ?? '') === 'سفر في إجازة' ? 'سفر في إجازة إلى ' : 'مهمة إلى ') . ($d['dest'] ?? '') . ' · ' . ar_days((int)($d['days'] ?? 0)) . ' · من ' . ($d['from'] ?? '') . (!empty($d['companions']) ? ' · مع ' . count($d['companions']) . ' من الأسرة' : '');
    if ($r['type'] === 'leave' && ($d['medOrg'] ?? '') !== '') return 'إجازة مرضية · ' . ($d['days'] ?? 0) . ' يومًا · من ' . ($d['from'] ?? '') . ' إلى ' . ($d['to'] ?? '') . ' · ' . $d['medOrg'];
    if ($r['type'] === 'perm') return ($d['kind'] ?? 'استئذان') . ' · ' . ($d['day'] ?? '') . ' · من ' . req_t12((string)($d['fromT'] ?? '')) . ' إلى ' . req_t12((string)($d['toT'] ?? ''));
    if ($r['type'] === 'ot') return 'عمل إضافي ' . req_hours((int)($d['mins'] ?? 0)) . ' · ' . ($d['day'] ?? '');
    if ($r['type'] === 'med') return ($d['kind'] ?? 'علاج') . ' · ' . ($d['facility'] ?? '') . (($d['forWhom'] ?? '') === 'أحد أفراد أسرته' ? ' · لأحد أفراد الأسرة' : '');
    if ($r['type'] === 'dues') return ($d['kind'] === 'أخرى' ? ($d['kindOther'] ?? 'مستحقات') : ($d['kind'] ?? 'مستحقات')) . ' · ' . number_format((float)($d['amount'] ?? 0)) . ' ' . (($d['cur'] ?? '') === 'أخرى' ? ($d['curOther'] ?? '') : ($d['cur'] ?? ''));
    if ($r['type'] === 'loan') return 'سلفة ' . number_format((float)($d['amount'] ?? 0)) . ' ر.س على ' . ($d['months'] ?? 0) . ' أقساط من ' . ($d['start'] ?? '');
    if ($r['type'] === 'resume') return ($d['kind'] ?? 'مباشرة') . ' · ' . ($d['day'] ?? '') . (!empty($d['lateDays']) ? ' · تأخر ' . ar_days((int)$d['lateDays']) . ' عمل' : '');
    if ($r['type'] === 'train') return 'تدريب: ' . ($d['program'] ?? '') . ' · ' . ($d['provider'] ?? '');
    if ($r['type'] === 'resign') return 'استقالة · آخر يوم عمل ' . ($d['lastDay'] ?? '');
    if ($r['type'] === 'clear') return 'إخلاء طرف · ' . ($d['why'] ?? '') . ' · آخر يوم ' . ($d['lastDay'] ?? '');
    if ($r['type'] === 'access') return 'صلاحية على ' . ($d['system'] ?? '') . ' · ' . ($d['dur'] ?? '') . (!empty($d['until']) ? ' حتى ' . $d['until'] : '');
    if ($r['type'] === 'safety') return 'بلاغ ' . ($d['kind'] ?? '') . ' · ' . ($d['level'] ?? '') . ' · ' . ($d['title'] ?? '');
    if ($r['type'] === 'hire') return 'احتياج: ' . ($d['title'] ?? '') . ' × ' . ($d['count'] ?? 1) . ' · ' . ($d['entity'] ?? '');
    return ($d['kind'] ?? '') . ' موجّه إلى ' . ($d['to'] ?? '');
}
/* عدد الأيام بصيغة عربية سليمة */
function ar_days(int $n): string { return $n === 1 ? 'يوم واحد' : ($n === 2 ? 'يومان' : ($n >= 3 && $n <= 10 ? $n . ' أيام' : $n . ' يومًا')); }
/* كل عناوين المنسوب (الرسمي والشخصي وبريد حسابه) لمنع اعتماده طلبه بنفسه */
function req_staff_emails(string $ref): array {
    $s = staff_get($ref); $o = [];
    if ($s) foreach (['officialEmail', 'personalEmail'] as $k) { $e = strtolower(trim((string)($s['data'][$k] ?? ''))); if ($e !== '') $o[] = $e; }
    foreach (q('SELECT email FROM users WHERE staff_ref=?', [$ref])->fetchAll() as $u) $o[] = strtolower((string)$u['email']);
    return array_values(array_unique($o));
}
/* كل عناوين بريد الحساب الحالي (الدخول + الرسمي + الشخصي) — لمطابقة المعتمِد مهما اختلف بريد دخوله عمّا سُجّل في مسار الاعتماد */
function req_my_emails(array $u): array {
    static $cache = []; $uid = (int)$u['id']; if (isset($cache[$uid])) return $cache[$uid];
    $o = [strtolower(trim((string)$u['email']))];
    $ref = my_staff_ref($u); if ($ref) $o = array_merge($o, req_staff_emails((string)$ref));
    return $cache[$uid] = array_values(array_unique(array_filter($o)));
}
function req_hours(int $m): string { $h = intdiv($m, 60); $mm = $m % 60; return ($h ? $h . ' س' : '') . ($h && $mm ? ' ' : '') . ($mm ? $mm . ' د' : ($h ? '' : '0 د')); }
/* صفوف العرض الجاهزة (للورقة الرسمية وصفحة القرار والبريد) */
function req_view_rows(array $r): array {
    $d = json_decode($r['data'], true) ?: []; $t = $r['type']; $o = [];
    if ($t === 'travel') {
        $money = !empty($d['advance']) ? number_format((float)$d['advance'], 2) . ' ' . (($d['currency'] ?? 'SAR') === 'SAR' ? 'ر.س' : $d['currency']) : 'لا يوجد';
        if (isset($d['toCountry'])) $o = [['نوع السفر', (string)(($d['kind'] ?? '') ?: 'مهمة رسمية')], ['من', (string)($d['origin'] ?? '')], ['إلى', (string)($d['dest'] ?? '')], ['النطاق', (string)($d['scope'] ?? '')], ['تاريخ الرحلة', (string)($d['from'] ?? ''), 1], ['تاريخ العودة', (string)($d['to'] ?? ''), 1],
            ['المدة', ar_days((int)($d['days'] ?? 0))], ['وسيلة السفر', (string)($d['transport'] ?? '')], ['السكن', (string)($d['stay'] ?? '')], ['السلفة', $money]];
        else $o = [['الوجهة', (string)($d['dest'] ?? '')], ['من', (string)($d['from'] ?? ''), 1], ['إلى', (string)($d['to'] ?? ''), 1], ['المدة', ar_days((int)($d['days'] ?? 0))], ['وسيلة السفر', (string)($d['transport'] ?? '') . (!empty($d['hotel']) ? ' مع سكن' : '')], ['السلفة', $money]];
        $cm = is_array($d['companions'] ?? null) ? $d['companions'] : [];
        if ($cm) {
            $o[] = ['المرافقون من الأسرة', count($cm) === 1 ? 'مرافق واحد' : (count($cm) === 2 ? 'مرافقان' : count($cm) . ' مرافقين')];
            foreach ($cm as $i => $p) $o[] = ['المرافق ' . ($i + 1), $p['name'] . ' · ' . $p['rel'] . ' · ' . req_age_txt(req_age((string)$p['birth'], (string)($d['from'] ?? ''))) . ' · ' . $p['doc'] . (!empty($p['pass']) ? ' · صورة الجواز مرفقة' : '')];
        } elseif (isset($d['family'])) $o[] = ['المرافقون من الأسرة', 'لا يوجد'];
        if (($d['passNote'] ?? '') !== '') $o[] = ['تنبيه الجواز', (string)$d['passNote']];
        if (($d['supName'] ?? '') !== '') $o[] = ['المسؤول المباشر', (string)$d['supName']];
        if (($d['purpose'] ?? '') !== '') $o[] = ['الغرض من المهمة', (string)$d['purpose'], 0, 1];
        if (($d['booking'] ?? '') !== '') $o[] = ['ملاحظات الحجز', (string)$d['booking'], 0, 1];
        return $o;
    }
    if (isset(REQ_SCHEMA[$t])) {
        foreach (REQ_SCHEMA[$t] as $f) {
            $v = $d[$f[0]] ?? ''; if ($v === '' || $v === null) continue;
            if ($f[2] === 'money') $v = number_format((float)$v, 2) . ' ر.س';
            if ($f[2] === 'num') $v = number_format((float)$v, 2) . ($t === 'dues' ? ' ' . (($d['cur'] ?? '') === 'أخرى' ? ($d['curOther'] ?? '') : ($d['cur'] ?? '')) : '');
            if ($t === 'dues' && $f[0] === 'cur') continue;
            if ($f[2] === 'file') { $v = 'مرفق'; }
            if ($f[2] === 'area') continue;
            if ($f[2] === 'time') { $o[] = [$f[1], req_t12((string)$v)]; continue; }
            if ($f[2] === 'seg' && $v === 'أخرى' && ($d[$f[0] . 'Other'] ?? '') !== '') $v = 'أخرى: ' . $d[$f[0] . 'Other'];
            if ($f[2] === 'months') $v = implode('، ', array_map('req_month_ar', array_filter(explode(',', (string)$v))));
            $o[] = [$f[1], (string)$v, in_array($f[2], ['date', 'month', 'reqref'], true) ? 1 : 0];
        }
        if ($t === 'perm' || $t === 'ot') $o[] = ['المدة', req_hours((int)($d['mins'] ?? 0))];
        if ($t === 'ot' && !empty($d['weekend'])) $o[] = ['ملاحظة', 'في يوم عطلة نهاية الأسبوع'];
        if ($t === 'loan') { $o[] = ['القسط الشهري', number_format((float)($d['inst'] ?? 0), 2) . ' ر.س']; $o[] = ['آخر قسط', (string)($d['end'] ?? ''), 1]; }
        if ($t === 'resume' && ($d['link'] ?? '') !== '') { $o[] = ['نهاية الإجازة أو المهمة', (string)($d['linkTo'] ?? ''), 1]; $o[] = ['التأخر عن العودة', !empty($d['lateDays']) ? ar_days((int)$d['lateDays']) . ' عمل (تُخصم من الرصيد السنوي)' : 'لا يوجد']; }
        if ($t === 'train') $o[] = ['المدة', ar_days((int)($d['days'] ?? 0))];
        if ($t === 'resign') $o[] = ['مهلة الإشعار', ar_days((int)($d['notice'] ?? 0)) . ' من تاريخ التقديم'];
        if ($t === 'clear' && function_exists('custody_open')) { $op = custody_open($r['ref']); $o[] = ['العهد غير المسلّمة', $op ? count($op) . ': ' . implode('، ', array_column($op, 'item')) : 'لا يوجد — سُلّمت كل العهد']; }
        if (($d['supName'] ?? '') !== '') $o[] = ['المسؤول المباشر', (string)$d['supName']];
        foreach (REQ_SCHEMA[$t] as $f) if ($f[2] === 'area' && ($d[$f[0]] ?? '') !== '') $o[] = [$f[1], (string)$d[$f[0]], 0, 1];
    }
    return $o;
}

/* ============ روابط القرار في البريد ============
   رمز لكل معتمِد ولكل خطوة، يُحفظ مُجزَّأً (hash)، وينتهي بعد 30 يومًا أو بمجرد حسم الخطوة.
   فتح الرابط يعرض الطلب فقط؛ التنفيذ بزر صريح (POST)، فلا تعتمد أدوات فحص البريد شيئًا بالخطأ. */
function req_tok_issue(array $r, int $stage, string $email, string $who): string {
    $t = bin2hex(random_bytes(24));
    kv_put('ract:' . hash('sha256', $t), json_encode(['no' => $r['no'], 'stage' => $stage, 'email' => strtolower($email), 'who' => $who], JSON_UNESCAPED_UNICODE), REQ_LINK_DAYS * 86400);
    return $t;
}
function req_tok_load(array $b): array {
    if (rate_hit('ract:' . client_ip(), 120, 3600)) throw new HttpError('locked', 429);
    $t = (string)($b['t'] ?? '');
    $x = preg_match('/^[a-f0-9]{48}$/', $t) ? json_decode((string)(kv_get('ract:' . hash('sha256', $t)) ?? ''), true) : null;
    if (!is_array($x)) { usleep(300000); throw new HttpError('الرابط غير صالح أو انتهت صلاحيته. افتح الطلب من المنصة أو اطلب من الموارد البشرية إعادة إرساله.'); }
    $r = q1('SELECT * FROM requests WHERE no=?', [(string)$x['no']]); if (!$r) throw new HttpError('الطلب غير موجود', 404);
    return [$x, $r];
}
function req_act_view(array $x, array $r): array {
    $o = req_row($r, true);
    $chain = json_decode($r['chain'], true) ?: [];
    $open = $r['status'] === 'pending' && (int)$r['stage'] === (int)$x['stage'];
    if (in_array(strtolower((string)$x['email']), req_staff_emails($r['ref']), true)) $open = false;
    return ['ok' => true, 'request' => $o, 'open' => $open, 'stageLabel' => (string)($chain[(int)$x['stage']]['label'] ?? ''), 'who' => (string)$x['who'],
        /* اعتماد صاحب الاعتماد النهائي في خطوته نهائيٌّ تلقائيًا، فلا حاجة لزر «اعتماد نهائي مباشر» */
        'canEdit' => $open && $r['type'] === 'leave' && !empty($chain[(int)$x['stage']]['mgr']), 'isLast' => ($last = (int)$x['stage'] >= count($chain) - 1 || ($open && req_is_final((string)$x['email']))), 'leaveKinds' => LEAVE_KINDS,
        'canFinal' => req_can_final_mail((string)$x['email'], $r) && !($open && $last)];
}
function req_act(array $b): array { [$x, $r] = req_tok_load($b); return req_act_view($x, $r); }
function req_act_do(array $b): array {
    [$x, $r] = req_tok_load($b);
    $v = req_act_view($x, $r);
    $fin = ($b['decision'] ?? '') === 'final';
    if ($fin && !$v['canFinal']) throw new HttpError('الاعتماد النهائي المباشر غير متاح لهذا الرابط، أو سبق حسم الطلب');
    if (!$fin && !$v['open']) throw new HttpError('تم اتخاذ القرار في هذه الخطوة مسبقًا، والطلب الآن: ' . (REQ_ST[$r['status']] ?? $r['status']));
    if ($fin) $x['who'] = req_final_name((string)$x['email']) ?: (string)$x['who'];
    $label = ($x['who'] ?: mask_email($x['email'])) . ' (من رابط البريد)';
    $r = req_apply($r, $label, (string)($b['decision'] ?? ''), (string)($b['note'] ?? ''), is_array($b['edits'] ?? null) ? $b['edits'] : null, (string)$x['who'], 0, (string)$x['email']);
    return req_act_view($x, $r);
}

/* ============ رسائل البريد (قالب نظام الإجازات السابق) ============ */
const LV = ['navyDark' => '#161D35', 'navy' => '#1B2347', 'gold' => '#C9A84C', 'goldLight' => '#DDB95A', 'goldPale' => '#FBF5E6', 'bg' => '#EDEEF4', 'border' => '#DDE1EE', 'muted' => '#8E97B4', 'green' => '#1A6B3C', 'red' => '#C0392B'];
function lv_frame(string $entity, string $title, string $content): string {
    /* العنوان يبدأ برمز (✅ ❌ ✏️ 📩 🔔) يحدد لون الحالة وأيقونتها */
    $tone = 'navy'; $icon = '📨';
    if (preg_match('/^&#(\d+);(?:&#65039;)?\s*/', $title, $m)) {
        [$tone, $icon] = ['9989' => ['green', '✓'], '10060' => ['red', '✕'], '9999' => ['gold', '✎'], '128233' => ['blue', '📨'], '128276' => ['amber', '⏳']][$m[1]] ?? ['navy', '✉'];
        $title = substr($title, strlen($m[0]));
    }
    $plain = html_entity_decode(strip_tags($title), ENT_QUOTES, 'UTF-8');
    $badge = ['green' => 'معتمد', 'red' => 'مرفوض', 'gold' => 'عُدّل قبل الاعتماد', 'blue' => 'قيد المراجعة', 'amber' => 'بانتظار اعتمادك'][$tone] ?? '';
    return mx_page(['eyebrow' => $entity . ' · الإجازات', 'title' => $plain, 'tone' => $tone, 'icon' => $icon, 'badge' => $badge, 'pre' => $plain,
        'body' => '<div style="font-size:14.5px;line-height:2;color:' . MX['ink'] . ';">' . $content . '</div>']);
}
/* جدول الإجازة في البريد: ثلاث مجموعات واضحة بدل قائمة طويلة */
function lv_table(array $rows): string {
    $G = [['بيانات الموظف', ['رقم الطلب', 'اسم الموظف', 'المسمى الوظيفي', 'الرقم الوظيفي', 'الجهة / القسم']],
        ['تفاصيل الإجازة', ['نوع الإجازة', 'فترة الإجازة', 'عدد الأيام', 'السفر أثناء الإجازة', 'صلة القرابة بالمتوفى', 'الجهة الطبية', 'سبب الإجازة', 'المسؤول المباشر']],
        ['التواصل أثناء الإجازة', ['رقم التواصل', 'البريد الإلكتروني', 'العنوان أثناء الإجازة']]];
    $by = []; foreach ($rows as $r) $by[$r[0]] = $r; $h = '';
    foreach ($G as [$t, $labels]) { $part = []; foreach ($labels as $l) if (isset($by[$l])) { $part[] = $by[$l]; unset($by[$l]); } $h .= mx_rows($part, $t); }
    return $h . ($by ? mx_rows(array_values($by), 'تفاصيل أخرى') : '');
}
/* صفوف الطلب للبريد: التواريخ بالعربية (15 نوفمبر 2026) */
function req_mail_rows(array $r): array {
    return array_map(fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$v[1]) ? [$v[0], ar_date((string)$v[1])] : (preg_match('/^\d{4}-\d{2}$/', (string)$v[1]) ? [$v[0], ar_date($v[1] . '-01')] : [$v[0], (string)$v[1], $v[2] ?? 0]), req_view_rows($r));
}
/* تاريخ عربي مقروء: 15 نوفمبر 2026 */
function ar_date(string $d, bool $year = true): string {
    $t = strtotime($d); if (!$t) return $d;
    $m = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'][(int)date('n', $t) - 1];
    return (int)date('j', $t) . ' ' . $m . ($year ? ' ' . date('Y', $t) : '');
}
function lv_changes(array $ch): string {
    if (!$ch) return mx_note('لا توجد تغييرات في البيانات الأساسية للطلب.', 'navy');
    $h = '';
    foreach (array_values($ch) as $i => $c) $h .= '<tr><td style="padding:10px 14px;' . ($i ? 'border-top:1px solid ' . MX['line'] . ';' : '') . 'font-size:12.5px;font-weight:800;color:' . MX['mut'] . ';width:30%;vertical-align:top;">' . esc_html($c[0]) . '</td>'
        . '<td style="padding:10px 14px;' . ($i ? 'border-top:1px solid ' . MX['line'] . ';' : '') . 'font-size:13.5px;vertical-align:top;"><div style="color:#B42318;text-decoration:line-through;">' . esc_html($c[1] !== '' ? $c[1] : '—') . '</div><div style="color:#147A4E;font-weight:800;">' . esc_html($c[2] !== '' ? $c[2] : '—') . '</div></td></tr>';
    return '<div style="margin:18px 2px 8px;font-size:12px;font-weight:800;color:' . MX['goldD'] . ';">ما تغيّر في الطلب</div><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:separate;background:#FFFFFF;border:1px solid #EAD39B;border-radius:16px;">' . $h . '</table>';
}
function lv_box(string $label, string $text, string $tone): string { return mx_note($text, ['red' => 'red', 'gold' => 'gold', 'green' => 'green'][$tone] ?? 'blue', rtrim($label, ':')); }
function lv_date(string $d): string { return $d ? date('Y/m/d', strtotime($d)) : ''; }
function lv_rows(array $r): array {
    $d = json_decode($r['data'], true) ?: []; $s = staff_get($r['ref']); $sd = $s ? $s['data'] : [];
    $chain = json_decode($r['chain'], true) ?: []; $mgr = ''; foreach ($chain as $c) if (!empty($c['mgr'])) $mgr = (string)($c['who'] ?? '');
    $rows = [['رقم الطلب', $r['no'], 1], ['اسم الموظف', $s ? staff_name($s) : $r['ref']], ['المسمى الوظيفي', (string)($sd['jobTitle'] ?? '')]];
    if (!empty($sd['employeeNo'])) $rows[] = ['الرقم الوظيفي', (string)$sd['employeeNo']];
    $rows[] = ['الجهة / القسم', trim((string)($sd['entity'] ?? '') . (!empty($sd['department']) ? ' - ' . $sd['department'] : ''))];
    $rows[] = ['نوع الإجازة', leave_kind_norm((string)($d['kind'] ?? '')) . (!empty($d['kindOther']) ? ': ' . $d['kindOther'] : '')];
    $f0 = (string)($d['from'] ?? ''); $t0 = (string)($d['to'] ?? '');
    $rows[] = ['فترة الإجازة', $f0 === $t0 ? ar_date($f0) : 'من ' . ar_date($f0, substr($f0, 0, 4) !== substr($t0, 0, 4)) . ' إلى ' . ar_date($t0)];
    $rows[] = ['عدد الأيام', ar_days((int)($d['days'] ?? 0))];
    $rows[] = ['سبب الإجازة', (string)($d['reason'] ?? ($d['note'] ?? ''))];
    if (!empty($d['medOrg'])) $rows[] = ['الجهة الطبية', (string)$d['medOrg'] . (!empty($d['medNo']) ? ' · تقرير رقم ' . $d['medNo'] : '')];
    if (!empty($d['relation'])) $rows[] = ['صلة القرابة بالمتوفى', (string)$d['relation'] . (!empty($d['relationOther']) ? ': ' . $d['relationOther'] : '')];
    if (!empty($d['abroad'])) $rows[] = ['السفر أثناء الإجازة', $d['abroad'] === 'لا' ? 'لا يسافر' : (string)$d['abroad'] . (($d['exitVisa'] ?? '') === 'نعم' ? ' · يحتاج تأشيرة خروج وعودة' : '')];
    $rows[] = ['رقم التواصل', (string)(($d['contact'] ?? '') ?: ($sd['mobile'] ?? '')), 1];
    $rows[] = ['البريد الإلكتروني', req_staff_email($s), 1];
    if (!empty($d['address'])) $rows[] = ['العنوان أثناء الإجازة', (string)$d['address']];
    if ($mgr !== '') $rows[] = ['المسؤول المباشر', $mgr];
    return $rows;
}
function lv_sub(array $r): string {
    $d = json_decode($r['data'], true) ?: []; if (empty($d['substitute'])) return '';
    $rows = [['الاسم', (string)$d['substitute']], ['المسمى الوظيفي', (string)($d['subTitle'] ?? '')]];
    if (!empty($d['subNo'])) $rows[] = ['الرقم الوظيفي', (string)$d['subNo']];
    return mx_rows($rows, 'الموظف البديل أثناء الإجازة');
}
function lv_btn(string $url, string $text, string $bg, string $fg): string {
    $kind = [LV['green'] => 'success', LV['gold'] => 'gold', LV['red'] => 'danger'][$bg] ?? 'primary';
    $text = preg_replace('/^&#\d+;(?:&#65039;)?\s*/', '', $text);
    return '<div style="margin:0 0 10px;">' . mx_btn($url, $text, $kind) . '</div>';
}
/* مسار الاعتماد بحالته الحالية */
function req_chain_html(array $r): string {
    $chain = json_decode((string)$r['chain'], true) ?: []; $stage = (int)$r['stage']; $out = [];
    foreach ($chain as $i => $c) {
        $d = (string)($c['decision'] ?? ''); $who = trim((string)($c['who'] ?? '')); $at = substr((string)($c['at'] ?? ''), 0, 10);
        if ($d === 'approve' || $d === 'edit') $out[] = [$c['label'], 'done', trim(($d === 'edit' ? 'عدّل واعتمد' : (!empty($c['final']) || ($c['kind'] ?? '') === 'final' ? 'اعتمد نهائيًا' : 'اعتمد')) . ($who !== '' && $who !== $c['label'] ? ' · ' . $who : '') . ($at ? ' · ' . $at : ''))];
        elseif ($d === 'reject') $out[] = [$c['label'], 'bad', 'رُفض' . ($at ? ' · ' . $at : '')];
        elseif ($d === 'skip') $out[] = [$c['label'], 'skip', 'لم يلزم: اعتُمد الطلب نهائيًا'];
        elseif ($r['status'] === 'pending' && $i === $stage) $out[] = [$c['label'], 'now', 'بانتظار القرار' . ($who !== '' && $who !== $c['label'] ? ' · ' . $who : '')];
        else $out[] = [$c['label'], 'next', $r['status'] === 'cancelled' ? 'أُلغي الطلب' : ''];
    }
    return mx_chain($out);
}
function lv_entity(array $r): string { $s = staff_get($r['ref']); $e = trim((string)($s['data']['entity'] ?? '')); return $e !== '' ? $e : 'مجموعة بنيان العالمية'; }
function lv_send(string $to, string $subject, string $html, string $text, string $ref, bool $toStaff): void {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return;
    try { send_mail($to, $subject, $html, $text . mail_signature_text(), 'نظام الإجازات · مجموعة بنيان العالمية', logo_inline(), $toStaff ? (string)cfg('hr_notify') : ''); }
    catch (Throwable $e) { audit_log($ref, 'تعذّر إرسال بريد الإجازة', $subject . ' · ' . mask_email($to)); }
}
/* (1) تأكيد الاستلام · (3) اعتماد المرحلة · (4) التعديل · (6) الاعتماد النهائي · (7) الرفض — للموظف */
function lv_mail_staff(array $r, string $kind, array $x = []): void {
    $s = staff_get($r['ref']); $to = req_staff_email($s); if (!$to) return;
    $name = $s ? staff_name($s) : $r['ref']; $ent = lv_entity($r); $no = $r['no'];
    $hi = '<p>عزيزي/عزيزتي <strong>' . esc_html($name) . '</strong>،</p>';
    $track = '<div style="margin:16px 0 4px;">' . lv_btn((string)cfg('site_url') . '#myreq', 'متابعة طلبي في المنصة', LV['navy'], '#FFFFFF') . '</div>';
    $table = lv_table(lv_rows($r)) . req_chain_html($r); $sub = lv_sub($r);
    if ($kind === 'received') {
        $first = (string)($x['first'] ?? 'المسؤول المباشر');
        lv_send($to, 'تأكيد استلام طلب الإجازة - ' . $no, lv_frame($ent, '&#128233; تأكيد استلام طلب الإجازة', $hi . '<p>نشكر لك تقديم طلب الإجازة. تم استلام طلبك بنجاح، وهو الآن قيد المراجعة من قِبل ' . esc_html($first) . '.</p>' . $table . $sub . '<p style="margin-top:14px;">سيتم إشعارك بالبريد الإلكتروني فور اتخاذ أي قرار بشأن طلبك.</p>' . $track), 'تم استلام طلب الإجازة ' . $no, $r['ref'], true);
    } elseif ($kind === 'stage') {
        lv_send($to, 'تم اعتماد طلب الإجازة - ' . $x['label'] . ' - ' . $no, lv_frame($ent, '&#9989; تم اعتماد طلبك (' . esc_html($x['label']) . ')', $hi . '<p>نود إعلامك بأن طلب الإجازة الخاص بك تم <strong>اعتماده من ' . esc_html($x['label']) . '</strong>، وهو الآن عند ' . esc_html($x['next']) . ' للاعتماد.</p>' . $table . ($x['note'] !== '' ? lv_box('ملاحظة ' . $x['label'] . ':', $x['note'], 'green') : '') . '<p style="margin-top:14px;">سيتم إشعارك بالنتيجة النهائية فور البت في الطلب.</p>' . $track), 'اعتُمد طلبك من ' . $x['label'] . ' ' . $no, $r['ref'], true);
    } elseif ($kind === 'edited') {
        lv_send($to, 'تم تعديل طلب الإجازة - ' . $no, lv_frame($ent, '&#9999;&#65039; تعديل على طلب الإجازة', $hi . '<p>نود إعلامك بأن ' . esc_html($x['label']) . ' قام بإجراء بعض التعديلات على طلب إجازتك قبل اعتماده. وفيما يلي تفاصيل ما تغيّر:</p>' . lv_changes($x['changes']) . ($x['note'] !== '' ? lv_box('ملاحظة ' . $x['label'] . ':', $x['note'], 'gold') : '') . $table . $sub . '<p style="margin-top:14px;">' . ($x['next'] !== '' ? 'تم تحويل طلبك بعد التعديل إلى ' . esc_html($x['next']) . ' للاعتماد، وسيتم إشعارك بالنتيجة.' : 'واعتُمد طلبك بعد التعديل.') . '</p>' . $track), 'عُدّل طلب الإجازة ' . $no, $r['ref'], true);
    } elseif ($kind === 'final') {
        lv_send($to, 'تم اعتماد طلب الإجازة نهائياً - ' . $no, lv_frame($ent, '&#9989; تم اعتماد طلب الإجازة نهائياً', $hi . '<p>يسرنا إعلامك بأن طلب الإجازة الخاص بك قد تم <strong>اعتماده بشكل نهائي</strong>. نتمنى لك إجازة سعيدة ومباركة.</p>' . $table . ($x['note'] !== '' ? lv_box('ملاحظة ' . $x['label'] . ':', $x['note'], 'green') : '') . $track), 'اعتُمد طلب الإجازة نهائيًا ' . $no, $r['ref'], true);
    } elseif ($kind === 'rejected') {
        lv_send($to, 'تم رفض طلب الإجازة - ' . $no, lv_frame($ent, '&#10060; تم رفض طلب الإجازة', $hi . '<p>نأسف لإعلامك بأن طلب الإجازة الخاص بك تم <strong>رفضه</strong> من قِبل ' . esc_html($x['label']) . '.</p>' . $table . lv_box('سبب الرفض:', $x['note'], 'red') . '<p style="margin-top:14px;">في حال وجود أي استفسار، يرجى التواصل مع ' . esc_html($x['label']) . ' أو إدارة الموارد البشرية.</p>' . $track), 'رُفض طلب الإجازة ' . $no . "\nالسبب: " . $x['note'], $r['ref'], true);
    }
}
/* (2) طلب اعتماد · (5) طلب اعتماد بعد التعديل — لمن يعتمد الخطوة الحالية، برابط خاص بكل معتمد */
function lv_mail_approvers(array $r, array $x = []): void {
    $chain = json_decode($r['chain'], true) ?: []; $i = (int)$r['stage']; $step = $chain[$i] ?? null; if (!$step) return;
    $s = staff_get($r['ref']); $name = $s ? staff_name($s) : $r['ref']; $ent = lv_entity($r); $no = $r['no'];
    $prev = $i > 0 ? $chain[$i - 1] : null; $edited = !empty($x['changes']) || ($prev && ($prev['decision'] ?? '') === 'edit');
    $last = $i >= count($chain) - 1; $mgr = !empty($step['mgr']);
    $staffMails = req_staff_emails($r['ref']);
    foreach (req_step_emails($step) as $to => $who) {
        if (in_array($to, $staffMails, true)) continue; /* لا يعتمد أحد طلبه هو */
        $tk = req_tok_issue($r, $i, $to, $who); $base = (string)cfg('site_url') . 'decide.html#t=' . $tk;
        $btn = '<div style="height:20px;line-height:20px;font-size:0;">&nbsp;</div>' . mx_buttons(array_merge([[$base . '&a=approve', $last || req_is_final($to) ? '✓ اعتماد نهائي' : '✓ اعتماد الطلب', 'success']], [
                $mgr ? ['pair' => [[$base . '&a=edit', '✎ تعديل قبل الاعتماد', 'gold'], [$base . '&a=view', 'عرض التفاصيل', 'ghost']]] : [$base . '&a=view', 'عرض التفاصيل والتعليق', 'ghost'],
                [$base . '&a=reject', '✕ رفض الطلب', 'danger']]))
            . '<p style="font-size:12px;line-height:1.9;color:' . MX['mut'] . ';margin:6px 0 0;text-align:center;">الرابط خاص بك ويفتح صفحة الطلب لتأكيد قرارك، وصالح ' . REQ_LINK_DAYS . ' يومًا. ويمكنك أيضًا اتخاذ القرار من المنصة.</p>';
        if ($edited && $prev) {
            $title = '&#128276; طلب اعتماد ' . ($last ? 'نهائي ' : '') . '(بعد التعديل)';
            $html = lv_frame($ent, $title, '<p>السلام عليكم،</p><p>قام ' . esc_html($prev['label']) . ' بإجراء بعض التعديلات على طلب الإجازة التالي ثم اعتمده، وهو الآن بانتظار ' . ($last ? 'الاعتماد النهائي من سعادتكم' : 'اعتمادكم') . '.</p>'
                . lv_changes((array)($x['changes'] ?? ($prev['changes'] ?? []))) . (($prev['note'] ?? '') !== '' ? lv_box('ملاحظة ' . $prev['label'] . ':', (string)$prev['note'], 'navy') : '')
                . lv_table(lv_rows($r)) . lv_sub($r) . req_chain_html($r) . $btn);
            lv_send($to, 'طلب اعتماد ' . ($last ? 'نهائي ' : '') . 'بعد التعديل - ' . $no, $html, 'طلب إجازة بانتظار اعتمادك بعد التعديل: ' . $no . "\n" . $base . '&a=view', $r['ref'], false);
        } else {
            $title = $i === 0 ? '&#128276; طلب اعتماد إجازة - ' . esc_html($step['label']) : ($last ? '&#128276; طلب الاعتماد النهائي لإجازة' : '&#128276; طلب اعتماد إجازة - ' . esc_html($step['label']));
            $intro = $i === 0 ? '<p>تم تقديم طلب إجازة جديد من الموظف <strong>' . esc_html($name) . '</strong>، وهو بانتظار اعتمادكم' . ($mgr ? ' كمسؤول مباشر' : '') . '.</p>'
                : '<p>طلب الإجازة التالي تم اعتماده من ' . esc_html($prev['label']) . '، وهو الآن بانتظار ' . ($last ? 'الاعتماد النهائي من سعادتكم' : 'اعتمادكم') . '.</p>';
            $html = lv_frame($ent, $title, '<p>السلام عليكم،</p>' . $intro . lv_table(lv_rows($r)) . lv_sub($r) . req_chain_html($r) . ($prev && ($prev['note'] ?? '') !== '' ? lv_box('ملاحظة ' . $prev['label'] . ':', (string)$prev['note'], 'navy') : '') . $btn);
            lv_send($to, ($i === 0 ? 'طلب اعتماد إجازة - ' . $step['label'] : ($last ? 'طلب الاعتماد النهائي لإجازة' : 'طلب اعتماد إجازة - ' . $step['label'])) . ' - ' . $no, $html, 'طلب إجازة بانتظار اعتمادك: ' . $no . ' · ' . $name . "\n" . $base . '&a=view', $r['ref'], false);
        }
    }
}

/* ============ رسائل الأنواع الأخرى (إركاب، تعريف) ============ */
function req_mail_staff(array $r, string $title, string $line, string $note = ''): void {
    $s = staff_get($r['ref']); if (!$s) return;
    $to = req_staff_email($s); if (!$to) return;
    $tone = mx_guess_tone($title . ' ' . $line);
    $html = mx_page(['eyebrow' => 'الموارد البشرية · طلباتي', 'title' => $title, 'tone' => $tone, 'pre' => $line, 'lead' => esc_html($line),
        'badge' => ['green' => 'معتمد', 'red' => 'مرفوض', 'amber' => 'قيد الإجراء', 'gold' => 'عُدّل'][$tone] ?? '',
        'body' => mx_rows(array_merge([['رقم الطلب', $r['no'], 1], ['نوع الطلب', REQ_TYPES[$r['type']][1] ?? '']], req_mail_rows($r) ?: [['التفاصيل', req_summary($r)]]), 'تفاصيل الطلب') . ($note !== '' ? mx_note($note, $tone === 'red' ? 'red' : 'green', $tone === 'red' ? 'سبب عدم الاعتماد' : 'ملاحظة المعتمِد') : '') . req_chain_html($r),
        'buttons' => [[mx_url('myreq'), 'متابعة طلبي في المنصة', 'primary']]]);
    try { send_mail($to, $title . ' · ' . $r['no'], $html, $line . "\n" . $r['no'] . "\n" . req_summary($r) . "\n" . mx_url('myreq'), 'الموارد البشرية · مجموعة بنيان العالمية', logo_inline(), (string)cfg('hr_notify')); }
    catch (Throwable $e) { audit_log($r['ref'], 'تعذّر إرسال بريد الطلب', $r['no'] . ' · ' . $e->getMessage()); }
}
function req_mail_approvers(array $r, array $step): void {
    $list = [];
    foreach (req_step_people($step) as $u) $list[strtolower($u['email'])] = 1;
    foreach (array_keys(req_step_emails($step)) as $e) $list[$e] = 1;
    /* مدير النظام تصله نسخة إن كانت تنبيهاته مفعّلة (يستطيع الاعتماد عند الطوارئ) */
    foreach (q("SELECT * FROM users WHERE active=1 AND role='admin'")->fetchAll() as $u) if (user_notify($u) && in_array('requests.approve', user_perms($u), true)) $list[strtolower($u['email'])] = 1;
    $s = staff_get($r['ref']); $name = $s ? staff_name($s) : $r['ref'];
    $staffMails = req_staff_emails($r['ref']);
    $info = mx_rows(array_merge([['رقم الطلب', $r['no'], 1], ['مقدّم الطلب', $name]], req_mail_rows($r)), 'تفاصيل الطلب') . req_chain_html($r);
    /* من يعتمد بالبريد (المسؤول المباشر أو شخص بلا حساب) يصله رابط قرار خاص به */
    $tokFor = !empty($step['email']) || !empty($step['emails']) ? req_step_emails($step) : [];
    $tname = REQ_TYPES[$r['type']][1];
    foreach (array_keys($list) as $to) {
        if (in_array($to, $staffMails, true)) continue; /* لا يعتمد أحد طلبه هو */
        $btns = [[mx_url('reqs'), 'فتح الطلب في المنصة', 'primary']]; $foot = 'يمكنك اتخاذ القرار من صفحة «الطلبات» في المنصة.';
        if (isset($tokFor[$to])) {
            $base = (string)cfg('site_url') . 'decide.html#t=' . req_tok_issue($r, (int)$r['stage'], $to, (string)($tokFor[$to] ?: ($step['who'] ?? $step['label'])));
            $btns = array_merge([[$base . '&a=approve', req_is_final($to) || (int)$r['stage'] >= count(json_decode($r['chain'], true) ?: []) - 1 ? '✓ اعتماد نهائي' : '✓ اعتماد الطلب', 'success']], [['pair' => [[$base . '&a=view', 'عرض التفاصيل', 'ghost'], [$base . '&a=reject', '✕ رفض الطلب', 'danger']]]]);
            $foot = 'الرابط خاص بك وصالح ' . REQ_LINK_DAYS . ' يومًا، ويفتح صفحة الطلب لتأكيد قرارك.';
        }
        $html = mx_page(['eyebrow' => 'الموارد البشرية · الطلبات', 'title' => $tname . ' بانتظار اعتمادك', 'tone' => 'amber', 'badge' => 'بانتظار قرارك', 'pre' => $tname . ' من ' . $name . ' · ' . $r['no'],
            'lead' => 'قدّم <b>' . esc_html($name) . '</b> ' . esc_html($tname) . '، وهو بانتظار قرارك' . (!empty($step['mgr']) ? ' بصفتك المسؤول المباشر' : '') . '.', 'body' => $info, 'buttons' => $btns, 'foot' => $foot]);
        try { send_mail($to, 'بانتظار اعتمادك: ' . $tname . ' · ' . $r['no'], $html, req_summary($r) . "\n" . $btns[0][0], 'منصة بنيان للموارد البشرية', logo_inline()); }
        catch (Throwable $e) { audit_log($r['ref'], 'تعذّر إرسال تنبيه الاعتماد', mask_email($to)); }
    }
}

/* زملاء الجهة (لاختيار الموظف البديل): الاسم والمسمى والرقم الوظيفي فقط، بلا السجلات الخاصة ولا مقدّم الطلب */
function req_colleagues(array $b): array {
    $u = current_user(); if (!$u) throw new HttpError('auth_required', 401);
    $mine = (string)my_staff_ref($u); $ref = (string)($b['ref'] ?? '') ?: $mine;
    if ($ref !== $mine && !has_perm($u, 'staff.edit')) throw new HttpError('forbidden', 403);
    $s = $ref !== '' ? staff_get($ref) : null; if (!$s) return ['ok' => true, 'entity' => '', 'list' => []];
    $ent = req_route_key((string)($s['data']['entity'] ?? '')); $priv = private_refs(); $out = [];
    if ($ent !== '') foreach (q('SELECT ref, status, data FROM staff') as $r) {
        if ($r['ref'] === $ref || in_array($r['ref'], $priv, true) || strpos((string)$r['status'], 'بانتظار') === 0) continue;
        $d = json_decode($r['data'], true) ?: [];
        if (req_route_key((string)($d['entity'] ?? '')) !== $ent) continue;
        $n = trim((string)($d['fullNameAr'] ?? '')) ?: trim((string)($d['fullNameLatin'] ?? '')); if ($n === '') continue;
        $out[] = ['ref' => $r['ref'], 'name' => $n, 'job' => trim((string)($d['jobTitle'] ?? '')), 'no' => trim((string)($d['employeeNo'] ?? ''))];
    }
    usort($out, fn($a, $c) => strcmp($a['name'], $c['name']));
    return ['ok' => true, 'entity' => $ent, 'list' => $out];
}

/* تقديم طلب: المنسوب لنفسه، أو الموارد البشرية نيابة عن منسوب */
function req_create(array $b): array {
    $u = current_user(); if (!$u) throw new HttpError('auth_required', 401);
    $type = (string)($b['type'] ?? ''); if (!isset(REQ_TYPES[$type])) throw new HttpError('نوع الطلب غير معروف');
    if (in_array($type, REQ_RETIRED, true)) throw new HttpError('هذا النموذج لم يعد متاحًا');
    $mine = my_staff_ref($u);
    $ref = (string)($b['ref'] ?? '');
    if ($ref === '' || $ref === $mine) { if (!$mine) throw new HttpError('لا يوجد سجل منسوب لهذا الحساب'); $ref = $mine; $by = $u['name'] ?: $u['email']; }
    else { if (!has_perm($u, 'staff.edit')) throw new HttpError('forbidden', 403); if (!staff_get($ref)) throw new HttpError('not_found', 404); $by = ($u['name'] ?: $u['email']) . ' (نيابة عن المنسوب)'; }
    if ($u['role'] === 'staff' && $type === 'clear') throw new HttpError('إخلاء الطرف تفتحه الموارد البشرية بعد اعتماد الاستقالة');
    if (rate_hit('req:' . $u['id'] . ($ref !== $mine ? ':' . $ref : ''), 30, 86400)) throw new HttpError('too_many', 429);
    if ($u['role'] === 'staff' && !staff_can_see('reqs')) throw new HttpError('تقديم الطلبات من بوابة المنسوب موقوف حاليًا. تواصل مع الموارد البشرية.');
    if (!req_flow()[$type]['on']) throw new HttpError('هذا النموذج موقوف حاليًا. تواصل مع الموارد البشرية.');
    $data = req_clean($type, is_array($b['data'] ?? null) ? $b['data'] : [], $ref);
    $sup = null; $priv = staff_private($ref);
    if ($priv) { $data['supervisor'] = ''; $data['supName'] = ''; if ($type === 'leave') { req_leave_overlap($ref, $data); if (function_exists('leave_quota_check')) leave_quota_check($ref, $data); } }
    else {
        $needSup = in_array('manager', array_column(req_steps_for($type, $ref), 'kind'), true);
        if ($needSup) {
            $sup = req_sup($data['supervisor']); if (!$sup) throw new HttpError('اختر المسؤول المباشر من القائمة');
            if (in_array(strtolower($sup['email']), req_staff_emails($ref), true)) throw new HttpError('لا يمكن أن يكون صاحب الطلب مسؤوله المباشر. اختر المسؤول المباشر الصحيح.');
            $data['supName'] = $sup['name'];
        } else { $data['supervisor'] = ''; $data['supName'] = ''; }
        if ($type === 'leave') { req_leave_overlap($ref, $data); if (function_exists('leave_quota_check')) leave_quota_check($ref, $data); }
    }
    /* السجل الخاص: خطوة واحدة عند مالك المنصة، لا تمر على الموارد البشرية ولا غيرها */
    if (!$priv) $chain = req_new_chain($type, $sup, $ref);
    else { $ow = owner_user(); if (!$ow) throw new HttpError('تعذّر تحديد مالك المنصة'); $chain = [['label' => (string)($ow['name'] ?: 'مالك المنصة'), 'kind' => 'user', 'user' => (int)$ow['id'], 'who' => (string)($ow['name'] ?: 'مالك المنصة'), 'decision' => '', 'by' => '', 'at' => '', 'note' => '', 'role' => '']]; }
    named_lock('req_no');
    try {
        $no = req_next_no($type);
        q('INSERT INTO requests (no, ref, type, status, stage, chain, data, created_by, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$no, $ref, $type, 'pending', 0, json_encode($chain, JSON_UNESCAPED_UNICODE), json_encode($data, JSON_UNESCAPED_UNICODE), $by, now(), now()]);
    } finally { named_unlock('req_no'); }
    $r = q1('SELECT * FROM requests WHERE no=?', [$no]);
    audit_log($ref, 'تقديم ' . REQ_TYPES[$type][1], $no . ' · ' . req_summary($r) . ($sup ? ' · المسؤول المباشر: ' . $sup['name'] : ''), $by);
    if ($type === 'leave') { lv_mail_staff($r, 'received', ['first' => $chain[0]['who'] ?? $chain[0]['label']]); lv_mail_approvers($r); }
    else {
        if ($type === 'clear') req_mail_staff($r, 'فُتح إخلاء الطرف', 'فتحت الموارد البشرية إخلاء طرفك. سلّم ما لديك من عهد، وسيصلك بريد عند كل خطوة.');
        else req_mail_staff($r, 'استلمنا طلبك', 'وصل طلبك إلى ' . ($chain[0]['who'] ?? $chain[0]['label']) . '، وسيصلك بريد عند كل خطوة في مساره.');
        req_mail_approvers($r, $chain[0]);
    }
    try { req_watch_event($r, 'new', '', (string)$u['email']); } catch (Throwable $e) { error_log('[bonyan-hr] watch ' . $e->getMessage()); }
    return ['ok' => true, 'request' => req_out($u, $r)];
}
function req_out(array $u, array $r): array { $cd = req_can_decide($u, $r); $fe = req_is_final((string)$u['email']); $tr = function_exists('req_talk_role') ? req_talk_role($u, $r) : ''; return req_row($r) + ['talk' => $tr, 'msgs' => $tr !== '' ? req_msgs($r['no']) : [], 'canDecide' => $cd, 'canEdit' => $cd && req_step_can_edit($r), 'canFinal' => !($cd && $fe) && req_can_final($u, $r), 'approveFinal' => $cd && $fe, 'canClose' => req_can_close($u, $r)] + req_refer_out($u, $r); }

/* ============ الإحالة والتوجيه: الإدارة العليا توجّه المعنيّين بالطلب (مالية/مواصلات/سكن…) كلٌّ وما سيفعله لصاحب الطلب ============ */
function req_referrals(array $r): array { $v = json_decode((string)($r['refer'] ?? ''), true); return is_array($v) ? $v : []; }
function req_can_refer(array $u, array $r): bool {
    if (!in_array($r['status'], ['pending', 'approved'], true)) return false;
    if (my_staff_ref($u) === $r['ref']) return false; /* لا يوجّه أحد في طلبه هو */
    if (staff_private((string)$r['ref']) && !is_owner($u)) return false;
    return req_is_final(strtolower((string)$u['email'])) || is_owner($u) || has_perm($u, 'requests.override');
}
/* هل هذا التوجيه موجّه للحساب الحالي؟ بمطابقة سجلّه أو معرّفه أو أيٍّ من عناوين بريده */
function req_refer_mine(array $u, array $x): bool {
    static $c = []; $uid = (int)$u['id'];
    if (!isset($c[$uid])) $c[$uid] = [my_staff_ref($u), req_my_emails($u)];
    [$ref, $em] = $c[$uid];
    if (($x['ref'] ?? '') !== '' && $x['ref'] === $ref) return true;
    if ($uid && (int)($x['uid'] ?? 0) === $uid) return true;
    $xe = strtolower(trim((string)($x['email'] ?? ''))); return $xe !== '' && in_array($xe, $em, true);
}
function req_refer_out(array $u, array $r): array {
    $cr = req_can_refer($u, $r); $list = req_referrals($r);
    $out = array_map(fn($x) => ['id' => (string)($x['id'] ?? ''), 'name' => (string)($x['name'] ?? ''), 'dept' => (string)($x['dept'] ?? ''), 'task' => (string)($x['task'] ?? ''),
        'by' => (string)($x['byName'] ?? $x['by'] ?? ''), 'at' => (string)($x['at'] ?? ''), 'done' => !empty($x['done']), 'doneAt' => (string)($x['doneAt'] ?? ''), 'doneBy' => (string)($x['doneBy'] ?? ''), 'mine' => req_refer_mine($u, $x)], $list);
    return ['refer' => $out, 'canRefer' => $cr];
}
/* قائمة من يمكن توجيههم: المنسوبون الذين لهم حساب (يرون التوجيه في المنصة) + حسابات الإدارة */
function req_refer_cands(): array {
    $u = current_user(); if (!$u) throw new HttpError('auth_required', 401);
    if (!(req_is_final(strtolower((string)$u['email'])) || is_owner($u) || has_perm($u, 'requests.override'))) throw new HttpError('forbidden', 403);
    $out = [];
    foreach (q("SELECT DISTINCT staff_ref FROM users WHERE role='staff' AND active=1 AND staff_ref IS NOT NULL AND staff_ref<>''")->fetchAll() as $row) {
        $ref = (string)$row['staff_ref']; $s = staff_get($ref); if (!$s) continue; $d = $s['data'];
        $dept = trim((string)($d['entity'] ?? '') . (!empty($d['department']) ? ' · ' . $d['department'] : (!empty($d['jobTitle']) ? ' · ' . $d['jobTitle'] : '')));
        $out[] = ['id' => 's:' . $ref, 'name' => staff_name($s), 'dept' => $dept];
    }
    foreach (q("SELECT id, name, email, title, role FROM users WHERE role<>'staff' AND active=1")->fetchAll() as $row)
        $out[] = ['id' => 'u:' . (int)$row['id'], 'name' => (string)($row['name'] ?: $row['email']), 'dept' => (string)($row['title'] ?: (ROLE_NAMES[$row['role']] ?? ''))];
    usort($out, fn($a, $b) => strcmp((string)$a['name'], (string)$b['name']));
    return ['ok' => true, 'cands' => $out];
}
function req_refer_target(string $id): ?array {
    if (strpos($id, 's:') === 0) {
        $ref = substr($id, 2); $s = staff_get($ref); if (!$s) return null; $d = $s['data'];
        $dept = trim((string)($d['entity'] ?? '') . (!empty($d['department']) ? ' · ' . $d['department'] : (!empty($d['jobTitle']) ? ' · ' . $d['jobTitle'] : '')));
        $em = req_staff_emails($ref); return ['ref' => $ref, 'uid' => 0, 'email' => $em[0] ?? '', 'name' => staff_name($s), 'dept' => $dept];
    }
    if (strpos($id, 'u:') === 0) {
        $row = q1('SELECT * FROM users WHERE id=? AND active=1', [(int)substr($id, 2)]); if (!$row) return null;
        return ['ref' => (string)($row['staff_ref'] ?? ''), 'uid' => (int)$row['id'], 'email' => strtolower((string)$row['email']), 'name' => (string)($row['name'] ?: $row['email']), 'dept' => (string)($row['title'] ?: (ROLE_NAMES[$row['role']] ?? ''))];
    }
    return null;
}
function req_refer_notify(array $r, array $e, string $empName, string $tn): void {
    $emails = []; if (!empty($e['email'])) $emails[] = strtolower((string)$e['email']);
    if (!empty($e['ref'])) foreach (req_staff_emails((string)$e['ref']) as $x) $emails[] = $x;
    $emails = array_values(array_unique(array_filter($emails))); if (!$emails) return;
    foreach ($emails as $em) note_add($em, 'توجيه بخصوص طلب ' . $empName, (string)$e['task'], $r['no'], 'refer');
    $html = mx_page(['tone' => 'gold', 'badge' => 'توجيه', 'title' => 'توجيه بخصوص طلب ' . $empName,
        'lead' => 'أحالت الإدارة العليا إليك ما يخصّك في طلب ' . $empName . ' (' . $tn . ' · ' . $r['no'] . '). بعد التنفيذ سجّل «تم التنفيذ» من المنصة.',
        'body' => mx_note((string)$e['task'], 'gold', 'المطلوب منك') . mx_rows([['رقم الطلب', $r['no'], 1], ['مقدّم الطلب', $empName], ['نوع الطلب', $tn], ['من', (string)($e['byName'] ?? '')]], 'الطلب'),
        'buttons' => [[mx_url('rq=' . $r['no']), 'فتح الطلب وتسجيل التنفيذ', 'primary']]]);
    try { send_mail($emails[0], 'توجيه بخصوص طلب ' . $empName . ' · ' . $r['no'], $html, (string)$e['task'] . "\n" . mx_url('rq=' . $r['no']), 'Bonyan HR', logo_inline()); } catch (Throwable $ex) { }
}
function req_refer(array $b): array {
    $u = current_user(); if (!$u) throw new HttpError('auth_required', 401);
    $r = q1('SELECT * FROM requests WHERE no=?', [(string)($b['no'] ?? '')]); if (!$r) throw new HttpError('not_found', 404);
    if (!req_can_refer($u, $r)) throw new HttpError('الإحالة والتوجيه من صلاحية الإدارة العليا', 403);
    if (rate_hit('rrefer:' . $u['id'], 40, 3600)) throw new HttpError('محاولات كثيرة؛ حاول بعد قليل', 429);
    $items = is_array($b['items'] ?? null) ? array_slice($b['items'], 0, 20) : [];
    $s = staff_get($r['ref']); $empName = $s ? staff_name($s) : $r['ref']; $tn = REQ_TYPES[$r['type']][1] ?? 'طلب';
    $byName = (string)($u['name'] ?: $u['email']);
    named_lock('req_dec');
    try {
        $r = q1('SELECT * FROM requests WHERE id=?', [$r['id']]); $list = req_referrals($r); $added = [];
        foreach ($items as $it) {
            $id = (string)($it['id'] ?? ''); $task = req_str($it['task'] ?? '', 600);
            if ($id === '' || mb_strlen(trim($task)) < 2) continue;
            $t = req_refer_target($id); if (!$t) continue;
            $entry = ['id' => bin2hex(random_bytes(4)), 'ref' => $t['ref'], 'uid' => $t['uid'], 'email' => $t['email'], 'name' => $t['name'], 'dept' => $t['dept'], 'task' => $task,
                'by' => $u['_label'] ?? $byName, 'byName' => $byName, 'byEmail' => strtolower((string)$u['email']), 'at' => now_min(), 'done' => 0, 'doneAt' => '', 'doneBy' => ''];
            $list[] = $entry; $added[] = $entry;
        }
        if (!$added) throw new HttpError('أضف معنيًّا واحدًا على الأقل بمهمته');
        q('UPDATE requests SET refer=?, updated_at=? WHERE id=?', [json_encode($list, JSON_UNESCAPED_UNICODE), now(), $r['id']]);
    } finally { named_unlock('req_dec'); }
    $r = q1('SELECT * FROM requests WHERE id=?', [$r['id']]);
    foreach ($added as $e2) req_refer_notify($r, $e2, $empName, $tn);
    foreach (req_staff_emails($r['ref']) as $e) note_add($e, 'توجيهات بخصوص طلبك', 'أصدرت الإدارة العليا ' . count($added) . ' توجيهًا للمعنيّين بخصوص طلبك ' . $r['no'], $r['no'], 'refer');
    audit_log($r['ref'], 'إحالة وتوجيه ' . $tn, $r['no'] . ' · ' . implode('، ', array_map(fn($x) => $x['name'] . ': ' . mb_substr((string)$x['task'], 0, 60), $added)), $u['_label'] ?? $byName);
    return ['ok' => true, 'request' => req_out($u, $r)];
}
function req_refer_done(array $b): array {
    $u = current_user(); if (!$u) throw new HttpError('auth_required', 401);
    $r = q1('SELECT * FROM requests WHERE no=?', [(string)($b['no'] ?? '')]); if (!$r) throw new HttpError('not_found', 404);
    $id = (string)($b['id'] ?? ''); $byName = (string)($u['name'] ?: $u['email']);
    named_lock('req_dec');
    try {
        $r = q1('SELECT * FROM requests WHERE id=?', [$r['id']]); $list = req_referrals($r); $hit = null;
        foreach ($list as $i => $x) if (($x['id'] ?? '') === $id) {
            if (!req_refer_mine($u, $x) && !is_owner($u) && !has_perm($u, 'requests.override')) throw new HttpError('هذا التوجيه ليس موجّهًا إليك', 403);
            if (empty($x['done'])) { $list[$i]['done'] = 1; $list[$i]['doneAt'] = now_min(); $list[$i]['doneBy'] = $byName; }
            $hit = $list[$i]; break;
        }
        if (!$hit) throw new HttpError('التوجيه غير موجود', 404);
        q('UPDATE requests SET refer=?, updated_at=? WHERE id=?', [json_encode($list, JSON_UNESCAPED_UNICODE), now(), $r['id']]);
    } finally { named_unlock('req_dec'); }
    $r = q1('SELECT * FROM requests WHERE id=?', [$r['id']]);
    $s = staff_get($r['ref']); $empName = $s ? staff_name($s) : $r['ref'];
    $line = ($hit['name'] ?? '') . ' نفّذ: ' . mb_substr((string)($hit['task'] ?? ''), 0, 120);
    if (!empty($hit['byEmail'])) note_add((string)$hit['byEmail'], 'نُفّذ توجيه · ' . $empName, $line, $r['no'], 'refer');
    foreach (req_staff_emails($r['ref']) as $e) note_add($e, 'نُفّذ توجيه بخصوص طلبك', $line, $r['no'], 'refer');
    audit_log($r['ref'], 'تنفيذ توجيه', $r['no'] . ' · ' . $line, $u['_label'] ?? $byName);
    return ['ok' => true, 'request' => req_out($u, $r)];
}
function req_list(array $b): array {
    $u = current_user(); if (!$u) throw new HttpError('auth_required', 401);
    if (has_perm($u, 'staff.view') && empty($b['asStaff'])) {
        $rows = q('SELECT * FROM requests ORDER BY id DESC LIMIT 500')->fetchAll();
        $hide = private_hidden_for($u); if ($hide) $rows = array_values(array_filter($rows, fn($r) => !in_array($r['ref'], $hide, true)));
        $appr = has_perm($u, 'requests.approve');
        return ['ok' => true, 'rows' => array_map(function ($r) use ($u, $appr) { $o = req_out($u, $r);
            /* سبب الإجازة والملاحظات (قد تكون صحية) لا يراها إلا من يعتمد */
            if (!$appr && !$o['canDecide']) { foreach (['note', 'reason', 'tasks', 'dues', 'purpose', 'benefit'] as $k) unset($o['data'][$k]); $o['view'] = array_values(array_filter($o['view'] ?? [], fn($v) => empty($v[3]))); }
            return $o; }, $rows)];
    }
    /* المنسوب: طلباته، وما يمرّ أو مرّ عليه كمعتمِد — بمطابقة أيٍّ من عناوين بريده أو معرّف حسابه في مسار الاعتماد (لا بريد الدخول وحده) */
    $ref = (string)my_staff_ref($u); $myEmails = req_my_emails($u); $uid = (int)$u['id']; $isFinal = req_is_final(strtolower((string)$u['email']));
    $rows = array_values(array_filter(q('SELECT * FROM requests ORDER BY id DESC LIMIT 500')->fetchAll(), function ($r) use ($ref, $myEmails, $uid, $isFinal) {
        if ($ref !== '' && (string)$r['ref'] === $ref) return true;
        if ($isFinal && $r['status'] === 'pending') return true;
        foreach (json_decode((string)$r['chain'], true) ?: [] as $c) {
            if ($uid && ((int)($c['uid'] ?? 0) === $uid || (int)($c['user'] ?? 0) === $uid)) return true;
            $ce = strtolower(trim((string)($c['email'] ?? ''))); if ($ce !== '' && in_array($ce, $myEmails, true)) return true;
            if (!empty($c['emails'])) foreach (array_keys(array_change_key_case((array)$c['emails'])) as $e) if (in_array($e, $myEmails, true)) return true;
        }
        /* الطلبات التي وُجّه لي فيها توجيه من الإدارة العليا تظهر في قائمتي أيضًا */
        foreach (req_referrals($r) as $x) { if (($x['ref'] ?? '') !== '' && $x['ref'] === $ref) return true; if ($uid && (int)($x['uid'] ?? 0) === $uid) return true; $xe = strtolower(trim((string)($x['email'] ?? ''))); if ($xe !== '' && in_array($xe, $myEmails, true)) return true; }
        return false;
    }));
    return ['ok' => true, 'rows' => array_map(function ($r) use ($u, $ref) { $o = req_out($u, $r); $o['mine'] = (string)$r['ref'] === $ref; return $o; }, $rows)];
}

/* تنفيذ القرار (من المنصة أو من رابط البريد): approve · reject · edit (تعديل ثم اعتماد، للمسؤول المباشر) */
function req_apply(array $r, string $actor, string $decision, string $note, ?array $edits, string $actorName = '', int $actorId = 0, string $actorEmail = ''): array {
    if (!in_array($decision, ['approve', 'reject', 'edit', 'final', 'close'], true)) throw new HttpError('قرار غير معروف');
    /* final: اعتماد نهائي مباشر من الإدارة العليا — تُتخطّى الخطوات المتبقية. close: توجيه وإغلاق إداري من الإدارة العليا */
    $final = $decision === 'final'; $close = $decision === 'close';
    $note = req_str($note, 600);
    if ($decision === 'reject' && mb_strlen(trim($note)) < 3) throw new HttpError('اكتب سبب الرفض ليصل إلى الموظف');
    if ($close && mb_strlen(trim($note)) < 3) throw new HttpError('اكتب التوجيه قبل الإغلاق الإداري');
    if ($decision === 'edit' && !req_step_can_edit($r)) throw new HttpError('التعديل متاح للمسؤول المباشر في خطوته فقط');
    named_lock('req_dec');
    try {
        $r = q1('SELECT * FROM requests WHERE id=?', [$r['id']]); /* أحدث نسخة: لا يُحسم الطلب مرتين */
        if ($r['status'] !== 'pending') throw new HttpError('سبق اتخاذ القرار في هذا الطلب');
        $chain = json_decode($r['chain'], true); $i = (int)$r['stage']; $data = json_decode($r['data'], true) ?: [];
        $changes = [];
        if ($decision === 'edit') {
            $new = req_clean_leave(array_merge($data, array_intersect_key((array)$edits, array_flip(['kind', 'from', 'to', 'reason', 'substitute', 'subTitle', 'subNo']))), false);
            req_leave_overlap($r['ref'], $new, $r['no']);
            if (function_exists('leave_quota_check')) leave_quota_check($r['ref'], $new, $r['no']);
            $L = ['kind' => 'نوع الإجازة', 'from' => 'تاريخ البداية', 'to' => 'تاريخ النهاية', 'days' => 'عدد الأيام', 'reason' => 'سبب الإجازة', 'substitute' => 'اسم الموظف البديل', 'subTitle' => 'المسمى الوظيفي للبديل', 'subNo' => 'الرقم الوظيفي للبديل'];
            foreach ($L as $k => $lab) {
                $a = $k === 'kind' ? leave_kind_norm((string)($data[$k] ?? '')) : (string)($data[$k] ?? ($k === 'reason' ? ($data['note'] ?? '') : ''));
                $bv = (string)($new[$k] ?? '');
                if (trim($a) !== trim($bv)) $changes[] = [$lab, in_array($k, ['from', 'to'], true) ? lv_date($a) : $a, in_array($k, ['from', 'to'], true) ? lv_date($bv) : $bv];
            }
            foreach (['kind', 'from', 'to', 'days', 'reason', 'substitute', 'subTitle', 'subNo'] as $k) $data[$k] = $new[$k];
            unset($data['note']);
        }
        if ($final || $close) {
            foreach ($chain as $k => $c) if ($k >= $i && ($c['decision'] ?? '') === '') $chain[$k] = array_merge($c, ['decision' => 'skip', 'by' => '', 'at' => now_min(), 'note' => '']);
            $chain[] = ['label' => $close ? 'إغلاق إداري' : 'الاعتماد النهائي', 'kind' => $close ? 'close' : 'final', 'who' => $actorName ?: $actor, 'decision' => $close ? 'close' : 'approve', 'by' => $actor, 'at' => now_min(), 'note' => $note, 'role' => ''] + ($actorId ? ['uid' => $actorId] : []);
            $i = count($chain) - 1;
        } else $chain[$i] = array_merge($chain[$i], ['decision' => $decision, 'by' => $actor, 'at' => now_min(), 'note' => $note] + ($actorId ? ['uid' => $actorId] : []) + ($decision === 'edit' ? ['changes' => $changes] : []));
        /* اعتماد الإدارة العليا = اعتماد نهائي: سواء كان المنفِّذ منهم، أو كانت الخطوة نفسها (كالمسؤول المباشر) مُسندة لأحدهم.
           تُتخطّى بقية الخطوات (الموارد البشرية ومن بعدهم) — إلا إذا أُحيل الطلب لمعنيّين، فيكمل مساره */
        $actorFinal = $actorEmail !== '' && req_is_final($actorEmail);
        $stepFinal = req_step_is_final($chain[$i]);
        $auto = !$final && !$close && in_array($decision, ['approve', 'edit'], true) && $i < count($chain) - 1 && empty(req_referrals($r)) && ($actorFinal || $stepFinal);
        if ($auto) {
            $chain[$i]['final'] = 1;
            if ($actorFinal) $chain[$i]['who'] = $actorName ?: (req_final_name($actorEmail) ?: ($chain[$i]['who'] ?? '')); /* المنفِّذ نفسه من الإدارة العليا؛ وإلا يبقى صاحب الخطوة المُسند */
            foreach ($chain as $k => $c) if ($k > $i && ($c['decision'] ?? '') === '') $chain[$k] = array_merge($c, ['decision' => 'skip', 'by' => '', 'at' => now_min(), 'note' => '']);
        }
        $last = $auto || $i >= count($chain) - 1; $ok = $decision !== 'reject';
        if (!$close && $ok && $last && $r['type'] === 'clear' && function_exists('custody_open') && ($op = custody_open($r['ref'])))
            throw new HttpError('لا يكتمل إخلاء الطرف قبل تسليم كل العهد. غير المسلّم: ' . implode('، ', array_column($op, 'item')));
        $status = $close ? 'closed' : (!$ok ? 'rejected' : ($last ? 'approved' : 'pending')); $stage = ($ok && !$last && !$close) ? $i + 1 : $i;
        q('UPDATE requests SET chain=?, data=?, status=?, stage=?, updated_at=? WHERE id=?', [json_encode($chain, JSON_UNESCAPED_UNICODE), json_encode($data, JSON_UNESCAPED_UNICODE), $status, $stage, now(), $r['id']]);
    } finally { named_unlock('req_dec'); }
    $r = q1('SELECT * FROM requests WHERE id=?', [$r['id']]);
    if ($r['status'] === 'approved' && function_exists('req_on_approved')) req_on_approved($r, $actor);
    $lab = $chain[$i]['label'];
    audit_log($r['ref'], ['approve' => 'اعتماد ', 'reject' => 'رفض ', 'edit' => 'تعديل واعتماد ', 'final' => 'اعتماد نهائي مباشر لـ', 'close' => 'توجيه وإغلاق إداري لـ'][$decision] . REQ_TYPES[$r['type']][1], $r['no'] . ' · ' . $lab . ($changes ? ' · عُدّل: ' . implode('، ', array_column($changes, 0)) : '') . ($note ? ' · ' . $note : ''), $actor);
    if ($close) {
        req_mail_staff($r, 'أُغلق طلبك إداريًا', 'أغلقت الإدارة العليا هذا الطلب إداريًا' . (($chain[$i]['who'] ?? '') !== '' ? ' (' . $chain[$i]['who'] . ')' : '') . '، مع التوجيه التالي:', $note);
    } elseif ($r['type'] === 'leave') {
        $nextLab = $status === 'pending' ? (string)$chain[$stage]['label'] : '';
        if ($status === 'rejected') lv_mail_staff($r, 'rejected', ['label' => $lab, 'note' => $note]);
        else {
            if ($decision === 'edit') lv_mail_staff($r, 'edited', ['label' => $lab, 'note' => $note, 'changes' => $changes, 'next' => $nextLab]);
            if ($status === 'approved') lv_mail_staff($r, 'final', ['label' => $final || $auto ? (string)($chain[$i]['who'] ?? $lab) : $lab, 'note' => $decision === 'edit' ? '' : $note]);
            elseif ($decision === 'approve') lv_mail_staff($r, 'stage', ['label' => $lab, 'note' => $note, 'next' => $nextLab]);
            if ($status === 'pending') lv_mail_approvers($r, $decision === 'edit' ? ['changes' => $changes] : []);
        }
    } else {
        if ($status === 'approved') req_mail_staff($r, 'اعتُمد طلبك نهائيًا', 'اعتُمد طلبك اعتمادًا نهائيًا' . (($final || $auto) && ($chain[$i]['who'] ?? '') !== '' ? ' من ' . $chain[$i]['who'] : '') . '، ولا يلزمه أي إجراء آخر.', $note);
        elseif ($status === 'rejected') req_mail_staff($r, 'لم يُعتمد طلبك', 'لم يُعتمد طلبك. السبب: ' . $note);
        else { req_mail_staff($r, 'تقدّم طلبك خطوة', 'وافقت ' . $lab . ' على طلبك، وهو الآن عند ' . $chain[$stage]['label'] . '.'); req_mail_approvers($r, $chain[$stage]); }
    }
    try { req_watch_event(q1('SELECT * FROM requests WHERE id=?', [$r['id']]) ?: $r, 'step', ($decision === 'reject' ? 'لم يعتمده ' : ($close ? 'أغلقه إداريًا ' : 'اعتمده ')) . ($actorName ?: $actor) . (($decision === 'reject' || $close) && $note !== '' ? ' (' . ($close ? 'التوجيه' : 'السبب') . ': ' . $note . ')' : ''), $actorEmail); } catch (Throwable $e) { error_log('[bonyan-hr] watch ' . $e->getMessage()); }
    return $r;
}
function req_decide(array $b): array {
    $u = current_user(); if (!$u) throw new HttpError('auth_required', 401);
    $r = q1('SELECT * FROM requests WHERE no=?', [(string)($b['no'] ?? '')]); if (!$r) throw new HttpError('not_found', 404);
    if (($b['decision'] ?? '') === 'final') { if (!req_can_final($u, $r)) throw new HttpError('الاعتماد النهائي المباشر ليس من صلاحيتك، أو سبق حسم الطلب', 403); }
    elseif (($b['decision'] ?? '') === 'close') { if (!req_can_close($u, $r)) throw new HttpError('التوجيه والإغلاق الإداري من صلاحية الإدارة العليا، أو سبق حسم الطلب', 403); }
    elseif (!req_can_decide($u, $r)) throw new HttpError('هذه الخطوة ليست من صلاحيتك أو سبق اتخاذ القرار فيها', 403);
    $r = req_apply($r, $u['_label'] ?? ($u['name'] ?: $u['email']), (string)($b['decision'] ?? ''), (string)($b['note'] ?? ''), is_array($b['edits'] ?? null) ? $b['edits'] : null, (string)($u['name'] ?: ''), (int)$u['id'], (string)$u['email']);
    return ['ok' => true, 'request' => req_out($u, $r)];
}
function req_cancel(array $b): array {
    $u = current_user(); if (!$u) throw new HttpError('auth_required', 401);
    $r = q1('SELECT * FROM requests WHERE no=?', [(string)($b['no'] ?? '')]); if (!$r) throw new HttpError('not_found', 404);
    $own = my_staff_ref($u) === $r['ref'];
    if (!$own && !has_perm($u, 'staff.edit')) throw new HttpError('forbidden', 403);
    if (!in_array($r['status'], ['pending', 'returned'], true)) throw new HttpError('لا يمكن إلغاء طلب بعد صدور القرار فيه');
    q("UPDATE requests SET status='cancelled', updated_at=? WHERE id=?", [now(), $r['id']]);
    audit_log($r['ref'], 'إلغاء ' . REQ_TYPES[$r['type']][1], $r['no'], $u['_label']);
    if (!$own) req_mail_staff($r, 'أُلغي طلبك', 'ألغت الموارد البشرية طلبك قبل صدور القرار فيه. للاستفسار تواصل معها.');
    return ['ok' => true];
}
/* حذف طلب نهائيًا من النظام: لمدير النظام فقط، ويبقى أثره في سجل العمليات */
function req_delete(array $b): array {
    $u = current_user(); if (!$u) throw new HttpError('auth_required', 401);
    if (($u['role'] ?? '') !== 'admin') throw new HttpError('حذف الطلبات لمدير النظام فقط', 403);
    $no = (string)($b['no'] ?? '');
    named_lock('req_dec');
    try {
        $r = q1('SELECT * FROM requests WHERE no=?', [$no]); if (!$r) throw new HttpError('الطلب غير موجود أو حُذف مسبقًا', 404);
        if (preg_match('/^(.*-)(\d{4})$/', $r['no'], $m)) {
            $floor = json_decode((string)(setting('req_seq_floor') ?: ''), true); $floor = is_array($floor) ? $floor : [];
            $floor[$m[1]] = max((int)($floor[$m[1]] ?? 0), (int)$m[2]); setting_set('req_seq_floor', json_encode($floor));
        }
        q('DELETE FROM requests WHERE id=?', [$r['id']]);
        $s = staff_get($r['ref']);
        audit_log($r['ref'], 'حذف ' . REQ_TYPES[$r['type']][1] . ' نهائيًا', $r['no'] . ' · ' . ($s ? staff_name($s) . ' · ' : '') . (REQ_ST[$r['status']] ?? $r['status']) . ' · ' . req_summary($r), $u['_label']);
        return ['ok' => true, 'no' => $r['no']];
    } finally { named_unlock('req_dec'); }
}
/* متابعة بلا دخول: رقم الطلب + البريد المسجّل في ملف المنسوب */
function req_track(array $b): array {
    if (rate_hit('reqtrack:' . client_ip(), 30, 3600)) throw new HttpError('locked', 429);
    $no = strtoupper(preg_replace('/\s+/', '', (string)($b['no'] ?? ''))); $mail = strtolower(trim((string)($b['email'] ?? '')));
    $r = $no !== '' ? q1('SELECT * FROM requests WHERE no=?', [$no]) : null;
    $s = $r ? staff_get($r['ref']) : null;
    $mails = $s ? array_filter(array_map(function ($k) use ($s) { return strtolower(trim((string)($s['data'][$k] ?? ''))); }, ['officialEmail', 'personalEmail'])) : [];
    if (!$r || !$mail || !in_array($mail, $mails, true)) { usleep(500000); throw new HttpError('لم نجد طلبًا بهذا الرقم والبريد'); }
    $chain = array_map(function ($c) { return ['label' => $c['label'], 'decision' => $c['decision'], 'at' => $c['at'], 'note' => $c['decision'] === 'reject' ? $c['note'] : '']; }, json_decode($r['chain'], true) ?: []);
    return ['ok' => true, 'no' => $r['no'], 'typeName' => REQ_TYPES[$r['type']][1], 'status' => $r['status'], 'statusName' => REQ_ST[$r['status']], 'stage' => (int)$r['stage'], 'chain' => $chain, 'createdAt' => substr($r['created_at'], 0, 16)];
}
