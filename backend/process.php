<?php
ob_start();
require_once 'Database.php';
require_once 'Auth.php';
require_once 'User.php';
require_once 'AnalysisResult.php';
require_once 'GeneticAnalysis.php';

Auth::start();
$current_account_id = Auth::id() ?: null;

// دالة مساعدة لعرض صفحة خطأ واضحة
function showError(string $title, string $detail, string $hint = ''): void {
    echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8">
<style>
body{font-family:Arial;background:#f4f4f9;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
.err{background:#fff;border:2px solid #dc3545;border-radius:12px;padding:2rem 2.5rem;max-width:620px;width:90%}
h2{color:#dc3545;margin:0 0 1rem;font-size:1.2rem}
.detail{background:#f8f9fa;border-right:4px solid #dc3545;padding:.8rem 1rem;border-radius:6px;font-size:.88rem;color:#333;direction:ltr;word-break:break-all;margin:.8rem 0}
.hint{background:#fff3cd;border-right:4px solid #ffc107;padding:.8rem 1rem;border-radius:6px;font-size:.9rem;color:#856404;margin:.8rem 0;line-height:1.8}
a{display:inline-block;margin:.4rem .2rem 0;background:#1a73e8;color:#fff;padding:.55rem 1.2rem;border-radius:8px;text-decoration:none;font-size:.9rem}
a.g{background:#6c757d}
</style></head><body><div class="err">
<h2>❌ ' . htmlspecialchars($title) . '</h2>
<div class="detail">' . htmlspecialchars($detail) . '</div>';
    if ($hint) echo '<div class="hint">' . htmlspecialchars($hint) . '</div>';
    echo '<a href="../setup.php">🔧 إعداد قاعدة البيانات</a>
<a href="../index.php" class="g">← العودة للنموذج</a>
</div></body></html>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

// --------------------------------------------------
// استلام البيانات من النموذج
// --------------------------------------------------
$father_blood_type       = $_POST['father_blood_type']       ?? '';
$father_eye_color        = $_POST['father_eye_color']        ?? 'brown';
$father_hair_color       = $_POST['father_hair_color']       ?? 'black';
$father_thalassemia      = $_POST['father_thalassemia']      ?? 'normal';
$father_sickle_cell      = $_POST['father_sickle_cell']      ?? 'normal';
$father_color_blindness  = $_POST['father_color_blindness']  ?? 'normal';
$father_hemophilia       = $_POST['father_hemophilia']       ?? 'normal';

$mother_blood_type       = $_POST['mother_blood_type']       ?? '';
$mother_eye_color        = $_POST['mother_eye_color']        ?? 'brown';
$mother_hair_color       = $_POST['mother_hair_color']       ?? 'black';
$mother_thalassemia      = $_POST['mother_thalassemia']      ?? 'normal';
$mother_sickle_cell      = $_POST['mother_sickle_cell']      ?? 'normal';
$mother_color_blindness  = $_POST['mother_color_blindness']  ?? 'normal';
$mother_hemophilia       = $_POST['mother_hemophilia']       ?? 'normal';

$is_relatives = isset($_POST['is_relatives']) ? 1 : 0;
$region       = $_POST['region']    ?? '';
$lifestyle    = $_POST['lifestyle'] ?? '';

if (empty($father_blood_type) || empty($mother_blood_type)) {
    showError('بيانات ناقصة', 'يرجى إدخال فصيلة دم الأب والأم.');
}

// --------------------------------------------------
// التحليل الجيني (PHP فقط — لا يعتمد على قاعدة البيانات)
// --------------------------------------------------
try {
    $results = GeneticAnalysis::analyze([
        'father_blood_type'      => $father_blood_type,
        'father_eye_color'       => $father_eye_color,
        'father_hair_color'      => $father_hair_color,
        'father_thalassemia'     => $father_thalassemia,
        'father_sickle_cell'     => $father_sickle_cell,
        'father_color_blindness' => $father_color_blindness,
        'father_hemophilia'      => $father_hemophilia,
        'mother_blood_type'      => $mother_blood_type,
        'mother_eye_color'       => $mother_eye_color,
        'mother_hair_color'      => $mother_hair_color,
        'mother_thalassemia'     => $mother_thalassemia,
        'mother_sickle_cell'     => $mother_sickle_cell,
        'mother_color_blindness' => $mother_color_blindness,
        'mother_hemophilia'      => $mother_hemophilia,
        'is_relatives'           => $is_relatives,
        'lifestyle'              => $lifestyle,
    ]);
} catch (Throwable $e) {
    showError('خطأ في التحليل الجيني', $e->getMessage(), 'تواصل مع المطور أو تحقق من GeneticAnalysis.php');
}

// --------------------------------------------------
// الاتصال بقاعدة البيانات
// --------------------------------------------------
$database = new Database();
$db = $database->connect();
if (!$db) {
    showError(
        'فشل الاتصال بقاعدة البيانات',
        'تعذّر الاتصال بـ MySQL. تأكد من تشغيل MySQL في XAMPP ثم شغّل صفحة الإعداد.',
        "1. افتح XAMPP وتأكد أن MySQL يعمل (أخضر)\n2. افتح: http://localhost/وراثه/setup.php\n3. بعد ظهور ✅ على كل الخطوات، ارجع للنموذج"
    );
}

// --------------------------------------------------
// تخزين بيانات الزوجين
// --------------------------------------------------
try {
    $user = new User($db);
    $user->account_id             = $current_account_id;
    $user->father_blood_type      = $father_blood_type;
    $user->father_eye_color       = $father_eye_color;
    $user->father_hair_color      = $father_hair_color;
    $user->father_thalassemia     = $father_thalassemia;
    $user->father_sickle_cell     = $father_sickle_cell;
    $user->father_color_blindness = $father_color_blindness;
    $user->father_hemophilia      = $father_hemophilia;
    $user->mother_blood_type      = $mother_blood_type;
    $user->mother_eye_color       = $mother_eye_color;
    $user->mother_hair_color      = $mother_hair_color;
    $user->mother_thalassemia     = $mother_thalassemia;
    $user->mother_sickle_cell     = $mother_sickle_cell;
    $user->mother_color_blindness = $mother_color_blindness;
    $user->mother_hemophilia      = $mother_hemophilia;
    $user->is_relatives           = $is_relatives;
    $user->region                 = $region;
    $user->lifestyle              = $lifestyle;

    if (!$user->create()) {
        showError('فشل في تخزين بيانات الزوجين', 'أعاد create() false دون استثناء.', 'شغّل setup.php لإعادة بناء الجداول.');
    }
} catch (PDOException $e) {
    showError(
        'خطأ في جدول Users',
        $e->getMessage(),
        "الجداول قد تكون قديمة أو ناقصة.\nالحل: افتح http://localhost/وراثه/setup.php لإعادة بناء الجداول."
    );
}

$user_id = $db->lastInsertId();

// --------------------------------------------------
// تخزين نتائج التحليل
// --------------------------------------------------
try {
    $analysisResult = new AnalysisResult($db);
    $analysisResult->user_id               = $user_id;
    $analysisResult->genetic_risk          = $results['genetic_risk'];
    $analysisResult->lifestyle_score       = $results['lifestyle_score'];
    $analysisResult->compatibility         = $results['compatibility'];
    $analysisResult->thalassemia_risk      = $results['thalassemia_risk'];
    $analysisResult->sickle_cell_risk      = $results['sickle_cell_risk'];
    $analysisResult->color_blindness_risk  = $results['color_blindness_risk'];
    $analysisResult->hemophilia_risk       = $results['hemophilia_risk'];
    $analysisResult->rh_incompatibility    = $results['rh_incompatibility'];
    $analysisResult->rh_children           = $results['rh_children'];
    $analysisResult->predicted_blood_types = json_encode($results['predicted_blood_types'], JSON_UNESCAPED_UNICODE);
    $analysisResult->predicted_eye_color   = $results['predicted_eye_color'];
    $analysisResult->eye_probabilities     = $results['eye_probabilities'];
    $analysisResult->predicted_hair_color  = $results['predicted_hair_color'];
    $analysisResult->hair_probabilities    = $results['hair_probabilities'];
    $analysisResult->consanguinity_warning = $results['consanguinity_warning'];
    $analysisResult->father_eye_color      = $father_eye_color;
    $analysisResult->mother_eye_color      = $mother_eye_color;
    $analysisResult->father_hair_color     = $father_hair_color;
    $analysisResult->mother_hair_color     = $mother_hair_color;

    if (!$analysisResult->create()) {
        showError('فشل في تخزين نتائج التحليل', 'أعاد create() false دون استثناء.', 'شغّل setup.php لإعادة بناء الجداول.');
    }
} catch (PDOException $e) {
    showError(
        'خطأ في جدول AnalysisResults',
        $e->getMessage(),
        "الجداول قد تكون قديمة أو ناقصة.\nالحل: افتح http://localhost/وراثه/setup.php لإعادة بناء الجداول."
    );
}

$result_id = intval($db->lastInsertId());
ob_end_clean();
echo '<!DOCTYPE html><html lang="ar" dir="rtl"><head><meta charset="UTF-8">
<meta http-equiv="refresh" content="0;url=../result.php?id=' . $result_id . '">
<style>body{font-family:Arial;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#f4f4f9}
.box{text-align:center;color:#1a73e8}.spin{width:40px;height:40px;border:4px solid #e0e0e0;border-top-color:#1a73e8;border-radius:50%;animation:s 0.8s linear infinite;margin:0 auto 1rem}
@keyframes s{to{transform:rotate(360deg)}}</style>
<script>setTimeout(function(){window.location.href="../result.php?id=' . $result_id . '";},300);</script>
</head><body><div class="box"><div class="spin"></div><p>جاري التحميل...</p>
<a href="../result.php?id=' . $result_id . '" style="color:#1a73e8;font-size:.9rem">انتقل يدوياً ←</a></div></body></html>';
exit;
