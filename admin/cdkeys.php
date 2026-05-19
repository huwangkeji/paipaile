<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = db();
$msg = '';

// 批量生成卡密
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'generate') {
    $coins = (int)($_POST['coins'] ?? 100);
    $count = min((int)($_POST['count'] ?? 10), 200);
    $batch = trim($_POST['batch'] ?? date('Ymd'));

    if ($coins <= 0) { $msg = '面值必须大于0'; }
    elseif ($count <= 0) { $msg = '数量必须大于0'; }
    else {
        $generated = 0;
        for ($i = 0; $i < $count; $i++) {
            $cdkey = strtoupper(bin2hex(random_bytes(8)));
            try {
                $db->execute(
                    "INSERT INTO pp_cdkeys (cdkey, coins, batch) VALUES (?,?,?)",
                    [$cdkey, $coins, $batch]
                );
                $generated++;
            } catch (Exception $e) { /* 重复则跳过 */ }
        }
        header('Location: cdkeys.php?ok=' . $generated); exit;
    }
}

// 删除
if ($_GET['del'] ?? '') {
    $db->execute("DELETE FROM pp_cdkeys WHERE id=? AND status=0", [(int)$_GET['del']]);
    header('Location: cdkeys.php'); exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$pageSize = 20;
$statusFilter = $_GET['status'] ?? '';
$batchFilter  = trim($_GET['batch'] ?? '');

$where = '1=1';
$params = [];
if ($statusFilter !== '') { $where .= ' AND status=?'; $params[] = (int)$statusFilter; }
if ($batchFilter) { $where .= ' AND batch=?'; $params[] = $batchFilter; }

$total = $db->count("SELECT COUNT(*) FROM pp_cdkeys WHERE $where", $params);
$pager = paginate($total, $page, $pageSize);
$cdkeys = $db->fetchAll(
    "SELECT ck.*, u.username as used_username FROM pp_cdkeys ck
     LEFT JOIN pp_users u ON u.id = ck.used_by
     WHERE $where ORDER BY ck.id DESC LIMIT ? OFFSET ?",
    array_merge($params, [$pageSize, $pager['offset']])
);

// 批次列表
$batches = $db->fetchAll("SELECT DISTINCT batch FROM pp_cdkeys WHERE batch!='' ORDER BY batch DESC LIMIT 50");
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>卡密管理 - 后台</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="views/admin.css">
</head>
<body class="admin-body">
<?php include __DIR__ . '/views/sidebar.php'; ?>
<div class="admin-content">
  <div class="admin-header"><h1>💳 卡密管理</h1><a href="logout.php" class="btn-nav btn-logout">退出</a></div>

  <?php if (isset($_GET['ok'])): ?>
  <div class="form-success" style="margin-bottom:16px">成功生成 <?=(int)$_GET['ok']?> 张卡密！</div>
  <?php endif; ?>
  <?php if ($msg): ?>
  <div class="form-error" style="margin-bottom:16px"><?=htmlspecialchars($msg)?></div>
  <?php endif; ?>

  <!-- 生成表单 -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-title">批量生成卡密</div>
    <form method="POST" style="display:flex;gap:14px;align-items:flex-end;flex-wrap:wrap">
      <input type="hidden" name="action" value="generate">
      <div>
        <div style="font-size:12px;color:var(--gray);margin-bottom:4px">面值金币</div>
        <input type="number" name="coins" value="100" min="1" class="search-box" style="width:120px">
      </div>
      <div>
        <div style="font-size:12px;color:var(--gray);margin-bottom:4px">数量（最多200张）</div>
        <input type="number" name="count" value="10" min="1" max="200" class="search-box" style="width:120px">
      </div>
      <div>
        <div style="font-size:12px;color:var(--gray);margin-bottom:4px">批次标识</div>
        <input type="text" name="batch" value="<?=date('Ymd')?>" class="search-box" style="width:140px">
      </div>
      <button type="submit" class="btn-add">生 成</button>
    </form>
  </div>

  <!-- 筛选 -->
  <div class="table-actions">
    <a href="?status=&batch=" class="btn-sm">全部</a>
    <a href="?status=0" class="btn-sm" style="<?=$statusFilter==='0'?'border-color:var(--success);color:var(--success)':''?>">未使用</a>
    <a href="?status=1" class="btn-sm" style="<?=$statusFilter==='1'?'border-color:var(--gray);color:var(--gray)':''?>">已使用</a>
    <?php foreach ($batches as $b): ?>
    <a href="?batch=<?=urlencode($b['batch'])?>" class="btn-sm"
       style="<?=$batchFilter===$b['batch']?'border-color:var(--gold);color:var(--gold)':''?>">
      <?=htmlspecialchars($b['batch'])?>
    </a>
    <?php endforeach; ?>
    <button class="btn-sm" onclick="exportCdkeys()">📋 复制未使用</button>
  </div>

  <div class="card" style="padding:0;overflow:hidden">
    <table class="data-table">
      <thead><tr><th>卡密</th><th>面值</th><th>批次</th><th>状态</th><th>使用者</th><th>使用时间</th><th>操作</th></tr></thead>
      <tbody>
        <?php foreach ($cdkeys as $ck): ?>
        <tr>
          <td><code style="font-size:12px;color:var(--gold-light);letter-spacing:2px"><?=htmlspecialchars($ck['cdkey'])?></code></td>
          <td><b style="color:var(--gold)"><?=$ck['coins']?></b></td>
          <td style="font-size:12px;color:var(--gray)"><?=htmlspecialchars($ck['batch'])?></td>
          <td>
            <?= $ck['status'] == 0
                ? '<span class="badge badge-done">未使用</span>'
                : '<span class="badge" style="background:rgba(136,136,136,0.2);color:var(--gray)">已使用</span>'
            ?>
          </td>
          <td style="font-size:12px"><?=htmlspecialchars($ck['used_username'] ?? '-')?></td>
          <td style="font-size:12px;color:var(--gray)"><?=$ck['used_at'] ?? '-'?></td>
          <td>
            <?php if ($ck['status'] == 0): ?>
              <a href="?del=<?=$ck['id']?>" class="btn-danger" onclick="return confirm('删除该卡密？')">删除</a>
            <?php else: ?><span style="color:var(--gray);font-size:12px">-</span><?php endif; ?>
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
        <a href="?page=<?=$i?>&status=<?=$statusFilter?>&batch=<?=urlencode($batchFilter)?>"><?=$i?></a>
      <?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
  <div class="admin-footer">奖拍玩具机 管理后台</div>
</div>

<script>
function exportCdkeys() {
  // 收集当前页未使用的卡密
  var rows = document.querySelectorAll('tbody tr');
  var keys = [];
  rows.forEach(function(row) {
    var badge = row.querySelector('.badge-done');
    if (badge) {
      var code = row.querySelector('code');
      if (code) keys.push(code.textContent.trim());
    }
  });
  if (!keys.length) { alert('当前页没有未使用的卡密'); return; }
  var text = keys.join('\n');
  if (navigator.clipboard) {
    navigator.clipboard.writeText(text).then(function(){
      alert('已复制 ' + keys.length + ' 张卡密到剪贴板');
    });
  } else {
    var ta = document.createElement('textarea');
    ta.value = text;
    document.body.appendChild(ta);
    ta.select();
    document.execCommand('copy');
    document.body.removeChild(ta);
    alert('已复制 ' + keys.length + ' 张卡密');
  }
}
</script>
</body>
</html>
