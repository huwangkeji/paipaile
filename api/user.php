<?php
/**
 * 用户相关API：注册、登录、卡密兑换、个人信息
 */
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'register':   apiRegister();   break;
    case 'login':      apiLogin();      break;
    case 'logout':     apiLogout();     break;
    case 'info':       apiInfo();       break;
    case 'cdkey':      apiCdkey();      break;
    case 'exchange':   apiExchange();   break;
    case 'history':    apiHistory();    break;
    case 'addr_list':  apiAddrList();   break;
    case 'addr_save':  apiAddrSave();   break;
    case 'addr_del':   apiAddrDel();    break;
    case 'addr_default': apiAddrSetDefault(); break;
    default:
        jsonResponse(400, '未知操作');
}

function apiRegister() {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $nickname = trim($_POST['nickname'] ?? $username);

    if (strlen($username) < 3 || strlen($username) > 20) {
        jsonResponse(400, '用户名长度3-20位');
    }
    if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        jsonResponse(400, '用户名只能包含字母数字下划线');
    }
    if (strlen($password) < 6) {
        jsonResponse(400, '密码不能少于6位');
    }

    $db = db();
    $exists = $db->fetchOne("SELECT id FROM pp_users WHERE username = ?", [$username]);
    if ($exists) jsonResponse(400, '用户名已存在');

    $regCoins = (int)$db->getConfig('register_coins') ?: 100;
    $pwd = md5($password);

    $db->beginTransaction();
    try {
        $db->execute(
            "INSERT INTO pp_users (username, password, nickname, coins) VALUES (?,?,?,?)",
            [$username, $pwd, $nickname, $regCoins]
        );
        $uid = $db->lastInsertId();
        // 记录金币日志
        $db->execute(
            "INSERT INTO pp_coin_logs (user_id, type, amount, balance, remark) VALUES (?,3,?,?,?)",
            [$uid, $regCoins, $regCoins, '注册赠送金币']
        );
        $db->commit();

        startSession();
        $_SESSION['user_id'] = $uid;

        jsonResponse(200, '注册成功', [
            'user_id'  => $uid,
            'username' => $username,
            'nickname' => $nickname,
            'coins'    => $regCoins,
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(500, '注册失败');
    }
}

function apiLogin() {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        jsonResponse(400, '请填写用户名和密码');
    }

    $user = db()->fetchOne(
        "SELECT * FROM pp_users WHERE username = ? AND status = 1",
        [$username]
    );

    if (!$user || $user['password'] !== md5($password)) {
        jsonResponse(401, '用户名或密码错误');
    }

    startSession();
    $_SESSION['user_id'] = $user['id'];

    jsonResponse(200, '登录成功', [
        'user_id'    => $user['id'],
        'username'   => $user['username'],
        'nickname'   => $user['nickname'],
        'coins'      => $user['coins'],
        'total_wins' => $user['total_wins'],
    ]);
}

function apiLogout() {
    startSession();
    session_destroy();
    jsonResponse(200, '已退出登录');
}

function apiInfo() {
    $user = requireLogin();
    jsonResponse(200, 'ok', [
        'id'         => $user['id'],
        'username'   => $user['username'],
        'nickname'   => $user['nickname'],
        'coins'      => $user['coins'],
        'total_wins' => $user['total_wins'],
    ]);
}

function apiCdkey() {
    $user = requireLogin();
    $cdkey = strtoupper(trim($_POST['cdkey'] ?? ''));
    if (empty($cdkey)) jsonResponse(400, '请输入卡密');

    $db = db();
    $card = $db->fetchOne(
        "SELECT * FROM pp_cdkeys WHERE cdkey = ? AND status = 0",
        [$cdkey]
    );
    if (!$card) jsonResponse(400, '卡密无效或已使用');

    $db->beginTransaction();
    try {
        $db->execute(
            "UPDATE pp_cdkeys SET status = 1, used_by = ?, used_at = NOW() WHERE id = ?",
            [$user['id'], $card['id']]
        );
        $newCoins = changeCoins($user['id'], $card['coins'], 4, '卡密充值:' . $cdkey);
        $db->commit();
        jsonResponse(200, '充值成功，获得' . $card['coins'] . '金币', ['coins' => $newCoins]);
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(500, $e->getMessage());
    }
}

// 提交兑换/填写收货信息
function apiExchange() {
    $user = requireLogin();
    $db = db();

    $gameRecordId = (int)($_POST['game_record_id'] ?? 0);
    if (!$gameRecordId) jsonResponse(400, '参数错误');

    // 验证游戏记录
    $record = $db->fetchOne(
        "SELECT gr.*, p.name as prize_name, p.type as prize_type
         FROM pp_game_records gr
         JOIN pp_prizes p ON p.id = gr.final_prize_id
         WHERE gr.id = ? AND gr.user_id = ? AND gr.status = 1",
        [$gameRecordId, $user['id']]
    );
    if (!$record) jsonResponse(404, '记录不存在或已兑换');

    $prizeType = (int)$record['prize_type'];
    $data = [
        'user_id'         => $user['id'],
        'game_record_id'  => $gameRecordId,
        'prize_id'        => $record['final_prize_id'],
        'prize_name'      => $record['prize_name'],
        'prize_type'      => $prizeType,
        'status'          => 0,
    ];

    if ($prizeType == 1) {
        // 实物
        $realname = trim($_POST['realname'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $province = trim($_POST['province'] ?? '');
        $city     = trim($_POST['city'] ?? '');
        $district = trim($_POST['district'] ?? '');
        $address  = trim($_POST['address'] ?? '');
        if (empty($realname) || empty($phone) || empty($address)) {
            jsonResponse(400, '请填写完整收货信息');
        }
        $data['realname'] = $realname;
        $data['phone']    = $phone;
        $data['province'] = $province;
        $data['city']     = $city;
        $data['district'] = $district;
        $data['address']  = $address;
    } else {
        // 虚拟
        $remark = trim($_POST['remark'] ?? '');
        if (empty($remark)) jsonResponse(400, '请填写账号/备注信息');
        $data['remark'] = $remark;
    }

    $db->beginTransaction();
    try {
        $cols = implode(',', array_keys($data));
        $phs  = implode(',', array_fill(0, count($data), '?'));
        $db->execute(
            "INSERT INTO pp_exchange_records ($cols) VALUES ($phs)",
            array_values($data)
        );
        $db->execute(
            "UPDATE pp_game_records SET status = 2 WHERE id = ?",
            [$gameRecordId]
        );
        $db->commit();
        jsonResponse(200, '兑换申请已提交，请等待处理');
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(500, '提交失败');
    }
}

// 地址列表
function apiAddrList() {
    $user = requireLogin();
    $db = db();
    $list = $db->fetchAll(
        "SELECT id, realname, phone, province, city, district, address, is_default FROM pp_addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC",
        [$user['id']]
    );
    jsonResponse(200, 'ok', ['list' => $list]);
}

// 保存地址（新增/编辑）
function apiAddrSave() {
    $user = requireLogin();
    $db = db();

    $id       = (int)($_POST['id'] ?? 0);
    $realname = trim($_POST['realname'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $province = trim($_POST['province'] ?? '');
    $city     = trim($_POST['city'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $address  = trim($_POST['address'] ?? '');
    $isDefault = (int)($_POST['is_default'] ?? 0);

    if (empty($realname) || empty($phone) || empty($address)) {
        jsonResponse(400, '请填写完整地址信息');
    }

    try {
        if ($id) {
            // 编辑
            $exists = $db->fetchOne("SELECT id FROM pp_addresses WHERE id = ? AND user_id = ?", [$id, $user['id']]);
            if (!$exists) jsonResponse(404, '地址不存在');
            $db->execute(
                "UPDATE pp_addresses SET realname=?, phone=?, province=?, city=?, district=?, address=?, is_default=? WHERE id=?",
                [$realname, $phone, $province, $city, $district, $address, $isDefault, $id]
            );
        } else {
            // 新增
            $db->execute(
                "INSERT INTO pp_addresses (user_id, realname, phone, province, city, district, address, is_default) VALUES (?,?,?,?,?,?,?,?)",
                [$user['id'], $realname, $phone, $province, $city, $district, $address, $isDefault]
            );
            $id = $db->lastInsertId();
        }

        // 如果设为默认，取消其他默认
        if ($isDefault) {
            $db->execute(
                "UPDATE pp_addresses SET is_default = 0 WHERE user_id = ? AND id != ?",
                [$user['id'], $id]
            );
        }

        jsonResponse(200, '保存成功', ['id' => $id]);
    } catch (Exception $e) {
        jsonResponse(500, '保存失败: ' . $e->getMessage());
    }
}

// 删除地址
function apiAddrDel() {
    $user = requireLogin();
    $db = db();
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) jsonResponse(400, '参数错误');
    $db->execute("DELETE FROM pp_addresses WHERE id = ? AND user_id = ?", [$id, $user['id']]);
    jsonResponse(200, '删除成功');
}

// 设置默认地址
function apiAddrSetDefault() {
    $user = requireLogin();
    $db = db();
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) jsonResponse(400, '参数错误');
    $exists = $db->fetchOne("SELECT id FROM pp_addresses WHERE id = ? AND user_id = ?", [$id, $user['id']]);
    if (!$exists) jsonResponse(404, '地址不存在');
    $db->execute("UPDATE pp_addresses SET is_default = 0 WHERE user_id = ?", [$user['id']]);
    $db->execute("UPDATE pp_addresses SET is_default = 1 WHERE id = ?", [$id]);
    jsonResponse(200, '设置成功');
}

// 获取中奖历史
function apiHistory() {
    $user = requireLogin();
    $db = db();
    $page     = max(1, (int)($_GET['page'] ?? 1));
    $pageSize = 10;

    $total = $db->count(
        "SELECT COUNT(*) FROM pp_game_records WHERE user_id = ? AND status IN (1,2)",
        [$user['id']]
    );
    $pager = paginate($total, $page, $pageSize);

    $records = $db->fetchAll(
        "SELECT gr.id, gr.cost_coins, gr.final_prize_id, gr.status, gr.created_at, gr.finished_at,
                p.name as prize_name, p.image as prize_image, p.type as prize_type,
                er.status as exchange_status, er.tracking_no
         FROM pp_game_records gr
         LEFT JOIN pp_prizes p ON p.id = gr.final_prize_id
         LEFT JOIN pp_exchange_records er ON er.game_record_id = gr.id
         WHERE gr.user_id = ? AND gr.status IN (1,2)
         ORDER BY gr.id DESC
         LIMIT ? OFFSET ?",
        [$user['id'], $pageSize, $pager['offset']]
    );

    foreach ($records as &$r) {
        $r['prize_image_url'] = prizeImage($r['prize_image']);
    }

    jsonResponse(200, 'ok', array_merge($pager, ['list' => $records]));
}
