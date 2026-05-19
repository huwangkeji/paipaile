-- 奖拍玩具机在线版 数据库结构
-- MySQL 5.7
-- 字符集: utf8mb4

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 数据库创建（可选，若已有数据库请忽略）
-- CREATE DATABASE IF NOT EXISTS `paipai` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `paipai`;

-- ----------------------------
-- 系统配置表
-- ----------------------------
DROP TABLE IF EXISTS `pp_config`;
CREATE TABLE `pp_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `key` varchar(100) NOT NULL COMMENT '配置键',
  `value` text COMMENT '配置值',
  `desc` varchar(255) DEFAULT '' COMMENT '说明',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='系统配置';

INSERT INTO `pp_config` (`key`, `value`, `desc`) VALUES
('site_name',       '奖拍玩具机',   '网站名称'),
('site_desc',       '拍3选1，无空奖！', '网站描述'),
('register_coins',  '100',          '注册赠送金币数'),
('game_cost',       '50',           '每次游戏消耗金币'),
('grid_count',      '9',            '格子数量（建议9或12）'),
('light_speed_ms',  '120',          '灯光初始移动间隔(ms)'),
('light_slow_ms',   '400',          '灯光减速后间隔(ms)'),
('admin_username',  'admin',        '管理员账号'),
('admin_password',  '21232f297a57a5a743894a0e4a801fc3', '管理员密码MD5(默认:admin)');

-- ----------------------------
-- 用户表
-- ----------------------------
DROP TABLE IF EXISTS `pp_users`;
CREATE TABLE `pp_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL COMMENT '用户名',
  `password` varchar(64) NOT NULL COMMENT '密码(MD5)',
  `nickname` varchar(50) DEFAULT '' COMMENT '昵称',
  `avatar` varchar(255) DEFAULT '' COMMENT '头像',
  `coins` int(11) NOT NULL DEFAULT '0' COMMENT '金币余额',
  `total_wins` int(11) NOT NULL DEFAULT '0' COMMENT '累计中奖次数',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态 1正常 0禁用',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户表';

-- ----------------------------
-- 奖品表
-- ----------------------------
DROP TABLE IF EXISTS `pp_prizes`;
CREATE TABLE `pp_prizes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL COMMENT '奖品名称',
  `image` varchar(255) DEFAULT '' COMMENT '奖品图片',
  `type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '类型 1=实物 2=虚拟',
  `probability` decimal(5,2) NOT NULL DEFAULT '10.00' COMMENT '概率(百分比，总和应为100)',
  `stock` int(11) NOT NULL DEFAULT '99' COMMENT '库存(-1无限)',
  `value` varchar(255) DEFAULT '' COMMENT '虚拟奖品说明(如充值卡面值)',
  `sort` int(11) NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态 1启用 0禁用',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='奖品表';

-- 默认奖品数据（9个格子）
INSERT INTO `pp_prizes` (`name`, `image`, `type`, `probability`, `stock`, `value`, `sort`, `status`) VALUES
('高达模型', '', 1, 15.00, 99, '', 1, 1),
('奥特曼玩偶', '', 1, 15.00, 99, '', 2, 1),
('变形金刚', '', 1, 12.00, 99, '', 3, 1),
('精美手办', '', 1, 10.00, 99, '', 4, 1),
('盲盒公仔', '', 1, 13.00, 99, '', 5, 1),
('Q版玩偶', '', 1, 12.00, 99, '', 6, 1),
('积木套装', '', 1, 8.00, 99, '', 7, 1),
('游戏充值卡', '', 2, 10.00, 99, '面值50元', 8, 1),
('神秘大奖', '', 1, 5.00, 20, '', 9, 1);

-- ----------------------------
-- 游戏记录表
-- ----------------------------
DROP TABLE IF EXISTS `pp_game_records`;
CREATE TABLE `pp_game_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `cost_coins` int(11) NOT NULL DEFAULT '0' COMMENT '消耗金币',
  `session_token` varchar(64) NOT NULL COMMENT '游戏会话token',
  `locked_prizes` varchar(255) DEFAULT '' COMMENT '锁定的奖品IDs(逗号分隔)',
  `final_prize_id` int(11) DEFAULT NULL COMMENT '最终获得奖品ID',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0进行中 1已完成 2已兑换',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `finished_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `session_token` (`session_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='游戏记录';

-- ----------------------------
-- 金币流水表
-- ----------------------------
DROP TABLE IF EXISTS `pp_coin_logs`;
CREATE TABLE `pp_coin_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `type` tinyint(1) NOT NULL COMMENT '1=充值 2=消费 3=注册赠送 4=卡密充值',
  `amount` int(11) NOT NULL COMMENT '变动金额(正增负减)',
  `balance` int(11) NOT NULL COMMENT '变动后余额',
  `remark` varchar(255) DEFAULT '' COMMENT '备注',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='金币流水';

-- ----------------------------
-- 金币卡密表
-- ----------------------------
DROP TABLE IF EXISTS `pp_cdkeys`;
CREATE TABLE `pp_cdkeys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cdkey` varchar(32) NOT NULL COMMENT '卡密',
  `coins` int(11) NOT NULL DEFAULT '0' COMMENT '面值金币',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0未使用 1已使用',
  `used_by` int(11) DEFAULT NULL COMMENT '使用者用户ID',
  `used_at` datetime DEFAULT NULL COMMENT '使用时间',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `batch` varchar(50) DEFAULT '' COMMENT '批次',
  PRIMARY KEY (`id`),
  UNIQUE KEY `cdkey` (`cdkey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='金币卡密';

-- ----------------------------
-- 兑换/中奖记录表
-- ----------------------------
DROP TABLE IF EXISTS `pp_exchange_records`;
CREATE TABLE `pp_exchange_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `game_record_id` int(11) NOT NULL,
  `prize_id` int(11) NOT NULL,
  `prize_name` varchar(100) NOT NULL COMMENT '奖品名称快照',
  `prize_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1实物 2虚拟',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0待处理 1已发货/已处理 2已完成',
  -- 实物收货信息
  `realname` varchar(50) DEFAULT '' COMMENT '收件人',
  `phone` varchar(20) DEFAULT '' COMMENT '手机号',
  `province` varchar(50) DEFAULT '',
  `city` varchar(50) DEFAULT '',
  `district` varchar(50) DEFAULT '',
  `address` varchar(255) DEFAULT '' COMMENT '详细地址',
  -- 虚拟商品备注
  `remark` varchar(255) DEFAULT '' COMMENT '虚拟商品账号/备注',
  `tracking_no` varchar(100) DEFAULT '' COMMENT '物流单号',
  `admin_remark` varchar(255) DEFAULT '' COMMENT '管理员备注',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `game_record_id` (`game_record_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='兑换记录';

-- ----------------------------
-- 用户地址表
-- ----------------------------
DROP TABLE IF EXISTS `pp_addresses`;
CREATE TABLE `pp_addresses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '用户ID',
  `realname` varchar(50) NOT NULL COMMENT '收件人姓名',
  `phone` varchar(20) NOT NULL COMMENT '手机号',
  `province` varchar(50) DEFAULT '' COMMENT '省份',
  `city` varchar(50) DEFAULT '' COMMENT '城市',
  `district` varchar(50) DEFAULT '' COMMENT '区县',
  `address` varchar(255) NOT NULL COMMENT '详细地址',
  `is_default` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否默认 1是 0否',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户收货地址';

SET FOREIGN_KEY_CHECKS = 1;
