<?php
declare(strict_types=1);

/**
 * Khởi tạo session an toàn dùng chung cho Admin và CSRF.
 */
function ensure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $isHttps,
    ]);
    session_start();
}

/**
 * Lấy hoặc sinh CSRF token cho phiên hiện tại.
 */
function csrf_token(): string
{
    ensure_session();
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/**
 * Render input hidden chứa CSRF token.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/**
 * Kiểm tra CSRF token từ request POST.
 */
function verify_csrf(?string $token = null): bool
{
    ensure_session();
    $sessionToken = $_SESSION['_csrf_token'] ?? '';
    $submitted = $token ?? (string) ($_POST['_csrf'] ?? '');
    if (!is_string($sessionToken) || $sessionToken === '' || $submitted === '') {
        return false;
    }
    return hash_equals($sessionToken, $submitted);
}

/**
 * Dừng request với mã 403 nếu CSRF không hợp lệ.
 */
function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Phiên làm việc không hợp lệ hoặc đã hết hạn (CSRF). Vui lòng tải lại trang.');
    }
}
