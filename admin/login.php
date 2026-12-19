<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/admin_auth.php';

if (is_admin_logged_in()) {
    header('Location: ' . app_url('admin/index.php'));
    exit;
}

$error = '';
$dbReady = true;
$username = '';

try {
    db()->query('SELECT 1 FROM admins LIMIT 1');
} catch (Throwable $e) {
    $dbReady = false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!$dbReady) {
        $error = 'Chưa kết nối được MySQL. Vui lòng import database/schema_and_seed.sql trước.';
    } elseif ($username === '' || $password === '') {
        $error = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.';
    } elseif (attempt_admin_login($username, $password)) {
        header('Location: ' . app_url('admin/index.php'));
        exit;
    } else {
        $error = 'Tên đăng nhập hoặc mật khẩu không đúng (hoặc tài khoản admin chưa đặt mật khẩu qua script CLI).';
    }
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đăng nhập Admin | Đặc Sản Châu Đốc</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/tokens.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/components.css')) ?>">
  <link rel="stylesheet" href="<?= e(app_url('admin/assets/admin.css')) ?>">
</head>
<body class="admin-body">
  <div class="login-shell">
    <div class="login-card">
      <div class="login-header">
        <div class="brand-mark" style="margin: 0 auto; width: 44px; height: 44px; font-size: 1rem;">CĐ</div>
        <h1>Quản trị Đặc Sản Châu Đốc</h1>
        <p>Đăng nhập để quản lý sản phẩm, biến thể và đơn hàng.</p>
      </div>

      <?php if (!$dbReady): ?>
        <div class="alert alert-warning" style="margin-bottom: 14px;">
          Chưa kết nối được bảng <code>admins</code> trong MySQL. Hãy import <code>database/schema_and_seed.sql</code> và chạy <code>scripts/set_admin_password.php</code>.
        </div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-warning" style="margin-bottom: 14px;"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" novalidate style="display: flex; flex-direction: column; gap: 14px;">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="username" class="form-label">Tên đăng nhập</label>
          <input id="username" name="username" type="text" class="form-control" value="<?= e($username) ?>" autocomplete="username" required autofocus>
        </div>

        <div class="form-group">
          <label for="password" class="form-label">Mật khẩu</label>
          <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="margin-top: 4px;">Đăng nhập</button>
      </form>

      <div style="text-align: center; margin-top: 16px;">
        <a href="<?= e(app_url('index.php')) ?>" class="section-link" style="font-size: 0.86rem;">← Quay về trang khách hàng</a>
      </div>
    </div>
  </div>
</body>
</html>
