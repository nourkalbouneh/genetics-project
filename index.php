<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';
Auth::start();
Auth::requireLogin('/وراثه/login.php');
$userName   = Auth::name();
$userRole   = Auth::role();
$activePage = 'index';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تحليل جديد — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
   
</head>
<body>
<div class="app-shell">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-content">
        <header class="app-topbar">
            <div class="app-topbar-title">🔬 تحليل جيني جديد</div>
            <div class="app-topbar-right">
                <span class="topbar-user-chip">👤 <?= htmlspecialchars($userName) ?></span>
            </div>
            <div style="margin-right:auto;margin-left:1rem;font-weight:700;color:var(--primary,#4f46e5);font-size:.95rem;white-space:nowrap;">🧬 منصة التنبؤ الجيني</div>
        </header>
        <main class="app-main">

            <!-- Hero Banner -->
            <div class="form-hero">
                <!-- DNA يسار -->
                <div class="form-hero-dna">
                    <svg viewBox="0 0 180 200" style="height:100%;width:100%">
                        <g class="hero-dna-left">
                            <path d="M 30 10 C 50 35 10 60 30 85 C 50 110 10 135 30 160" stroke="rgba(165,180,252,.85)" stroke-width="3" fill="none"/>
                            <path d="M 80 10 C 60 35 100 60 80 85 C 60 110 100 135 80 160" stroke="rgba(199,210,254,.85)" stroke-width="3" fill="none"/>
                            <line x1="30" y1="47"  x2="80" y2="47"  stroke="rgba(255,255,255,.5)" stroke-width="2.5"/>
                            <line x1="30" y1="85"  x2="80" y2="85"  stroke="rgba(255,255,255,.5)" stroke-width="2.5"/>
                            <line x1="30" y1="123" x2="80" y2="123" stroke="rgba(255,255,255,.5)" stroke-width="2.5"/>
                            <line x1="30" y1="161" x2="80" y2="161" stroke="rgba(255,255,255,.5)" stroke-width="2.5"/>
                            <circle cx="30" cy="47"  r="5" fill="#fbbf24"/>
                            <circle cx="80" cy="47"  r="5" fill="#a5b4fc"/>
                            <circle cx="30" cy="85"  r="5" fill="#fde68a"/>
                            <circle cx="80" cy="123" r="5" fill="#c7d2fe"/>
                        </g>
                    </svg>
                </div>

                <!-- DNA يمين -->
                <div class="form-hero-dna-r">
                    <svg viewBox="0 0 180 200" style="height:100%;width:100%">
                        <g class="hero-dna-right">
                            <path d="M 100 10 C 120 35 80 60 100 85 C 120 110 80 135 100 160" stroke="rgba(165,180,252,.8)" stroke-width="3" fill="none"/>
                            <path d="M 150 10 C 130 35 170 60 150 85 C 130 110 170 135 150 160" stroke="rgba(199,210,254,.8)" stroke-width="3" fill="none"/>
                            <line x1="100" y1="47"  x2="150" y2="47"  stroke="rgba(255,255,255,.5)" stroke-width="2.5"/>
                            <line x1="100" y1="85"  x2="150" y2="85"  stroke="rgba(255,255,255,.5)" stroke-width="2.5"/>
                            <line x1="100" y1="123" x2="150" y2="123" stroke="rgba(255,255,255,.5)" stroke-width="2.5"/>
                            <circle cx="100" cy="47"  r="5" fill="#a5b4fc"/>
                            <circle cx="150" cy="85"  r="5" fill="#fbbf24"/>
                            <circle cx="100" cy="123" r="5" fill="#fde68a"/>
                        </g>
                    </svg>
                </div>

                <!-- النص المركزي -->
                <div class="form-hero-text">
                    <h1>🧬 منصة التنبؤ الجيني للأبناء</h1>
                    <p>أدخل بيانات الوالدَين ودع النظام الذكي يحسب احتمالات الصفات الجينية ومخاطر الأمراض الوراثية</p>
                    <div class="hero-steps">
                        <div class="hero-step"><span>👨</span> بيانات الأب</div>
                        <div class="hero-step"><span>👩</span> بيانات الأم</div>
                        <div class="hero-step"><span>📍</span> بيانات إضافية</div>
                        <div class="hero-step"><span>🔬</span> تحليل الآن</div>
                    </div>
                </div>
            </div>

            <!-- Disclaimer -->
            <div class="medical-disclaimer">
                ⚕️ <strong>تنبيه طبي:</strong> النتائج المعروضة هي تقديرات إحصائية للإرشاد فقط، ولا تُغني عن استشارة طبيب متخصص في علم الوراثة.
            </div>

            <!-- Info Cards Row — Visual richness / معلومات سريعة -->
            <div class="info-cards-row">
                <div class="info-card-mini ic-1">
                    <div class="ic-icon">🧬</div>
                    <div class="ic-text">
                        <div class="ic-title">23 زوج كروموسوم</div>
                        <div class="ic-desc">يحمل الإنسان ~20,000 جين</div>
                    </div>
                </div>
                <div class="info-card-mini ic-2">
                    <div class="ic-icon">👨‍👩‍👧</div>
                    <div class="ic-text">
                        <div class="ic-title">50% من كل والد</div>
                        <div class="ic-desc">الطفل يرث نصف جيناته من الأب ونصفها من الأم</div>
                    </div>
                </div>
                <div class="info-card-mini ic-3">
                    <div class="ic-icon">🩸</div>
                    <div class="ic-text">
                        <div class="ic-title">4 فصائل دم</div>
                        <div class="ic-desc">A · B · AB · O مع عامل Rh موجب أو سالب</div>
                    </div>
                </div>
                <div class="info-card-mini ic-4">
                    <div class="ic-icon">👁️</div>
                    <div class="ic-text">
                        <div class="ic-title">15+ جين للعين</div>
                        <div class="ic-desc">لون العين يتحكم به HERC2 و OCA2 بشكل أساسي</div>
                    </div>
                </div>
            </div>

            <!-- Wizard -->
            <div class="wizard-wrap">
                <!-- مؤشر الخطوات -->
                <div class="wizard-steps">
                    <div class="step-item active" id="stepBtn1" onclick="goToStep(1)">
                        <div class="step-num">1</div>
                        <span class="step-label">بيانات الأب</span>
                    </div>
                    <div class="step-item" id="stepBtn2" onclick="goToStep(2)">
                        <div class="step-num">2</div>
                        <span class="step-label">بيانات الأم</span>
                    </div>
                    <div class="step-item" id="stepBtn3" onclick="goToStep(3)">
                        <div class="step-num">3</div>
                        <span class="step-label">بيانات إضافية</span>
                    </div>
                    <div class="step-item" id="stepBtn4" onclick="goToStep(4)">
                        <div class="step-num">4</div>
                        <span class="step-label">مراجعة وإرسال</span>
                    </div>
                </div>

                <!-- شريط التقدم -->
                <div class="progress-bar-wrap">
                    <div class="progress-bar-fill" id="progressBar" style="width:25%"></div>
                </div>

                <div class="wizard-inner">
                <form action="backend/process.php" method="POST" id="mainForm">

                    <!-- ====== الخطوة 1: بيانات الأب ====== -->
                    <div class="wizard-panel active" id="step1">
                        <div class="form-section" style="border-radius:var(--radius-sm);box-shadow:none;">
                            <h2>👨 بيانات الأب</h2>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="father_blood_type">فصيلة الدم <span style="color:var(--danger)">*</span></label>
                                    <select id="father_blood_type" name="father_blood_type" required onchange="checkRhWarning()">
                                        <option value="">-- اختر --</option>
                                        <option value="A+">A+</option><option value="A-">A-</option>
                                        <option value="B+">B+</option><option value="B-">B-</option>
                                        <option value="AB+">AB+</option><option value="AB-">AB-</option>
                                        <option value="O+">O+</option><option value="O-">O-</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="father_eye_color">لون العيون</label>
                                    <div class="color-select-wrap" data-type="eye">
                                        <select id="father_eye_color" name="father_eye_color">
                                            <option value="brown">بني</option>
                                            <option value="hazel">بندقي</option>
                                            <option value="green">أخضر</option>
                                            <option value="blue">أزرق</option>
                                            <option value="gray">رمادي</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="father_hair_color">لون الشعر</label>
                                    <div class="color-select-wrap" data-type="hair">
                                        <select id="father_hair_color" name="father_hair_color">
                                            <option value="black">أسود</option>
                                            <option value="brown">بني</option>
                                            <option value="dark_brown">بني داكن</option>
                                            <option value="blonde">أشقر</option>
                                            <option value="red">أحمر</option>
                                            <option value="gray">رمادي</option>
                                            <option value="white">أبيض</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="form-row two">
                                <div class="form-group">
                                    <label for="father_thalassemia">الثلاسيميا</label>
                                    <select id="father_thalassemia" name="father_thalassemia">
                                        <option value="normal">سليم</option>
                                        <option value="carrier">ناقل</option>
                                        <option value="affected">مصاب</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="father_sickle_cell">فقر الدم المنجلي</label>
                                    <select id="father_sickle_cell" name="father_sickle_cell">
                                        <option value="normal">سليم</option>
                                        <option value="carrier">ناقل</option>
                                        <option value="affected">مصاب</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-row two">
                                <div class="form-group">
                                    <label for="father_color_blindness">عمى الألوان <small style="color:var(--text-light);font-weight:400">(ذكر: سليم أو مصاب)</small></label>
                                    <select id="father_color_blindness" name="father_color_blindness">
                                        <option value="normal">سليم</option>
                                        <option value="affected">مصاب</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="father_hemophilia">الهيموفيليا <small style="color:var(--text-light);font-weight:400">(ذكر: سليم أو مصاب)</small></label>
                                    <select id="father_hemophilia" name="father_hemophilia">
                                        <option value="normal">سليم</option>
                                        <option value="affected">مصاب</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="nav-btns">
                            <span></span>
                            <button type="button" class="btn-next" onclick="nextStep(1)">التالي: بيانات الأم ←</button>
                        </div>
                    </div>

                    <!-- ====== الخطوة 2: بيانات الأم ====== -->
                    <div class="wizard-panel" id="step2">
                        <div class="form-section mother" style="border-radius:var(--radius-sm);box-shadow:none;">
                            <h2>👩 بيانات الأم</h2>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="mother_blood_type">فصيلة الدم <span style="color:var(--danger)">*</span></label>
                                    <select id="mother_blood_type" name="mother_blood_type" required onchange="checkRhWarning()">
                                        <option value="">-- اختر --</option>
                                        <option value="A+">A+</option><option value="A-">A-</option>
                                        <option value="B+">B+</option><option value="B-">B-</option>
                                        <option value="AB+">AB+</option><option value="AB-">AB-</option>
                                        <option value="O+">O+</option><option value="O-">O-</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="mother_eye_color">لون العيون</label>
                                    <div class="color-select-wrap" data-type="eye">
                                        <select id="mother_eye_color" name="mother_eye_color">
                                            <option value="brown">بني</option>
                                            <option value="hazel">بندقي</option>
                                            <option value="green">أخضر</option>
                                            <option value="blue">أزرق</option>
                                            <option value="gray">رمادي</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="mother_hair_color">لون الشعر</label>
                                    <div class="color-select-wrap" data-type="hair">
                                        <select id="mother_hair_color" name="mother_hair_color">
                                            <option value="black">أسود</option>
                                            <option value="brown">بني</option>
                                            <option value="dark_brown">بني داكن</option>
                                            <option value="blonde">أشقر</option>
                                            <option value="red">أحمر</option>
                                            <option value="gray">رمادي</option>
                                            <option value="white">أبيض</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="form-row two">
                                <div class="form-group">
                                    <label for="mother_thalassemia">الثلاسيميا</label>
                                    <select id="mother_thalassemia" name="mother_thalassemia">
                                        <option value="normal">سليمة</option>
                                        <option value="carrier">ناقلة</option>
                                        <option value="affected">مصابة</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="mother_sickle_cell">فقر الدم المنجلي</label>
                                    <select id="mother_sickle_cell" name="mother_sickle_cell">
                                        <option value="normal">سليمة</option>
                                        <option value="carrier">ناقلة</option>
                                        <option value="affected">مصابة</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-row two">
                                <div class="form-group">
                                    <label for="mother_color_blindness">عمى الألوان <small style="color:var(--text-light);font-weight:400">(أنثى: سليمة / ناقلة / مصابة)</small></label>
                                    <select id="mother_color_blindness" name="mother_color_blindness">
                                        <option value="normal">سليمة</option>
                                        <option value="carrier">ناقلة</option>
                                        <option value="affected">مصابة</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="mother_hemophilia">الهيموفيليا <small style="color:var(--text-light);font-weight:400">(أنثى: سليمة / ناقلة / مصابة)</small></label>
                                    <select id="mother_hemophilia" name="mother_hemophilia">
                                        <option value="normal">سليمة</option>
                                        <option value="carrier">ناقلة</option>
                                        <option value="affected">مصابة</option>
                                    </select>
                                </div>
                            </div>
                            <div class="rh-notice danger" id="rhNotice">
                                🚨 <strong>تنبيه:</strong> الأم سالبة Rh والأب موجب Rh — سيظهر في التقرير تحذير طبي مفصّل بشأن مرض الانحلال الدموي للوليد وضرورة حقنة Anti-D.
                            </div>
                        </div>
                        <div class="nav-btns">
                            <button type="button" class="btn-prev" onclick="prevStep(2)">← السابق</button>
                            <button type="button" class="btn-next" onclick="nextStep(2)">التالي: بيانات إضافية ←</button>
                        </div>
                    </div>

                    <!-- ====== الخطوة 3: بيانات إضافية ====== -->
                    <div class="wizard-panel" id="step3">
                        <div class="form-section extra" style="border-radius:var(--radius-sm);box-shadow:none;">
                            <h2>📍 بيانات إضافية</h2>
                            <div class="form-row two">
                                <div class="form-group">
                                    <label for="region">الدولة</label>
                                    <select id="region" name="region">
                                        <option value="">-- اختر الدولة --</option>
                                        <option value="فلسطين">فلسطين</option>
                                        <option value="الأردن">الأردن</option>
                                        <option value="السعودية">السعودية</option>
                                        <option value="الإمارات">الإمارات</option>
                                        <option value="قطر">قطر</option>
                                        <option value="الكويت">الكويت</option>
                                        <option value="البحرين">البحرين</option>
                                        <option value="عُمان">عُمان</option>
                                        <option value="اليمن">اليمن</option>
                                        <option value="العراق">العراق</option>
                                        <option value="سوريا">سوريا</option>
                                        <option value="لبنان">لبنان</option>
                                        <option value="مصر">مصر</option>
                                        <option value="ليبيا">ليبيا</option>
                                        <option value="تونس">تونس</option>
                                        <option value="الجزائر">الجزائر</option>
                                        <option value="المغرب">المغرب</option>
                                        <option value="السودان">السودان</option>
                                        <option value="موريتانيا">موريتانيا</option>
                                        <option value="الصومال">الصومال</option>
                                        <option value="جيبوتي">جيبوتي</option>
                                        <option value="جزر القمر">جزر القمر</option>
                                        <option value="تركيا">تركيا</option>
                                        <option value="إيران">إيران</option>
                                        <option value="باكستان">باكستان</option>
                                        <option value="أخرى">أخرى</option>
                                    </select>
                                </div>
                                <div class="form-group" style="justify-content:flex-end;">
                                    <label>قرابة الزوجين</label>
                                    <label class="checkbox-group">
                                        <input type="checkbox" name="is_relatives" value="1" id="is_relatives">
                                        <span>الزوجان أقارب (ابن عم، ابن خال، إلخ)</span>
                                    </label>
                                </div>
                            </div>
                            <div class="form-group">
                                <label for="lifestyle">نمط الحياة <small style="color:var(--text-light);font-weight:400">(التغذية، النشاط البدني، التدخين، الأمراض المزمنة...)</small></label>
                                <textarea id="lifestyle" name="lifestyle" rows="4"
                                    placeholder="مثال: نظام غذائي متوازن، ممارسة الرياضة 3 مرات أسبوعياً، لا تدخين، لا أمراض مزمنة..."></textarea>
                            </div>
                        </div>
                        <div class="nav-btns">
                            <button type="button" class="btn-prev" onclick="prevStep(3)">← السابق</button>
                            <button type="button" class="btn-next" onclick="nextStep(3)">التالي: مراجعة ←</button>
                        </div>
                    </div>

                    <!-- ====== الخطوة 4: مراجعة وإرسال ====== -->
                    <div class="wizard-panel" id="step4">
                        <div class="form-section review" style="border-radius:var(--radius-sm);box-shadow:none;">
                            <h2>📋 مراجعة البيانات قبل الإرسال</h2>
                            <table class="review-table">
                                <tr><td colspan="2" class="review-section-title">👨 بيانات الأب</td></tr>
                                <tr><th>فصيلة الدم</th><td id="rv_fbt">—</td></tr>
                                <tr><th>لون العيون</th><td id="rv_feye">—</td></tr>
                                <tr><th>لون الشعر</th><td id="rv_fhair">—</td></tr>
                                <tr><th>الثلاسيميا</th><td id="rv_ftha">—</td></tr>
                                <tr><th>فقر الدم المنجلي</th><td id="rv_fsic">—</td></tr>
                                <tr><th>عمى الألوان</th><td id="rv_fcb">—</td></tr>
                                <tr><th>الهيموفيليا</th><td id="rv_fhemo">—</td></tr>
                                <tr><td colspan="2" class="review-section-title mother-color">👩 بيانات الأم</td></tr>
                                <tr><th>فصيلة الدم</th><td id="rv_mbt">—</td></tr>
                                <tr><th>لون العيون</th><td id="rv_meye">—</td></tr>
                                <tr><th>لون الشعر</th><td id="rv_mhair">—</td></tr>
                                <tr><th>الثلاسيميا</th><td id="rv_mtha">—</td></tr>
                                <tr><th>فقر الدم المنجلي</th><td id="rv_msic">—</td></tr>
                                <tr><th>عمى الألوان</th><td id="rv_mcb">—</td></tr>
                                <tr><th>الهيموفيليا</th><td id="rv_mhemo">—</td></tr>
                                <tr><td colspan="2" class="review-section-title extra-color">📍 بيانات إضافية</td></tr>
                                <tr><th>المنطقة الجغرافية</th><td id="rv_region">—</td></tr>
                                <tr><th>قرابة الزوجين</th><td id="rv_relatives">—</td></tr>
                                <tr><th>نمط الحياة</th><td id="rv_lifestyle" style="max-width:300px;word-break:break-word;">—</td></tr>
                            </table>
                        </div>
                        <div class="nav-btns">
                            <button type="button" class="btn-prev" onclick="prevStep(4)">← السابق</button>
                            <button type="submit" class="btn-submit" id="submitBtn" onclick="return confirmSubmit()">
                                🔬 تحليل البيانات الآن
                            </button>
                        </div>
                    </div>

                </form>
                </div><!-- /wizard-inner -->
            </div><!-- /wizard-wrap -->

        </main>
        <footer class="app-footer">منصة التنبؤ الصحي والجيني للأبناء قبل الزواج — جميع الحقوق محفوظة © <?= date('Y') ?> &nbsp;|&nbsp; <a href="about.php">عن المنصة</a> &nbsp;|&nbsp; <a href="contact.php">تواصل معنا</a></footer>
    </div>
</div>

<script>
let currentStep = 1;
const totalSteps = 4;

const translations = {
    'normal':'سليم / سليمة','carrier':'ناقل / ناقلة','affected':'مصاب / مصابة',
    'brown':'بني','hazel':'بندقي','green':'أخضر','blue':'أزرق',
    'black':'أسود','blonde':'أشقر','red':'أحمر',
    'A+':'A+','A-':'A-','B+':'B+','B-':'B-',
    'AB+':'AB+','AB-':'AB-','O+':'O+','O-':'O-',
};

function tr(val) { return translations[val] || val || '—'; }

function showStep(n) {
    document.querySelectorAll('.wizard-panel').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.step-item').forEach((s, i) => {
        s.classList.remove('active','done');
        if (i + 1 < n)  s.classList.add('done');
        if (i + 1 === n) s.classList.add('active');
    });
    document.getElementById('step' + n).classList.add('active');
    currentStep = n;
    document.getElementById('progressBar').style.width = (n / totalSteps * 100) + '%';
    if (n === 4) updateReview();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function goToStep(n)       { if (n < currentStep) showStep(n); }
function nextStep(fromStep){ if (!validateStep(fromStep)) return; if (fromStep < totalSteps) showStep(fromStep + 1); }
function prevStep(fromStep){ if (fromStep > 1) showStep(fromStep - 1); }

function validateStep(step) {
    if (step === 1) {
        if (!document.getElementById('father_blood_type').value) {
            alert('يرجى اختيار فصيلة دم الأب.');
            return false;
        }
    }
    if (step === 2) {
        if (!document.getElementById('mother_blood_type').value) {
            alert('يرجى اختيار فصيلة دم الأم.');
            return false;
        }
        const fTha = document.getElementById('father_thalassemia').value;
        const mTha = document.getElementById('mother_thalassemia').value;
        const fSic = document.getElementById('father_sickle_cell').value;
        const mSic = document.getElementById('mother_sickle_cell').value;
        const warns = [];
        if ((fTha==='carrier'||fTha==='affected') && (mTha==='carrier'||mTha==='affected'))
            warns.push('كلا الوالدَين لديهما علاقة بالثلاسيميا — خطر جيني مرتفع.');
        if ((fSic==='carrier'||fSic==='affected') && (mSic==='carrier'||mSic==='affected'))
            warns.push('كلا الوالدَين لديهما علاقة بفقر الدم المنجلي — خطر جيني مرتفع.');
        if (warns.length && !confirm('⚠️ تحذير:\n' + warns.join('\n') + '\n\nهل تريد المتابعة؟'))
            return false;
    }
    return true;
}

function checkRhWarning() {
    const fbt = document.getElementById('father_blood_type').value;
    const mbt = document.getElementById('mother_blood_type').value;
    const notice = document.getElementById('rhNotice');
    notice.style.display = (mbt.endsWith('-') && fbt.endsWith('+')) ? 'block' : 'none';
}


function updateReview() {
    const val = id => document.getElementById(id)?.value ?? '';
    const chk = id => document.getElementById(id)?.checked;
    document.getElementById('rv_fbt').textContent   = tr(val('father_blood_type'))     || '—';
    document.getElementById('rv_feye').textContent  = tr(val('father_eye_color'))       || '—';
    document.getElementById('rv_fhair').textContent = tr(val('father_hair_color'))      || '—';
    document.getElementById('rv_ftha').textContent  = tr(val('father_thalassemia'))     || '—';
    document.getElementById('rv_fsic').textContent  = tr(val('father_sickle_cell'))     || '—';
    document.getElementById('rv_fcb').textContent   = tr(val('father_color_blindness')) || '—';
    document.getElementById('rv_fhemo').textContent = tr(val('father_hemophilia'))      || '—';
    document.getElementById('rv_mbt').textContent   = tr(val('mother_blood_type'))      || '—';
    document.getElementById('rv_meye').textContent  = tr(val('mother_eye_color'))       || '—';
    document.getElementById('rv_mhair').textContent = tr(val('mother_hair_color'))      || '—';
    document.getElementById('rv_mtha').textContent  = tr(val('mother_thalassemia'))     || '—';
    document.getElementById('rv_msic').textContent  = tr(val('mother_sickle_cell'))     || '—';
    document.getElementById('rv_mcb').textContent   = tr(val('mother_color_blindness')) || '—';
    document.getElementById('rv_mhemo').textContent = tr(val('mother_hemophilia'))      || '—';
    const regionEl   = document.getElementById('region');
    const regionText = regionEl.options[regionEl.selectedIndex]?.text || '—';
    document.getElementById('rv_region').textContent    = regionText !== '-- اختر المنطقة --' ? regionText : 'لم يُحدد';
    document.getElementById('rv_relatives').textContent = chk('is_relatives') ? 'نعم — الزوجان أقارب' : 'لا';
    document.getElementById('rv_lifestyle').textContent = val('lifestyle').trim() || 'لم يُذكر';
}

function confirmSubmit() {
    if (!document.getElementById('father_blood_type').value || !document.getElementById('mother_blood_type').value) {
        alert('يرجى العودة واختيار فصائل الدم.');
        showStep(1);
        return false;
    }
    setTimeout(() => {
        const btn = document.getElementById('submitBtn');
        btn.textContent = 'جاري التحليل...';
        btn.disabled = true;
    }, 50);
    return true;
}

showStep(1);
</script>
</body>
</html>
