<?php
/**
 * 后台管理系统头部模板
 */

require_once 'auth.php';

$auth = new AdminAuth();
$auth->requireLogin();

$currentAdmin = $auth->getCurrentAdmin();
$flashMessage = Utils::getFlashMessage();
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Dashboard' ?> - <?= APP_NAME ?></title>
    
    <!-- CSS框架 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    
    <!-- 自定义样式 -->
    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
            --dark-color: #343a40;
            --light-color: #f8f9fa;
        }

        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f6f9;
        }

        .main-sidebar {
            background: linear-gradient(180deg, var(--primary-color), var(--secondary-color));
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .brand-link {
            background: rgba(255,255,255,0.1);
            border-bottom: 1px solid rgba(255,255,255,0.2);
            color: white !important;
            font-weight: 600;
        }

        .brand-link:hover {
            color: rgba(255,255,255,0.9) !important;
            background: rgba(255,255,255,0.15);
        }

        .nav-sidebar .nav-item > .nav-link {
            color: rgba(255,255,255,0.9);
            border-radius: 8px;
            margin: 2px 8px;
            transition: all 0.3s ease;
        }

        .nav-sidebar .nav-item > .nav-link:hover {
            background: rgba(255,255,255,0.15);
            color: white;
            transform: translateX(5px);
        }

        .nav-sidebar .nav-item > .nav-link.active {
            background: rgba(255,255,255,0.2);
            color: white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        .navbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-bottom: none;
        }

        .content-wrapper {
            background: #f4f6f9;
            min-height: calc(100vh - 57px);
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 5px 30px rgba(0,0,0,0.12);
            transform: translateY(-2px);
        }

        .card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 12px 12px 0 0 !important;
            border: none;
            padding: 1rem 1.5rem;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            border-radius: 8px;
            padding: 8px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .table {
            border-radius: 8px;
            overflow: hidden;
        }

        .table thead th {
            background: #f8f9fa;
            border: none;
            font-weight: 600;
            color: #495057;
            padding: 1rem;
        }

        .table tbody td {
            border: none;
            padding: 1rem;
            vertical-align: middle;
        }

        .table tbody tr {
            border-bottom: 1px solid #e9ecef;
            transition: all 0.2s ease;
        }

        .table tbody tr:hover {
            background: #f8f9fa;
        }

        .badge {
            font-size: 0.75rem;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 500;
        }

        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 10px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .alert {
            border: none;
            border-radius: 8px;
            padding: 1rem 1.5rem;
        }

        .dropdown-menu {
            border: none;
            border-radius: 8px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .breadcrumb {
            background: transparent;
            padding: 0;
            margin: 0;
        }

        .breadcrumb-item a {
            color: var(--primary-color);
            text-decoration: none;
        }

        .user-panel {
            border-bottom: 1px solid rgba(255,255,255,0.2);
            padding: 1rem;
        }

        .user-panel .image img {
            border: 2px solid rgba(255,255,255,0.3);
        }

        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stats-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        }

        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 768px) {
            .main-sidebar {
                margin-left: -250px;
            }
            
            .sidebar-open .main-sidebar {
                margin-left: 0;
            }
            
            .content-wrapper {
                margin-left: 0;
            }
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
    <div class="wrapper">
        
        <!-- 顶部导航栏 -->
        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <!-- 左侧菜单按钮 -->
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button">
                        <i class="fas fa-bars"></i>
                    </a>
                </li>
            </ul>

            <!-- 右侧菜单 -->
            <ul class="navbar-nav ml-auto">
                <!-- 通知 -->
                <li class="nav-item dropdown">
                    <a class="nav-link" data-toggle="dropdown" href="#">
                        <i class="far fa-bell"></i>
                        <span class="badge badge-warning navbar-badge">3</span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                        <span class="dropdown-item dropdown-header">3 条通知</span>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item">
                            <i class="fas fa-shopping-cart mr-2"></i> 新订单 #12345
                            <span class="float-right text-muted text-sm">3 分钟前</span>
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item">
                            <i class="fas fa-users mr-2"></i> 新用户注册
                            <span class="float-right text-muted text-sm">12 分钟前</span>
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="#" class="dropdown-item dropdown-footer">查看所有通知</a>
                    </div>
                </li>

                <!-- 用户菜单 -->
                <li class="nav-item dropdown">
                    <a class="nav-link" data-toggle="dropdown" href="#">
                        <img src="<?= $currentAdmin['avatar'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($currentAdmin['real_name']) . '&background=667eea&color=fff' ?>" 
                             alt="Avatar" class="img-size-32 img-circle mr-2">
                        <span class="d-none d-md-inline"><?= htmlspecialchars($currentAdmin['real_name']) ?></span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                        <div class="dropdown-header">
                            <strong><?= htmlspecialchars($currentAdmin['real_name']) ?></strong><br>
                            <small class="text-muted"><?= htmlspecialchars($currentAdmin['email']) ?></small>
                        </div>
                        <div class="dropdown-divider"></div>
                        <a href="profile.php" class="dropdown-item">
                            <i class="fas fa-user mr-2"></i> 个人资料
                        </a>
                        <a href="settings.php" class="dropdown-item">
                            <i class="fas fa-cog mr-2"></i> 系统设置
                        </a>
                        <div class="dropdown-divider"></div>
                        <a href="logout.php" class="dropdown-item">
                            <i class="fas fa-sign-out-alt mr-2"></i> 退出登录
                        </a>
                    </div>
                </li>
            </ul>
        </nav>

        <!-- 左侧边栏 -->
        <aside class="main-sidebar sidebar-dark-primary elevation-4">
            <!-- 品牌Logo -->
            <a href="index.php" class="brand-link">
                <i class="fas fa-book brand-image"></i>
                <span class="brand-text font-weight-light">BookMart Admin</span>
            </a>

            <!-- 侧边栏 -->
            <div class="sidebar">
                <!-- 用户信息 -->
                <div class="user-panel mt-3 pb-3 mb-3 d-flex">
                    <div class="image">
                        <img src="<?= $currentAdmin['avatar'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($currentAdmin['real_name']) . '&background=667eea&color=fff' ?>" 
                             class="img-circle elevation-2" alt="User Image">
                    </div>
                    <div class="info">
                        <a href="profile.php" class="d-block text-white">
                            <?= htmlspecialchars($currentAdmin['real_name']) ?>
                        </a>
                        <small class="text-white-50"><?= htmlspecialchars($currentAdmin['role']) ?></small>
                    </div>
                </div>

                <!-- 导航菜单 -->
                <nav class="mt-2">
                    <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                        
                        <!-- 仪表板 -->
                        <li class="nav-item">
                            <a href="index.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-tachometer-alt"></i>
                                <p>仪表板</p>
                            </a>
                        </li>

                        <!-- 图书管理 -->
                        <?php if ($auth->hasPermission('manage_books')): ?>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="nav-icon fas fa-book"></i>
                                <p>
                                    图书管理
                                    <i class="fas fa-angle-left right"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="books.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'books.php' ? 'active' : '' ?>">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>图书列表</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="books_add.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'books_add.php' ? 'active' : '' ?>">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>添加图书</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="categories.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : '' ?>">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>分类管理</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <?php endif; ?>

                        <!-- 订单管理 -->
                        <?php if ($auth->hasPermission('manage_orders')): ?>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="nav-icon fas fa-shopping-cart"></i>
                                <p>
                                    订单管理
                                    <i class="fas fa-angle-left right"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="orders.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : '' ?>">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>订单列表</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="orders_pending.php" class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>待处理订单</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <?php endif; ?>

                        <!-- 用户管理 -->
                        <?php if ($auth->hasPermission('manage_users')): ?>
                        <li class="nav-item">
                            <a href="users.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">
                                <i class="nav-icon fas fa-users"></i>
                                <p>用户管理</p>
                            </a>
                        </li>
                        <?php endif; ?>

                        <!-- 数据报表 -->
                        <?php if ($auth->hasPermission('view_reports')): ?>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="nav-icon fas fa-chart-bar"></i>
                                <p>
                                    数据报表
                                    <i class="fas fa-angle-left right"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="reports_sales.php" class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>销售报表</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="reports_users.php" class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>用户统计</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <?php endif; ?>

                        <!-- 系统设置 -->
                        <?php if ($auth->hasPermission('manage_system')): ?>
                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <i class="nav-icon fas fa-cog"></i>
                                <p>
                                    系统设置
                                    <i class="fas fa-angle-left right"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="settings.php" class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>基础设置</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="admins.php" class="nav-link">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>管理员管理</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <?php endif; ?>

                    </ul>
                </nav>
            </div>
        </aside>

        <!-- 主要内容区域 -->
        <div class="content-wrapper">
            
            <!-- 页面头部 -->
            <?php if (isset($pageTitle)): ?>
            <div class="content-header">
                <div class="container-fluid">
                    <div class="row mb-2">
                        <div class="col-sm-6">
                            <h1 class="m-0"><?= htmlspecialchars($pageTitle) ?></h1>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-right">
                                <li class="breadcrumb-item"><a href="index.php">首页</a></li>
                                <?php if (isset($breadcrumbs) && is_array($breadcrumbs)): ?>
                                    <?php foreach ($breadcrumbs as $breadcrumb): ?>
                                        <?php if (isset($breadcrumb['url'])): ?>
                                            <li class="breadcrumb-item"><a href="<?= $breadcrumb['url'] ?>"><?= htmlspecialchars($breadcrumb['title']) ?></a></li>
                                        <?php else: ?>
                                            <li class="breadcrumb-item active"><?= htmlspecialchars($breadcrumb['title']) ?></li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- 闪存消息 -->
            <?php if ($flashMessage): ?>
            <div class="content-header">
                <div class="container-fluid">
                    <div class="alert alert-<?= $flashMessage['type'] == 'error' ? 'danger' : $flashMessage['type'] ?> alert-dismissible fade show" role="alert">
                        <i class="fas fa-<?= $flashMessage['type'] == 'success' ? 'check-circle' : ($flashMessage['type'] == 'error' ? 'exclamation-triangle' : 'info-circle') ?> mr-2"></i>
                        <?= htmlspecialchars($flashMessage['message']) ?>
                        <button type="button" class="close" data-dismiss="alert">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- 主要内容 -->
            <section class="content">
                <div class="container-fluid">