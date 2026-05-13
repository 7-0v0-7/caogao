<?php
/**
 * 管理员登录页面
 * BookMart 后台管理系统
 */

require_once 'includes/auth.php';

$auth = new AdminAuth();

// 如果已登录，跳转到首页
if ($auth->isLoggedIn()) {
    Utils::redirect('index.php');
}

$error = '';

// 处理登录表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']);

        if (empty($username) || empty($password)) {
            throw new Exception('请输入用户名和密码');
        }

        // 验证CSRF令牌
        if (!Utils::validateCSRFToken($_POST['csrf_token'] ?? '')) {
            throw new Exception('安全验证失败，请重新提交');
        }

        $auth->login($username, $password, $remember);
        Utils::redirect('index.php', '登录成功，欢迎回来！', 'success');

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$csrfToken = Utils::generateCSRFToken();
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理员登录 - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 900px;
            width: 100%;
        }
        
        .login-form {
            padding: 60px 50px;
        }
        
        .login-image {
            background: linear-gradient(45deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            min-height: 500px;
        }
        
        .form-control {
            border: none;
            border-bottom: 2px solid #e9ecef;
            border-radius: 0;
            padding: 15px 0;
            background: transparent;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-bottom-color: #667eea;
            box-shadow: none;
            background: transparent;
        }
        
        .form-floating {
            margin-bottom: 20px;
        }
        
        .btn-login {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            border-radius: 50px;
            padding: 15px 40px;
            font-weight: 600;
            letter-spacing: 1px;
            transition: all 0.3s ease;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .logo {
            color: #667eea;
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .welcome-text {
            color: #6c757d;
            margin-bottom: 40px;
        }
        
        .feature-item {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            color: rgba(255, 255, 255, 0.9);
        }
        
        .feature-icon {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
        }
        
        .alert {
            border: none;
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 20px;
        }
        
        .checkbox-custom {
            accent-color: #667eea;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="row g-0">
                <!-- 左侧登录表单 -->
                <div class="col-lg-6">
                    <div class="login-form">
                        <div class="text-center mb-4">
                            <div class="logo">
                                <i class="fas fa-book"></i> BookMart
                            </div>
                            <p class="welcome-text">后台管理系统</p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                <?= htmlspecialchars($error) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                            
                            <div class="form-floating">
                                <input type="text" class="form-control" id="username" name="username" 
                                       placeholder="用户名" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                                <label for="username">
                                    <i class="fas fa-user me-2"></i>用户名
                                </label>
                            </div>

                            <div class="form-floating">
                                <input type="password" class="form-control" id="password" name="password" 
                                       placeholder="密码" required>
                                <label for="password">
                                    <i class="fas fa-lock me-2"></i>密码
                                </label>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div class="form-check">
                                    <input class="form-check-input checkbox-custom" type="checkbox" 
                                           id="remember" name="remember">
                                    <label class="form-check-label text-muted" for="remember">
                                        记住我
                                    </label>
                                </div>
                                <a href="#" class="text-muted text-decoration-none">忘记密码？</a>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-login">
                                    <i class="fas fa-sign-in-alt me-2"></i>立即登录
                                </button>
                            </div>
                        </form>

                        <div class="text-center mt-4">
                            <small class="text-muted">
                                <i class="fas fa-shield-alt me-1"></i>
                                安全登录，保护您的数据隐私
                            </small>
                        </div>
                    </div>
                </div>

                <!-- 右侧功能介绍 -->
                <div class="col-lg-6">
                    <div class="login-image">
                        <div class="text-center">
                            <h3 class="mb-4">强大的管理功能</h3>
                            
                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">数据统计分析</h6>
                                    <small>实时查看销售数据和用户行为</small>
                                </div>
                            </div>

                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="fas fa-book"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">图书管理</h6>
                                    <small>轻松管理图书信息和库存</small>
                                </div>
                            </div>

                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="fas fa-shopping-cart"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">订单处理</h6>
                                    <small>高效处理用户订单和物流</small>
                                </div>
                            </div>

                            <div class="feature-item">
                                <div class="feature-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div>
                                    <h6 class="mb-1">用户管理</h6>
                                    <small>全面管理用户账户和权限</small>
                                </div>
                            </div>

                            <div class="mt-5">
                                <p class="mb-1">
                                    <i class="fas fa-clock me-2"></i>
                                    24/7 系统监控
                                </p>
                                <p>
                                    <i class="fas fa-shield-alt me-2"></i>
                                    数据安全保护
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 测试账户提示（仅开发环境） -->
    <div class="position-fixed bottom-0 start-0 p-3">
        <div class="toast show" role="alert">
            <div class="toast-header">
                <i class="fas fa-info-circle text-primary me-2"></i>
                <strong class="me-auto">测试账户</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body">
                <strong>用户名:</strong> admin<br>
                <strong>密码:</strong> admin123
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 表单验证
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const usernameField = document.getElementById('username');
            const passwordField = document.getElementById('password');

            form.addEventListener('submit', function(e) {
                let isValid = true;

                // 清除之前的错误样式
                document.querySelectorAll('.is-invalid').forEach(el => {
                    el.classList.remove('is-invalid');
                });

                // 验证用户名
                if (!usernameField.value.trim()) {
                    usernameField.classList.add('is-invalid');
                    isValid = false;
                }

                // 验证密码
                if (!passwordField.value) {
                    passwordField.classList.add('is-invalid');
                    isValid = false;
                }

                if (!isValid) {
                    e.preventDefault();
                }
            });

            // 输入时清除错误样式
            [usernameField, passwordField].forEach(field => {
                field.addEventListener('input', function() {
                    this.classList.remove('is-invalid');
                });
            });

            // 自动关闭提示
            setTimeout(function() {
                const toast = document.querySelector('.toast');
                if (toast) {
                    const bsToast = new bootstrap.Toast(toast);
                    bsToast.hide();
                }
            }, 10000);
        });
    </script>
</body>
</html>