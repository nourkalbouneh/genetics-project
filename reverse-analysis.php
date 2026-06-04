<?php
require_once 'backend/Auth.php';
require_once 'backend/GeneticAnalysis.php';
Auth::start();
Auth::requireLogin('/وراثه/login.php');

$userName   = Auth::name();
$userRole   = Auth::role();
$activePage = 'reverse';

$mode          = $_POST['mode']         ?? 'father';
$known_blood   = $_POST['known_blood']  ?? '';
$known_eye     = $_POST['known_eye']    ?? '';
$known_hair    = $_POST['known_hair']   ?? '';
$known_tha     = $_POST['known_tha']    ?? '';
$known_sic     = $_POST['known_sic']    ?? '';
$known_cb      = $_POST['known_cb']     ?? '';
$known_hemo    = $_POST['known_hemo']   ?? '';
$child_blood   = $_POST['child_blood']  ?? '';
$child_eye     = $_POST['child_eye']    ?? '';
$child_hair    = $_POST['child_hair']   ?? '';
$child_sex     = $_POST['child_sex']    ?? '';
$child_tha     = $_POST['child_tha']    ?? '';
$child_sic     = $_POST['child_sic']    ?? '';
$child_cb      = $_POST['child_cb']     ?? '';
$child_hemo    = $_POST['child_hemo']   ?? '';

$bloodCandidates = [];
$eyeCandidates   = [];
$hairCandidates  = [];
$thaCandidates   = [];
$sicCandidates   = [];
$cbCandidates    = [];
$hemoCandidates  = [];
$ran = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $known_blood && $child_blood) {
    $ran = true;
    $bloodCandidates = GeneticAnalysis::inferParentBlood($known_blood, $child_blood);
    if ($known_eye && $child_eye)
        $eyeCandidates = GeneticAnalysis::inferParentEye($known_eye, $child_eye);
    if ($known_hair && $child_hair)
        $hairCandidates = GeneticAnalysis::inferParentHair($known_hair, $child_hair);
    if ($known_tha && $child_tha)
        $thaCandidates = GeneticAnalysis::inferParentRecessive($known_tha, $child_tha);
    if ($known_sic && $child_sic)
        $sicCandidates = GeneticAnalysis::inferParentRecessive($known_sic, $child_sic);
    if ($known_cb && $child_cb && $child_sex)
        $cbCandidates = GeneticAnalysis::inferParentXLinked($known_cb, $child_sex, $child_cb, $mode);
    if ($known_hemo && $child_hemo && $child_sex)
        $hemoCandidates = GeneticAnalysis::inferParentXLinked($known_hemo, $child_sex, $child_hemo, $mode);
}

$bloodTypes   = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
$eyeOpts      = ['brown'=>'بني','hazel'=>'بندقي','green'=>'أخضر','blue'=>'أزرق','gray'=>'رمادي','amber'=>'كهرماني'];
$hairOpts     = ['black'=>'أسود','brown'=>'بني','dark_brown'=>'بني داكن','blonde'=>'أشقر','red'=>'أحمر','gray'=>'رمادي','white'=>'أبيض'];
$recessOpts   = ['normal'=>'سليم','carrier'=>'ناقل','affected'=>'مصاب'];
$xFatherOpts  = ['normal'=>'سليم','affected'=>'مصاب'];
$xMotherOpts  = ['normal'=>'سليمة','carrier'=>'ناقلة','affected'=>'مصابة'];
$childSexOpts = ['male'=>'ذكر','female'=>'أنثى'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الاستدلال العكسي — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
 
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">🔁 الاستدلال العكسي</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip">👤 <?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>

        <main class="app-main">
            <div class="rev-hero">
                <h1>🔁 الاستدلال العكسي للأبوين</h1>
                <p>أدخل جينات أحد الأبوين والطفل، وسيستنتج النظام الفصائل المحتملة للأبوين الآخر</p>
                <div class="rev-mode-pills">
                    <button class="rev-mode-pill <?= $mode==='father' ? 'active' : '' ?>" onclick="setMode('father')">👨 استنتاج الأب (من الأم + الطفل)</button>
                    <button class="rev-mode-pill <?= $mode==='mother' ? 'active' : '' ?>" onclick="setMode('mother')">👩 استنتاج الأم (من الأب + الطفل)</button>
                </div>
            </div>

            <div class="medical-disclaimer">
                ⚕️ <strong>تنبيه:</strong> هذه الميزة استدلالية مبنية على قواعد الوراثة المندلية، وهي
                ليست بديلاً عن فحص الـDNA المخبري في حالات إثبات الأبوة. الاستخدام لأغراض تعليمية وبحثية فقط.
            </div>

            <form method="POST" action="reverse-analysis.php">
                <input type="hidden" name="mode" id="modeInput" value="<?= htmlspecialchars($mode) ?>">

                <div class="rev-form-card">
                    <h2 id="parentTitle"><?= $mode==='father' ? '👩 بيانات الأم المعروفة' : '👨 بيانات الأب المعروف' ?></h2>
                    <div class="rev-grid">
                        <div class="rev-field">
                            <label>فصيلة الدم <span class="req-mark">*</span></label>
                            <select name="known_blood" required>
                                <option value="">— اختر —</option>
                                <?php foreach ($bloodTypes as $bt): ?>
                                <option value="<?= $bt ?>" <?= $known_blood===$bt?'selected':'' ?>><?= $bt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="rev-field">
                            <label>لون العيون <small>(اختياري)</small></label>
                            <div class="color-select-wrap" data-type="eye">
                            <select name="known_eye">
                                <option value="">— لا يهم —</option>
                                <?php foreach ($eyeOpts as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $known_eye===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                            </div>
                        </div>
                        <div class="rev-field">
                            <label>لون الشعر <small>(اختياري)</small></label>
                            <div class="color-select-wrap" data-type="hair">
                            <select name="known_hair">
                                <option value="">— لا يهم —</option>
                                <?php foreach ($hairOpts as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $known_hair===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                            </div>
                        </div>
                        <div class="rev-field">
                            <label>الثلاسيميا <small>(اختياري)</small></label>
                            <select name="known_tha">
                                <option value="">— لا يهم —</option>
                                <?php foreach ($recessOpts as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $known_tha===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="rev-field">
                            <label>فقر الدم المنجلي <small>(اختياري)</small></label>
                            <select name="known_sic">
                                <option value="">— لا يهم —</option>
                                <?php foreach ($recessOpts as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $known_sic===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="rev-field">
                            <label>عمى الألوان <small>(ذكر: سليم أو مصاب)</small></label>
                            <select name="known_cb">
                                <option value="">— لا يهم —</option>
                                <?php
                                $cbKnownOpts = $mode==='mother' ? $xFatherOpts : $xMotherOpts;
                                foreach ($cbKnownOpts as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $known_cb===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="rev-field">
                            <label>الهيموفيليا <small>(ذكر: سليم أو مصاب)</small></label>
                            <select name="known_hemo">
                                <option value="">— لا يهم —</option>
                                <?php foreach ($cbKnownOpts as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $known_hemo===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="rev-form-card">
                    <h2>👶 بيانات الطفل</h2>
                    <div class="rev-grid">
                        <div class="rev-field">
                            <label>فصيلة دم الطفل <span class="req-mark">*</span></label>
                            <select name="child_blood" required>
                                <option value="">— اختر —</option>
                                <?php foreach ($bloodTypes as $bt): ?>
                                <option value="<?= $bt ?>" <?= $child_blood===$bt?'selected':'' ?>><?= $bt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="rev-field">
                            <label>لون عيون الطفل <small>(اختياري)</small></label>
                            <div class="color-select-wrap" data-type="eye">
                            <select name="child_eye">
                                <option value="">— لا يهم —</option>
                                <?php foreach ($eyeOpts as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $child_eye===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                            </div>
                        </div>
                        <div class="rev-field">
                            <label>لون شعر الطفل <small>(اختياري)</small></label>
                            <div class="color-select-wrap" data-type="hair">
                            <select name="child_hair">
                                <option value="">— لا يهم —</option>
                                <?php foreach ($hairOpts as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $child_hair===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                            </div>
                        </div>
                        <div class="rev-field">
                            <label>جنس الطفل <small>(مطلوب للأمراض المرتبطة بـ X)</small></label>
                            <select name="child_sex">
                                <option value="">— اختر —</option>
                                <?php foreach ($childSexOpts as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $child_sex===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="rev-field">
                            <label>ثلاسيميا الطفل <small>(اختياري)</small></label>
                            <select name="child_tha">
                                <option value="">— لا يهم —</option>
                                <?php foreach ($recessOpts as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $child_tha===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="rev-field">
                            <label>فقر الدم المنجلي للطفل <small>(اختياري)</small></label>
                            <select name="child_sic">
                                <option value="">— لا يهم —</option>
                                <?php foreach ($recessOpts as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $child_sic===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="rev-field">
                            <label>عمى ألوان الطفل <small>(اختياري)</small></label>
                            <select name="child_cb">
                                <option value="">— لا يهم —</option>
                                <?php foreach ($recessOpts as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $child_cb===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="rev-field">
                            <label>هيموفيليا الطفل <small>(اختياري)</small></label>
                            <select name="child_hemo">
                                <option value="">— لا يهم —</option>
                                <?php foreach ($recessOpts as $k=>$v): ?>
                                <option value="<?= $k ?>" <?= $child_hemo===$k?'selected':'' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn-infer">
                        <span>🔬</span> استنتج الفصائل المحتملة
                        <span>←</span>
                    </button>
                </div>
            </form>

            <?php if ($ran): ?>
            <div class="rev-result-card">
                <h3>🩸 فصائل الدم المحتملة <?= $mode==='father'?'للأب':'للأم' ?> المجهول</h3>
                <?php if (!empty($bloodCandidates)): ?>
                <div class="candidate-grid">
                    <?php foreach ($bloodCandidates as $bt): ?>
                    <div class="candidate-chip"><?= htmlspecialchars($bt) ?></div>
                    <?php endforeach; ?>
                </div>
                <div class="info-box">
                    📚 الحساب وفق نظام ABO وقواعد Mendel: الطفل يأخذ أليلاً واحداً من كل والد.
                    أي فصيلة من القائمة أعلاه يمكنها — جينياً — أن تنتج طفلاً بفصيلة <strong><?= htmlspecialchars($child_blood) ?></strong>
                    عند والد <?= $mode==='father'?'الأم':'الأب' ?> بفصيلة <strong><?= htmlspecialchars($known_blood) ?></strong>.
                    <br><span style="font-size:.78rem;opacity:.85;">[مرجع: AABB Technical Manual, 20th ed.]</span>
                </div>
                <?php else: ?>
                <div class="empty-result">
                    🚫 لا توجد فصيلة دم متوافقة جينياً — هذا يعني تناقضاً وراثياً
                    (مثلاً: لا يمكن لأم O وأب O أن ينجبا طفلاً AB).
                </div>
                <?php endif; ?>

                <?php if (!empty($eyeCandidates)): ?>
                <h3 style="margin-top:1.6rem;">👁️ ألوان العيون المحتملة <?= $mode==='father'?'للأب':'للأم' ?> (مرتّبة بالأرجح)</h3>
                <div class="candidate-grid">
                    <?php
                    $eyeHex = ['بني'=>'#6D4C41','بندقي'=>'#A07515','أخضر'=>'#2E7D32','أزرق'=>'#1565C0'];
                    foreach ($eyeCandidates as $name => $pct):
                    ?>
                    <div class="candidate-chip eye">
                        <div style="width:18px;height:18px;border-radius:50%;background:<?= $eyeHex[$name]??'#888' ?>;border:2px solid rgba(0,0,0,.15);"></div>
                        <?= htmlspecialchars($name) ?>
                        <span class="candidate-pct"><?= $pct ?>% توافق</span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="info-box">
                    📚 النسبة هي احتمال أن يُنجب الوالد المعروف ووالد بهذا اللون طفلاً
                    بلون عيون <strong><?= htmlspecialchars($eyeOpts[$child_eye] ?? '') ?></strong>،
                    حسب نموذج Sturm-Larsson للسيادة الجزئية.
                </div>
                <?php endif; ?>

                <?php if (!empty($hairCandidates)): ?>
                <h3 style="margin-top:1.6rem;">💇 ألوان الشعر المحتملة <?= $mode==='father'?'للأب':'للأم' ?> (مرتّبة بالأرجح)</h3>
                <div class="candidate-grid">
                    <?php
                    $hairHex = ['أسود'=>'#1A1A1A','بني'=>'#5D3A1A','أشقر'=>'#D4A843','أحمر'=>'#B22222'];
                    foreach ($hairCandidates as $name => $pct):
                    ?>
                    <div class="candidate-chip eye">
                        <div style="width:18px;height:18px;border-radius:50%;background:<?= $hairHex[$name]??'#888' ?>;border:2px solid rgba(0,0,0,.15);"></div>
                        <?= htmlspecialchars($name) ?>
                        <span class="candidate-pct"><?= $pct ?>% توافق</span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="info-box">
                    📚 النسبة هي احتمال أن يُنجب الوالد المعروف ووالد بهذا اللون طفلاً
                    بلون شعر <strong><?= htmlspecialchars($hairOpts[$child_hair] ?? '') ?></strong>،
                    حسب نموذج Branicki 2011 للتنبؤ بلون الشعر.
                </div>
                <?php endif; ?>

                <?php
                $statusAr = ['normal'=>'سليم','carrier'=>'ناقل','affected'=>'مصاب'];
                $statusArF = ['normal'=>'سليمة','carrier'=>'ناقلة','affected'=>'مصابة'];
                $diseaseSets = [
                    ['candidates'=>$thaCandidates,  'title'=>'الثلاسيميا',        'icon'=>'🩸', 'isX'=>false],
                    ['candidates'=>$sicCandidates,   'title'=>'فقر الدم المنجلي', 'icon'=>'🔴', 'isX'=>false],
                    ['candidates'=>$cbCandidates,    'title'=>'عمى الألوان',       'icon'=>'👁️', 'isX'=>true],
                    ['candidates'=>$hemoCandidates,  'title'=>'الهيموفيليا',       'icon'=>'💉', 'isX'=>true],
                ];
                foreach ($diseaseSets as $ds):
                    if (empty($ds['candidates'])) continue;
                    $isInferFather = ($mode === 'father');
                    $useAr = ($ds['isX'] && $isInferFather) ? $statusAr : (($ds['isX'] && !$isInferFather) ? $statusArF : $statusAr);
                ?>
                <h3 style="margin-top:1.6rem;"><?= $ds['icon'] ?> <?= $ds['title'] ?> — الحالات المحتملة <?= $isInferFather?'للأب':'للأم' ?></h3>
                <div class="candidate-grid">
                    <?php
                    $stColor = ['سليم'=>'#2E7D32','سليمة'=>'#2E7D32','ناقل'=>'#E65100','ناقلة'=>'#E65100','مصاب'=>'#B71C1C','مصابة'=>'#B71C1C'];
                    foreach ($ds['candidates'] as $st):
                        $label = $useAr[$st] ?? $st;
                    ?>
                    <div class="candidate-chip" style="background:<?= $stColor[$label]??'#555' ?>1a;border-color:<?= $stColor[$label]??'#555' ?>44;">
                        <?= htmlspecialchars($label) ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>

                <?php
                $hasEmpty = (!empty($cbCandidates) && empty($cbCandidates)) || (!empty($hemoCandidates) && empty($hemoCandidates));
                if ((!$known_cb || !$child_cb || !$child_sex) && ($known_cb || $child_cb)):
                ?>
                <div class="info-box" style="margin-top:1rem;border-color:#d49a52;">
                    ⚠️ لاستنتاج الأمراض المرتبطة بالكروموسوم X (عمى الألوان / هيموفيليا) يجب تحديد جنس الطفل.
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </main>
        <footer class="app-footer">
            منصة التنبؤ الجيني &copy; <?= date('Y') ?> — الاستدلال العكسي لأغراض تعليمية فقط
        </footer>
    </div>
</div>

<script>
function setMode(m) {
    document.getElementById('modeInput').value = m;
    document.querySelectorAll('.rev-mode-pill').forEach(p => p.classList.remove('active'));
    event.currentTarget.classList.add('active');
    document.getElementById('parentTitle').innerHTML = m === 'father'
        ? '👩 بيانات الأم المعروفة' : '👨 بيانات الأب المعروف';
}
</script>
</body>
</html>
