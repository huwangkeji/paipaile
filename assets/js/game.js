/**
 * 奖拍玩具机 - 核心游戏JS
 * 游戏流程：开始 -> 灯光转动 -> 拍(锁定) x3 -> 选择 -> 获奖
 */

// ======== 状态 ========
var G = {
  sessionToken:  null,
  grid:          [],       // 格子数组
  gridCount:     9,
  lockedIds:     [],       // 已锁定的格子索引
  currentIdx:    0,        // 灯光当前位置
  isRunning:     false,    // 灯光是否转动
  isPaiPhase:    false,    // 是否在拍阶段
  isSelectPhase: false,    // 是否在最终选择阶段
  lightTimer:    null,     // 灯光定时器
  lightSpeed:    120,      // 当前灯光速度
  finalPrize:    null,     // 最终获奖
  gameRecordId:  null,
  isPaiBusy:     false,    // 防抖
  // 速度区间: [初始, 第1拍后, 第2拍后, 第3拍后], 每个元素 "min-max"
  speedRanges:   ['10-50','20-80','30-120','50-200'],
};

// 默认奖品emoji（无图片时的锁定预览用）
var PRIZE_EMOJIS = ['🎁','🧸','🎀','🏆','🎮','💎','🎪','🎯','🌟','🦄','🐉','🎠'];

// ======== 初始化 ========
document.addEventListener('DOMContentLoaded', function() {
  createToast();
  // 不自动开始，等用户点击
});

function createToast() {
  var t = document.getElementById('toast');
  if (!t) {
    t = document.createElement('div');
    t.id = 'toast';
    document.body.appendChild(t);
  }
}

function showToast(msg, type, duration) {
  var t = document.getElementById('toast');
  if (!t) return;
  t.textContent = msg;
  t.className = 'show ' + (type || '');
  clearTimeout(window._toastTimer);
  window._toastTimer = setTimeout(function() {
    t.className = '';
  }, duration || 2500);
}

// ======== 渲染格子 ========
function renderGrid(grid, lockedIds) {
  var container = document.getElementById('grid-container');
  // 清除占位或旧内容
  container.innerHTML = '';
  G.grid = grid;
  G.gridCount = grid.length;

  // 根据格子数量自动调整列数
  var cols = 3;
  if (grid.length >= 10) cols = 4;
  if (grid.length >= 17) cols = 5;
  if (grid.length >= 26) cols = 6;
  container.setAttribute('data-cols', cols);

  for (var i = 0; i < grid.length; i++) {
    var p = grid[i];
    var cell = document.createElement('div');
    cell.className = 'grid-cell';
    cell.id = 'cell-' + i;
    cell.dataset.index = i;

    // 图片或默认礼物图标
    if (p.image) {
      cell.innerHTML = '<img class="cell-img" src="' + escHtml(p.image_url || p.image) + '" alt="">' +
        '<span class="cell-name">' + escHtml(p.name) + '</span>';
    } else {
      cell.innerHTML = '<span class="cell-emoji">🎁</span>' +
        '<span class="cell-name">' + escHtml(p.name) + '</span>';
    }

    // 类型标签
    var typeBadge = document.createElement('span');
    typeBadge.className = 'cell-type-badge';
    typeBadge.textContent = p.type == 2 ? '虚拟' : '实物';
    cell.appendChild(typeBadge);

    container.appendChild(cell);
  }

  // 恢复锁定状态
  if (lockedIds && lockedIds.length) {
    lockedIds.forEach(function(idx) {
      lockCellUI(parseInt(idx), true);
    });
  }
}

// ======== 点击开始游戏 ========
function gameStart() {
  if (!IS_LOGGED_IN) {
    window.location.href = LOGIN_URL;
    return;
  }
  if (G.isRunning) return;

  var btnStart = document.getElementById('btn-start');
  btnStart.disabled = true;
  setHint('正在投币...', 'gold');

  ajaxPost(API_URL + '?action=start', {}, function(res) {
    if (res.code !== 200) {
      showToast(res.msg, 'error');
      setHint(res.msg, 'red');
      btnStart.disabled = false;
      return;
    }
    var d = res.data;
    G.sessionToken = d.session_token;
    G.lockedIds    = (d.locked_ids || []).map(Number);
    // 速度区间：后端格式 "min1-max1,min2-max2,..." -> JS数组
    if (d.light_speed_ranges && d.light_speed_ranges.length === 4) {
      G.speedRanges = d.light_speed_ranges;
    }

    // 更新金币显示
    updateCoinsUI(d.coins);

    // 渲染格子（附加image_url）
    var grid = d.grid;
    grid.forEach(function(p) {
      if (p.image) p.image_url = BASE_URL + '/uploads/prizes/' + p.image;
    });

    renderGrid(grid, G.lockedIds);
    resetLockedPreview();

    // 恢复已锁定的预览
    G.lockedIds.forEach(function(idx) {
      updateLockedPreview(G.lockedIds.length - 1, G.grid[idx], idx);
    });

    // 更新拍次点
    updateLockDots();

    if (G.lockedIds.length < 3) {
      // 开始转动（使用后台配置的灯光速度）
      G.isPaiPhase = true;
      G.isSelectPhase = false;
      showPaiBtn();
      startLight(d.light_speed || randFromRange(G.speedRanges[0]));
      setHint('灯光已启动，看准目标快速按"拍"！', 'gold');
      playSound('audio-start');
    } else {
      // 已拍3次，直接进入选择
      enterSelectModeFromData(G.lockedIds);
    }
  });
}

// ======== 灯光控制 ========
function startLight(speed) {
  G.isRunning = true;
  // 使用后台配置的速度，或随机生成 10~200
  G.baseLightSpeed = speed || randInt(10, 200);
  G.lightSpeed = G.baseLightSpeed;
  G.paiCount = 0; // 记录已拍次数，每次拍后随机换速
  tickLight();
}

function randInt(min, max) {
  return Math.floor(Math.random() * (max - min + 1)) + min;
}

// 从 "min-max" 区间字符串中随机取一个速度值
function randFromRange(rangeStr) {
  var parts = (rangeStr || '10-50').split('-');
  var min = parseInt(parts[0], 10) || 10;
  var max = parseInt(parts[1], 10) || 50;
  return randInt(min, max);
}

// 根据当前已拍次数（lockedIds.length）获取对应区间的随机速度
function speedForNextTap() {
  var idx = Math.min(G.lockedIds.length, 3); // 0=初始, 1=第1拍后, 2=第2拍后, 3=第3拍后
  return randFromRange(G.speedRanges[idx]);
}

function tickLight() {
  if (!G.isRunning) return;
  moveLight();
  G.lightTimer = setTimeout(tickLight, G.lightSpeed);
}

function moveLight() {
  // 移除上一个激活
  var prev = document.getElementById('cell-' + G.currentIdx);
  if (prev) {
    prev.classList.remove('active');
    if (G.lockedIds.indexOf(G.currentIdx) < 0) {
      prev.classList.remove('dim');
    }
  }

  // 下一个格子（跳过已锁定的仍然移动）
  G.currentIdx = (G.currentIdx + 1) % G.gridCount;

  var cur = document.getElementById('cell-' + G.currentIdx);
  if (cur) {
    // 已锁定的格子不显示active光
    if (G.lockedIds.indexOf(G.currentIdx) < 0) {
      cur.classList.add('active');
      // 其他格子dim
      for (var i = 0; i < G.gridCount; i++) {
        if (i !== G.currentIdx && G.lockedIds.indexOf(i) < 0) {
          var c = document.getElementById('cell-' + i);
          if (c) c.classList.add('dim');
        }
      }
    }
  }
}

function stopLight() {
  G.isRunning = false;
  clearTimeout(G.lightTimer);

  // 清除active和dim
  for (var i = 0; i < G.gridCount; i++) {
    var c = document.getElementById('cell-' + i);
    if (c) {
      c.classList.remove('active', 'dim');
    }
  }
}

// ======== 拍按钮 ========
function gamePai() {
  if (!G.isPaiPhase || !G.isRunning) return;
  if (G.isPaiBusy) return;
  if (G.lockedIds.length >= 3) return;

  var idx = G.currentIdx;

  // 如果已锁定同一格，继续转
  if (G.lockedIds.indexOf(idx) >= 0) {
    showToast('该格子已锁定，继续转！', '');
    return;
  }

  G.isPaiBusy = true;

  // 先停止灯光
  stopLight();

  // 按钮动效
  var btn = document.getElementById('btn-pai');
  btn.disabled = true;
  btn.classList.add('active-press');

  playSound('audio-lock');

  ajaxPost(API_URL + '?action=lock', {
    session_token: G.sessionToken,
    grid_index:    idx
  }, function(res) {
    if (res.code !== 200) {
      showToast(res.msg, 'error');
      // 继续转（使用当前阶段区间随机换速）
      G.isPaiBusy = false;
      btn.disabled = false;
      startLight(speedForNextTap());
      return;
    }
    var d = res.data;
    G.lockedIds = (d.locked_ids || []).map(Number);
    updateLockDots();
    lockCellUI(idx, false);
    updateLockedPreview(G.lockedIds.length - 1, G.grid[idx], idx);

    if (G.lockedIds.length >= 3) {
      // 三次用完，进入选择阶段
      G.isPaiPhase = false;
      G.isPaiBusy = false;
      btn.disabled = true;
      enterSelectModeFromData(G.lockedIds);
    } else {
      // 还有机会，继续转（每次拍后随机换速）
      setTimeout(function() {
        G.isPaiBusy = false;
        btn.disabled = false;
        var newSpeed = speedForNextTap();
        G.lightSpeed = newSpeed;
        startLight(newSpeed);
        setHint('还有 ' + (3 - G.lockedIds.length) + ' 次拍的机会！', 'gold');
      }, 800);
    }
  });
}

function lockCellUI(idx, restore) {
  var cell = document.getElementById('cell-' + idx);
  if (!cell) return;
  cell.classList.remove('active', 'dim');
  cell.classList.add('locked');
  if (!restore) {
    // 锁定动画
    cell.style.transform = 'scale(1.1)';
    setTimeout(function() { cell.style.transform = ''; }, 300);
  }
}

// ======== 更新锁定点 ========
function updateLockDots() {
  var dots = document.querySelectorAll('.lock-dot');
  dots.forEach(function(dot, i) {
    if (i < G.lockedIds.length) {
      dot.classList.add('filled');
    } else {
      dot.classList.remove('filled');
    }
  });
}

// ======== 更新锁定预览 ========
function resetLockedPreview() {
  for (var i = 0; i < 3; i++) {
    var slot = document.querySelector('.locked-slot[data-slot="' + i + '"]');
    if (slot) {
      slot.innerHTML = '<div class="locked-empty">?</div>';
      slot.className = 'locked-slot';
      slot.dataset.gridIndex = '';
    }
  }
}

function updateLockedPreview(slotIndex, prize, gridIndex) {
  var slot = document.querySelector('.locked-slot[data-slot="' + slotIndex + '"]');
  if (!slot || !prize) return;
  var imgHtml = prize.image
    ? '<img class="locked-prize-img" src="' + escHtml(prize.image_url || prize.image) + '" alt="">'
    : '<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:36px;">🎁</div>';

  slot.innerHTML = imgHtml +
    '<div class="locked-prize-name">' + escHtml(prize.name) + '</div>' +
    '<div class="slot-select-btn">选我</div>';
  slot.className = 'locked-slot has-prize';
  slot.dataset.gridIndex = gridIndex;
}

// ======== 进入最终选择阶段 ========
function enterSelectModeFromData(lockedIds) {
  G.isSelectPhase = true;
  G.isPaiPhase = false;
  stopLight();

  // 所有格子dim，只有锁定的可选
  for (var i = 0; i < G.gridCount; i++) {
    var c = document.getElementById('cell-' + i);
    if (!c) continue;
    c.classList.remove('active', 'dim', 'locked', 'selectable');
    if (lockedIds.indexOf(i) >= 0) {
      c.classList.add('selectable');
      c.onclick = (function(idx) {
        return function() { if (G.isSelectPhase) finalSelect(idx); };
      })(i);
    } else {
      c.classList.add('dim');
      c.onclick = null;
    }
  }

  // 锁定预览也可点击
  var slots = document.querySelectorAll('.locked-slot.has-prize');
  slots.forEach(function(slot) {
    slot.classList.add('selectable-slot');
    slot.onclick = function() {
      var gi = parseInt(this.dataset.gridIndex);
      if (!isNaN(gi) && G.isSelectPhase) finalSelect(gi);
    };
  });

  hidePaiBtn();
  showSelectBtn();
  setHint('请从锁定的格子中选择你想要的奖品！', 'green');
  setHint('👆 点击格子或下方锁定的奖品，选出最终奖品', 'green');
}

// 点击"选择奖品"按钮后调用（提示用户点格子）
function enterSelectMode() {
  if (!G.isSelectPhase) return;
  showToast('请点击上方绿色格子选择最终奖品', '');
}

// ======== 最终选择 ========
function finalSelect(idx) {
  if (!G.isSelectPhase) return;
  G.isSelectPhase = false;

  // 高亮选中
  var cell = document.getElementById('cell-' + idx);
  if (cell) {
    cell.classList.remove('selectable', 'dim');
    cell.style.boxShadow = '0 0 40px var(--success), 0 0 80px rgba(46,204,113,0.5)';
  }
  // 其他格子dim
  for (var i = 0; i < G.gridCount; i++) {
    if (i !== idx) {
      var c = document.getElementById('cell-' + i);
      if (c) c.classList.add('dim');
    }
  }

  hideSelectBtn();
  setHint('选定中...', 'gold');

  ajaxPost(API_URL + '?action=select', {
    session_token: G.sessionToken,
    grid_index:    idx
  }, function(res) {
    if (res.code !== 200) {
      showToast(res.msg, 'error');
      G.isSelectPhase = true;
      return;
    }
    var d = res.data;
    G.finalPrize    = d.prize;
    G.gameRecordId  = d.game_record_id;

    playSound('audio-win');
    showWinModal(d.prize);

    // 重置按钮供下次
    resetGameUI();
  });
}

// ======== 重置UI ========
function resetGameUI() {
  G.sessionToken   = null;
  G.lockedIds      = [];
  G.isRunning      = false;
  G.isPaiPhase     = false;
  G.isSelectPhase  = false;
  G.isPaiBusy      = false;
  stopLight();
  hidePaiBtn();
  hideSelectBtn();
  document.getElementById('btn-start').disabled = false;
  setHint('投币后灯光开始转动，按"拍"锁定格子，共3次机会', '');
  // 恢复占位提示
  var container = document.getElementById('grid-container');
  container.innerHTML =
    '<div class="grid-placeholder" id="grid-placeholder">' +
      '<div class="grid-placeholder-inner">' +
        '<span class="placeholder-icon">🎁</span>' +
        '<p>点击「投币开始」加载奖品</p>' +
      '</div>' +
    '</div>';
}

// ======== 按钮显示控制 ========
function showPaiBtn() {
  var btn = document.getElementById('btn-pai');
  btn.disabled = false;
  btn.style.display = '';
  document.getElementById('btn-select').style.display = 'none';
}
function hidePaiBtn() {
  var btn = document.getElementById('btn-pai');
  btn.disabled = true;
  btn.style.display = 'none';
}
function showSelectBtn() {
  document.getElementById('btn-select').style.display = '';
  document.getElementById('btn-pai').style.display = 'none';
}
function hideSelectBtn() {
  document.getElementById('btn-select').style.display = 'none';
}

// ======== 设置提示 ========
function setHint(msg, color) {
  var el = document.getElementById('hint-text');
  if (!el) return;
  el.textContent = msg;
  el.style.color = color === 'gold' ? 'var(--gold)' :
                   color === 'green' ? 'var(--success)' :
                   color === 'red'   ? 'var(--red)' : 'var(--gray)';
}

// ======== 更新金币显示 ========
function updateCoinsUI(coins) {
  var els = document.querySelectorAll('#header-coins, #status-coins');
  els.forEach(function(el) {
    if (el.id === 'status-coins') el.textContent = coins + ' 金币';
    else el.textContent = coins;
  });
}

// ======== 中奖弹窗 ========
function showWinModal(prize) {
  var modal = document.getElementById('modal-win');
  document.getElementById('win-img').src = prize.image_url || (BASE_URL + '/assets/images/default_prize.png');
  document.getElementById('win-img').onerror = function() {
    this.style.display = 'none';
    var e = document.createElement('div');
    e.style.cssText = 'font-size:60px;text-align:center;margin:0 auto 10px;';
    e.textContent = '🎁';
    this.parentNode.insertBefore(e, this);
  };
  document.getElementById('win-name').textContent = prize.name;
  modal.style.display = 'flex';
  spawnFireworks();
}
function closeWinModal() {
  document.getElementById('modal-win').style.display = 'none';
  resetLockedPreview();
  updateLockDots();
}

// ======== 烟花 ========
function spawnFireworks() {
  var container = document.getElementById('win-fireworks');
  container.innerHTML = '';
  var colors = ['#FFD700','#FF6B00','#FF3D3D','#2ECC71','#3498DB','#9B59B6','#E74C3C'];
  for (var i = 0; i < 30; i++) {
    (function() {
      var dot = document.createElement('div');
      dot.className = 'firework-dot';
      var x = (Math.random() - 0.5) * 300;
      var y = (Math.random() - 0.5) * 300;
      dot.style.cssText =
        'background:' + colors[Math.floor(Math.random() * colors.length)] + ';' +
        'left:50%;top:50%;' +
        '--dx:' + x + 'px;--dy:' + y + 'px;' +
        'animation-delay:' + (Math.random() * 0.5) + 's;' +
        'animation-duration:' + (0.8 + Math.random() * 0.6) + 's;';
      container.appendChild(dot);
    })();
  }
}

// ======== 兑换弹窗 ========
function showExchangeModal() {
  closeWinModal();
  var prize = G.finalPrize;
  if (!prize) return;

  var html = '';
  if (prize.type == 1) {
    // 实物：先加载地址列表，再渲染表单
    html = '<div class="exchange-row" id="addr-select-row"><div style="color:var(--gray);font-size:13px;padding:10px 0">正在加载地址...</div></div>' +
           '<div class="exchange-row"><label>收件人姓名 *</label>' +
           '<input type="text" id="ex-realname" placeholder="请填写真实姓名"></div>' +
           '<div class="exchange-row"><label>手机号 *</label>' +
           '<input type="tel" id="ex-phone" placeholder="11位手机号"></div>' +
           '<div class="exchange-row"><label>省市区</label>' +
           '<input type="text" id="ex-province" placeholder="省份"></div>' +
           '<div class="exchange-row"><label>城市</label>' +
           '<input type="text" id="ex-city" placeholder="城市"></div>' +
           '<div class="exchange-row"><label>详细地址 *</label>' +
           '<textarea id="ex-address" placeholder="街道、门牌号等详细地址"></textarea></div>';
    document.getElementById('exchange-form-content').innerHTML = html;
    document.getElementById('modal-exchange').style.display = 'flex';
    loadAddressForExchange();
  } else {
    // 虚拟
    html = '<div class="exchange-row"><label>账号/备注信息 *（如游戏账号、充值账号等）</label>' +
           '<textarea id="ex-remark" placeholder="请填写需要充值的账号信息"></textarea></div>';
    document.getElementById('exchange-form-content').innerHTML = html;
    document.getElementById('modal-exchange').style.display = 'flex';
  }
}

// 加载地址列表到兑换弹窗
function loadAddressForExchange() {
  ajaxPost(USER_API_URL + '?action=addr_list', {}, function(res) {
    var row = document.getElementById('addr-select-row');
    if (!row) return;
    if (res.code !== 200 || !res.data || !res.data.list || res.data.list.length === 0) {
      // 保留 label，提示没有地址
      row.innerHTML = '<label style="font-size:13px;color:var(--gray);display:block;margin-bottom:6px">选择已有地址</label>' +
                      '<div style="font-size:12px;color:var(--gray);padding:10px 0">暂无保存的地址，请手动填写下方表单</div>';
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
  if (!G.gameRecordId) { showToast('记录丢失，请前往个人中心兑换', 'error'); return; }

  var prize = G.finalPrize;
  var data = { game_record_id: G.gameRecordId };

  if (prize.type == 1) {
    data.realname = (document.getElementById('ex-realname') || {}).value || '';
    data.phone    = (document.getElementById('ex-phone') || {}).value || '';
    data.province = (document.getElementById('ex-province') || {}).value || '';
    data.city     = (document.getElementById('ex-city') || {}).value || '';
    data.address  = (document.getElementById('ex-address') || {}).value || '';
    if (!data.realname || !data.phone || !data.address) {
      showToast('请填写必填项', 'error'); return;
    }
  } else {
    data.remark = (document.getElementById('ex-remark') || {}).value || '';
    if (!data.remark) { showToast('请填写账号信息', 'error'); return; }
  }

  ajaxPost(USER_API_URL + '?action=exchange', data, function(res) {
    if (res.code === 200) {
      closeExchangeModal();
      showToast('兑换成功！请等待处理', 'success');
      G.gameRecordId = null;
      G.finalPrize = null;
    } else {
      showToast(res.msg, 'error');
    }
  });
}

// ======== 音效 ========
function playSound(id) {
  try {
    var el = document.getElementById(id);
    if (el) { el.currentTime = 0; el.play(); }
  } catch(e) {}
}

// ======== AJAX工具 ========
function ajaxPost(url, data, cb) {
  var xhr = new XMLHttpRequest();
  xhr.open('POST', url, true);
  xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
  xhr.onreadystatechange = function() {
    if (xhr.readyState === 4) {
      try {
        var res = JSON.parse(xhr.responseText);
        cb(res);
      } catch(e) {
        cb({ code: 500, msg: '网络错误' });
      }
    }
  };
  var params = Object.keys(data).map(function(k) {
    return encodeURIComponent(k) + '=' + encodeURIComponent(data[k]);
  }).join('&');
  xhr.send(params);
}

function escHtml(str) {
  return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ======== 键盘快捷键：空格=拍 ========
document.addEventListener('keydown', function(e) {
  if (e.code === 'Space' || e.key === ' ') {
    e.preventDefault();
    if (G.isPaiPhase && G.isRunning) gamePai();
  }
});

// BASE_URL injected by PHP
var BASE_URL = window.BASE_URL || '';
