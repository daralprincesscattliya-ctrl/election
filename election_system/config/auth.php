<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_TIMEOUT,
        'path'     => '/',
        'secure'   => false, // set true in production with HTTPS
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

function login(string $identifier, string $password): array {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE (student_id = ? OR email = ?) AND is_active = 1 LIMIT 1");
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        auditLog(null, 'login_failed', "Failed login attempt for: $identifier");
        return ['success' => false, 'message' => 'Invalid credentials.'];
    }

    // Regenerate session to prevent fixation
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['logged_in'] = true;
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    auditLog($user['id'], 'login', 'User logged in successfully');
    return ['success' => true, 'role' => $user['role']];
}

function logout(): void {
    if (isset($_SESSION['user_id'])) {
        auditLog($_SESSION['user_id'], 'logout', 'User logged out');
    }
    session_unset();
    session_destroy();
    header('Location: ' . APP_URL . '/login.php');
    exit;
}

function requireLogin(): void {
    if (empty($_SESSION['logged_in'])) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
    // Session timeout check
    if (time() - ($_SESSION['last_activity'] ?? 0) > SESSION_TIMEOUT) {
        logout();
    }
    $_SESSION['last_activity'] = time();
}

function requireRole(string ...$roles): void {
    requireLogin();
    if (!in_array($_SESSION['role'] ?? '', $roles, true)) {
        http_response_code(403);
        die('<script>alert("Access denied.");window.location="' . APP_URL . '/login.php";</script>');
    }
}

function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT id, student_id, email, full_name, role, has_voted, photo FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function auditLog(?int $userId, string $action, string $details = ''): void {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address, user_agent) VALUES (?,?,?,?,?)");
        $stmt->execute([
            $userId,
            $action,
            $details,
            $_SERVER['REMOTE_ADDR'] ?? '',
            substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500)
        ]);
    } catch (Exception $e) { /* non-fatal */ }
}
