<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    admin_logout();
}

header('Location: ' . app_url('admin/login.php'));
exit;
