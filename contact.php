<?php
require_once 'backend/Auth.php';
require_once 'backend/Database.php';
Auth::start();
Auth::requireLogin('/وراثه/login.php');
$userName   = Auth::name();
$userRole   = Auth::role();
$activePage = 'contact';

$db  = (new Database())->connect();
$uid = Auth::id();

$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cname    = trim($_POST['cname']    ?? '');
    $cemail   = trim($_POST['cemail']   ?? '');
    $csubject = trim($_POST['csubject'] ?? '');
    $cmsg     = trim($_POST['cmsg']     ?? '');
    if (!$cname || !$cemail || !$cmsg) {
        $error = 'يرجى ملء جميع الحقول المطلوبة.';
    } elseif (!filter_var($cemail, FILTER_VALIDATE_EMAIL)) {
        $error = 'صيغة البريد الإلكتروني غير صحيحة.';
    } else {
        $stmt = $db->prepare('INSERT INTO complaints (account_id, subject, message) VALUES (?, ?, ?)');
        $stmt->execute([$uid, $csubject ?: 'استفسار عام', $cmsg]);
        $success = 'تم إرسال رسالتك بنجاح! سيتواصل معك فريقنا قريباً.';
    }
}

// جلب رسائل المستخدم السابقة
$stmt = $db->prepare('SELECT * FROM complaints WHERE account_id = ? ORDER BY created_at DESC');
$stmt->execute([$uid]);
$myComplaints = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stLabels = ['pending' => 'قيد المراجعة', 'reviewed' => 'تمت المراجعة', 'closed' => 'مغلقة'];
$stColors  = ['pending' => '#f59e0b',       'reviewed' => '#3b82f6',       'closed' => '#6b7280'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تواصل معنا — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">✉️ تواصل معنا</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip">👤 <?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>

        <main class="app-main">

<!-- Hero -->
<div class="contact-hero">
    <div style="position:relative;z-index:1;">
        <div class="hero-badge">✉️ نحن نسمعك</div>
        <h1>تواصل معنا</h1>
        <p>فريقنا مستعد للإجابة على استفساراتك ومساعدتك</p>
    </div>
</div>

<div class="contact-layout">

    <div class="form-card">
        <h2>📨 أرسل رسالة</h2>
        <p>سيتواصل معك فريقنا خلال 24-48 ساعة عمل</p>

        <?php if ($success): ?>
        <div class="msg-ok">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="msg-err">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST" action="contact.php" autocomplete="off">
            <div class="f-row">
                <div class="f-group">
                    <label>الاسم الكامل <span class="req">*</span></label>
                    <div class="input-wrap">
                        <span class="ico">👤</span>
                        <input type="text" name="cname" required autocomplete="off"
                               value="<?= htmlspecialchars($_POST['cname'] ?? ($userName ?: '')) ?>">
                    </div>
                </div>
                <div class="f-group">
                    <label>البريد الإلكتروني <span class="req">*</span></label>
                    <div class="input-wrap">
                        <span class="ico">📧</span>
                        <input type="email" name="cemail" required autocomplete="off"
                               value="<?= htmlspecialchars($_POST['cemail'] ?? '') ?>">
                    </div>
                </div>
            </div>
            <div class="f-group">
                <label>موضوع الرسالة</label>
                <div class="input-wrap">
                    <span class="ico">📌</span>
                    <select name="csubject">
                        <option value="استفسار عام">استفسار عام</option>
                        <option value="مشكلة تقنية">مشكلة تقنية</option>
                        <option value="اقتراح تحسين">اقتراح تحسين</option>
                        <option value="طلب شراكة">طلب شراكة</option>
                        <option value="الإبلاغ عن خطأ">الإبلاغ عن خطأ</option>
                        <option value="أخرى">أخرى</option>
                    </select>
                </div>
            </div>
            <div class="f-group">
                <label>رسالتك <span class="req">*</span></label>
                <textarea name="cmsg" required placeholder="اكتب رسالتك هنا..."><?= htmlspecialchars($_POST['cmsg'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn-send">إرسال الرسالة ←</button>
        </form>
        <?php else: ?>
        <div style="text-align:center;margin-top:1.5rem;">
            <div style="font-size:4rem;margin-bottom:1rem;">🎉</div>
            <p style="color:#5a8ab0;margin-bottom:1.5rem;">شكراً لتواصلك معنا! سنرد عليك قريباً.</p>
            <a href="contact.php" style="background:linear-gradient(135deg,var(--primary),var(--accent));color:#fff;padding:.75rem 2rem;border-radius:12px;text-decoration:none;font-weight:700;display:inline-block;">إرسال رسالة أخرى</a>
        </div>
        <?php endif; ?>
    </div>

    <div class="contact-sidebar">

        <div class="info-card">
            <h3>📍 معلومات التواصل</h3>
            <div class="info-item">
                <div class="info-ico">📧</div>
                <div class="info-txt">
                    <strong>البريد الإلكتروني</strong>
                    <span>genetic-platform@example.com</span>
                </div>
            </div>
            <div class="info-item">
                <div class="info-ico">🕒</div>
                <div class="info-txt">
                    <strong>ساعات العمل</strong>
                    <span>الأحد – الخميس، 9ص – 5م</span>
                </div>
            </div>
            <div class="info-item">
                <div class="info-ico">⏱️</div>
                <div class="info-txt">
                    <strong>وقت الاستجابة</strong>
                    <span>خلال 24-48 ساعة عمل</span>
                </div>
            </div>
            <div class="info-item">
                <div class="info-ico">🌍</div>
                <div class="info-txt">
                    <strong>اللغة</strong>
                    <span>العربية والإنجليزية</span>
                </div>
            </div>
        </div>

        <div class="faq-card">
            <h3>❓ أسئلة شائعة</h3>
            <div class="faq-item" onclick="toggleFaq(this)">
                <div class="faq-q">هل النتائج دقيقة طبياً؟</div>
                <div class="faq-a">النتائج مبنية على قواعد الوراثة المندلية وهي احتمالات إحصائية. لا تُغني عن استشارة طبيب متخصص.</div>
            </div>
            <div class="faq-item" onclick="toggleFaq(this)">
                <div class="faq-q">هل بياناتي آمنة؟</div>
                <div class="faq-a">نعم، بياناتك محفوظة بكلمة مرور مشفرة ولا يمكن لأحد الوصول إليها إلا أنت.</div>
            </div>
            <div class="faq-item" onclick="toggleFaq(this)">
                <div class="faq-q">كيف أصبح طبيباً في المنصة؟</div>
                <div class="faq-a">سجّل حساباً واختر نوع "طبيب"، ثم يقوم المسؤول بتأكيد الصلاحية.</div>
            </div>
            <div class="faq-item" onclick="toggleFaq(this)">
                <div class="faq-q">هل المنصة مجانية؟</div>
                <div class="faq-a">نعم، المنصة مجانية تماماً للاستخدام الشخصي والأكاديمي.</div>
            </div>
        </div>

        <div class="social-card">
            <h3>🚀 تواصل سريع</h3>
            <div class="social-btns">
                <a href="mailto:genetic-platform@example.com" class="social-btn email">
                    <span>📧</span> البريد الإلكتروني
                </a>
                <a href="about.php" class="social-btn github">
                    <span>ℹ️</span> تعرّف أكثر على المنصة
                </a>
            </div>
        </div>

    </div>
</div>


<!-- ===== رسائلي السابقة ===== -->
<?php if (!empty($myComplaints)): ?>
<div style="max-width:860px;margin:2rem auto 0;padding:0 1rem;">
    <h3 style="font-size:1.05rem;color:#1e293b;margin-bottom:1rem;display:flex;align-items:center;gap:.5rem;">
        📋 رسائلي السابقة
        <?php $hasReply = array_filter($myComplaints, fn($c) => $c['admin_reply']); ?>
        <?php if ($hasReply): ?>
        <span style="background:#dbeafe;color:#1d4ed8;border-radius:20px;padding:.15rem .7rem;font-size:.78rem;font-weight:700;">
            لديك <?= count($hasReply) ?> رد جديد
        </span>
        <?php endif; ?>
    </h3>
    <div style="display:flex;flex-direction:column;gap:1rem;margin-bottom:2rem;">
        <?php foreach ($myComplaints as $c):
            $st    = $c['status'];
            $stLbl = $stLabels[$st] ?? $st;
            $stClr = $stColors[$st]  ?? '#6b7280';
        ?>
        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:1.2rem 1.4rem;box-shadow:0 1px 4px rgba(0,0,0,.05);">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem;margin-bottom:.6rem;">
                <span style="font-weight:700;color:#1e293b;font-size:.97rem;">
                    <?= htmlspecialchars($c['subject']) ?>
                </span>
                <span style="font-size:.78rem;font-weight:700;padding:.25rem .8rem;border-radius:20px;background:<?= $stClr ?>22;color:<?= $stClr ?>;border:1px solid <?= $stClr ?>44;">
                    <?= $stLbl ?>
                </span>
            </div>
            <div style="font-size:.88rem;color:#475569;line-height:1.7;padding-bottom:.6rem;border-bottom:1px solid #f1f5f9;">
                <?= nl2br(htmlspecialchars($c['message'])) ?>
            </div>
            <?php if ($c['admin_reply']): ?>
            <div style="margin-top:.8rem;background:#eff6ff;border-right:4px solid #3b82f6;border-radius:10px;padding:.8rem 1rem;">
                <div style="font-size:.78rem;font-weight:700;color:#1d4ed8;margin-bottom:.3rem;">💬 رد الإدارة:</div>
                <div style="font-size:.9rem;color:#1e40af;line-height:1.7;">
                    <?= nl2br(htmlspecialchars($c['admin_reply'])) ?>
                </div>
            </div>
            <?php else: ?>
            <div style="margin-top:.7rem;font-size:.82rem;color:#94a3b8;font-style:italic;">
                ⏳ في انتظار رد الإدارة...
            </div>
            <?php endif; ?>
            <div style="margin-top:.5rem;font-size:.73rem;color:#cbd5e1;">
                <?= substr($c['created_at'], 0, 16) ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

        </main>
        <footer class="app-footer">
            منصة التنبؤ الجيني &copy; <?= date('Y') ?> — تواصل معنا
        </footer>
    </div>
</div>

<script>
function toggleFaq(el) {
    const isOpen = el.classList.contains('open');
    document.querySelectorAll('.faq-item').forEach(f => f.classList.remove('open'));
    if (!isOpen) el.classList.add('open');
}
</script>
</body>
</html>
