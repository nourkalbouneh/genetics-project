-- =======================================================
CREATE DATABASE IF NOT EXISTS GeneticPrediction
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE GeneticPrediction;

CREATE TABLE Users (
    id                      INT AUTO_INCREMENT PRIMARY KEY,
    -- بيانات الأب
    father_blood_type       VARCHAR(5)  NOT NULL,
    father_eye_color        VARCHAR(20),
    father_hair_color       VARCHAR(20),
    father_thalassemia      ENUM('normal','carrier','affected') DEFAULT 'normal',
    father_sickle_cell      ENUM('normal','carrier','affected') DEFAULT 'normal',
    father_color_blindness  ENUM('normal','affected')           DEFAULT 'normal',
    father_hemophilia       ENUM('normal','affected')           DEFAULT 'normal',
    -- بيانات الأم
    mother_blood_type       VARCHAR(5)  NOT NULL,
    mother_eye_color        VARCHAR(20),
    mother_hair_color       VARCHAR(20),
    mother_thalassemia      ENUM('normal','carrier','affected') DEFAULT 'normal',
    mother_sickle_cell      ENUM('normal','carrier','affected') DEFAULT 'normal',
    mother_color_blindness  ENUM('normal','carrier','affected') DEFAULT 'normal',
    mother_hemophilia       ENUM('normal','carrier','affected') DEFAULT 'normal',
    -- بيانات إضافية
    is_relatives            TINYINT(1)  DEFAULT 0,
    region                  VARCHAR(100),
    lifestyle               TEXT,
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =======================================================
-- جدول نتائج التحليل (AnalysisResults)
-- =======================================================
CREATE TABLE AnalysisResults (
    id                      INT AUTO_INCREMENT PRIMARY KEY,
    user_id                 INT NOT NULL,
    -- ملخص عام
    genetic_risk            VARCHAR(80),
    lifestyle_score         VARCHAR(50),
    compatibility           VARCHAR(120),
    -- مخاطر الأمراض الجسيمية المتنحية
    thalassemia_risk        VARCHAR(120),
    sickle_cell_risk        VARCHAR(120),
    -- مخاطر الأمراض المرتبطة بالكروموسوم X
    color_blindness_risk    VARCHAR(150),
    hemophilia_risk         VARCHAR(150),
    -- عامل Rh
    rh_incompatibility      TEXT,
    rh_children             VARCHAR(80),
    -- فصائل الدم ولون العيون
    predicted_blood_types   TEXT,
    predicted_eye_color     VARCHAR(50),
    eye_probabilities       TEXT,
    -- قرابة الزوجين
    consanguinity_warning   TEXT,
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES Users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =======================================================
-- جدول ملاحظات الأطباء (DoctorNotes)
-- =======================================================
CREATE TABLE IF NOT EXISTS DoctorNotes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    analysis_id INT NOT NULL,
    doctor_id   INT NOT NULL,
    note        TEXT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (analysis_id) REFERENCES AnalysisResults(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id)   REFERENCES Accounts(id)        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =======================================================
-- جدول المحادثات (Conversations)
-- =======================================================
CREATE TABLE IF NOT EXISTS Conversations (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =======================================================
-- جدول الرسائل (Messages)
-- =======================================================
CREATE TABLE IF NOT EXISTS Messages (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    sender_id       INT NOT NULL,
    message         TEXT NOT NULL,
    is_read         TINYINT(1) DEFAULT 0,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES Conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id)       REFERENCES Accounts(id)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =======================================================
-- جدول المواعيد (Appointments)
-- =======================================================
CREATE TABLE IF NOT EXISTS Appointments (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- =======================================================
-- جدول تقييمات الأطباء (DoctorRatings)
-- =======================================================
CREATE TABLE IF NOT EXISTS DoctorRatings (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id      INT NOT NULL,
    patient_id     INT NOT NULL,
    appointment_id INT NULL,
    rating         TINYINT NOT NULL,
    comment        TEXT,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rating (doctor_id, patient_id, appointment_id),
    FOREIGN KEY (doctor_id)      REFERENCES Accounts(id) ON DELETE CASCADE,
    FOREIGN KEY (patient_id)     REFERENCES Accounts(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES Appointments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
