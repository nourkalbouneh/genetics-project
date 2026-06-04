<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';
require_once 'backend/AnalysisResult.php';
require_once 'backend/GeneticAnalysis.php';

Auth::start();
Auth::requireLogin('/وراثه/login.php');

$userName   = Auth::name();
$userRole   = Auth::role();
$activePage = 'analyses';

// جلب النتيجة من قاعدة البيانات عبر ID
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}
 
$database = new Database();
$db = $database->connect();
if (!$db) { die('فشل الاتصال بقاعدة البيانات.'); }

$ar  = new AnalysisResult($db);
$row = $ar->getById($id);
if (!$row) {
    header('Location: index.php');
    exit;
}

// فحص الملكية: المستخدم العادي يرى سجلاته فقط
if (!Auth::canSeeAll()) {
    $myAccountId = Auth::id();
    // جلب account_id من جدول Users عبر user_id في النتيجة
    $stmtOwner = $db->prepare('SELECT account_id FROM Users WHERE id = ? LIMIT 1');
    $stmtOwner->execute([$row['user_id']]);
    $ownerAccountId = (int)($stmtOwner->fetchColumn() ?: 0);
    if ($ownerAccountId !== $myAccountId) {
        // غير مصرح بالوصول
        header('Location: index.php');
        exit;
    }
}

// ترجمة القيم الإنجليزية إلى العربية
function tr(string $val): string {
    $map = [
        'normal'   => 'سليم / سليمة',
        'carrier'  => 'ناقل / ناقلة',
        'affected' => 'مصاب / مصابة',
        'brown'    => 'بني',
        'hazel'    => 'بندقي',
        'green'    => 'أخضر',
        'blue'     => 'أزرق',
        'black'    => 'أسود',
        'blonde'   => 'أشقر',
        'red'      => 'أحمر',
    ];
    return $map[$val] ?? $val;
}

// استخراج نسبة الإصابة من نص "سليم %X | ناقل %Y | مصاب %Z"
function extractPct(string $text): int {
    if (preg_match('/مصاب %(\d+)/', $text, $m)) return intval($m[1]);
    return 0;
}

// استخراج نسبة الأبناء الذكور المصابين من نص X-linked
function extractSonsPct(string $text): int {
    if (preg_match('/أبناء ذكور مصاب %(\d+)/', $text, $m)) return intval($m[1]);
    return 0;
}

function extractDaughtersPct(string $text): int {
    if (preg_match('/إناث مصابة %(\d+)/', $text, $m)) return intval($m[1]);
    return 0;
}

function extractDaughtersCarrierPct(string $text): int {
    if (preg_match('/إناث ناقلة %(\d+)/', $text, $m)) return intval($m[1]);
    return 0;
}

// ===== دوال مربع باننت =====
function punnettAutosomal(string $fStatus, string $mStatus): array {
    $al = ['normal'=>['N','N'],'carrier'=>['N','n'],'affected'=>['n','n']];
    $fa = $al[$fStatus] ?? ['N','N'];
    $ma = $al[$mStatus] ?? ['N','N'];
    $cells = [];
    foreach ($ma as $m) {
        foreach ($fa as $f) {
            if ($f==='N'&&$m==='N')     { $s='normal';   $g='NN'; }
            elseif($f==='n'&&$m==='n') { $s='affected'; $g='nn'; }
            else                        { $s='carrier';  $g='Nn'; }
            $cells[] = ['g'=>$g,'s'=>$s,'t'=>'child'];
        }
    }
    return $cells;
}
function punnettXLinked(string $fStatus, string $mStatus): array {
    $fX  = ($fStatus==='affected') ? 'n' : 'N';
    $fAl = [$fX, 'Y'];
    $ma  = ($mStatus==='carrier') ? ['N','n'] : (($mStatus==='affected') ? ['n','n'] : ['N','N']);
    $cells = [];
    foreach ($ma as $m) {
        foreach ($fAl as $fa) {
            if ($fa==='Y') {
                $cells[] = ['g'=>"X<sup>{$m}</sup>Y",'s'=>($m==='n'?'affected':'normal'),'t'=>'son'];
            } else {
                $d1=$fa; $d2=$m;
                if ($d1==='n'&&$d2==='N') { [$d1,$d2]=['N','n']; }
                $dS=($d1==='N'&&$d2==='N')?'normal':(($d1==='n'&&$d2==='n')?'affected':'carrier');
                $cells[]=['g'=>"X<sup>{$d1}</sup>X<sup>{$d2}</sup>",'s'=>$dS,'t'=>'daughter'];
            }
        }
    }
    return $cells;
}
function punnettInfo(string $status): array {
    if ($status==='normal')   return ['c'=>'#2e7d32','bg'=>'#e8f5e9','br'=>'#a5d6a7','e'=>'🟢','l'=>'سليم'];
    if ($status==='carrier')  return ['c'=>'#e65100','bg'=>'#fff3e0','br'=>'#ffcc80','e'=>'🟡','l'=>'ناقل'];
    if ($status==='affected') return ['c'=>'#c62828','bg'=>'#ffebee','br'=>'#ef9a9a','e'=>'🔴','l'=>'مصاب'];
    return ['c'=>'#546e7a','bg'=>'#f5f5f5','br'=>'#cfd8dc','e'=>'⬜','l'=>'—'];
}
function punnettStats(array $cells): array {
    $cnt=['normal'=>0,'carrier'=>0,'affected'=>0];
    foreach ($cells as $c) { if (isset($cnt[$c['s']])) $cnt[$c['s']]++; }
    $t=count($cells)?:1;
    return ['normal'=>round($cnt['normal']/$t*100),'carrier'=>round($cnt['carrier']/$t*100),'affected'=>round($cnt['affected']/$t*100)];
}
function autosomalAlleles(string $s): array {
    if ($s==='carrier')  return ['N','n'];
    if ($s==='affected') return ['n','n'];
    return ['N','N'];
}
function xlFatherAlleles(string $s): array {
    $x=($s==='affected')?'X<sup>n</sup>':'X<sup>N</sup>';
    return [$x,'Y'];
}
function xlMotherAlleles(string $s): array {
    if ($s==='carrier')  return ['X<sup>N</sup>','X<sup>n</sup>'];
    if ($s==='affected') return ['X<sup>n</sup>','X<sup>n</sup>'];
    return ['X<sup>N</sup>','X<sup>N</sup>'];
}

$tha_pct = extractPct($row['thalassemia_risk'] ?? '');
$sic_pct = extractPct($row['sickle_cell_risk'] ?? '');

$cb_sons_pct         = extractSonsPct($row['color_blindness_risk'] ?? '');
$cb_daughters_pct    = extractDaughtersPct($row['color_blindness_risk'] ?? '');
$cb_daughters_car    = extractDaughtersCarrierPct($row['color_blindness_risk'] ?? '');
$cb_max_pct          = max($cb_sons_pct, $cb_daughters_pct);

$hemo_sons_pct       = extractSonsPct($row['hemophilia_risk'] ?? '');
$hemo_daughters_pct  = extractDaughtersPct($row['hemophilia_risk'] ?? '');
$hemo_daughters_car  = extractDaughtersCarrierPct($row['hemophilia_risk'] ?? '');
$hemo_max_pct        = max($hemo_sons_pct, $hemo_daughters_pct);

$blood_types = json_decode($row['predicted_blood_types'] ?? '{}', true) ?: [];
$eye_probs   = json_decode($row['eye_probabilities'] ?? '{}', true) ?: [];

// لون الشعر يُحسَب لحظياً (لا يوجد عمود في قاعدة البيانات حالياً)
$hairResult  = GeneticAnalysis::predictHairColor(
    $row['father_hair_color'] ?? 'black',
    $row['mother_hair_color'] ?? 'black'
);
$hair_probs  = $hairResult['probabilities'] ?? [];

// المراجع الطبية
$medicalRefs = GeneticAnalysis::references();

// خريطة ألوان الشعر للعرض
$hair_color_map = [
    'أسود' => '#1c1410',
    'بني'  => '#5d4037',
    'أشقر' => '#d4a574',
    'أحمر' => '#b1430f',
];

$risk = $row['genetic_risk'] ?? '';
$risk_color = '#28a745';
if (str_contains($risk, 'مرتفع'))                    $risk_color = '#dc3545';
elseif (str_contains($risk, 'متوسط'))                $risk_color = '#fd7e14';
elseif (str_contains($risk, 'منخفض إلى متوسط'))     $risk_color = '#fd7e14';

$tha_color = $tha_pct == 0 ? '#28a745' : ($tha_pct <= 25 ? '#fd7e14' : '#dc3545');
$sic_color = $sic_pct == 0 ? '#28a745' : ($sic_pct <= 25 ? '#fd7e14' : '#dc3545');
$cb_color  = $cb_max_pct  == 0 ? '#28a745' : ($cb_max_pct  <= 25 ? '#fd7e14' : '#dc3545');
$hemo_color= $hemo_max_pct== 0 ? '#28a745' : ($hemo_max_pct<= 25 ? '#fd7e14' : '#dc3545');

$bt_labels = json_encode(array_keys($blood_types),   JSON_UNESCAPED_UNICODE);
$bt_values = json_encode(array_values($blood_types));

$has_rh_warning = !empty($row['rh_incompatibility'])
    && $row['rh_incompatibility'] !== 'لا يوجد خطر — عامل Rh متوافق';

$has_consanguinity = !empty($row['consanguinity_warning']);
$is_relatives      = !empty($row['is_relatives']) && $row['is_relatives'] == 1;

// ===== مؤشر الزواج الآمن (0 → 100) =====
$safetyScore = max(0, min(100, 100
    - (int)round($tha_pct      / 100 * 30)   // ثلاسيميا  → max -30
    - (int)round($sic_pct      / 100 * 25)   // منجلي     → max -25
    - (int)round($cb_max_pct   / 100 * 15)   // عمى ألوان → max -15
    - (int)round($hemo_max_pct / 100 * 15)   // هيموفيليا → max -15
    - ($has_rh_warning ? 10 : 0)             // Rh        → -10
    - ($is_relatives   ?  5 : 0)             // قرابة     → -5
));

if      ($safetyScore >= 85) { $gaugeLabel = 'توافق ممتاز';      $gaugeColor = '#2e7d32'; $gaugeEmoji = '✅'; }
elseif  ($safetyScore >= 65) { $gaugeLabel = 'توافق جيد';        $gaugeColor = '#43a047'; $gaugeEmoji = '🟢'; }
elseif  ($safetyScore >= 45) { $gaugeLabel = 'خطر متوسط';        $gaugeColor = '#f57f17'; $gaugeEmoji = '⚠️'; }
elseif  ($safetyScore >= 25) { $gaugeLabel = 'خطر مرتفع';        $gaugeColor = '#e65100'; $gaugeEmoji = '🔶'; }
else                         { $gaugeLabel = 'خطر عالٍ جداً';    $gaugeColor = '#c62828'; $gaugeEmoji = '🔴'; }

// زاوية إبرة المقياس: يمين=100, فوق=50, يسار=0
$needleRot = round($safetyScore / 100 * 180 - 180, 1);


// ألوان العيون للعرض المرئي
$eye_color_map = [
    'بني'    => '#8B4513',
    'بندقي'  => '#D2691E',
    'أخضر'   => '#228B22',
    'أزرق'   => '#1E90FF',
];

// ===== بيانات صورة الطفل المتوقع =====
$topBT    = array_key_first($blood_types) ?? 'O';
$topBTPct = $blood_types[$topBT] ?? 0;

preg_match('/موجب Rh %(\d+)/', $row['rh_children'] ?? '', $rhM);
$likelyRh         = (int)($rhM[1] ?? 75) >= 50 ? '+' : '-';
$babyBloodDisplay = $topBT . $likelyRh;
$btFontSize       = strlen($babyBloodDisplay) > 2 ? 13 : 17;

$babyEyeHexMap = [
    'بني'   => '#6D4C41',
    'بندقي' => '#A07515',
    'أخضر'  => '#2E7D32',
    'أزرق'  => '#1565C0',
];
$babyEyeLightMap = [
    'بني'   => '#A1887F',
    'بندقي' => '#C8A94A',
    'أخضر'  => '#66BB6A',
    'أزرق'  => '#42A5F5',
];
$dominantEyeKey = $row['predicted_eye_color'] ?? 'بني';
$babyEyeHex     = $babyEyeHexMap[$dominantEyeKey]  ?? '#6D4C41';
$babyEyeLight   = $babyEyeLightMap[$dominantEyeKey] ?? '#A1887F';

$btBadgeColors  = [
    'A'=>'#1565c0','A+'=>'#1565c0','A-'=>'#1565c0',
    'B'=>'#c62828','B+'=>'#c62828','B-'=>'#c62828',
    'AB'=>'#6a1b9a','AB+'=>'#6a1b9a','AB-'=>'#6a1b9a',
    'O'=>'#2e7d32','O+'=>'#2e7d32','O-'=>'#2e7d32',
];
$btOnesieColors = ['A'=>'#1e88e5','B'=>'#e53935','AB'=>'#8e24aa','O'=>'#43a047'];
$babyBadgeColor = $btBadgeColors[$topBT]  ?? '#1565c0';
$babyOnesieClr  = $btOnesieColors[$topBT] ?? '#1e88e5';

// ===== بيانات مربع باننت =====
$pFaTha  = $row['father_thalassemia']     ?? 'normal';
$pMaTha  = $row['mother_thalassemia']     ?? 'normal';
$pFaSic  = $row['father_sickle_cell']     ?? 'normal';
$pMaSic  = $row['mother_sickle_cell']     ?? 'normal';
$pFaCb   = $row['father_color_blindness'] ?? 'normal';
$pMaCb   = $row['mother_color_blindness'] ?? 'normal';
$pFaHemo = $row['father_hemophilia']      ?? 'normal';
$pMaHemo = $row['mother_hemophilia']      ?? 'normal';

$pTha   = punnettAutosomal($pFaTha,$pMaTha);
$pSic   = punnettAutosomal($pFaSic,$pMaSic);
$pCb    = punnettXLinked($pFaCb,$pMaCb);
$pHemo  = punnettXLinked($pFaHemo,$pMaHemo);

$stTha  = punnettStats($pTha);
$stSic  = punnettStats($pSic);
$stCb   = punnettStats($pCb);
$stHemo = punnettStats($pHemo);

$statusAr = ['normal'=>'سليم','carrier'=>'ناقل','affected'=>'مصاب'];

// ===== محاكاة الأبناء الأربعة =====
$simCells = $pTha; $simName = 'الثلاسيميا'; $simStats = $stTha;
if (($stSic['affected'] ?? 0) > ($simStats['affected'] ?? 0))  { $simCells = $pSic;  $simName = 'فقر الدم المنجلي'; $simStats = $stSic; }
if (($stCb['affected']  ?? 0) > ($simStats['affected'] ?? 0))  { $simCells = $pCb;   $simName = 'عمى الألوان';      $simStats = $stCb;  }
if (($stHemo['affected']?? 0) > ($simStats['affected'] ?? 0))  { $simCells = $pHemo; $simName = 'الهيموفيليا';     $simStats = $stHemo;}
$childLabels = ['الطفل الأول','الطفل الثاني','الطفل الثالث','الطفل الرابع'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نتائج التحليل الجيني #<?= $id ?></title>
    <link rel="stylesheet" href="assets/css/design-system.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/genetics-results-redesign.css">
    <link rel="stylesheet" href="assets/css/purple-accents.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .app-main { max-width: 1700px; padding: 1rem 1.8rem; }
    </style>
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">🧬 نتائج التحليل الجيني #<?= $id ?></div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip">👤 <?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>

<!-- Hero -->
<div class="result-hero">
    <h2>نتائج التحليل الجيني</h2>
    <div class="sub">تحليل رقم #<?= $id ?> &nbsp;|&nbsp; <?= htmlspecialchars($row['created_at'] ?? '') ?></div>
    <div class="risk-badge-hero" style="border-color:<?= $risk_color ?>;background:<?= $risk_color ?>22;">
        الخطر الجيني: <?= htmlspecialchars($risk ?: 'منخفض جداً') ?>
    </div>
</div>

<main class="app-main">

    <!-- تنبيه طبي -->
    <div class="disclaimer-bar">
        ⚕️ <strong>تنبيه طبي:</strong> هذه النتائج تقديرات إحصائية وفق قواعد الوراثة المندلية، ولا تُغني عن استشارة طبيب متخصص في علم الوراثة.
    </div>

    <!-- أزرار -->
    <div class="actions-bar">
        <a href="index.php"     class="btn-action btn-blue">＋ تحليل جديد</a>
        <a href="dashboard.php" class="btn-action btn-gray">📊 لوحة التحكم</a>
        <a href="print_report.php?id=<?= $id ?>" target="_blank" class="btn-action btn-teal">📄 التقرير الطبي</a>
        <button onclick="window.print()" class="btn-action btn-gray">🖨️ طباعة</button>
        <a href="chat.php?analysis_id=<?= $id ?>" class="btn-action btn-purple">💬 محادثة طبيب</a>
        <a href="appointments.php?new=1&analysis_id=<?= $id ?>" class="btn-action btn-orange">📅 حجز استشارة</a>
        <button onclick="openShareModal()" class="btn-action btn-share">📤 مشاركة مع طبيب</button>
    </div>

    <!-- نافذة مشاركة التحليل -->
    <div id="shareModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9999;align-items:center;justify-content:center;">
        <div style="background:#fff;border-radius:20px;padding:2rem;width:100%;max-width:440px;margin:1rem;box-shadow:0 20px 60px rgba(0,0,0,.3);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.2rem;">
                <h3 style="margin:0;font-size:1.1rem;color:#1e293b;">📤 مشاركة التحليل مع طبيب</h3>
                <button onclick="closeShareModal()" style="background:none;border:none;font-size:1.3rem;cursor:pointer;color:#6b7280;">✕</button>
            </div>
            <p style="font-size:.88rem;color:#6b7280;margin-bottom:1.2rem;">اختر طبيباً لمشاركة نتائج هذا التحليل معه — سيظهر في قائمة محادثاته ويمكنه إضافة ملاحظاته الطبية.</p>
            <div class="form-group" style="margin-bottom:1rem;">
                <label style="font-size:.85rem;font-weight:600;color:#374151;display:block;margin-bottom:.4rem;">الطبيب</label>
                <select id="shareDoctor" style="width:100%;padding:.7rem 1rem;border:1.5px solid #d1d5db;border-radius:12px;font-family:inherit;font-size:.9rem;">
                    <option value="">جارٍ التحميل...</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:1.2rem;">
                <label style="font-size:.85rem;font-weight:600;color:#374151;display:block;margin-bottom:.4rem;">رسالة مرافقة (اختياري)</label>
                <textarea id="shareMsg" rows="3" style="width:100%;padding:.7rem 1rem;border:1.5px solid #d1d5db;border-radius:12px;font-family:inherit;font-size:.9rem;resize:vertical;box-sizing:border-box;" placeholder="أرجو مراجعة هذا التحليل وتقديم ملاحظاتكم..."></textarea>
            </div>
            <div id="shareError" style="display:none;background:#fee2e2;color:#7f1d1d;border-radius:10px;padding:.6rem 1rem;font-size:.85rem;margin-bottom:1rem;"></div>
            <div id="shareSuccess" style="display:none;background:#d1fae5;color:#065f46;border-radius:10px;padding:.6rem 1rem;font-size:.85rem;margin-bottom:1rem;"></div>
            <button onclick="doShare()" id="shareBtn" style="width:100%;padding:.8rem;background:#7c3aed;color:#fff;border:none;border-radius:12px;font-size:.95rem;font-weight:700;font-family:inherit;cursor:pointer;">📤 مشاركة</button>
        </div>
    </div>

    <div class="result-tabs">
        <button class="result-tab active" onclick="showResultTab('summary')">📊 الملخص العام</button>
        <button class="result-tab" onclick="showResultTab('diseases')">🧬 الأمراض الوراثية</button>
        <button class="result-tab" onclick="showResultTab('traits')">🩸 الصفات والفصائل</button>
        <button class="result-tab" onclick="showResultTab('reports')">📋 التوصيات والتقارير</button>
    </div>

    <div class="result-tab-panel active" id="tab-summary">

    <!-- ========================================================
         مؤشر الزواج الآمن
    ======================================================== -->
    <div class="gauge-card">
        <div class="gauge-card-title">🎯 مؤشر الزواج الآمن</div>
        <div class="gauge-card-subtitle">يجمع جميع المخاطر الجينية في رقم واحد من 0 إلى 100</div>

        <div class="gauge-wrap">
            <?php
            $cx = 150; $cy = 148; $Ro = 118; $Ri = 92;
            // Muted earth-tone palette — matches theme
            $segs = [
                [  0, 20, '#b8593f'],  // terracotta
                [ 20, 40, '#d49a52'],  // ochre
                [ 40, 60, '#c9ae7a'],  // gold
                [ 60, 80, '#9bac83'],  // sage
                [ 80,100, '#6b8756'],  // forest
            ];

            function gaugeXY(float $r, float $deg, float $cx=150, float $cy=148): array {
                $rad = deg2rad($deg);
                return [round($cx + $r*cos($rad),2), round($cy - $r*sin($rad),2)];
            }
            function segPath(float $Ro, float $Ri, float $a1, float $a2): string {
                [$ox1,$oy1] = gaugeXY($Ro,$a1);
                [$ox2,$oy2] = gaugeXY($Ro,$a2);
                [$ix2,$iy2] = gaugeXY($Ri,$a2);
                [$ix1,$iy1] = gaugeXY($Ri,$a1);
                return "M $ox1,$oy1 A $Ro,$Ro 0 0,1 $ox2,$oy2 L $ix2,$iy2 A $Ri,$Ri 0 0,0 $ix1,$iy1 Z";
            }
            ?>
            <svg class="gauge-svg" viewBox="0 0 300 190" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid meet">

                <defs>
                    <filter id="softShadow" x="-20%" y="-20%" width="140%" height="140%">
                        <feDropShadow dx="0" dy="2" stdDeviation="1.5" flood-opacity=".18"/>
                    </filter>
                    <radialGradient id="centerG" cx="50%" cy="50%" r="50%">
                        <stop offset="0" stop-color="#fff"/>
                        <stop offset=".6" stop-color="#fff"/>
                        <stop offset="1" stop-color="#f4ede0"/>
                    </radialGradient>
                </defs>

                <!-- Arc segments (no glow, subtle opacity dimming) -->
                <?php foreach ($segs as [$s1, $s2, $clr]):
                    $a1     = 180 - $s1/100*180;
                    $a2     = 180 - $s2/100*180;
                    $active = ($safetyScore>=$s1 && $safetyScore<$s2) || ($s2==100 && $safetyScore==100);
                    $path   = segPath($Ro, $Ri, $a1, $a2);
                ?>
                <path d="<?= $path ?>" fill="<?= $clr ?>" opacity="<?= $active ? '1' : '0.28' ?>"/>
                <?php endforeach; ?>

                <!-- Thin dividers between segments -->
                <?php foreach ([20,40,60,80] as $tick):
                    $a = 180 - $tick/100*180;
                    [$x1,$y1] = gaugeXY($Ri, $a);
                    [$x2,$y2] = gaugeXY($Ro, $a);
                ?>
                <line x1="<?=$x1?>" y1="<?=$y1?>" x2="<?=$x2?>" y2="<?=$y2?>"
                      stroke="rgba(255,255,255,.85)" stroke-width="1.5" stroke-linecap="round"/>
                <?php endforeach; ?>

                <!-- Tick numbers — evenly aligned just outside arc -->
                <?php foreach ([0,25,50,75,100] as $t):
                    $a = 180 - $t/100*180;
                    [$lx,$ly] = gaugeXY($Ro+14, $a);
                ?>
                <text x="<?=$lx?>" y="<?=$ly+3?>" text-anchor="middle"
                      font-size="9" fill="#a39d93"
                      font-family="Cairo,sans-serif" font-weight="600"><?= $t ?></text>
                <?php endforeach; ?>

                <!-- Elegant thin needle -->
                <g id="gaugeNeedle"
                   style="transform-origin:<?=$cx?>px <?=$cy?>px;
                          transform:rotate(-180deg);
                          transition:transform 1.6s cubic-bezier(.22,.61,.36,1);"
                   filter="url(#softShadow)">
                    <!-- Slim tapered needle -->
                    <polygon points="<?=$cx+$Ri-6?>,<?=$cy-2?>
                                     <?=$cx+$Ri-6?>,<?=$cy+2?>
                                     <?=$cx-8?>,<?=$cy?>"
                             fill="<?=$gaugeColor?>"/>
                </g>

                <!-- Clean center hub -->
                <circle cx="<?=$cx?>" cy="<?=$cy?>" r="10" fill="url(#centerG)" stroke="<?=$gaugeColor?>" stroke-width="2"/>
                <circle cx="<?=$cx?>" cy="<?=$cy?>" r="3.5" fill="<?=$gaugeColor?>"/>

                <!-- Labels: خطر (left) / ممتاز (right) — balanced positioning -->
                <text x="18" y="178" font-size="13" fill="#b8593f"
                      font-family="Cairo,sans-serif" font-weight="800">خطر</text>
                <text x="278" y="178" font-size="13" fill="#4a7a36" text-anchor="end"
                      font-family="Cairo,sans-serif" font-weight="800">ممتاز</text>
            </svg>
        </div>

        <!-- درجة المؤشر -->
        <div class="gauge-score-badge">
            <div class="gauge-score-num"><?= $safetyScore ?></div>
            <div class="gauge-score-slash">من 100</div>
            <div class="gauge-score-label"><?= $gaugeEmoji ?> <?= htmlspecialchars($gaugeLabel) ?></div>
        </div>

        <!-- شريط تفاصيل عوامل الخطر -->
        <div class="gauge-breakdown">
            <?php
            $factors = [
                ['ثلاسيميا',    $tha_pct,      '#7b1fa2'],
                ['منجلي',       $sic_pct,      '#1565c0'],
                ['عمى ألوان',   $cb_max_pct,   '#00838f'],
                ['هيموفيليا',   $hemo_max_pct, '#2e7d32'],
                ['Rh',          $has_rh_warning ? 100 : 0, '#c62828'],
                ['قرابة',       $is_relatives   ? 100 : 0, '#e65100'],
            ];
            foreach ($factors as [$lbl, $pct, $clr]):
                $barColor = $pct == 0 ? '#43a047' : ($pct <= 25 ? '#fb8c00' : '#ef5350');
                $fillW    = $pct; // percentage width for horizontal bar
            ?>
            <div class="gb-item">
                <div class="gb-lbl"><?= $lbl ?></div>
                <div class="gb-pct" style="color:<?= $barColor ?>"><?= $pct ?>%</div>
                <div class="gb-track">
                    <div class="gb-fill" style="width:<?= $fillW ?>%;background:<?= $barColor ?>;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ========================================================
         صورة الطفل المتوقع
    ======================================================== -->
    <div class="baby-card">
        <div class="baby-card-title">👶 صورة طفلك المتوقع</div>
        <div class="baby-card-subtitle">صورة تلقائية مبنية على نتائج التحليل الجيني — لون العيون وفصيلة الدم الأكثر احتمالاً</div>

        <div class="baby-layout">

            <!-- SVG وجه الطفل -->
            <div class="baby-main-wrap">
                <svg class="baby-svg" viewBox="0 0 220 270" xmlns="http://www.w3.org/2000/svg">

                    <!-- ===== الجسم والذراعان (خلف الرأس) ===== -->
                    <ellipse cx="36"  cy="213" rx="20" ry="32" fill="<?=$babyOnesieClr?>"/>
                    <ellipse cx="184" cy="213" rx="20" ry="32" fill="<?=$babyOnesieClr?>"/>
                    <circle  cx="36"  cy="238" r="14" fill="#FFE0B2"/>
                    <circle  cx="184" cy="238" r="14" fill="#FFE0B2"/>
                    <!-- أصابع -->
                    <circle cx="27"  cy="249" r="6.5" fill="#FFE0B2"/>
                    <circle cx="36"  cy="252" r="6.5" fill="#FFE0B2"/>
                    <circle cx="45"  cy="249" r="6.5" fill="#FFE0B2"/>
                    <circle cx="175" cy="249" r="6.5" fill="#FFE0B2"/>
                    <circle cx="184" cy="252" r="6.5" fill="#FFE0B2"/>
                    <circle cx="193" cy="249" r="6.5" fill="#FFE0B2"/>

                    <!-- البدلة -->
                    <rect x="57" y="183" width="106" height="82" rx="22" fill="<?=$babyOnesieClr?>"/>
                    <!-- الرقبة -->
                    <rect x="96" y="160" width="28" height="30" rx="10" fill="#FFE0B2"/>

                    <!-- ===== الشعر (خلف الرأس) ===== -->
                    <ellipse cx="110" cy="58" rx="67" ry="44" fill="#8d6e63"/>

                    <!-- ===== الرأس ===== -->
                    <circle cx="110" cy="97" r="63" fill="#FFE0B2"/>

                    <!-- الأذنان -->
                    <ellipse cx="45"  cy="97" rx="13" ry="17" fill="#FFE0B2"/>
                    <ellipse cx="45"  cy="97" rx="8"  ry="11" fill="#FFCCBC"/>
                    <ellipse cx="175" cy="97" rx="13" ry="17" fill="#FFE0B2"/>
                    <ellipse cx="175" cy="97" rx="8"  ry="11" fill="#FFCCBC"/>

                    <!-- الشعر الأمامي -->
                    <path d="M51 71 Q68 27 110 21 Q152 27 169 71" fill="#8d6e63"/>
                    <path d="M110 21 Q118 3 124 16" stroke="#8d6e63" stroke-width="5.5" fill="none" stroke-linecap="round"/>
                    <path d="M97  24 Q89  5  83 18" stroke="#8d6e63" stroke-width="5"   fill="none" stroke-linecap="round"/>
                    <path d="M124 22 Q130 8 135 20" stroke="#8d6e63" stroke-width="4"   fill="none" stroke-linecap="round"/>

                    <!-- خدود وردية -->
                    <ellipse cx="68"  cy="112" rx="19" ry="13" fill="#FFB3BA" opacity="0.42"/>
                    <ellipse cx="152" cy="112" rx="19" ry="13" fill="#FFB3BA" opacity="0.42"/>

                    <!-- ===== العين اليمنى ===== -->
                    <circle cx="83" cy="90" r="14" fill="white"/>
                    <circle cx="84" cy="91" r="9"  fill="<?=$babyEyeHex?>"/>
                    <!-- حلقة قزحية فاتحة -->
                    <circle cx="84" cy="91" r="9"  fill="none" stroke="<?=$babyEyeLight?>" stroke-width="2.5" opacity="0.5"/>
                    <circle cx="84" cy="91" r="5.5" fill="#111"/>
                    <!-- بريق -->
                    <circle cx="88" cy="87" r="2.8" fill="white"/>
                    <circle cx="84" cy="91" r="1.5" fill="white" opacity="0.45"/>
                    <!-- جفن -->
                    <path d="M70 85 Q83 78 96 85" stroke="#795548" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                    <!-- رمش سفلي خفيف -->
                    <path d="M72 96 Q83 102 94 96" stroke="<?=$babyEyeHex?>" stroke-width="1.2" fill="none" opacity="0.3"/>

                    <!-- ===== العين اليسرى ===== -->
                    <circle cx="137" cy="90" r="14" fill="white"/>
                    <circle cx="136" cy="91" r="9"  fill="<?=$babyEyeHex?>"/>
                    <circle cx="136" cy="91" r="9"  fill="none" stroke="<?=$babyEyeLight?>" stroke-width="2.5" opacity="0.5"/>
                    <circle cx="136" cy="91" r="5.5" fill="#111"/>
                    <circle cx="140" cy="87" r="2.8" fill="white"/>
                    <circle cx="136" cy="91" r="1.5" fill="white" opacity="0.45"/>
                    <path d="M124 85 Q137 78 150 85" stroke="#795548" stroke-width="2.5" fill="none" stroke-linecap="round"/>
                    <path d="M126 96 Q137 102 148 96" stroke="<?=$babyEyeHex?>" stroke-width="1.2" fill="none" opacity="0.3"/>

                    <!-- الحواجب -->
                    <path d="M73 74 Q83 68 93 74" stroke="#6d4c41" stroke-width="3"   fill="none" stroke-linecap="round"/>
                    <path d="M127 74 Q137 68 147 74" stroke="#6d4c41" stroke-width="3" fill="none" stroke-linecap="round"/>

                    <!-- الأنف -->
                    <circle cx="104" cy="107" r="3" fill="#e8967a" opacity="0.6"/>
                    <circle cx="116" cy="107" r="3" fill="#e8967a" opacity="0.6"/>
                    <path d="M110 94 Q107 100 104 107" stroke="#d4845a" stroke-width="1" fill="none" opacity="0.25"/>
                    <path d="M110 94 Q113 100 116 107" stroke="#d4845a" stroke-width="1" fill="none" opacity="0.25"/>

                    <!-- الفم (ابتسامة) -->
                    <path d="M93 120 Q110 134 127 120" stroke="#e07070" stroke-width="3" fill="none" stroke-linecap="round"/>
                    <path d="M99 121 Q110 129 121 121" stroke="white" stroke-width="1.5" fill="none" opacity="0.35"/>

                    <!-- ===== تفاصيل البدلة ===== -->
                    <!-- طوق -->
                    <path d="M83 188 Q110 200 137 188" stroke="white" stroke-width="2" fill="none" opacity="0.3"/>
                    <!-- نجوم زينة -->
                    <circle cx="72"  cy="203" r="4.5" fill="white" opacity="0.2"/>
                    <circle cx="148" cy="203" r="4.5" fill="white" opacity="0.2"/>
                    <circle cx="70"  cy="228" r="3"   fill="white" opacity="0.15"/>
                    <circle cx="150" cy="228" r="3"   fill="white" opacity="0.15"/>

                    <!-- ===== شارة فصيلة الدم ===== -->
                    <circle cx="110" cy="218" r="27" fill="white" opacity="0.93"/>
                    <circle cx="110" cy="218" r="27" fill="none" stroke="<?=$babyBadgeColor?>" stroke-width="3.5"/>
                    <text x="110" y="225"
                          text-anchor="middle"
                          font-size="<?=$btFontSize?>"
                          font-weight="900"
                          fill="<?=$babyBadgeColor?>"
                          font-family="Arial,sans-serif"><?= htmlspecialchars($babyBloodDisplay) ?></text>

                </svg>
                <span class="baby-top-label">✨ الاحتمال الأعلى</span>
            </div>

            <!-- لوحة المعلومات الجانبية -->
            <div class="baby-info-panel">

                <div class="baby-info-box">
                    <div class="baby-info-lbl">🎨 لون العيون المتوقع</div>
                    <div class="baby-info-val">
                        <div class="eye-swatch" style="background:<?=$babyEyeHex?>;
                             box-shadow:0 0 8px <?=$babyEyeHex?>55;"></div>
                        <strong style="font-size:1.05rem;color:#0d2137;"><?= htmlspecialchars($dominantEyeKey) ?></strong>
                        <?php if (!empty($eye_probs)): $topEyePct = max($eye_probs); ?>
                        <span style="font-size:.78rem;color:#8aadcc;">(<?= $topEyePct ?>%)</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="baby-info-box">
                    <div class="baby-info-lbl">🩸 فصيلة الدم الأرجح</div>
                    <div class="baby-info-val">
                        <div class="bt-circle" style="background:<?=$babyBadgeColor?>;"><?= htmlspecialchars($topBT) ?></div>
                        <strong style="font-size:1.05rem;color:#0d2137;"><?= htmlspecialchars($babyBloodDisplay) ?></strong>
                        <span style="font-size:.78rem;color:#8aadcc;">(<?= $topBTPct ?>%)</span>
                    </div>
                </div>

                <div class="baby-info-box">
                    <div class="baby-info-lbl">ℹ️ ملاحظة</div>
                    <div style="font-size:.78rem;color:#7a9ab8;line-height:1.6;">
                        الصورة تمثيلية تعليمية<br>
                        بناءً على قواعد الوراثة المندلية
                    </div>
                </div>
            </div>
        </div>

        <!-- احتمالات لون العيون وفصائل الدم -->
        <div class="baby-probs">

            <?php if (count($eye_probs) > 1): ?>
            <div class="prob-group">
                <div class="prob-group-title">🎨 احتمالات لون العيون</div>
                <div class="prob-items">
                    <?php foreach ($eye_probs as $eName => $ePct):
                        $eDot = $babyEyeHexMap[$eName] ?? '#888';
                    ?>
                    <div class="prob-item">
                        <div class="prob-eye-dot" style="background:<?=$eDot?>;
                             box-shadow:0 2px 8px <?=$eDot?>44;"></div>
                        <div class="prob-pct" style="color:<?=$eDot?>"><?=$ePct?>%</div>
                        <div class="prob-lbl"><?=$eName?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (count($blood_types) > 1): ?>
            <div class="prob-group">
                <div class="prob-group-title">🩸 احتمالات فصيلة الدم</div>
                <div class="prob-items">
                    <?php foreach ($blood_types as $bt => $pct):
                        $bC = $btBadgeColors[$bt] ?? '#888';
                    ?>
                    <div class="prob-item">
                        <div class="prob-bt-badge" style="border-color:<?=$bC?>;color:<?=$bC?>;"><?=$bt . $likelyRh?></div>
                        <div class="prob-pct" style="color:<?=$bC?>"><?=$pct?>%</div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- ========================================================
         تحذير عدم توافق Rh (يظهر فقط عند وجود خطر)
    ======================================================== -->
    <?php if ($has_rh_warning): ?>
    <div class="rh-alert">
        <h3>🚨 تحذير طبي: عدم توافق عامل Rh</h3>
        <p style="margin:0 0 0.5rem;line-height:1.7;"><?= htmlspecialchars($row['rh_incompatibility']) ?></p>
        <div class="anti-d-box">
            <strong>الإجراء الطبي الضروري:</strong> حقنة Anti-D (Rhogam) للأم بعد كل ولادة أو إجهاض أو إجراء طبي قد يُمزج فيه دم الجنين بدم الأم — لمنع تكوّن الأجسام المضادة التي تُهدد حياة الأجنة القادمة.
        </div>
        <?php if (!empty($row['rh_children'])): ?>
        <div class="rh-children-info" style="margin-top:0.8rem;">
            📊 <strong>توقعات عامل Rh للأبناء:</strong> <?= htmlspecialchars($row['rh_children']) ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ========================================================
         تحذير قرابة الزوجين
    ======================================================== -->
    <?php if ($has_consanguinity): ?>
    <div class="consanguinity-alert">
        <h3>👨‍👩‍👧 تنبيه: قرابة الزوجين</h3>
        <p style="margin:0;line-height:1.7;"><?= htmlspecialchars($row['consanguinity_warning']) ?></p>
    </div>
    <?php endif; ?>

    </div><!-- /tab-summary -->

    <div class="result-tab-panel" id="tab-diseases">

    <!-- ========================================================
         جدول الأمراض المبسّط — إشارات مرور
    ======================================================== -->
    <?php
    // تحضير بيانات مبسّطة لكل مرض
    $diseases = [
        [
            'name' => 'الثلاسيميا',
            'icon' => '🩸',
            'pct'  => $tha_pct,
            'desc' => $tha_pct == 0 ? 'لا يوجد خطر على الأبناء' : ($tha_pct <= 25 ? 'احتمال بسيط — يُنصح بفحص' : 'خطر مرتفع — استشارة طبية ضرورية'),
        ],
        [
            'name' => 'فقر الدم المنجلي',
            'icon' => '🔴',
            'pct'  => $sic_pct,
            'desc' => $sic_pct == 0 ? 'لا يوجد خطر على الأبناء' : ($sic_pct <= 25 ? 'احتمال بسيط — يُنصح بفحص' : 'خطر مرتفع — استشارة طبية ضرورية'),
        ],
        [
            'name' => 'عمى الألوان',
            'icon' => '👁️',
            'pct'  => $cb_max_pct,
            'desc' => $cb_max_pct == 0 ? 'لا يوجد خطر' : ($cb_sons_pct > 0 ? "احتمال إصابة {$cb_sons_pct}% من الذكور" : 'لا يوجد خطر على الذكور'),
        ],
        [
            'name' => 'الهيموفيليا',
            'icon' => '💉',
            'pct'  => $hemo_max_pct,
            'desc' => $hemo_max_pct == 0 ? 'لا يوجد خطر' : ($hemo_sons_pct > 0 ? "احتمال إصابة {$hemo_sons_pct}% من الذكور" : 'لا يوجد خطر على الذكور'),
        ],
        [
            'name' => 'عامل Rh',
            'icon' => '🧪',
            'pct'  => $has_rh_warning ? 100 : 0,
            'desc' => $has_rh_warning ? 'عدم توافق — يحتاج متابعة طبية وحقنة Anti-D' : 'متوافق — لا يوجد خطر',
        ],
    ];
    ?>

    <div class="diseases-simple">
        <div class="ds-header">
            <h3 style="margin:0;font-size:1.2rem;color:#0f172a;">فحص الأمراض الوراثية</h3>
            <p style="margin:.25rem 0 0;font-size:.95rem;color:#64748b;">نتائج فحص 5 أمراض وراثية بناءً على جينات الوالدين</p>
        </div>

        <?php foreach ($diseases as $d):
            $pct = $d['pct'];
            if ($pct == 0) { $light = '🟢'; $lightColor = '#16a34a'; $lightBg = '#f0fdf4'; $lightBorder = '#bbf7d0'; $status = 'آمن'; }
            elseif ($pct <= 25) { $light = '🟡'; $lightColor = '#d97706'; $lightBg = '#fffbeb'; $lightBorder = '#fde68a'; $status = 'احتمال'; }
            else { $light = '🔴'; $lightColor = '#dc2626'; $lightBg = '#fef2f2'; $lightBorder = '#fecaca'; $status = 'خطر'; }
        ?>
        <div class="ds-row" style="border-right:3px solid <?= $lightColor ?>;">
            <div class="ds-light"><?= $light ?></div>
            <div class="ds-info">
                <div class="ds-name-row">
                    <span class="ds-name"><?= $d['icon'] ?> <?= $d['name'] ?></span>
                    <span class="ds-status" style="color:<?= $lightColor ?>;background:<?= $lightBg ?>;border-color:<?= $lightBorder ?>;">
                        <?= $status ?><?php if ($pct > 0 && $pct < 100): ?> · <span class="ds-pct"><?= $pct ?>%</span><?php endif; ?>
                    </span>
                </div>
                <div class="ds-desc"><?= $d['desc'] ?></div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if ($has_consanguinity): ?>
        <div class="ds-row" style="border-right:3px solid #d97706;">
            <div class="ds-light">⚠️</div>
            <div class="ds-info">
                <div class="ds-name-row">
                    <span class="ds-name">👨‍👩‍👧 قرابة الزوجين</span>
                    <span class="ds-status" style="color:#d97706;background:#fffbeb;border-color:#fde68a;">تنبيه</span>
                </div>
                <div class="ds-desc">الزوجان أقارب — يزيد احتمال الأمراض الوراثية المتنحية</div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- التوافق الجيني العام — موضوع بشكل منفصل ونظيف -->
    <div class="compatibility-hero">
        <div class="compatibility-label">التوافق الجيني</div>
        <div class="compatibility-value">💑</div>
        <div class="compatibility-status"><?= htmlspecialchars($row['compatibility'] ?? 'متوافق') ?></div>
    </div>

    <!-- ========================================================
         مربع باننت التفاعلي
    ======================================================== -->
    <div class="punnett-card">
        <div class="punnett-header">
          
        </div>
        <div class="punnett-tabs">
            <button class="ptab active" onclick="showPunnett('tha',this)">🩸 ثلاسيميا</button>
            <button class="ptab" onclick="showPunnett('sic',this)">🩺 منجلي</button>
            <button class="ptab" onclick="showPunnett('cb',this)">👁️ عمى ألوان</button>
            <button class="ptab" onclick="showPunnett('hemo',this)">💉 هيموفيليا</button>
        </div>

        <?php
        // ثلاسيميا
        $faThaH = autosomalAlleles($pFaTha);
        $maThaH = autosomalAlleles($pMaTha);
        ?>
        <div class="ptab-content active" id="ptab-tha">
            <div style="background: linear-gradient(135deg, rgba(102, 126, 234, 0.08) 0%, rgba(118, 75, 162, 0.08) 100%); border-radius: 14px; padding: 2rem; margin-bottom: 2rem;">
                <div style="font-size: 1.2rem; font-weight: 700; color: #2d3748; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.8rem;">
                    <span>👨👩</span> بيانات الوالدين
                </div>
                <div class="parents-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.5rem;">
                    <div style="background: white; border-left: 4px solid #667eea; padding: 1.5rem; border-radius: 10px;">
                        <div style="font-size: 2rem; margin-bottom: 0.8rem;">👨</div>
                        <div style="font-size: 0.85rem; color: #718096; font-weight: 600; text-transform: uppercase; margin-bottom: 0.5rem;">الأب</div>
                        <div style="font-size: 1.2rem; font-family: 'Courier New', monospace; font-weight: 800; color: #2d3748; margin-bottom: 0.5rem;"><?= implode(' / ', $faThaH) ?></div>
                        <div style="display: inline-block; padding: 0.4rem 0.8rem; border-radius: 6px; background: #667eea15; color: #667eea; font-size: 0.8rem; font-weight: 600; border: 1px solid #667eea;"><?= $statusAr[$pFaTha] ?? $pFaTha ?></div>
                    </div>
                    <div style="background: white; border-left: 4px solid #764ba2; padding: 1.5rem; border-radius: 10px;">
                        <div style="font-size: 2rem; margin-bottom: 0.8rem;">👩</div>
                        <div style="font-size: 0.85rem; color: #718096; font-weight: 600; text-transform: uppercase; margin-bottom: 0.5rem;">الأم</div>
                        <div style="font-size: 1.2rem; font-family: 'Courier New', monospace; font-weight: 800; color: #2d3748; margin-bottom: 0.5rem;"><?= implode(' / ', $maThaH) ?></div>
                        <div style="display: inline-block; padding: 0.4rem 0.8rem; border-radius: 6px; background: #764ba215; color: #764ba2; font-size: 0.8rem; font-weight: 600; border: 1px solid #764ba2;"><?= $statusAr[$pMaTha] ?? $pMaTha ?></div>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: center; margin: 2.5rem 0; perspective: 1000px;">
                <div style="display: inline-grid; grid-template-columns: 70px repeat(2, 110px); grid-template-rows: 70px repeat(2, 110px); gap: 0; box-shadow: 0 8px 30px rgba(0,0,0,0.12); border-radius: 12px; overflow: hidden; background: #f8f9fa;">
                    <!-- Header Row -->
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.4rem; border: 1px solid #667eea;">🧬</div>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.3rem; font-family: Arial, sans-serif; border: 1px solid #667eea; padding: 0.5rem;"><?= htmlspecialchars($faThaH[0]) ?></div>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.3rem; font-family: Arial, sans-serif; border: 1px solid #667eea; padding: 0.5rem;"><?= htmlspecialchars($faThaH[1]) ?></div>

                    <?php for($r=0;$r<2;$r++): ?>
                    <!-- Header Column -->
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.3rem; font-family: Arial, sans-serif; border: 1px solid #667eea; padding: 0.5rem;"><?= htmlspecialchars($maThaH[$r]) ?></div>
                    <?php for($c=0;$c<2;$c++):
                        $cell=$pTha[$r*2+$c]; $inf=punnettInfo($cell['s']);
                        $cellClass = ($inf['c'] === '#2e7d32') ? 'healthy' : (($inf['c'] === '#e65100') ? 'carrier' : 'affected');
                    ?>
                    <div style="background: <?=$inf['bg']?>; border: 1px solid #e2e8f0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; padding: 1rem; transition: all 0.3s ease; cursor: pointer;" class="punnett-cell-prof" onmouseover="this.style.transform='scale(1.08)'; this.style.boxShadow='0 8px 20px rgba(102, 126, 234, 0.25)';" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">
                        <div style="font-family: Arial, sans-serif; font-size: 1.1rem; font-weight: 800; color: #1a202c;"><?= htmlspecialchars($cell['g']) ?></div>
                        <div style="font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: <?=$inf['c']?>"><?=$inf['l']?></div>
                    </div>
                    <?php endfor; endfor; ?>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 1.5rem; margin-top: 2.5rem;">
                <div style="background: white; border-radius: 12px; padding: 1.5rem; text-align: center; border: 2px solid #4caf50; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #4caf50 0%, #45a049 100%);"></div>
                    <div style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem; line-height: 1; color: #2e7d32;"><?=$stTha['normal']?>%</div>
                    <div style="font-size: 0.9rem; font-weight: 600; color: #718096; text-transform: uppercase; letter-spacing: 0.5px;">🟢 سليم</div>
                </div>
                <div style="background: white; border-radius: 12px; padding: 1.5rem; text-align: center; border: 2px solid #ffc107; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #ffc107 0%, #ffb300 100%);"></div>
                    <div style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem; line-height: 1; color: #d97706;"><?=$stTha['carrier']?>%</div>
                    <div style="font-size: 0.9rem; font-weight: 600; color: #718096; text-transform: uppercase; letter-spacing: 0.5px;">🟡 ناقل</div>
                </div>
                <div style="background: white; border-radius: 12px; padding: 1.5rem; text-align: center; border: 2px solid #dc3545; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #dc3545 0%, #c82333 100%);"></div>
                    <div style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem; line-height: 1; color: #dc2626;"><?=$stTha['affected']?>%</div>
                    <div style="font-size: 0.9rem; font-weight: 600; color: #718096; text-transform: uppercase; letter-spacing: 0.5px;">🔴 مصاب</div>
                </div>
            </div>
        </div>

        <?php
        // منجلي
        $faSicH = autosomalAlleles($pFaSic);
        $maSicH = autosomalAlleles($pMaSic);
        ?>
        <div class="ptab-content" id="ptab-sic">
            <div style="background: linear-gradient(135deg, rgba(102, 126, 234, 0.08) 0%, rgba(118, 75, 162, 0.08) 100%); border-radius: 14px; padding: 2rem; margin-bottom: 2rem;">
                <div style="font-size: 1.2rem; font-weight: 700; color: #2d3748; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.8rem;">
                    <span>👨👩</span> بيانات الوالدين
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.5rem;">
                    <div style="background: white; border-left: 4px solid #667eea; padding: 1.5rem; border-radius: 10px;">
                        <div style="font-size: 2rem; margin-bottom: 0.8rem;">👨</div>
                        <div style="font-size: 0.85rem; color: #718096; font-weight: 600; text-transform: uppercase; margin-bottom: 0.5rem;">الأب</div>
                        <div style="font-size: 1.2rem; font-family: 'Courier New', monospace; font-weight: 800; color: #2d3748; margin-bottom: 0.5rem;"><?= implode(' / ', $faSicH) ?></div>
                        <div style="display: inline-block; padding: 0.4rem 0.8rem; border-radius: 6px; background: #667eea15; color: #667eea; font-size: 0.8rem; font-weight: 600; border: 1px solid #667eea;"><?= $statusAr[$pFaSic] ?? $pFaSic ?></div>
                    </div>
                    <div style="background: white; border-left: 4px solid #764ba2; padding: 1.5rem; border-radius: 10px;">
                        <div style="font-size: 2rem; margin-bottom: 0.8rem;">👩</div>
                        <div style="font-size: 0.85rem; color: #718096; font-weight: 600; text-transform: uppercase; margin-bottom: 0.5rem;">الأم</div>
                        <div style="font-size: 1.2rem; font-family: 'Courier New', monospace; font-weight: 800; color: #2d3748; margin-bottom: 0.5rem;"><?= implode(' / ', $maSicH) ?></div>
                        <div style="display: inline-block; padding: 0.4rem 0.8rem; border-radius: 6px; background: #764ba215; color: #764ba2; font-size: 0.8rem; font-weight: 600; border: 1px solid #764ba2;"><?= $statusAr[$pMaSic] ?? $pMaSic ?></div>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: center; margin: 2.5rem 0; perspective: 1000px;">
                <div style="display: inline-grid; grid-template-columns: 70px repeat(2, 110px); grid-template-rows: 70px repeat(2, 110px); gap: 0; box-shadow: 0 8px 30px rgba(0,0,0,0.12); border-radius: 12px; overflow: hidden; background: #f8f9fa;">
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.4rem; border: 1px solid #667eea;">🧬</div>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.3rem; font-family: Arial, sans-serif; border: 1px solid #667eea; padding: 0.5rem;"><?= htmlspecialchars($faSicH[0]) ?></div>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.3rem; font-family: Arial, sans-serif; border: 1px solid #667eea; padding: 0.5rem;"><?= htmlspecialchars($faSicH[1]) ?></div>

                    <?php for($r=0;$r<2;$r++): ?>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.3rem; font-family: Arial, sans-serif; border: 1px solid #667eea; padding: 0.5rem;"><?= htmlspecialchars($maSicH[$r]) ?></div>
                    <?php for($c=0;$c<2;$c++):
                        $cell=$pSic[$r*2+$c]; $inf=punnettInfo($cell['s']); ?>
                    <div style="background: <?=$inf['bg']?>; border: 1px solid #e2e8f0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; padding: 1rem; transition: all 0.3s ease; cursor: pointer;" onmouseover="this.style.transform='scale(1.08)'; this.style.boxShadow='0 8px 20px rgba(102, 126, 234, 0.25)';" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">
                        <div style="font-family: Arial, sans-serif; font-size: 1.1rem; font-weight: 800; color: #1a202c;"><?= htmlspecialchars($cell['g']) ?></div>
                        <div style="font-size: 0.8rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: <?=$inf['c']?>"><?=$inf['l']?></div>
                    </div>
                    <?php endfor; endfor; ?>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 1.5rem; margin-top: 2.5rem;">
                <div style="background: white; border-radius: 12px; padding: 1.5rem; text-align: center; border: 2px solid #4caf50; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #4caf50 0%, #45a049 100%);"></div>
                    <div style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem; line-height: 1; color: #2e7d32;"><?=$stSic['normal']?>%</div>
                    <div style="font-size: 0.9rem; font-weight: 600; color: #718096; text-transform: uppercase; letter-spacing: 0.5px;">🟢 سليم</div>
                </div>
                <div style="background: white; border-radius: 12px; padding: 1.5rem; text-align: center; border: 2px solid #ffc107; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #ffc107 0%, #ffb300 100%);"></div>
                    <div style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem; line-height: 1; color: #d97706;"><?=$stSic['carrier']?>%</div>
                    <div style="font-size: 0.9rem; font-weight: 600; color: #718096; text-transform: uppercase; letter-spacing: 0.5px;">🟡 ناقل</div>
                </div>
                <div style="background: white; border-radius: 12px; padding: 1.5rem; text-align: center; border: 2px solid #dc3545; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #dc3545 0%, #c82333 100%);"></div>
                    <div style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem; line-height: 1; color: #dc2626;"><?=$stSic['affected']?>%</div>
                    <div style="font-size: 0.9rem; font-weight: 600; color: #718096; text-transform: uppercase; letter-spacing: 0.5px;">🔴 مصاب</div>
                </div>
            </div>
        </div>

        <?php
        // عمى الألوان (X-linked)
        $faCbH = xlFatherAlleles($pFaCb);
        $maCbH = xlMotherAlleles($pMaCb);
        ?>
        <div class="ptab-content" id="ptab-cb">
            <div style="background: linear-gradient(135deg, rgba(102, 126, 234, 0.08) 0%, rgba(118, 75, 162, 0.08) 100%); border-radius: 14px; padding: 2rem; margin-bottom: 2rem;">
                <div style="font-size: 1.2rem; font-weight: 700; color: #2d3748; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.8rem;">
                    <span>👨👩</span> بيانات الوالدين
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.5rem;">
                    <div style="background: white; border-left: 4px solid #667eea; padding: 1.5rem; border-radius: 10px;">
                        <div style="font-size: 2rem; margin-bottom: 0.8rem;">👨</div>
                        <div style="font-size: 0.85rem; color: #718096; font-weight: 600; text-transform: uppercase; margin-bottom: 0.5rem;">الأب</div>
                        <div style="font-size: 1rem; font-family: 'Courier New', monospace; font-weight: 800; color: #2d3748; margin-bottom: 0.5rem;"><?= implode(' / ', $faCbH) ?></div>
                        <div style="display: inline-block; padding: 0.4rem 0.8rem; border-radius: 6px; background: #667eea15; color: #667eea; font-size: 0.8rem; font-weight: 600; border: 1px solid #667eea;"><?= $statusAr[$pFaCb] ?? $pFaCb ?></div>
                    </div>
                    <div style="background: white; border-left: 4px solid #764ba2; padding: 1.5rem; border-radius: 10px;">
                        <div style="font-size: 2rem; margin-bottom: 0.8rem;">👩</div>
                        <div style="font-size: 0.85rem; color: #718096; font-weight: 600; text-transform: uppercase; margin-bottom: 0.5rem;">الأم</div>
                        <div style="font-size: 1rem; font-family: 'Courier New', monospace; font-weight: 800; color: #2d3748; margin-bottom: 0.5rem;"><?= implode(' / ', $maCbH) ?></div>
                        <div style="display: inline-block; padding: 0.4rem 0.8rem; border-radius: 6px; background: #764ba215; color: #764ba2; font-size: 0.8rem; font-weight: 600; border: 1px solid #764ba2;"><?= $statusAr[$pMaCb] ?? $pMaCb ?></div>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: center; margin: 2.5rem 0; perspective: 1000px;">
                <div style="display: inline-grid; grid-template-columns: 70px repeat(2, 110px); grid-template-rows: 70px repeat(2, 110px); gap: 0; box-shadow: 0 8px 30px rgba(0,0,0,0.12); border-radius: 12px; overflow: hidden; background: #f8f9fa;">
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.4rem; border: 1px solid #667eea;">🧬</div>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.9rem; font-family: Arial, sans-serif; border: 1px solid #667eea; padding: 0.3rem; line-height: 1.2;"><?= str_replace('<sup>', '<sup style="font-size: 0.7rem;">', $faCbH[0]) ?></div>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.9rem; font-family: Arial, sans-serif; border: 1px solid #667eea; padding: 0.3rem; line-height: 1.2;"><?= str_replace('<sup>', '<sup style="font-size: 0.7rem;">', $faCbH[1]) ?></div>

                    <?php for($r=0;$r<2;$r++): ?>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.9rem; font-family: Arial, sans-serif; border: 1px solid #667eea; padding: 0.3rem; line-height: 1.2;"><?= str_replace('<sup>', '<sup style="font-size: 0.7rem;">', $maCbH[$r]) ?></div>
                    <?php for($c=0;$c<2;$c++):
                        $cell=$pCb[$r*2+$c]; $inf=punnettInfo($cell['s']); ?>
                    <div style="background: <?=$inf['bg']?>; border: 1px solid #e2e8f0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; padding: 0.8rem; transition: all 0.3s ease; cursor: pointer;" onmouseover="this.style.transform='scale(1.08)'; this.style.boxShadow='0 8px 20px rgba(102, 126, 234, 0.25)';" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">
                        <div style="font-family: Arial, sans-serif; font-size: 0.9rem; font-weight: 800; color: #1a202c; line-height: 1.2;"><?= str_replace('<sup>', '<sup style="font-size: 0.65rem;">', $cell['g']) ?></div>
                        <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px; color: <?=$inf['c']?>"><?=$inf['l']?></div>
                        <div style="font-size: 0.65rem; font-weight: 700; color: #666;"><?=$cell['t']==='son'?'♂ ولد':'♀ بنت'?></div>
                    </div>
                    <?php endfor; endfor; ?>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 1.5rem; margin-top: 2.5rem;">
                <div style="background: white; border-radius: 12px; padding: 1.5rem; text-align: center; border: 2px solid #4caf50; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #4caf50 0%, #45a049 100%);"></div>
                    <div style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem; line-height: 1; color: #2e7d32;"><?=$stCb['normal']?>%</div>
                    <div style="font-size: 0.9rem; font-weight: 600; color: #718096; text-transform: uppercase; letter-spacing: 0.5px;">🟢 سليم/ة</div>
                </div>
                <div style="background: white; border-radius: 12px; padding: 1.5rem; text-align: center; border: 2px solid #ffc107; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #ffc107 0%, #ffb300 100%);"></div>
                    <div style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem; line-height: 1; color: #d97706;"><?=$stCb['carrier']?>%</div>
                    <div style="font-size: 0.9rem; font-weight: 600; color: #718096; text-transform: uppercase; letter-spacing: 0.5px;">🟡 ناقلة</div>
                </div>
                <div style="background: white; border-radius: 12px; padding: 1.5rem; text-align: center; border: 2px solid #dc3545; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #dc3545 0%, #c82333 100%);"></div>
                    <div style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem; line-height: 1; color: #dc2626;"><?=$stCb['affected']?>%</div>
                    <div style="font-size: 0.9rem; font-weight: 600; color: #718096; text-transform: uppercase; letter-spacing: 0.5px;">🔴 مصاب/ة</div>
                </div>
            </div>
        </div>

        <?php
        // هيموفيليا (X-linked)
        $faHemoH = xlFatherAlleles($pFaHemo);
        $maHemoH = xlMotherAlleles($pMaHemo);
        ?>
        <div class="ptab-content" id="ptab-hemo">
            <div style="background: linear-gradient(135deg, rgba(102, 126, 234, 0.08) 0%, rgba(118, 75, 162, 0.08) 100%); border-radius: 14px; padding: 2rem; margin-bottom: 2rem;">
                <div style="font-size: 1.2rem; font-weight: 700; color: #2d3748; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.8rem;">
                    <span>👨👩</span> بيانات الوالدين
                </div>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.5rem;">
                    <div style="background: white; border-left: 4px solid #667eea; padding: 1.5rem; border-radius: 10px;">
                        <div style="font-size: 2rem; margin-bottom: 0.8rem;">👨</div>
                        <div style="font-size: 0.85rem; color: #718096; font-weight: 600; text-transform: uppercase; margin-bottom: 0.5rem;">الأب</div>
                        <div style="font-size: 1rem; font-family: 'Courier New', monospace; font-weight: 800; color: #2d3748; margin-bottom: 0.5rem;"><?= implode(' / ', $faHemoH) ?></div>
                        <div style="display: inline-block; padding: 0.4rem 0.8rem; border-radius: 6px; background: #667eea15; color: #667eea; font-size: 0.8rem; font-weight: 600; border: 1px solid #667eea;"><?= $statusAr[$pFaHemo] ?? $pFaHemo ?></div>
                    </div>
                    <div style="background: white; border-left: 4px solid #764ba2; padding: 1.5rem; border-radius: 10px;">
                        <div style="font-size: 2rem; margin-bottom: 0.8rem;">👩</div>
                        <div style="font-size: 0.85rem; color: #718096; font-weight: 600; text-transform: uppercase; margin-bottom: 0.5rem;">الأم</div>
                        <div style="font-size: 1rem; font-family: 'Courier New', monospace; font-weight: 800; color: #2d3748; margin-bottom: 0.5rem;"><?= implode(' / ', $maHemoH) ?></div>
                        <div style="display: inline-block; padding: 0.4rem 0.8rem; border-radius: 6px; background: #764ba215; color: #764ba2; font-size: 0.8rem; font-weight: 600; border: 1px solid #764ba2;"><?= $statusAr[$pMaHemo] ?? $pMaHemo ?></div>
                    </div>
                </div>
            </div>

            <div style="display: flex; justify-content: center; margin: 2.5rem 0; perspective: 1000px;">
                <div style="display: inline-grid; grid-template-columns: 70px repeat(2, 110px); grid-template-rows: 70px repeat(2, 110px); gap: 0; box-shadow: 0 8px 30px rgba(0,0,0,0.12); border-radius: 12px; overflow: hidden; background: #f8f9fa;">
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 1.4rem; border: 1px solid #667eea;">🧬</div>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.85rem; font-family: Arial, sans-serif; border: 1px solid #667eea; padding: 0.3rem; line-height: 1.2;"><?= str_replace('<sup>', '<sup style="font-size: 0.6rem;">', $faHemoH[0]) ?></div>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.85rem; font-family: Arial, sans-serif; border: 1px solid #667eea; padding: 0.3rem; line-height: 1.2;"><?= str_replace('<sup>', '<sup style="font-size: 0.6rem;">', $faHemoH[1]) ?></div>

                    <?php for($r=0;$r<2;$r++): ?>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.85rem; font-family: Arial, sans-serif; border: 1px solid #667eea; padding: 0.3rem; line-height: 1.2;"><?= str_replace('<sup>', '<sup style="font-size: 0.6rem;">', $maHemoH[$r]) ?></div>
                    <?php for($c=0;$c<2;$c++):
                        $cell=$pHemo[$r*2+$c]; $inf=punnettInfo($cell['s']); ?>
                    <div style="background: <?=$inf['bg']?>; border: 1px solid #e2e8f0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; padding: 0.8rem; transition: all 0.3s ease; cursor: pointer;" onmouseover="this.style.transform='scale(1.08)'; this.style.boxShadow='0 8px 20px rgba(102, 126, 234, 0.25)';" onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">
                        <div style="font-family: Arial, sans-serif; font-size: 0.85rem; font-weight: 800; color: #1a202c; line-height: 1.2;"><?= str_replace('<sup>', '<sup style="font-size: 0.6rem;">', $cell['g']) ?></div>
                        <div style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px; color: <?=$inf['c']?>"><?=$inf['l']?></div>
                        <div style="font-size: 0.65rem; font-weight: 700; color: #666;"><?=$cell['t']==='son'?'♂ ولد':'♀ بنت'?></div>
                    </div>
                    <?php endfor; endfor; ?>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 1.5rem; margin-top: 2.5rem;">
                <div style="background: white; border-radius: 12px; padding: 1.5rem; text-align: center; border: 2px solid #4caf50; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #4caf50 0%, #45a049 100%);"></div>
                    <div style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem; line-height: 1; color: #2e7d32;"><?=$stHemo['normal']?>%</div>
                    <div style="font-size: 0.9rem; font-weight: 600; color: #718096; text-transform: uppercase; letter-spacing: 0.5px;">🟢 سليم/ة</div>
                </div>
                <div style="background: white; border-radius: 12px; padding: 1.5rem; text-align: center; border: 2px solid #ffc107; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #ffc107 0%, #ffb300 100%);"></div>
                    <div style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem; line-height: 1; color: #d97706;"><?=$stHemo['carrier']?>%</div>
                    <div style="font-size: 0.9rem; font-weight: 600; color: #718096; text-transform: uppercase; letter-spacing: 0.5px;">🟡 ناقلة</div>
                </div>
                <div style="background: white; border-radius: 12px; padding: 1.5rem; text-align: center; border: 2px solid #dc3545; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #dc3545 0%, #c82333 100%);"></div>
                    <div style="font-size: 2rem; font-weight: 900; margin-bottom: 0.5rem; line-height: 1; color: #dc2626;"><?=$stHemo['affected']?>%</div>
                    <div style="font-size: 0.9rem; font-weight: 600; color: #718096; text-transform: uppercase; letter-spacing: 0.5px;">🔴 مصاب/ة</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================
         محاكاة الأبناء الأربعة المحتملين
    ======================================================== -->
    <div class="sim-card">
        <div class="sim-header">
            <span style="font-size:2rem">👶</span>
            <div>
                <div class="sim-title">محاكاة الأبناء الأربعة المحتملين</div>
                <div class="sim-sub">كل طفل يمثل احتمالاً وراثياً حقيقياً — بناءً على جينات الوالدين</div>
            </div>
        </div>
        <div><span class="sim-disease-tag">🧬 أعلى مرض خطراً: <?= $simName ?></span></div>
        <div class="sim-children">
        <?php foreach ($simCells as $idx => $cell):
            $inf  = punnettInfo($cell['s']);
            $haloFill = ['normal'=>'#e8f5e9','carrier'=>'#fff8e1','affected'=>'#ffebee'];
            $haloStroke= ['normal'=>'#43a047','carrier'=>'#fb8c00','affected'=>'#e53935'];
            $hBg = $haloFill[$cell['s']]   ?? '#f5f5f5';
            $hSt = $haloStroke[$cell['s']] ?? '#9e9e9e';
        ?>
        <div class="sim-child">
            <div class="sim-child-num"><?= $childLabels[$idx] ?? '' ?></div>
            <svg viewBox="0 0 100 115" width="88" style="filter:drop-shadow(0 5px 12px rgba(0,0,0,.14))">
                <circle cx="50" cy="50" r="47" fill="<?= $hBg ?>" stroke="<?= $hSt ?>" stroke-width="3.5"/>
                <path d="M22,53 Q22,21 50,21 Q78,21 78,53" fill="#5D4037" opacity=".88"/>
                <circle cx="50" cy="53" r="27" fill="#FFCCAA"/>
                <circle cx="28" cy="59" r="7" fill="#FFAB91" opacity=".38"/>
                <circle cx="72" cy="59" r="7" fill="#FFAB91" opacity=".38"/>
                <circle cx="40" cy="49" r="5.5" fill="#fff"/>
                <circle cx="40" cy="49" r="3.3" fill="<?= $babyEyeHex ?>"/>
                <circle cx="40" cy="48" r="1.4" fill="#111"/>
                <circle cx="41.4" cy="47.4" r=".7" fill="#fff"/>
                <circle cx="60" cy="49" r="5.5" fill="#fff"/>
                <circle cx="60" cy="49" r="3.3" fill="<?= $babyEyeHex ?>"/>
                <circle cx="60" cy="48" r="1.4" fill="#111"/>
                <circle cx="61.4" cy="47.4" r=".7" fill="#fff"/>
                <circle cx="46" cy="57" r="1.2" fill="#e8a07a"/>
                <circle cx="54" cy="57" r="1.2" fill="#e8a07a"/>
                <path d="M40,63 Q50,71 60,63" stroke="#d07840" stroke-width="2.2" fill="none" stroke-linecap="round"/>
                <text x="50" y="104" text-anchor="middle" font-size="20"><?= $inf['e'] ?></text>
            </svg>
            <div class="sim-child-lbl" style="color:<?= $hSt ?>"><?= $inf['l'] ?></div>
            <?php if ($cell['t'] !== 'child'): ?>
            <div class="sim-child-sex"><?= $cell['t']==='son' ? '♂ ولد' : '♀ بنت' ?></div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        </div>
        <div class="sim-summary">
            <?php if ($simStats['normal']   > 0): ?><div style="text-align:center;color:#2e7d32"><div style="font-size:1.55rem;font-weight:900"><?=$simStats['normal']?>%</div><div style="font-size:.75rem;color:#8aadcc">🟢 سليم</div></div><?php endif; ?>
            <?php if ($simStats['carrier']  > 0): ?><div style="text-align:center;color:#e65100"><div style="font-size:1.55rem;font-weight:900"><?=$simStats['carrier']?>%</div><div style="font-size:.75rem;color:#8aadcc">🟡 ناقل</div></div><?php endif; ?>
            <?php if ($simStats['affected'] > 0): ?><div style="text-align:center;color:#c62828"><div style="font-size:1.55rem;font-weight:900"><?=$simStats['affected']?>%</div><div style="font-size:.75rem;color:#8aadcc">🔴 مصاب</div></div><?php endif; ?>
        </div>
    </div>

    </div><!-- /tab-diseases -->

    <div class="result-tab-panel" id="tab-traits">

    <!-- ========================================================
         احتمالات لون العيون
    ======================================================== -->
    <?php if (!empty($eye_probs)): ?>
    <div class="eye-color-section">
        <h3>👁️ احتمالات لون عيون الأبناء</h3>
        <div class="eye-probs-grid">
            <?php foreach ($eye_probs as $eyeName => $eyePct): ?>
            <div class="eye-prob-item">
                <div class="eye-circle" style="background:<?= $eye_color_map[$eyeName] ?? '#888' ?>;"></div>
                <div>
                    <div class="eye-prob-text"><?= htmlspecialchars($eyeName) ?></div>
                    <div class="eye-prob-pct"><?= $eyePct ?>% احتمال</div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="xlinked-note" style="margin-top:1rem;">
            📚 الحساب مبني على نموذج بايزي للأليلات السائدة/المتنحية في جين OCA2/HERC2.
            النسب تأخذ بعين الاعتبار احتمال أن يكون الوالد متغاير الزيجوت (Bb)، لذلك
            لون العين البني عند الأبوين <strong>لا يضمن</strong> 100% بني عند الأبناء.
            <br><span style="font-size:.78rem;opacity:.85;">[مرجع: Sturm RA, Larsson M. Pigment Cell Melanoma Res. 2009;22(5):544-62]</span>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================================
         احتمالات لون الشعر
    ======================================================== -->
    <?php if (!empty($hair_probs)): ?>
    <div class="eye-color-section" style="border-top:4px solid #5d4037;">
        <h3>💇 احتمالات لون شعر الأبناء</h3>
        <div class="eye-probs-grid">
            <?php foreach ($hair_probs as $hairName => $hairPct): ?>
            <div class="eye-prob-item">
                <div class="eye-circle" style="background:<?= $hair_color_map[$hairName] ?? '#888' ?>;"></div>
                <div>
                    <div class="eye-prob-text"><?= htmlspecialchars($hairName) ?></div>
                    <div class="eye-prob-pct"><?= $hairPct ?>% احتمال</div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="xlinked-note" style="margin-top:1rem;">
            📚 لون الشعر يُحدَّد بعدة جينات (MC1R، TYR، OCA2…). النسب تقديرية مبنية
            على نموذج Branicki المبسّط للوراثة المندلية مع وزن الأليلات الشائعة في
            عموم السكان. الأحمر يُورَّث عبر MC1R كأليل متنحي مستقل.
            <br><span style="font-size:.78rem;opacity:.85;">[مرجع: Branicki W et al. Hum Genet. 2011;129(4):443-54]</span>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================================
         فصائل الدم المتوقعة
    ======================================================== -->
    <div class="chart-panel" style="margin-bottom:2rem;">
        <h3>🩺 فصائل الدم المحتملة للأبناء</h3>
        <div class="blood-grid">
            <?php foreach ($blood_types as $type => $pct): ?>
            <div class="blood-item">
                <div class="btype"><?= htmlspecialchars($type . $likelyRh) ?></div>
                <div class="bpct"><?= $pct ?>%</div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ========================================================
         الرسوم البيانية
    ======================================================== -->
    <div class="charts-section">
        <div class="chart-panel">
            <h3>احتمالية فصائل الدم للأبناء</h3>
            <div class="chart-wrap"><canvas id="bloodChart"></canvas></div>
        </div>
        <div class="chart-panel">
            <h3>مستوى خطر الأمراض الوراثية</h3>
            <div class="chart-wrap"><canvas id="diseaseChart"></canvas></div>
        </div>
    </div>

    <!-- ========================================================
         بيانات الوالدين
    ======================================================== -->
    <div class="parents-section">
        <div class="parent-card father">
            <h3>👨 بيانات الأب</h3>
            <div class="parent-row"><span class="lbl">فصيلة الدم</span><span class="val"><?= htmlspecialchars($row['father_blood_type'] ?? '—') ?></span></div>
            <div class="parent-row"><span class="lbl">لون العيون</span><span class="val"><?= tr($row['father_eye_color'] ?? '') ?: '—' ?></span></div>
            <div class="parent-row"><span class="lbl">لون الشعر</span><span class="val"><?= tr($row['father_hair_color'] ?? '') ?: '—' ?></span></div>
            <div class="parent-row"><span class="lbl">الثلاسيميا</span><span class="val"><?= tr($row['father_thalassemia'] ?? '') ?: '—' ?></span></div>
            <div class="parent-row"><span class="lbl">فقر الدم المنجلي</span><span class="val"><?= tr($row['father_sickle_cell'] ?? '') ?: '—' ?></span></div>
            <div class="parent-row"><span class="lbl">عمى الألوان</span><span class="val"><?= tr($row['father_color_blindness'] ?? 'normal') ?></span></div>
            <div class="parent-row"><span class="lbl">الهيموفيليا</span><span class="val"><?= tr($row['father_hemophilia'] ?? 'normal') ?></span></div>
        </div>
        <div class="parent-card mother">
            <h3>👩 بيانات الأم</h3>
            <div class="parent-row"><span class="lbl">فصيلة الدم</span><span class="val"><?= htmlspecialchars($row['mother_blood_type'] ?? '—') ?></span></div>
            <div class="parent-row"><span class="lbl">لون العيون</span><span class="val"><?= tr($row['mother_eye_color'] ?? '') ?: '—' ?></span></div>
            <div class="parent-row"><span class="lbl">لون الشعر</span><span class="val"><?= tr($row['mother_hair_color'] ?? '') ?: '—' ?></span></div>
            <div class="parent-row"><span class="lbl">الثلاسيميا</span><span class="val"><?= tr($row['mother_thalassemia'] ?? '') ?: '—' ?></span></div>
            <div class="parent-row"><span class="lbl">فقر الدم المنجلي</span><span class="val"><?= tr($row['mother_sickle_cell'] ?? '') ?: '—' ?></span></div>
            <div class="parent-row"><span class="lbl">عمى الألوان</span><span class="val"><?= tr($row['mother_color_blindness'] ?? 'normal') ?></span></div>
            <div class="parent-row"><span class="lbl">الهيموفيليا</span><span class="val"><?= tr($row['mother_hemophilia'] ?? 'normal') ?></span></div>
        </div>
    </div>

    </div><!-- /tab-traits -->

    <div class="result-tab-panel" id="tab-reports">

    <!-- ========================================================
         بطاقة الهوية الجينية
    ======================================================== -->
    <div class="id-card-section">
        <div class="id-card-section-title">
            <h3>🪪 بطاقة الهوية الجينية</h3>
            <p>ملخص التحليل في بطاقة واحدة — قابلة للطباعة والاحتفاظ</p>
        </div>
        <div class="id-card">
            <div class="id-card-top">
                <div>
                    <div class="id-card-logo-name">🧬 منصة التنبؤ الجيني</div>
                    <div class="id-card-logo-sub">تحليل #<?= $id ?> &nbsp;·&nbsp; <?= substr($row['created_at']??'',0,10) ?></div>
                </div>
            </div>
            <div class="id-card-divider"></div>
            <div class="id-card-row">
                <span class="id-card-lbl">مؤشر الزواج الآمن</span>
                <span class="id-card-score-badge"><?= $gaugeEmoji ?> <?= $safetyScore ?>/100 &nbsp;·&nbsp; <?= $gaugeLabel ?></span>
            </div>
            <div class="id-card-row">
                <span class="id-card-lbl">فصيلة دم الأبناء (الأرجح)</span>
                <span class="id-card-val"><?= htmlspecialchars($babyBloodDisplay) ?></span>
            </div>
            <div class="id-card-row">
                <span class="id-card-lbl">لون عيون الأبناء (الأغلب)</span>
                <span class="id-card-val"><?= $dominantEyeKey ?> <span style="display:inline-block;width:13px;height:13px;border-radius:50%;background:<?= $babyEyeHex ?>;vertical-align:middle;border:1px solid rgba(255,255,255,.5)"></span></span>
            </div>
            <div class="id-card-row">
                <span class="id-card-lbl">الثلاسيميا / فقر الدم المنجلي</span>
                <span class="id-card-val"><?= $tha_pct > 0 ? "⚠️ {$tha_pct}%" : '✅' ?> / <?= $sic_pct > 0 ? "⚠️ {$sic_pct}%" : '✅' ?></span>
            </div>
            <div class="id-card-row">
                <span class="id-card-lbl">عامل Rh / القرابة</span>
                <span class="id-card-val"><?= $has_rh_warning ? '⚠️ تعارض' : '✅ متوافق' ?> / <?= $is_relatives ? '⚠️ أقارب' : '✅' ?></span>
            </div>
            <div class="id-card-divider"></div>
            <div class="id-card-footer-line">للاستشارة الطبية فقط — لا يُغني عن مراجعة طبيب متخصص بعلم الوراثة</div>
        </div>
        <div class="id-card-actions">
            <button onclick="printIDCard()" class="btn-print-card">🖨️ طباعة البطاقة</button>
            <a href="print_report.php?id=<?= $id ?>" target="_blank" class="btn-print-card btn-report">📄 التقرير الطبي الكامل</a>
        </div>
    </div>

    <!-- ========================================================
         التوصيات الطبية التلقائية
    ======================================================== -->
    <?php
    $tips = [];

    // توصيات الثلاسيميا
    if ($tha_pct >= 25) {
        $tips[] = ['danger', '🩸', 'الثلاسيميا', 'نسبة إصابة الأبناء بالثلاسيميا مرتفعة (' . $tha_pct . '%). يُوصى بإجراء فحص الهيموغلوبين الكهربائي (Hemoglobin Electrophoresis) لكلا الوالدَين، والتشاور مع طبيب وراثة قبل التخطيط للإنجاب.'];
    } elseif ($tha_pct > 0) {
        $tips[] = ['warning', '🩸', 'الثلاسيميا', 'يوجد احتمال بسيط لإصابة الأبناء بالثلاسيميا (' . $tha_pct . '%). يُنصح بإجراء فحص حامل الجين (Carrier Test) لمزيد من التأكد.'];
    }

    // توصيات فقر الدم المنجلي
    if ($sic_pct >= 25) {
        $tips[] = ['danger', '🔴', 'فقر الدم المنجلي', 'نسبة إصابة الأبناء بفقر الدم المنجلي مرتفعة (' . $sic_pct . '%). يُوصى بإجراء فحص جيني متخصص (DNA Test) والحصول على استشارة طبية متخصصة قبل الإنجاب.'];
    } elseif ($sic_pct > 0) {
        $tips[] = ['warning', '🔴', 'فقر الدم المنجلي', 'يوجد احتمال لإصابة الأبناء بفقر الدم المنجلي (' . $sic_pct . '%). استشر طبيباً متخصصاً في أمراض الدم.'];
    }

    // توصيات عمى الألوان
    if ($cb_sons_pct > 0) {
        $tips[] = ['warning', '👁️', 'عمى الألوان', 'نسبة ' . $cb_sons_pct . '% من الأبناء الذكور ستُصاب بعمى الألوان، و' . $cb_daughters_car . '% من البنات ستكن ناقلات. الحالة لا تُؤثر على جودة الحياة بشكل كبير، لكن يُنصح باختبار الرؤية اللونية للأطفال مبكراً (Ishihara Test).'];
    }

    // توصيات الهيموفيليا
    if ($hemo_sons_pct > 0 || $hemo_daughters_pct > 0) {
        $tips[] = ['danger', '💉', 'الهيموفيليا', 'يوجد خطر انتقال الهيموفيليا للأبناء. يُوصى بشدة بمراجعة طبيب متخصص في اضطرابات التخثر وإجراء الفحوصات الجينية اللازمة قبل التخطيط للإنجاب.'];
    }

    // توصيات Rh
    if ($has_rh_warning) {
        $tips[] = ['danger', '🧪', 'عامل Rh', 'يجب على الأم تلقّي حقنة Anti-D (Rhogam) بعد كل ولادة أو إجهاض. متابعة منتظمة مع طبيب نساء وتوليد متخصص طوال فترة الحمل، وإجراء فحص الأجسام المضادة (Antibody Screening) دورياً.'];
    }

    // توصيات الأقارب
    if ($has_consanguinity) {
        $tips[] = ['warning', '👨‍👩‍👧', 'قرابة الزوجين', 'زواج الأقارب يرفع احتمال ظهور الأمراض الوراثية المتنحية. يُنصح بعمل فحص جيني شامل (Carrier Screening Panel) يشمل أكثر من 100 مرض وراثي شائع في المنطقة.'];
    }

    // توصية عامة دائمة
    $tips[] = ['info', '🏥', 'الفحوصات المقترحة قبل الزواج', 'فحص الثلاسيميا وفقر الدم المنجلي (إلزامي في معظم دول الخليج) — فحص عامل Rh — فحص الأمراض المعدية (فيروسي الكبد B و C، الإيدز، الزهري) — فحص السكري والضغط — استشارة طبيب وراثة عند وجود تاريخ مرضي عائلي.'];
    ?>

    <div style="background:linear-gradient(135deg,#f0f9ff,#e8f5e9);border:2px solid #4caf50;border-radius:14px;padding:1.8rem;margin-bottom:2rem;box-shadow:0 4px 16px rgba(76,175,80,.15);">
        <div style="display:flex;align-items:center;gap:0.9rem;margin-bottom:1.1rem;">
            <div style="font-size:2.2rem;">📋</div>
            <h3 style="margin:0;font-size:1.2rem;color:#2e7d32;font-weight:900;">التوصيات الطبية</h3>
            <span style="background:#4caf50;color:#fff;font-size:.72rem;padding:.18rem .55rem;border-radius:20px;margin-right:auto;font-weight:700;">تلقائي</span>
        </div>
        <div style="display:flex;flex-direction:column;gap:0.9rem;margin-top:0.5rem;">
        <?php foreach ($tips as [$level, $icon, $title, $text]): ?>
            <?php
            $bg = $level === 'danger' ? '#fff5f5' : ($level === 'warning' ? '#fffbf0' : '#f0f9ff');
            $bc = $level === 'danger' ? '#dc3545' : ($level === 'warning' ? '#ffc107' : '#1a73e8');
            ?>
            <div style="background:<?= $bg ?>;border-right:4px solid <?= $bc ?>;border-radius:8px;padding:0.9rem 1.1rem;">
                <div style="font-weight:bold;color:<?= $bc ?>;margin-bottom:0.3rem;font-size:0.95rem;"><?= $icon ?> <?= htmlspecialchars($title) ?></div>
                <div style="color:#444;font-size:0.9rem;line-height:1.75;"><?= htmlspecialchars($text) ?></div>
            </div>
        <?php endforeach; ?>
        </div>
    </div>

    <?php
    // ========================================================
    // ملاحظات الأطباء
    // ========================================================
    $notesStmt = $db->prepare('
        SELECT dn.note, dn.created_at, a.name AS doctor_name
        FROM DoctorNotes dn
        JOIN Accounts a ON dn.doctor_id = a.id
        WHERE dn.analysis_id = ?
        ORDER BY dn.created_at ASC
    ');
    $notesStmt->execute([$id]);
    $doctorNotes = $notesStmt->fetchAll(PDO::FETCH_ASSOC);
    ?>

    <?php if (!empty($doctorNotes) || Auth::isDoctor()): ?>
    <div style="background:#fff;border:2px solid #17a2b8;border-radius:12px;padding:1.8rem;margin-bottom:2rem;">
        <div style="display:flex;align-items:center;gap:.8rem;margin-bottom:1.2rem;">
            <span style="font-size:1.8rem;">👨‍⚕️</span>
            <h3 style="margin:0;color:#0c5460;font-size:1.1rem;">ملاحظات الطبيب</h3>
            <?php if (Auth::isDoctor()): ?>
            <span style="background:#17a2b8;color:#fff;font-size:.72rem;padding:.15rem .5rem;border-radius:20px;margin-right:auto;">
                <?= $userRole === 'admin' ? 'أدمن' : 'طبيب' ?>
            </span>
            <?php endif; ?>
        </div>

        <?php if (empty($doctorNotes)): ?>
        <p style="color:#888;font-size:.9rem;">لا توجد ملاحظات بعد.</p>
        <?php else: ?>
        <div style="display:flex;flex-direction:column;gap:.9rem;margin-bottom:1.2rem;">
        <?php foreach ($doctorNotes as $note): ?>
            <div style="background:#f0fdff;border-right:4px solid #17a2b8;border-radius:8px;padding:.9rem 1.1rem;">
                <div style="font-size:.8rem;color:#0c5460;margin-bottom:.3rem;">
                    👨‍⚕️ <strong><?= htmlspecialchars($note['doctor_name']) ?></strong>
                    &nbsp;·&nbsp; <?= substr($note['created_at'], 0, 16) ?>
                </div>
                <div style="color:#333;font-size:.93rem;line-height:1.7;white-space:pre-line;"><?= htmlspecialchars($note['note']) ?></div>
            </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (Auth::isDoctor()): ?>
        <div style="border-top:1px solid #bee5eb;padding-top:1rem;margin-top:.5rem;">
            <label style="font-size:.88rem;color:#555;font-weight:600;display:block;margin-bottom:.5rem;">إضافة ملاحظة طبية:</label>
            <textarea id="noteText" rows="3" placeholder="اكتب ملاحظتك الطبية هنا..."
                style="width:100%;padding:.6rem .8rem;border:1.5px solid #bee5eb;border-radius:8px;font-size:.93rem;font-family:Arial,sans-serif;resize:vertical;box-sizing:border-box;"></textarea>
            <button onclick="saveNote()" id="saveNoteBtn"
                style="margin-top:.6rem;background:#17a2b8;color:#fff;border:none;padding:.55rem 1.4rem;border-radius:8px;cursor:pointer;font-size:.93rem;">
                حفظ الملاحظة
            </button>
            <span id="noteMsg" style="margin-right:1rem;font-size:.85rem;"></span>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- ========================================================
         المراجع الطبية
    ======================================================== -->
    <div class="eye-color-section" style="border-top:4px solid #16a34a;margin-top:2rem;">
        <h3 style="color:#15803d;border-color:#bbf7d0;">📚 المراجع الطبية المعتمدة</h3>
        <p style="font-size:.88rem;color:#475569;line-height:1.8;margin-bottom:1rem;">
            جميع الحسابات الجينية في هذه المنصة مبنية على قواعد الوراثة المندلية والأدبيات
            الطبية المراجعة من أقران (peer-reviewed). فيما يلي قائمة المراجع المعتمدة:
        </p>
        <ol style="padding-right:1.4rem;line-height:1.9;font-size:.9rem;color:#334155;">
            <?php foreach ($medicalRefs as $ref): ?>
            <li style="margin-bottom:.5rem;">
                <strong style="color:#0891b2;">[<?= htmlspecialchars($ref['key']) ?>]</strong>
                <?= htmlspecialchars($ref['text']) ?>
            </li>
            <?php endforeach; ?>
        </ol>
        <div class="xlinked-note" style="background:linear-gradient(135deg,#fff8e1,#fff3cd);border-right-color:#f59e0b;color:#7a5500;margin-top:1rem;">
            ⚖️ <strong>إخلاء مسؤولية:</strong> النتائج تقديرات إحصائية مبنية على فينوتيب
            الوالدَين، ولا تُغني عن الفحص الجيني المخبري ولا عن استشارة طبيب وراثة معتمد
            قبل أي قرار طبي أو إنجابي.
        </div>
    </div>

    </div><!-- /tab-reports -->

</main>

<script>
<?php if (Auth::isDoctor()): ?>
function saveNote() {
    const note = document.getElementById('noteText').value.trim();
    if (!note) { alert('يرجى كتابة ملاحظة أولاً.'); return; }
    const btn = document.getElementById('saveNoteBtn');
    btn.disabled = true;
    btn.textContent = 'جاري الحفظ...';

    const fd = new FormData();
    fd.append('analysis_id', '<?= $id ?>');
    fd.append('note', note);

    fetch('backend/save_note.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.ok) {
                document.getElementById('noteMsg').style.color = '#155724';
                document.getElementById('noteMsg').textContent = '✅ تم حفظ الملاحظة.';
                document.getElementById('noteText').value = '';
                // إضافة الملاحظة للصفحة فوراً
                const container = document.getElementById('notesContainer') || (() => {
                    const d = document.createElement('div');
                    d.id = 'notesContainer';
                    document.getElementById('saveNoteBtn').parentElement.insertAdjacentElement('beforebegin', d);
                    return d;
                })();
                container.insertAdjacentHTML('beforeend', `
                    <div style="background:#f0fdff;border-right:4px solid #17a2b8;border-radius:8px;padding:.9rem 1.1rem;margin-bottom:.9rem;">
                        <div style="font-size:.8rem;color:#0c5460;margin-bottom:.3rem;">
                            👨‍⚕️ <strong>${data.doctor_name}</strong> · ${data.time}
                        </div>
                        <div style="color:#333;font-size:.93rem;line-height:1.7;">${data.note.replace(/\n/g,'<br>')}</div>
                    </div>
                `);
            } else {
                document.getElementById('noteMsg').style.color = '#721c24';
                document.getElementById('noteMsg').textContent = '❌ ' + (data.error || 'خطأ');
            }
            btn.disabled = false;
            btn.textContent = 'حفظ الملاحظة';
        });
}
<?php endif; ?>

// ============================================================
// Chart.js — global defaults (theme-aware, contained)
// ============================================================
Chart.defaults.font.family = 'Cairo, Tahoma, sans-serif';
Chart.defaults.font.size = 12;
Chart.defaults.color = '#d8c69d';
Chart.defaults.borderColor = 'rgba(201,174,122,.15)';
Chart.defaults.responsive = true;
Chart.defaults.maintainAspectRatio = false;
Chart.defaults.plugins.tooltip.backgroundColor = '#15130f';
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.cornerRadius = 8;

const THEME_PALETTE = ['#b89968','#9bac83','#d49a52','#b8593f','#4a6f8a','#a39d93'];

// ============================================================
// رسم بياني: فصائل الدم
// ============================================================
new Chart(document.getElementById('bloodChart'), {
    type: 'doughnut',
    data: {
        labels: <?= $bt_labels ?>,
        datasets: [{
            data: <?= $bt_values ?>,
            backgroundColor: THEME_PALETTE,
            borderColor: 'rgba(20,18,16,.4)',
            borderWidth: 3,
            hoverOffset: 6,
        }]
    },
    options: {
        cutout: '64%',
        plugins: {
            legend: {
                position: 'bottom',
                labels: { padding: 12, usePointStyle: true, pointStyle: 'circle', font: { size: 12, weight: '600' }, color: '#d8c69d' }
            },
            tooltip: {
                callbacks: {
                    label: (ctx) => {
                        const total = ctx.dataset.data.reduce((a,b) => a+b, 0);
                        const pct = total ? Math.round(ctx.raw / total * 100) : 0;
                        return `${ctx.label}: ${ctx.raw} (${pct}%)`;
                    }
                }
            }
        }
    }
});

// ============================================================
// رسم بياني: مستوى خطر الأمراض
// ============================================================
new Chart(document.getElementById('diseaseChart'), {
    type: 'bar',
    data: {
        labels: ['الثلاسيميا', 'فقر الدم المنجلي', 'عمى الألوان (ذكور)', 'الهيموفيليا (ذكور)'],
        datasets: [
            {
                label: 'مصاب %',
                data: [<?= $tha_pct ?>, <?= $sic_pct ?>, <?= $cb_sons_pct ?>, <?= $hemo_sons_pct ?>],
                backgroundColor: '#dc3545',
                borderRadius: 6,
                maxBarThickness: 22,
            },
            {
                label: 'ناقل %',
                data: [
                    <?php
                    // من نص tha: "سليم %X | ناقل %Y | مصاب %Z"
                    $match = [];
                    if (preg_match('/ناقل %(\d+)/', $row['thalassemia_risk'] ?? '', $match)) echo $match[1]; else echo '0';
                    ?>,
                    <?php
                    $match = [];
                    if (preg_match('/ناقل %(\d+)/', $row['sickle_cell_risk'] ?? '', $match)) echo $match[1]; else echo '0';
                    ?>,
                    <?= $cb_daughters_car ?>,
                    <?= $hemo_daughters_car ?>
                ],
                backgroundColor: '#ffc107',
                borderRadius: 6,
                maxBarThickness: 22,
            },
            {
                label: 'سليم %',
                data: [
                    <?php
                    $match = [];
                    if (preg_match('/سليم %(\d+)/', $row['thalassemia_risk'] ?? '', $match)) echo $match[1]; else echo '0';
                    ?>,
                    <?php
                    $match = [];
                    if (preg_match('/سليم %(\d+)/', $row['sickle_cell_risk'] ?? '', $match)) echo $match[1]; else echo '0';
                    ?>,
                    <?= 100 - $cb_sons_pct - $cb_daughters_car ?>,
                    <?= 100 - $hemo_sons_pct - $hemo_daughters_car ?>
                ],
                backgroundColor: '#28a745',
                borderRadius: 6,
                maxBarThickness: 22,
            }
        ]
    },
    options: {
        scales: {
            y: {
                beginAtZero: true,
                max: 100,
                stacked: true,
                ticks: { callback: v => v + '%', font: { size: 11 }, color: '#a39d93' },
                grid: { color: 'rgba(201,174,122,.12)' }
            },
            x: { stacked: true, ticks: { font: { size: 11, weight: '600' }, color: '#d8c69d' }, grid: { display: false } }
        },
        plugins: {
            legend: { position: 'bottom', labels: { padding: 12, usePointStyle: true, pointStyle: 'circle', color: '#d8c69d', font: { weight: '600' } } }
        }
    }
});

// ===== طباعة البطاقة الجينية =====
function printIDCard() {
    var card = document.querySelector('.id-card');
    if (!card) return;
    var win = window.open('', '_blank', 'width=620,height=500');
    win.document.write('<!DOCTYPE html><html dir="rtl"><head><meta charset="UTF-8"><title>بطاقة الهوية الجينية</title><style>');
    win.document.write('body{margin:0;padding:2rem;background:#e8f4fd;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:100vh;font-family:Cairo,Arial,sans-serif;}');
    win.document.write('.id-card{max-width:480px;width:100%;background:linear-gradient(135deg,#0d47a1,#1565c0 45%,#1e88e5 80%,#0288d1);border-radius:20px;padding:1.7rem 2rem;color:#fff;position:relative;overflow:hidden;box-shadow:0 14px 45px rgba(13,71,161,.4);}');
    win.document.write('</style></head><body>');
    win.document.write(card.outerHTML);
    win.document.write('<p style="color:#888;font-size:.75rem;text-align:center;margin-top:1.5rem">منصة التنبؤ الصحي والجيني للأبناء قبل الزواج</p>');
    win.document.write('<script>window.onload=function(){window.print();window.close();}<\/script>');
    win.document.write('</body></html>');
    win.document.close();
}

// ===== مربع باننت: تبديل التبويبات =====
function showPunnett(id, btn) {
    document.querySelectorAll('.ptab-content').forEach(function(el){ el.classList.remove('active'); });
    document.querySelectorAll('.ptab').forEach(function(el){ el.classList.remove('active'); });
    var panel = document.getElementById('ptab-'+id);
    if (panel) {
        panel.classList.add('active');
        // إعادة تشغيل أنيميشن الخلايا
        panel.querySelectorAll('.pc-cell').forEach(function(cell, i) {
            cell.style.animation = 'none';
            (function(c, delay) {
                setTimeout(function() {
                    c.style.animation = 'cell-pop .45s cubic-bezier(.34,1.56,.64,1) both';
                }, delay);
            })(cell, i * 60 + 10);
        });
    }
    btn.classList.add('active');
}

// ===== تحريك إبرة مؤشر الزواج الآمن =====
(function() {
    var needle = document.getElementById('gaugeNeedle');
    if (!needle) return;
    // تأخير بسيط ثم تحريك إلى الزاوية الصحيحة
    requestAnimationFrame(function() {
        setTimeout(function() {
            needle.style.transform = 'rotate(<?= $needleRot ?>deg)';
        }, 300);
    });
})();

// ===== مشاركة التحليل مع طبيب =====
async function openShareModal() {
    const modal = document.getElementById('shareModal');
    modal.style.display = 'flex';
    document.getElementById('shareError').style.display = 'none';
    document.getElementById('shareSuccess').style.display = 'none';
    const sel = document.getElementById('shareDoctor');
    sel.innerHTML = '<option value="">جارٍ التحميل...</option>';
    try {
        const res = await fetch('backend/chat_api.php?action=get_doctors');
        const data = await res.json();
        sel.innerHTML = '<option value="">اختر الطبيب...</option>';
        (data.contacts || []).forEach(d => {
            sel.innerHTML += `<option value="${d.id}">${d.name}</option>`;
        });
    } catch(e) {
        sel.innerHTML = '<option value="">فشل التحميل</option>';
    }
}
function closeShareModal() {
    document.getElementById('shareModal').style.display = 'none';
}
async function doShare() {
    const doctorId = document.getElementById('shareDoctor').value;
    const msg = document.getElementById('shareMsg').value.trim() || 'أرجو مراجعة هذا التحليل الجيني وتقديم ملاحظاتكم الطبية.';
    const errEl = document.getElementById('shareError');
    const okEl  = document.getElementById('shareSuccess');
    errEl.style.display = 'none';
    okEl.style.display  = 'none';
    if (!doctorId) { errEl.textContent = 'يرجى اختيار طبيب.'; errEl.style.display = 'block'; return; }
    const btn = document.getElementById('shareBtn');
    btn.disabled = true; btn.textContent = 'جارٍ المشاركة...';
    try {
        const fd = new FormData();
        fd.append('action', 'create');
        fd.append('other_id', doctorId);
        fd.append('analysis_id', '<?= $id ?>');
        fd.append('subject', 'مشاركة تحليل جيني #<?= $id ?>');
        fd.append('message', msg);
        const res = await fetch('backend/chat_api.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.error) { errEl.textContent = data.error; errEl.style.display = 'block'; }
        else {
            okEl.textContent = 'تمت المشاركة! يمكنك متابعة المحادثة من صفحة المحادثات.';
            okEl.style.display = 'block';
            setTimeout(() => closeShareModal(), 2500);
        }
    } catch(e) {
        errEl.textContent = 'حدث خطأ، حاول مرة أخرى.'; errEl.style.display = 'block';
    }
    btn.disabled = false; btn.textContent = '📤 مشاركة';
}

function showResultTab(id) {
    document.querySelectorAll('.result-tab-panel').forEach(function(p) { p.classList.remove('active'); });
    document.querySelectorAll('.result-tab').forEach(function(t) { t.classList.remove('active'); });
    var panel = document.getElementById('tab-' + id);
    if (panel) panel.classList.add('active');
    event.target.classList.add('active');
    // Re-render charts when switching to traits tab since they need to be visible
    if (id === 'traits') {
        window.dispatchEvent(new Event('resize'));
    }
}

</script>
        <footer class="app-footer">منصة التنبؤ الصحي والجيني للأبناء قبل الزواج — جميع الحقوق محفوظة © <?= date('Y') ?> &nbsp;|&nbsp; <a href="about.php">عن المنصة</a></footer>
    </div><!-- /.app-content -->
</div><!-- /.app-shell -->
</body>
</html>
