<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = db();

// 处理订单状态
if ($_POST['action'] ?? '') {
    $id = (int)($_POST['id'] ?? 0);
    $act = $_POST['action'];
    if ($act === 'ship') {
        $trackingNo = trim($_POST['tracking_no'] ?? '');
        $remark     = trim($_POST['admin_remark'] ?? '');
        $db->execute(
            "UPDATE pp_exchange_records SET status=1, tracking_no=?, admin_remark=? WHERE id=?",
            [$trackingNo, $remark, $id]
        );
    } elseif ($act === 'done') {
        $db->execute("UPDATE pp_exchange_records SET status=2 WHERE id=?", [$id]);
    }
    header('Location: exchange.php?ok=1'); exit;
}

$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$pageSize = 15;

$where = '1=1';
$params = [];
if ($statusFilter !== '') { $where .= ' AND er.status=?'; $params[] = (int)$statusFilter; }

$total = $db->count("SELECT COUNT(*) FROM pp_exchange_records er WHERE $where", $params);
$pager = paginate($total, $page, $pageSize);

$records = $db->fetchAll(
    "SELECT er.*, u.username, u.nickname, p.name as prize_name, p.type as prize_type
     FROM pp_exchange_records er
     JOIN pp_users u ON u.id = er.user_id
     JOIN pp_prizes p ON p.id = er.prize_id
     WHERE $where
     ORDER BY er.id DESC
     LIMIT ? OFFSET ?",
    array_merge($params, [$pageSize, $pager['offset']])
);
$statusMap  = [0=>'待处理', 1=>'已发货', 2=>'已完成'];
$statusClass = [0=>'badge-pending', 1=>'badge-shipped', 2=>'badge-done'];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>兑换订单 - 后台</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="views/admin.css">
</head>
<body class="admin-body">
<?php include __DIR__ . '/views/sidebar.php'; ?>
<div class="admin-content">
  <div class="admin-header"><h1>📦 兑换订单</h1><a href="logout.php" class="btn-nav btn-logout">退出</a></div>

  <?php if (isset($_GET['ok'])): ?><div class="form-success" style="margin-bottom:16px">操作成功！</div><?php endif; ?>

  <div class="table-actions">
    <a href="?status=" class="btn-sm <?=$statusFilter===''?'active':''?>">全部</a>
    <a href="?status=0" class="btn-sm" style="<?=$statusFilter==='0'?'border-color:var(--orange);color:var(--orange)':''?>">待处理</a>
    <a href="?status=1" class="btn-sm" style="<?=$statusFilter==='1'?'border-color:#3498db;color:#3498db':''?>">已发货</a>
    <a href="?status=2" class="btn-sm" style="<?=$statusFilter==='2'?'border-color:var(--success);color:var(--success)':''?>">已完成</a>
  </div>

  <div class="card" style="padding:0;overflow:hidden">
    <table class="data-table">
      <thead>
        <tr><th>#</th><th>用户</th><th>奖品</th><th>状态</th><th>收货/账号信息</th><th>时间</th><th>操作</th></tr>
      </thead>
      <tbody>
        <?php foreach ($records as $r): ?>
        <tr>
          <td style="color:var(--gray)">#<?=$r['id']?></td>
          <td>
            <div style="font-weight:700"><?=htmlspecialchars($r['nickname']?:$r['username'])?></div>
            <div style="font-size:11px;color:var(--gray)">@<?=htmlspecialchars($r['username'])?></div>
          </td>
          <td>
            <b><?=htmlspecialchars($r['prize_name'])?></b>
            <span class="badge <?= $r['prize_type']==2?'badge-shipped':'badge-pending' ?>" style="margin-left:4px">
              <?=$r['prize_type']==2?'虚拟':'实物'?>
            </span>
          </td>
          <td>
            <span class="badge <?=$statusClass[$r['status']]?>"><?=$statusMap[$r['status']]?></span>
            <?php if ($r['tracking_no']): ?>
              <div style="font-size:11px;color:var(--gray);margin-top:3px">快递: <?=htmlspecialchars($r['tracking_no'])?></div>
            <?php endif; ?>
          </td>
          <td style="font-size:12px;color:var(--gray)">
            <?php if ($r['prize_type'] == 1): ?>
              <?=htmlspecialchars($r['realname'])?> <?=htmlspecialchars($r['phone'])?><br>
              <?=htmlspecialchars($r['province'])?><?=htmlspecialchars($r['city'])?><?=htmlspecialchars($r['district'])?><br>
              <?=htmlspecialchars($r['address'])?>
            <?php else: ?>
              <?=htmlspecialchars($r['remark'])?>
            <?php endif; ?>
          </td>
          <td style="font-size:12px;color:var(--gray)"><?=$r['created_at']?></td>
          <td>
            <?php if ($r['status'] == 0): ?>
              <button class="btn-edit" onclick='openShipModal(<?=json_encode(['id'=>$r['id'],'type'=>$r['prize_type']], JSON_UNESCAPED_UNICODE)?>)'>
                <?=$r['prize_type']==1?'发货':'已处理'?>
              </button>
            <?php elseif ($r['status'] == 1): ?>
              <form method="POST" style="display:inline">
                <input type="hidden" name="id" value="<?=$r['id']?>">
                <input type="hidden" name="action" value="done">
                <button type="submit" class="btn-sm">确认完成</button>
              </form>
            <?php else: ?>
              <span style="color:var(--gray);font-size:12px">已完成</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- 分页 -->
  <?php if ($pager['total_pages'] > 1): ?>
  <div class="pagination" style="margin-top:16px">
    <?php for ($i = 1; $i <= $pager['total_pages']; $i++): ?>
      <?php if ($i==$pager['page']): ?>
        <span class="active"><?=$i?></span>
      <?php else: ?>
        <a href="?page=<?=$i?>&status=<?=$statusFilter?>"><?=$i?></a>
      <?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
  <div class="admin-footer">奖拍玩具机 管理后台</div>
</div>

<!-- 发货弹窗 -->
<div class="modal-overlay" id="ship-modal" style="display:none">
  <div class="admin-modal">
    <h3 id="ship-title">处理订单</h3>
    <form method="POST">
      <input type="hidden" name="id" id="ship-id">
      <input type="hidden" name="action" value="ship">
      <div class="form-group" id="tracking-row">
        <label>快递单号（实物发货必填）</label>
        <input type="text" name="tracking_no" id="tracking-no" placeholder="顺丰/圆通等快递单号">
      </div>
      <div class="form-group">
        <label>管理员备注（可选）</label>
        <input type="text" name="admin_remark" placeholder="备注说明">
      </div>
      <div style="display:flex;gap:10px;margin-top:16px">
        <button type="submit" class="btn-add" style="flex:2">确认处理</button>
        <button type="button" onclick="closeShipModal()" class="btn-sm" style="flex:1">取消</button>
      </div>
    </form>
  </div>
</div>

<script>
function openShipModal(data) {
  document.getElementById('ship-id').value = data.id;
  document.getElementById('ship-title').textContent = data.type==1 ? '发货处理' : '虚拟商品处理';
  document.getElementById('tracking-row').style.display = data.type==1 ? '' : 'none';
  document.getElementById('ship-modal').style.display = 'flex';
}
function closeShipModal() { document.getElementById('ship-modal').style.display = 'none'; }
document.getElementById('ship-modal').addEventListener('click', function(e){ if(e.target===this) closeShipModal(); });
</script>
</body>
</html>
