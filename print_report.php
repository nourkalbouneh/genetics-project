<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';
require_once 'backend/AnalysisResult.php';

Auth::start();
Auth::requireLogin('/وراثه/login.php');

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) { header('Location: index.php'); exit; }

$database = new Database();
$db       = $database->connect();
$ar       = new AnalysisResult($db);
$row      = $ar->getById($id);
if (!$row) { header('Location: index.php'); exit; }

// فحص الملكية
if (!Auth::canSeeAll()) {
    $s = $db->prepare('SELECT account_id FROM Users WHERE id = ? LIMIT 1');
    $s->execute([$row['user_id']]);
    if ((int)($s->fetchColumn() ?: 0) !== Auth::id()) { header('Location: index.php'); exit; }
}

// ===== إعادة استخدام دوال result.php =====
function tr(string $v): string {
    $m=['normal'=>'سليم','carrier'=>'ناقل','affected'=>'مصاب',
        'brown'=>'بني','hazel'=>'بندقي','green'=>'أخضر','blue'=>'أزرق','gray'=>'رمادي','amber'=>'كهرماني',
        'black'=>'أسود','dark_brown'=>'بني داكن','blonde'=>'أشقر','red'=>'أحمر','white'=>'أبيض'];
    return $m[$v] ?? $v;
}
function pct(string $t, string $re): int {
    return preg_match($re,$t,$m) ? intval($m[1]) : 0;
}

$tha_pct  = pct($row['thalassemia_risk']    ?? '', '/مصاب %(\d+)/');
$sic_pct  = pct($row['sickle_cell_risk']    ?? '', '/مصاب %(\d+)/');
$cb_sons  = pct($row['color_blindness_risk']?? '', '/أبناء ذكور مصاب %(\d+)/');
$hemo_sons= pct($row['hemophilia_risk']     ?? '', '/أبناء ذكور مصاب %(\d+)/');
$blood_types = json_decode($row['predicted_blood_types'] ?? '{}', true) ?: [];
$eye_probs   = json_decode($row['eye_probabilities']     ?? '{}', true) ?: [];
$has_rh   = !empty($row['rh_incompatibility']) && $row['rh_incompatibility'] !== 'لا يوجد خطر — عامل Rh متوافق';
$is_rel   = !empty($row['is_relatives']) && $row['is_relatives'] == 1;

$safetyScore = max(0, min(100, 100
    - (int)round($tha_pct  / 100 * 30)
    - (int)round($sic_pct  / 100 * 25)
    - (int)round(max($cb_sons, pct($row['color_blindness_risk']??'','/إناث مصابة %(\d+)/')) / 100 * 15)
    - (int)round(max($hemo_sons,pct($row['hemophilia_risk']??'','/إناث مصابة %(\d+)/')) / 100 * 15)
    - ($has_rh ? 10 : 0)
    - ($is_rel  ?  5 : 0)
));

if      ($safetyScore >= 85) { $gaugeLabel='توافق ممتاز';    $gaugeColor='#2e7d32'; }
elseif  ($safetyScore >= 65) { $gaugeLabel='توافق جيد';      $gaugeColor='#43a047'; }
elseif  ($safetyScore >= 45) { $gaugeLabel='خطر متوسط';      $gaugeColor='#f57f17'; }
elseif  ($safetyScore >= 25) { $gaugeLabel='خطر مرتفع';      $gaugeColor='#e65100'; }
else                          { $gaugeLabel='خطر عالٍ جداً'; $gaugeColor='#c62828'; }

$topBT = array_key_first($blood_types) ?? '—';
$dominantEye = $row['predicted_eye_color'] ?? '—';
$eyeMap = ['بني'=>'#6D4C41','بندقي'=>'#A07515','أخضر'=>'#2E7D32','أزرق'=>'#1565C0'];
$eyeColor = $eyeMap[$dominantEye] ?? '#888';

$diseases = [
    ['الثلاسيميا',          $tha_pct,  'autosomal', $row['thalassemia_risk']   ?? ''],
    ['فقر الدم المنجلي',    $sic_pct,  'autosomal', $row['sickle_cell_risk']   ?? ''],
    ['عمى الألوان',         $cb_sons,  'xlinked',   $row['color_blindness_risk']?? ''],
    ['الهيموفيليا',         $hemo_sons,'xlinked',   $row['hemophilia_risk']    ?? ''],
];

// ملاحظات الأطباء
$notes = [];
try {
    $ns = $db->prepare('SELECT dn.note,dn.created_at,a.name AS doctor_name FROM DoctorNotes dn JOIN Accounts a ON dn.doctor_id=a.id WHERE dn.analysis_id=? ORDER BY dn.created_at ASC');
    $ns->execute([$id]);
    $notes = $ns->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>التقرير الطبي الجيني — تحليل #<?= $id ?></title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
    /* Dynamic score color override */
    .score-banner  { border-bottom: 4px solid <?= $gaugeColor ?>; }
    .score-circle  { border-color: <?= $gaugeColor ?>; }
    .score-num,
    .score-info h2 { color: <?= $gaugeColor ?>; }
    .report-action-bar {
        position: fixed;
        top: 1rem;
        right: calc(72px + 1rem);
        z-index: 999;
        display: flex;
        flex-direction: row;
        align-items: center;
        gap: .75rem;
    }
    .print-btn,
    .back-btn {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        padding: .6rem 1.3rem;
        border-radius: 10px;
        font-weight: 700;
        font-size: .9rem;
        cursor: pointer;
        border: 1.5px solid transparent;
        text-decoration: none;
        font-family: inherit;
        white-space: nowrap;
    }
    .print-btn {
        background: #2a3e6a;
        color: #fff;
        border-color: #2a3e6a;
    }
    .back-btn {
        background: #fff;
        color: #2a3e6a;
        border-color: #bccae0;
        box-shadow: 0 1px 4px rgba(42,62,106,.1);
    }
    @media (max-width: 600px) {
        .report-action-bar { right: .75rem; gap: .5rem; }
        .print-btn, .back-btn { padding: .5rem .9rem; font-size: .82rem; }
    }
    @page { margin: 1.5cm; size: A4; }
    @media print {
        .report-action-bar { display: none !important; }
        .rpt-section { page-break-inside: avoid; }
        .score-banner { page-break-after: avoid; }
        body { background: #fff !important; }
        .report { box-shadow: none !important; }
        .rpt-footer { position: running(footer); }
        .note-item { page-break-inside: avoid; }
    }

    /* ===== تكبير الخط في التقرير ===== */
    body { font-size: 15pt; }
    .report { font-size: 15pt; }
    .rpt-logo-title { font-size: 18pt; }
    .rpt-logo-sub   { font-size: 13pt; }
    .rpt-meta       { font-size: 13pt; }
    .rpt-section-title { font-size: 15pt; }
    .parents-tbl, .disease-tbl { font-size: 13pt; }
    .parents-tbl td, .disease-tbl td, .disease-tbl th,
    .parents-tbl th { padding: .5rem .6rem; }
    .score-info h2  { font-size: 16pt; }
    .score-info p   { font-size: 13pt; }
    .score-num      { font-size: 32pt; }
    .rec-item       { font-size: 13pt; }
    .note-text      { font-size: 13pt; }
    .rpt-footer     { font-size: 12pt; }
    .mini-card h4   { font-size: 14pt; }
    .mini-card .eye-row, .mini-card .bt-row { font-size: 13pt; }
    .risk-pill      { font-size: 12pt; padding: .3rem .8rem; }
</style>
</head>
<body>

<div class="report-action-bar">
    <button class="print-btn" onclick="window.print()">🖨️ طباعة / PDF</button>
    <a href="result.php?id=<?= $id ?>" class="back-btn">← رجوع</a>
</div>

<div class="report">

    <!-- Header -->
    <div class="rpt-header">
        <div class="rpt-logo">
            <div class="rpt-logo-title">🧬 منصة التنبؤ الصحي والجيني</div>
            <div class="rpt-logo-sub">التقرير الطبي الجيني للأبناء المحتملين قبل الزواج</div>
        </div>
        <div class="rpt-meta">
            <div class="num">#<?= $id ?></div>
            <div class="lbl">رقم التحليل</div>
            <div class="date">📅 <?= htmlspecialchars(substr($row['created_at']??'',0,10)) ?></div>
        </div>
    </div>

    <!-- Safety Score -->
    <div class="score-banner">
        <div class="score-circle">
            <div class="score-num"><?= $safetyScore ?></div>
            <div class="score-slash">/100</div>
        </div>
        <div class="score-info">
            <h2>مؤشر الزواج الآمن: <?= $gaugeLabel ?></h2>
            <p>يجمع هذا المؤشر جميع المخاطر الجينية في رقم واحد من 0 إلى 100.<br>
            كلما اقترب من 100 كلما كانت التوقعات الجينية أفضل.</p>
        </div>
        <div style="margin-right:auto;text-align:left">
            <?php
            $breakdown = [
                ['ثلاسيميا',  (int)round($tha_pct/100*30),  '#ef5350'],
                ['منجلي',      (int)round($sic_pct/100*25),  '#fb8c00'],
                ['Rh',         $has_rh ? 10 : 0,              '#9c27b0'],
                ['قرابة',      $is_rel  ?  5 : 0,             '#607d8b'],
            ];
            foreach ($breakdown as [$lbl,$val,$clr]):
                if ($val > 0):
            ?>
            <div style="font-size:1rem;color:<?= $clr ?>;font-weight:700;margin-bottom:.2rem">
                ▼ <?= $lbl ?>: -<?= $val ?> نقطة
            </div>
            <?php endif; endforeach; ?>
        </div>
    </div>

    <!-- بيانات الوالدين -->
    <div class="rpt-section">
        <div class="rpt-section-title">👨‍👩 بيانات الوالدين</div>
        <table class="parents-tbl">
            <thead>
                <tr>
                    <th>البيان</th>
                    <th>الأب</th>
                    <th>الأم</th>
                </tr>
            </thead>
            <tbody>
                <tr><td class="ptbl-lbl">فصيلة الدم</td><td><?= htmlspecialchars($row['father_blood_type']??'—') ?></td><td><?= htmlspecialchars($row['mother_blood_type']??'—') ?></td></tr>
                <tr><td class="ptbl-lbl">لون العيون</td><td><?= tr($row['father_eye_color']??'') ?: '—' ?></td><td><?= tr($row['mother_eye_color']??'') ?: '—' ?></td></tr>
                <tr><td class="ptbl-lbl">لون الشعر</td><td><?= tr($row['father_hair_color']??'') ?: '—' ?></td><td><?= tr($row['mother_hair_color']??'') ?: '—' ?></td></tr>
                <tr><td class="ptbl-lbl">الثلاسيميا</td><td><?= tr($row['father_thalassemia']??'normal') ?></td><td><?= tr($row['mother_thalassemia']??'normal') ?></td></tr>
                <tr><td class="ptbl-lbl">فقر الدم المنجلي</td><td><?= tr($row['father_sickle_cell']??'normal') ?></td><td><?= tr($row['mother_sickle_cell']??'normal') ?></td></tr>
                <tr><td class="ptbl-lbl">عمى الألوان</td><td><?= tr($row['father_color_blindness']??'normal') ?></td><td><?= tr($row['mother_color_blindness']??'normal') ?></td></tr>
                <tr><td class="ptbl-lbl">الهيموفيليا</td><td><?= tr($row['father_hemophilia']??'normal') ?></td><td><?= tr($row['mother_hemophilia']??'normal') ?></td></tr>
                <tr><td class="ptbl-lbl">المنطقة</td><td colspan="2"><?= htmlspecialchars($row['region']??'—') ?></td></tr>
                <tr><td class="ptbl-lbl">قرابة الزوجين</td><td colspan="2"><?= $is_rel ? '⚠️ نعم' : '✅ لا' ?></td></tr>
            </tbody>
        </table>
    </div>

    <!-- مخاطر الأمراض -->
    <div class="rpt-section">
        <div class="rpt-section-title">🦠 مخاطر الأمراض الوراثية</div>
        <table class="disease-tbl">
            <thead>
                <tr><th>المرض</th><th>النوع</th><th>نسبة الخطر</th><th>التقييم</th></tr>
            </thead>
            <tbody>
            <?php foreach ($diseases as [$name,$pctVal,$type,$fullText]):
                $pillClass = $pctVal === 0 ? 'risk-none' : ($pctVal <= 25 ? 'risk-low' : 'risk-high');
                $barColor  = $pctVal === 0 ? '#43a047'  : ($pctVal <= 25 ? '#f57f17'  : '#c62828');
            ?>
                <tr>
                    <td style="font-weight:700"><?= $name ?></td>
                    <td style="font-size:.97rem;color:#7a9ab8"><?= $type==='autosomal' ? 'جسيمي متنحٍّ' : 'مرتبط بـ X' ?></td>
                    <td>
                        <span class="risk-pill <?= $pillClass ?>"><?= $pctVal ?>%</span>
                        <br><span class="risk-bar-bg"><span class="risk-bar-fill" style="width:<?= min($pctVal,100) ?>%;background:<?= $barColor ?>"></span></span>
                    </td>
                    <td style="font-size:.97rem;color:#5a7a9a;max-width:220px"><?= $pctVal > 0 ? htmlspecialchars(mb_substr($fullText,0,80)).'…' : 'لا خطر مرصود ✅' ?></td>
                </tr>
            <?php endforeach; ?>
                <tr>
                    <td style="font-weight:700">عامل Rh</td>
                    <td style="font-size:.97rem;color:#7a9ab8">توافق دموي</td>
                    <td><span class="risk-pill <?= $has_rh ? 'risk-high' : 'risk-none' ?>"><?= $has_rh ? 'تعارض' : 'متوافق' ?></span></td>
                    <td style="font-size:.97rem;color:#5a7a9a"><?= $has_rh ? htmlspecialchars(mb_substr($row['rh_incompatibility']??'',0,80)) : 'لا يوجد خطر' ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- فصائل الدم ولون العيون -->
    <div class="rpt-section">
        <div class="rpt-section-title">🔬 التوقعات الجينية للأبناء</div>
        <div class="two-col">
            <div class="mini-card">
                <h4>👁️ لون العيون المتوقع</h4>
                <?php foreach ($eye_probs as $eyeName => $eyePct): ?>
                <div class="eye-row">
                    <div class="eye-dot" style="background:<?= $eyeMap[$eyeName] ?? '#888' ?>"></div>
                    <span style="font-weight:700"><?= htmlspecialchars($eyeName) ?></span>
                    <span style="color:#8aadcc;margin-right:auto"><?= $eyePct ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="mini-card">
                <h4>🩸 فصائل الدم المتوقعة</h4>
                <?php
                $btColors = ['A'=>'#1565c0','B'=>'#c62828','AB'=>'#6a1b9a','O'=>'#2e7d32'];
                foreach ($blood_types as $bt => $bpct):
                    $btc = $btColors[$bt] ?? '#546e7a';
                ?>
                <div class="bt-row">
                    <div class="bt-badge" style="background:<?= $btc ?>"><?= htmlspecialchars($bt) ?></div>
                    <span style="font-weight:700"><?= htmlspecialchars($bt) ?></span>
                    <span style="color:#8aadcc;margin-right:auto"><?= $bpct ?>%</span>
                </div>
                <?php endforeach; ?>
                <?php if (!empty($row['rh_children'])): ?>
                <div style="font-size:.97rem;color:#7a9ab8;margin-top:.5rem;border-top:1px solid #e8f0fe;padding-top:.5rem"><?= htmlspecialchars($row['rh_children']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- التوصيات الطبية -->
    <div class="rpt-section">
        <div class="rpt-section-title">📋 التوصيات الطبية</div>
        <?php
        if ($tha_pct >= 25) echo '<div class="rec-item danger">🩸 <strong>الثلاسيميا:</strong> نسبة إصابة ' . $tha_pct . '%. يُوصى بإجراء فحص الهيموغلوبين الكهربائي ومراجعة طبيب وراثة.</div>';
        elseif ($tha_pct > 0) echo '<div class="rec-item warning">🩸 <strong>الثلاسيميا:</strong> نسبة بسيطة ' . $tha_pct . '%. يُنصح بإجراء فحص حامل الجين.</div>';

        if ($sic_pct >= 25) echo '<div class="rec-item danger">🔴 <strong>فقر الدم المنجلي:</strong> نسبة إصابة ' . $sic_pct . '%. يُوصى بإجراء فحص DNA متخصص.</div>';
        elseif ($sic_pct > 0) echo '<div class="rec-item warning">🔴 <strong>فقر الدم المنجلي:</strong> نسبة ' . $sic_pct . '%. استشر طبيب أمراض دم.</div>';

        if ($cb_sons > 0) echo '<div class="rec-item warning">👁️ <strong>عمى الألوان:</strong> ' . $cb_sons . '% من الأبناء الذكور. يُنصح باختبار إيشيهارا للأطفال مبكراً.</div>';

        if ($hemo_sons > 0) echo '<div class="rec-item danger">💉 <strong>الهيموفيليا:</strong> ' . $hemo_sons . '% من الأبناء الذكور. مراجعة طبيب اضطرابات التخثر ضرورية.</div>';

        if ($has_rh) echo '<div class="rec-item danger">🧪 <strong>عامل Rh:</strong> تعارض. يجب تلقّي حقنة Anti-D بعد كل ولادة ومتابعة منتظمة مع طبيب نساء.</div>';

        if ($is_rel) echo '<div class="rec-item warning">👨‍👩‍👧 <strong>قرابة الزوجين:</strong> يُنصح بعمل Carrier Screening Panel شامل يغطي أكثر من 100 مرض وراثي.</div>';

        echo '<div class="rec-item">🏥 <strong>فحوصات مقترحة:</strong> الثلاسيميا + المنجلي (إلزامي) — عامل Rh — الكبد B وC — السكري والضغط — استشارة طبيب وراثة عند وجود تاريخ عائلي.</div>';
        ?>
    </div>

    <?php if (!empty($notes)): ?>
    <!-- ملاحظات الأطباء -->
    <div class="rpt-section">
        <div class="rpt-section-title">👨‍⚕️ ملاحظات الأطباء</div>
        <?php foreach ($notes as $note): ?>
        <div class="note-item">
            <div class="note-meta">👨‍⚕️ <strong><?= htmlspecialchars($note['doctor_name']) ?></strong> · <?= substr($note['created_at'],0,16) ?></div>
            <div class="note-text"><?= htmlspecialchars($note['note']) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Footer -->
    <div class="rpt-footer">
        <span>منصة التنبؤ الصحي والجيني للأبناء قبل الزواج</span>
        <span>⚕️ للاستشارة الطبية فقط — لا يُغني عن مراجعة طبيب متخصص</span>
        <span>© <?= date('Y') ?></span>
    </div>

</div>

<script>
// طباعة تلقائية عند فتح الصفحة إذا كان المستخدم جاء من نتائج التحليل
if (document.referrer.includes('result.php')) {
    // لا نطبع تلقائياً، ندع المستخدم يقرر
}
</script>
</body>
</html>
