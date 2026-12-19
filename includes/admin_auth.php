<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';

/**
 * Kiểm tra Admin đã đăng nhập chưa.
 */
function is_admin_logged_in(): bool
{
    ensure_session();
    return !empty($_SESSION['admin_id']) && is_int($_SESSION['admin_id']);
}

/**
 * Lấy thông tin Admin hiện tại từ session.
 */
function current_admin(): ?array
{
    if (!is_admin_logged_in()) {
        return null;
    }
    return [
        'id'        => (int) $_SESSION['admin_id'],
        'username'  => (string) ($_SESSION['admin_username'] ?? ''),
        'full_name' => (string) ($_SESSION['admin_full_name'] ?? 'Admin'),
        'role'      => (string) ($_SESSION['admin_role'] ?? 'staff'),
    ];
}

/**
 * Bắt buộc đăng nhập Admin, nếu chưa thì chuyển hướng về trang login.
 */
function require_admin(): void
{
    if (!is_admin_logged_in()) {
        header('Location: ' . app_url('admin/login.php'));
        exit;
    }
}

/**
 * Xác thực đăng nhập bằng username + password (password_verify).
 */
function attempt_admin_login(string $username, string $password): bool
{
    $stmt = db()->prepare(
        'SELECT id, username, password_hash, full_name, role, is_active
         FROM admins
         WHERE username = :username
         LIMIT 1'
    );
    $stmt->execute(['username' => trim($username)]);
    $admin = $stmt->fetch();

    if (!$admin || (int) $admin['is_active'] !== 1) {
        return false;
    }

    $hash = (string) $admin['password_hash'];
    if (str_contains($hash, 'PLACEHOLDER_HASH')) {
        return false;
    }

    if (!password_verify($password, $hash)) {
        return false;
    }

    ensure_session();
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_username'] = (string) $admin['username'];
    $_SESSION['admin_full_name'] = (string) $admin['full_name'];
    $_SESSION['admin_role'] = (string) $admin['role'];

    $upd = db()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id');
    $upd->execute(['id' => (int) $admin['id']]);

    return true;
}

/**
 * Đăng xuất Admin an toàn.
 */
function admin_logout(): void
{
    ensure_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Helper URL gốc ứng dụng (an toàn ngay cả khi gọi từ bên trong /admin/ hoặc /api/).
 */
function app_url(string $path = ''): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = rtrim(dirname($scriptName), '/');
    if (str_ends_with($dir, '/admin')) {
        $dir = substr($dir, 0, -6);
    } elseif (str_ends_with($dir, '/api')) {
        $dir = substr($dir, 0, -4);
    }
    $dir = rtrim($dir, '/');
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return $dir === '' ? '/' : $dir . '/';
    }
    return ($dir === '' ? '' : $dir) . '/' . $clean;
}

/**
 * Flash message đơn giản lưu trong session.
 */
function set_flash(string $type, string $message): void
{
    ensure_session();
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function pull_flash(): ?array
{
    ensure_session();
    if (empty($_SESSION['_flash']) || !is_array($_SESSION['_flash'])) {
        return null;
    }
    $flash = $_SESSION['_flash'];
    unset($_SESSION['_flash']);
    return $flash;
}
