<?php
/**
 * 游戏核心API
 * POST /api/game.php?action=xxx
 */
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// 解析速度区间配置字符串 "min1-max1,min2-max2,min3-max3,min4-max4"
function parseSpeedRanges($raw) {
    $defaults = ['10-50','20-80','30-120','50-200'];
    if (empty(trim($raw))) return $defaults;
    $parts = array_map('trim', explode(',', $raw));
    $result = [];
    for ($i = 0; $i < 4; $i++) {
        if (isset($parts[$i]) && preg_match('/^(\d+)-(\d+)$/', $parts[$i], $m)) {
            $min = max(10, (int)$m[1]);
            $max = min(200, (int)$m[2]);
            if ($min > $max) { $tmp = $min; $min = $max; $max = $tmp; }
            $result[] = $min . '-' . $max;
        } else {
            $result[] = $defaults[$i];
        }
    }
    return $result;
}

// 从 "min-max" 区间字符串中随机取一个速度值
function randFromRange($range) {
    $parts = explode('-', $range);
    $min = (int)($parts[0] ?? 10);
    $max = (int)($parts[1] ?? 50);
    return mt_rand($min, $max);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'start':     apiStart();     break;
    case 'lock':      apiLock();      break;
    case 'select':    apiSelect();    break;
    case 'grid':      apiGrid();      break;
    default:
        jsonResponse(400, '未知操作');
}

/**
 * 开始游戏：扣除金币，生成格子，创建游戏会话
 */
function apiStart() {
    $user = requireLogin();
    $db = db();

    $gameCost = (int)$db->getConfig('game_cost') ?: 50;
    $gridCount = (int)$db->getConfig('grid_count') ?: 9;
    // 读取灯光速度区间配置，格式: "min1-max1,min2-max2,min3-max3,min4-max4"
    // 分别是: 初始速度区间, 第1拍后区间, 第2拍后区间, 第3拍后区间
    $speedRangesRaw = $db->getConfig('light_speed_ranges') ?: '10-50,20-80,30-120,50-200';
    $speedRanges = parseSpeedRanges($speedRangesRaw);

    // 检查是否有未完成的游戏
    $ongoing = $db->fetchOne(
        "SELECT * FROM pp_game_records WHERE user_id = ? AND status = 0 ORDER BY id DESC LIMIT 1",
        [$user['id']]
    );
    if ($ongoing) {
        // 恢复未完成的游戏
        $lockedIds = $ongoing['locked_prizes'] ? array_filter(explode(',', $ongoing['locked_prizes'])) : [];
        $grid = json_decode($_SESSION['game_grid_' . $ongoing['session_token']] ?? '[]', true);
        if (empty($grid)) {
            // 重新生成格子（session丢失情况）
            $grid = generateGrid($gridCount);
            $_SESSION['game_grid_' . $ongoing['session_token']] = json_encode($grid);
        }
        jsonResponse(200, '恢复游戏', [
            'session_token' => $ongoing['session_token'],
            'locked_count'  => count($lockedIds),
            'locked_ids'    => $lockedIds,
            'grid'          => $grid,
            'game_cost'     => $gameCost,
            'coins'         => $user['coins'],
            'restored'      => true,
            'light_speed'   => randFromRange($speedRanges[0]),
            'light_speed_ranges' => $speedRanges,
        ]);
    }

    if ($user['coins'] < $gameCost) {
        jsonResponse(402, '金币不足，请充值后再玩', ['coins' => $user['coins']]);
    }

    $db->beginTransaction();
    try {
        // 扣金币
        $newCoins = changeCoins($user['id'], -$gameCost, 2, '开始游戏消耗');

        // 生成格子
        $grid = generateGrid($gridCount);
        if (empty($grid)) {
            $db->rollBack();
            jsonResponse(500, '奖品库存不足，请联系管理员');
        }

        // 生成会话token
        $token = randomStr(32);

        // 创建游戏记录
        $db->execute(
            "INSERT INTO pp_game_records (user_id, cost_coins, session_token, locked_prizes, status) VALUES (?,?,?,'',0)",
            [$user['id'], $gameCost, $token]
        );
        $recordId = $db->lastInsertId();

        // 存储格子到session
        startSession();
        $_SESSION['game_grid_' . $token] = json_encode($grid);
        $_SESSION['game_record_id_' . $token] = $recordId;

        $db->commit();

        jsonResponse(200, '游戏开始', [
            'session_token' => $token,
            'grid'          => $grid,
            'grid_count'    => count($grid),
            'game_cost'     => $gameCost,
            'coins'         => $newCoins,
            'locked_count'  => 0,
            'locked_ids'    => [],
            'light_speed'   => randFromRange($speedRanges[0]),
            'light_speed_ranges' => $speedRanges,
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(500, $e->getMessage());
    }
}

/**
 * 锁定格子（拍按钮）
 * POST: session_token, grid_index (0-based格子位置)
 */
function apiLock() {
    $user = requireLogin();
    $db = db();

    $token = $_POST['session_token'] ?? '';
    $gridIndex = (int)($_POST['grid_index'] ?? -1);

    if (empty($token)) jsonResponse(400, '参数错误');
    if ($gridIndex < 0) jsonResponse(400, '格子位置无效');

    // 验证游戏记录
    $record = $db->fetchOne(
        "SELECT * FROM pp_game_records WHERE session_token = ? AND user_id = ? AND status = 0",
        [$token, $user['id']]
    );
    if (!$record) jsonResponse(404, '游戏会话不存在或已结束');

    // 获取格子
    startSession();
    $grid = json_decode($_SESSION['game_grid_' . $token] ?? '[]', true);
    if (empty($grid)) jsonResponse(500, '游戏数据丢失，请重新开始');

    if ($gridIndex >= count($grid)) jsonResponse(400, '格子位置超出范围');

    // 当前已锁定
    $lockedIds = $record['locked_prizes'] ? array_filter(explode(',', $record['locked_prizes'])) : [];

    if (count($lockedIds) >= 3) {
        jsonResponse(400, '已用完3次拍的机会');
    }

    // 检查该格子是否已锁定
    if (in_array((string)$gridIndex, $lockedIds)) {
        jsonResponse(400, '该格子已锁定');
    }

    // 锁定
    $lockedIds[] = (string)$gridIndex;
    $lockedStr = implode(',', $lockedIds);

    $db->execute(
        "UPDATE pp_game_records SET locked_prizes = ? WHERE session_token = ? AND user_id = ?",
        [$lockedStr, $token, $user['id']]
    );

    $lockedPrizes = [];
    foreach ($lockedIds as $idx) {
        if (isset($grid[(int)$idx])) {
            $lockedPrizes[] = [
                'index' => (int)$idx,
                'prize' => $grid[(int)$idx],
            ];
        }
    }

    jsonResponse(200, '锁定成功', [
        'locked_count'  => count($lockedIds),
        'locked_ids'    => array_values($lockedIds),
        'locked_prizes' => $lockedPrizes,
        'can_lock_more' => count($lockedIds) < 3,
    ]);
}

/**
 * 最终选择（从3个锁定中选1个）
 * POST: session_token, grid_index
 */
function apiSelect() {
    $user = requireLogin();
    $db = db();

    $token = $_POST['session_token'] ?? '';
    $gridIndex = (int)($_POST['grid_index'] ?? -1);

    if (empty($token)) jsonResponse(400, '参数错误');
    if ($gridIndex < 0) jsonResponse(400, '格子位置无效');

    $record = $db->fetchOne(
        "SELECT * FROM pp_game_records WHERE session_token = ? AND user_id = ? AND status = 0",
        [$token, $user['id']]
    );
    if (!$record) jsonResponse(404, '游戏会话不存在');

    $lockedIds = $record['locked_prizes'] ? array_filter(explode(',', $record['locked_prizes'])) : [];
    if (count($lockedIds) < 1) {
        jsonResponse(400, '请先至少锁定一个格子');
    }
    // 玩家必须从已锁定的格子中选
    if (!in_array((string)$gridIndex, $lockedIds)) {
        jsonResponse(400, '只能从锁定的格子中选择');
    }

    startSession();
    $grid = json_decode($_SESSION['game_grid_' . $token] ?? '[]', true);
    if (empty($grid) || !isset($grid[$gridIndex])) {
        jsonResponse(500, '游戏数据错误');
    }

    $prize = $grid[$gridIndex];
    $prizeId = $prize['id'];

    $db->beginTransaction();
    try {
        // 完成游戏
        $db->execute(
            "UPDATE pp_game_records SET final_prize_id = ?, status = 1, finished_at = NOW() WHERE session_token = ? AND user_id = ?",
            [$prizeId, $token, $user['id']]
        );

        // 更新用户中奖次数
        $db->execute("UPDATE pp_users SET total_wins = total_wins + 1 WHERE id = ?", [$user['id']]);

        // 扣库存（非无限库存）
        $db->execute(
            "UPDATE pp_prizes SET stock = stock - 1 WHERE id = ? AND stock > 0",
            [$prizeId]
        );

        $recordId = $db->fetchOne(
            "SELECT id FROM pp_game_records WHERE session_token = ?",
            [$token]
        )['id'];

        $db->commit();

        // 清除session游戏数据
        unset($_SESSION['game_grid_' . $token]);
        unset($_SESSION['game_record_id_' . $token]);

        jsonResponse(200, '恭喜获奖！', [
            'prize'          => $prize,
            'game_record_id' => $recordId,
            'need_exchange'  => true,
        ]);
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(500, $e->getMessage());
    }
}

/**
 * 获取格子数据（用于页面刷新）
 */
function apiGrid() {
    $user = requireLogin();
    $token = $_GET['token'] ?? '';
    if (empty($token)) jsonResponse(400, '参数错误');

    startSession();
    $grid = json_decode($_SESSION['game_grid_' . $token] ?? '[]', true);

    $record = db()->fetchOne(
        "SELECT * FROM pp_game_records WHERE session_token = ? AND user_id = ?",
        [$token, $user['id']]
    );

    jsonResponse(200, 'ok', [
        'grid'       => $grid,
        'locked_ids' => $record ? array_filter(explode(',', $record['locked_prizes'] ?? '')) : [],
        'status'     => $record['status'] ?? -1,
    ]);
}
