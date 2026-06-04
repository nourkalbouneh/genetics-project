<?php
class User {
    private $conn;
    private $table = 'Users';

    public $id;
    public $account_id;
    public $father_blood_type;
    public $father_eye_color;
    public $father_hair_color;
    public $father_thalassemia;
    public $father_sickle_cell;
    public $father_color_blindness;
    public $father_hemophilia;
    public $mother_blood_type;
    public $mother_eye_color;
    public $mother_hair_color;
    public $mother_thalassemia;
    public $mother_sickle_cell;
    public $mother_color_blindness;
    public $mother_hemophilia;
    public $is_relatives;
    public $region;
    public $lifestyle;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = 'INSERT INTO ' . $this->table . '
            (account_id,
             father_blood_type, father_eye_color, father_hair_color,
             father_thalassemia, father_sickle_cell,
             father_color_blindness, father_hemophilia,
             mother_blood_type, mother_eye_color, mother_hair_color,
             mother_thalassemia, mother_sickle_cell,
             mother_color_blindness, mother_hemophilia,
             is_relatives, region, lifestyle)
            VALUES
            (:account_id,
             :father_blood_type, :father_eye_color, :father_hair_color,
             :father_thalassemia, :father_sickle_cell,
             :father_color_blindness, :father_hemophilia,
             :mother_blood_type, :mother_eye_color, :mother_hair_color,
             :mother_thalassemia, :mother_sickle_cell,
             :mother_color_blindness, :mother_hemophilia,
             :is_relatives, :region, :lifestyle)';

        $stmt = $this->conn->prepare($query);

        // تنظيف البيانات
        $this->father_blood_type       = htmlspecialchars(strip_tags($this->father_blood_type));
        $this->father_eye_color        = htmlspecialchars(strip_tags($this->father_eye_color));
        $this->father_hair_color       = htmlspecialchars(strip_tags($this->father_hair_color));
        $this->father_thalassemia      = htmlspecialchars(strip_tags($this->father_thalassemia));
        $this->father_sickle_cell      = htmlspecialchars(strip_tags($this->father_sickle_cell));
        $this->father_color_blindness  = htmlspecialchars(strip_tags($this->father_color_blindness));
        $this->father_hemophilia       = htmlspecialchars(strip_tags($this->father_hemophilia));
        $this->mother_blood_type       = htmlspecialchars(strip_tags($this->mother_blood_type));
        $this->mother_eye_color        = htmlspecialchars(strip_tags($this->mother_eye_color));
        $this->mother_hair_color       = htmlspecialchars(strip_tags($this->mother_hair_color));
        $this->mother_thalassemia      = htmlspecialchars(strip_tags($this->mother_thalassemia));
        $this->mother_sickle_cell      = htmlspecialchars(strip_tags($this->mother_sickle_cell));
        $this->mother_color_blindness  = htmlspecialchars(strip_tags($this->mother_color_blindness));
        $this->mother_hemophilia       = htmlspecialchars(strip_tags($this->mother_hemophilia));
        $this->region                  = htmlspecialchars(strip_tags($this->region));
        $this->lifestyle               = htmlspecialchars(strip_tags($this->lifestyle));

        $stmt->bindParam(':account_id',             $this->account_id, PDO::PARAM_INT);
        $stmt->bindParam(':father_blood_type',      $this->father_blood_type);
        $stmt->bindParam(':father_eye_color',       $this->father_eye_color);
        $stmt->bindParam(':father_hair_color',      $this->father_hair_color);
        $stmt->bindParam(':father_thalassemia',     $this->father_thalassemia);
        $stmt->bindParam(':father_sickle_cell',     $this->father_sickle_cell);
        $stmt->bindParam(':father_color_blindness', $this->father_color_blindness);
        $stmt->bindParam(':father_hemophilia',      $this->father_hemophilia);
        $stmt->bindParam(':mother_blood_type',      $this->mother_blood_type);
        $stmt->bindParam(':mother_eye_color',       $this->mother_eye_color);
        $stmt->bindParam(':mother_hair_color',      $this->mother_hair_color);
        $stmt->bindParam(':mother_thalassemia',     $this->mother_thalassemia);
        $stmt->bindParam(':mother_sickle_cell',     $this->mother_sickle_cell);
        $stmt->bindParam(':mother_color_blindness', $this->mother_color_blindness);
        $stmt->bindParam(':mother_hemophilia',      $this->mother_hemophilia);
        $stmt->bindParam(':is_relatives',           $this->is_relatives, PDO::PARAM_INT);
        $stmt->bindParam(':region',                 $this->region);
        $stmt->bindParam(':lifestyle',              $this->lifestyle);

        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}
