<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';

Auth::start();
Auth::requireLogin('/وراثه/login.php');

// الأدمن فقط
if (!Auth::isAdmin()) {
    header('Location: index.php');
    exit;
}

$userName   = Auth::name();
$userRole   = Auth::role();
$activePage = 'admin';

$database = new Database();
$db = $database->connect();
$msg = '';

// معالجة تغيير الصلاحية
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $targetId = intval($_POST['user_id'] ?? 0);
    $action   = $_POST['action'] ?? '';

    if ($targetId && $targetId !== Auth::id()) {
        if ($action === 'set_role' && in_array($_POST['role'] ?? '', ['user','doctor','admin'])) {
            $stmt = $db->prepare('UPDATE Accounts SET role = ? WHERE id = ?');
            $stmt->execute([$_POST['role'], $targetId]);
            $msg = 'تم تحديث صلاحية المستخدم بنجاح.';
        } elseif ($action === 'delete') {
            $stmt = $db->prepare('DELETE FROM Accounts WHERE id = ?');
            $stmt->execute([$targetId]);
            $msg = 'تم حذف الحساب.';
        }
    }
}

// جلب جميع المستخدمين مع عدد تحليلاتهم
$stmt = $db->query('
    SELECT a.id, a.name, a.email, a.role, a.created_at,
           COUNT(DISTINCT u.id) AS analyses_count
    FROM Accounts a
    LEFT JOIN Users u ON u.account_id = a.id
    GROUP BY a.id
    ORDER BY a.created_at DESC
');
$accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total   = count($accounts);
$doctors = count(array_filter($accounts, fn($r) => $r['role'] === 'doctor'));
$admins  = count(array_filter($accounts, fn($r) => $r['role'] === 'admin'));
$users   = $total - $doctors - $admins;

// ===== إحصاءات المنصة =====
// جلب الشكاوى
$complaints = $db->query("
    SELECT c.*, a.name AS user_name, a.email AS user_email
    FROM complaints c
    JOIN Accounts a ON a.id = c.account_id
    ORDER BY c.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);

$complaintsCount  = count($complaints);
$pendingCount     = count(array_filter($complaints, fn($r) => $r['status'] === 'pending'));

// معالجة رد الأدمن على شكوى
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'reply_complaint') {
        $cid   = intval($_POST['complaint_id'] ?? 0);
        $reply = trim($_POST['admin_reply'] ?? '');
        $cst   = $_POST['complaint_status'] ?? 'reviewed';
        if ($cid && $reply) {
            $stmt = $db->prepare('UPDATE complaints SET admin_reply=?, status=?, updated_at=NOW() WHERE id=?');
            $stmt->execute([$reply, $cst, $cid]);
            $msg = 'تم إرسال الرد بنجاح.';
            header('Location: admin.php#complaints'); exit;
        }
    } elseif ($_POST['action'] === 'change_status') {
        $cid = intval($_POST['complaint_id'] ?? 0);
        $cst = $_POST['complaint_status'] ?? 'reviewed';
        if ($cid && in_array($cst, ['pending','reviewed','closed'])) {
            $stmt = $db->prepare('UPDATE complaints SET status=?, updated_at=NOW() WHERE id=?');
            $stmt->execute([$cst, $cid]);
            header('Location: admin.php#complaints'); exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة الأدمن — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">⚙️ إدارة المستخدمين</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip">👤 <?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>
        <main class="app-main">

            <div class="admin-header">
                <h1>⚙️ إدارة المستخدمين</h1>
                <p>إدارة حسابات المنصة وتغيير الصلاحيات</p>
            </div>

            <?php if ($msg): ?>
            <div class="msg-ok">✅ <?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <!-- ملخص -->
            <div class="summary-bar">
                <div class="sum-box">
                    <div class="sum-num"><?= $total ?></div>
                    <div class="sum-lbl">إجمالي الحسابات</div>
                </div>
                <div class="sum-box green">
                    <div class="sum-num"><?= $users ?></div>
                    <div class="sum-lbl">مستخدمون عاديون</div>
                </div>
                <div class="sum-box orange">
                    <div class="sum-num"><?= $doctors ?></div>
                    <div class="sum-lbl">أطباء</div>
                </div>
                <div class="sum-box red">
                    <div class="sum-num"><?= $admins ?></div>
                    <div class="sum-lbl">مسؤولون</div>
                </div>
            </div>

            <!-- ===== قسم الشكاوى ===== -->
            <div id="complaints" class="table-card" style="margin-bottom:1.5rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.2rem;border-bottom:1px solid #e2e8f0;padding-bottom:.7rem;">
                    <h3 style="margin:0;font-size:1.05rem;color:#1e293b;">📣 الشكاوى والاقتراحات</h3>
                    <div style="display:flex;gap:.6rem;">
                        <span style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;border-radius:20px;padding:.2rem .8rem;font-size:.8rem;font-weight:700;">
                            قيد المراجعة: <?= $pendingCount ?>
                        </span>
                        <span style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;border-radius:20px;padding:.2rem .8rem;font-size:.8rem;font-weight:700;">
                            الإجمالي: <?= $complaintsCount ?>
                        </span>
                    </div>
                </div>

                <?php if (empty($complaints)): ?>
                <div style="text-align:center;padding:2rem;color:#94a3b8;">لا توجد شكاوى بعد.</div>
                <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:1rem;">
                    <?php
                    $stLabels = ['pending'=>'قيد المراجعة','reviewed'=>'تمت المراجعة','closed'=>'مغلقة'];
                    $stColors = ['pending'=>'#f59e0b','reviewed'=>'#3b82f6','closed'=>'#6b7280'];
                    foreach ($complaints as $c):
                        $st = $c['status'];
                        $stLbl = $stLabels[$st] ?? $st;
                        $stClr = $stColors[$st] ?? '#6b7280';
                    ?>
                    <div style="border:1px solid #e2e8f0;border-radius:12px;padding:1.1rem 1.3rem;background:<?= $st==='pending' ? '#fffbeb' : '#fafafa' ?>;">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:.5rem;margin-bottom:.5rem;">
                            <div>
                                <span style="font-weight:700;color:#1e293b;"><?= htmlspecialchars($c['subject']) ?></span>
                                <span style="margin-right:.6rem;font-size:.8rem;color:#64748b;">
                                    — <?= htmlspecialchars($c['user_name']) ?>
                                    (<?= htmlspecialchars($c['user_email']) ?>)
                                </span>
                            </div>
                            <span style="font-size:.78rem;font-weight:700;padding:.25rem .75rem;border-radius:20px;background:<?= $stClr ?>22;color:<?= $stClr ?>;border:1px solid <?= $stClr ?>55;">
                                <?= $stLbl ?>
                            </span>
                        </div>
                        <div style="font-size:.88rem;color:#475569;line-height:1.7;margin-bottom:.7rem;">
                            <?= nl2br(htmlspecialchars($c['message'])) ?>
                        </div>
                        <?php if ($c['admin_reply']): ?>
                        <div style="background:#eff6ff;border-right:3px solid #3b82f6;border-radius:8px;padding:.6rem 1rem;margin-bottom:.7rem;">
                            <div style="font-size:.78rem;font-weight:700;color:#1d4ed8;margin-bottom:.2rem;">💬 ردك السابق:</div>
                            <div style="font-size:.85rem;color:#1e40af;"><?= nl2br(htmlspecialchars($c['admin_reply'])) ?></div>
                        </div>
                        <?php endif; ?>
                        <!-- أزرار تغيير الحالة السريع -->
                        <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.8rem;">
                            <?php
                            $quickBtns = [
                                'pending'  => ['قيد المراجعة', '#f59e0b'],
                                'reviewed' => ['تمت المراجعة', '#3b82f6'],
                                'closed'   => ['مغلقة',        '#6b7280'],
                            ];
                            foreach ($quickBtns as $val => [$lbl, $clr]):
                                $active = $st === $val;
                            ?>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="action" value="change_status">
                                <input type="hidden" name="complaint_id" value="<?= $c['id'] ?>">
                                <input type="hidden" name="complaint_status" value="<?= $val ?>">
                                <button type="submit" style="
                                    padding:.28rem .8rem;font-size:.78rem;font-weight:700;
                                    border-radius:20px;cursor:pointer;font-family:inherit;
                                    border:1.5px solid <?= $clr ?>;
                                    background:<?= $active ? $clr : 'transparent' ?>;
                                    color:<?= $active ? '#fff' : $clr ?>;
                                    <?= $active ? 'cursor:default;' : '' ?>
                                "><?= $lbl ?></button>
                            </form>
                            <?php endforeach; ?>
                        </div>
                        <!-- نموذج الرد -->
                        <details style="margin-top:.6rem;">
                            <summary style="cursor:pointer;font-size:.85rem;font-weight:700;color:#4f46e5;">
                                ✏️ <?= $c['admin_reply'] ? 'تعديل الرد' : 'رد على الشكوى' ?>
                            </summary>
                            <form method="POST" style="margin-top:.8rem;display:flex;flex-direction:column;gap:.7rem;">
                                <input type="hidden" name="action" value="reply_complaint">
                                <input type="hidden" name="complaint_id" value="<?= $c['id'] ?>">
                                <textarea name="admin_reply" rows="3" required
                                    placeholder="اكتب ردك هنا..."
                                    style="width:100%;padding:.6rem .9rem;border:1.5px solid #d1d5db;border-radius:8px;font-family:inherit;font-size:.88rem;resize:vertical;box-sizing:border-box;"><?= htmlspecialchars($c['admin_reply'] ?? '') ?></textarea>
                                <div style="display:flex;gap:.8rem;align-items:center;flex-wrap:wrap;">
                                    <select name="complaint_status"
                                        style="padding:.5rem .8rem;border:1.5px solid #d1d5db;border-radius:8px;font-family:inherit;font-size:.85rem;">
                                        <option value="reviewed" <?= $st==='reviewed'?'selected':'' ?>>تمت المراجعة</option>
                                        <option value="closed"   <?= $st==='closed'  ?'selected':'' ?>>مغلقة</option>
                                        <option value="pending"  <?= $st==='pending' ?'selected':'' ?>>قيد المراجعة</option>
                                    </select>
                                    <button type="submit"
                                        style="background:linear-gradient(135deg,#4f46e5,#6d28d9);color:#fff;border:none;border-radius:8px;padding:.5rem 1.4rem;font-family:inherit;font-size:.88rem;font-weight:700;cursor:pointer;">
                                        إرسال الرد
                                    </button>
                                </div>
                            </form>
                        </details>
                        <div style="margin-top:.5rem;font-size:.73rem;color:#94a3b8;"><?= substr($c['created_at'],0,16) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- جدول المستخدمين -->
            <div class="table-card">
                <div class="page-header" style="margin-bottom:1rem;">
                    <h3 style="margin:0;font-size:1rem;">👥 قائمة الحسابات</h3>
                    <div class="search-wrap" style="width:260px;margin:0;">
                        <span class="search-icon">🔍</span>
                        <input type="text" id="searchInput" placeholder="بحث بالاسم أو البريد...">
                    </div>
                </div>
                <table id="usersTable">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>الاسم</th>
                            <th>البريد الإلكتروني</th>
                            <th>الصلاحية</th>
                            <th>التحليلات</th>
                            <th>تاريخ التسجيل</th>
                            <th>تغيير الصلاحية</th>
                            <th>حذف</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($accounts as $i => $acc): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <?= htmlspecialchars($acc['name']) ?>
                            <?php if ($acc['id'] == Auth::id()): ?><span class="me-badge">أنا</span><?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($acc['email']) ?></td>
                        <td>
                            <?php
                            $roleClass = 'badge badge-' . ($acc['role'] === 'admin' ? 'admin' : ($acc['role'] === 'doctor' ? 'doctor' : 'user'));
                            $roleLabel = ['user' => 'مستخدم', 'doctor' => 'طبيب', 'admin' => 'أدمن'][$acc['role']] ?? $acc['role'];
                            ?>
                            <span class="<?= $roleClass ?>"><?= $roleLabel ?></span>
                        </td>
                        <td><strong><?= (int)$acc['analyses_count'] ?></strong></td>
                        <td><?= substr($acc['created_at'] ?? '', 0, 10) ?></td>
                        <td>
                            <?php if ($acc['id'] != Auth::id()): ?>
                            <form method="POST" style="display:flex;gap:.4rem;align-items:center;">
                                <input type="hidden" name="user_id" value="<?= $acc['id'] ?>">
                                <input type="hidden" name="action" value="set_role">
                                <select name="role" class="role-select">
                                    <option value="user"   <?= $acc['role'] === 'user'   ? 'selected' : '' ?>>مستخدم</option>
                                    <option value="doctor" <?= $acc['role'] === 'doctor' ? 'selected' : '' ?>>طبيب</option>
                                    <option value="admin"  <?= $acc['role'] === 'admin'  ? 'selected' : '' ?>>أدمن</option>
                                </select>
                                <button type="submit" class="btn-sm save">حفظ</button>
                            </form>
                            <?php else: ?>
                            <span style="color:#94a3b8;font-size:.82rem;">حسابك الحالي</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($acc['id'] != Auth::id()): ?>
                            <form method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذا الحساب وجميع بياناته؟');">
                                <input type="hidden" name="user_id" value="<?= $acc['id'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn-sm delete">حذف</button>
                            </form>
                            <?php else: ?>
                            —
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </main>
        <footer class="app-footer">منصة التنبؤ الصحي والجيني للأبناء قبل الزواج — جميع الحقوق محفوظة © <?= date('Y') ?> &nbsp;|&nbsp; <a href="about.php">عن المنصة</a> &nbsp;|&nbsp; <a href="contact.php">تواصل معنا</a></footer>
    </div>
</div>

<script>
document.getElementById('searchInput').addEventListener('input', function() {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('#usersTable tbody tr').forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
    });
});
</script>
</body>
</html>
