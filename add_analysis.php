<?php
// ============================================================
//  add_analysis.php — إضافة تحليل جيني جديد (للطبيب/المشرف)
// ============================================================
require_once 'backend/Database.php';
require_once 'backend/Auth.php';
require_once 'backend/GeneticAnalysis.php';
require_once 'backend/User.php';
require_once 'backend/AnalysisResult.php';

Auth::requireLogin();

// فقط الطبيب يستطيع إضافة تحليل لمريض محدد
if (!Auth::isDoctorOnly()) {
    header('Location: index.php');
    exit;
}

$db       = (new Database())->connect();
$userName = Auth::name();
$userRole = Auth::role();
$activePage = 'add_analysis';

$success = '';
$error   = '';

// ---- جلب قائمة المرضى لاختيار المريض ----
$patients = $db->query("SELECT a.id, a.name, a.email FROM Accounts a WHERE a.role = 'user' ORDER BY a.name")->fetchAll(PDO::FETCH_ASSOC);

// ---- معالجة النموذج ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $target_account_id = (int)($_POST['patient_id'] ?? 0);

    $data = [
        'father_blood_type'    => trim($_POST['father_blood_type']    ?? ''),
        'mother_blood_type'    => trim($_POST['mother_blood_type']    ?? ''),
        'father_eye_color'     => trim($_POST['father_eye_color']     ?? ''),
        'mother_eye_color'     => trim($_POST['mother_eye_color']     ?? ''),
        'father_hair_color'    => trim($_POST['father_hair_color']    ?? ''),
        'mother_hair_color'    => trim($_POST['mother_hair_color']    ?? ''),
        'father_thalassemia'   => trim($_POST['father_thalassemia']   ?? 'normal'),
        'mother_thalassemia'   => trim($_POST['mother_thalassemia']   ?? 'normal'),
        'father_sickle_cell'   => trim($_POST['father_sickle_cell']   ?? 'normal'),
        'mother_sickle_cell'   => trim($_POST['mother_sickle_cell']   ?? 'normal'),
        'father_color_blind'   => trim($_POST['father_color_blind']   ?? 'normal'),
        'mother_color_blind'   => trim($_POST['mother_color_blind']   ?? 'normal'),
        'father_hemophilia'    => trim($_POST['father_hemophilia']    ?? 'normal'),
        'mother_hemophilia'    => trim($_POST['mother_hemophilia']    ?? 'normal'),
        'is_relatives'         => isset($_POST['is_relatives']) ? 1 : 0,
        'region'               => trim($_POST['region']               ?? ''),
        'lifestyle'            => trim($_POST['lifestyle']            ?? 'normal'),
        'account_id'           => $target_account_id ?: Auth::id(),
        'doctor_note'          => trim($_POST['doctor_note']          ?? ''),
    ];

    // التحقق من الحقول الأساسية
    $required = ['father_blood_type','mother_blood_type','father_eye_color','mother_eye_color','father_hair_color','mother_hair_color'];
    $missing = [];
    foreach ($required as $field) {
        if (empty($data[$field])) $missing[] = $field;
    }

    if (!empty($missing)) {
        $error = 'يرجى تعبئة جميع الحقول الأساسية المطلوبة.';
    } else {
        try {
            $db->beginTransaction();

            // 1. حفظ بيانات الوالدين
            $userModel = new User($db);
            $user_id   = $userModel->create($data);

            if (!$user_id) throw new Exception('فشل حفظ بيانات الوالدين.');

            // 2. تشغيل محرك التحليل الجيني
            $analysis = GeneticAnalysis::analyze($data);

            // 3. حفظ نتائج التحليل
            $resultModel = new AnalysisResult($db);
            $analysis_id = $resultModel->create($user_id, $analysis);

            if (!$analysis_id) throw new Exception('فشل حفظ نتائج التحليل.');

            // 4. إضافة ملاحظة الطبيب إن وجدت
            if (!empty($data['doctor_note'])) {
                $stmt = $db->prepare("INSERT INTO DoctorNotes (analysis_id, doctor_id, note) VALUES (?, ?, ?)");
                $stmt->execute([$analysis_id, Auth::id(), $data['doctor_note']]);
            }

            $db->commit();
            $success = "تم إضافة التحليل الجيني بنجاح. رقم التحليل: <strong>#$analysis_id</strong>";

        } catch (Exception $e) {
            $db->rollBack();
            $error = 'حدث خطأ أثناء الحفظ: ' . $e->getMessage();
        }
    }
}

$blood_types  = ['A+','A-','B+','B-','AB+','AB-','O+','O-'];
$eye_colors   = ['بني','أخضر','أزرق','رمادي','عسلي'];
$hair_colors  = ['أسود','بني داكن','بني فاتح','أشقر','أحمر','رمادي','أبيض'];
$disease_opts = ['normal' => 'طبيعي', 'carrier' => 'حامل', 'affected' => 'مصاب'];
$lifestyle_opts = ['normal' => 'طبيعي', 'active' => 'نشط', 'sedentary' => 'خامل'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة تحليل جيني — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <style>
        .add-analysis-wrap { max-width: 900px; margin: 2rem auto; padding: 0 1rem; }
        .section-card {
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 2px 16px rgba(0,0,0,.08);
            padding: 1.8rem 2rem;
            margin-bottom: 1.5rem;
        }
        .section-card h3 {
            font-size: 1.1rem;
            color: #1a5376;
            margin-bottom: 1.2rem;
            padding-bottom: .5rem;
            border-bottom: 2px solid #e8f4fd;
            display: flex;
            align-items: center;
            gap: .5rem;
        }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .form-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; }
        .form-group { display: flex; flex-direction: column; gap: .4rem; }
        .form-group label { font-size: .9rem; font-weight: 600; color: #444; }
        .form-group select,
        .form-group input,
        .form-group textarea {
            padding: .6rem .9rem;
            border: 1.5px solid #dde3ec;
            border-radius: 8px;
            font-size: .95rem;
            font-family: inherit;
            transition: border-color .2s;
            background: #fafbfc;
        }
        .form-group select:focus,
        .form-group input:focus,
        .form-group textarea:focus { border-color: #2e74b5; outline: none; background: #fff; }
        .parent-header {
            display: flex;
            align-items: center;
            gap: .6rem;
            font-size: 1rem;
            font-weight: 700;
            color: #2e74b5;
            margin-bottom: 1rem;
        }
        .parent-header .icon { font-size: 1.4rem; }
        .divider { height: 1px; background: #edf0f5; margin: 1.2rem 0; }
        .checkbox-group { display: flex; align-items: center; gap: .6rem; }
        .checkbox-group input[type=checkbox] { width: 18px; height: 18px; cursor: pointer; }
        .btn-submit {
            width: 100%;
            padding: .9rem;
            background: linear-gradient(135deg, #1a5376, #2e74b5);
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 1.05rem;
            font-weight: 700;
            cursor: pointer;
            transition: opacity .2s;
        }
        .btn-submit:hover { opacity: .9; }
        .alert {
            padding: 1rem 1.2rem;
            border-radius: 10px;
            margin-bottom: 1.2rem;
            font-weight: 600;
        }
        .alert-success { background: #eafaf1; color: #1e7e4e; border: 1px solid #b7e5cc; }
        .alert-error   { background: #fef0f0; color: #c0392b; border: 1px solid #f5c6c6; }
        .required { color: #e74c3c; }
        @media(max-width:700px) {
            .form-grid, .form-grid-3 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php include 'includes/sidebar.php'; ?>

<main class="app-main">
    <div class="add-analysis-wrap">

        <!-- رأس الصفحة -->
        <div style="display:flex;align-items:center;gap:.8rem;margin-bottom:1.5rem">
            <span style="font-size:2rem">🧬</span>
            <div>
                <h1 style="font-size:1.4rem;color:#1a5376;margin:0">إضافة تحليل جيني جديد</h1>
                <p style="color:#888;font-size:.9rem;margin:0">إدخال البيانات الجينية للوالدين وإجراء التحليل</p>
            </div>
        </div>

        <!-- رسائل النجاح والخطأ -->
        <?php if ($success): ?>
            <div class="alert alert-success">✅ <?= $success ?> — <a href="result.php?id=<?= $analysis_id ?>">عرض النتائج</a></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <!-- اختيار المريض -->
            <div class="section-card">
                <h3>👤 اختيار المريض</h3>
                <div class="form-group">
                    <label>المريض <span class="required">*</span></label>
                    <select name="patient_id">
                        <option value="">— تحليل شخصي (للطبيب نفسه) —</option>
                        <?php foreach ($patients as $p): ?>
                            <option value="<?= $p['id'] ?>" <?= (isset($_POST['patient_id']) && $_POST['patient_id'] == $p['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['name']) ?> — <?= htmlspecialchars($p['email']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- بيانات الأب -->
            <div class="section-card">
                <div class="parent-header"><span class="icon">👨</span> بيانات الأب</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>فصيلة الدم <span class="required">*</span></label>
                        <select name="father_blood_type" required>
                            <option value="">اختر...</option>
                            <?php foreach ($blood_types as $bt): ?>
                                <option value="<?= $bt ?>" <?= (($_POST['father_blood_type'] ?? '') === $bt) ? 'selected' : '' ?>><?= $bt ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>لون العيون <span class="required">*</span></label>
                        <select name="father_eye_color" required>
                            <option value="">اختر...</option>
                            <?php foreach ($eye_colors as $ec): ?>
                                <option value="<?= $ec ?>" <?= (($_POST['father_eye_color'] ?? '') === $ec) ? 'selected' : '' ?>><?= $ec ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>لون الشعر <span class="required">*</span></label>
                        <select name="father_hair_color" required>
                            <option value="">اختر...</option>
                            <?php foreach ($hair_colors as $hc): ?>
                                <option value="<?= $hc ?>" <?= (($_POST['father_hair_color'] ?? '') === $hc) ? 'selected' : '' ?>><?= $hc ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="divider"></div>
                <p style="font-size:.85rem;color:#888;margin-bottom:.8rem">الحالة الجينية للأب:</p>
                <div class="form-grid-3">
                    <?php
                    $father_diseases = [
                        'father_thalassemia'  => 'الثلاسيميا',
                        'father_sickle_cell'  => 'فقر الدم المنجلي',
                        'father_color_blind'  => 'عمى الألوان',
                        'father_hemophilia'   => 'الهيموفيليا',
                    ];
                    foreach ($father_diseases as $fname => $flabel):
                    ?>
                    <div class="form-group">
                        <label><?= $flabel ?></label>
                        <select name="<?= $fname ?>">
                            <?php foreach ($disease_opts as $val => $text): ?>
                                <option value="<?= $val ?>" <?= (($_POST[$fname] ?? 'normal') === $val) ? 'selected' : '' ?>><?= $text ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- بيانات الأم -->
            <div class="section-card">
                <div class="parent-header"><span class="icon">👩</span> بيانات الأم</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>فصيلة الدم <span class="required">*</span></label>
                        <select name="mother_blood_type" required>
                            <option value="">اختر...</option>
                            <?php foreach ($blood_types as $bt): ?>
                                <option value="<?= $bt ?>" <?= (($_POST['mother_blood_type'] ?? '') === $bt) ? 'selected' : '' ?>><?= $bt ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>لون العيون <span class="required">*</span></label>
                        <select name="mother_eye_color" required>
                            <option value="">اختر...</option>
                            <?php foreach ($eye_colors as $ec): ?>
                                <option value="<?= $ec ?>" <?= (($_POST['mother_eye_color'] ?? '') === $ec) ? 'selected' : '' ?>><?= $ec ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>لون الشعر <span class="required">*</span></label>
                        <select name="mother_hair_color" required>
                            <option value="">اختر...</option>
                            <?php foreach ($hair_colors as $hc): ?>
                                <option value="<?= $hc ?>" <?= (($_POST['mother_hair_color'] ?? '') === $hc) ? 'selected' : '' ?>><?= $hc ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="divider"></div>
                <p style="font-size:.85rem;color:#888;margin-bottom:.8rem">الحالة الجينية للأم:</p>
                <div class="form-grid-3">
                    <?php
                    $mother_diseases = [
                        'mother_thalassemia'  => 'الثلاسيميا',
                        'mother_sickle_cell'  => 'فقر الدم المنجلي',
                        'mother_color_blind'  => 'عمى الألوان',
                        'mother_hemophilia'   => 'الهيموفيليا',
                    ];
                    foreach ($mother_diseases as $mname => $mlabel):
                    ?>
                    <div class="form-group">
                        <label><?= $mlabel ?></label>
                        <select name="<?= $mname ?>">
                            <?php foreach ($disease_opts as $val => $text): ?>
                                <option value="<?= $val ?>" <?= (($_POST[$mname] ?? 'normal') === $val) ? 'selected' : '' ?>><?= $text ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- معلومات إضافية -->
            <div class="section-card">
                <h3>ℹ️ معلومات إضافية</h3>
                <div class="form-grid">
                    <div class="form-group">
                        <label>المنطقة الجغرافية</label>
                        <input type="text" name="region" placeholder="مثال: الضفة الغربية" value="<?= htmlspecialchars($_POST['region'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>أسلوب الحياة</label>
                        <select name="lifestyle">
                            <?php foreach ($lifestyle_opts as $val => $text): ?>
                                <option value="<?= $val ?>" <?= (($_POST['lifestyle'] ?? 'normal') === $val) ? 'selected' : '' ?>><?= $text ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="checkbox-group" style="margin-top:1rem">
                    <input type="checkbox" name="is_relatives" id="is_relatives" value="1" <?= !empty($_POST['is_relatives']) ? 'checked' : '' ?>>
                    <label for="is_relatives" style="cursor:pointer;font-weight:600">الزوجان من الأقارب (زواج الأقارب)</label>
                </div>
            </div>

            <!-- ملاحظة الطبيب -->
            <div class="section-card">
                <h3>📝 ملاحظة الطبيب</h3>
                <div class="form-group">
                    <label>ملاحظة طبية (اختيارية)</label>
                    <textarea name="doctor_note" rows="4" placeholder="أدخل ملاحظاتك الطبية هنا..."><?= htmlspecialchars($_POST['doctor_note'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- تأكيد -->
            <div class="section-card" style="background:linear-gradient(135deg,#eaf4fd,#f0f7ff)">
                <p style="font-size:.9rem;color:#555;margin-bottom:1rem;line-height:1.7">
                    ⚠️ <strong>تنبيه:</strong> نتائج هذا التحليل إرشادية وتستند إلى قوانين الوراثة المندلية.
                    لا تُغني عن الاستشارة الطبية المتخصصة والفحوصات المخبرية.
                </p>
                <button type="submit" class="btn-submit">🔬 إجراء التحليل الجيني وحفظ النتائج</button>
            </div>

        </form>
    </div>
</main>

<script>
// التحقق من الحقول قبل الإرسال
document.querySelector('form').addEventListener('submit', function(e) {
    const required = ['father_blood_type','mother_blood_type','father_eye_color','mother_eye_color','father_hair_color','mother_hair_color'];
    for (const field of required) {
        const el = document.querySelector(`[name="${field}"]`);
        if (el && !el.value) {
            e.preventDefault();
            el.style.borderColor = '#e74c3c';
            el.focus();
            alert('يرجى تعبئة جميع الحقول الأساسية المطلوبة.');
            return;
        }
    }
    // تأكيد قبل الإرسال
    if (!confirm('هل تريد إجراء التحليل الجيني وحفظ النتائج؟')) {
        e.preventDefault();
    }
});

// إزالة اللون الأحمر عند التعديل
document.querySelectorAll('select, input, textarea').forEach(el => {
    el.addEventListener('change', () => el.style.borderColor = '');
});
</script>
</body>
</html>
