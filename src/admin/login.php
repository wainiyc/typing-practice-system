<?php
require dirname(__DIR__) . '/includes/bootstrap.php';

if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    unset($_SESSION['admin_id'], $_SESSION['admin_name']);
    session_regenerate_id(true);
    redirect(url('admin/login.php'));
}

if (current_admin()) {
    redirect(url('admin/index.php'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $error = '页面已过期，请重新提交';
    } else {
        $username = trim(isset($_POST['username']) ? (string) $_POST['username'] : '');
        $password = (string) (isset($_POST['password']) ? $_POST['password'] : '');
        if ($username === '' || $password === '') {
            $error = '请输入账号和密码';
        } else {
            $admin = db_one("SELECT * FROM admins WHERE username = ?", array($username));
            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_id']   = (int) $admin['id'];
                $_SESSION['admin_name'] = $admin['username'];
                session_regenerate_id(true);
                redirect(url('admin/index.php'));
            }
            $error = '账号或密码不正确';
            usleep(300000);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>教师登录 - 打字练习系统</title>
<link rel="icon" href="<?php echo e(url('assets/img/logo.svg')); ?>" type="image/svg+xml">
<link rel="stylesheet" href="<?php echo e(url('assets/css/admin.css')); ?>">
</head>
<body class="admin-login-body">
<div class="admin-login-card">
  <div class="al-head">
    <span class="as-logo">⌨</span>
    <h1>教师后台</h1>
    <p><?php echo e(APP_NAME); ?></p>
  </div>
  <?php if ($error !== ''): ?>
    <div class="al-error"><?php echo e($error); ?></div>
  <?php endif; ?>
  <form method="post" autocomplete="off">
    <?php echo csrf_field(); ?>
    <label>账号<input type="text" name="username" value="<?php echo e(isset($_POST['username']) ? $_POST['username'] : ''); ?>" required autofocus></label>
    <label>密码<input type="password" name="password" required></label>
    <button type="submit" class="btn-primary btn-block">登 录</button>
  </form>
  <p class="al-foot"><a href="<?php echo e(url('index.php')); ?>">← 返回学生端</a></p>
</div>
</body>
</html>
