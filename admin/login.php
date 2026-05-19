<?php
require_once __DIR__ . '/../includes/functions.php';
startSession();
if (!empty($_SESSION['admin_logged'])) {
    header('Location: ' . BASE_URL . '/admin/');
    exit;
}
$db = db();
$siteName = $db->getConfig('site_name') ?: '奖拍玩具机';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = trim($_POST['password'] ?? '');
    $adminUser = $db->getConfig('admin_username');
    $adminPass = $db->getConfig('admin_password');
    if ($u === $adminUser && md5($p) === $adminPass) {
        $_SESSION['admin_logged'] = true;
        header('Location: ' . BASE_URL . '/admin/');
        exit;
    } else {
        $error = '用户名或密码错误';
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>后台登录 - <?=htmlspecialchars($siteName)?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="form-wrap" style="margin-top:100px">
  <h2>🔐 后台管理</h2>
  <?php if ($error): ?><div class="form-error"><?=htmlspecialchars($error)?></div><?php endif; ?>
  <form method="POST">
    <div class="form-group">
      <label>管理员账号</label>
      <input type="text" name="username" placeholder="admin" autocomplete="username">
    </div>
    <div class="form-group">
      <label>密码</label>
      <input type="password" name="password" placeholder="密码" autocomplete="current-password">
    </div>
    <button type="submit" class="btn-primary-large">登 录</button>
  </form>
  <div class="form-footer">默认账号 admin / 密码 admin</div>
</div>
</body>
</html>
