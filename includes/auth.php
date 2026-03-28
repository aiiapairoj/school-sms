<?php
// ================================================================
//  Authentication & Session Helper
//  BUGpairoj / AI Pairoj
// ================================================================

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─── CSRF ────────────────────────────────────────────────────────
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}
function csrfVerify(): bool {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// ─── Authentication ───────────────────────────────────────────────
function requireLogin(string $redirect = '/school-sms/login.php'): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
    // Session timeout check
    if (isset($_SESSION['last_activity'])) {
        if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT * 60) {
            logout();
            header('Location: ' . APP_URL . '/login.php?timeout=1');
            exit;
        }
    }
    $_SESSION['last_activity'] = time();
}

function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function currentUser(): array {
    return $_SESSION['user'] ?? [];
}

function currentUserId(): int {
    return (int)($_SESSION['user_id'] ?? 0);
}

function currentSchoolId(): int {
    return (int)($_SESSION['school_id'] ?? 1);
}

function currentRole(): string {
    return $_SESSION['role'] ?? '';
}

function hasRole(string ...$roles): bool {
    return in_array(currentRole(), $roles);
}

function isAdmin(): bool    { return currentRole() === 'admin'; }
function isDirector(): bool { return currentRole() === 'director'; }
function isTeacher(): bool  { return currentRole() === 'teacher'; }

function login(string $username, string $password): array {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT u.*, s.school_name, s.school_name_en, s.logo
        FROM users u
        JOIN schools s ON s.id = u.school_id
        WHERE u.username = ? AND u.is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'];
    }

    // Update last login
    $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")
       ->execute([$user['id']]);

    // Set session
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['school_id'] = $user['school_id'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['last_activity'] = time();
    $_SESSION['user'] = [
        'id'          => $user['id'],
        'username'    => $user['username'],
        'title'       => $user['title'],
        'first_name'  => $user['first_name'],
        'last_name'   => $user['last_name'],
        'email'       => $user['email'],
        'role'        => $user['role'],
        'avatar'      => $user['avatar'],
        'school_id'   => $user['school_id'],
        'school_name' => $user['school_name'],
        'school_logo' => $user['logo'],
    ];

    activityLog('login', 'auth', 'เข้าสู่ระบบ', $user['id']);
    return ['success' => true];
}

function logout(): void {
    activityLog('logout', 'auth', 'ออกจากระบบ', currentUserId());
    session_unset();
    session_destroy();
}

// ─── Activity Log ──────────────────────────────────────────────────
function activityLog(string $action, string $module, string $description, ?int $userId = null, ?int $targetId = null): void {
    try {
        $db = getDB();
        $db->prepare("
            INSERT INTO activity_log (school_id, user_id, action, module, description, target_id, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            currentSchoolId(),
            $userId ?? currentUserId(),
            $action,
            $module,
            $description,
            $targetId,
            $_SERVER['REMOTE_ADDR'] ?? null,
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
        ]);
    } catch (Exception $e) {
        // Log silently
    }
}
