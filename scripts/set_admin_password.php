<?php
declare(strict_types=1);

/**
 * Script CLI duy nhất để đặt / đổi mật khẩu Admin an toàn bằng password_hash().
 * Cách chạy:
 *   C:\xampp\php\php.exe scripts/set_admin_password.php admin MatKhauManh@2026
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script này chỉ được phép chạy từ dòng lệnh (CLI).');
}

require_once __DIR__ . '/../includes/db.php';

$username = $argv[1] ?? 'admin';
$password = $argv[2] ?? '';

if (strlen($password) < 8) {
    fwrite(STDERR, "Lỗi: Vui lòng truyền mật khẩu tối thiểu 8 ký tự.\n");
    fwrite(STDERR, "Ví dụ: php scripts/set_admin_password.php admin MatKhauManh@2026\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = db()->prepare('SELECT id FROM admins WHERE username = :username LIMIT 1');
$stmt->execute(['username' => $username]);
$existingId = $stmt->fetchColumn();

if ($existingId) {
    $upd = db()->prepare('UPDATE admins SET password_hash = :hash, is_active = 1 WHERE id = :id');
    $upd->execute(['hash' => $hash, 'id' => (int) $existingId]);
    echo "Đã cập nhật mật khẩu cho tài khoản admin '{$username}' (id={$existingId}).\n";
} else {
    $ins = db()->prepare(
        "INSERT INTO admins (username, password_hash, full_name, role, is_active)
         VALUES (:username, :hash, 'Quản trị viên', 'owner', 1)"
    );
    $ins->execute(['username' => $username, 'hash' => $hash]);
    echo "Đã tạo tài khoản admin mới '{$username}'.\n";
}
