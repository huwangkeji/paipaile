<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = db();

$page = max(1, (int)($_GET['page'] ?? 1));
$pageSize = 20;
$kw = trim($_GET['kw'] ?? '');

$where = '1=1';
$params = [];
if ($kw) {
    $where .= ' AND (username LIKE ? OR nickname LIKE ?)';
    $params[] = "%$kw%"; $params[] = "%$kw%";
}

$total = $db->count("SELECT COUNT(*) FROM pp_users WHERE $where", $params);
$pager = paginate($total, $page, $pageSize);
$users = $db->fetchAll(
    "SELECT * FROM pp_users WHERE $where ORDER BY id DESC LIMIT ? OFFSET ?",
    array_merge($params, [$pageSize, $pager['offset']])
);

// 切换状态
if ($_GET['toggle'] ?? '') {
    $u = $db->fetchOne("SELECT status FROM pp_users WHERE id=?", [(int)$_GET['toggle']]);
    if ($u) $db->execute("UPDATE pp_users SET status=? WHERE id=?", [1-$u['status'], (int)$_GET['toggle']]);
    header('Location: users.php'); exit;
}
// 手动加减金币
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'coins') {
    $uid    = (int)$_POST['uid'];
    $amount = (int)$_POST['amount'];
    $remark = trim($_POST['remark'] ?? '管理员调整');
    try {
        changeCoins($uid, $amount, 1, $remark);
        header('Location: users.php?ok=coins'); exit;
    } catch(Exception $e) {
        $coinErr = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>用户管理 - 后台</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="views/admin.css">
</head>
<body class="admin-body">
<?php include __DIR__ . '/views/sidebar.php'; ?>
<div class="admin-content">
  <div class="admin-header"><h1>👥 用户管理</h1><a href="logout.php" class="btn-nav btn-logout">退出</a></div>

  <?php if (isset($_GET['ok'])): ?><div class="form-success" style="margin-bottom:16px">操作成功！</div><?php endif; ?>
  <?php if (isset($coinErr)): ?><div class="form-error" style="margin-bottom:16px"><?=htmlspecialchars($coinErr)?></div><?php endif; ?>

  <div class="table-actions">
    <form method="GET" style="display:flex;gap:8px">
      <input type="text" name="kw" value="<?=htmlspecialchars($kw)?>" class="search-box" placeholder="搜索用户名/昵称">
      <button type="submit" class="btn-sm">搜索</button>
    </form>
  </div>

  <div class="card" style="padding:0;overflow:hidden">
    <table class="data-table">
      <thead><tr><th>#</th><th>用户名</th><th>昵称</th><th>金币</th><th>获奖</th><th>状态</th><th>注册时间</th><th>操作</th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td style="color:var(--gray)"><?=$u['id']?></td>
          <td><b><?=htmlspecialchars($u['username'])?></b></td>
          <td style="color:var(--gray)"><?=htmlspecialchars($u['nickname'])?></td>
          <td><b style="color:var(--gold)"><?=$u['coins']?></b></td>
          <td><?=$u['total_wins']?></td>
          <td>
            <a href="?toggle=<?=$u['id']?>" style="color:<?=$u['status']?'var(--success)':'var(--red)'?>">
              <?=$u['status']?'✅正常':'❌禁用'?>
            </a>
          </td>
          <td style="font-size:12px;color:var(--gray)"><?=$u['created_at']?></td>
          <td>
            <button class="btn-edit" onclick='openCoinsModal(<?=$u['id']?>, <?=json_encode($u['username'])?>)'>调整金币</button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <?php if ($pager['total_pages'] > 1): ?>
  <div class="pagination" style="margin-top:16px">
    <?php for ($i = 1; $i <= $pager['total_pages']; $i++): ?>
      <?php if ($i==$pager['page']): ?>
        <span class="active"><?=$i?></span>
      <?php else: ?>
        <a href="?page=<?=$i?>&kw=<?=urlencode($kw)?>"><?=$i?></a>
      <?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
  <div class="admin-footer">奖拍玩具机 管理后台</div>
</div>

<!-- 调整金币弹窗 -->
<div class="modal-overlay" id="coins-modal" style="display:none">
  <div class="admin-modal" style="max-width:380px">
    <h3>调整金币</h3>
    <p id="coins-user" style="color:var(--gray);font-size:13px;margin-bottom:16px"></p>
    <form method="POST">
      <input type="hidden" name="action" value="coins">
      <input type="hidden" name="uid" id="coins-uid">
      <div class="form-group">
        <label>变动金额（正数加，负数减）</label>
        <input type="number" name="amount" placeholder="如 100 或 -50" required>
      </div>
      <div class="form-group">
        <label>备注</label>
        <input type="text" name="remark" value="管理员调整" placeholder="说明原因">
      </div>
      <div style="display:flex;gap:10px;margin-top:16px">
        <button type="submit" class="btn-add" style="flex:2">确认</button>
        <button type="button" onclick="closeCoinsModal()" class="btn-sm" style="flex:1">取消</button>
      </div>
    </form>
  </div>
</div>
<script>
function openCoinsModal(uid, username) {
  document.getElementById('coins-uid').value = uid;
  document.getElementById('coins-user').textContent = '用户: @' + username + ' (ID:' + uid + ')';
  document.getElementById('coins-modal').style.display = 'flex';
}
function closeCoinsModal() { document.getElementById('coins-modal').style.display = 'none'; }
document.getElementById('coins-modal').addEventListener('click', function(e){ if(e.target===this) closeCoinsModal(); });
</script>
</body>
</html>
