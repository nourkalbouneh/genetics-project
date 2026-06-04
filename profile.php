<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';
Auth::start();
Auth::requireLogin('/وراثه/login.php');
$userName = Auth::name();
$userRole = Auth::role();
$userId   = Auth::id();
$activePage = 'profile';

$db = (new Database())->connect();
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_info') {
        $name  = trim($_POST['name']  ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $phoneColExists = $db->query("SHOW COLUMNS FROM Accounts LIKE 'phone'")->rowCount() > 0;
        if (!$name || !$email) {
            $error = 'الاسم والبريد الإلكتروني مطلوبان.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'البريد الإلكتروني غير صالح.';
        } elseif ($phone && !preg_match('/^\+?[0-9\s\-]{7,20}$/', $phone)) {
            $error = 'صيغة رقم الهاتف غير صحيحة.';
        } else {
            $chk = $db->prepare('SELECT id FROM Accounts WHERE email=? AND id!=?');
            $chk->execute([$email, $userId]);
            if ($chk->fetch()) {
                $error = 'هذا البريد الإلكتروني مستخدم من حساب آخر.';
            } else {
                if ($phoneColExists) {
                    $db->prepare('UPDATE Accounts SET name=?, email=?, phone=? WHERE id=?')
                       ->execute([$name, $email, $phone ?: null, $userId]);
                } else {
                    $db->prepare('UPDATE Accounts SET name=?, email=? WHERE id=?')
                       ->execute([$name, $email, $userId]);
                }
                $_SESSION['acc']['name']  = $name;
                $_SESSION['acc']['email'] = $email;
                $userName = $name;
                $success  = 'تم تحديث البيانات بنجاح.';
            }
        }
    }

    if ($action === 'change_password') {
        $cur  = $_POST['current_password'] ?? '';
        $new  = $_POST['new_password'] ?? '';
        $conf = $_POST['confirm_password'] ?? '';
        $row  = $db->prepare('SELECT password FROM Accounts WHERE id=?');
        $row->execute([$userId]);
        $hash = $row->fetchColumn();
        if (!password_verify($cur, $hash)) {
            $error = 'كلمة المرور الحالية غير صحيحة.';
        } elseif (strlen($new) < 6) {
            $error = 'كلمة المرور الجديدة يجب أن تكون 6 أحرف على الأقل.';
        } elseif ($new !== $conf) {
            $error = 'كلمتا المرور الجديدتان غير متطابقتين.';
        } else {
            $db->prepare('UPDATE Accounts SET password=? WHERE id=?')
               ->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
            $success = 'تم تغيير كلمة المرور بنجاح.';
        }
    }
}

// تحقق من وجود عمود phone قبل طلبه (يتجنب الخطأ قبل تشغيل migrate.php)
$hasPhone = $db->query("SHOW COLUMNS FROM Accounts LIKE 'phone'")->rowCount() > 0;
$accCols  = $hasPhone ? 'name, email, phone, role, created_at' : 'name, email, role, created_at';
$acc = $db->prepare("SELECT $accCols FROM Accounts WHERE id=?");
$acc->execute([$userId]);
$acc = $acc->fetch(PDO::FETCH_ASSOC);
if (!isset($acc['phone'])) $acc['phone'] = '';

$totalAnalyses = 0;
if ($db->query("SHOW TABLES LIKE 'AnalysisResults'")->rowCount() > 0) {
    $statsQ = $db->prepare('SELECT COUNT(*) FROM AnalysisResults ar LEFT JOIN Users u ON ar.user_id = u.id WHERE u.account_id=?');
    $statsQ->execute([$userId]);
    $totalAnalyses = (int)$statsQ->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الملف الشخصي — التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">👤 الملف الشخصي</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip"><?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>
        <main class="app-main" style="max-width:780px;margin:0 auto;padding:2rem 1.2rem;">

            <?php if ($success): ?>
                <div class="alert alert-success" style="margin-bottom:1.2rem;">✅ <?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger" style="margin-bottom:1.2rem;">❌ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <!-- بطاقة الهوية -->
            <div class="card" style="margin-bottom:1.5rem;padding:2rem;display:flex;align-items:center;gap:1.5rem;flex-wrap:wrap;">
                <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,#a78bfa,#8b5cf6);display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:800;color:#fff;flex-shrink:0;">
                    <?= mb_strtoupper(mb_substr($acc['name'], 0, 1)) ?>
                </div>
                <div style="flex:1;min-width:0;">
                    <div style="font-size:1.3rem;font-weight:800;color:var(--ink-900);"><?= htmlspecialchars($acc['name']) ?></div>
                    <div style="color:var(--ink-500);font-size:.93rem;margin:.2rem 0;"><?= htmlspecialchars($acc['email']) ?></div>
                    <?php if ($acc['phone']): ?>
                    <div style="color:var(--ink-500);font-size:.93rem;margin:.15rem 0;">📱 <?= htmlspecialchars($acc['phone']) ?></div>
                    <?php endif; ?>
                    <span class="badge <?= $acc['role']==='admin'?'badge-admin':($acc['role']==='doctor'?'badge-doctor':'') ?>">
                        <?= $acc['role']==='admin'?'مسؤول':($acc['role']==='doctor'?'طبيب':'مستخدم') ?>
                    </span>
                </div>
                <div style="text-align:center;">
                    <div style="font-size:1rem;font-weight:700;color:var(--ink-700);"><?= $acc['created_at'] ? date('Y', strtotime($acc['created_at'])) : '—' ?></div>
                    <div style="font-size:.8rem;color:var(--ink-400);">سنة الانضمام</div>
                </div>
            </div>

            <!-- تحديث البيانات -->
            <div class="card" style="margin-bottom:1.5rem;padding:1.8rem;">
                <h2 style="font-size:1.1rem;margin-bottom:1.2rem;color:var(--ink-900);">✏️ تعديل البيانات الشخصية</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="update_info">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
                        <div class="form-group" style="margin:0;">
                            <label>الاسم الكامل</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($acc['name']) ?>" required>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>البريد الإلكتروني</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($acc['email']) ?>" required>
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom:1rem;">
                        <label>رقم الهاتف <span style="font-weight:400;color:var(--ink-400);font-size:.85rem;">(اختياري)</span></label>
                        <input type="tel" name="phone" placeholder="مثال: 0599123456" value="<?= htmlspecialchars($acc['phone'] ?? '') ?>">
                    </div>
                    <button type="submit" style="margin-top:.5rem;width:100%;padding:.85rem;background:var(--accent,#7c3aed);color:#fff;border:none;border-radius:12px;font-size:1rem;font-weight:700;font-family:inherit;cursor:pointer;letter-spacing:.02em;transition:background .2s;" onmouseover="this.style.background='#6d28d9'" onmouseout="this.style.background='var(--accent,#7c3aed)'">💾 حفظ التغييرات</button>
                </form>
            </div>

            <!-- تغيير كلمة المرور -->
            <div class="card" style="padding:1.8rem;">
                <h2 style="font-size:1.1rem;margin-bottom:1.2rem;color:var(--ink-900);">🔐 تغيير كلمة المرور</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <div class="form-group">
                        <label>كلمة المرور الحالية</label>
                        <input type="password" name="current_password" required>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                        <div class="form-group" style="margin:0;">
                            <label>كلمة المرور الجديدة</label>
                            <input type="password" name="new_password" minlength="6" required>
                        </div>
                        <div class="form-group" style="margin:0;">
                            <label>تأكيد كلمة المرور</label>
                            <input type="password" name="confirm_password" required>
                        </div>
                    </div>
                    <button type="submit" style="margin-top:1.2rem;width:100%;padding:.85rem;background:#1e293b;color:#fff;border:none;border-radius:12px;font-size:1rem;font-weight:700;font-family:inherit;cursor:pointer;letter-spacing:.02em;transition:background .2s;" onmouseover="this.style.background='#0f172a'" onmouseout="this.style.background='#1e293b'">🔒 تغيير كلمة المرور</button>
                </form>
            </div>

        </main>
        <footer class="app-footer">منصة التنبؤ الجيني &copy; <?= date('Y') ?></footer>
    </div>
</div>
</body>
</html>
