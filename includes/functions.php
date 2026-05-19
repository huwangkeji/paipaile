<?php
require_once __DIR__ . '/db.php';

// 启动Session
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params(SESSION_LIFETIME);
        session_start();
    }
}

// 返回JSON
function jsonResponse($code, $msg, $data = null) {
    header('Content-Type: application/json; charset=utf-8');
    $res = ['code' => $code, 'msg' => $msg];
    if ($data !== null) $res['data'] = $data;
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
    exit;
}

// 获取当前登录用户
function getCurrentUser() {
    startSession();
    if (empty($_SESSION['user_id'])) return null;
    $user = db()->fetchOne("SELECT * FROM pp_users WHERE id = ? AND status = 1", [$_SESSION['user_id']]);
    return $user ?: null;
}

// 需要登录（API用）
function requireLogin() {
    $user = getCurrentUser();
    if (!$user) {
        jsonResponse(401, '请先登录');
    }
    return $user;
}

// 需要管理员登录（后台用）
function requireAdmin() {
    startSession();
    if (empty($_SESSION['admin_logged'])) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

// 前台需要登录（页面跳转）
function requireUserLogin() {
    $user = getCurrentUser();
    if (!$user) {
        header('Location: ' . BASE_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
    return $user;
}

// 安全过滤
function clean($str) {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

// 生成随机字符串
function randomStr($len = 32) {
    return bin2hex(random_bytes($len / 2));
}

// 金币变动（支持事务嵌套：如果外层已有事务，则不重复开启）
function changeCoins($userId, $amount, $type, $remark = '') {
    $db = db();
    $hasOuterTx = $db->getPdo()->inTransaction();
    if (!$hasOuterTx) {
        $db->beginTransaction();
    }
    try {
        // 锁定用户行
        $user = $db->fetchOne("SELECT coins FROM pp_users WHERE id = ? FOR UPDATE", [$userId]);
        if (!$user) throw new Exception('用户不存在');
        $newBalance = $user['coins'] + $amount;
        if ($newBalance < 0) throw new Exception('金币不足');
        $db->execute("UPDATE pp_users SET coins = ? WHERE id = ?", [$newBalance, $userId]);
        $db->execute(
            "INSERT INTO pp_coin_logs (user_id, type, amount, balance, remark) VALUES (?,?,?,?,?)",
            [$userId, $type, $amount, $newBalance, $remark]
        );
        if (!$hasOuterTx) {
            $db->commit();
        }
        return $newBalance;
    } catch (Exception $e) {
        if (!$hasOuterTx) {
            $db->rollBack();
        }
        throw $e;
    }
}

// 根据概率随机抽奖
function drawPrize($excludeIds = []) {
    $db = db();
    $where = "status = 1 AND (stock = -1 OR stock > 0)";
    if (!empty($excludeIds)) {
        $ph = implode(',', array_fill(0, count($excludeIds), '?'));
        $where .= " AND id NOT IN ($ph)";
        $prizes = $db->fetchAll("SELECT * FROM pp_prizes WHERE $where ORDER BY sort ASC", $excludeIds);
    } else {
        $prizes = $db->fetchAll("SELECT * FROM pp_prizes WHERE $where ORDER BY sort ASC");
    }
    if (empty($prizes)) return null;

    // 按概率加权随机
    $total = array_sum(array_column($prizes, 'probability'));
    $rand = (mt_rand(1, 10000) / 10000) * $total;
    $cum = 0;
    foreach ($prizes as $p) {
        $cum += $p['probability'];
        if ($rand <= $cum) return $p;
    }
    return end($prizes);
}

// 生成游戏格子：优先不重复，奖品不足时才重复
function generateGrid($count = 9) {
    $db = db();
    $prizes = $db->fetchAll(
        "SELECT * FROM pp_prizes WHERE status = 1 AND (stock = -1 OR stock > 0) ORDER BY sort ASC LIMIT 50"
    );
    if (empty($prizes)) return [];

    $grid = [];
    $usedIds = [];

    // 第一轮：尽量抽取不重复的奖品
    for ($i = 0; $i < $count; $i++) {
        $prize = drawPrize($usedIds);
        if ($prize) {
            $grid[] = $prize;
            $usedIds[] = $prize['id'];
        } else {
            // 没有可用的新奖品了，从全部奖品中随机取一个（允许重复）
            $fallback = $prizes[array_rand($prizes)];
            $grid[] = $fallback;
        }
    }
    return $grid;
}

// 图片URL
function prizeImage($img) {
    if (empty($img)) return BASE_URL . '/assets/images/default_prize.png';
    if (strpos($img, 'http') === 0) return $img;
    return BASE_URL . '/uploads/prizes/' . $img;
}

// 分页
function paginate($total, $page, $pageSize) {
    $totalPages = max(1, ceil($total / $pageSize));
    $page = max(1, min($page, $totalPages));
    return [
        'total'       => $total,
        'page'        => $page,
        'page_size'   => $pageSize,
        'total_pages' => $totalPages,
        'offset'      => ($page - 1) * $pageSize,
    ];
}
