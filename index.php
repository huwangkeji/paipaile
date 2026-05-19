<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<title>奖拍玩具机 - 拍3选1 无空奖</title>
<link rel="stylesheet" href="assets/css/style.css?v=1">
<link rel="stylesheet" href="assets/css/game.css?v=1">
</head>
<body class="index-page">

<?php
require_once __DIR__ . '/includes/functions.php';
startSession();
$user = getCurrentUser();
$db = db();
$siteName = $db->getConfig('site_name') ?: '奖拍玩具机';
$siteDesc = $db->getConfig('site_desc') ?: '拍3选1，无空奖！';
$gameCost = (int)$db->getConfig('game_cost') ?: 50;
$footerCopyrightRaw = $db->getConfig('footer_copyright');
$footerCopyright = $footerCopyrightRaw ?: '© ' . date('Y') . ' ' . $siteName;
?>

<!-- 顶部导航 -->
<header class="top-bar">
  <div class="top-bar-inner">
    <div class="logo">
      <span class="logo-icon">🎮</span>
      <span class="logo-text"><?=htmlspecialchars($siteName)?></span>
    </div>
    <div class="top-actions">
      <?php if ($user): ?>
        <span class="coin-badge">🪙 <b id="header-coins"><?=$user['coins']?></b></span>
        <a href="profile.php" class="btn-nav">个人中心</a>
        <a href="api/user.php?action=logout" class="btn-nav btn-logout" onclick="return confirm('确认退出？')">退出</a>
      <?php else: ?>
        <a href="login.php" class="btn-nav btn-primary">登录</a>
        <a href="register.php" class="btn-nav">注册</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<!-- 主游戏区域 -->
<main class="game-main">
  <div class="machine-wrapper">

    <!-- 机器顶部标题 -->
    <div class="machine-top">
      <div class="machine-title">
        <span class="t1">拍</span>
        <span class="t2">3</span>
        <span class="t3">选</span>
        <span class="t2">1</span>
      </div>
      <div class="machine-subtitle">无空奖 · 必中奖</div>
    </div>

      <!-- 灯光跑道 + 格子区 -->
      <div class="machine-body">
        <div class="grid-container" id="grid-container">
          <!-- 格子由JS动态渲染，初始显示占位 -->
          <div class="grid-placeholder" id="grid-placeholder">
            <div class="grid-placeholder-inner">
              <span class="placeholder-icon">🎁</span>
              <p>点击「投币开始」加载奖品</p>
            </div>
          </div>
        </div>

      <!-- 机器装饰侧边 -->
      <div class="machine-deco left-deco">
        <div class="deco-light" id="deco-l1"></div>
        <div class="deco-light" id="deco-l2"></div>
        <div class="deco-light" id="deco-l3"></div>
      </div>
      <div class="machine-deco right-deco">
        <div class="deco-light" id="deco-r1"></div>
        <div class="deco-light" id="deco-r2"></div>
        <div class="deco-light" id="deco-r3"></div>
      </div>
    </div>

    <!-- 操作面板 -->
    <div class="machine-panel">
      <!-- 状态显示 -->
      <div class="status-bar">
        <div class="status-item">
          <span class="s-label">消耗</span>
          <span class="s-value" id="status-cost"><?=$gameCost?> 金币</span>
        </div>
        <div class="status-item">
          <span class="s-label">余额</span>
          <span class="s-value" id="status-coins"><?= $user ? $user['coins'] : '--' ?> 金币</span>
        </div>
        <div class="status-item">
          <span class="s-label">拍次</span>
          <span class="s-value">
            <span id="lock-badges">
              <span class="lock-dot empty"></span>
              <span class="lock-dot empty"></span>
              <span class="lock-dot empty"></span>
            </span>
          </span>
        </div>
      </div>

      <!-- 已锁定的奖品展示 -->
      <div class="locked-preview" id="locked-preview">
        <div class="locked-slot" data-slot="0"><div class="locked-empty">?</div></div>
        <div class="locked-slot" data-slot="1"><div class="locked-empty">?</div></div>
        <div class="locked-slot" data-slot="2"><div class="locked-empty">?</div></div>
      </div>

      <!-- 主按钮区 -->
      <div class="btn-panel">
        <button class="btn-start" id="btn-start" onclick="gameStart()">
          <span class="btn-icon">🎰</span>
          <span class="btn-text">投币开始</span>
          <span class="btn-cost"><?=$gameCost?>金币</span>
        </button>

        <button class="btn-pai" id="btn-pai" disabled style="display:none" onclick="gamePai()">
          <span class="btn-icon">👋</span>
          <span class="btn-text">拍！</span>
        </button>

        <button class="btn-select" id="btn-select" style="display:none" onclick="enterSelectMode()">
          <span class="btn-icon">🏆</span>
          <span class="btn-text">选择奖品</span>
        </button>
      </div>

      <!-- 游戏提示 -->
      <div class="game-hint" id="game-hint">
        <span id="hint-text">投币后灯光开始转动，按"拍"锁定格子，共3次机会</span>
      </div>
    </div>

  </div><!-- /machine-wrapper -->

  <!-- 充值入口 -->
  <?php if ($user && $user['coins'] < $gameCost): ?>
  <div class="recharge-tip">
    <span>💡 金币不足，</span>
    <a href="profile.php#cdkey">去充值卡密</a>
  </div>
  <?php endif; ?>
</main>

<!-- 中奖弹窗 -->
<div class="modal-overlay" id="modal-win" style="display:none">
  <div class="modal-win">
    <div class="win-fireworks" id="win-fireworks"></div>
    <div class="win-icon">🎊</div>
    <h2>恭喜获奖！</h2>
    <div class="win-prize">
      <img id="win-img" src="" alt="">
      <p id="win-name"></p>
    </div>
    <button class="btn-exchange" id="btn-exchange-now" onclick="showExchangeModal()">立即兑换</button>
    <button class="btn-later" onclick="closeWinModal()">稍后兑换</button>
  </div>
</div>

<!-- 兑换弹窗 -->
<div class="modal-overlay" id="modal-exchange" style="display:none">
  <div class="modal-exchange">
    <h3>填写兑换信息</h3>
    <div id="exchange-form-content"></div>
    <div class="modal-actions">
      <button class="btn-submit-exchange" onclick="submitExchange()">提交</button>
      <button class="btn-cancel" onclick="closeExchangeModal()">取消</button>
    </div>
  </div>
</div>

<!-- 音效 -->
<audio id="audio-spin"  loop preload="auto">
  <source src="assets/sounds/spin.wav" type="audio/wav">
</audio>
<audio id="audio-lock"  preload="auto">
  <source src="assets/sounds/lock.wav" type="audio/wav">
</audio>
<audio id="audio-win"   preload="auto">
  <source src="assets/sounds/win.wav" type="audio/wav">
</audio>
<audio id="audio-start" preload="auto">
  <source src="assets/sounds/start.wav" type="audio/wav">
</audio>

<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-copy"><?=$footerCopyrightRaw ? $footerCopyright : htmlspecialchars($footerCopyright)?></div>
  </div>
</footer>

<script src="assets/js/game.js?v=1"></script>
<script>
  // 初始化登录状态
  var IS_LOGGED_IN = <?= $user ? 'true' : 'false' ?>;
  var LOGIN_URL    = '<?= BASE_URL ?>/login.php';
  var API_URL      = '<?= BASE_URL ?>/api/game.php';
  var USER_API_URL = '<?= BASE_URL ?>/api/user.php';
  var BASE_URL     = '<?= BASE_URL ?>';
  var GAME_COST    = <?= $gameCost ?>;
</script>
</body>
</html>
