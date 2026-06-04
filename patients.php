<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';
require_once 'backend/AnalysisResult.php';
Auth::start();
Auth::requireLogin('/وراثه/login.php');

// فقط الأطباء
if (!Auth::isDoctorOnly()) {
    header('Location: dashboard.php');
    exit;
}

$userName = Auth::name();
$userRole = Auth::role();
$activePage = 'patients';
$db = (new Database())->connect();

// All patients with their latest analysis
$patients = $db->query("
    SELECT
        a.id AS account_id,
        a.name,
        a.email,
        a.created_at AS registered_at,
        COUNT(ar.id) AS analysis_count,
        MAX(ar.created_at) AS last_analysis,
        GROUP_CONCAT(DISTINCT ar.genetic_risk SEPARATOR ', ') AS risks
    FROM Accounts a
    LEFT JOIN Users u ON u.account_id = a.id
    LEFT JOIN AnalysisResults ar ON ar.user_id = u.id
    WHERE a.role = 'user'
    GROUP BY a.id
    ORDER BY last_analysis DESC
")->fetchAll(PDO::FETCH_ASSOC);

// Statistics
$totalPatients = count($patients);
$totalAnalyses = array_sum(array_column($patients, 'analysis_count'));
$highRiskCount = count(array_filter($patients, fn($p) => str_contains($p['risks'] ?? '', 'مرتفع')));

// All analyses grouped by account
$allAnalyses = $db->query("
    SELECT ar.id, ar.genetic_risk, ar.compatibility, ar.created_at,
           u.father_blood_type, u.mother_blood_type, u.account_id
    FROM AnalysisResults ar
    LEFT JOIN Users u ON ar.user_id = u.id
    WHERE u.account_id IS NOT NULL
    ORDER BY ar.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المرضى — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <style>
        .patients-header { margin-bottom: 1.2rem; }
        .patients-header h2 { font-size: 1.5rem; color: #1a3a5c; margin: 0; }

        .patients-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .pstat-card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(0,0,0,.07);
            padding: 1.2rem 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .pstat-icon {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.4rem;
            flex-shrink: 0;
        }
        .pstat-icon.blue  { background: #e8f0fe; }
        .pstat-icon.green { background: #e6f4ea; }
        .pstat-icon.red   { background: #fce8e6; }
        .pstat-num { font-size: 1.8rem; font-weight: 800; color: #1a3a5c; line-height: 1; }
        .pstat-lbl { font-size: .85rem; color: #888; margin-top: .2rem; }

        .filter-bar {
            display: flex;
            align-items: center;
            gap: .8rem;
            background: #fff;
            border-radius: 12px;
            padding: .8rem 1.2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,.06);
            margin-bottom: 1.2rem;
            flex-wrap: wrap;
        }
        .filter-label { font-weight: 700; color: #444; white-space: nowrap; }
        .filter-bar input[type=text] {
            flex: 1; min-width: 180px;
            padding: .5rem .9rem;
            border: 1.5px solid #dde3ec;
            border-radius: 8px;
            font-size: .95rem;
            font-family: inherit;
        }
        .filter-bar input[type=text]:focus { border-color: #2e74b5; outline: none; }
        .filter-bar select {
            padding: .5rem .9rem;
            border: 1.5px solid #dde3ec;
            border-radius: 8px;
            font-size: .9rem;
            font-family: inherit;
            background: #fafbfc;
        }

        .patients-table-wrap {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(0,0,0,.07);
            overflow: hidden;
        }
        .patients-table {
            width: 100%;
            border-collapse: collapse;
            font-size: .92rem;
        }
        .patients-table thead tr {
            background: #f0f4f8;
        }
        .patients-table th {
            padding: .85rem 1rem;
            text-align: right;
            font-weight: 700;
            color: #1a3a5c;
            font-size: .85rem;
            white-space: nowrap;
            border-bottom: 2px solid #e2e8f0;
        }
        .patients-table td {
            padding: .8rem 1rem;
            border-bottom: 1px solid #f0f4f8;
            color: #333;
            vertical-align: middle;
        }
        .patient-row { cursor: pointer; transition: background .15s; }
        .patient-row:hover { background: #f8faff; }
        .patient-row.active-row { background: #eef4ff; }
        .patient-name  { font-weight: 700; color: #1a3a5c; }
        .patient-email { color: #666; font-size: .85rem; }

        .risk-badge {
            display: inline-block;
            padding: .25rem .75rem;
            border-radius: 999px;
            font-size: .8rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .risk-high   { background: #fce8e6; color: #c0392b; }
        .risk-medium { background: #fef3cd; color: #856404; }
        .risk-low    { background: #e6f4ea; color: #1e7e34; }
        .risk-none   { background: #f0f0f0; color: #888; }

        .btn-toggle {
            background: #1a3a5c;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: .4rem .9rem;
            font-size: .82rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            transition: background .15s;
            white-space: nowrap;
        }
        .btn-toggle:hover { background: #2e74b5; }
        .btn-toggle.open  { background: #555; }
        .no-analyses { color: #aaa; font-size: .82rem; }

        /* صف التفاصيل */
        .patient-detail td { padding: 0; background: #f7f9fc; }
        .detail-inner { padding: 1rem 1.5rem 1.5rem; }
        .detail-title {
            font-weight: 700;
            color: #1a3a5c;
            margin-bottom: .8rem;
            font-size: .95rem;
        }
        .detail-table {
            width: 100%;
            border-collapse: collapse;
            font-size: .85rem;
            background: #fff;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 1px 6px rgba(0,0,0,.06);
        }
        .detail-table th {
            background: #eef2f8;
            padding: .6rem .9rem;
            text-align: right;
            font-weight: 700;
            color: #1a3a5c;
            white-space: nowrap;
            border-bottom: 1px solid #dde3ec;
        }
        .detail-table td {
            padding: .65rem .9rem;
            border-bottom: 1px solid #f0f4f8;
            color: #444;
        }
        .detail-table tr:last-child td { border-bottom: none; }

        .btn-view {
            background: #2e74b5;
            color: #fff;
            border: none;
            border-radius: 7px;
            padding: .35rem .8rem;
            font-size: .8rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            white-space: nowrap;
            font-family: inherit;
        }
        .btn-view:hover { background: #1a5376; color: #fff; }
        .btn-note {
            background: #f5f5f5;
            color: #444;
            border: 1px solid #ddd;
            border-radius: 7px;
            padding: .35rem .8rem;
            font-size: .8rem;
            cursor: pointer;
            font-family: inherit;
            white-space: nowrap;
        }
        .btn-note:hover { background: #e8f4fd; border-color: #2e74b5; color: #2e74b5; }
        .note-saved {
            color: #1e7e34;
            font-size: .8rem;
            font-weight: 700;
            margin-right: .4rem;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 12px rgba(0,0,0,.07);
        }
        .empty-state .big-icon { font-size: 3.5rem; margin-bottom: 1rem; }
        .empty-state h3 { color: #1a3a5c; margin-bottom: .5rem; }
        .empty-state p  { color: #888; max-width: 420px; margin: 0 auto; line-height: 1.7; }

        @media (max-width: 768px) {
            .patients-stats { grid-template-columns: 1fr; }
            .patients-table th:nth-child(3),
            .patients-table td:nth-child(3),
            .patients-table th:nth-child(4),
            .patients-table td:nth-child(4) { display: none; }
        }
    </style>
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">🏥 إدارة المرضى</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip">👤 <?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>
        <main class="app-main">

            <div class="patients-header">
                <h2>🏥 <span>إدارة المرضى والتحليلات</span></h2>
            </div>

            <!-- بطاقات الإحصاء -->
            <div class="patients-stats">
                <div class="pstat-card">
                    <div class="pstat-icon blue">👥</div>
                    <div>
                        <div class="pstat-num"><?= $totalPatients ?></div>
                        <div class="pstat-lbl">إجمالي المرضى</div>
                    </div>
                </div>
                <div class="pstat-card">
                    <div class="pstat-icon green">🧬</div>
                    <div>
                        <div class="pstat-num"><?= $totalAnalyses ?></div>
                        <div class="pstat-lbl">إجمالي التحليلات</div>
                    </div>
                </div>
                <div class="pstat-card">
                    <div class="pstat-icon red">⚠️</div>
                    <div>
                        <div class="pstat-num"><?= $highRiskCount ?></div>
                        <div class="pstat-lbl">مرضى بخطر مرتفع</div>
                    </div>
                </div>
            </div>

            <!-- شريط البحث والتصفية -->
            <div class="filter-bar">
                <span class="filter-label">🔍 تصفية:</span>
                <input type="text" id="searchInput" placeholder="ابحث بالاسم أو البريد الإلكتروني..." onkeyup="filterPatients()">
                <select id="riskFilter" onchange="filterPatients()">
                    <option value="">كل المستويات</option>
                    <option value="مرتفع">خطر مرتفع</option>
                    <option value="متوسط">متوسط</option>
                    <option value="منخفض">منخفض</option>
                </select>
            </div>

            <?php if ($totalPatients === 0): ?>
            <!-- حالة فارغة -->
            <div class="empty-state">
                <div class="big-icon">👥</div>
                <h3>لا يوجد مرضى مسجلون بعد</h3>
                <p>عندما يقوم المرضى بالتسجيل وإجراء تحليلاتهم الجينية، ستظهر بياناتهم هنا لتتمكن من متابعتها وإدارتها.</p>
            </div>
            <?php else: ?>
            <!-- جدول المرضى -->
            <div class="patients-table-wrap">
                <table class="patients-table" id="patientsTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>اسم المريض</th>
                            <th>البريد الإلكتروني</th>
                            <th>تاريخ التسجيل</th>
                            <th>عدد التحليلات</th>
                            <th>مستوى الخطر</th>
                            <th>آخر تحليل</th>
                            <th>الإجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($patients as $i => $p):
                        $aid = (int)$p['account_id'];
                        $risks = $p['risks'] ?? '';
                        $riskClass = 'none';
                        $riskLabel = 'لا يوجد';
                        if (str_contains($risks, 'مرتفع')) {
                            $riskClass = 'high'; $riskLabel = 'مرتفع';
                        } elseif (str_contains($risks, 'متوسط')) {
                            $riskClass = 'medium'; $riskLabel = 'متوسط';
                        } elseif (str_contains($risks, 'منخفض')) {
                            $riskClass = 'low'; $riskLabel = 'منخفض';
                        }
                        $lastDate = $p['last_analysis'] ? substr($p['last_analysis'], 0, 16) : '---';
                        $regDate  = substr($p['registered_at'] ?? '', 0, 10);
                    ?>
                        <tr class="patient-row" data-id="<?= $aid ?>" data-name="<?= htmlspecialchars($p['name']) ?>" data-email="<?= htmlspecialchars($p['email']) ?>" data-risk="<?= htmlspecialchars($risks) ?>" onclick="togglePatientDetail(this, <?= $aid ?>)">
                            <td><?= $i + 1 ?></td>
                            <td class="patient-name"><?= htmlspecialchars($p['name']) ?></td>
                            <td class="patient-email"><?= htmlspecialchars($p['email']) ?></td>
                            <td><?= htmlspecialchars($regDate) ?></td>
                            <td><strong><?= (int)$p['analysis_count'] ?></strong></td>
                            <td><span class="risk-badge risk-<?= $riskClass ?>"><?= $riskLabel ?></span></td>
                            <td><?= htmlspecialchars($lastDate) ?></td>
                            <td>
                                <?php if ((int)$p['analysis_count'] > 0): ?>
                                <button class="btn-toggle" id="btn-<?= $aid ?>">عرض &#x25BC;</button>
                                <?php else: ?>
                                <span class="no-analyses">لا توجد تحليلات</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr class="patient-detail" id="detail-<?= $aid ?>" style="display:none">
                            <td colspan="8">
                                <div class="detail-inner" id="detail-inner-<?= $aid ?>">
                                    <!-- يتم ملؤه بـ JavaScript -->
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>

        </main>
        <footer class="app-footer">منصة التنبؤ الصحي والجيني للأبناء قبل الزواج — جميع الحقوق محفوظة &copy; <?= date('Y') ?> &nbsp;|&nbsp; <a href="about.php">عن المنصة</a> &nbsp;|&nbsp; <a href="contact.php">تواصل معنا</a></footer>
    </div>
</div>

<script>
// بناء خريطة التحليلات لكل حساب
var analysesMap = {};
<?php foreach ($allAnalyses as $a): ?>
if (!analysesMap[<?= (int)($a['account_id'] ?? 0) ?>]) analysesMap[<?= (int)($a['account_id'] ?? 0) ?>] = [];
analysesMap[<?= (int)($a['account_id'] ?? 0) ?>].push({
    id: <?= (int)$a['id'] ?>,
    risk: '<?= addslashes($a['genetic_risk'] ?? '') ?>',
    compat: '<?= addslashes($a['compatibility'] ?? '') ?>',
    date: '<?= substr($a['created_at'] ?? '', 0, 16) ?>',
    fbt: '<?= addslashes($a['father_blood_type'] ?? '') ?>',
    mbt: '<?= addslashes($a['mother_blood_type'] ?? '') ?>'
});
<?php endforeach; ?>

function riskBadgeHTML(risk) {
    if (!risk) return '<span class="risk-badge risk-none">غير محدد</span>';
    if (risk.indexOf('مرتفع') !== -1) return '<span class="risk-badge risk-high">' + risk + '</span>';
    if (risk.indexOf('متوسط') !== -1) return '<span class="risk-badge risk-medium">' + risk + '</span>';
    return '<span class="risk-badge risk-low">' + risk + '</span>';
}

function togglePatientDetail(rowEl, accountId) {
    var detailRow = document.getElementById('detail-' + accountId);
    var btn = document.getElementById('btn-' + accountId);
    if (!detailRow || !btn) return;

    var isVisible = detailRow.style.display !== 'none';

    // إغلاق جميع الصفوف المفتوحة أولاً
    document.querySelectorAll('.patient-detail').forEach(function(d) {
        d.style.display = 'none';
    });
    document.querySelectorAll('.patient-row').forEach(function(r) {
        r.classList.remove('active-row');
    });
    document.querySelectorAll('.btn-toggle').forEach(function(b) {
        b.classList.remove('open');
        b.innerHTML = 'عرض &#x25BC;';
    });

    if (!isVisible) {
        detailRow.style.display = '';
        rowEl.classList.add('active-row');
        btn.classList.add('open');
        btn.innerHTML = 'إخفاء &#x25B2;';

        // بناء المحتوى
        var analyses = analysesMap[accountId] || [];
        var inner = document.getElementById('detail-inner-' + accountId);

        if (analyses.length === 0) {
            inner.innerHTML = '<p class="no-analyses" style="text-align:center;padding:1rem;">لا توجد تحليلات لهذا المريض.</p>';
            return;
        }

        var html = '<div class="detail-title">🧬 تحليلات المريض (' + analyses.length + ' تحليل)</div>';
        html += '<table class="detail-table"><thead><tr>';
        html += '<th>#</th><th>التاريخ</th><th>فصيلة دم الأب</th><th>فصيلة دم الأم</th><th>الخطر الجيني</th><th>التوافق</th><th>التفاصيل</th><th>ملاحظة</th>';
        html += '</tr></thead><tbody>';

        analyses.forEach(function(a, idx) {
            var compatShort = a.compat.length > 35 ? a.compat.substring(0, 35) + '...' : (a.compat || '---');
            html += '<tr>';
            html += '<td>' + (idx + 1) + '</td>';
            html += '<td>' + (a.date || '---') + '</td>';
            html += '<td>🩸 ' + (a.fbt || '?') + '</td>';
            html += '<td>🩸 ' + (a.mbt || '?') + '</td>';
            html += '<td>' + riskBadgeHTML(a.risk) + '</td>';
            html += '<td style="font-size:.77rem;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="' + a.compat.replace(/"/g, '&quot;') + '">' + compatShort + '</td>';
            html += '<td><a href="result.php?id=' + a.id + '" class="btn-view">عرض الكامل ←</a></td>';
            html += '<td><button class="btn-note" onclick="event.stopPropagation(); addNote(' + a.id + ', this)">📝 إضافة ملاحظة</button></td>';
            html += '</tr>';
        });

        html += '</tbody></table>';
        inner.innerHTML = html;
    }
}

function addNote(analysisId, btnEl) {
    var note = prompt('أدخل ملاحظة الطبيب لهذا التحليل:');
    if (!note || !note.trim()) return;

    btnEl.disabled = true;
    btnEl.textContent = '...';

    var fd = new FormData();
    fd.append('analysis_id', analysisId);
    fd.append('note', note.trim());

    fetch('backend/save_note.php', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.ok) {
                var msg = document.createElement('span');
                msg.className = 'note-saved';
                msg.textContent = 'تم الحفظ ✓';
                btnEl.parentNode.insertBefore(msg, btnEl.nextSibling);
                btnEl.textContent = '📝 تم';
                btnEl.disabled = false;
                setTimeout(function() {
                    if (msg.parentNode) msg.parentNode.removeChild(msg);
                    btnEl.textContent = '📝 إضافة ملاحظة';
                }, 3000);
            } else {
                alert(data.error || 'حدث خطأ أثناء حفظ الملاحظة');
                btnEl.disabled = false;
                btnEl.textContent = '📝 إضافة ملاحظة';
            }
        })
        .catch(function() {
            alert('خطأ في الاتصال بالخادم');
            btnEl.disabled = false;
            btnEl.textContent = '📝 إضافة ملاحظة';
        });
}

function filterPatients() {
    var search = document.getElementById('searchInput').value.trim().toLowerCase();
    var riskF  = document.getElementById('riskFilter').value;

    var rows = document.querySelectorAll('#patientsTable tbody tr.patient-row');
    rows.forEach(function(row) {
        var name  = (row.getAttribute('data-name') || '').toLowerCase();
        var email = (row.getAttribute('data-email') || '').toLowerCase();
        var risk  = row.getAttribute('data-risk') || '';
        var id    = row.getAttribute('data-id');

        var matchSearch = !search || name.indexOf(search) !== -1 || email.indexOf(search) !== -1;
        var matchRisk   = !riskF || risk.indexOf(riskF) !== -1;

        var show = matchSearch && matchRisk;
        row.style.display = show ? '' : 'none';

        // إخفاء صف التفاصيل أيضاً إذا تمت التصفية
        var detailRow = document.getElementById('detail-' + id);
        if (detailRow && !show) {
            detailRow.style.display = 'none';
            row.classList.remove('active-row');
            var btn = document.getElementById('btn-' + id);
            if (btn) {
                btn.classList.remove('open');
                btn.innerHTML = 'عرض &#x25BC;';
            }
        }
    });
}
</script>
</body>
</html>
