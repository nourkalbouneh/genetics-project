<?php
class Auth {

    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) session_start();
    }

    // ---- التحقق من تسجيل الدخول ----
    public static function check(): bool {
        self::start();
        return !empty($_SESSION['acc']['id']);
    }

    public static function requireLogin(string $to = '/وراثه/login.php'): void {
        if (!self::check()) {
            header('Location: ' . $to);
            exit;
        }
    }

    // ---- بيانات المستخدم الحالي ----
    public static function user(): array {
        self::start();
        return $_SESSION['acc'] ?? [];
    }

    public static function id(): int {
        return (int)(self::user()['id'] ?? 0);
    }

    public static function role(): string {
        return self::user()['role'] ?? 'user';
    }

    public static function name(): string {
        return self::user()['name'] ?? '';
    }

    // ---- فحص الأدوار ----
    public static function isAdmin(): bool {
        return self::role() === 'admin';
    }

    // طبيب فقط — لا يشمل الأدمن
    public static function isDoctorOnly(): bool {
        return self::role() === 'doctor';
    }

    // طبيب أو أدمن (للأماكن التي يحتاج فيها الاثنان نفس الصلاحية)
    public static function isDoctor(): bool {
        return self::role() === 'doctor';
    }

    // الأطباء فقط يرون جميع سجلات المرضى
    public static function canSeeAll(): bool {
        return self::isDoctorOnly();
    }

    // ---- تسجيل الدخول ----
    public static function attempt(PDO $db, string $email, string $pass): bool {
        $stmt = $db->prepare('SELECT * FROM Accounts WHERE email = ? LIMIT 1');
        $stmt->execute([trim($email)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && password_verify($pass, $row['password'])) {
            self::start();
            $_SESSION['acc'] = [
                'id'    => (int)$row['id'],
                'name'  => $row['name'],
                'email' => $row['email'],
                'role'  => $row['role'],
            ];
            return true;
        }
        return false;
    }

    // ---- تسجيل حساب جديد ----
    public static function register(PDO $db, string $name, string $email, string $pass, string $role = 'user', string $phone = ''): bool {
        try {
            $stmt = $db->prepare('INSERT INTO Accounts (name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)');
            return $stmt->execute([
                trim($name),
                trim($email),
                password_hash($pass, PASSWORD_DEFAULT),
                $phone ?: null,
                $role,
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }

    // ---- تسجيل الخروج ----
    public static function logout(): void {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
