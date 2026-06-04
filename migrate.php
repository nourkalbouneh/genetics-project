<?php
/**
 * ترقية الجداول بدون حذف البيانات — يضيف الأعمدة الناقصة فقط
 * http://localhost/وراثه/migrate.php
 */
$host = 'localhost';
$user = 'root';
$pass = '';

$steps = [];
$success = true;

try {
    // اتصال بدون تحديد قاعدة بيانات أولاً لضمان وجودها
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS GeneticPrediction CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE GeneticPrediction");

    // ─── دالة مساعدة: تحقق من وجود الجدول ────────────────────────────────────
    function tableExists(PDO $pdo, string $table): bool {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        return $stmt->rowCount() > 0;
    }

    // ─── دالة مساعدة: أضف العمود إن لم يكن موجوداً ───────────────────────────
    function addColumnIfMissing(PDO $pdo, string $table, string $column, string $definition, array &$steps): void {
        $stmt = $pdo->query("SHOW COLUMNS FROM `$table` LIKE '$column'");
        if ($stmt->rowCount() === 0) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
            $steps[] = ['✅', "تمت إضافة العمود «{$column}» إلى جدول {$table}"];
        } else {
            $steps[] = ['ℹ️', "العمود «{$column}» موجود مسبقاً في جدول {$table}"];
        }
    }

    // ─── إنشاء الجداول المفقودة كاملةً ───────────────────────────────────────

    if (!tableExists($pdo, 'Accounts')) {
        $pdo->exec("CREATE TABLE Accounts (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            name       VARCHAR(100) NOT NULL,
            email      VARCHAR(150) NOT NULL UNIQUE,
            password   VARCHAR(255) NOT NULL,
            phone      VARCHAR(20)  NULL,
            role       ENUM('user','doctor','admin') DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $steps[] = ['✅', 'تم إنشاء جدول Accounts'];
    } else {
        $steps[] = ['ℹ️', 'جدول Accounts موجود مسبقاً'];
    }

    if (!tableExists($pdo, 'Users')) {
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
        $steps[] = ['✅', 'تم إنشاء جدول Users'];
    } else {
        $steps[] = ['ℹ️', 'جدول Users موجود مسبقاً'];
    }

    if (!tableExists($pdo, 'AnalysisResults')) {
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
        $steps[] = ['✅', 'تم إنشاء جدول AnalysisResults'];
    } else {
        $steps[] = ['ℹ️', 'جدول AnalysisResults موجود مسبقاً'];
    }

    if (!tableExists($pdo, 'DoctorNotes')) {
        $pdo->exec("CREATE TABLE DoctorNotes (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            analysis_id INT NOT NULL,
            doctor_id   INT NOT NULL,
            note        TEXT NOT NULL,
            created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (analysis_id) REFERENCES AnalysisResults(id) ON DELETE CASCADE,
            FOREIGN KEY (doctor_id)   REFERENCES Accounts(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $steps[] = ['✅', 'تم إنشاء جدول DoctorNotes'];
    } else {
        $steps[] = ['ℹ️', 'جدول DoctorNotes موجود مسبقاً'];
    }

    if (!tableExists($pdo, 'Conversations')) {
        $pdo->exec("CREATE TABLE Conversations (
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
        $steps[] = ['✅', 'تم إنشاء جدول Conversations'];
    } else {
        $steps[] = ['ℹ️', 'جدول Conversations موجود مسبقاً'];
    }

    if (!tableExists($pdo, 'Messages')) {
        $pdo->exec("CREATE TABLE Messages (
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
        $steps[] = ['✅', 'تم إنشاء جدول Messages'];
    } else {
        $steps[] = ['ℹ️', 'جدول Messages موجود مسبقاً'];
    }

    if (!tableExists($pdo, 'Appointments')) {
        $pdo->exec("CREATE TABLE Appointments (
            id               INT AUTO_INCREMENT PRIMARY KEY,
            patient_id       INT NOT NULL,
            doctor_id        INT NOT NULL,
            analysis_id      INT NULL,
            appointment_date DATE NOT NULL,
            appointment_time TIME NOT NULL,
            reason           TEXT,
            status           ENUM('pending','confirmed','cancelled','completed') DEFAULT 'pending',
            notes            TEXT,
            created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (patient_id)  REFERENCES Accounts(id) ON DELETE CASCADE,
            FOREIGN KEY (doctor_id)   REFERENCES Accounts(id) ON DELETE CASCADE,
            FOREIGN KEY (analysis_id) REFERENCES AnalysisResults(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $steps[] = ['✅', 'تم إنشاء جدول Appointments'];
    } else {
        $steps[] = ['ℹ️', 'جدول Appointments موجود مسبقاً'];
    }

    // ─── ترقية الأعمدة في الجداول الموجودة ────────────────────────────────────

    // Accounts
    addColumnIfMissing($pdo, 'Accounts', 'phone', "VARCHAR(20) NULL AFTER password", $steps);

    // AnalysisResults
    addColumnIfMissing($pdo, 'AnalysisResults', 'predicted_hair_color',  "VARCHAR(50) NULL",   $steps);
    addColumnIfMissing($pdo, 'AnalysisResults', 'hair_probabilities',    "TEXT NULL",           $steps);
    addColumnIfMissing($pdo, 'AnalysisResults', 'eye_probabilities',     "TEXT NULL",           $steps);
    addColumnIfMissing($pdo, 'AnalysisResults', 'father_eye_color',      "VARCHAR(20) NULL",    $steps);
    addColumnIfMissing($pdo, 'AnalysisResults', 'mother_eye_color',      "VARCHAR(20) NULL",    $steps);
    addColumnIfMissing($pdo, 'AnalysisResults', 'father_hair_color',     "VARCHAR(20) NULL",    $steps);
    addColumnIfMissing($pdo, 'AnalysisResults', 'mother_hair_color',     "VARCHAR(20) NULL",    $steps);
    addColumnIfMissing($pdo, 'AnalysisResults', 'color_blindness_risk',  "VARCHAR(150) NULL",   $steps);
    addColumnIfMissing($pdo, 'AnalysisResults', 'hemophilia_risk',       "VARCHAR(150) NULL",   $steps);
    addColumnIfMissing($pdo, 'AnalysisResults', 'rh_incompatibility',    "TEXT NULL",           $steps);
    addColumnIfMissing($pdo, 'AnalysisResults', 'rh_children',           "VARCHAR(80) NULL",    $steps);
    addColumnIfMissing($pdo, 'AnalysisResults', 'consanguinity_warning', "TEXT NULL",           $steps);

    // Users
    addColumnIfMissing($pdo, 'Users', 'father_eye_color',       "VARCHAR(20) NULL",                                     $steps);
    addColumnIfMissing($pdo, 'Users', 'father_hair_color',      "VARCHAR(20) NULL",                                     $steps);
    addColumnIfMissing($pdo, 'Users', 'mother_eye_color',       "VARCHAR(20) NULL",                                     $steps);
    addColumnIfMissing($pdo, 'Users', 'mother_hair_color',      "VARCHAR(20) NULL",                                     $steps);
    addColumnIfMissing($pdo, 'Users', 'father_color_blindness', "ENUM('normal','affected') DEFAULT 'normal'",           $steps);
    addColumnIfMissing($pdo, 'Users', 'father_hemophilia',      "ENUM('normal','affected') DEFAULT 'normal'",           $steps);
    addColumnIfMissing($pdo, 'Users', 'mother_color_blindness', "ENUM('normal','carrier','affected') DEFAULT 'normal'", $steps);
    addColumnIfMissing($pdo, 'Users', 'mother_hemophilia',      "ENUM('normal','carrier','affected') DEFAULT 'normal'", $steps);
    addColumnIfMissing($pdo, 'Users', 'is_relatives',           "TINYINT(1) DEFAULT 0",                                 $steps);
    addColumnIfMissing($pdo, 'Users', 'account_id',             "INT NULL",                                             $steps);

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
    <title>ترقية قاعدة البيانات</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        main { max-width: 650px; margin: 2rem auto; padding: 0 1.5rem; }
        header { text-align: center; padding: 2rem 1rem .5rem; }
        .step { display:flex; align-items:flex-start; gap:.6rem; padding:.5rem .8rem;
                border-radius:6px; margin-bottom:.4rem; background:#f8f9fa; }
        .step .icon { font-size:1.1rem; min-width:1.4rem; }
        .success-banner { background:#d4edda; border:1px solid #c3e6cb; color:#155724;
                          padding:1rem 1.2rem; border-radius:8px; margin:1.2rem 0; }
        .error-banner   { background:#f8d7da; border:1px solid #f5c6cb; color:#721c24;
                          padding:1rem 1.2rem; border-radius:8px; margin:1.2rem 0; }
        .btn-go { display:inline-block; margin-top:.8rem; background:#1a73e8; color:#fff;
                  padding:.6rem 1.4rem; border-radius:8px; text-decoration:none; }
        .btn-setup { display:inline-block; margin-top:.8rem; margin-right:.5rem;
                     background:#6c757d; color:#fff; padding:.6rem 1.4rem;
                     border-radius:8px; text-decoration:none; }
    </style>
</head>
<body>
<nav class="navbar">
    <div class="nav-brand">🧬 منصة التنبؤ الجيني</div>
</nav>
<header><h1>ترقية قاعدة البيانات</h1>
<p style="color:#555">يضيف الأعمدة الناقصة فقط — البيانات الموجودة لا تُحذف</p>
</header>
<main>
    <h2>نتائج الترقية</h2>

    <?php foreach ($steps as [$icon, $msg]): ?>
        <div class="step">
            <span class="icon"><?= $icon ?></span>
            <span><?= htmlspecialchars($msg) ?></span>
        </div>
    <?php endforeach; ?>

    <?php if ($success): ?>
        <div class="success-banner">
            <strong>🎉 اكتملت الترقية بنجاح!</strong><br>
            جميع الأعمدة المطلوبة موجودة الآن في قاعدة البيانات.
        </div>
        <a href="index.php" class="btn-go">ابدأ التحليل ←</a>
        <a href="setup.php" class="btn-setup">إعادة البناء الكامل (يحذف البيانات)</a>
    <?php else: ?>
        <div class="error-banner">
            <strong>❌ حدث خطأ</strong><br>
            تأكد من تشغيل MySQL وأن قاعدة البيانات GeneticPrediction موجودة،
            أو شغّل <a href="setup.php">setup.php</a> لإنشائها من الصفر.
        </div>
    <?php endif; ?>
</main>
</body>
</html>
