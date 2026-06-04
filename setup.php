<?php
/**
 * صفحة إعداد قاعدة البيانات — افتحها مرة واحدة فقط
 * http://localhost/وراثه/setup.php
 * النسخة المحدّثة تشمل: عمى الألوان، الهيموفيليا، عامل Rh، قرابة الزوجين
 */
$host = 'localhost';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $steps = [];

    // 1. إنشاء قاعدة البيانات
    $pdo->exec("CREATE DATABASE IF NOT EXISTS GeneticPrediction
                CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE GeneticPrediction");
    $steps[] = ['✅', 'تم إنشاء قاعدة البيانات GeneticPrediction'];

    // 2. حذف الجداول القديمة
    $pdo->exec("DROP TABLE IF EXISTS Messages");
    $pdo->exec("DROP TABLE IF EXISTS Conversations");
    $pdo->exec("DROP TABLE IF EXISTS Appointments");
    $pdo->exec("DROP TABLE IF EXISTS DoctorNotes");
    $pdo->exec("DROP TABLE IF EXISTS AnalysisResults");
    $pdo->exec("DROP TABLE IF EXISTS Users");
    $pdo->exec("DROP TABLE IF EXISTS Accounts");
    $steps[] = ['✅', 'تم حذف الجداول القديمة'];

    // 2b. جدول Accounts (تسجيل المستخدمين)
    $pdo->exec("CREATE TABLE Accounts (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        name       VARCHAR(100) NOT NULL,
        email      VARCHAR(150) NOT NULL UNIQUE,
        password   VARCHAR(255) NOT NULL,
        phone      VARCHAR(20)  NULL,
        role       ENUM('user','doctor','admin') DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $steps[] = ['✅', 'تم إنشاء جدول Accounts (تسجيل الدخول والصلاحيات)'];

    // 3. جدول Users (يشمل الحقول الجديدة)
    $pdo->exec("CREATE TABLE Users (
        id                      INT AUTO_INCREMENT PRIMARY KEY,
        account_id              INT NULL,
        father_blood_type       VARCHAR(5)  NOT NULL,
        father_eye_color        VARCHAR(20),
        father_hair_color       VARCHAR(20),
        father_thalassemia      ENUM('normal','carrier','affected') DEFAULT 'normal',
        father_sickle_cell      ENUM('normal','carrier','affected') DEFAULT 'normal',
        father_color_blindness  ENUM('normal','affected')           DEFAULT 'normal',
        father_hemophilia       ENUM('normal','affected')           DEFAULT 'normal',
        mother_blood_type       VARCHAR(5)  NOT NULL,
        mother_eye_color        VARCHAR(20),
        mother_hair_color       VARCHAR(20),
        mother_thalassemia      ENUM('normal','carrier','affected') DEFAULT 'normal',
        mother_sickle_cell      ENUM('normal','carrier','affected') DEFAULT 'normal',
        mother_color_blindness  ENUM('normal','carrier','affected') DEFAULT 'normal',
        mother_hemophilia       ENUM('normal','carrier','affected') DEFAULT 'normal',
        is_relatives            TINYINT(1)  DEFAULT 0,
        region                  VARCHAR(100),
        lifestyle               TEXT,
        created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (account_id) REFERENCES Accounts(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $steps[] = ['✅', 'تم إنشاء جدول Users (مع حقول عمى الألوان، الهيموفيليا، قرابة الزوجين، account_id)'];

    // 4. جدول AnalysisResults (يشمل الأعمدة الجديدة)
    $pdo->exec("CREATE TABLE AnalysisResults (
        id                      INT AUTO_INCREMENT PRIMARY KEY,
        user_id                 INT NOT NULL,
        genetic_risk            VARCHAR(80),
        lifestyle_score         VARCHAR(50),
        compatibility           VARCHAR(120),
        thalassemia_risk        VARCHAR(120),
        sickle_cell_risk        VARCHAR(120),
        color_blindness_risk    VARCHAR(150),
        hemophilia_risk         VARCHAR(150),
        rh_incompatibility      TEXT,
        rh_children             VARCHAR(80),
        predicted_blood_types   TEXT,
        predicted_eye_color     VARCHAR(50),
        eye_probabilities       TEXT,
        predicted_hair_color    VARCHAR(50),
        hair_probabilities      TEXT,
        father_eye_color        VARCHAR(20),
        mother_eye_color        VARCHAR(20),
        father_hair_color       VARCHAR(20),
        mother_hair_color       VARCHAR(20),
        consanguinity_warning   TEXT,
        created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES Users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $steps[] = ['✅', 'تم إنشاء جدول AnalysisResults (مع أعمدة Rh، عمى الألوان، الهيموفيليا، الأقارب، الشعر، العيون)'];

    // 5. جدول ملاحظات الطبيب
    $pdo->exec("CREATE TABLE DoctorNotes (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        analysis_id INT NOT NULL,
        doctor_id   INT NOT NULL,
        note        TEXT NOT NULL,
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (analysis_id) REFERENCES AnalysisResults(id) ON DELETE CASCADE,
        FOREIGN KEY (doctor_id)   REFERENCES Accounts(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $steps[] = ['✅', 'تم إنشاء جدول DoctorNotes (ملاحظات الطبيب على النتائج)'];

    // 6. جدول المحادثات
    $pdo->exec("CREATE TABLE IF NOT EXISTS Conversations (
        id          INT AUTO_INCREMENT PRIMARY KEY,
        patient_id  INT NOT NULL,
        doctor_id   INT NOT NULL,
        analysis_id INT NULL,
        subject     VARCHAR(255) NOT NULL,
        status      ENUM('active','closed') DEFAULT 'active',
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (patient_id)  REFERENCES Accounts(id) ON DELETE CASCADE,
        FOREIGN KEY (doctor_id)   REFERENCES Accounts(id) ON DELETE CASCADE,
        FOREIGN KEY (analysis_id) REFERENCES AnalysisResults(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $steps[] = ['✅', 'تم إنشاء جدول Conversations (المحادثات بين الطبيب والمريض)'];

    // 7. جدول الرسائل (يدعم مرفقات صور وملفات)
    $pdo->exec("CREATE TABLE IF NOT EXISTS Messages (
        id              INT AUTO_INCREMENT PRIMARY KEY,
        conversation_id INT NOT NULL,
        sender_id       INT NOT NULL,
        message         TEXT NOT NULL,
        attachment_url  VARCHAR(500) NULL,
        attachment_type VARCHAR(20)  NULL,
        attachment_name VARCHAR(255) NULL,
        is_read         TINYINT(1) DEFAULT 0,
        created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (conversation_id) REFERENCES Conversations(id) ON DELETE CASCADE,
        FOREIGN KEY (sender_id)       REFERENCES Accounts(id)      ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $steps[] = ['✅', 'تم إنشاء جدول Messages (رسائل المحادثات)'];

    // 8. جدول المواعيد
    $pdo->exec("CREATE TABLE IF NOT EXISTS Appointments (
        id           INT AUTO_INCREMENT PRIMARY KEY,
        patient_id   INT NOT NULL,
        doctor_id    INT NOT NULL,
        analysis_id  INT NULL,
        appointment_date DATE NOT NULL,
        appointment_time TIME NOT NULL,
        reason       TEXT,
        status       ENUM('pending','confirmed','cancelled','completed') DEFAULT 'pending',
        notes        TEXT,
        created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (patient_id)  REFERENCES Accounts(id) ON DELETE CASCADE,
        FOREIGN KEY (doctor_id)   REFERENCES Accounts(id) ON DELETE CASCADE,
        FOREIGN KEY (analysis_id) REFERENCES AnalysisResults(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $steps[] = ['✅', 'تم إنشاء جدول Appointments (مواعيد الاستشارات)'];

    $success = true;

} catch (PDOException $e) {
    $steps[] = ['❌', 'خطأ: ' . $e->getMessage()];
    $success = false;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعداد قاعدة البيانات</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        main { max-width: 650px; margin: 2rem auto; padding: 0 1.5rem; }
        header { text-align: center; padding: 2rem 1rem .5rem; }
        .info-box ul { margin: .5rem 0 0; padding-right: 1.2rem; }
        .info-box li { margin-bottom: .3rem; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">🧬 منصة التنبؤ الجيني</div>
</nav>
<header><h1>إعداد قاعدة البيانات</h1></header>
<main>
    <div class="info-box">
        <strong>ℹ️ النسخة المحدّثة تشمل الجداول التالية:</strong>
        <ul>
            <li>جدول Accounts: حسابات المستخدمين (تسجيل دخول، صلاحيات)</li>
            <li>جدول Users: بيانات الأب والأم + عمى الألوان + الهيموفيليا + قرابة الزوجين + account_id</li>
            <li>جدول AnalysisResults: نتائج التحليل + Rh + عمى الألوان + الهيموفيليا + احتمالات لون العيون</li>
        </ul>
    </div>

    <h2>خطوات الإعداد</h2>

    <?php foreach ($steps as [$icon, $msg]): ?>
        <div class="step">
            <span class="icon"><?= $icon ?></span>
            <span><?= htmlspecialchars($msg) ?></span>
        </div>
    <?php endforeach; ?>

    <?php if ($success): ?>
        <div class="success-banner">
            <strong>🎉 تم إعداد قاعدة البيانات بنجاح!</strong><br>
            يمكنك الآن استخدام المنصة بكامل مزاياها.
        </div>
        <a href="index.php" class="btn-go">ابدأ التحليل ←</a>
    <?php else: ?>
        <div class="error-banner">
            <strong>❌ حدث خطأ في الإعداد</strong><br>
            تأكد من تشغيل MySQL في XAMPP وصحة بيانات الاتصال في هذا الملف.
        </div>
    <?php endif; ?>
</main>
</body>
</html>
