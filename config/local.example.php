<?php
declare(strict_types=1);

/**
 * Sao chép file này thành `config/local.php` trên hosting cPanel hoặc máy cục bộ
 * rồi điền thông tin MySQL thực tế. `config/local.php` đã được bỏ qua trong .gitignore.
 */
return [
    'host'    => '127.0.0.1',
    'port'    => 3306,
    'dbname'  => 'chaudoc_food',
    'user'    => 'root',
    'pass'    => '',
    'charset' => 'utf8mb4',
];
