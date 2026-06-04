<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';

Auth::start();
if (!Auth::check()) { echo json_encode(['error' => 'غير مسجّل']); exit; }

$db  = (new Database())->connect();
$uid = Auth::id();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // تقديم تقييم جديد
    case 'submit':
        if (Auth::isDoctor()) { echo json_encode(['error' => 'الأطباء لا يمكنهم التقييم']); break; }
        $doctorId  = (int)($_POST['doctor_id']      ?? 0);
        $apptId    = (int)($_POST['appointment_id'] ?? 0) ?: null;
        $rating    = (int)($_POST['rating']         ?? 0);
        $comment   = trim($_POST['comment']         ?? '');
        if (!$doctorId || $rating < 1 || $rating > 5) { echo json_encode(['error' => 'بيانات غير صحيحة']); break; }

        try {
            $stmt = $db->prepare("INSERT INTO DoctorRatings (doctor_id, patient_id, appointment_id, rating, comment)
                                  VALUES (?, ?, ?, ?, ?)
                                  ON DUPLICATE KEY UPDATE rating=VALUES(rating), comment=VALUES(comment)");
            $stmt->execute([$doctorId, $uid, $apptId, $rating, $comment]);
            echo json_encode(['ok' => true]);
        } catch (PDOException $e) {
            echo json_encode(['error' => 'فشل الحفظ']);
        }
        break;

    // جلب متوسط تقييم طبيب
    case 'doctor_avg':
        $doctorId = (int)($_GET['doctor_id'] ?? 0);
        if (!$doctorId) { echo json_encode(['avg' => 0, 'count' => 0]); break; }
        $stmt = $db->prepare("SELECT ROUND(AVG(rating),1) AS avg, COUNT(*) AS cnt FROM DoctorRatings WHERE doctor_id=?");
        $stmt->execute([$doctorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode(['avg' => (float)($row['avg'] ?? 0), 'count' => (int)($row['cnt'] ?? 0)]);
        break;

    // جلب تقييم المستخدم لموعد معين
    case 'my_rating':
        $apptId = (int)($_GET['appointment_id'] ?? 0);
        $stmt = $db->prepare("SELECT rating, comment FROM DoctorRatings WHERE patient_id=? AND appointment_id=?");
        $stmt->execute([$uid, $apptId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        echo json_encode($row ?: ['rating' => 0, 'comment' => '']);
        break;

    default:
        echo json_encode(['error' => 'action غير معروف']);
}
