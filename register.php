<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';

Auth::start();
if (Auth::check()) { header('Location: index.php'); exit; }

$error = $success = '';
$selectedRole = $_POST['role'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name   = trim($_POST['name']     ?? '');
    $email  = trim($_POST['email']    ?? '');
    $phone  = trim($_POST['phone']    ?? '');
    $pass   = $_POST['password']      ?? '';
    $pass2  = $_POST['password2']     ?? '';
    $role   = $_POST['role']          ?? '';

    if (!in_array($role, ['user','doctor'])) {
        $error = 'يرجى اختيار نوع الحساب.';
    } elseif (!$name || !$email || !$pass) {
        $error = 'جميع الحقول مطلوبة.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'صيغة البريد الإلكتروني غير صحيحة.';
    } elseif ($phone && !preg_match('/^\+?[0-9\s\-]{7,20}$/', $phone)) {
        $error = 'صيغة رقم الهاتف غير صحيحة.';
    } elseif (strlen($pass) < 6) {
        $error = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل.';
    } elseif ($pass !== $pass2) {
        $error = 'كلمتا المرور غير متطابقتين.';
    }

    if (!$error) {
        $db = (new Database())->connect();
        if (!$db) {
            $error = 'فشل الاتصال بقاعدة البيانات. تأكد من تشغيل MySQL.';
        } elseif (Auth::register($db, $name, $email, $pass, $role, $phone)) {
            $success = 'تم إنشاء الحساب بنجاح! يمكنك الآن تسجيل الدخول.';
        } else {
            $error = 'البريد الإلكتروني مستخدم بالفعل. جرّب بريداً آخر.';
        }
    }
}

// Step: role selection vs. form
$step = $selectedRole && in_array($selectedRole, ['user','doctor']) && !$success ? 'form' : 'pick';
if ($error && $selectedRole) $step = 'form';
if (!$error && !$_SERVER['REQUEST_METHOD'] === 'POST') $step = 'pick';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-body">

<div class="auth-page">

    <!-- ============ LEFT: DARK SCENE ============ -->
    <aside class="auth-scene">
        <div class="auth-scene-hero">
            <div class="auth-scene-visual">
                <svg class="auth-dna" viewBox="0 0 120 340" xmlns="http://www.w3.org/2000/svg" fill="none">
                    <defs>
                        <linearGradient id="dnaGold2" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#c9ae7a"/>
                            <stop offset="1" stop-color="#8a6a3a"/>
                        </linearGradient>
                    </defs>
                    <path d="M 30 0 C 80 40 20 80 60 120 C 100 160 40 200 60 240 C 80 280 30 320 30 340"
                          stroke="url(#dnaGold2)" stroke-width="3.5" fill="none" stroke-linecap="round" opacity=".9"/>
                    <path d="M 90 0 C 40 40 100 80 60 120 C 20 160 80 200 60 240 C 40 280 90 320 90 340"
                          stroke="url(#dnaGold2)" stroke-width="3.5" fill="none" stroke-linecap="round" opacity=".7"/>
                    <g stroke="rgba(201,174,122,.55)" stroke-width="2">
                        <line x1="35" y1="22"  x2="86" y2="22"/>
                        <line x1="40" y1="55"  x2="82" y2="55"/>
                        <line x1="45" y1="90"  x2="78" y2="90"/>
                        <line x1="42" y1="125" x2="80" y2="125"/>
                        <line x1="38" y1="160" x2="84" y2="160"/>
                        <line x1="45" y1="195" x2="78" y2="195"/>
                        <line x1="42" y1="230" x2="80" y2="230"/>
                        <line x1="38" y1="265" x2="84" y2="265"/>
                        <line x1="42" y1="300" x2="80" y2="300"/>
                    </g>
                    <g fill="#c9ae7a">
                        <circle cx="35" cy="22"  r="3.5"/><circle cx="86" cy="22"  r="3.5"/>
                        <circle cx="45" cy="90"  r="3.5"/><circle cx="78" cy="90"  r="3.5"/>
                        <circle cx="38" cy="160" r="3.5"/><circle cx="84" cy="160" r="3.5"/>
                        <circle cx="42" cy="230" r="3.5"/><circle cx="80" cy="230" r="3.5"/>
                        <circle cx="42" cy="300" r="3.5"/><circle cx="80" cy="300" r="3.5"/>
                    </g>
                </svg>

                <svg class="auth-family" viewBox="0 0 340 280" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="bodyBeige2" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0" stop-color="#e3d2a8"/>
                            <stop offset="1" stop-color="#9a7d4f"/>
                        </linearGradient>
                    </defs>
                    <g fill="url(#bodyBeige2)">
                        <circle cx="260" cy="55" r="24"/>
                        <path d="M 232 82 Q 260 78 288 82 L 296 245 Q 260 252 224 245 Z"/>
                        <path d="M 224 120 L 208 200 L 222 200 L 234 135 Z"/>
                        <path d="M 296 120 L 312 200 L 298 200 L 286 135 Z"/>
                    </g>
                    <g fill="url(#bodyBeige2)" opacity=".95">
                        <circle cx="78" cy="65" r="22"/>
                        <path d="M 58 92 Q 78 88 98 92 L 106 155 Q 108 195 100 240 L 56 240 Q 48 195 50 155 Z"/>
                        <path d="M 50 130 L 34 200 L 46 200 L 58 145 Z"/>
                        <path d="M 106 130 L 122 200 L 110 200 L 98 145 Z"/>
                    </g>
                    <g fill="url(#bodyBeige2)" opacity=".95">
                        <circle cx="165" cy="115" r="18"/>
                        <path d="M 147 135 Q 165 132 183 135 L 188 245 Q 166 250 143 245 Z"/>
                        <path d="M 143 155 L 130 215 L 140 215 L 149 167 Z"/>
                        <path d="M 188 155 L 201 215 L 192 215 L 182 167 Z"/>
                    </g>
                    <g fill="url(#bodyBeige2)" opacity=".9">
                        <circle cx="215" cy="135" r="16"/>
                        <path d="M 200 152 Q 215 150 231 152 L 235 248 Q 216 252 196 248 Z"/>
                        <path d="M 196 170 L 186 220 L 194 220 L 202 180 Z"/>
                        <path d="M 235 170 L 245 220 L 237 220 L 229 180 Z"/>
                    </g>
                    <ellipse cx="170" cy="265" rx="180" ry="8" fill="#c9ae7a" opacity=".2"/>
                </svg>
            </div>

            <h1 class="auth-scene-title">منصة التنبؤ الجيني</h1>
            <p class="auth-scene-desc">
                نستخدم علم الجينوم والذكاء الاصطناعي للتنبؤ بالمخاطر الوراثية وتقديم رؤى دقيقة لمستقبل صحي أفضل لعائلتك.
            </p>
        </div>

        <div class="auth-features">
            <div class="auth-feature">
                <div class="auth-feature-icon">🛡️</div>
                <div class="auth-feature-title">خصوصية وأمان</div>
                <div class="auth-feature-desc">حماية بياناتك بأعلى معايير الأمان</div>
            </div>
            <div class="auth-feature">
                <div class="auth-feature-icon">🔬</div>
                <div class="auth-feature-title">تحليل دقيق</div>
                <div class="auth-feature-desc">تقنيات متقدمة لتحليل البيانات الجينية</div>
            </div>
            <div class="auth-feature">
                <div class="auth-feature-icon">👥</div>
                <div class="auth-feature-title">فريق متخصص</div>
                <div class="auth-feature-desc">أطباء وخبراء جينات لمساعدتك بأفضل التوصيات</div>
            </div>
        </div>
    </aside>

    <!-- ============ RIGHT: FORM ============ -->
    <main class="auth-main">

        <div class="auth-form-wrap">
            <div class="auth-form-card">

                <?php if ($success): ?>
                    <h1 class="auth-form-title">تم إنشاء الحساب 🎉</h1>
                    <div class="auth-alert-ok" style="margin-top:1rem">✅ <?= htmlspecialchars($success) ?></div>
                    <a href="login.php" class="auth-btn-primary" style="margin-top:.8rem;text-decoration:none">
                        <span>←</span> تسجيل الدخول الآن
                    </a>

                <?php elseif ($step === 'pick'): ?>
                    <h1 class="auth-form-title">إنشاء حساب جديد</h1>
                    <p class="auth-form-sub">اختر دورك للانضمام إلى المنصة</p>

                    <?php if ($error): ?>
                        <div class="auth-alert-err">❌ <?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="register.php">
                        <div class="auth-roles">
                            <label class="auth-role" onclick="pickRole(this,'doctor')">
                                <div class="auth-role-avatar">👨‍⚕️</div>
                                <div class="auth-role-name">طبيب / مختص</div>
                                <div class="auth-role-desc">للوصول إلى أدوات التحليل المتقدمة وإدارة مرضاك وتقديم الاستشارات</div>
                                <button type="submit" name="role" value="doctor" class="auth-role-pick">اختر هذا الدور</button>
                            </label>

                            <label class="auth-role" onclick="pickRole(this,'user')">
                                <div class="auth-role-avatar">👤</div>
                                <div class="auth-role-name">مستخدم</div>
                                <div class="auth-role-desc">لإجراء التحليلات الشخصية ومتابعة الصحة الجينية لعائلتك</div>
                                <button type="submit" name="role" value="user" class="auth-role-pick">اختر هذا الدور</button>
                            </label>
                        </div>
                    </form>

                    <div class="auth-footer-link">
                        لديك حساب بالفعل؟ <a href="login.php">تسجيل الدخول</a>
                    </div>

                <?php else: ?>
                    <?php $roleLabel = $selectedRole === 'doctor' ? '👨‍⚕️ طبيب / مختص' : '👤 مستخدم'; ?>
                    <h1 class="auth-form-title">أكمل بياناتك</h1>
                    <p class="auth-form-sub">تم اختيار: <strong><?= $roleLabel ?></strong>
                        &nbsp;<a href="register.php" class="auth-forgot">تغيير</a></p>

                    <?php if ($error): ?>
                        <div class="auth-alert-err">❌ <?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST" action="register.php" autocomplete="off">
                        <input type="hidden" name="role" value="<?= htmlspecialchars($selectedRole) ?>">

                        <div class="auth-field">
                            <span class="auth-field-ico">👤</span>
                            <input type="text" name="name" placeholder="الاسم الكامل" required
                                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                        </div>
                        <div class="auth-field">
                            <span class="auth-field-ico">📧</span>
                            <input type="email" name="email" placeholder="البريد الإلكتروني" required
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                        <div class="auth-field">
                            <span class="auth-field-ico">📱</span>
                            <input type="tel" name="phone" placeholder="رقم الهاتف (اختياري)"
                                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                        </div>
                        <div class="auth-field">
                            <span class="auth-field-ico">🔒</span>
                            <input type="password" id="regPass" name="password" placeholder="كلمة المرور" required>
                            <span class="auth-field-eye" onclick="toggleEye('regPass', this)">👁️</span>
                        </div>
                        <div class="auth-field">
                            <span class="auth-field-ico">🔑</span>
                            <input type="password" id="regPass2" name="password2" placeholder="تأكيد كلمة المرور" required>
                            <span class="auth-field-eye" onclick="toggleEye('regPass2', this)">👁️</span>
                        </div>

                        <button type="submit" class="auth-btn-primary">
                            <span>←</span> إنشاء الحساب
                        </button>
                    </form>

                    <div class="auth-footer-link">
                        لديك حساب بالفعل؟ <a href="login.php">تسجيل الدخول</a>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </main>

</div>

<script>
function pickRole(el, role) {
    document.querySelectorAll('.auth-role').forEach(r => r.classList.remove('selected'));
    el.classList.add('selected');
}
function toggleEye(id, el) {
    const input = document.getElementById(id);
    if (input.type === 'password') { input.type = 'text'; el.textContent = '🙈'; }
    else { input.type = 'password'; el.textContent = '👁️'; }
}
</script>

</body>
</html>
