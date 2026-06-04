<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';
require_once 'backend/AnalysisResult.php';

Auth::start();
Auth::requireLogin('/وراثه/login.php');

$userName   = Auth::name();
$userRole   = Auth::role();
$accountId  = Auth::id();
$activePage = 'analyses';

$database = new Database();
$db = $database->connect();
$analyses = [];
if ($db) {
    $ar = new AnalysisResult($db);
    $analyses = $ar->getAllByAccountId($accountId);
}

$total  = count($analyses);
$high   = count(array_filter($analyses, fn($r) => str_contains($r['genetic_risk'] ?? '', 'مرتفع')));
$medium = count(array_filter($analyses, fn($r) => str_contains($r['genetic_risk'] ?? '', 'متوسط')));
$low    = $total - $high - $medium;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجلاتي — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">📋 تحليلاتي الجينية</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip">👤 <?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>
        <main class="app-main">

            <?php if ($total > 0): ?>
            <!-- ملخص الإحصاء -->
            <div class="summary-bar">
                <div class="sum-box">
                    <div class="sum-num"><?= $total ?></div>
                    <div class="sum-lbl">إجمالي التحليلات</div>
                </div>
                <div class="sum-box green">
                    <div class="sum-num"><?= $low ?></div>
                    <div class="sum-lbl">خطر منخفض</div>
                </div>
                <div class="sum-box orange">
                    <div class="sum-num"><?= $medium ?></div>
                    <div class="sum-lbl">خطر متوسط</div>
                </div>
                <div class="sum-box red">
                    <div class="sum-num"><?= $high ?></div>
                    <div class="sum-lbl">خطر مرتفع</div>
                </div>
            </div>
            <?php endif; ?>

            <div class="page-header">
                <h2>📋 تحليلاتي الجينية<?= $total > 0 ? " ($total)" : '' ?></h2>
                <a href="index.php" class="btn-new">+ تحليل جديد</a>
            </div>

            <?php if ($total === 0): ?>
            <div class="empty-state">
                <div class="big-icon">🧬</div>
                <p>لم تقم بأي تحليل جيني بعد.<br>ابدأ أول تحليل الآن لمعرفة التوافق الجيني.</p>
                <a href="index.php" class="btn-new" style="display:inline-block;padding:.75rem 2rem;font-size:.95rem;">ابدأ أول تحليل ←</a>
            </div>
            <?php else: ?>
            <div class="analyses-grid">
            <?php foreach ($analyses as $a):
                $risk      = $a['genetic_risk'] ?? '';
                $riskClass = str_contains($risk, 'مرتفع') ? 'high' : (str_contains($risk, 'متوسط') ? 'med' : 'low');
                $riskLabel = $risk ?: 'منخفض';
                $date      = substr($a['created_at'] ?? '', 0, 16);
                $fbt       = $a['father_blood_type'] ?? '?';
                $mbt       = $a['mother_blood_type'] ?? '?';
                $region    = $a['region'] ?? '';
                $compat    = $a['compatibility'] ?? '';
            ?>
            <div class="analysis-card">
                <div class="card-header">
                    <span class="card-date">📅 <?= htmlspecialchars($date) ?></span>
                    <span class="badge badge-<?= $riskClass ?>"><?= htmlspecialchars($riskLabel) ?></span>
                </div>
                <div class="card-body">
                    <div class="card-row">
                        <span>فصيلة دم الأب</span>
                        <strong>🩸 <?= htmlspecialchars($fbt) ?></strong>
                    </div>
                    <div class="card-row">
                        <span>فصيلة دم الأم</span>
                        <strong>🩸 <?= htmlspecialchars($mbt) ?></strong>
                    </div>
                    <?php if ($compat): ?>
                    <div class="card-row">
                        <span>التوافق</span>
                        <strong style="font-size:.8rem;"><?= htmlspecialchars(mb_substr($compat, 0, 30)) ?>...</strong>
                    </div>
                    <?php endif; ?>
                    <?php if ($region): ?>
                    <div class="card-row">
                        <span>المنطقة</span>
                        <strong>📍 <?= htmlspecialchars($region) ?></strong>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <a href="result.php?id=<?= (int)$a['id'] ?>" class="btn-detail">عرض التفاصيل الكاملة ←</a>
                    <button onclick="deleteAnalysis(<?= (int)$a['id'] ?>, this)" class="btn-delete" title="حذف التحليل">🗑️</button>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>

        </main>
        <footer class="app-footer">منصة التنبؤ الصحي والجيني للأبناء قبل الزواج — جميع الحقوق محفوظة © <?= date('Y') ?> &nbsp;|&nbsp; <a href="about.php">عن المنصة</a> &nbsp;|&nbsp; <a href="contact.php">تواصل معنا</a></footer>
    </div>
</div>
<script>
function deleteAnalysis(id, btn) {
    if (!confirm('هل أنت متأكد من حذف التحليل #' + id + '؟\nلا يمكن التراجع عن هذا الإجراء.')) return;

    btn.disabled = true;
    btn.textContent = '...';

    var fd = new FormData();
    fd.append('analysis_id', id);

    fetch('backend/delete_analysis.php', { method: 'POST', body: fd })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.ok) {
                var card = btn.closest('.analysis-card');
                card.style.transition = 'all .3s ease';
                card.style.opacity = '0';
                card.style.transform = 'scale(.95)';
                setTimeout(function() {
                    card.remove();
                    // تحديث العداد
                    var remaining = document.querySelectorAll('.analysis-card').length;
                    if (remaining === 0) location.reload();
                }, 300);
            } else {
                alert(data.error || 'حدث خطأ أثناء الحذف');
                btn.disabled = false;
                btn.textContent = '🗑️';
            }
        })
        .catch(function() {
            alert('خطأ في الاتصال');
            btn.disabled = false;
            btn.textContent = '🗑️';
        });
}
</script>
</body>
</html>
