<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';
Auth::start();
$isLoggedIn = Auth::check();
$startLink  = $isLoggedIn ? 'index.php' : 'login.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>منصة التنبؤ الصحي والجيني للأبناء قبل الزواج</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --primary:   #1a2a4a;
            --accent:    #8b5cf6;
            --accent2:   #c9ae7a;
            --white:     #ffffff;
            --light:     #f0f4ff;
            --font:      "Cairo", "Segoe UI", Tahoma, sans-serif;
        }

        html { scroll-behavior: smooth; }
        body { font-family: var(--font); background: #0d1b3e; color: var(--white); overflow-x: hidden; }

        /* ===== HERO ===== */
        .hero {
            position: relative;
            min-height: 60vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            overflow: hidden;
            padding: 2rem 1.5rem 3rem;
        }

        /* Gradient background layers */
        .hero::before {
            content: '';
            position: absolute; inset: 0;
            background:
                radial-gradient(ellipse 80% 60% at 50% 20%, rgba(139,92,246,.25) 0%, transparent 60%),
                radial-gradient(ellipse 60% 80% at 20% 80%, rgba(26,42,74,.8) 0%, transparent 60%),
                linear-gradient(160deg, #0d1b3e 0%, #1a2a4a 40%, #0f1f45 70%, #07112e 100%);
            z-index: 0;
        }

        /* Particle dots */
        .hero-particles {
            position: absolute; inset: 0; z-index: 0; pointer-events: none;
        }
        .hero-particles circle { animation: float-particle 6s ease-in-out infinite alternate; }
        .hero-particles circle:nth-child(2n)   { animation-delay: -2s; }
        .hero-particles circle:nth-child(3n)   { animation-delay: -4s; }
        .hero-particles circle:nth-child(5n)   { animation-duration: 8s; }
        @keyframes float-particle {
            from { transform: translateY(0); opacity: .35; }
            to   { transform: translateY(-18px); opacity: .7; }
        }

        /* DNA strands left & right */
        .dna-side {
            position: absolute; top: 0; bottom: 0;
            width: 120px; z-index: 0; opacity: .55;
            pointer-events: none;
        }
        .dna-side.right { right: 2%; }
        .dna-side.left  { left: 2%; transform: scaleX(-1); }
        .dna-side svg   { height: 100%; width: 100%; }
        .dna-anim { animation: dna-scroll 12s linear infinite; }
        @keyframes dna-scroll {
            from { transform: translateY(-40px); }
            to   { transform: translateY(40px); }
        }

        /* Hero content */
        .hero-content {
            position: relative; z-index: 2;
            max-width: 820px;
        }

        .hero-badge {
            display: inline-flex; align-items: center; gap: .5rem;
            background: rgba(139,92,246,.18);
            border: 1px solid rgba(139,92,246,.4);
            border-radius: 999px;
            padding: .35rem 1.1rem;
            font-size: .92rem; color: #c4b5fd;
            margin-bottom: 1.2rem;
            letter-spacing: .02em;
        }

        .hero-title {
            font-size: clamp(2.2rem, 5.5vw, 4rem);
            font-weight: 900;
            line-height: 1.25;
            color: #fff;
            margin-bottom: .9rem;
        }
        .hero-title span {
            background: linear-gradient(135deg, #c9ae7a 0%, #e8d4a0 50%, #c9ae7a 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hero-tagline {
            font-size: clamp(1.2rem, 2.8vw, 1.55rem);
            font-weight: 400;
            color: #a5b4d4;
            margin-bottom: 2.4rem;
            max-width: 600px;
            margin-left: auto; margin-right: auto;
        }

        .hero-cta {
            display: inline-flex; align-items: center; gap: .7rem;
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: #fff; text-decoration: none;
            padding: 1rem 2.6rem;
            border-radius: 999px;
            font-size: 1.25rem; font-weight: 700;
            box-shadow: 0 8px 28px rgba(139,92,246,.45);
            transition: transform .2s, box-shadow .2s;
        }
        .hero-cta:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 36px rgba(139,92,246,.6);
        }
        .hero-cta .arrow { font-size: 1.2em; }

        .hero-scroll-hint {
            position: absolute; bottom: .4rem; left: 50%; transform: translateX(-50%);
            z-index: 2; text-align: center; color: #6478a5; font-size: .8rem;
            animation: bounce 2s infinite;
            cursor: pointer; user-select: none;
            transition: color .2s;
        }
        .hero-scroll-hint:hover { color: #a78bfa; }
        .hero-scroll-hint svg { display: block; margin: .3rem auto 0; }
        @keyframes bounce {
            0%,100% { transform: translateX(-50%) translateY(0); }
            50%      { transform: translateX(-50%) translateY(7px); }
        }

        /* ===== STATS BAR ===== */
        .stats-bar {
            background: #101c38;
            border-top: 1px solid rgba(139,92,246,.25);
            border-bottom: 1px solid rgba(139,92,246,.25);
        }
        .stats-inner {
            max-width: 900px; margin: auto;
            display: flex; flex-wrap: wrap;
            justify-content: center; gap: 0;
        }
        .stat-item {
            flex: 1 1 160px; min-width: 130px;
            padding: 1.4rem 1rem;
            text-align: center;
            border-left: 1px solid rgba(255,255,255,.07);
        }
        .stat-item:first-child { border-left: none; }
        .stat-num  { font-size: 2rem; font-weight: 900; color: #c9ae7a; }
        .stat-label{ font-size: .97rem; color: #8290b5; margin-top: .2rem; }

        /* ===== FEATURES SECTION ===== */
        .section {
            background: #0d1b3e;
            padding: 3rem 1.5rem;
        }
        .section-inner { max-width: 1000px; margin: auto; }
        .section-title {
            text-align: center;
            font-size: clamp(1.7rem, 3.5vw, 2.4rem);
            font-weight: 800; color: #e2e8f4;
            margin-bottom: .6rem;
        }
        .section-sub {
            text-align: center; color: #6478a5;
            font-size: .95rem; margin-bottom: 2rem;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.4rem;
        }
        .feature-card {
            background: rgba(255,255,255,.04);
            border: 1px solid rgba(255,255,255,.08);
            border-radius: 18px;
            padding: 1.8rem 1.4rem;
            text-align: center;
            transition: transform .25s, box-shadow .25s, border-color .25s;
        }
        .feature-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 16px 40px rgba(0,0,0,.4);
            border-color: rgba(139,92,246,.4);
        }
        .feature-icon {
            font-size: 2.4rem; margin-bottom: .9rem;
            display: block;
        }
        .feature-title {
            font-size: 1.1rem; font-weight: 700;
            color: #e2e8f4; margin-bottom: .4rem;
        }
        .feature-desc {
            font-size: .9rem; color: #6a7fa8; line-height: 1.6;
        }

        /* ===== HOW IT WORKS ===== */
        .how-section {
            background: #101c38;
            padding: 3rem 1.5rem;
        }
        .steps-row {
            display: flex; flex-wrap: wrap;
            justify-content: center; gap: 1.5rem;
            max-width: 900px; margin: auto;
        }
        .step-card {
            flex: 1 1 180px; max-width: 200px;
            text-align: center;
        }
        .step-num-circle {
            width: 52px; height: 52px;
            background: linear-gradient(135deg, #8b5cf6, #7c3aed);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.3rem; font-weight: 900;
            margin: 0 auto .9rem;
            box-shadow: 0 6px 18px rgba(139,92,246,.4);
        }
        .step-title { font-size: .95rem; font-weight: 700; color: #e2e8f4; margin-bottom: .35rem; }
        .step-desc  { font-size: .97rem; color: #6478a5; line-height: 1.5; }
        .step-connector {
            width: 40px; height: 2px;
            background: linear-gradient(90deg, #8b5cf6, transparent);
            align-self: flex-start; margin-top: 1.65rem;
        }
        /* hide connectors on last item */
        .step-card:last-child + .step-connector { display: none; }

        /* ===== CTA FOOTER ===== */
        .cta-section {
            background: linear-gradient(135deg, #1a2a4a 0%, #0d1b3e 100%);
            padding: 3rem 1.5rem;
            text-align: center;
            border-top: 1px solid rgba(139,92,246,.2);
        }
        .cta-title {
            font-size: clamp(1.8rem, 4vw, 2.8rem);
            font-weight: 900; color: #fff; margin-bottom: .7rem;
        }
        .cta-sub   { color: #6a7fa8; margin-bottom: 2.2rem; font-size: .95rem; }

        /* ===== PAGE FOOTER ===== */
        .page-footer {
            background: #080e22;
            text-align: center;
            padding: 1.6rem 1rem;
            font-size: .92rem; color: #3a4c70;
            border-top: 1px solid rgba(255,255,255,.05);
        }
        .page-footer a { color: #6478a5; text-decoration: none; }
        .page-footer a:hover { color: #c9ae7a; }
    </style>
</head>
<body>

<!-- ============================= HERO ============================= -->
<section class="hero">

    <!-- Particles -->
    <svg class="hero-particles" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice">
        <circle cx="120" cy="200" r="3" fill="#8b5cf6" opacity=".4"/>
        <circle cx="300" cy="80"  r="2" fill="#c9ae7a" opacity=".5"/>
        <circle cx="500" cy="300" r="2.5" fill="#8b5cf6" opacity=".3"/>
        <circle cx="720" cy="50"  r="3" fill="#c9ae7a" opacity=".4"/>
        <circle cx="900" cy="250" r="2" fill="#8b5cf6" opacity=".5"/>
        <circle cx="1100" cy="130" r="3" fill="#c9ae7a" opacity=".3"/>
        <circle cx="1350" cy="320" r="2.5" fill="#8b5cf6" opacity=".4"/>
        <circle cx="200"  cy="600" r="2" fill="#c9ae7a" opacity=".35"/>
        <circle cx="650"  cy="750" r="3" fill="#8b5cf6" opacity=".3"/>
        <circle cx="1000" cy="650" r="2" fill="#c9ae7a" opacity=".45"/>
        <circle cx="1300" cy="700" r="3" fill="#8b5cf6" opacity=".35"/>
        <circle cx="80"   cy="820" r="2" fill="#c9ae7a" opacity=".3"/>
        <circle cx="400"  cy="500" r="2" fill="#8b5cf6" opacity=".4"/>
        <circle cx="850"  cy="480" r="3" fill="#c9ae7a" opacity=".3"/>
        <circle cx="1200" cy="450" r="2" fill="#8b5cf6" opacity=".4"/>
    </svg>

    <!-- DNA Right -->
    <div class="dna-side right">
        <svg viewBox="0 0 120 900" fill="none" xmlns="http://www.w3.org/2000/svg">
            <g class="dna-anim">
                <path d="M 30 0 C 80 60 20 120 50 180 C 80 240 20 300 50 360 C 80 420 20 480 50 540 C 80 600 20 660 50 720 C 80 780 30 840 30 900"
                      stroke="#8b5cf6" stroke-width="2.5" stroke-linecap="round" opacity=".7"/>
                <path d="M 90 0 C 40 60 100 120 70 180 C 40 240 100 300 70 360 C 40 420 100 480 70 540 C 40 600 100 660 70 720 C 40 780 90 840 90 900"
                      stroke="#c9ae7a" stroke-width="2.5" stroke-linecap="round" opacity=".5"/>
                <g stroke="rgba(139,92,246,.4)" stroke-width="1.5">
                    <line x1="32"  y1="45"  x2="88"  y2="45"/>
                    <line x1="28"  y1="90"  x2="92"  y2="90"/>
                    <line x1="42"  y1="135" x2="78"  y2="135"/>
                    <line x1="32"  y1="180" x2="88"  y2="180"/>
                    <line x1="28"  y1="225" x2="92"  y2="225"/>
                    <line x1="42"  y1="270" x2="78"  y2="270"/>
                    <line x1="32"  y1="315" x2="88"  y2="315"/>
                    <line x1="28"  y1="360" x2="92"  y2="360"/>
                    <line x1="42"  y1="405" x2="78"  y2="405"/>
                    <line x1="32"  y1="450" x2="88"  y2="450"/>
                    <line x1="28"  y1="495" x2="92"  y2="495"/>
                    <line x1="42"  y1="540" x2="78"  y2="540"/>
                </g>
                <g fill="#c9ae7a" opacity=".8">
                    <circle cx="32"  cy="45"  r="3"/>
                    <circle cx="88"  cy="45"  r="3"/>
                    <circle cx="42"  cy="135" r="3"/>
                    <circle cx="78"  cy="135" r="3"/>
                    <circle cx="32"  cy="225" r="3"/>
                    <circle cx="88"  cy="225" r="3"/>
                    <circle cx="42"  cy="315" r="3"/>
                    <circle cx="78"  cy="315" r="3"/>
                    <circle cx="32"  cy="405" r="3"/>
                    <circle cx="88"  cy="405" r="3"/>
                    <circle cx="42"  cy="495" r="3"/>
                    <circle cx="78"  cy="495" r="3"/>
                </g>
            </g>
        </svg>
    </div>

    <!-- DNA Left (mirrored) -->
    <div class="dna-side left">
        <svg viewBox="0 0 120 900" fill="none" xmlns="http://www.w3.org/2000/svg">
            <g class="dna-anim" style="animation-direction:alternate-reverse;">
                <path d="M 30 0 C 80 60 20 120 50 180 C 80 240 20 300 50 360 C 80 420 20 480 50 540 C 80 600 20 660 50 720 C 80 780 30 840 30 900"
                      stroke="#8b5cf6" stroke-width="2.5" stroke-linecap="round" opacity=".7"/>
                <path d="M 90 0 C 40 60 100 120 70 180 C 40 240 100 300 70 360 C 40 420 100 480 70 540 C 40 600 100 660 70 720 C 40 780 90 840 90 900"
                      stroke="#c9ae7a" stroke-width="2.5" stroke-linecap="round" opacity=".5"/>
                <g stroke="rgba(139,92,246,.4)" stroke-width="1.5">
                    <line x1="32"  y1="45"  x2="88"  y2="45"/>
                    <line x1="28"  y1="90"  x2="92"  y2="90"/>
                    <line x1="42"  y1="135" x2="78"  y2="135"/>
                    <line x1="32"  y1="180" x2="88"  y2="180"/>
                    <line x1="28"  y1="225" x2="92"  y2="225"/>
                    <line x1="42"  y1="270" x2="78"  y2="270"/>
                    <line x1="32"  y1="315" x2="88"  y2="315"/>
                    <line x1="28"  y1="360" x2="92"  y2="360"/>
                </g>
                <g fill="#c9ae7a" opacity=".8">
                    <circle cx="32"  cy="45"  r="3"/>
                    <circle cx="88"  cy="45"  r="3"/>
                    <circle cx="42"  cy="135" r="3"/>
                    <circle cx="78"  cy="135" r="3"/>
                    <circle cx="32"  cy="225" r="3"/>
                    <circle cx="88"  cy="225" r="3"/>
                    <circle cx="42"  cy="315" r="3"/>
                    <circle cx="78"  cy="315" r="3"/>
                </g>
            </g>
        </svg>
    </div>

    <!-- Main content -->
    <div class="hero-content">
        <div class="hero-badge">
            <span>🧬</span> علم الجينات ·  الصحة الوراثية
        </div>

        <h1 class="hero-title">
            منصة التنبؤ <span>الصحي والجيني</span><br>
            للأبناء قبل الزواج
        </h1>

        <p class="hero-tagline">
            كل إنسان هو مزيج فريد من جينات والديه
        </p>

        <a href="<?= $startLink ?>" class="hero-cta">
            <span>🔬</span> ابدأ التحليل الآن <span class="arrow">←</span>
        </a>
    </div>

    <div class="hero-scroll-hint" id="heroScrollHint" onclick="scrollToFeatures()" role="button" tabindex="0">
        تمرير للأسفل
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <polyline points="6 9 12 15 18 9"/>
        </svg>
    </div>
</section>

<!-- ============================= STATS BAR ============================= -->
<div class="stats-bar">
    <div class="stats-inner">
        <div class="stat-item">
            <div class="stat-num">23</div>
            <div class="stat-label">زوج كروموسوم بشري</div>
        </div>
        <div class="stat-item">
            <div class="stat-num">20,000+</div>
            <div class="stat-label">جين في الجسم البشري</div>
        </div>
        <div class="stat-item">
            <div class="stat-num">50%</div>
            <div class="stat-label">جينات موروثة من كل والد</div>
        </div>
        <div class="stat-item">
            <div class="stat-num">8</div>
            <div class="stat-label">فصائل دم محتملة</div>
        </div>
        <div class="stat-item">
            <div class="stat-num">7+</div>
            <div class="stat-label">صفات جينية تُحللها المنصة</div>
        </div>
    </div>
</div>

<!-- ============================= FEATURES ============================= -->
<section class="section" id="featuresSection">
    <div class="section-inner">
        <h2 class="section-title">الصفات التي تُحللها المنصة</h2>
        <p class="section-sub">بناءً على بيانات الوالدَين، نحسب احتمالات الصفات الجينية التالية للأبناء</p>

        <div class="features-grid">
            <div class="feature-card">
                <span class="feature-icon">🩸</span>
                <div class="feature-title">فصيلة الدم</div>
                <div class="feature-desc">احتمالات كل فصيلة ممكنة للطفل وفق قوانين الوراثة ABO وعامل Rh</div>
            </div>
            <div class="feature-card">
                <span class="feature-icon">👁️</span>
                <div class="feature-title">لون العيون</div>
                <div class="feature-desc">توقع لون عيون الطفل استناداً إلى جينَي HERC2 وOCA2 الرئيسيَّين</div>
            </div>
            <div class="feature-card">
                <span class="feature-icon">💇</span>
                <div class="feature-title">لون الشعر</div>
                <div class="feature-desc">تحليل احتمالات الشعر الأسود والبني والأشقر والأحمر بحسب توارث الميلانين</div>
            </div>
            <div class="feature-card">
                <span class="feature-icon">🦠</span>
                <div class="feature-title">الثلاسيميا</div>
                <div class="feature-desc">تقدير خطر إصابة الطفل أو كونه ناقلاً لمرض الثلاسيميا الوراثي</div>
            </div>
            <div class="feature-card">
                <span class="feature-icon">🩺</span>
                <div class="feature-title">فقر الدم المنجلي</div>
                <div class="feature-desc">احتمالات الإصابة أو النقل وفق نمط الوراثة الجسمية المتنحية</div>
            </div>
            <div class="feature-card">
                <span class="feature-icon">🎨</span>
                <div class="feature-title">عمى الألوان</div>
                <div class="feature-desc">تحليل مرتبط بالكروموسوم X مع الفصل بين الذكور والإناث</div>
            </div>
            <div class="feature-card">
                <span class="feature-icon">💉</span>
                <div class="feature-title">الهيموفيليا</div>
                <div class="feature-desc">تقدير خطر اضطراب التخثر الوراثي المرتبط بالكروموسوم X</div>
            </div>
            <div class="feature-card">
                <span class="feature-icon">⚠️</span>
                <div class="feature-title">تحذير Rh</div>
                <div class="feature-desc">تنبيه طبي مفصّل عند وجود تعارض Rh بين الزوجَين مع توصيات Anti-D</div>
            </div>
        </div>
    </div>
</section>

<!-- ============================= HOW IT WORKS ============================= -->
<section class="how-section">
    <div class="section-inner">
        <h2 class="section-title">كيف تعمل المنصة؟</h2>
        <p class="section-sub">أربع خطوات بسيطة للحصول على تقرير جيني شامل</p>

        <div class="steps-row">
            <div class="step-card">
                <div class="step-num-circle">👨</div>
                <div class="step-title">بيانات الأب</div>
                <div class="step-desc">أدخل فصيلة الدم والصفات الجينية للأب</div>
            </div>
            <div class="step-connector"></div>
            <div class="step-card">
                <div class="step-num-circle">👩</div>
                <div class="step-title">بيانات الأم</div>
                <div class="step-desc">أدخل فصيلة الدم والصفات الجينية للأم</div>
            </div>
            <div class="step-connector"></div>
            <div class="step-card">
                <div class="step-num-circle">📍</div>
                <div class="step-title">بيانات إضافية</div>
                <div class="step-desc">المنطقة الجغرافية وقرابة الزوجين ونمط الحياة</div>
            </div>
            <div class="step-connector"></div>
            <div class="step-card">
                <div class="step-num-circle">🔬</div>
                <div class="step-title">التقرير الجيني</div>
                <div class="step-desc">تقرير مفصّل بالاحتمالات والمخاطر والتوصيات</div>
            </div>
        </div>
    </div>
</section>

<!-- ============================= CTA ============================= -->
<section class="cta-section">
    <div style="max-width:600px;margin:auto;">
        <h2 class="cta-title">هل أنت مستعد للبدء؟</h2>
        <p class="cta-sub">
            التحليل مجاني وسري. النتائج لأغراض إرشادية ولا تُغني عن استشارة طبيب متخصص في علم الوراثة.
        </p>
        <a href="<?= $startLink ?>" class="hero-cta" style="font-size:1rem; padding:.85rem 2.2rem;">
            <span>🧬</span> ابدأ التحليل الآن <span class="arrow">←</span>
        </a>
    </div>
</section>

<!-- ============================= PAGE FOOTER ============================= -->
<footer class="page-footer">
    منصة التنبؤ الصحي والجيني للأبناء قبل الزواج — جميع الحقوق محفوظة © <?= date('Y') ?>
    &nbsp;|&nbsp; <a href="about.php">عن المنصة</a>
    &nbsp;|&nbsp; <a href="contact.php">تواصل معنا</a>
    <?php if ($isLoggedIn): ?>
        &nbsp;|&nbsp; <a href="logout.php">تسجيل الخروج</a>
    <?php else: ?>
        &nbsp;|&nbsp; <a href="login.php">تسجيل الدخول</a>
    <?php endif; ?>
</footer>

<script>
function scrollToFeatures() {
    const target = document.getElementById('featuresSection');
    if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
document.getElementById('heroScrollHint')?.addEventListener('keydown', function(e) {
    if (e.key === 'Enter' || e.key === ' ') scrollToFeatures();
});
</script>
</body>
</html>
