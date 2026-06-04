<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'Database.php';
require_once 'Auth.php';

Auth::start();

if (!Auth::check() || !Auth::isDoctor()) {
    echo json_encode(['ok' => false, 'error' => 'غير مصرح'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'error' => 'طريقة غير صحيحة'], JSON_UNESCAPED_UNICODE);
    exit;
}

$analysisId = intval($_POST['analysis_id'] ?? 0);
$note       = trim($_POST['note'] ?? '');

if (!$analysisId || !$note) {
    echo json_encode(['ok' => false, 'error' => 'بيانات ناقصة'], JSON_UNESCAPED_UNICODE);
    exit;
}

$db = (new Database())->connect();
if (!$db) {
    echo json_encode(['ok' => false, 'error' => 'فشل الاتصال بقاعدة البيانات'], JSON_UNESCAPED_UNICODE);
    exit;
}

$doctorId = Auth::id();
$doctorName = Auth::name();

$stmt = $db->prepare('INSERT INTO DoctorNotes (analysis_id, doctor_id, note) VALUES (?, ?, ?)');
$stmt->execute([$analysisId, $doctorId, $note]);

echo json_encode([
    'ok'          => true,
    'doctor_name' => $doctorName,
    'note'        => $note,
    'time'        => date('Y-m-d H:i'),
], JSON_UNESCAPED_UNICODE);
