<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = db();
$siteName = $db->getConfig('site_name') ?: '奖拍玩具机';

// 统计数据
$userCount    = $db->count("SELECT COUNT(*) FROM pp_users");
$gameCount    = $db->count("SELECT COUNT(*) FROM pp_game_records WHERE status IN (1,2)");
$pendingCount = $db->count("SELECT COUNT(*) FROM pp_exchange_records WHERE status = 0");
$todayGames   = $db->count("SELECT COUNT(*) FROM pp_game_records WHERE DATE(created_at) = CURDATE()");
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>后台管理 - <?=htmlspecialchars($siteName)?></title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="views/admin.css">
</head>
<body class="admin-body">

<?php include __DIR__ . '/views/sidebar.php'; ?>

<div class="admin-content">
  <div class="admin-header">
    <h1>🎛️ 控制台</h1>
    <a href="logout.php" class="btn-nav btn-logout">退出登录</a>
  </div>

  <!-- 统计卡片 -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="sc-icon">👥</div>
      <div class="sc-val"><?=$userCount?></div>
      <div class="sc-lab">注册用户</div>
    </div>
    <div class="stat-card">
      <div class="sc-icon">🎮</div>
      <div class="sc-val"><?=$gameCount?></div>
      <div class="sc-lab">总游戏次数</div>
    </div>
    <div class="stat-card warning">
      <div class="sc-icon">📦</div>
      <div class="sc-val"><?=$pendingCount?></div>
      <div class="sc-lab">待处理兑换</div>
    </div>
    <div class="stat-card">
      <div class="sc-icon">📅</div>
      <div class="sc-val"><?=$todayGames?></div>
      <div class="sc-lab">今日游戏</div>
    </div>
  </div>

  <!-- 快捷入口 -->
  <div class="quick-links">
    <a href="prizes.php" class="ql-item">🎁 奖品管理</a>
    <a href="exchange.php" class="ql-item ql-warn">📦 待兑换订单 (<?=$pendingCount?>)</a>
    <a href="cdkeys.php" class="ql-item">💳 卡密管理</a>
    <a href="users.php" class="ql-item">👥 用户管理</a>
    <a href="settings.php" class="ql-item">⚙️ 系统设置</a>
  </div>

  <div class="admin-footer">奖拍玩具机 管理后台</div>
</div>
</body>
</html>
