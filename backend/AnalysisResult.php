<?php
class AnalysisResult {
    private $conn;
    private $table = 'AnalysisResults';

    public $id;
    public $user_id;
    public $genetic_risk;
    public $lifestyle_score;
    public $compatibility;
    public $thalassemia_risk;
    public $sickle_cell_risk;
    public $color_blindness_risk;
    public $hemophilia_risk;
    public $rh_incompatibility;
    public $rh_children;
    public $predicted_blood_types;
    public $predicted_eye_color;
    public $eye_probabilities;
    public $predicted_hair_color;
    public $hair_probabilities;
    public $father_eye_color;
    public $mother_eye_color;
    public $father_hair_color;
    public $mother_hair_color;
    public $consanguinity_warning;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // --------------------------------------------------
    // تخزين نتيجة جديدة
    // --------------------------------------------------
    public function create() {
        $query = 'INSERT INTO ' . $this->table . '
            (user_id, genetic_risk, lifestyle_score, compatibility,
             thalassemia_risk, sickle_cell_risk,
             color_blindness_risk, hemophilia_risk,
             rh_incompatibility, rh_children,
             predicted_blood_types, predicted_eye_color,
             eye_probabilities, predicted_hair_color,
             hair_probabilities, father_eye_color,
             mother_eye_color, father_hair_color,
             mother_hair_color, consanguinity_warning)
            VALUES
            (:user_id, :genetic_risk, :lifestyle_score, :compatibility,
             :thalassemia_risk, :sickle_cell_risk,
             :color_blindness_risk, :hemophilia_risk,
             :rh_incompatibility, :rh_children,
             :predicted_blood_types, :predicted_eye_color,
             :eye_probabilities, :predicted_hair_color,
             :hair_probabilities, :father_eye_color,
             :mother_eye_color, :father_hair_color,
             :mother_hair_color, :consanguinity_warning)';

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':user_id',               $this->user_id,               PDO::PARAM_INT);
        $stmt->bindParam(':genetic_risk',          $this->genetic_risk);
        $stmt->bindParam(':lifestyle_score',       $this->lifestyle_score);
        $stmt->bindParam(':compatibility',         $this->compatibility);
        $stmt->bindParam(':thalassemia_risk',      $this->thalassemia_risk);
        $stmt->bindParam(':sickle_cell_risk',      $this->sickle_cell_risk);
        $stmt->bindParam(':color_blindness_risk',  $this->color_blindness_risk);
        $stmt->bindParam(':hemophilia_risk',       $this->hemophilia_risk);
        $stmt->bindParam(':rh_incompatibility',    $this->rh_incompatibility);
        $stmt->bindParam(':rh_children',           $this->rh_children);
        $stmt->bindParam(':predicted_blood_types', $this->predicted_blood_types);
        $stmt->bindParam(':predicted_eye_color',   $this->predicted_eye_color);
        $stmt->bindParam(':eye_probabilities',     $this->eye_probabilities);
        $stmt->bindParam(':predicted_hair_color',  $this->predicted_hair_color);
        $stmt->bindParam(':hair_probabilities',    $this->hair_probabilities);
        $stmt->bindParam(':father_eye_color',      $this->father_eye_color);
        $stmt->bindParam(':mother_eye_color',      $this->mother_eye_color);
        $stmt->bindParam(':father_hair_color',     $this->father_hair_color);
        $stmt->bindParam(':mother_hair_color',     $this->mother_hair_color);
        $stmt->bindParam(':consanguinity_warning', $this->consanguinity_warning);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // --------------------------------------------------
    // جلب نتيجة واحدة بالـ ID مع بيانات المستخدم الكاملة
    // --------------------------------------------------
    public function getById($id) {
        $query = 'SELECT ar.*,
                         u.father_blood_type,       u.mother_blood_type,
                         u.father_eye_color,        u.mother_eye_color,
                         u.father_hair_color,       u.mother_hair_color,
                         u.father_thalassemia,      u.mother_thalassemia,
                         u.father_sickle_cell,      u.mother_sickle_cell,
                         u.father_color_blindness,  u.mother_color_blindness,
                         u.father_hemophilia,       u.mother_hemophilia,
                         u.is_relatives,
                         u.region, u.lifestyle
                  FROM ' . $this->table . ' ar
                  LEFT JOIN Users u ON ar.user_id = u.id
                  WHERE ar.id = :id
                  LIMIT 1';
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // --------------------------------------------------
    // جلب جميع النتائج مع بيانات المستخدمين
    // --------------------------------------------------
    public function getAll() {
        $query = 'SELECT ar.*,
                         u.region,
                         u.father_blood_type,      u.mother_blood_type,
                         u.father_thalassemia,     u.mother_thalassemia,
                         u.father_sickle_cell,     u.mother_sickle_cell,
                         u.father_color_blindness, u.mother_color_blindness,
                         u.father_hemophilia,      u.mother_hemophilia,
                         u.is_relatives
                  FROM ' . $this->table . ' ar
                  LEFT JOIN Users u ON ar.user_id = u.id
                  ORDER BY ar.created_at DESC';
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // --------------------------------------------------
    // جلب سجلات حساب معيّن فقط
    // --------------------------------------------------
    public function getAllByAccountId(int $accountId) {
        $query = 'SELECT ar.*,
                         u.region,
                         u.father_blood_type,      u.mother_blood_type,
                         u.father_thalassemia,     u.mother_thalassemia,
                         u.father_sickle_cell,     u.mother_sickle_cell,
                         u.father_color_blindness, u.mother_color_blindness,
                         u.father_hemophilia,      u.mother_hemophilia,
                         u.is_relatives
                  FROM ' . $this->table . ' ar
                  LEFT JOIN Users u ON ar.user_id = u.id
                  WHERE u.account_id = :account_id
                  ORDER BY ar.created_at DESC';
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':account_id', $accountId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // --------------------------------------------------
    // إحصائيات لحساب معيّن
    // --------------------------------------------------
    public function getStatsByAccountId(int $accountId) {
        $stats = [];
        $join  = ' FROM ' . $this->table . ' ar LEFT JOIN Users u ON ar.user_id = u.id WHERE u.account_id = ' . $accountId;

        $s = $this->conn->query('SELECT genetic_risk, COUNT(*) as count' . $join . ' GROUP BY genetic_risk');
        $stats['risk_counts'] = $s->fetchAll(PDO::FETCH_ASSOC);

        $s = $this->conn->query('SELECT thalassemia_risk, COUNT(*) as count' . $join . ' GROUP BY thalassemia_risk');
        $stats['thalassemia_counts'] = $s->fetchAll(PDO::FETCH_ASSOC);

        $s = $this->conn->query('SELECT sickle_cell_risk, COUNT(*) as count' . $join . ' GROUP BY sickle_cell_risk');
        $stats['sickle_cell_counts'] = $s->fetchAll(PDO::FETCH_ASSOC);

        $s = $this->conn->query('SELECT compatibility, COUNT(*) as count' . $join . ' GROUP BY compatibility');
        $stats['compatibility_counts'] = $s->fetchAll(PDO::FETCH_ASSOC);

        $s = $this->conn->query('SELECT COUNT(*) as count' . $join .
            ' AND ar.rh_incompatibility != "لا يوجد خطر — عامل Rh متوافق"
              AND ar.rh_incompatibility IS NOT NULL AND ar.rh_incompatibility != ""');
        $stats['rh_incompatibility_count'] = $s->fetch(PDO::FETCH_ASSOC)['count'];

        $s = $this->conn->query('SELECT COUNT(*) as count FROM Users WHERE account_id = ' . $accountId . ' AND is_relatives = 1');
        $stats['relatives_count'] = $s->fetch(PDO::FETCH_ASSOC)['count'];

        $s = $this->conn->query('SELECT u.region, COUNT(*) as count' . $join .
            ' AND u.region IS NOT NULL AND u.region != "" GROUP BY u.region');
        $stats['region_counts'] = $s->fetchAll(PDO::FETCH_ASSOC);

        $s = $this->conn->query('SELECT COUNT(*) as total' . $join);
        $stats['total'] = $s->fetch(PDO::FETCH_ASSOC)['total'];

        return $stats;
    }

    // --------------------------------------------------
    // إحصائيات للوحة التحكم
    // --------------------------------------------------
    public function getStats() {
        $stats = [];

        // عدد الحالات حسب مستوى الخطر الجيني
        $q = 'SELECT genetic_risk, COUNT(*) as count FROM ' . $this->table . ' GROUP BY genetic_risk';
        $s = $this->conn->prepare($q); $s->execute();
        $stats['risk_counts'] = $s->fetchAll(PDO::FETCH_ASSOC);

        // عدد الحالات حسب خطر الثلاسيميا
        $q = 'SELECT thalassemia_risk, COUNT(*) as count FROM ' . $this->table . ' GROUP BY thalassemia_risk';
        $s = $this->conn->prepare($q); $s->execute();
        $stats['thalassemia_counts'] = $s->fetchAll(PDO::FETCH_ASSOC);

        // عدد الحالات حسب خطر فقر الدم المنجلي
        $q = 'SELECT sickle_cell_risk, COUNT(*) as count FROM ' . $this->table . ' GROUP BY sickle_cell_risk';
        $s = $this->conn->prepare($q); $s->execute();
        $stats['sickle_cell_counts'] = $s->fetchAll(PDO::FETCH_ASSOC);

        // عدد الحالات حسب التوافق الجيني
        $q = 'SELECT compatibility, COUNT(*) as count FROM ' . $this->table . ' GROUP BY compatibility';
        $s = $this->conn->prepare($q); $s->execute();
        $stats['compatibility_counts'] = $s->fetchAll(PDO::FETCH_ASSOC);

        // حالات عدم توافق Rh
        $q = 'SELECT COUNT(*) as count FROM ' . $this->table . '
              WHERE rh_incompatibility != "لا يوجد خطر — عامل Rh متوافق"
              AND rh_incompatibility IS NOT NULL AND rh_incompatibility != ""';
        $s = $this->conn->prepare($q); $s->execute();
        $stats['rh_incompatibility_count'] = $s->fetch(PDO::FETCH_ASSOC)['count'];

        // حالات الأقارب
        $q = 'SELECT COUNT(*) as count FROM Users WHERE is_relatives = 1';
        $s = $this->conn->prepare($q); $s->execute();
        $stats['relatives_count'] = $s->fetch(PDO::FETCH_ASSOC)['count'];

        // عدد الحالات حسب المنطقة الجغرافية
        $q = 'SELECT u.region, COUNT(*) as count
              FROM ' . $this->table . ' ar
              LEFT JOIN Users u ON ar.user_id = u.id
              WHERE u.region IS NOT NULL AND u.region != ""
              GROUP BY u.region';
        $s = $this->conn->prepare($q); $s->execute();
        $stats['region_counts'] = $s->fetchAll(PDO::FETCH_ASSOC);

        // إجمالي السجلات
        $q = 'SELECT COUNT(*) as total FROM ' . $this->table;
        $s = $this->conn->prepare($q); $s->execute();
        $stats['total'] = $s->fetch(PDO::FETCH_ASSOC)['total'];

        return $stats;
    }
}
