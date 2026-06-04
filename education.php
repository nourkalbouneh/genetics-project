<?php
require_once 'backend/Auth.php';
Auth::start();
Auth::requireLogin('/وراثه/login.php');

$userName   = Auth::name();
$userRole   = Auth::role();
$activePage = 'education';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المحتوى التعليمي — منصة التنبؤ الجيني</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
  
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">📚 المحتوى التعليمي</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip">👤 <?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>

        <!-- Hero Section -->
        <div class="edu-hero">
            <span class="dna-icon">🧬</span>
            <h1>تعلّم أساسيات الوراثة</h1>
            <p>دليل تفاعلي شامل لفهم الأمراض الوراثية وآليات انتقالها</p>
        </div>

        <main class="app-main">
            <div class="edu-sections">

                <!-- ============================== -->
                <!-- Section 1: How Genetics Works  -->
                <!-- ============================== -->
                <div class="edu-accordion acc-theme-blue open">
                    <button class="edu-accordion-header" onclick="toggleAccordion(this)">
                        <div class="acc-icon">🧬</div>
                        <div>
                            <div class="acc-title">كيف تعمل الوراثة</div>
                            <span class="acc-subtitle">DNA، الكروموسومات، والجينات</span>
                        </div>
                        <span class="acc-arrow">▼</span>
                    </button>
                    <div class="edu-accordion-body">
                        <div class="edu-accordion-content">
                            <p>
                                <strong>الوراثة</strong> هي العلم الذي يدرس كيفية انتقال الصفات من الآباء إلى الأبناء.
                                كل إنسان يحمل في خلاياه تعليمات كاملة تُحدد صفاته الجسدية والصحية — هذه التعليمات مكتوبة في الـ <strong>DNA</strong>.
                            </p>

                            <div class="edu-visual-row">
                                <div class="edu-visual-card">
                                    <div class="vc-icon">🔗</div>
                                    <div class="vc-title">DNA</div>
                                    <div class="vc-desc">الحمض النووي — سلسلة طويلة من التعليمات الكيميائية</div>
                                </div>
                                <div class="edu-visual-card">
                                    <div class="vc-icon">🧵</div>
                                    <div class="vc-title">الكروموسوم</div>
                                    <div class="vc-desc">حزمة مُنظمة من DNA — لدينا 46 كروموسوم (23 زوج)</div>
                                </div>
                                <div class="edu-visual-card">
                                    <div class="vc-icon">🎯</div>
                                    <div class="vc-title">الجين</div>
                                    <div class="vc-desc">مقطع من DNA يحمل تعليمات صفة واحدة محددة</div>
                                </div>
                            </div>

                            <!-- SVG: Dominant vs Recessive -->
                            <h3 style="margin: 1.5rem 0 0.75rem; color: var(--text-dark);">الجينات السائدة والمتنحية</h3>
                            <p>
                                كل صفة وراثية يتحكم فيها <strong>زوج من الجينات</strong> — نسخة من الأب ونسخة من الأم.
                                الجين <strong>السائد (N)</strong> يظهر تأثيره حتى لو كانت نسخة واحدة فقط موجودة.
                                أما الجين <strong>المتنحي (n)</strong> فيحتاج إلى نسختين ليظهر تأثيره.
                            </p>

                            <div class="edu-svg-container">
                                <svg width="500" height="200" viewBox="0 0 500 200">
                                    <!-- NN - Normal -->
                                    <rect x="10" y="30" width="140" height="130" rx="12" fill="#dcfce7" stroke="#86efac" stroke-width="2"/>
                                    <text x="80" y="25" text-anchor="middle" font-size="14" font-weight="800" fill="#166534" font-family="Cairo">سليم</text>
                                    <circle cx="50" cy="90" r="25" fill="#16a34a" opacity="0.9">
                                        <animate attributeName="r" values="25;28;25" dur="2s" repeatCount="indefinite"/>
                                    </circle>
                                    <text x="50" y="96" text-anchor="middle" font-size="18" font-weight="900" fill="#fff" font-family="Cairo">N</text>
                                    <circle cx="110" cy="90" r="25" fill="#16a34a" opacity="0.9">
                                        <animate attributeName="r" values="25;28;25" dur="2s" begin="0.5s" repeatCount="indefinite"/>
                                    </circle>
                                    <text x="110" y="96" text-anchor="middle" font-size="18" font-weight="900" fill="#fff" font-family="Cairo">N</text>
                                    <text x="80" y="145" text-anchor="middle" font-size="13" font-weight="700" fill="#166534" font-family="Cairo">NN</text>

                                    <!-- Nn - Carrier -->
                                    <rect x="180" y="30" width="140" height="130" rx="12" fill="#fef9c3" stroke="#fde68a" stroke-width="2"/>
                                    <text x="250" y="25" text-anchor="middle" font-size="14" font-weight="800" fill="#92400e" font-family="Cairo">ناقل</text>
                                    <circle cx="220" cy="90" r="25" fill="#16a34a" opacity="0.9">
                                        <animate attributeName="r" values="25;28;25" dur="2s" repeatCount="indefinite"/>
                                    </circle>
                                    <text x="220" y="96" text-anchor="middle" font-size="18" font-weight="900" fill="#fff" font-family="Cairo">N</text>
                                    <circle cx="280" cy="90" r="25" fill="#ca8a04" opacity="0.9">
                                        <animate attributeName="r" values="25;28;25" dur="2s" begin="0.5s" repeatCount="indefinite"/>
                                    </circle>
                                    <text x="280" y="96" text-anchor="middle" font-size="18" font-weight="900" fill="#fff" font-family="Cairo">n</text>
                                    <text x="250" y="145" text-anchor="middle" font-size="13" font-weight="700" fill="#92400e" font-family="Cairo">Nn</text>

                                    <!-- nn - Affected -->
                                    <rect x="350" y="30" width="140" height="130" rx="12" fill="#fee2e2" stroke="#fca5a5" stroke-width="2"/>
                                    <text x="420" y="25" text-anchor="middle" font-size="14" font-weight="800" fill="#991b1b" font-family="Cairo">مصاب</text>
                                    <circle cx="390" cy="90" r="25" fill="#dc2626" opacity="0.9">
                                        <animate attributeName="r" values="25;28;25" dur="2s" repeatCount="indefinite"/>
                                    </circle>
                                    <text x="390" y="96" text-anchor="middle" font-size="18" font-weight="900" fill="#fff" font-family="Cairo">n</text>
                                    <circle cx="450" cy="90" r="25" fill="#dc2626" opacity="0.9">
                                        <animate attributeName="r" values="25;28;25" dur="2s" begin="0.5s" repeatCount="indefinite"/>
                                    </circle>
                                    <text x="450" y="96" text-anchor="middle" font-size="18" font-weight="900" fill="#fff" font-family="Cairo">n</text>
                                    <text x="420" y="145" text-anchor="middle" font-size="13" font-weight="700" fill="#991b1b" font-family="Cairo">nn</text>
                                </svg>
                            </div>

                            <div class="edu-info-box">
                                <strong>ملاحظة مهمة:</strong> الشخص الناقل (Nn) لا تظهر عليه أعراض المرض لكنه يحمل الجين المسبب ويمكنه نقله لأبنائه.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ============================== -->
                <!-- Section 2: Autosomal Recessive -->
                <!-- ============================== -->
                <div class="edu-accordion acc-theme-green">
                    <button class="edu-accordion-header" onclick="toggleAccordion(this)">
                        <div class="acc-icon">🧪</div>
                        <div>
                            <div class="acc-title">الأمراض الجسمية المتنحية</div>
                            <span class="acc-subtitle">الثلاسيميا، فقر الدم المنجلي — مربع بانيت التفاعلي</span>
                        </div>
                        <span class="acc-arrow">▼</span>
                    </button>
                    <div class="edu-accordion-body">
                        <div class="edu-accordion-content">
                            <p>
                                الأمراض <strong>الجسمية المتنحية</strong> تحتاج إلى نسختين من الجين المعطوب (واحدة من كل والد) حتى يظهر المرض.
                                إذا كان الشخص يحمل نسخة واحدة فقط فهو <strong>ناقل</strong> (حامل) للمرض دون أعراض.
                            </p>

                            <div class="disease-cards">
                                <div class="disease-card">
                                    <div class="dc-name">الثلاسيميا</div>
                                    <div class="dc-en">Thalassemia</div>
                                    <div class="dc-desc">
                                        اضطراب وراثي في إنتاج الهيموغلوبين يؤدي إلى فقر دم مزمن.
                                        منتشر في منطقة حوض البحر المتوسط والشرق الأوسط.
                                    </div>
                                </div>
                                <div class="disease-card">
                                    <div class="dc-name">فقر الدم المنجلي</div>
                                    <div class="dc-en">Sickle Cell Disease</div>
                                    <div class="dc-desc">
                                        تشوه في شكل كريات الدم الحمراء إلى شكل المنجل، مما يسبب انسداد الأوعية الدموية وألم شديد.
                                    </div>
                                </div>
                            </div>

                            <div class="video-section">
                                <div class="video-section-title">🎬 فيديوهات توعوية قصيرة</div>
                                <div class="video-grid">
                                    <a class="video-card" href="https://youtu.be/-AzCRKMgCN8?si=MjEJzQ5FzelYjzEm" target="_blank" rel="noopener">
                                        <div class="video-thumb"><span class="play-ico">▶</span></div>
                                        <div class="video-meta">
                                            <span class="video-title">ما هي الثلاسيميا؟</span>
                                            <span class="video-desc">شرح مبسّط للمرض وأنواعه (β-thalassemia)</span>
                                        </div>
                                    </a>
                                    <a class="video-card" href="https://youtu.be/L2mRtUdOJog?si=y3wBdomkd_bSrsRG" target="_blank" rel="noopener">
                                        <div class="video-thumb"><span class="play-ico">▶</span></div>
                                        <div class="video-meta">
                                            <span class="video-title">فقر الدم المنجلي</span>
                                            <span class="video-desc">آلية الإصابة وكيفية انتقاله بين الأجيال</span>
                                        </div>
                                    </a>
                                </div>
                            </div>

                            <div class="edu-divider"></div>

                            <h3 style="margin: 0 0 0.75rem; color: var(--text-dark);">مربع بانيت التفاعلي</h3>
                            <p style="margin-bottom: 1rem;">اختر حالة كل من الأب والأم لتشاهد احتمالات الإصابة عند الأبناء:</p>

                            <div class="edu-punnett-demo">
                                <div class="edu-select-row">
                                    <div>
                                        <label>حالة الأب</label>
                                        <select id="eduFather" onchange="updateEduPunnett()">
                                            <option value="normal">سليم (NN)</option>
                                            <option value="carrier" selected>ناقل (Nn)</option>
                                            <option value="affected">مصاب (nn)</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label>حالة الأم</label>
                                        <select id="eduMother" onchange="updateEduPunnett()">
                                            <option value="normal">سليمة (NN)</option>
                                            <option value="carrier" selected>ناقلة (Nn)</option>
                                            <option value="affected">مصابة (nn)</option>
                                        </select>
                                    </div>
                                </div>
                                <div id="eduPunnettGrid"></div>
                                <div id="eduPunnettStats"></div>
                            </div>

                            <div class="edu-info-box warn">
                                <strong>هام:</strong> عند زواج شخصين ناقلين (Nn × Nn)، تكون احتمالية إصابة كل طفل 25%، واحتمالية أن يكون ناقلا 50%، واحتمالية أن يكون سليما 25%.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ============================== -->
                <!-- Section 3: X-Linked           -->
                <!-- ============================== -->
                <div class="edu-accordion acc-theme-purple">
                    <button class="edu-accordion-header" onclick="toggleAccordion(this)">
                        <div class="acc-icon">🔬</div>
                        <div>
                            <div class="acc-title">الأمراض المرتبطة بالكروموسوم X</div>
                            <span class="acc-subtitle">عمى الألوان، الهيموفيليا — لماذا يتأثر الذكور أكثر؟</span>
                        </div>
                        <span class="acc-arrow">▼</span>
                    </button>
                    <div class="edu-accordion-body">
                        <div class="edu-accordion-content">
                            <p>
                                بعض الأمراض الوراثية مرتبطة بالكروموسوم <strong>X</strong>. بما أن الذكر يملك كروموسوم X واحد فقط (XY)، فإن وجود جين معطوب واحد على X يكفي لظهور المرض.
                                أما الأنثى (XX) فتحتاج نسختين معطوبتين لتُصاب.
                            </p>

                            <!-- Chromosome Visual SVG -->
                            <div class="edu-svg-container">
                                <svg width="460" height="220" viewBox="0 0 460 220">
                                    <!-- Female XX -->
                                    <text x="120" y="25" text-anchor="middle" font-size="15" font-weight="800" fill="#7c3aed" font-family="Cairo">الأنثى (XX)</text>

                                    <rect x="55" y="40" width="40" height="120" rx="20" fill="#c4b5fd" stroke="#7c3aed" stroke-width="2">
                                        <animate attributeName="height" values="120;115;120" dur="3s" repeatCount="indefinite"/>
                                    </rect>
                                    <text x="75" y="105" text-anchor="middle" font-size="22" font-weight="900" fill="#7c3aed" font-family="Cairo">X</text>

                                    <rect x="145" y="40" width="40" height="120" rx="20" fill="#c4b5fd" stroke="#7c3aed" stroke-width="2">
                                        <animate attributeName="height" values="120;115;120" dur="3s" begin="0.5s" repeatCount="indefinite"/>
                                    </rect>
                                    <text x="165" y="105" text-anchor="middle" font-size="22" font-weight="900" fill="#7c3aed" font-family="Cairo">X</text>

                                    <text x="120" y="185" text-anchor="middle" font-size="12" font-weight="600" fill="#64748b" font-family="Cairo">نسخة احتياطية تحمي من المرض</text>

                                    <!-- Divider -->
                                    <line x1="230" y1="35" x2="230" y2="200" stroke="#e2e8f0" stroke-width="2" stroke-dasharray="6"/>

                                    <!-- Male XY -->
                                    <text x="350" y="25" text-anchor="middle" font-size="15" font-weight="800" fill="#2563eb" font-family="Cairo">الذكر (XY)</text>

                                    <rect x="300" y="40" width="40" height="120" rx="20" fill="#bfdbfe" stroke="#2563eb" stroke-width="2">
                                        <animate attributeName="height" values="120;115;120" dur="3s" repeatCount="indefinite"/>
                                    </rect>
                                    <text x="320" y="105" text-anchor="middle" font-size="22" font-weight="900" fill="#2563eb" font-family="Cairo">X</text>

                                    <rect x="380" y="55" width="40" height="80" rx="20" fill="#bfdbfe" stroke="#2563eb" stroke-width="2">
                                        <animate attributeName="height" values="80;75;80" dur="3s" begin="0.5s" repeatCount="indefinite"/>
                                    </rect>
                                    <text x="400" y="100" text-anchor="middle" font-size="22" font-weight="900" fill="#2563eb" font-family="Cairo">Y</text>

                                    <text x="350" y="185" text-anchor="middle" font-size="12" font-weight="600" fill="#dc2626" font-family="Cairo">لا توجد نسخة احتياطية من X</text>
                                </svg>
                            </div>

                            <div class="edu-info-box">
                                <strong>لماذا يتأثر الذكور أكثر؟</strong><br>
                                الذكر لديه كروموسوم X واحد فقط. إذا كان يحمل الجين المعطوب، لا توجد نسخة ثانية سليمة لتعويض الخلل.
                                أما الأنثى فعندها كروموسومان X — النسخة السليمة تعوّض المعطوبة، فتكون ناقلة فقط.
                            </div>

                            <div class="disease-cards">
                                <div class="disease-card">
                                    <div class="dc-name">عمى الألوان</div>
                                    <div class="dc-en">Color Blindness</div>
                                    <div class="dc-desc">
                                        عدم القدرة على تمييز بعض الألوان (خاصة الأحمر والأخضر). يصيب حوالي 8% من الذكور مقابل 0.5% من الإناث.
                                    </div>
                                </div>
                                <div class="disease-card">
                                    <div class="dc-name">الهيموفيليا</div>
                                    <div class="dc-en">Hemophilia</div>
                                    <div class="dc-desc">
                                        نقص في عوامل تخثر الدم يؤدي إلى نزيف مطوّل. يُعرف تاريخيا بـ"مرض الملوك" لانتشاره في العائلات الملكية الأوروبية.
                                    </div>
                                </div>
                            </div>

                            <div class="video-section">
                                <div class="video-section-title">🎬 فيديوهات توعوية قصيرة</div>
                                <div class="video-grid">
                                    <a class="video-card" href="https://youtu.be/c2wlx3bnWkE?si=YrOUx6UrLEJSfShd" target="_blank" rel="noopener">
                                        <div class="video-thumb"><span class="play-ico">▶</span></div>
                                        <div class="video-meta">
                                            <span class="video-title">عمى الألوان</span>
                                            <span class="video-desc">كيف يرى المصاب الألوان ولماذا يكثر بين الذكور</span>
                                        </div>
                                    </a>
                                    <a class="video-card" href="https://youtu.be/0KLdF9phQ-U?si=FJShpH57CaeBYDkI" target="_blank" rel="noopener">
                                        <div class="video-thumb"><span class="play-ico">▶</span></div>
                                        <div class="video-meta">
                                            <span class="video-title">الهيموفيليا — مرض الملوك</span>
                                            <span class="video-desc">شرح آلية النزيف ووراثة المرض عبر الكروموسوم X</span>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ============================== -->
                <!-- Section 4: Blood Types         -->
                <!-- ============================== -->
                <div class="edu-accordion acc-theme-red">
                    <button class="edu-accordion-header" onclick="toggleAccordion(this)">
                        <div class="acc-icon">🩸</div>
                        <div>
                            <div class="acc-title">فصائل الدم</div>
                            <span class="acc-subtitle">نظام ABO، عامل Rh، وحاسبة فصيلة الدم</span>
                        </div>
                        <span class="acc-arrow">▼</span>
                    </button>
                    <div class="edu-accordion-body">
                        <div class="edu-accordion-content">
                            <h3 style="margin: 0 0 0.75rem; color: var(--text-dark);">نظام ABO</h3>
                            <p>
                                يتحدد نوع فصيلة الدم بناءً على وجود <strong>مستضدات</strong> (Antigens) على سطح كريات الدم الحمراء:
                            </p>

                            <div class="edu-visual-row">
                                <div class="edu-visual-card">
                                    <div class="vc-icon" style="color:#dc2626;">A</div>
                                    <div class="vc-title">فصيلة A</div>
                                    <div class="vc-desc">مستضد A على السطح<br>أجسام مضادة لـ B</div>
                                </div>
                                <div class="edu-visual-card">
                                    <div class="vc-icon" style="color:#2563eb;">B</div>
                                    <div class="vc-title">فصيلة B</div>
                                    <div class="vc-desc">مستضد B على السطح<br>أجسام مضادة لـ A</div>
                                </div>
                                <div class="edu-visual-card">
                                    <div class="vc-icon" style="color:#7c3aed;">AB</div>
                                    <div class="vc-title">فصيلة AB</div>
                                    <div class="vc-desc">كلا المستضدين<br>لا أجسام مضادة (مستقبل عام)</div>
                                </div>
                                <div class="edu-visual-card">
                                    <div class="vc-icon" style="color:#64748b;">O</div>
                                    <div class="vc-title">فصيلة O</div>
                                    <div class="vc-desc">لا مستضدات<br>أجسام مضادة لـ A و B (معطي عام)</div>
                                </div>
                            </div>

                            <div class="edu-divider"></div>

                            <h3 style="margin: 0 0 0.75rem; color: var(--text-dark);">عامل Rh (الريزيسي)</h3>
                            <p>
                                عامل Rh هو بروتين إضافي على سطح كريات الدم الحمراء. إذا كان موجودا فالفصيلة <strong>موجبة (+)</strong>، وإذا غاب فهي <strong>سالبة (-)</strong>.
                            </p>

                            <div class="edu-info-box warn">
                                <strong>حقنة Anti-D:</strong> إذا كانت الأم Rh سالبة والأب Rh موجب، قد يكون الجنين Rh موجب.
                                جسم الأم قد يُكوّن أجساما مضادة تهاجم دم الجنين. لذلك تُعطى الأم حقنة <strong>Anti-D</strong> أثناء الحمل وبعد الولادة لمنع هذا التفاعل.
                            </div>

                            <div class="edu-divider"></div>

                            <h3 style="margin: 0 0 0.75rem; color: var(--text-dark);">حاسبة فصيلة دم الأبناء</h3>
                            <p style="margin-bottom: 1rem;">اختر فصيلة دم الأب والأم لمعرفة الفصائل المحتملة للأبناء:</p>

                            <div class="edu-blood-calc">
                                <div class="calc-row">
                                    <div>
                                        <label style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:0.3rem;">فصيلة الأب</label>
                                        <select id="eduFatherBT" onchange="calcBloodType()">
                                            <option value="A">A</option>
                                            <option value="B">B</option>
                                            <option value="AB">AB</option>
                                            <option value="O">O</option>
                                        </select>
                                    </div>
                                    <span class="times-sign">&times;</span>
                                    <div>
                                        <label style="font-weight:700; font-size:0.9rem; display:block; margin-bottom:0.3rem;">فصيلة الأم</label>
                                        <select id="eduMotherBT" onchange="calcBloodType()">
                                            <option value="A">A</option>
                                            <option value="B">B</option>
                                            <option value="AB">AB</option>
                                            <option value="O">O</option>
                                        </select>
                                    </div>
                                </div>
                                <div id="eduBloodResult"></div>
                            </div>

                            <div class="video-section">
                                <div class="video-section-title">🎬 فيديوهات توعوية قصيرة</div>
                                <div class="video-grid">
                                    <a class="video-card" href="https://youtu.be/vvQgZizLypQ?si=gicZTkCjFMJVIVZU" target="_blank" rel="noopener">
                                        <div class="video-thumb"><span class="play-ico">▶</span></div>
                                        <div class="video-meta">
                                            <span class="video-title">نظام فصائل الدم ABO</span>
                                            <span class="video-desc">شرح المستضدات والأجسام المضادة بطريقة مبسّطة</span>
                                        </div>
                                    </a>
                                    <a class="video-card" href="https://youtu.be/vvQgZizLypQ?si=gicZTkCjFMJVIVZU" target="_blank" rel="noopener">
                                        <div class="video-thumb"><span class="play-ico">▶</span></div>
                                        <div class="video-meta">
                                            <span class="video-title">عامل Rh وحقنة Anti-D</span>
                                            <span class="video-desc">لماذا تحتاج الأم سالبة Rh لحقنة بعد الولادة</span>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ============================== -->
                <!-- Section 5: Eye Color           -->
                <!-- ============================== -->
                <div class="edu-accordion acc-theme-amber">
                    <button class="edu-accordion-header" onclick="toggleAccordion(this)">
                        <div class="acc-icon">👁</div>
                        <div>
                            <div class="acc-title">لون العيون</div>
                            <span class="acc-subtitle">تسلسل السيادة ووراثة لون العين</span>
                        </div>
                        <span class="acc-arrow">▼</span>
                    </button>
                    <div class="edu-accordion-body">
                        <div class="edu-accordion-content">
                            <p>
                                لون العين يتحدد بعدة جينات، لكن بشكل مبسّط يمكن ترتيب السيادة كالتالي:
                                اللون الأغمق يسود على الأفتح. أي أن الجين المسؤول عن اللون <strong>البني</strong> يسود على جميع الألوان الأخرى.
                            </p>

                            <h3 style="margin: 1.25rem 0 0.75rem; color: var(--text-dark);">تسلسل السيادة</h3>

                            <div class="eye-hierarchy">
                                <span class="eye-chip brown">بني</span>
                                <span class="eye-arrow">&gt;</span>
                                <span class="eye-chip hazel">عسلي</span>
                                <span class="eye-arrow">&gt;</span>
                                <span class="eye-chip green-eye">أخضر</span>
                                <span class="eye-arrow">&gt;</span>
                                <span class="eye-chip blue">أزرق</span>
                            </div>

                            <!-- SVG Eye Color Diagram -->
                            <div class="edu-svg-container">
                                <svg width="440" height="190" viewBox="0 0 440 190">
                                    <!-- Brown Eye -->
                                    <circle cx="70" cy="85" r="42" fill="#f5f0eb" stroke="#78350f" stroke-width="2"/>
                                    <circle cx="70" cy="85" r="28" fill="#78350f">
                                        <animate attributeName="r" values="28;26;28" dur="4s" repeatCount="indefinite"/>
                                    </circle>
                                    <circle cx="70" cy="85" r="12" fill="#0f172a"/>
                                    <circle cx="60" cy="76" r="5" fill="rgba(255,255,255,0.5)"/>
                                    <text x="70" y="150" text-anchor="middle" font-size="13" font-weight="800" fill="#78350f" font-family="Cairo">بني (سائد)</text>
                                    <text x="70" y="170" text-anchor="middle" font-size="11" font-weight="600" fill="#64748b" font-family="Cairo">BB, Bb</text>

                                    <!-- Hazel Eye -->
                                    <circle cx="180" cy="85" r="42" fill="#f5f0eb" stroke="#a16207" stroke-width="2"/>
                                    <circle cx="180" cy="85" r="28" fill="#a16207">
                                        <animate attributeName="r" values="28;26;28" dur="4s" begin="0.5s" repeatCount="indefinite"/>
                                    </circle>
                                    <circle cx="180" cy="85" r="12" fill="#0f172a"/>
                                    <circle cx="170" cy="76" r="5" fill="rgba(255,255,255,0.5)"/>
                                    <text x="180" y="150" text-anchor="middle" font-size="13" font-weight="800" fill="#a16207" font-family="Cairo">عسلي</text>
                                    <text x="180" y="170" text-anchor="middle" font-size="11" font-weight="600" fill="#64748b" font-family="Cairo">Hh, HH</text>

                                    <!-- Green Eye -->
                                    <circle cx="290" cy="85" r="42" fill="#f0fdf4" stroke="#15803d" stroke-width="2"/>
                                    <circle cx="290" cy="85" r="28" fill="#15803d">
                                        <animate attributeName="r" values="28;26;28" dur="4s" begin="1s" repeatCount="indefinite"/>
                                    </circle>
                                    <circle cx="290" cy="85" r="12" fill="#0f172a"/>
                                    <circle cx="280" cy="76" r="5" fill="rgba(255,255,255,0.5)"/>
                                    <text x="290" y="150" text-anchor="middle" font-size="13" font-weight="800" fill="#15803d" font-family="Cairo">أخضر</text>
                                    <text x="290" y="170" text-anchor="middle" font-size="11" font-weight="600" fill="#64748b" font-family="Cairo">Gg, GG</text>

                                    <!-- Blue Eye -->
                                    <circle cx="400" cy="85" r="42" fill="#eff6ff" stroke="#2563eb" stroke-width="2"/>
                                    <circle cx="400" cy="85" r="28" fill="#2563eb">
                                        <animate attributeName="r" values="28;26;28" dur="4s" begin="1.5s" repeatCount="indefinite"/>
                                    </circle>
                                    <circle cx="400" cy="85" r="12" fill="#0f172a"/>
                                    <circle cx="390" cy="76" r="5" fill="rgba(255,255,255,0.5)"/>
                                    <text x="400" y="150" text-anchor="middle" font-size="13" font-weight="800" fill="#2563eb" font-family="Cairo">أزرق (متنحي)</text>
                                    <text x="400" y="170" text-anchor="middle" font-size="11" font-weight="600" fill="#64748b" font-family="Cairo">bb</text>
                                </svg>
                            </div>

                            <div class="edu-info-box success">
                                <strong>هل تعلم؟</strong> جميع الأطفال يولدون بعيون زرقاء أو رمادية تقريبا. اللون النهائي يتحدد خلال أول 6-12 شهر عندما يبدأ الجسم بإنتاج صبغة الميلانين.
                            </div>

                            <p>
                                <strong>أمثلة على التوريث:</strong>
                            </p>
                            <ul style="padding-right: 1.5rem; margin: 0.75rem 0;">
                                <li>أب بني (Bb) + أم زرقاء (bb) = 50% بني، 50% أزرق</li>
                                <li>أب بني (BB) + أم زرقاء (bb) = 100% بني (جميعهم ناقلون Bb)</li>
                                <li>أب أزرق (bb) + أم زرقاء (bb) = 100% أزرق</li>
                                <li>أب أخضر (Gg) + أم أخضر (Gg) = 25% أخضر نقي، 50% أخضر ناقل، 25% أزرق</li>
                            </ul>
                        </div>
                    </div>
                </div>

            </div><!-- /edu-sections -->
        </main>

        <footer class="app-footer">
            منصة التنبؤ الجيني &copy; <?= date('Y') ?> — المحتوى التعليمي لأغراض توعوية فقط وليس بديلا عن الاستشارة الطبية
        </footer>
    </div>
</div>

<script>
/* ===== Accordion Toggle ===== */
function toggleAccordion(btn) {
    var accordion = btn.closest('.edu-accordion');
    accordion.classList.toggle('open');
}

/* ===== Punnett Square ===== */
function getAlleles(status) {
    if (status === 'normal') return ['N', 'N'];
    if (status === 'carrier') return ['N', 'n'];
    return ['n', 'n'];
}

function updateEduPunnett() {
    var fatherStatus = document.getElementById('eduFather').value;
    var motherStatus = document.getElementById('eduMother').value;

    var fatherAlleles = getAlleles(fatherStatus);
    var motherAlleles = getAlleles(motherStatus);

    var grid = document.getElementById('eduPunnettGrid');
    var stats = document.getElementById('eduPunnettStats');

    var results = [];
    var html = '<div class="punnett-grid">';

    // Corner cell
    html += '<div class="punnett-cell punnett-corner"></div>';
    // Mother allele headers
    html += '<div class="punnett-cell punnett-header">' + motherAlleles[0] + '</div>';
    html += '<div class="punnett-cell punnett-header">' + motherAlleles[1] + '</div>';

    for (var i = 0; i < 2; i++) {
        // Father allele header
        html += '<div class="punnett-cell punnett-header">' + fatherAlleles[i] + '</div>';
        for (var j = 0; j < 2; j++) {
            var a1 = fatherAlleles[i];
            var a2 = motherAlleles[j];
            var genotype, cssClass;

            if (a1 === 'N' && a2 === 'N') {
                genotype = 'NN';
                cssClass = 'punnett-nn';
            } else if ((a1 === 'N' && a2 === 'n') || (a1 === 'n' && a2 === 'N')) {
                genotype = 'Nn';
                cssClass = 'punnett-carrier';
            } else {
                genotype = 'nn';
                cssClass = 'punnett-affected';
            }

            results.push(genotype);
            html += '<div class="punnett-cell ' + cssClass + '">' + genotype + '</div>';
        }
    }
    html += '</div>';
    grid.innerHTML = html;

    // Calculate stats
    var nn = 0, carrier = 0, affected = 0;
    for (var k = 0; k < results.length; k++) {
        if (results[k] === 'NN') nn++;
        else if (results[k] === 'Nn') carrier++;
        else affected++;
    }

    var total = results.length;
    var statsHtml = '';
    if (nn > 0) {
        statsHtml += '<span class="stat-chip green">سليم (NN): ' + Math.round(nn / total * 100) + '%</span>';
    }
    if (carrier > 0) {
        statsHtml += '<span class="stat-chip yellow">ناقل (Nn): ' + Math.round(carrier / total * 100) + '%</span>';
    }
    if (affected > 0) {
        statsHtml += '<span class="stat-chip red">مصاب (nn): ' + Math.round(affected / total * 100) + '%</span>';
    }
    stats.innerHTML = statsHtml;
}

/* ===== Blood Type Calculator ===== */
function getBloodAlleles(bt) {
    switch (bt) {
        case 'A':  return [['A','A'], ['A','O']];
        case 'B':  return [['B','B'], ['B','O']];
        case 'AB': return [['A','B']];
        case 'O':  return [['O','O']];
    }
    return [];
}

function bloodGenotype(a1, a2) {
    if ((a1 === 'A' && a2 === 'B') || (a1 === 'B' && a2 === 'A')) return 'AB';
    if (a1 === 'A' || a2 === 'A') return 'A';
    if (a1 === 'B' || a2 === 'B') return 'B';
    return 'O';
}

function calcBloodType() {
    var fatherBT = document.getElementById('eduFatherBT').value;
    var motherBT = document.getElementById('eduMotherBT').value;

    var fatherGenotypes = getBloodAlleles(fatherBT);
    var motherGenotypes = getBloodAlleles(motherBT);

    var outcomes = {};
    var totalCombos = 0;

    for (var fi = 0; fi < fatherGenotypes.length; fi++) {
        for (var mi = 0; mi < motherGenotypes.length; mi++) {
            var fg = fatherGenotypes[fi];
            var mg = motherGenotypes[mi];
            for (var fa = 0; fa < fg.length; fa++) {
                for (var ma = 0; ma < mg.length; ma++) {
                    var result = bloodGenotype(fg[fa], mg[ma]);
                    outcomes[result] = (outcomes[result] || 0) + 1;
                    totalCombos++;
                }
            }
        }
    }

    var resultDiv = document.getElementById('eduBloodResult');
    var html = '';
    var order = ['A', 'B', 'AB', 'O'];

    for (var oi = 0; oi < order.length; oi++) {
        var type = order[oi];
        if (outcomes[type]) {
            var pct = Math.round(outcomes[type] / totalCombos * 100);
            html += '<div class="blood-result-chip">';
            html += '<div class="bt-type">' + type + '</div>';
            html += '<div class="bt-pct">' + pct + '%</div>';
            html += '</div>';
        }
    }

    if (html === '') {
        html = '<div style="color:var(--text-muted); font-size:0.9rem;">لا توجد نتائج</div>';
    }

    resultDiv.innerHTML = html;
}

/* ===== Initialize on Load ===== */
document.addEventListener('DOMContentLoaded', function() {
    updateEduPunnett();
    calcBloodType();
});
</script>
</body>
</html>
