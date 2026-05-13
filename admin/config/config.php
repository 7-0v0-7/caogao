<?php
/**
 * 数据库配置文件
 * BookMart 后台管理系统
 */

// 数据库连接配置
define('DB_HOST', 'localhost');
define('DB_NAME', 'bookmart');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// 应用配置
define('APP_NAME', 'BookMart 后台管理系统');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost');

// 安全配置
define('ADMIN_SESSION_NAME', 'bookmart_admin_session');
define('SESSION_TIMEOUT', 3600); // 1小时
define('CSRF_TOKEN_NAME', 'csrf_token');

// 文件上传配置
define('UPLOAD_PATH', '../uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// 分页配置
define('DEFAULT_PAGE_SIZE', 10);
define('MAX_PAGE_SIZE', 100);

// 日志配置
define('LOG_PATH', 'logs/');
define('LOG_LEVEL', 'INFO'); // DEBUG, INFO, WARNING, ERROR

// 时区设置
date_default_timezone_set('Asia/Shanghai');

// 错误报告（生产环境请设置为0）
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 设置字符编码
mb_internal_encoding('UTF-8');
?>