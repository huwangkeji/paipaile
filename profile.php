<?php
require_once __DIR__ . '/includes/functions.php';
$user = requireUserLogin();
$db = db();
$siteName = $db->getConfig('site_name') ?: '奖拍玩具机';
$cardSecretUrl = $db->getConfig('card_secret_url') ?: '';

// 中奖记录
$page = max(1, (int)($_GET['page'] ?? 1));
$pageSize = 10;
$total = $db->count(
    "SELECT COUNT(*) FROM pp_game_records WHERE user_id = ? AND status IN (1,2)",
    [$user['id']]
);
$pager = paginate($total, $page, $pageSize);
$records = $db->fetchAll(
    "SELECT gr.id, gr.cost_coins, gr.final_prize_id, gr.status, gr.created_at, gr.finished_at,
            p.name as prize_name, p.image as prize_image, p.type as prize_type,
            er.id as er_id, er.status as exchange_status, er.tracking_no,
            er.realname, er.phone, er.address, er.remark
     FROM pp_game_records gr
     LEFT JOIN pp_prizes p ON p.id = gr.final_prize_id
     LEFT JOIN pp_exchange_records er ON er.game_record_id = gr.id
     WHERE gr.user_id = ? AND gr.status IN (1,2)
     ORDER BY gr.id DESC
     LIMIT ? OFFSET ?",
    [$user['id'], $pageSize, $pager['offset']]
);

// 金币流水
$coinLogs = $db->fetchAll(
    "SELECT * FROM pp_coin_logs WHERE user_id = ? ORDER BY id DESC LIMIT 20",
    [$user['id']]
);
$coinTypeMap = [1=>'充值', 2=>'游戏消耗', 3=>'注册赠送', 4=>'卡密充值'];

// 获取显示中的公告
$announcements = $db->fetchAll(
    "SELECT * FROM pp_announcements WHERE status = 1 ORDER BY sort_order ASC, id DESC LIMIT 3"
);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>个人中心 - <?=htmlspecialchars($siteName)?></title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/game.css">
<style>
.profile-header {
  background: linear-gradient(135deg, rgba(255,107,0,0.15), rgba(155,89,182,0.1));
  border: 1px solid rgba(255,215,0,0.2);
  border-radius: 16px;
  padding: 24px;
  display: flex;
  align-items: center;
  gap: 20px;
  margin-bottom: 24px;
}
.avatar-circle {
  width: 64px; height: 64px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--orange), var(--gold));
  display: flex; align-items: center; justify-content: center;
  font-size: 28px;
  font-weight: 900;
  color: #1a0a00;
  flex-shrink: 0;
}
.profile-info h2 { font-size: 20px; margin-bottom: 6px; }
.profile-stats { display: flex; gap: 24px; margin-top: 10px; }
.stat-item { text-align: center; }
.stat-val { font-size: 22px; font-weight: 900; color: var(--gold); }
.stat-lab { font-size: 12px; color: var(--gray); margin-top: 2px; }
.tab-nav { display: flex; gap: 8px; margin-bottom: 20px; flex-wrap: wrap; }
.tab-btn {
  padding: 8px 20px; border-radius: 20px;
  font-size: 14px; border: 1px solid rgba(255,255,255,0.15);
  background: rgba(255,255,255,0.05); color: white; cursor: pointer;
}
.tab-btn.active { background: var(--orange); border-color: var(--orange); }
.tab-panel { display: none; }
.tab-panel.active { display: block; }
.exchange-actions a {
  display: inline-block;
  padding: 4px 12px;
  border-radius: 8px;
  font-size: 12px;
  background: rgba(255,215,0,0.1);
  border: 1px solid rgba(255,215,0,0.3);
  color: var(--gold);
  cursor: pointer;
}
.exchange-actions a:hover { background: rgba(255,215,0,0.2); }
.address-list { display: flex; flex-direction: column; gap: 12px; }
.address-item {
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 12px;
  padding: 16px;
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
}
.address-info { flex: 1; min-width: 0; }
.address-name { font-size: 14px; font-weight: 700; margin-bottom: 6px; }
.address-detail { font-size: 13px; color: var(--gray); line-height: 1.5; }
.address-actions { display: flex; gap: 8px; flex-shrink: 0; }
.address-actions button {
  padding: 5px 12px;
  border-radius: 8px;
  font-size: 12px;
  border: 1px solid rgba(255,255,255,0.15);
  background: rgba(255,255,255,0.06);
  color: var(--white);
  cursor: pointer;
  white-space: nowrap;
}
.address-actions button:hover { background: rgba(255,255,255,0.12); }
@media (max-width: 500px) {
  .address-item { flex-direction: column; }
  .address-actions { width: 100%; justify-content: flex-end; }
}
/* 地址弹窗专用样式 */
.modal-address-box {
  background: linear-gradient(135deg, #1a0a00, #2a1800);
  border: 2px solid rgba(255,215,0,0.3);
  border-radius: 20px;
  padding: 28px 24px;
  max-width: 420px;
  width: 100%;
  max-height: 85vh;
  overflow-y: auto;
  box-shadow: 0 0 40px rgba(0,0,0,0.6);
  position: relative;
  z-index: 2001;
}
.modal-address-box h3 {
  font-size: 18px;
  color: var(--gold);
  margin-bottom: 20px;
  text-align: center;
  letter-spacing: 2px;
}
.modal-address-box .form-group { margin-bottom: 14px; }
.modal-address-box .form-group label {
  display: block;
  font-size: 13px;
  color: var(--gray);
  margin-bottom: 5px;
}
.modal-address-box .form-group input,
.modal-address-box .form-group textarea {
  width: 100%;
  padding: 10px 12px;
  border-radius: 8px;
  background: rgba(255,255,255,0.08);
  border: 1px solid rgba(255,255,255,0.1);
  color: white;
  font-size: 14px;
  font-family: inherit;
}
.modal-address-box .form-group input:focus,
.modal-address-box .form-group textarea:focus {
  outline: none;
  border-color: var(--gold-dark);
}
.modal-address-box .form-group textarea {
  resize: vertical;
  min-height: 60px;
}
.modal-address-box input[type="checkbox"] {
  width: 18px !important;
  height: 18px;
  accent-color: var(--orange);
}
.modal-address-box .modal-actions {
  display: flex;
  gap: 12px;
  margin-top: 20px;
}
.modal-address-box .modal-actions .btn-submit-exchange,
.modal-address-box .modal-actions .btn-cancel {
  flex: 1;
  padding: 14px 0;
  border-radius: 12px;
  font-size: 16px;
  font-weight: 700;
  border: none;
  cursor: pointer;
  transition: all 0.2s;
  letter-spacing: 2px;
}
.modal-address-box .modal-actions .btn-submit-exchange {
  background: linear-gradient(135deg, var(--orange), #ff8c00);
  color: #1a0a00;
  box-shadow: 0 4px 15px rgba(255,107,0,0.3);
}
.modal-address-box .modal-actions .btn-submit-exchange:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(255,107,0,0.5);
}
.modal-address-box .modal-actions .btn-cancel {
  background: rgba(255,255,255,0.08);
  color: var(--gray);
  border: 1px solid rgba(255,255,255,0.15);
}
.modal-address-box .modal-actions .btn-cancel:hover {
  background: rgba(255,255,255,0.15);
  color: white;
}
</style>
</head>
<body>
<header class="top-bar">
  <div class="top-bar-inner">
    <div class="logo">
      <span class="logo-icon">🎮</span>
      <span class="logo-text"><?=htmlspecialchars($siteName)?></span>
    </div>
    <div class="top-actions">
      <span class="coin-badge">🪙 <b><?=$user['coins']?></b></span>
      <a href="index.php" class="btn-nav">← 去玩游戏</a>
      <a href="api/user.php?action=logout" class="btn-nav btn-logout" onclick="return confirm('确认退出？')">退出</a>
    </div>
  </div>
</header>

<div class="page-container">
  <!-- 用户信息头 -->
  <div class="profile-header">
    <div class="avatar-circle"><?=mb_substr($user['nickname'] ?: $user['username'], 0, 1)?></div>
    <div class="profile-info">
      <h2><?=htmlspecialchars($user['nickname'] ?: $user['username'])?></h2>
      <div style="color:var(--gray);font-size:13px">@<?=htmlspecialchars($user['username'])?></div>
      <div class="profile-stats">
        <div class="stat-item">
          <div class="stat-val"><?=$user['coins']?></div>
          <div class="stat-lab">金币余额</div>
        </div>
        <div class="stat-item">
          <div class="stat-val"><?=$user['total_wins']?></div>
          <div class="stat-lab">累计获奖</div>
        </div>
      </div>
    </div>
  </div>

  <!-- 公告区块 -->
  <?php if (!empty($announcements)): ?>
  <div class="announcement-section">
    <div class="ann-section-inner">
      <?php foreach ($announcements as $ann): ?>
      <div class="announcement-item<?=$ann['type']==2?' important':''?>">
        <span class="ann-icon"><?=$ann['type']==2?'🔔':'📢'?></span>
        <div class="ann-body">
          <div class="ann-title"><?=htmlspecialchars($ann['title'])?></div>
          <div class="ann-content"><?=nl2br(htmlspecialchars($ann['content']))?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- 快捷操作按钮 -->
  <div class="tab-nav">
    <button class="tab-btn active" onclick="switchTab('wins')">🏆 中奖记录</button>
    <button class="tab-btn" onclick="switchTab('coins')">🪙 金币流水</button>
    <button class="tab-btn" onclick="switchTab('cdkey')" id="tab-cdkey">💳 卡密充值</button>
    <button class="tab-btn" onclick="switchTab('address')" id="tab-address">📍 收货地址</button>
    <?php if ($cardSecretUrl): ?>
    <a href="<?=htmlspecialchars($cardSecretUrl)?>" target="_blank" class="tab-btn" style="text-decoration:none">🛒 购买卡密</a>
    <?php endif; ?>
    <a href="https://github.com/huwangkeji" target="_blank" class="tab-btn" style="text-decoration:none">ℹ️ 关于程序</a>
  </div>

  <!-- 中奖记录 -->
  <div class="tab-panel active" id="panel-wins">
    <div class="card">
      <div class="card-title">🏆 中奖记录</div>
      <?php if (empty($records)): ?>
        <div style="text-align:center;padding:40px;color:var(--gray)">
          还没有中奖记录，<a href="index.php" style="color:var(--gold)">去玩游戏</a>
        </div>
      <?php else: ?>
      <table class="data-table">
        <thead>
          <tr>
            <th>奖品</th>
            <th>类型</th>
            <th>获奖时间</th>
            <th>兑换状态</th>
            <th>操作</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($records as $r): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:8px">
                <?php if ($r['prize_image']): ?>
                  <img src="<?=htmlspecialchars(BASE_URL.'/uploads/prizes/'.$r['prize_image'])?>" style="width:40px;height:40px;object-fit:contain;border-radius:6px">
                <?php else: ?>
                  <span style="font-size:28px">🎁</span>
                <?php endif; ?>
                <span><?=htmlspecialchars($r['prize_name'] ?? '未知')?></span>
              </div>
            </td>
            <td><?= $r['prize_type'] == 2 ? '<span class="badge badge-shipped">虚拟</span>' : '<span class="badge badge-pending">实物</span>' ?></td>
            <td style="font-size:12px;color:var(--gray)"><?=htmlspecialchars($r['finished_at'] ?? $r['created_at'])?></td>
            <td>
              <?php
              if ($r['status'] == 1 && !$r['er_id']):
              ?>
                <span class="badge badge-pending">待兑换</span>
              <?php elseif ($r['er_id']): ?>
                <?php
                $esMap = [0=>'待处理', 1=>'已发货', 2=>'已完成'];
                $esClass = [0=>'badge-pending', 1=>'badge-shipped', 2=>'badge-done'];
                $es = $r['exchange_status'] ?? 0;
                ?>
                <span class="badge <?=$esClass[$es]?>"><?=$esMap[$es]?></span>
                <?php if ($r['tracking_no']): ?>
                  <div style="font-size:11px;color:var(--gray);margin-top:2px">单号: <?=htmlspecialchars($r['tracking_no'])?></div>
                <?php endif; ?>
              <?php endif; ?>
            </td>
            <td class="exchange-actions">
              <?php if ($r['status'] == 1 && !$r['er_id']): ?>
                <a onclick="openExchange(<?=$r['id']?>, <?=$r['prize_type']?>)">立即兑换</a>
              <?php else: ?>
                <span style="color:var(--gray);font-size:12px">-</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <!-- 分页 -->
      <?php if ($pager['total_pages'] > 1): ?>
      <div class="pagination">
        <?php for ($i = 1; $i <= $pager['total_pages']; $i++): ?>
          <?php if ($i == $pager['page']): ?>
            <span class="active"><?=$i?></span>
          <?php else: ?>
            <a href="?page=<?=$i?>#wins"><?=$i?></a>
          <?php endif; ?>
        <?php endfor; ?>
      </div>
      <?php endif; ?>

      <?php endif; ?>
    </div>
  </div>

  <!-- 金币流水 -->
  <div class="tab-panel" id="panel-coins">
    <div class="card">
      <div class="card-title">🪙 金币流水（最近20条）</div>
      <?php if (empty($coinLogs)): ?>
        <div style="text-align:center;padding:40px;color:var(--gray)">暂无记录</div>
      <?php else: ?>
      <table class="data-table">
        <thead><tr><th>类型</th><th>变动</th><th>余额</th><th>备注</th><th>时间</th></tr></thead>
        <tbody>
          <?php foreach ($coinLogs as $log): ?>
          <tr>
            <td><?=$coinTypeMap[$log['type']] ?? '其他'?></td>
            <td style="color:<?=$log['amount']>0?'var(--success)':'var(--red)'?>;font-weight:700">
              <?=$log['amount']>0?'+':''?><?=$log['amount']?>
            </td>
            <td style="color:var(--gold)"><?=$log['balance']?></td>
            <td style="color:var(--gray);font-size:12px"><?=htmlspecialchars($log['remark'])?></td>
            <td style="font-size:12px;color:var(--gray)"><?=$log['created_at']?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </div>

  <!-- 卡密充值 -->
  <div class="tab-panel" id="panel-cdkey">
    <div class="card" id="cdkey">
      <div class="card-title">💳 卡密充值</div>
      <div style="max-width:400px">
        <div id="cdkey-msg"></div>
        <div class="form-group">
          <label>输入卡密</label>
          <input type="text" id="cdkey-input" placeholder="请输入16-32位卡密" style="text-transform:uppercase">
        </div>
        <button class="btn-primary-large" onclick="submitCdkey()">立即充值</button>
      </div>
    </div>
  </div>

  <!-- 收货地址 -->
  <div class="tab-panel" id="panel-address">
    <div class="card">
      <div class="card-title">📍 我的收货地址</div>
      <div id="address-list" style="margin-bottom:16px"></div>
      <button class="btn-primary-large" onclick="openAddressForm()" style="max-width:200px">+ 添加新地址</button>
    </div>
  </div>
</div>

<!-- 地址编辑弹窗 -->
<div class="modal-overlay" id="modal-address" style="display:none;z-index:2000">
  <div class="modal-address-box">
    <h3 id="addr-form-title">添加地址</h3>
    <input type="hidden" id="addr-id">
    <div class="form-group"><label>收件人姓名 *</label><input type="text" id="addr-realname" placeholder="真实姓名"></div>
    <div class="form-group"><label>手机号 *</label><input type="tel" id="addr-phone" placeholder="11位手机号"></div>
    <div class="form-group"><label>省份</label><input type="text" id="addr-province" placeholder="省份"></div>
    <div class="form-group"><label>城市</label><input type="text" id="addr-city" placeholder="城市"></div>
    <div class="form-group"><label>区县</label><input type="text" id="addr-district" placeholder="区县"></div>
    <div class="form-group"><label>详细地址 *</label><textarea id="addr-address" placeholder="街道、门牌号等详细地址"></textarea></div>
    <div class="form-group" style="display:flex;align-items:center;gap:8px">
      <input type="checkbox" id="addr-is-default" style="width:auto">
      <label for="addr-is-default" style="margin-bottom:0">设为默认地址</label>
    </div>
    <div class="modal-actions">
      <button class="btn-submit-exchange" onclick="saveAddress()">保存</button>
      <button class="btn-cancel" onclick="closeAddressModal()">取消</button>
    </div>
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

<script>
var API_URL = '<?=BASE_URL?>/api/user.php';
var currentRecordId = null;
var currentPrizeType = null;

function switchTab(name) {
  document.querySelectorAll('.tab-panel').forEach(function(p){ p.classList.remove('active'); });
  document.querySelectorAll('.tab-btn').forEach(function(b){ b.classList.remove('active'); });
  document.getElementById('panel-' + name).classList.add('active');
  event.target.classList.add('active');
  if (name === 'cdkey') window.location.hash = '#cdkey';
  if (name === 'address') loadAddressList();
}

// 自动切到卡密tab
if (window.location.hash === '#cdkey') {
  setTimeout(function(){
    document.querySelectorAll('.tab-btn').forEach(function(b){ b.classList.remove('active'); });
    document.querySelectorAll('.tab-panel').forEach(function(p){ p.classList.remove('active'); });
    document.getElementById('panel-cdkey').classList.add('active');
    document.getElementById('tab-cdkey').classList.add('active');
  }, 100);
}

function submitCdkey() {
  var cdkey = document.getElementById('cdkey-input').value.trim().toUpperCase();
  var msg = document.getElementById('cdkey-msg');
  if (!cdkey) { setMsg2(msg, '请输入卡密', 'error'); return; }

  var btn = document.querySelector('#panel-cdkey .btn-primary-large');
  btn.disabled = true; btn.textContent = '充值中...';

  postApi(API_URL + '?action=cdkey', {cdkey: cdkey}, function(res) {
    btn.disabled = false; btn.textContent = '立即充值';
    if (res.code === 200) {
      setMsg2(msg, res.msg, 'success');
      document.getElementById('cdkey-input').value = '';
      // 更新金币显示
      if (res.data && res.data.coins !== undefined) {
        document.querySelector('.coin-badge b').textContent = res.data.coins;
        document.querySelector('.stat-val').textContent = res.data.coins;
      }
    } else {
      setMsg2(msg, res.msg, 'error');
    }
  });
}

function openExchange(recordId, prizeType) {
  currentRecordId = recordId;
  currentPrizeType = prizeType;
  var html = '';
  if (prizeType == 1) {
    html = '<div class="exchange-row" id="addr-select-row"><div style="color:var(--gray);font-size:13px;padding:10px 0">正在加载地址...</div></div>' +
           '<div class="exchange-row"><label>收件人姓名 *</label><input type="text" id="ex-realname" placeholder="真实姓名"></div>' +
           '<div class="exchange-row"><label>手机号 *</label><input type="tel" id="ex-phone" placeholder="11位手机号"></div>' +
           '<div class="exchange-row"><label>省市区</label><input type="text" id="ex-province" placeholder="省份"></div>' +
           '<div class="exchange-row"><label>城市</label><input type="text" id="ex-city" placeholder="城市"></div>' +
           '<div class="exchange-row"><label>详细地址 *</label><textarea id="ex-address" placeholder="详细地址"></textarea></div>';
    document.getElementById('exchange-form-content').innerHTML = html;
    document.getElementById('modal-exchange').style.display = 'flex';
    loadAddressForExchange();
  } else {
    html = '<div class="exchange-row"><label>账号/备注 *（充值账号信息）</label><textarea id="ex-remark" placeholder="请填写充值账号/ID等信息"></textarea></div>';
    document.getElementById('exchange-form-content').innerHTML = html;
    document.getElementById('modal-exchange').style.display = 'flex';
  }
}

function loadAddressForExchange() {
  postApi(API_URL + '?action=addr_list', {}, function(res) {
    var row = document.getElementById('addr-select-row');
    if (!row) return;
    if (res.code !== 200 || !res.data || !res.data.list || res.data.list.length === 0) {
      row.innerHTML = '<div style="font-size:12px;color:var(--gray);padding:10px 0">暂无保存的地址，请手动填写下方表单</div>';
      return;
    }
    var html = '<label style="font-size:13px;color:var(--gray);display:block;margin-bottom:6px">选择已有地址</label>' +
      '<select id="addr-selector" onchange="fillAddressFromSelect()">' +
      '<option value="">-- 请选择地址 --</option>';
    res.data.list.forEach(function(addr) {
      var label = addr.realname + ' · ' + addr.phone;
      var defaultMark = addr.is_default == 1 ? ' [默认]' : '';
      html += '<option value="' + addr.id + '" data-addr="' + escHtml(JSON.stringify(addr)) + '">' + escHtml(label + defaultMark) + '</option>';
    });
    html += '</select>';
    row.innerHTML = html;
  });
}

function fillAddressFromSelect() {
  var sel = document.getElementById('addr-selector');
  if (!sel || !sel.value) return;
  var opt = sel.options[sel.selectedIndex];
  var addrStr = opt.getAttribute('data-addr');
  if (!addrStr) return;
  try {
    var addr = JSON.parse(addrStr);
    document.getElementById('ex-realname').value = addr.realname || '';
    document.getElementById('ex-phone').value = addr.phone || '';
    document.getElementById('ex-province').value = addr.province || '';
    document.getElementById('ex-city').value = addr.city || '';
    document.getElementById('ex-address').value = addr.address || '';
  } catch(e) {}
}

function closeExchangeModal() {
  document.getElementById('modal-exchange').style.display = 'none';
}

function submitExchange() {
  var data = { game_record_id: currentRecordId };
  if (currentPrizeType == 1) {
    data.realname = val('ex-realname');
    data.phone    = val('ex-phone');
    data.province = val('ex-province');
    data.city     = val('ex-city');
    data.address  = val('ex-address');
    if (!data.realname || !data.phone || !data.address) { alert('请填写必填项'); return; }
  } else {
    data.remark = val('ex-remark');
    if (!data.remark) { alert('请填写账号信息'); return; }
  }
  postApi(API_URL + '?action=exchange', data, function(res) {
    if (res.code === 200) {
      closeExchangeModal();
      alert('兑换成功！请等待处理');
      location.reload();
    } else {
      alert(res.msg);
    }
  });
}

function val(id) {
  var el = document.getElementById(id);
  return el ? el.value.trim() : '';
}

function setMsg2(el, msg, type) {
  el.textContent = msg;
  el.className = type === 'error' ? 'form-error' : 'form-success';
}

// ===== 地址管理 =====
function loadAddressList() {
  postApi(API_URL + '?action=addr_list', {}, function(res) {
    var container = document.getElementById('address-list');
    if (res.code !== 200 || !res.data || !res.data.list || res.data.list.length === 0) {
      container.innerHTML = '<div style="text-align:center;padding:30px;color:var(--gray)">暂无收货地址，点击下方按钮添加</div>';
      return;
    }
    var html = '<div class="address-list">';
    res.data.list.forEach(function(addr) {
      var defaultBadge = addr.is_default == 1 ? '<span class="badge badge-done" style="margin-left:8px">默认</span>' : '';
      html += '<div class="address-item" data-id="' + addr.id + '">' +
        '<div class="address-info">' +
          '<div class="address-name">' + escHtml(addr.realname) + ' ' + escHtml(addr.phone) + defaultBadge + '</div>' +
          '<div class="address-detail">' + escHtml((addr.province || '') + (addr.city || '') + (addr.district || '') + addr.address) + '</div>' +
        '</div>' +
        '<div class="address-actions">' +
          '<button onclick="editAddress(' + addr.id + ',' + escJson(addr) + ')">编辑</button>' +
          '<button onclick="deleteAddress(' + addr.id + ')">删除</button>' +
          (addr.is_default == 1 ? '' : '<button onclick="setDefaultAddress(' + addr.id + ')">设为默认</button>') +
        '</div>' +
      '</div>';
    });
    html += '</div>';
    container.innerHTML = html;
  });
}

function escJson(obj) {
  return JSON.stringify(obj).replace(/"/g, '&quot;');
}

function openAddressForm() {
  document.getElementById('addr-form-title').textContent = '添加地址';
  document.getElementById('addr-id').value = '';
  document.getElementById('addr-realname').value = '';
  document.getElementById('addr-phone').value = '';
  document.getElementById('addr-province').value = '';
  document.getElementById('addr-city').value = '';
  document.getElementById('addr-district').value = '';
  document.getElementById('addr-address').value = '';
  document.getElementById('addr-is-default').checked = false;
  document.getElementById('modal-address').style.display = 'flex';
}

function editAddress(id, addr) {
  document.getElementById('addr-form-title').textContent = '编辑地址';
  document.getElementById('addr-id').value = addr.id;
  document.getElementById('addr-realname').value = addr.realname || '';
  document.getElementById('addr-phone').value = addr.phone || '';
  document.getElementById('addr-province').value = addr.province || '';
  document.getElementById('addr-city').value = addr.city || '';
  document.getElementById('addr-district').value = addr.district || '';
  document.getElementById('addr-address').value = addr.address || '';
  document.getElementById('addr-is-default').checked = addr.is_default == 1;
  document.getElementById('modal-address').style.display = 'flex';
}

function closeAddressModal() {
  document.getElementById('modal-address').style.display = 'none';
}

function saveAddress() {
  var data = {
    id: document.getElementById('addr-id').value,
    realname: document.getElementById('addr-realname').value.trim(),
    phone: document.getElementById('addr-phone').value.trim(),
    province: document.getElementById('addr-province').value.trim(),
    city: document.getElementById('addr-city').value.trim(),
    district: document.getElementById('addr-district').value.trim(),
    address: document.getElementById('addr-address').value.trim(),
    is_default: document.getElementById('addr-is-default').checked ? 1 : 0
  };
  if (!data.realname || !data.phone || !data.address) { alert('请填写必填项'); return; }
  postApi(API_URL + '?action=addr_save', data, function(res) {
    if (res.code === 200) {
      closeAddressModal();
      loadAddressList();
    } else {
      alert(res.msg || '保存失败');
    }
  }, function() {
    alert('网络错误，请检查网络连接');
  });
}

function deleteAddress(id) {
  if (!confirm('确认删除该地址？')) return;
  postApi(API_URL + '?action=addr_del', {id: id}, function(res) {
    if (res.code === 200) loadAddressList();
    else alert(res.msg);
  });
}

function setDefaultAddress(id) {
  postApi(API_URL + '?action=addr_default', {id: id}, function(res) {
    if (res.code === 200) loadAddressList();
    else alert(res.msg);
  });
}

function escHtml(str) {
  return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function postApi(url, data, cb, errCb) {
  var xhr = new XMLHttpRequest();
  xhr.open('POST', url, true);
  xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
  xhr.onreadystatechange = function() {
    if (xhr.readyState === 4) {
      if (xhr.status === 0) {
        if (errCb) errCb(); else cb({code:500,msg:'网络错误'});
        return;
      }
      try { cb(JSON.parse(xhr.responseText)); } catch(e) { cb({code:500,msg:'网络错误'}); }
    }
  };
  var params = Object.keys(data).map(function(k){ return encodeURIComponent(k)+'='+encodeURIComponent(data[k]); }).join('&');
  xhr.send(params);
}
</script>
</body>
</html>
