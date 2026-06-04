<?php
// ============================================================
//  view_analysis.php — عرض وتأكيد التحليل الجيني (للطبيب)
// ============================================================
require_once 'backend/Database.php';
require_once 'backend/Auth.php';
require_once 'backend/AnalysisResult.php';

Auth::requireLogin();

$db         = (new Database())->connect();
$userName   = Auth::name();
$userRole   = Auth::role();
$activePage = 'analyses';

$analysis_id = (int)($_GET['id'] ?? 0);
if (!$analysis_id) { header('Location: dashboard.php'); exit; }

// ---- جلب بيانات التحليل ----
$stmt = $db->prepare("
    SELECT ar.*, u.father_blood_type, u.mother_blood_type,
           u.father_eye_color, u.mother_eye_color,
           u.father_hair_color, u.mother_hair_color,
           u.father_thalassemia, u.mother_thalassemia,
           u.father_sickle_cell, u.mother_sickle_cell,
           u.father_color_blind, u.mother_color_blind,
           u.father_hemophilia, u.mother_hemophilia,
           u.is_relatives, u.region, u.lifestyle,
           u.account_id,
           a.name AS patient_name, a.email AS patient_email
    FROM AnalysisResults ar
    JOIN Users u ON ar.user_id = u.id
    JOIN Accounts a ON u.account_id = a.id
    WHERE ar.id = ?
");
$stmt->execute([$analysis_id]);
$analysis = $stmt->fetch(PDO::FETCH_ASSOC);

// التحقق من الصلاحيات
if (!$analysis) { header('Location: dashboard.php'); exit; }
if (!Auth::canSeeAll() && $analysis['account_id'] !== Auth::id()) {
    header('Location: dashboard.php'); exit;
}

// ---- جلب ملاحظات الطبيب ----
$notes_stmt = $db->prepare("
    SELECT dn.*, a.name AS doctor_name
    FROM DoctorNotes dn
    JOIN Accounts a ON dn.doctor_id = a.id
    WHERE dn.analysis_id = ?
    ORDER BY dn.created_at DESC
");
$notes_stmt->execute([$analysis_id]);
$notes = $notes_stmt->fetchAll(PDO::FETCH_ASSOC);

// ---- إضافة ملاحظة جديدة ----
$note_success = '';
$note_error   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_note']) && Auth::isDoctor()) {
    $note_text = trim($_POST['note_text'] ?? '');
    if (!empty($note_text)) {
        $ins = $db->prepare("INSERT INTO DoctorNotes (analysis_id, doctor_id, note) VALUES (?, ?, ?)");
        if ($ins->execute([$analysis_id, Auth::id(), $note_text])) {
            $note_success = 'تمت إضافة الملاحظة بنجاح.';
            header("Location: view_analysis.php?id=$analysis_id&note=1");
            exit;
        } else {
            $note_error = 'فشل حفظ الملاحظة.';
        }
    } else {
        $note_error = 'الملاحظة لا يمكن أن تكون فارغة.';
    }
}

// ---- تحديد لون مستوى الخطر ----
function riskColor(float $risk): string {
    if ($risk >= 50) return '#e74c3c';
    if ($risk >= 25) return '#e67e22';
    if ($risk >= 10) return '#f1c40f';
    return '#27ae60';
}

function riskLabel(float $risk): string {
    if ($risk >= 50) return 'مرتفع';
    if ($risk >= 25) return 'متوسط';
    if ($risk >= 10) return 'منخفض';
    return 'منخفض جداً';
}

// فك JSON
$blood_probs = json_decode($analysis['predicted_blood_types'] ?? '[]', true) ?: [];
$eye_probs   = json_decode($analysis['eye_probabilities']     ?? '[]', true) ?: [];
$hair_probs  = json_decode($analysis['hair_probabilities']    ?? '[]', true) ?: [];

$diseases = [
    'thalassemia_risk'    => ['الثلاسيميا',         '🩸'],
    'sickle_cell_risk'    => ['فقر الدم المنجلي',   '🔴'],
    'color_blindness_risk'=> ['عمى الألوان',         '👁️'],
    'hemophilia_risk'     => ['الهيموفيليا',         '💉'],
];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>عرض التحليل #<?= $analysis_id ?> — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <style>
        .view-wrap { max-width: 960px; margin: 2rem auto; padding: 0 1rem; }
        .card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 16px rgba(0,0,0,.08);
            padding: 1.6rem 2rem;
            margin-bottom: 1.5rem;
        }
        .card h3 {
            font-size: 1.05rem;
            color: #1a5376;
            margin-bottom: 1.2rem;
            padding-bottom: .5rem;
            border-bottom: 2px solid #e8f4fd;
            display: flex;
            align-items: center;
            gap: .5rem;
        }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .8rem 1.5rem; }
        .info-row { display: flex; flex-direction: column; gap: .2rem; }
        .info-row span:first-child { font-size: .8rem; color: #888; }
        .info-row span:last-child  { font-size: 1rem; font-weight: 600; color: #333; }
        .risk-bar-wrap { margin: .5rem 0; }
        .risk-label-row { display: flex; justify-content: space-between; margin-bottom: .3rem; font-size: .9rem; }
        .risk-bar { height: 10px; border-radius: 6px; background: #eee; overflow: hidden; }
        .risk-bar-fill { height: 100%; border-radius: 6px; transition: width .6s; }
        .disease-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .disease-card {
            border-radius: 10px;
            padding: 1rem 1.2rem;
            border: 1.5px solid #eee;
        }
        .disease-card .d-name { font-size: .9rem; color: #555; margin-bottom: .4rem; }
        .disease-card .d-val  { font-size: 1.5rem; font-weight: 700; }
        .prob-list { list-style: none; padding: 0; margin: 0; }
        .prob-list li {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: .5rem 0;
            border-bottom: 1px solid #f0f0f0;
            font-size: .95rem;
        }
        .prob-list li:last-child { border-bottom: none; }
        .prob-badge {
            background: #eaf4fd;
            color: #1a5376;
            font-weight: 700;
            padding: .2rem .7rem;
            border-radius: 20px;
            font-size: .9rem;
        }
        .note-box {
            background: #fafbfc;
            border: 1.5px solid #dde3ec;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: .8rem;
        }
        .note-box .note-meta { font-size: .8rem; color: #888; margin-bottom: .4rem; }
        .note-box .note-text { font-size: .95rem; color: #333; line-height: 1.6; }
        .add-note-form textarea {
            width: 100%;
            padding: .7rem 1rem;
            border: 1.5px solid #dde3ec;
            border-radius: 8px;
            font-family: inherit;
            font-size: .95rem;
            resize: vertical;
            box-sizing: border-box;
        }
        .btn-primary {
            background: linear-gradient(135deg,#1a5376,#2e74b5);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: .7rem 1.5rem;
            font-size: .95rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: .6rem;
        }
        .btn-secondary {
            background: #f0f0f0;
            color: #444;
            border: none;
            border-radius: 8px;
            padding: .7rem 1.5rem;
            font-size: .95rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .alert { padding: .8rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-weight: 600; }
        .alert-success { background: #eafaf1; color: #1e7e4e; }
        .alert-error   { background: #fef0f0; color: #c0392b; }
        .warning-box {
            background: #fff8e1;
            border: 1.5px solid #ffe082;
            border-radius: 10px;
            padding: 1rem;
            display: flex;
            gap: .8rem;
            align-items: flex-start;
        }
        .patient-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .patient-avatar {
            width: 54px; height: 54px;
            border-radius: 50%;
            background: linear-gradient(135deg,#1a5376,#2e74b5);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            font-weight: 700;
            flex-shrink: 0;
        }
        @media(max-width:650px) {
            .info-grid, .disease-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php include 'includes/sidebar.php'; ?>

<main class="app-main">
    <div class="view-wrap">

        <!-- رأس الصفحة -->
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:.8rem">
            <div style="display:flex;align-items:center;gap:.8rem">
                <span style="font-size:2rem">🧬</span>
                <div>
                    <h1 style="font-size:1.4rem;color:#1a5376;margin:0">تحليل جيني #<?= $analysis_id ?></h1>
                    <p style="color:#888;font-size:.85rem;margin:0"><?= date('Y/m/d H:i', strtotime($analysis['created_at'])) ?></p>
                </div>
            </div>
            <div style="display:flex;gap:.6rem">
                <a href="result.php?id=<?= $analysis_id ?>" class="btn-primary" style="text-decoration:none">📄 عرض التقرير الكامل</a>
                <a href="dashboard.php" class="btn-secondary">← العودة</a>
            </div>
        </div>

        <!-- تحذيرات طبية -->
        <?php if ($analysis['rh_incompatibility']): ?>
        <div class="warning-box" style="margin-bottom:1rem">
            <span style="font-size:1.4rem">⚠️</span>
            <div>
                <strong>تحذير: عدم توافق Rh</strong><br>
                <span style="font-size:.9rem;color:#666">الأم سالبة Rh والأب موجب، مما يستدعي متابعة طبية دقيقة خلال الحمل.</span>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($analysis['consanguinity_warning']): ?>
        <div class="warning-box" style="margin-bottom:1rem">
            <span style="font-size:1.4rem">⚠️</span>
            <div>
                <strong>تحذير: زواج الأقارب</strong><br>
                <span style="font-size:.9rem;color:#666">زواج الأقارب يرفع احتمالية ظهور الأمراض الوراثية المتنحية.</span>
            </div>
        </div>
        <?php endif; ?>

        <!-- بيانات المريض -->
        <div class="card">
            <h3>👤 بيانات المريض</h3>
            <div class="patient-header">
                <div class="patient-avatar"><?= mb_substr($analysis['patient_name'], 0, 1) ?></div>
                <div>
                    <div style="font-size:1.1rem;font-weight:700"><?= htmlspecialchars($analysis['patient_name']) ?></div>
                    <div style="color:#888;font-size:.9rem"><?= htmlspecialchars($analysis['patient_email']) ?></div>
                    <?php if ($analysis['region']): ?>
                    <div style="color:#aaa;font-size:.85rem">📍 <?= htmlspecialchars($analysis['region']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="info-grid">
                <div class="info-row"><span>فصيلة دم الأب</span><span><?= htmlspecialchars($analysis['father_blood_type']) ?></span></div>
                <div class="info-row"><span>فصيلة دم الأم</span><span><?= htmlspecialchars($analysis['mother_blood_type']) ?></span></div>
                <div class="info-row"><span>لون عيون الأب</span><span><?= htmlspecialchars($analysis['father_eye_color']) ?></span></div>
                <div class="info-row"><span>لون عيون الأم</span><span><?= htmlspecialchars($analysis['mother_eye_color']) ?></span></div>
                <div class="info-row"><span>لون شعر الأب</span><span><?= htmlspecialchars($analysis['father_hair_color']) ?></span></div>
                <div class="info-row"><span>لون شعر الأم</span><span><?= htmlspecialchars($analysis['mother_hair_color']) ?></span></div>
                <div class="info-row"><span>القرابة</span><span><?= $analysis['is_relatives'] ? '✅ نعم' : '❌ لا' ?></span></div>
                <div class="info-row"><span>أسلوب الحياة</span><span><?= htmlspecialchars($analysis['lifestyle'] ?? 'غير محدد') ?></span></div>
            </div>
        </div>

        <!-- درجة الخطر الإجمالية -->
        <div class="card">
            <h3>📊 درجة التوافق والخطر</h3>
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem">
                <div style="text-align:center">
                    <div style="font-size:3rem;font-weight:700;color:<?= riskColor((float)($analysis['genetic_risk'] ?? 0)) ?>">
                        <?= number_format((float)($analysis['genetic_risk'] ?? 0), 1) ?>%
                    </div>
                    <div style="color:#888;font-size:.9rem">الخطر الجيني الإجمالي</div>
                    <div style="font-weight:700;color:<?= riskColor((float)($analysis['genetic_risk'] ?? 0)) ?>">
                        <?= riskLabel((float)($analysis['genetic_risk'] ?? 0)) ?>
                    </div>
                </div>
                <div style="text-align:center">
                    <div style="font-size:3rem;font-weight:700;color:#1a5376">
                        <?= number_format((float)($analysis['compatibility_score'] ?? 0), 0) ?>
                    </div>
                    <div style="color:#888;font-size:.9rem">درجة التوافق (من 100)</div>
                </div>
            </div>
        </div>

        <!-- مخاطر الأمراض -->
        <div class="card">
            <h3>🧬 نسب خطر الأمراض الوراثية</h3>
            <div class="disease-grid">
                <?php foreach ($diseases as $field => [$name, $icon]): ?>
                <?php $val = (float)($analysis[$field] ?? 0); ?>
                <div class="disease-card">
                    <div class="d-name"><?= $icon ?> <?= $name ?></div>
                    <div class="d-val" style="color:<?= riskColor($val) ?>"><?= number_format($val, 1) ?>%</div>
                    <div class="risk-bar-wrap">
                        <div class="risk-bar">
                            <div class="risk-bar-fill" style="width:<?= min($val, 100) ?>%;background:<?= riskColor($val) ?>"></div>
                        </div>
                    </div>
                    <small style="color:#888"><?= riskLabel($val) ?></small>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- توقعات الأبناء -->
        <div class="card">
            <h3>👶 توقعات الأبناء</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem">

                <!-- فصائل الدم -->
                <div>
                    <p style="font-weight:700;margin-bottom:.6rem">🩸 فصائل الدم</p>
                    <?php if (!empty($blood_probs)): ?>
                    <ul class="prob-list">
                        <?php foreach ($blood_probs as $type => $prob): ?>
                        <li><span><?= htmlspecialchars($type) ?></span><span class="prob-badge"><?= number_format((float)$prob, 1) ?>%</span></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?><p style="color:#aaa;font-size:.9rem">غير محدد</p><?php endif; ?>
                </div>

                <!-- لون العيون -->
                <div>
                    <p style="font-weight:700;margin-bottom:.6rem">👁️ لون العيون</p>
                    <?php if (!empty($eye_probs)): ?>
                    <ul class="prob-list">
                        <?php foreach ($eye_probs as $color => $prob): ?>
                        <li><span><?= htmlspecialchars($color) ?></span><span class="prob-badge"><?= number_format((float)$prob, 1) ?>%</span></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?><p style="color:#aaa;font-size:.9rem">غير محدد</p><?php endif; ?>
                </div>

                <!-- لون الشعر -->
                <div>
                    <p style="font-weight:700;margin-bottom:.6rem">💇 لون الشعر</p>
                    <?php if (!empty($hair_probs)): ?>
                    <ul class="prob-list">
                        <?php foreach ($hair_probs as $color => $prob): ?>
                        <li><span><?= htmlspecialchars($color) ?></span><span class="prob-badge"><?= number_format((float)$prob, 1) ?>%</span></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php else: ?><p style="color:#aaa;font-size:.9rem">غير محدد</p><?php endif; ?>
                </div>

            </div>
        </div>

        <!-- ملاحظات الطبيب -->
        <div class="card">
            <h3>📝 ملاحظات الطبيب</h3>

            <?php if (isset($_GET['note'])): ?>
                <div class="alert alert-success">✅ تمت إضافة الملاحظة بنجاح.</div>
            <?php endif; ?>
            <?php if ($note_error): ?>
                <div class="alert alert-error">⚠️ <?= htmlspecialchars($note_error) ?></div>
            <?php endif; ?>

            <!-- عرض الملاحظات الموجودة -->
            <?php if (empty($notes)): ?>
                <p style="color:#aaa;font-size:.9rem">لا توجد ملاحظات طبية حتى الآن.</p>
            <?php else: ?>
                <?php foreach ($notes as $note): ?>
                <div class="note-box">
                    <div class="note-meta">
                        👨‍⚕️ <strong><?= htmlspecialchars($note['doctor_name']) ?></strong>
                        — <?= date('Y/m/d H:i', strtotime($note['created_at'])) ?>
                    </div>
                    <div class="note-text"><?= nl2br(htmlspecialchars($note['note'])) ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- إضافة ملاحظة جديدة (للطبيب فقط) -->
            <?php if (Auth::isDoctor()): ?>
            <div style="margin-top:1.2rem;border-top:1px solid #eee;padding-top:1.2rem">
                <p style="font-weight:700;margin-bottom:.6rem">إضافة ملاحظة جديدة:</p>
                <form method="POST" class="add-note-form">
                    <textarea name="note_text" rows="4" placeholder="اكتب ملاحظتك الطبية هنا..." required></textarea>
                    <button type="submit" name="add_note" class="btn-primary">💾 حفظ الملاحظة</button>
                </form>
            </div>
            <?php endif; ?>
        </div>

        <!-- إجراءات -->
        <div class="card" style="background:#f8f9fc">
            <div style="display:flex;gap:.8rem;flex-wrap:wrap">
                <a href="result.php?id=<?= $analysis_id ?>" class="btn-primary" style="text-decoration:none">📄 التقرير الكامل</a>
                <a href="print_report.php?id=<?= $analysis_id ?>" class="btn-secondary" target="_blank">🖨️ طباعة</a>
                <?php if (Auth::isDoctor()): ?>
                <a href="chat.php?patient_id=<?= $analysis['account_id'] ?>" class="btn-secondary">💬 مراسلة المريض</a>
                <a href="appointments.php?patient_id=<?= $analysis['account_id'] ?>" class="btn-secondary">📅 حجز موعد</a>
                <?php endif; ?>
                <a href="dashboard.php" class="btn-secondary">← العودة للوحة التحكم</a>
            </div>
        </div>

    </div>
</main>
</body>
</html>
