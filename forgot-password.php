<?php
require_once 'backend/Database.php';
require_once 'backend/Auth.php';

Auth::start();
if (Auth::check()) { header('Location: welcome.php'); exit; }

$db = (new Database())->connect();
$step    = 1;
$error   = '';
$success = '';
$email   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'verify') {
        $email = trim($_POST['email'] ?? '');
        $name  = trim($_POST['name']  ?? '');
        if (!$email || !$name) {
            $error = 'الرجاء إدخال البريد الإلكتروني والاسم.';
        } else {
            $stmt = $db->prepare('SELECT id FROM Accounts WHERE email=? AND name=?');
            $stmt->execute([$email, $name]);
            if ($stmt->fetch()) {
                $step  = 2;
            } else {
                $error = 'البريد الإلكتروني أو الاسم غير صحيح.';
            }
        }
    }

    if ($action === 'reset') {
        $email = trim($_POST['email'] ?? '');
        $name  = trim($_POST['name']  ?? '');
        $pass  = $_POST['new_password']     ?? '';
        $conf  = $_POST['confirm_password'] ?? '';

        // Verify identity again
        $stmt = $db->prepare('SELECT id FROM Accounts WHERE email=? AND name=?');
        $stmt->execute([$email, $name]);
        $row = $stmt->fetch();

        if (!$row) {
            $error = 'البيانات غير صحيحة.';
            $step = 1;
        } elseif (strlen($pass) < 6) {
            $error = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل.';
            $step = 2;
        } elseif ($pass !== $conf) {
            $error = 'كلمتا المرور غير متطابقتين.';
            $step = 2;
        } else {
            $db->prepare('UPDATE Accounts SET password=? WHERE id=?')
               ->execute([password_hash($pass, PASSWORD_DEFAULT), $row['id']]);
            $success = true;
            $step = 3;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعادة تعيين كلمة المرور — منصة التنبؤ الجيني</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .forgot-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #1e1b4b 100%);
            padding: 2rem 1rem;
        }
        .forgot-card {
            background: #fff;
            border-radius: 24px;
            padding: 2.5rem 2.2rem;
            width: 100%;
            max-width: 440px;
            box-shadow: 0 20px 60px rgba(0,0,0,.35);
        }
        .forgot-logo {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: .6rem;
        }
        .forgot-title {
            text-align: center;
            font-size: 1.35rem;
            font-weight: 800;
            color: #1e1b4b;
            margin-bottom: .3rem;
        }
        .forgot-sub {
            text-align: center;
            font-size: .88rem;
            color: #6b7280;
            margin-bottom: 1.8rem;
        }
        .step-dots {
            display: flex;
            justify-content: center;
            gap: .5rem;
            margin-bottom: 1.8rem;
        }
        .step-dot {
            width: 10px; height: 10px;
            border-radius: 50%;
            background: #e5e7eb;
            transition: background .3s;
        }
        .step-dot.done { background: #7c3aed; }

        .f-field {
            position: relative;
            margin-bottom: 1.1rem;
        }
        .f-field label {
            display: block;
            font-size: .85rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: .35rem;
        }
        .f-field input {
            width: 100%;
            border: 1.5px solid #d1d5db;
            border-radius: 12px;
            padding: .7rem 1rem;
            font-family: inherit;
            font-size: .95rem;
            color: #111;
            outline: none;
            transition: border-color .2s;
            box-sizing: border-box;
        }
        .f-field input:focus { border-color: #7c3aed; }

        .f-btn {
            width: 100%;
            padding: .85rem;
            background: #7c3aed;
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            margin-top: .5rem;
            transition: background .2s;
        }
        .f-btn:hover { background: #6d28d9; }

        .f-alert-err { background: #fee2e2; color: #7f1d1d; border-radius: 10px; padding: .7rem 1rem; font-size: .88rem; margin-bottom: 1rem; }

        .back-link { display: block; text-align: center; margin-top: 1.2rem; font-size: .88rem; color: #7c3aed; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }

        .success-box { text-align: center; padding: 1rem 0; }
        .success-icon { font-size: 3rem; margin-bottom: .8rem; }
        .success-title { font-size: 1.2rem; font-weight: 800; color: #065f46; margin-bottom: .5rem; }
        .success-desc  { font-size: .88rem; color: #6b7280; margin-bottom: 1.5rem; }
    </style>
</head>
<body>

<div class="forgot-wrap">
    <div class="forgot-card">
        <div class="forgot-logo">🔐</div>
        <div class="forgot-title">إعادة تعيين كلمة المرور</div>
        <div class="forgot-sub">
            <?php if ($step === 1): ?>تحقق من هويتك أولاً
            <?php elseif ($step === 2): ?>أدخل كلمة المرور الجديدة
            <?php else: ?>تمت إعادة التعيين بنجاح<?php endif; ?>
        </div>

        <!-- مؤشر الخطوات -->
        <div class="step-dots">
            <div class="step-dot <?= $step >= 1 ? 'done' : '' ?>"></div>
            <div class="step-dot <?= $step >= 2 ? 'done' : '' ?>"></div>
            <div class="step-dot <?= $step >= 3 ? 'done' : '' ?>"></div>
        </div>

        <?php if ($error): ?>
            <div class="f-alert-err">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
        <!-- الخطوة 1: التحقق من الهوية -->
        <form method="POST">
            <input type="hidden" name="action" value="verify">
            <div class="f-field">
                <label>البريد الإلكتروني</label>
                <input type="email" name="email" placeholder="example@email.com" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="f-field">
                <label>الاسم الكامل (كما هو مسجل في الحساب)</label>
                <input type="text" name="name" placeholder="أدخل اسمك الكامل" required
                       value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
            </div>
            <button type="submit" class="f-btn">→ التحقق من الهوية</button>
        </form>

        <?php elseif ($step === 2): ?>
        <!-- الخطوة 2: كلمة المرور الجديدة -->
        <form method="POST">
            <input type="hidden" name="action" value="reset">
            <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
            <input type="hidden" name="name"  value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
            <div class="f-field">
                <label>كلمة المرور الجديدة</label>
                <input type="password" name="new_password" id="np" placeholder="6 أحرف على الأقل" minlength="6" required>
            </div>
            <div class="f-field">
                <label>تأكيد كلمة المرور</label>
                <input type="password" name="confirm_password" id="cp" placeholder="أعد كتابة كلمة المرور" required>
            </div>
            <button type="submit" class="f-btn">🔒 تعيين كلمة المرور</button>
        </form>

        <?php else: ?>
        <!-- الخطوة 3: نجاح -->
        <div class="success-box">
            <div class="success-icon">✅</div>
            <div class="success-title">تمت إعادة التعيين بنجاح!</div>
            <div class="success-desc">يمكنك الآن تسجيل الدخول بكلمة المرور الجديدة</div>
            <a href="login.php" class="f-btn" style="display:block;text-decoration:none;text-align:center;">
                ← تسجيل الدخول
            </a>
        </div>
        <?php endif; ?>

        <?php if ($step < 3): ?>
        <a href="login.php" class="back-link">← العودة لتسجيل الدخول</a>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
