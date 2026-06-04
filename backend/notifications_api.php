<?php
/**
 * API الإشعارات — عدد الرسائل غير المقروءة + المواعيد المعلقة
 */
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Auth.php';

header('Content-Type: application/json; charset=utf-8');
Auth::start();

if (!Auth::check()) {
    echo json_encode(['unread_messages' => 0, 'pending_appointments' => 0]);
    exit;
}

$db = (new Database())->connect();
if (!$db) {
    echo json_encode(['unread_messages' => 0, 'pending_appointments' => 0]);
    exit;
}

$uid = Auth::id();

// عدد الرسائل غير المقروءة
$stmt = $db->prepare("SELECT COUNT(*) FROM Messages m
                      JOIN Conversations c ON c.id = m.conversation_id
                      WHERE m.is_read = 0 AND m.sender_id != ?
                      AND (c.patient_id = ? OR c.doctor_id = ?)");
$stmt->execute([$uid, $uid, $uid]);
$unreadMessages = (int)$stmt->fetchColumn();

// عدد المواعيد المعلقة (pending) أو المؤكدة القادمة
if (Auth::isDoctorOnly()) {
    // الطبيب يرى المواعيد التي بحاجة لتأكيده
    $stmt = $db->prepare("SELECT COUNT(*) FROM Appointments
                          WHERE doctor_id = ? AND status = 'pending'");
    $stmt->execute([$uid]);
} else {
    // المريض يرى مواعيده المؤكدة القادمة أو المعلقة
    $stmt = $db->prepare("SELECT COUNT(*) FROM Appointments
                          WHERE patient_id = ? AND status IN ('pending','confirmed')
                          AND appointment_date >= CURDATE()");
    $stmt->execute([$uid]);
}
$pendingAppointments = (int)$stmt->fetchColumn();

// ملاحظات الطبيب الجديدة للمريض (آخر 30 يوم)
$doctorNotes = 0;
if (!Auth::isDoctorOnly() && !Auth::isAdmin()) {
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM DoctorNotes dn
        JOIN AnalysisResults ar ON ar.id = dn.analysis_id
        WHERE ar.user_id = ?
          AND dn.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    ");
    $stmt->execute([$uid]);
    $doctorNotes = (int)$stmt->fetchColumn();
}

echo json_encode([
    'unread_messages'      => $unreadMessages,
    'pending_appointments' => $pendingAppointments,
    'doctor_notes'         => $doctorNotes,
]);
