<?php
require_once __DIR__ . '/includes/functions.php';
startSession();
if (getCurrentUser()) {
    header('Location: ' . BASE_URL . '/');
    exit;
}
$db = db();
$siteName  = $db->getConfig('site_name') ?: '奖拍玩具机';
$regCoins  = $db->getConfig('register_coins') ?: 100;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>注册 - <?=htmlspecialchars($siteName)?></title>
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
      <a href="login.php" class="btn-nav">← 去登录</a>
    </div>
  </div>
</header>

<div class="form-wrap">
  <h2>🎁 注册账号</h2>
  <div class="form-success" style="text-align:center">
    🎉 注册即送 <b style="font-size:18px;color:var(--gold)"><?=htmlspecialchars($regCoins)?></b> 枚金币！
  </div>
  <div id="msg"></div>
  <div class="form-group">
    <label>用户名（3-20位字母数字下划线）</label>
    <input type="text" id="username" placeholder="请设置用户名" autocomplete="username">
  </div>
  <div class="form-group">
    <label>昵称（可选）</label>
    <input type="text" id="nickname" placeholder="显示名称，不填同用户名">
  </div>
  <div class="form-group">
    <label>密码（6位以上）</label>
    <input type="password" id="password" placeholder="请设置密码" autocomplete="new-password">
  </div>
  <div class="form-group">
    <label>确认密码</label>
    <input type="password" id="password2" placeholder="再次输入密码"
           onkeydown="if(event.key==='Enter') doRegister()">
  </div>
  <button class="btn-primary-large" onclick="doRegister()">立即注册</button>
  <div class="form-footer">
    已有账号？<a href="login.php">去登录</a>
  </div>
</div>

<script>
var API_URL = '<?=BASE_URL?>/api/user.php';
var HOME    = '<?=BASE_URL?>/';

function doRegister() {
  var u  = document.getElementById('username').value.trim();
  var n  = document.getElementById('nickname').value.trim();
  var p  = document.getElementById('password').value;
  var p2 = document.getElementById('password2').value;
  var msg = document.getElementById('msg');

  if (!u) { setMsg('请填写用户名', 'error'); return; }
  if (!/^[a-zA-Z0-9_]{3,20}$/.test(u)) { setMsg('用户名只能含字母数字下划线，3-20位', 'error'); return; }
  if (!p || p.length < 6) { setMsg('密码不能少于6位', 'error'); return; }
  if (p !== p2) { setMsg('两次密码不一致', 'error'); return; }

  var btn = document.querySelector('.btn-primary-large');
  btn.disabled = true; btn.textContent = '注册中...';

  var xhr = new XMLHttpRequest();
  xhr.open('POST', API_URL + '?action=register', true);
  xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
  xhr.onreadystatechange = function() {
    if (xhr.readyState === 4) {
      btn.disabled = false; btn.textContent = '立即注册';
      try {
        var res = JSON.parse(xhr.responseText);
        if (res.code === 200) {
          setMsg('注册成功！送你 ' + (res.data ? res.data.coins : '') + ' 金币，跳转中...', 'success');
          setTimeout(function(){ window.location.href = HOME; }, 1000);
        } else {
          setMsg(res.msg, 'error');
        }
      } catch(e) { setMsg('网络错误', 'error'); }
    }
  };
  var params = 'username='+encodeURIComponent(u)+'&password='+encodeURIComponent(p)+'&nickname='+encodeURIComponent(n||u);
  xhr.send(params);
}
function setMsg(t, type) {
  var el = document.getElementById('msg');
  el.textContent = t;
  el.className = type === 'error' ? 'form-error' : 'form-success';
}
</script>
</body>
</html>
