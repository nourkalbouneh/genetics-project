<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';
require_once 'backend/AnalysisResult.php';

Auth::start();
Auth::requireLogin('/وراثه/login.php');

$userName   = Auth::name();
$userRole   = Auth::role();
$activePage = 'compare';

$database = new Database();
$db = $database->connect();
$analyses = [];
if ($db) {
    $analysisResult = new AnalysisResult($db);
    $analyses = Auth::canSeeAll()
        ? $analysisResult->getAll()
        : $analysisResult->getAllByAccountId(Auth::id());
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مقارنة التحليلات — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
  
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">&#9878; مقارنة التحليلات</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip">&#128100; <?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>
        <main class="app-main">

            <?php if (empty($analyses)): ?>
            <div class="empty-state">
                <div style="font-size:3rem">&#128202;</div>
                <h3>لا توجد تحليلات بعد</h3>
                <p>قم بإجراء تحليلين على الأقل لتتمكن من المقارنة</p>
                <a href="index.php" class="btn-action btn-blue">&#65291; تحليل جديد</a>
            </div>
            <?php else: ?>

            <div class="compare-selectors">
                <div class="compare-select-box">
                    <label>&#128203; التحليل الأول</label>
                    <select id="analysis1" onchange="updateCompare()">
                        <option value="">-- اختر تحليل --</option>
                        <?php foreach ($analyses as $a): ?>
                        <option value="<?= (int)$a['id'] ?>">تحليل #<?= (int)$a['id'] ?> &mdash; <?= htmlspecialchars(substr($a['created_at'] ?? '', 0, 10)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="compare-vs">VS</div>
                <div class="compare-select-box">
                    <label>&#128203; التحليل الثاني</label>
                    <select id="analysis2" onchange="updateCompare()">
                        <option value="">-- اختر تحليل --</option>
                        <?php foreach ($analyses as $a): ?>
                        <option value="<?= (int)$a['id'] ?>">تحليل #<?= (int)$a['id'] ?> &mdash; <?= htmlspecialchars(substr($a['created_at'] ?? '', 0, 10)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div id="compareResult" style="display:none"></div>

            <?php endif; ?>

        </main>
        <footer class="app-footer">منصة التنبؤ الصحي والجيني للأبناء قبل الزواج &mdash; جميع الحقوق محفوظة &copy; <?= date('Y') ?> &nbsp;|&nbsp; <a href="about.php">عن المنصة</a> &nbsp;|&nbsp; <a href="contact.php">تواصل معنا</a></footer>
    </div>
</div>

<?php if (!empty($analyses)): ?>
<script>
var analysesData = <?= json_encode($analyses, JSON_UNESCAPED_UNICODE) ?>;

function findAnalysis(id) {
    return analysesData.find(function(a) { return String(a.id) === String(id); });
}

/**
 * Determine cell class based on the field and value.
 * Returns 'cell-good', 'cell-bad', 'cell-warn', or 'cell-neutral'.
 */
function rateCell(field, value) {
    if (!value) return 'cell-neutral';
    var v = value.toString().toLowerCase();

    // Risk level
    if (field === 'genetic_risk') {
        if (v.indexOf('منخفض') !== -1) return 'cell-good';
        if (v.indexOf('متوسط') !== -1) return 'cell-warn';
        if (v.indexOf('مرتفع') !== -1) return 'cell-bad';
    }

    // Compatibility
    if (field === 'compatibility') {
        if (v.indexOf('متوافق') !== -1 && v.indexOf('غير') === -1) return 'cell-good';
        if (v.indexOf('غير متوافق') !== -1 || v.indexOf('خطر') !== -1) return 'cell-bad';
        if (v.indexOf('جزئي') !== -1) return 'cell-warn';
    }

    // Rh incompatibility
    if (field === 'rh_incompatibility') {
        if (v.indexOf('لا يوجد خطر') !== -1 || v.indexOf('متوافق') !== -1) return 'cell-good';
        if (v.indexOf('خطر') !== -1 || v.indexOf('غير') !== -1) return 'cell-bad';
    }

    // Disease risks (thalassemia, sickle cell, color blindness, hemophilia)
    if (field === 'thalassemia_risk' || field === 'sickle_cell_risk' ||
        field === 'color_blindness_risk' || field === 'hemophilia_risk') {
        if (v.indexOf('سليم %100') !== -1 || v === 'سليم' || v.indexOf('لا يوجد') !== -1) return 'cell-good';
        if (v.indexOf('مصاب') !== -1) {
            // Extract affected percentage
            var match = v.match(/مصاب %(\d+)/);
            if (match) {
                var pct = parseInt(match[1]);
                if (pct === 0) return 'cell-good';
                if (pct <= 25) return 'cell-warn';
                return 'cell-bad';
            }
            return 'cell-bad';
        }
        if (v.indexOf('ناقل') !== -1) return 'cell-warn';
        return 'cell-good';
    }

    // Consanguinity
    if (field === 'consanguinity_warning') {
        if (v.indexOf('لا') !== -1 || v === '' || v === 'null') return 'cell-good';
        return 'cell-bad';
    }

    return 'cell-neutral';
}

function esc(str) {
    if (str === null || str === undefined) return '—';
    var div = document.createElement('div');
    div.textContent = String(str);
    return div.innerHTML;
}

function updateCompare() {
    var sel1 = document.getElementById('analysis1').value;
    var sel2 = document.getElementById('analysis2').value;
    var wrap = document.getElementById('compareResult');

    if (!sel1 || !sel2) {
        wrap.style.display = 'none';
        return;
    }

    var a1 = findAnalysis(sel1);
    var a2 = findAnalysis(sel2);

    if (!a1 || !a2) {
        wrap.style.display = 'none';
        return;
    }

    var html = '';

    // Warning if same analysis
    if (sel1 === sel2) {
        html += '<div class="same-warning">&#9888; لقد اخترت نفس التحليل في الطرفين. اختر تحليلين مختلفين للمقارنة.</div>';
    }

    // Define the fields to compare
    var fields = [
        { section: 'البيانات الأساسية' },
        { key: 'father_blood_type',      label: 'فصيلة دم الأب' },
        { key: 'mother_blood_type',      label: 'فصيلة دم الأم' },
        { key: 'region',                 label: 'المنطقة' },
        { key: 'is_relatives',           label: 'زواج أقارب', format: function(v) { return v == 1 ? 'نعم' : 'لا'; } },
        { section: 'الأمراض الوراثية' },
        { key: 'thalassemia_risk',       label: 'خطر الثلاسيميا' },
        { key: 'sickle_cell_risk',       label: 'خطر فقر الدم المنجلي' },
        { key: 'color_blindness_risk',   label: 'عمى الألوان' },
        { key: 'hemophilia_risk',        label: 'الهيموفيليا' },
        { section: 'عامل Rh والتوافق' },
        { key: 'rh_incompatibility',     label: 'عامل Rh' },
        { key: 'rh_children',           label: 'Rh للأبناء المتوقع' },
        { key: 'predicted_blood_types',  label: 'فصائل الدم المتوقعة' },
        { section: 'الصفات المتوقعة' },
        { key: 'predicted_eye_color',    label: 'لون العيون المتوقع' },
        { key: 'eye_probabilities',      label: 'احتمالات لون العيون' },
        { section: 'التقييم العام' },
        { key: 'genetic_risk',          label: 'مستوى الخطر' },
        { key: 'compatibility',          label: 'التوافق' },
        { key: 'consanguinity_warning',  label: 'تحذير زواج الأقارب' },
        { key: 'created_at',            label: 'تاريخ التحليل', format: function(v) { return v ? v.substring(0, 16) : '—'; } }
    ];

    html += '<div class="compare-table-wrap"><table class="compare-table">';
    html += '<thead><tr>';
    html += '<th>الحقل</th>';
    html += '<th class="col-a1">التحليل #' + esc(a1.id) + '</th>';
    html += '<th class="col-a2">التحليل #' + esc(a2.id) + '</th>';
    html += '</tr></thead><tbody>';

    for (var i = 0; i < fields.length; i++) {
        var f = fields[i];

        // Section header
        if (f.section) {
            html += '<tr class="section-row"><td colspan="3">' + esc(f.section) + '</td></tr>';
            continue;
        }

        var v1 = a1[f.key];
        var v2 = a2[f.key];

        // Apply formatter if exists
        var d1 = f.format ? f.format(v1) : (v1 || '—');
        var d2 = f.format ? f.format(v2) : (v2 || '—');

        var c1 = rateCell(f.key, v1);
        var c2 = rateCell(f.key, v2);

        var isDiff = (String(v1) !== String(v2)) ? ' row-diff' : '';

        html += '<tr class="' + isDiff + '">';
        html += '<td class="field-label">' + esc(f.label) + '</td>';
        html += '<td class="' + c1 + '">' + esc(d1) + '</td>';
        html += '<td class="' + c2 + '">' + esc(d2) + '</td>';
        html += '</tr>';
    }

    html += '</tbody></table></div>';

    wrap.innerHTML = html;
    wrap.style.display = 'block';
}
</script>
<?php endif; ?>

</body>
</html>
