<?php
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$db = db();
$msg = '';
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 处理POST请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = $_POST['action'] ?? '';

    if ($postAction === 'add') {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $type = (int)($_POST['type'] ?? 1);
        $status = (int)($_POST['status'] ?? 1);
        $sort_order = (int)($_POST['sort_order'] ?? 0);

        if (empty($title)) {
            $msg = '请输入公告标题';
        } else {
            $db->execute(
                "INSERT INTO pp_announcements (title, content, type, status, sort_order, created_at) VALUES (?, ?, ?, ?, ?, NOW())",
                [$title, $content, $type, $status, $sort_order]
            );
            header('Location: announcements.php?ok=1'); exit;
        }
    } elseif ($postAction === 'edit') {
        $editId = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $type = (int)($_POST['type'] ?? 1);
        $status = (int)($_POST['status'] ?? 1);
        $sort_order = (int)($_POST['sort_order'] ?? 0);

        if (empty($title) || $editId <= 0) {
            $msg = '请填写完整的公告信息';
        } else {
            $db->execute(
                "UPDATE pp_announcements SET title=?, content=?, type=?, status=?, sort_order=? WHERE id=?",
                [$title, $content, $type, $status, $sort_order, $editId]
            );
            header('Location: announcements.php?ok=2'); exit;
        }
    } elseif ($postAction === 'update_sort') {
        // 批量更新排序
        $sortData = $_POST['sort_order'] ?? [];
        foreach ($sortData as $annId => $order) {
            $annId = (int)$annId;
            $order = (int)$order;
            if ($annId > 0) {
                $db->execute("UPDATE pp_announcements SET sort_order=? WHERE id=?", [$order, $annId]);
            }
        }
        header('Location: announcements.php?ok=3'); exit;
    }
}

// 处理删除
if ($action === 'delete' && $id > 0) {
    $db->execute("DELETE FROM pp_announcements WHERE id=?", [$id]);
    header('Location: announcements.php?ok=4'); exit;
}

// 获取编辑数据
$editItem = null;
if ($action === 'edit' && $id > 0) {
    $editItem = $db->fetchOne("SELECT * FROM pp_announcements WHERE id=?", [$id]);
    if (!$editItem) {
        header('Location: announcements.php'); exit;
    }
}

// 获取列表数据
$announcements = $db->fetchAll("SELECT * FROM pp_announcements ORDER BY sort_order ASC, id DESC");

// 获取成功提示
$successMsg = '';
if (isset($_GET['ok'])) {
    $ok = (int)$_GET['ok'];
    $successMessages = [
        1 => '公告添加成功！',
        2 => '公告修改成功！',
        3 => '排序已更新！',
        4 => '公告已删除！'
    ];
    $successMsg = $successMessages[$ok] ?? '';
}

function getTypeName($type) {
    return $type == 2 ? '<span style="color:#e74c3c;font-weight:bold">重要</span>' : '<span style="color:#3498db">普通</span>';
}

function getStatusName($status) {
    return $status == 1 ? '<span style="color:#27ae60">显示</span>' : '<span style="color:#95a5a6">隐藏</span>';
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>公告管理 - 后台</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="views/admin.css">
</head>
<body class="admin-body">
<?php include __DIR__ . '/views/sidebar.php'; ?>
<div class="admin-content">
  <div class="admin-header">
    <h1>📢 公告管理</h1>
    <a href="logout.php" class="btn-nav btn-logout">退出</a>
  </div>

  <?php if ($successMsg): ?>
  <div class="form-success" style="margin-bottom:16px"><?=htmlspecialchars($successMsg)?></div>
  <?php endif; ?>

  <?php if ($msg && $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
  <div class="form-error" style="margin-bottom:16px"><?=htmlspecialchars($msg)?></div>
  <?php endif; ?>

  <?php if ($action === 'add'): ?>
  <!-- 新增表单 -->
  <div class="card">
    <div class="card-title">➕ 新增公告</div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="form-group">
        <label>公告标题 *</label>
        <input type="text" name="title" required placeholder="请输入公告标题">
      </div>
      <div class="form-group">
        <label>公告内容</label>
        <textarea name="content" rows="5" placeholder="请输入公告内容（支持多行）"></textarea>
      </div>
      <div class="form-group">
        <label>公告类型</label>
        <select name="type">
          <option value="1">普通</option>
          <option value="2">重要</option>
        </select>
      </div>
      <div class="form-group">
        <label>状态</label>
        <select name="status">
          <option value="1">显示</option>
          <option value="0">隐藏</option>
        </select>
      </div>
      <div class="form-group">
        <label>排序（数字越小越靠前）</label>
        <input type="number" name="sort_order" value="0" min="0">
      </div>
      <div style="margin-top:20px">
        <button type="submit" class="btn-primary">保 存</button>
        <a href="announcements.php" class="btn-secondary" style="margin-left:10px">取 消</a>
      </div>
    </form>
  </div>

  <?php elseif ($action === 'edit' && $editItem): ?>
  <!-- 编辑表单 -->
  <div class="card">
    <div class="card-title">✏️ 编辑公告</div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" value="<?=$editItem['id']?>">
      <div class="form-group">
        <label>公告标题 *</label>
        <input type="text" name="title" required value="<?=htmlspecialchars($editItem['title'])?>">
      </div>
      <div class="form-group">
        <label>公告内容</label>
        <textarea name="content" rows="5"><?=htmlspecialchars($editItem['content'])?></textarea>
      </div>
      <div class="form-group">
        <label>公告类型</label>
        <select name="type">
          <option value="1" <?=$editItem['type']==1?'selected':''?>>普通</option>
          <option value="2" <?=$editItem['type']==2?'selected':''?>>重要</option>
        </select>
      </div>
      <div class="form-group">
        <label>状态</label>
        <select name="status">
          <option value="1" <?=$editItem['status']==1?'selected':''?>>显示</option>
          <option value="0" <?=$editItem['status']==0?'selected':''?>>隐藏</option>
        </select>
      </div>
      <div class="form-group">
        <label>排序（数字越小越靠前）</label>
        <input type="number" name="sort_order" value="<?=$editItem['sort_order']?>" min="0">
      </div>
      <div style="margin-top:20px">
        <button type="submit" class="btn-primary">保 存</button>
        <a href="announcements.php" class="btn-secondary" style="margin-left:10px">取 消</a>
      </div>
    </form>
  </div>

  <?php else: ?>
  <!-- 列表页 -->
  <div class="card">
    <div class="card-title">📋 公告列表</div>
    <div style="margin-bottom:16px">
      <a href="announcements.php?action=add" class="btn-primary">➕ 新增公告</a>
    </div>

    <?php if (empty($announcements)): ?>
    <div style="text-align:center;padding:40px;color:var(--gray)">暂无公告，请点击上方按钮添加</div>
    <?php else: ?>
    <form method="POST" style="margin-bottom:20px">
      <input type="hidden" name="action" value="update_sort">
      <table class="data-table">
        <thead>
          <tr>
            <th style="width:50px">ID</th>
            <th>标题</th>
            <th style="width:80px">类型</th>
            <th style="width:80px">状态</th>
            <th style="width:120px">排序</th>
            <th style="width:180px">时间</th>
            <th style="width:140px">操作</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($announcements as $item): ?>
          <tr>
            <td><?=$item['id']?></td>
            <td>
              <strong><?=htmlspecialchars($item['title'])?></strong>
              <?php if ($item['content']): ?>
              <div style="font-size:12px;color:var(--gray);margin-top:4px;max-width:400px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                <?=htmlspecialchars($item['content'])?>
              </div>
              <?php endif; ?>
            </td>
            <td><?=getTypeName($item['type'])?></td>
            <td><?=getStatusName($item['status'])?></td>
            <td>
              <input type="number" name="sort_order[<?=$item['id']?>]" value="<?=$item['sort_order']?>" min="0" style="width:70px;padding:4px 8px">
            </td>
            <td><?=date('Y-m-d H:i', strtotime($item['created_at']))?></td>
            <td>
              <a href="announcements.php?action=edit&id=<?=$item['id']?>" class="btn-link">编辑</a>
              <a href="announcements.php?action=delete&id=<?=$item['id']?>" class="btn-link btn-danger" onclick="return confirm('确定要删除这条公告吗？')">删除</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div style="margin-top:16px">
        <button type="submit" class="btn-secondary">保存排序</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="admin-footer">奖拍玩具机 管理后台</div>
</div>
</body>
</html>
