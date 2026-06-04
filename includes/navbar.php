<?php
// ملف navbar مشترك — يتطلب $activePage, $userName, $userRole
$activePage = $activePage ?? '';
?>
<nav class="navbar">
    <div class="nav-brand">
        <span class="nav-brand-name">🧬 التنبؤ الجيني</span>
    </div>
    <div class="nav-links">
        <a href="index.php" <?= $activePage === 'index' ? 'class="active"' : '' ?>>تحليل جديد</a>
        <a href="my-analyses.php" <?= $activePage === 'analyses' ? 'class="active"' : '' ?>>سجلاتي</a>
        <a href="reverse-analysis.php" <?= $activePage === 'reverse' ? 'class="active"' : '' ?>>استدلال عكسي</a>
        <a href="education.php" <?= $activePage === 'education' ? 'class="active"' : '' ?>>تعلّم الوراثة</a>
        <a href="dashboard.php" <?= $activePage === 'dashboard' ? 'class="active"' : '' ?>>لوحة التحكم</a>
        <span class="nav-divider"></span>
        <a href="about.php" <?= $activePage === 'about' ? 'class="active"' : '' ?>>عن المنصة</a>
        <a href="contact.php" <?= $activePage === 'contact' ? 'class="active"' : '' ?>>تواصل معنا</a>
        <?php if (Auth::isAdmin()): ?>
        <span class="nav-divider"></span>
        <a href="admin.php" <?= $activePage === 'admin' ? 'class="active"' : '' ?>>إدارة</a>
        <?php endif; ?>
    </div>
    <div class="nav-user-area">
        <span class="nav-user-chip">
            <?= htmlspecialchars($userName ?? '') ?>
            <?php if (!empty($userRole) && $userRole !== 'user'): ?>
                <span class="nav-badge"><?= $userRole === 'admin' ? 'أدمن' : 'طبيب' ?></span>
            <?php endif; ?>
        </span>
        <a href="logout.php" class="nav-logout-btn">خروج</a>
    </div>
</nav>
