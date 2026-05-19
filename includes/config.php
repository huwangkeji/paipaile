<?php
// 数据库配置
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_USER', 'root');
define('DB_PASS', 'heicat');
define('DB_NAME', 'paipai');
define('DB_CHARSET', 'utf8mb4');

// 网站基础路径
define('BASE_URL', 'http://127.0.0.1');
define('BASE_PATH', __DIR__ . '/..');

// Session配置
define('SESSION_NAME', 'PAIPAI_SID');
define('SESSION_LIFETIME', 86400 * 7); // 7天

// 上传目录
define('UPLOAD_DIR', BASE_PATH . '/uploads/prizes/');
define('UPLOAD_URL', BASE_URL . '/uploads/prizes/');

// 时区
date_default_timezone_set('Asia/Shanghai');

// 错误报告（开发时开启，生产关闭）
error_reporting(E_ALL);
ini_set('display_errors', 1);
