<?php
/**
 * 退出登录
 * BookMart 后台管理系统
 */

require_once 'includes/auth.php';

$auth = new AdminAuth();
$auth->logout();

Utils::redirect('login.php', '您已安全退出登录', 'success');
?>