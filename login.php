<?php
require_once __DIR__ . '/includes/functions.php';
startSession();
// 已登录跳转
if (getCurrentUser()) {
    header('Location: ' . BASE_URL . '/');
    exit;
}
$db = db();
$siteName = $db->getConfig('site_name') ?: '奖拍玩具机';
$redirect = $_GET['redirect'] ?? BASE_URL . '/';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>登录 - <?=htmlspecialchars($siteName)?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="top-bar">
  <div class="top-bar-inner">
    <div class="logo">
      <span class="logo-icon">🎮</span>
      <span class="logo-text"><?=htmlspecialchars($siteName)?></span>
    </div>
    <div class="top-actions">
      <a href="index.php" class="btn-nav">← 返回首页</a>
    </div>
  </div>
</header>

<div class="form-wrap">
  <h2>🎰 登录账号</h2>
  <div id="msg"></div>
  <div class="form-group">
    <label>用户名</label>
    <input type="text" id="username" placeholder="请输入用户名" autocomplete="username">
  </div>
  <div class="form-group">
    <label>密码</label>
    <input type="password" id="password" placeholder="请输入密码" autocomplete="current-password"
           onkeydown="if(event.key==='Enter') doLogin()">
  </div>
  <button class="btn-primary-large" onclick="doLogin()">登 录</button>
  <div class="form-footer">
    还没有账号？<a href="register.php">立即注册</a>，注册即送金币！
  </div>
</div>

<script>
var REDIRECT = <?=json_encode($redirect)?>;
var API_URL  = '<?=BASE_URL?>/api/user.php';

function doLogin() {
  var u = document.getElementById('username').value.trim();
  var p = document.getElementById('password').value;
  var msg = document.getElementById('msg');
  if (!u || !p) { msg.className='form-error'; msg.textContent='请填写用户名和密码'; return; }
  msg.className=''; msg.textContent='';

  var btn = document.querySelector('.btn-primary-large');
  btn.disabled = true; btn.textContent = '登录中...';

  var xhr = new XMLHttpRequest();
  xhr.open('POST', API_URL + '?action=login', true);
  xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
  xhr.onreadystatechange = function() {
    if (xhr.readyState === 4) {
      btn.disabled = false; btn.textContent = '登 录';
      try {
        var res = JSON.parse(xhr.responseText);
        if (res.code === 200) {
          msg.className='form-success'; msg.textContent='登录成功，跳转中...';
          setTimeout(function(){ window.location.href = REDIRECT; }, 500);
        } else {
          msg.className='form-error'; msg.textContent=res.msg;
        }
      } catch(e) { msg.className='form-error'; msg.textContent='网络错误'; }
    }
  };
  xhr.send('username='+encodeURIComponent(u)+'&password='+encodeURIComponent(p));
}
</script>
</body>
</html>
