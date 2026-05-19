<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = db();
$msg = '';

// 保存配置
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = [
        'site_name', 'site_desc', 'register_coins', 'game_cost',
        'grid_count', 'footer_copyright', 'card_secret_url',
        'admin_username', 'admin_password_plain'
    ];
    foreach ($fields as $k) {
        $v = trim($_POST[$k] ?? '');
        if ($k === 'admin_password_plain') {
            if (!empty($v)) {
                $db->execute("UPDATE pp_config SET value=? WHERE `key`='admin_password'", [md5($v)]);
            }
            continue;
        }
        $db->execute(
            "INSERT INTO pp_config (`key`, value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=?",
            [$k, $v, $v]
        );
    }
    // 灯光速度区间：合并4个phase的min-max为 "min1-max1,min2-max2,..."
    $speedParts = [];
    for ($i = 1; $i <= 4; $i++) {
        $min = max(10, min(200, (int)($_POST["light_speed_{$i}_min"] ?? 10)));
        $max = max(10, min(200, (int)($_POST["light_speed_{$i}_max"] ?? 50)));
        if ($min > $max) { $tmp = $min; $min = $max; $max = $tmp; }
        $speedParts[] = "{$min}-{$max}";
    }
    $speedRanges = implode(',', $speedParts);
    $db->execute(
        "INSERT INTO pp_config (`key`, value) VALUES ('light_speed_ranges',?) ON DUPLICATE KEY UPDATE value=?",
        [$speedRanges, $speedRanges]
    );
    $msg = 'ok';
    header('Location: settings.php?ok=1'); exit;
}

// 读取所有配置
$configs = [];
$rows = $db->fetchAll("SELECT `key`, `value` FROM pp_config");
foreach ($rows as $r) $configs[$r['key']] = $r['value'];

function cfg($key, $default='') {
    global $configs;
    return htmlspecialchars($configs[$key] ?? $default);
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>系统设置 - 后台</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="views/admin.css">
</head>
<body class="admin-body">
<?php include __DIR__ . '/views/sidebar.php'; ?>
<div class="admin-content">
  <div class="admin-header"><h1>⚙️ 系统设置</h1><a href="logout.php" class="btn-nav btn-logout">退出</a></div>

  <?php if (isset($_GET['ok'])): ?><div class="form-success" style="margin-bottom:16px">保存成功！</div><?php endif; ?>

  <form method="POST">
    <div class="card">
      <div class="card-title">🌐 基本设置</div>
      <div class="form-group"><label>网站名称</label><input type="text" name="site_name" value="<?=cfg('site_name','奖拍玩具机')?>"></div>
      <div class="form-group"><label>网站描述/副标题</label><input type="text" name="site_desc" value="<?=cfg('site_desc','拍3选1，无空奖！')?>"></div>
    </div>

    <div class="card">
      <div class="card-title">🎮 游戏参数</div>
      <div class="form-group">
        <label>注册赠送金币数</label>
        <input type="number" name="register_coins" value="<?=cfg('register_coins','100')?>" min="0">
        <div style="font-size:12px;color:var(--gray);margin-top:4px">新用户注册后自动获得的金币数量</div>
      </div>
      <div class="form-group">
        <label>每次游戏消耗金币</label>
        <input type="number" name="game_cost" value="<?=cfg('game_cost','50')?>" min="1">
      </div>
      <div class="form-group">
        <label>格子数量</label>
        <input type="number" name="grid_count" value="<?=cfg('grid_count','9')?>" min="4" max="25">
        <div style="font-size:12px;color:var(--gray);margin-top:4px">支持4~25个格子，会自动适配布局</div>
      </div>
      <div class="form-group">
        <label>灯光速度区间（毫秒，数值越小灯光转动越快）</label>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:10px;margin-top:8px">
          <?php
          $defaultRanges = ['10-50','20-80','30-120','50-200'];
          $ranges = explode(',', cfg('light_speed_ranges', '10-50,20-80,30-120,50-200'));
          $labels = ['🚦 初始速度', '👆 第1拍后', '✌️ 第2拍后', '🤟 第3拍后'];
          $placeholders = ['10~50', '20~80', '30~120', '50~200'];
          for ($i = 0; $i < 4; $i++):
              $parts = explode('-', $ranges[$i] ?? $defaultRanges[$i]);
              $min = (int)($parts[0] ?? 10);
              $max = (int)($parts[1] ?? 50);
          ?>
          <div style="text-align:center">
            <div style="font-size:11px;color:var(--gold);margin-bottom:6px"><?=$labels[$i]?></div>
            <div style="display:flex;align-items:center;gap:4px">
              <input type="number" name="light_speed_<?=$i+1?>_min" value="<?=$min?>" min="10" max="200" style="width:56px;text-align:center;padding:6px 4px;border-radius:6px;background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);color:white;font-size:12px" title="最小值(ms)">
              <span style="color:var(--gray);font-size:11px">-</span>
              <input type="number" name="light_speed_<?=$i+1?>_max" value="<?=$max?>" min="10" max="200" style="width:56px;text-align:center;padding:6px 4px;border-radius:6px;background:rgba(255,255,255,0.08);border:1px solid rgba(255,255,255,0.15);color:white;font-size:12px" title="最大值(ms)">
            </div>
          </div>
          <?php endfor; ?>
        </div>
        <div style="font-size:12px;color:var(--gray);margin-top:8px">
          范围 10~200ms。建议：初始速度较快（数值小），每次拍后逐步变慢增加悬念感。
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-title">🛒 卡密与版权</div>
      <div class="form-group">
        <label>第三方发卡网购买链接</label>
        <input type="url" name="card_secret_url" value="<?=cfg('card_secret_url','')?>" placeholder="https://example.com/buy">
        <div style="font-size:12px;color:var(--gray);margin-top:4px">会员中心「购买卡密」按钮跳转的目标网址，留空则隐藏该按钮</div>
      </div>
      <div class="form-group">
        <label>底部版权/备案信息（支持HTML）</label>
        <textarea name="footer_copyright" rows="3" placeholder="例如: &lt;a href='#'&gt;备案号&lt;/a&gt; 或纯文本"><?=htmlspecialchars($configs['footer_copyright'] ?? '')?></textarea>
        <div style="font-size:12px;color:var(--gray);margin-top:4px">支持HTML代码，可插入链接、换行等。留空则显示默认版权</div>
      </div>
    </div>

    <div class="card">
      <div class="card-title">🔐 管理员账号</div>
      <div class="form-group">
        <label>管理员用户名</label>
        <input type="text" name="admin_username" value="<?=cfg('admin_username','admin')?>">
      </div>
      <div class="form-group">
        <label>新密码（留空不修改）</label>
        <input type="password" name="admin_password_plain" placeholder="留空则不修改密码">
      </div>
    </div>

    <button type="submit" class="btn-primary-large" style="max-width:200px">保 存 设 置</button>
  </form>
  <div class="admin-footer">奖拍玩具机 管理后台</div>
</div>
</body>
</html>
