<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();
$db = db();
$siteName = $db->getConfig('site_name') ?: '奖拍玩具机';
$msg = '';

// 删除
if ($_GET['del'] ?? '') {
    $db->execute("DELETE FROM pp_prizes WHERE id = ?", [(int)$_GET['del']]);
    header('Location: prizes.php?ok=del'); exit;
}

// 切换状态
if ($_GET['toggle'] ?? '') {
    $p = $db->fetchOne("SELECT status FROM pp_prizes WHERE id = ?", [(int)$_GET['toggle']]);
    if ($p) {
        $db->execute("UPDATE pp_prizes SET status = ? WHERE id = ?", [1 - $p['status'], (int)$_GET['toggle']]);
    }
    header('Location: prizes.php'); exit;
}

// 保存（新增/编辑）
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id          = (int)($_POST['id'] ?? 0);
    $name        = trim($_POST['name'] ?? '');
    $type        = (int)($_POST['type'] ?? 1);
    $probability = (float)($_POST['probability'] ?? 10);
    $stock       = (int)($_POST['stock'] ?? 99);
    $value       = trim($_POST['value'] ?? '');
    $sort        = (int)($_POST['sort'] ?? 0);
    $status      = (int)($_POST['status'] ?? 1);

    if (empty($name)) { $msg = '奖品名称不能为空'; }
    else {
        // 处理图片上传
        $image = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                $filename = uniqid('prize_') . '.' . $ext;
                $dest = UPLOAD_DIR . $filename;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                    $image = $filename;
                }
            }
        }

        if ($id) {
            // 编辑
            $setParts = "name=?, type=?, probability=?, stock=?, value=?, sort=?, status=?";
            $params   = [$name, $type, $probability, $stock, $value, $sort, $status];
            if ($image) { $setParts .= ', image=?'; $params[] = $image; }
            $params[] = $id;
            $db->execute("UPDATE pp_prizes SET $setParts WHERE id=?", $params);
            $msg = 'ok_edit';
        } else {
            $db->execute(
                "INSERT INTO pp_prizes (name, image, type, probability, stock, value, sort, status) VALUES (?,?,?,?,?,?,?,?)",
                [$name, $image, $type, $probability, $stock, $value, $sort, $status]
            );
            $msg = 'ok_add';
        }
        header('Location: prizes.php?ok=save'); exit;
    }
}

// 编辑数据
$editPrize = null;
if ($_GET['edit'] ?? '') {
    $editPrize = $db->fetchOne("SELECT * FROM pp_prizes WHERE id = ?", [(int)$_GET['edit']]);
}

$prizes = $db->fetchAll("SELECT * FROM pp_prizes ORDER BY sort ASC, id ASC");
// 计算概率总和
$totalProb = array_sum(array_column($prizes, 'probability'));
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>奖品管理 - 后台</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="views/admin.css">
</head>
<body class="admin-body">
<?php include __DIR__ . '/views/sidebar.php'; ?>
<div class="admin-content">
  <div class="admin-header">
    <h1>🎁 奖品管理</h1>
    <a href="logout.php" class="btn-nav btn-logout">退出</a>
  </div>

  <?php if (isset($_GET['ok'])): ?>
  <div class="form-success" style="margin-bottom:16px">操作成功！</div>
  <?php endif; ?>
  <?php if ($msg && $msg !== 'ok_add' && $msg !== 'ok_edit'): ?>
  <div class="form-error" style="margin-bottom:16px"><?=htmlspecialchars($msg)?></div>
  <?php endif; ?>

  <!-- 概率提示 -->
  <div style="margin-bottom:16px;padding:10px 14px;border-radius:8px;
              background:<?=abs($totalProb-100)<0.01?'rgba(46,204,113,0.1)':'rgba(255,107,0,0.1)'?>;
              border:1px solid <?=abs($totalProb-100)<0.01?'rgba(46,204,113,0.3)':'rgba(255,107,0,0.3)'?>;
              font-size:13px;color:<?=abs($totalProb-100)<0.01?'var(--success)':'var(--orange)'?>">
    当前概率总和: <b><?=number_format($totalProb,2)?>%</b>
    <?= abs($totalProb-100)<0.01 ? '✅ 正好100%' : '⚠️ 建议总和为100%' ?>
  </div>

  <div class="table-actions">
    <button class="btn-add" onclick="openModal()">+ 添加奖品</button>
  </div>

  <div class="card" style="padding:0;overflow:hidden">
    <table class="data-table">
      <thead>
        <tr>
          <th>图片</th><th>名称</th><th>类型</th><th>概率%</th>
          <th>库存</th><th>排序</th><th>状态</th><th>操作</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($prizes as $p): ?>
        <tr>
          <td>
            <?php if ($p['image']): ?>
              <img src="<?=htmlspecialchars(BASE_URL.'/uploads/prizes/'.$p['image'])?>"
                   style="width:48px;height:48px;object-fit:contain;border-radius:6px">
            <?php else: ?>
              <span style="font-size:28px">🎁</span>
            <?php endif; ?>
          </td>
          <td><b><?=htmlspecialchars($p['name'])?></b>
            <?php if ($p['value']): ?><div style="font-size:11px;color:var(--gray)"><?=htmlspecialchars($p['value'])?></div><?php endif; ?>
          </td>
          <td><?= $p['type']==2 ? '<span class="badge badge-shipped">虚拟</span>' : '<span class="badge badge-pending">实物</span>' ?></td>
          <td><b style="color:var(--gold)"><?=$p['probability']?>%</b></td>
          <td><?= $p['stock']==-1 ? '∞' : $p['stock'] ?></td>
          <td><?=$p['sort']?></td>
          <td>
            <a href="?toggle=<?=$p['id']?>" style="color:<?=$p['status']?'var(--success)':'var(--red)'?>">
              <?=$p['status']?'✅启用':'❌禁用'?>
            </a>
          </td>
          <td>
            <div style="display:flex;gap:6px">
              <button class="btn-edit" onclick='editPrize(<?=json_encode($p, JSON_UNESCAPED_UNICODE)?>)'>编辑</button>
              <a href="?del=<?=$p['id']?>" class="btn-danger"
                 onclick="return confirm('确认删除该奖品？')">删除</a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="admin-footer">奖拍玩具机 管理后台</div>
</div>

<!-- 添加/编辑弹窗 -->
<div class="modal-overlay" id="prize-modal" style="display:none">
  <div class="admin-modal">
    <h3 id="modal-title">添加奖品</h3>
    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="id" id="f-id" value="0">
      <div class="form-group">
        <label>奖品名称 *</label>
        <input type="text" name="name" id="f-name" placeholder="如：高达模型" required>
      </div>
      <div class="form-group">
        <label>奖品图片（可选）</label>
        <input type="file" name="image" id="f-image" accept="image/*" style="color:white">
        <div id="f-img-preview" style="margin-top:8px"></div>
      </div>
      <div class="form-group">
        <label>类型</label>
        <select name="type" id="f-type">
          <option value="1">实物奖品</option>
          <option value="2">虚拟奖品</option>
        </select>
      </div>
      <div class="form-group">
        <label>虚拟奖品说明（虚拟时填写）</label>
        <input type="text" name="value" id="f-value" placeholder="如：面值50元充值卡">
      </div>
      <div class="form-group">
        <label>中奖概率 % （所有奖品概率总和建议为100）</label>
        <input type="number" name="probability" id="f-probability" step="0.01" min="0.01" max="100" value="10">
      </div>
      <div class="form-group">
        <label>库存（-1表示无限）</label>
        <input type="number" name="stock" id="f-stock" value="99" min="-1">
      </div>
      <div class="form-group">
        <label>排序（数字越小越靠前）</label>
        <input type="number" name="sort" id="f-sort" value="0">
      </div>
      <div class="form-group">
        <label>状态</label>
        <select name="status" id="f-status">
          <option value="1">启用</option>
          <option value="0">禁用</option>
        </select>
      </div>
      <div style="display:flex;gap:10px;margin-top:20px">
        <button type="submit" class="btn-add" style="flex:2">保 存</button>
        <button type="button" onclick="closeModal()" class="btn-sm" style="flex:1">取消</button>
      </div>
    </form>
  </div>
</div>

<script>
function openModal(data) {
  document.getElementById('modal-title').textContent = '添加奖品';
  document.getElementById('f-id').value = 0;
  document.getElementById('f-name').value = '';
  document.getElementById('f-type').value = 1;
  document.getElementById('f-value').value = '';
  document.getElementById('f-probability').value = 10;
  document.getElementById('f-stock').value = 99;
  document.getElementById('f-sort').value = 0;
  document.getElementById('f-status').value = 1;
  document.getElementById('f-img-preview').innerHTML = '';
  document.getElementById('prize-modal').style.display = 'flex';
}
function editPrize(p) {
  document.getElementById('modal-title').textContent = '编辑奖品';
  document.getElementById('f-id').value = p.id;
  document.getElementById('f-name').value = p.name;
  document.getElementById('f-type').value = p.type;
  document.getElementById('f-value').value = p.value || '';
  document.getElementById('f-probability').value = p.probability;
  document.getElementById('f-stock').value = p.stock;
  document.getElementById('f-sort').value = p.sort;
  document.getElementById('f-status').value = p.status;
  if (p.image) {
    document.getElementById('f-img-preview').innerHTML =
      '<img src="<?=BASE_URL?>/uploads/prizes/' + p.image + '" style="max-width:80px;border-radius:6px">';
  } else {
    document.getElementById('f-img-preview').innerHTML = '';
  }
  document.getElementById('prize-modal').style.display = 'flex';
}
function closeModal() { document.getElementById('prize-modal').style.display = 'none'; }
document.getElementById('prize-modal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
</script>
</body>
</html>
