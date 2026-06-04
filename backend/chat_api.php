<?php
/**
 * API المحادثات — إنشاء، إرسال (مع ملفات/صور)، جلب الرسائل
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

// =========================================================
// Migration تلقائي: إضافة أعمدة المرفقات إذا غير موجودة
// =========================================================
$HAS_ATTACHMENTS = false;
try {
    $cols = $db->query("SHOW COLUMNS FROM Messages")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('attachment_url', $cols, true)) {
        try { $db->exec("ALTER TABLE Messages ADD COLUMN attachment_url VARCHAR(500) NULL AFTER message"); } catch (Throwable $e) {}
    }
    if (!in_array('attachment_type', $cols, true)) {
        try { $db->exec("ALTER TABLE Messages ADD COLUMN attachment_type VARCHAR(20) NULL AFTER attachment_url"); } catch (Throwable $e) {}
    }
    if (!in_array('attachment_name', $cols, true)) {
        try { $db->exec("ALTER TABLE Messages ADD COLUMN attachment_name VARCHAR(255) NULL AFTER attachment_type"); } catch (Throwable $e) {}
    }
    // إعادة الفحص بعد محاولة الـALTER
    $cols = $db->query("SHOW COLUMNS FROM Messages")->fetchAll(PDO::FETCH_COLUMN);
    $HAS_ATTACHMENTS = in_array('attachment_url', $cols, true);
} catch (Throwable $e) { /* ignore */ }

/**
 * Insert رسالة متكيّف مع/بدون أعمدة المرفقات
 */
function insertMessage(PDO $db, int $convId, int $senderId, string $message, ?array $att): int {
    global $HAS_ATTACHMENTS;
    if ($HAS_ATTACHMENTS) {
        $stmt = $db->prepare("INSERT INTO Messages (conversation_id, sender_id, message, attachment_url, attachment_type, attachment_name) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$convId, $senderId, $message, $att['url'] ?? null, $att['type'] ?? null, $att['name'] ?? null]);
    } else {
        // fallback: لا أعمدة مرفقات — نكتب الرابط داخل النص
        $text = $message;
        if ($att) $text = trim($text . "\n📎 " . ($att['name'] ?? 'مرفق') . ": " . $att['url']);
        $stmt = $db->prepare("INSERT INTO Messages (conversation_id, sender_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$convId, $senderId, $text]);
    }
    return (int)$db->lastInsertId();
}

/**
 * يعالج رفع ملف واحد إن وُجد ويُعيد [url, type, originalName] أو null.
 * @return array|null [url, type('image'|'file'), name]
 */
function handleUpload(): ?array {
    if (empty($_FILES['attachment']) || $_FILES['attachment']['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES['attachment'];
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('فشل رفع الملف (خطأ: ' . $f['error'] . ')');
    }
    if ($f['size'] > 10 * 1024 * 1024) { // 10MB
        throw new RuntimeException('حجم الملف يتجاوز 10 ميجا');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($f['tmp_name']);

    $imageMimes = ['image/jpeg','image/png','image/gif','image/webp'];
    $fileMimes  = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain','text/csv',
        'application/zip','application/x-rar-compressed','application/x-zip-compressed',
    ];
    $allowed = array_merge($imageMimes, $fileMimes);
    if (!in_array($mime, $allowed, true)) {
        throw new RuntimeException('نوع الملف غير مدعوم');
    }
    $type = in_array($mime, $imageMimes, true) ? 'image' : 'file';

    // مجلد التخزين
    $sub = date('Y/m');
    $dir = __DIR__ . '/../uploads/chat/' . $sub;
    if (!is_dir($dir)) @mkdir($dir, 0755, true);

    $origName = preg_replace('/[\/\\\\:"*?<>|]+/', '_', $f['name']);
    $ext      = pathinfo($origName, PATHINFO_EXTENSION);
    $safeBase = bin2hex(random_bytes(8)) . '_' . time();
    $fileName = $safeBase . ($ext ? '.' . strtolower($ext) : '');
    $dest     = $dir . '/' . $fileName;

    if (!move_uploaded_file($f['tmp_name'], $dest)) {
        throw new RuntimeException('تعذّر حفظ الملف');
    }

    return [
        'url'  => 'uploads/chat/' . $sub . '/' . $fileName,
        'type' => $type,
        'name' => $origName,
    ];
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    // ====================================================
    // جلب الطرف الآخر (طبيب يرى المرضى، مريض يرى الأطباء)
    // ====================================================
    case 'get_doctors':
        if (Auth::isDoctor()) {
            $stmt = $db->prepare("SELECT id, name FROM Accounts WHERE role = 'user' ORDER BY name");
        } else {
            $stmt = $db->prepare("SELECT id, name FROM Accounts WHERE role IN ('doctor','admin') ORDER BY name");
        }
        $stmt->execute();
        echo json_encode(['contacts' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        break;

    // ====================================================
    // إنشاء محادثة (الرسالة الأولى قد تحتوي ملف/صورة)
    // ====================================================
    case 'create':
        $otherId    = (int)($_POST['other_id'] ?? 0);
        $subject    = trim($_POST['subject'] ?? '');
        $analysisId = (int)($_POST['analysis_id'] ?? 0) ?: null;
        $message    = trim($_POST['message'] ?? '');

        try {
            $att = handleUpload();
        } catch (Throwable $e) {
            echo json_encode(['error' => $e->getMessage()]);
            break;
        }

        if (!$otherId || !$subject || (!$message && !$att)) {
            echo json_encode(['error' => 'الطرف والموضوع والرسالة/المرفق مطلوبة']);
            break;
        }

        $myId = Auth::id();
        if (Auth::isDoctor()) { $doctorId = $myId; $patientId = $otherId; }
        else                  { $patientId = $myId; $doctorId = $otherId; }

        $stmt = $db->prepare("INSERT INTO Conversations (patient_id, doctor_id, analysis_id, subject) VALUES (?, ?, ?, ?)");
        $stmt->execute([$patientId, $doctorId, $analysisId, $subject]);
        $convId = (int)$db->lastInsertId();

        try {
            insertMessage($db, $convId, $myId, $message, $att);
        } catch (Throwable $e) {
            echo json_encode(['error' => 'فشل حفظ الرسالة: ' . $e->getMessage()]);
            break;
        }

        echo json_encode(['success' => true, 'conversation_id' => $convId]);
        break;

    // ====================================================
    // قائمة محادثات المستخدم (فقط التي تحتوي رسائل)
    // ====================================================
    case 'list':
        $uid = Auth::id();
        $isDoctor = Auth::isDoctor();

        // تنظيف تلقائي: حذف المحادثات التي لا تحتوي رسائل (orphans)
        try {
            $db->exec("DELETE FROM Conversations
                       WHERE id NOT IN (SELECT DISTINCT conversation_id FROM Messages WHERE conversation_id IS NOT NULL)");
        } catch (Throwable $e) { /* ignore */ }

        $sql = "SELECT c.*,
                    p.name AS patient_name, d.name AS doctor_name,
                    (SELECT COUNT(*) FROM Messages m WHERE m.conversation_id = c.id AND m.is_read = 0 AND m.sender_id != ?) AS unread
                FROM Conversations c
                JOIN Accounts p ON p.id = c.patient_id
                JOIN Accounts d ON d.id = c.doctor_id
                WHERE " . ($isDoctor ? "(c.doctor_id = ? OR c.patient_id = ?)" : "c.patient_id = ?") . "
                  AND EXISTS (SELECT 1 FROM Messages m2 WHERE m2.conversation_id = c.id)
                ORDER BY c.updated_at DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute($isDoctor ? [$uid, $uid, $uid] : [$uid, $uid]);
        echo json_encode(['conversations' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        break;

    // ====================================================
    // حذف محادثة (وجميع رسائلها)
    // ====================================================
    case 'delete':
        $convId = (int)($_POST['conversation_id'] ?? 0);
        $uid = Auth::id();

        $stmt = $db->prepare("SELECT id FROM Conversations WHERE id = ? AND (patient_id = ? OR doctor_id = ?)");
        $stmt->execute([$convId, $uid, $uid]);
        if (!$stmt->fetch()) { echo json_encode(['error' => 'غير مصرح']); break; }

        $db->prepare("DELETE FROM Messages WHERE conversation_id = ?")->execute([$convId]);
        $db->prepare("DELETE FROM Conversations WHERE id = ?")->execute([$convId]);

        echo json_encode(['success' => true]);
        break;

    // ====================================================
    // جلب رسائل محادثة
    // ====================================================
    case 'messages':
        $convId = (int)($_GET['conversation_id'] ?? 0);
        $uid = Auth::id();

        $stmt = $db->prepare("SELECT * FROM Conversations WHERE id = ? AND (patient_id = ? OR doctor_id = ?)");
        $stmt->execute([$convId, $uid, $uid]);
        $conv = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$conv) { echo json_encode(['error' => 'محادثة غير موجودة']); break; }

        // تعليم المقروءة
        $stmt = $db->prepare("UPDATE Messages SET is_read = 1 WHERE conversation_id = ? AND sender_id != ?");
        $stmt->execute([$convId, $uid]);

        $stmt = $db->prepare("SELECT m.*, a.name AS sender_name, a.role AS sender_role
                              FROM Messages m
                              JOIN Accounts a ON a.id = m.sender_id
                              WHERE m.conversation_id = ?
                              ORDER BY m.created_at ASC");
        $stmt->execute([$convId]);

        echo json_encode([
            'conversation' => $conv,
            'messages'     => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
        break;

    // ====================================================
    // إرسال رسالة (نص و/أو ملف)
    // ====================================================
    case 'send':
        $convId  = (int)($_POST['conversation_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');
        $uid     = Auth::id();

        try {
            $att = handleUpload();
        } catch (Throwable $e) {
            echo json_encode(['error' => $e->getMessage()]);
            break;
        }

        if (!$convId || (!$message && !$att)) {
            echo json_encode(['error' => 'رسالة نصية أو مرفق مطلوب']);
            break;
        }

        $stmt = $db->prepare("SELECT id FROM Conversations WHERE id = ? AND (patient_id = ? OR doctor_id = ?)");
        $stmt->execute([$convId, $uid, $uid]);
        if (!$stmt->fetch()) { echo json_encode(['error' => 'غير مصرح']); break; }

        try {
            $mid = insertMessage($db, $convId, $uid, $message, $att);
        } catch (Throwable $e) {
            echo json_encode(['error' => 'فشل حفظ الرسالة: ' . $e->getMessage()]);
            break;
        }

        $db->prepare("UPDATE Conversations SET updated_at = NOW() WHERE id = ?")->execute([$convId]);

        echo json_encode(['success' => true, 'message_id' => $mid]);
        break;

    // ====================================================
    // عدد الرسائل غير المقروءة
    // ====================================================
    case 'unread_count':
        $uid = Auth::id();
        $stmt = $db->prepare("SELECT COUNT(*) FROM Messages m
                              JOIN Conversations c ON c.id = m.conversation_id
                              WHERE m.is_read = 0 AND m.sender_id != ?
                              AND (c.patient_id = ? OR c.doctor_id = ?)");
        $stmt->execute([$uid, $uid, $uid]);
        echo json_encode(['count' => (int)$stmt->fetchColumn()]);
        break;

    default:
        echo json_encode(['error' => 'إجراء غير معروف']);
}
