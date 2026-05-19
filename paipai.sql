-- phpMyAdmin SQL Dump
-- version 4.8.5
-- https://www.phpmyadmin.net/
--
-- 主机： localhost
-- 生成日期： 2026-05-14 01:02:10
-- 服务器版本： 5.7.26
-- PHP 版本： 7.3.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 数据库： `paipai`
--

-- --------------------------------------------------------

--
-- 表的结构 `pp_addresses`
--

CREATE TABLE `pp_addresses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `realname` varchar(50) NOT NULL COMMENT '收件人姓名',
  `phone` varchar(20) NOT NULL COMMENT '手机号',
  `province` varchar(50) DEFAULT '' COMMENT '省份',
  `city` varchar(50) DEFAULT '' COMMENT '城市',
  `district` varchar(50) DEFAULT '' COMMENT '区县',
  `address` varchar(255) NOT NULL COMMENT '详细地址',
  `is_default` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否默认 1是 0否',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户收货地址';

-- --------------------------------------------------------

--
-- 表的结构 `pp_announcements`
--

CREATE TABLE `pp_announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL COMMENT '公告标题',
  `content` text NOT NULL COMMENT '公告内容',
  `type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1普通 2重要',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1显示 0隐藏',
  `sort_order` int(11) NOT NULL DEFAULT '0' COMMENT '排序',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统公告';

--
-- 转存表中的数据 `pp_announcements`
--

INSERT INTO `pp_announcements` (`id`, `title`, `content`, `type`, `status`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, '欢迎使用奖拍玩具机', '拍3选1，无空奖！祝您玩得开心~', 1, 1, 0, '2026-05-13 23:14:36', '2026-05-13 23:14:36'),
(2, '账号问题', '请自行保存账号和密码，程序不具备账号密码找回', 2, 1, 0, '2026-05-13 23:51:15', '2026-05-13 23:51:15');

-- --------------------------------------------------------

--
-- 表的结构 `pp_cdkeys`
--

CREATE TABLE `pp_cdkeys` (
  `id` int(11) NOT NULL,
  `cdkey` varchar(32) NOT NULL COMMENT '卡密',
  `coins` int(11) NOT NULL DEFAULT '0' COMMENT '面值金币',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0未使用 1已使用',
  `used_by` int(11) DEFAULT NULL COMMENT '使用者用户ID',
  `used_at` datetime DEFAULT NULL COMMENT '使用时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `batch` varchar(50) DEFAULT '' COMMENT '批次'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='金币卡密';

-- --------------------------------------------------------

--
-- 表的结构 `pp_coin_logs`
--

CREATE TABLE `pp_coin_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` tinyint(1) NOT NULL COMMENT '1=充值 2=消费 3=注册赠送 4=卡密充值',
  `amount` int(11) NOT NULL COMMENT '变动金额(正增负减)',
  `balance` int(11) NOT NULL COMMENT '变动后余额',
  `remark` varchar(255) DEFAULT '' COMMENT '备注',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='金币流水';

-- --------------------------------------------------------

--
-- 表的结构 `pp_config`
--

CREATE TABLE `pp_config` (
  `id` int(11) NOT NULL,
  `key` varchar(100) NOT NULL COMMENT '配置键',
  `value` text COMMENT '配置值',
  `desc` varchar(255) DEFAULT '' COMMENT '说明',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统配置';

--
-- 转存表中的数据 `pp_config`
--

INSERT INTO `pp_config` (`id`, `key`, `value`, `desc`, `updated_at`) VALUES
(1, 'site_name', '奖拍玩具机', '网站名称', '2026-05-13 13:52:00'),
(2, 'site_desc', '拍3选1，无空奖！', '网站描述', '2026-05-13 13:52:00'),
(3, 'register_coins', '100', '注册赠送金币数', '2026-05-13 13:52:00'),
(4, 'game_cost', '50', '每次游戏消耗金币', '2026-05-13 15:24:38'),
(5, 'grid_count', '9', '格子数量（建议9或12）', '2026-05-13 16:23:18'),
(6, 'light_speed_ms', '30', '灯光初始移动间隔(ms)', '2026-05-13 14:59:29'),
(7, 'light_slow_ms', '', '灯光减速后间隔(ms)', '2026-05-13 14:59:29'),
(8, 'admin_username', 'admin', '管理员账号', '2026-05-13 13:52:00'),
(9, 'admin_password', '21232f297a57a5a743894a0e4a801fc3', '管理员密码MD5(默认:admin)', '2026-05-13 13:52:00'),
(57, 'footer_copyright', '© 2025 奖拍玩具机', '', '2026-05-13 15:24:25'),
(119, 'card_secret_url', 'https://www.youtube.com/', '', '2026-05-13 15:58:23'),
(121, 'light_speed_ranges', '10-50,20-80,30-120,50-200', '', '2026-05-13 15:58:23');

-- --------------------------------------------------------

--
-- 表的结构 `pp_exchange_records`
--

CREATE TABLE `pp_exchange_records` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `game_record_id` int(11) NOT NULL,
  `prize_id` int(11) NOT NULL,
  `prize_name` varchar(100) NOT NULL COMMENT '奖品名称快照',
  `prize_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1实物 2虚拟',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0待处理 1已发货/已处理 2已完成',
  `realname` varchar(50) DEFAULT '' COMMENT '收件人',
  `phone` varchar(20) DEFAULT '' COMMENT '手机号',
  `province` varchar(50) DEFAULT '',
  `city` varchar(50) DEFAULT '',
  `district` varchar(50) DEFAULT '',
  `address` varchar(255) DEFAULT '' COMMENT '详细地址',
  `remark` varchar(255) DEFAULT '' COMMENT '虚拟商品账号/备注',
  `tracking_no` varchar(100) DEFAULT '' COMMENT '物流单号',
  `admin_remark` varchar(255) DEFAULT '' COMMENT '管理员备注',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='兑换记录';

-- --------------------------------------------------------

--
-- 表的结构 `pp_game_records`
--

CREATE TABLE `pp_game_records` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `cost_coins` int(11) NOT NULL DEFAULT '0' COMMENT '消耗金币',
  `session_token` varchar(64) NOT NULL COMMENT '游戏会话token',
  `locked_prizes` varchar(255) DEFAULT '' COMMENT '锁定的奖品IDs(逗号分隔)',
  `final_prize_id` int(11) DEFAULT NULL COMMENT '最终获得奖品ID',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0进行中 1已完成 2已兑换',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `finished_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='游戏记录';

-- --------------------------------------------------------

--
-- 表的结构 `pp_prizes`
--

CREATE TABLE `pp_prizes` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL COMMENT '奖品名称',
  `image` varchar(255) DEFAULT '' COMMENT '奖品图片',
  `type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '类型 1=实物 2=虚拟',
  `probability` decimal(5,2) NOT NULL DEFAULT '10.00' COMMENT '概率(百分比，总和应为100)',
  `stock` int(11) NOT NULL DEFAULT '99' COMMENT '库存(-1无限)',
  `value` varchar(255) DEFAULT '' COMMENT '虚拟奖品说明(如充值卡面值)',
  `sort` int(11) NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态 1启用 0禁用',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='奖品表';

--
-- 转存表中的数据 `pp_prizes`
--

INSERT INTO `pp_prizes` (`id`, `name`, `image`, `type`, `probability`, `stock`, `value`, `sort`, `status`, `created_at`) VALUES
(1, '高达模型', '', 1, '15.00', 95, '', 1, 1, '2026-05-13 21:52:00'),
(2, '奥特曼玩偶', '', 1, '15.00', 94, '', 2, 1, '2026-05-13 21:52:00'),
(3, '变形金刚', '', 1, '12.00', 95, '', 3, 1, '2026-05-13 21:52:00'),
(4, '精美手办', '', 1, '10.00', 96, '', 4, 1, '2026-05-13 21:52:00'),
(5, '盲盒公仔', '', 1, '13.00', 96, '', 5, 1, '2026-05-13 21:52:00'),
(6, 'Q版玩偶', '', 1, '12.00', 95, '', 6, 1, '2026-05-13 21:52:00'),
(7, '积木套装', '', 1, '8.00', 98, '', 7, 1, '2026-05-13 21:52:00'),
(8, '游戏充值卡', '', 2, '10.00', 95, '面值50元', 8, 1, '2026-05-13 21:52:00'),
(9, '神秘大奖', '', 1, '5.00', 15, '', 9, 1, '2026-05-13 21:52:00'),
(10, '代码小浣熊', '', 1, '10.00', 96, '', 0, 1, '2026-05-13 22:01:32');

-- --------------------------------------------------------

--
-- 表的结构 `pp_users`
--

CREATE TABLE `pp_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL COMMENT '用户名',
  `password` varchar(64) NOT NULL COMMENT '密码(MD5)',
  `nickname` varchar(50) DEFAULT '' COMMENT '昵称',
  `avatar` varchar(255) DEFAULT '' COMMENT '头像',
  `coins` int(11) NOT NULL DEFAULT '0' COMMENT '金币余额',
  `total_wins` int(11) NOT NULL DEFAULT '0' COMMENT '累计中奖次数',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态 1正常 0禁用',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

--
-- 转储表的索引
--

--
-- 表的索引 `pp_addresses`
--
ALTER TABLE `pp_addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- 表的索引 `pp_announcements`
--
ALTER TABLE `pp_announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `status` (`status`);

--
-- 表的索引 `pp_cdkeys`
--
ALTER TABLE `pp_cdkeys`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cdkey` (`cdkey`);

--
-- 表的索引 `pp_coin_logs`
--
ALTER TABLE `pp_coin_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- 表的索引 `pp_config`
--
ALTER TABLE `pp_config`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `key` (`key`);

--
-- 表的索引 `pp_exchange_records`
--
ALTER TABLE `pp_exchange_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `game_record_id` (`game_record_id`);

--
-- 表的索引 `pp_game_records`
--
ALTER TABLE `pp_game_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `session_token` (`session_token`);

--
-- 表的索引 `pp_prizes`
--
ALTER TABLE `pp_prizes`
  ADD PRIMARY KEY (`id`);

--
-- 表的索引 `pp_users`
--
ALTER TABLE `pp_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- 在导出的表使用AUTO_INCREMENT
--

--
-- 使用表AUTO_INCREMENT `pp_addresses`
--
ALTER TABLE `pp_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用表AUTO_INCREMENT `pp_announcements`
--
ALTER TABLE `pp_announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用表AUTO_INCREMENT `pp_cdkeys`
--
ALTER TABLE `pp_cdkeys`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- 使用表AUTO_INCREMENT `pp_coin_logs`
--
ALTER TABLE `pp_coin_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- 使用表AUTO_INCREMENT `pp_config`
--
ALTER TABLE `pp_config`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=140;

--
-- 使用表AUTO_INCREMENT `pp_exchange_records`
--
ALTER TABLE `pp_exchange_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- 使用表AUTO_INCREMENT `pp_game_records`
--
ALTER TABLE `pp_game_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- 使用表AUTO_INCREMENT `pp_prizes`
--
ALTER TABLE `pp_prizes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- 使用表AUTO_INCREMENT `pp_users`
--
ALTER TABLE `pp_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
