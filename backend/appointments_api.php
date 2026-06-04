<?php
/**
 * API المواعيد — إنشاء، عرض، تحديث حالة المواعيد
 */
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';

header('Content-Type: application/json; charset=utf-8');
Auth::start();

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['error' => 'غير مصرح']);
    exit;
}

$db = (new Database())->connect();
if (!$db) {
    http_response_code(500);
    echo json_encode(['error' => 'فشل الاتصال بقاعدة البيانات']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ========================
    // إنشاء موعد جديد
    // ========================
    case 'create':
        $otherId    = (int)($_POST['other_id'] ?? 0);
        $date       = trim($_POST['appointment_date'] ?? '');
        $time       = trim($_POST['appointment_time'] ?? '');
        $reason     = trim($_POST['reason'] ?? '');
        $analysisId = (int)($_POST['analysis_id'] ?? 0) ?: null;

        if (!$otherId || !$date || !$time) {
            echo json_encode(['error' => 'جميع الحقول مطلوبة']);
            break;
        }

        // تحديد من الطبيب ومن المريض
        $myId = Auth::id();
        if (Auth::isDoctorOnly()) {
            $doctorId  = $myId;
            $patientId = $otherId;
        } else {
            $patientId = $myId;
            $doctorId  = $otherId;
        }

        // التحقق أن التاريخ مستقبلي
        if (strtotime($date) < strtotime('today')) {
            echo json_encode(['error' => 'لا يمكن حجز موعد في تاريخ ماضٍ']);
            break;
        }

        // التحقق من عدم تعارض المواعيد
        $stmt = $db->prepare("SELECT id FROM Appointments
                              WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?
                              AND status NOT IN ('cancelled')");
        $stmt->execute([$doctorId, $date, $time]);
        if ($stmt->fetch()) {
            echo json_encode(['error' => 'هذا الموعد محجوز مسبقاً، يرجى اختيار وقت آخر']);
            break;
        }

        $stmt = $db->prepare("INSERT INTO Appointments (patient_id, doctor_id, analysis_id, appointment_date, appointment_time, reason)
                              VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$patientId, $doctorId, $analysisId, $date, $time, $reason]);

        echo json_encode(['success' => true, 'appointment_id' => (int)$db->lastInsertId()]);
        break;

    // ========================
    // جلب المواعيد
    // ========================
    case 'list':
        $uid = Auth::id();
        $isDoctor = Auth::isDoctorOnly();

        if ($isDoctor) {
            $sql = "SELECT a.*, p.name AS patient_name, d.name AS doctor_name
                    FROM Appointments a
                    JOIN Accounts p ON p.id = a.patient_id
                    JOIN Accounts d ON d.id = a.doctor_id
                    WHERE a.doctor_id = ? OR a.patient_id = ?
                    ORDER BY a.appointment_date ASC, a.appointment_time ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute([$uid, $uid]);
        } else {
            $sql = "SELECT a.*, p.name AS patient_name, d.name AS doctor_name
                    FROM Appointments a
                    JOIN Accounts p ON p.id = a.patient_id
                    JOIN Accounts d ON d.id = a.doctor_id
                    WHERE a.patient_id = ?
                    ORDER BY a.appointment_date ASC, a.appointment_time ASC";
            $stmt = $db->prepare($sql);
            $stmt->execute([$uid]);
        }

        echo json_encode(['appointments' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        break;

    // ========================
    // تحديث حالة الموعد (للطبيب)
    // ========================
    case 'update_status':
        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
        $newStatus     = trim($_POST['status'] ?? '');
        $notes         = trim($_POST['notes'] ?? '');
        $uid           = Auth::id();

        $validStatuses = ['confirmed', 'cancelled', 'completed'];
        if (!in_array($newStatus, $validStatuses)) {
            echo json_encode(['error' => 'حالة غير صالحة']);
            break;
        }

        // الطبيب يمكنه تأكيد/إكمال، المريض يمكنه الإلغاء فقط
        if ($newStatus === 'cancelled') {
            $stmt = $db->prepare("UPDATE Appointments SET status = ?, notes = CONCAT(IFNULL(notes,''), '\n', ?)
                                  WHERE id = ? AND (patient_id = ? OR doctor_id = ?)");
            $stmt->execute([$newStatus, $notes, $appointmentId, $uid, $uid]);
        } else {
            if (!Auth::isDoctorOnly()) {
                echo json_encode(['error' => 'فقط الطبيب يمكنه تعديل هذه الحالة']);
                break;
            }
            $stmt = $db->prepare("UPDATE Appointments SET status = ?, notes = CONCAT(IFNULL(notes,''), '\n', ?)
                                  WHERE id = ? AND doctor_id = ?");
            $stmt->execute([$newStatus, $notes, $appointmentId, $uid]);
        }

        echo json_encode(['success' => $stmt->rowCount() > 0]);
        break;

    // ========================
    // جلب الأوقات المتاحة لطبيب في تاريخ معين
    // ========================
    case 'available_times':
        $doctorId = (int)($_GET['doctor_id'] ?? 0);
        $date     = trim($_GET['date'] ?? '');

        if (!$doctorId || !$date) {
            echo json_encode(['error' => 'الطبيب والتاريخ مطلوبان']);
            break;
        }

        // الأوقات المحجوزة
        $stmt = $db->prepare("SELECT appointment_time FROM Appointments
                              WHERE doctor_id = ? AND appointment_date = ? AND status NOT IN ('cancelled')");
        $stmt->execute([$doctorId, $date]);
        $booked = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // أوقات العمل: 8:00 - 16:00 كل 30 دقيقة
        $allSlots = [];
        for ($h = 8; $h < 16; $h++) {
            $allSlots[] = sprintf('%02d:00:00', $h);
            $allSlots[] = sprintf('%02d:30:00', $h);
        }

        $available = array_values(array_diff($allSlots, $booked));
        echo json_encode(['available' => $available]);
        break;

    default:
        echo json_encode(['error' => 'إجراء غير معروف']);
}
