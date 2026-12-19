<?php
declare(strict_types=1);

/**
 * Cấu hình kết nối MySQL (PDO) cho XAMPP & cPanel.
 * - Trên hosting cPanel hoặc máy cá nhân, tạo file `config/local.php` (đã có trong .gitignore)
 *   trả về mảng ghi đè các khóa bên dưới để không đưa mật khẩu DB lên Git.
 */
$defaults = [
    'host'    => getenv('DB_HOST') ?: '127.0.0.1',
    'port'    => (int) (getenv('DB_PORT') ?: 3306),
    'dbname'  => getenv('DB_NAME') ?: 'chaudoc_food',
    'user'    => getenv('DB_USER') ?: 'root',
    'pass'    => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '',
    'charset' => 'utf8mb4',
];

$localConfigFile = __DIR__ . '/local.php';
if (is_file($localConfigFile)) {
    $local = require $localConfigFile;
    if (is_array($local)) {
        $defaults = array_merge($defaults, $local);
    }
}

return $defaults;
