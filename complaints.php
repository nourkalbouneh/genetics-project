<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';

Auth::start();
Auth::requireLogin('/وراثه/login.php');

$userName   = Auth::name();
$userRole   = Auth::role();
$activePage = 'complaints';

$db  = (new Database())->connect();
$uid = Auth::id();
$msg = '';
$err = '';

// إرسال شكوى جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit') {
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$subject || !$message) {
        $err = 'يرجى ملء جميع الحقول.';
    } else {
        $stmt = $db->prepare('INSERT INTO complaints (account_id, subject, message) VALUES (?, ?, ?)');
        $stmt->execute([$uid, $subject, $message]);
        $msg = 'تم إرسال شكواك بنجاح — سيتواصل معك الفريق قريباً.';
    }
}

// جلب شكاوى المستخدم
$stmt = $db->prepare('SELECT * FROM complaints WHERE account_id = ? ORDER BY created_at DESC');
$stmt->execute([$uid]);
$complaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

$statusLabels = ['pending' => 'قيد المراجعة', 'reviewed' => 'تمت المراجعة', 'closed' => 'مغلقة'];
$statusColors = ['pending' => '#f59e0b', 'reviewed' => '#3b82f6', 'closed' => '#6b7280'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الشكاوى — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/design-system.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <link rel="stylesheet" href="assets/css/purple-accents.css">
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">📣 الشكاوى والاقتراحات</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip">👤 <?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>
        <main class="app-main" style="max-width:860px;">

            <?php if ($msg): ?>
            <div style="background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;border-radius:12px;padding:.9rem 1.2rem;margin-bottom:1.2rem;font-weight:600;">
                ✅ <?= htmlspecialchars($msg) ?>
            </div>
            <?php endif; ?>
            <?php if ($err): ?>
            <div style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;border-radius:12px;padding:.9rem 1.2rem;margin-bottom:1.2rem;font-weight:600;">
                ⚠️ <?= htmlspecialchars($err) ?>
            </div>
            <?php endif; ?>

            <!-- نموذج إرسال شكوى -->
            <div class="table-card" style="margin-bottom:1.5rem;">
                <h3 style="margin:0 0 1.2rem;font-size:1.05rem;color:#1e293b;border-bottom:1px solid #e2e8f0;padding-bottom:.7rem;">
                    📝 إرسال شكوى أو اقتراح جديد
                </h3>
                <form method="POST">
                    <input type="hidden" name="action" value="submit">
                    <div style="margin-bottom:1rem;">
                        <label style="display:block;font-size:.88rem;font-weight:700;color:#374151;margin-bottom:.4rem;">الموضوع</label>
                        <input type="text" name="subject" required
                               placeholder="مثال: مشكلة في التحليل، اقتراح تحسين..."
                               style="width:100%;padding:.7rem 1rem;border:1.5px solid #d1d5db;border-radius:10px;font-family:inherit;font-size:.92rem;box-sizing:border-box;">
                    </div>
                    <div style="margin-bottom:1.2rem;">
                        <label style="display:block;font-size:.88rem;font-weight:700;color:#374151;margin-bottom:.4rem;">تفاصيل الشكوى أو الاقتراح</label>
                        <textarea name="message" required rows="4"
                                  placeholder="اكتب تفاصيل شكواك أو اقتراحك هنا..."
                                  style="width:100%;padding:.7rem 1rem;border:1.5px solid #d1d5db;border-radius:10px;font-family:inherit;font-size:.92rem;resize:vertical;box-sizing:border-box;"></textarea>
                    </div>
                    <button type="submit"
                            style="background:linear-gradient(135deg,#4f46e5,#6d28d9);color:#fff;border:none;border-radius:10px;padding:.7rem 2rem;font-family:inherit;font-size:.95rem;font-weight:700;cursor:pointer;">
                        📤 إرسال
                    </button>
                </form>
            </div>

            <!-- قائمة شكاوى المستخدم -->
            <div class="table-card">
                <h3 style="margin:0 0 1.2rem;font-size:1.05rem;color:#1e293b;border-bottom:1px solid #e2e8f0;padding-bottom:.7rem;">
                    📋 شكاواي السابقة
                </h3>
                <?php if (empty($complaints)): ?>
                <div style="text-align:center;padding:2rem;color:#94a3b8;font-size:.95rem;">
                    لم ترسل أي شكوى بعد.
                </div>
                <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:1rem;">
                    <?php foreach ($complaints as $c):
                        $st    = $c['status'];
                        $stLbl = $statusLabels[$st] ?? $st;
                        $stClr = $statusColors[$st] ?? '#6b7280';
                    ?>
                    <div style="border:1px solid #e2e8f0;border-radius:12px;padding:1.1rem 1.3rem;background:#fafafa;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.5rem;flex-wrap:wrap;gap:.5rem;">
                            <span style="font-weight:700;color:#1e293b;font-size:.97rem;">
                                <?= htmlspecialchars($c['subject']) ?>
                            </span>
                            <span style="font-size:.78rem;font-weight:700;padding:.25rem .75rem;border-radius:20px;background:<?= $stClr ?>22;color:<?= $stClr ?>;border:1px solid <?= $stClr ?>55;">
                                <?= $stLbl ?>
                            </span>
                        </div>
                        <div style="font-size:.88rem;color:#475569;line-height:1.7;margin-bottom:.5rem;">
                            <?= nl2br(htmlspecialchars($c['message'])) ?>
                        </div>
                        <?php if ($c['admin_reply']): ?>
                        <div style="margin-top:.8rem;background:#eff6ff;border-right:3px solid #3b82f6;border-radius:8px;padding:.7rem 1rem;">
                            <div style="font-size:.78rem;font-weight:700;color:#1d4ed8;margin-bottom:.3rem;">💬 رد الإدارة:</div>
                            <div style="font-size:.88rem;color:#1e40af;line-height:1.6;"><?= nl2br(htmlspecialchars($c['admin_reply'])) ?></div>
                        </div>
                        <?php endif; ?>
                        <div style="margin-top:.5rem;font-size:.75rem;color:#94a3b8;">
                            <?= substr($c['created_at'], 0, 16) ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

        </main>
    </div>
</div>
</body>
</html>
