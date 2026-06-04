<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'Database.php';
require_once 'Auth.php';

Auth::start();

if (!Auth::check()) {
    echo json_encode(['ok' => false, 'error' => 'غير مصرح'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'طريقة غير صحيحة'], JSON_UNESCAPED_UNICODE);
    exit;
}

$analysisId = intval($_POST['analysis_id'] ?? 0);
if (!$analysisId) {
    echo json_encode(['ok' => false, 'error' => 'معرّف غير صالح'], JSON_UNESCAPED_UNICODE);
    exit;
}

$db = (new Database())->connect();
if (!$db) {
    echo json_encode(['ok' => false, 'error' => 'فشل الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE);
    exit;
}

$accountId = Auth::id();
$isAdmin   = Auth::isAdmin();

// تحقق أن التحليل يخص المستخدم الحالي (أو أنه أدمن)
$stmt = $db->prepare('
    SELECT ar.id, ar.user_id
    FROM AnalysisResults ar
    LEFT JOIN Users u ON ar.user_id = u.id
    WHERE ar.id = ? AND (u.account_id = ? OR ? = 1)
    LIMIT 1
');
$stmt->execute([$analysisId, $accountId, $isAdmin ? 1 : 0]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo json_encode(['ok' => false, 'error' => 'التحليل غير موجود أو لا تملك صلاحية حذفه'], JSON_UNESCAPED_UNICODE);
    exit;
}

// حذف التحليل (DoctorNotes تُحذف تلقائياً بسبب CASCADE)
$del = $db->prepare('DELETE FROM AnalysisResults WHERE id = ?');
$del->execute([$analysisId]);

// حذف سجل المستخدم المرتبط (اختياري - ننظّف)
$db->prepare('DELETE FROM Users WHERE id = ? AND NOT EXISTS (SELECT 1 FROM AnalysisResults WHERE user_id = ?)')->execute([$row['user_id'], $row['user_id']]);

echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
