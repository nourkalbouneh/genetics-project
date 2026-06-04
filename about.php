<?php
require_once 'backend/Auth.php';
Auth::start();
Auth::requireLogin('/وراثه/login.php');
$userName   = Auth::name();
$userRole   = Auth::role();
$activePage = 'about';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>عن المنصة — التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">ℹ️ عن المنصة</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip">👤 <?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>

        <main class="app-main">

<!-- Hero — نظيف بدون شخصيات، فقط خلفية أنيقة وجسيمات -->
<div class="about-hero">

    <div class="orb orb1"></div>
    <div class="orb orb2"></div>
    <div class="orb orb3"></div>

    <div class="particle p1"></div>
    <div class="particle p2"></div>
    <div class="particle p3"></div>
    <div class="particle p4"></div>
    <div class="particle p5"></div>
    <div class="particle p6"></div>
    <div class="particle p7"></div>
    <div class="particle p8"></div>

    <div class="float-ico i1">🧬</div>
    <div class="float-ico i2">🔬</div>
    <div class="float-ico i3">💊</div>
    <div class="float-ico i4">🧪</div>
    <div class="float-ico i5">⚕️</div>
    <div class="float-ico i6">🩺</div>

    <div style="position:relative;z-index:2;max-width:720px;margin:0 auto;">
        <h1>عن منصة التنبؤ الجيني</h1>
        <p>نحو مستقبل صحي أفضل للأسرة — نظام ذكي يساعد الأزواج على فهم التوافق الجيني ومخاطر الأمراض الوراثية قبل الإنجاب</p>
    </div>

</div>

<div class="page-container">

    <div class="sec-title">
        <h2>لماذا أنشأنا هذه المنصة؟</h2>
        <p>نؤمن بأن الوقاية خير من العلاج — منصتنا تمنح الأزواج المعرفة الجينية اللازمة قبل اتخاذ قرار الإنجاب</p>
    </div>

    <div class="mission-grid">
        <div class="mission-card">
            <div class="mission-icon blue">🔬</div>
            <h3>تحليل علمي دقيق</h3>
            <p>نعتمد قواعد الوراثة المندلية وحسابات مربع باننت لتقديم توقعات جينية دقيقة ومبنية على أسس علمية راسخة</p>
        </div>
        <div class="mission-card">
            <div class="mission-icon green">🛡️</div>
            <h3>الوقاية الجينية</h3>
            <p>نساعد الأزواج على الكشف المبكر عن مخاطر الأمراض الوراثية كالثلاسيميا وفقر الدم المنجلي والهيموفيليا</p>
        </div>
        <div class="mission-card">
            <div class="mission-icon orange">👨‍⚕️</div>
            <h3>دعم طبي متخصص</h3>
            <p>يستطيع الأطباء المتخصصون في علم الوراثة إضافة ملاحظاتهم الطبية على كل تحليل لتقديم إرشاد شخصي دقيق</p>
        </div>
    </div>

    <div class="how-section">
        <div class="sec-title">
            <h2>كيف يعمل النظام؟</h2>
            <p>4 خطوات بسيطة للحصول على تقرير جيني شامل</p>
        </div>
        <div class="steps-flow">
            <div class="step-item">
                <div class="step-num">📝</div>
                <h4>إدخال البيانات</h4>
                <p>أدخل فصيلة دم الوالدين، حالة الأمراض الجينية، ولون العيون</p>
            </div>
            <div class="step-item">
                <div class="step-num">🧬</div>
                <h4>التحليل الجيني</h4>
                <p>يحسب النظام احتمالات الوراثة باستخدام مربع باننت</p>
            </div>
            <div class="step-item">
                <div class="step-num">📊</div>
                <h4>التقرير التفصيلي</h4>
                <p>يولّد تقريراً شاملاً بالمخاطر والتوافق ومستوى الخطر</p>
            </div>
            <div class="step-item">
                <div class="step-num">💡</div>
                <h4>التوصيات الطبية</h4>
                <p>تحصل على توصيات طبية وإمكانية مراجعة طبيب متخصص</p>
            </div>
        </div>
    </div>

   
    

    <div class="sec-title">
        <h2>من نحن؟</h2>
        <p>مشروع تخرج طلابي طموح في مجال الصحة الرقمية والذكاء الاصطناعي الطبي</p>
    </div>

    <div class="team-grid" style="margin-bottom:4rem;justify-content:center;">

        <!-- نور -->
        <div class="team-card">
            <div class="team-avatar" style="background:none;padding:0;overflow:hidden;"><img src="assets/images/nour.jpg" alt="نور" style="width:100%;height:100%;object-fit:cover;border-radius:50%;"></div>
            <h4>نور بشار مصطفى كلبونة</h4>
            <div class="role">أنظمة معلومات حاسوبية</div>
            <p style="margin-bottom:1rem;">حاصلة على شهادة البكالوريوس من جامعة القدس المفتوحة — مشروع تخرج في مجال الصحة الرقمية والذكاء الاصطناعي الطبي.</p>
            <div style="display:flex;flex-direction:column;gap:.45rem;font-size:.88rem;">
                <div style="display:flex;align-items:center;gap:.5rem;justify-content:center;">
                    <span>📞</span>
                    <a href="tel:0598450080" style="color:#7c3aed;font-weight:700;text-decoration:none;">0598450080</a>
                </div>
                <div style="display:flex;align-items:center;gap:.5rem;justify-content:center;flex-wrap:wrap;">
                    <span>✉️</span>
                    <a href="mailto:nourkalbouneh.2004@gmail.com" style="color:#7c3aed;font-weight:700;text-decoration:none;word-break:break-all;">nourkalbouneh.2004@gmail.com</a>
                </div>
            </div>
        </div>

        <!-- اشجان -->
        <div class="team-card">
            <div class="team-avatar" style="background:none;padding:0;overflow:hidden;"><img src="assets/images/asjhan.jpg" alt="اشجان" style="width:100%;height:100%;object-fit:cover;border-radius:50%;"></div>
            <h4>اشجان يعقوب صوالحه</h4>
            <div class="role">أنظمة معلومات — فرع الأمن</div>
            <p style="margin-bottom:1rem;">حاصلة على شهادة البكالوريوس في تخصص أنظمة المعلومات الحاسوبية بفرع الأمن — مشروع تخرج في مجال الصحة الرقمية والذكاء الاصطناعي الطبي.</p>
            <div style="display:flex;flex-direction:column;gap:.45rem;font-size:.88rem;">
                <div style="display:flex;align-items:center;gap:.5rem;justify-content:center;">
                    <span>📞</span>
                    <a href="tel:0566525410" style="color:#7c3aed;font-weight:700;text-decoration:none;">0566525410</a>
                </div>
                <div style="display:flex;align-items:center;gap:.5rem;justify-content:center;flex-wrap:wrap;">
                    <span>✉️</span>
                    <a href="mailto:as30204y@icloud.com" style="color:#7c3aed;font-weight:700;text-decoration:none;word-break:break-all;">as30204y@icloud.com</a>
                </div>
            </div>
        </div>

    </div>

    <div class="cta-section">
        <h2>🧬 ابدأ تحليلك الجيني الآن</h2>
        <p>احصل على تقرير جيني شامل في دقائق</p>
        <div class="cta-btns">
            <a href="index.php" class="cta-btn primary">تحليل جديد ←</a>
            <a href="contact.php" class="cta-btn outline">✉️ تواصل معنا</a>
        </div>
    </div>

</div>

        </main>
        <footer class="app-footer">
            منصة التنبؤ الجيني &copy; <?= date('Y') ?> — عن المنصة
        </footer>
    </div>
</div>
</body>
</html>
