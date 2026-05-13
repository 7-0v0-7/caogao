<?php
/**
 * 管理员认证类
 * BookMart 后台管理系统
 */

require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/utils.php';

class AdminAuth {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->startSession();
    }

    /**
     * 启动会话
     */
    private function startSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(ADMIN_SESSION_NAME);
            session_start();
        }
    }

    /**
     * 管理员登录
     */
    public function login($username, $password, $remember = false) {
        try {
            // 查询管理员信息
            $admin = $this->db->fetchOne(
                "SELECT * FROM admins WHERE username = ? AND status = 'active'",
                [$username]
            );

            if (!$admin) {
                throw new Exception('用户名不存在或已被禁用');
            }

            // 验证密码
            if (!Utils::verifyPassword($password, $admin['password'])) {
                throw new Exception('密码错误');
            }

            // 更新最后登录时间
            $this->db->update(
                'admins',
                ['last_login' => date('Y-m-d H:i:s')],
                'id = ?',
                [$admin['id']]
            );

            // 设置会话
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_real_name'] = $admin['real_name'];
            $_SESSION['admin_role'] = $admin['role'];
            $_SESSION['admin_email'] = $admin['email'];
            $_SESSION['admin_avatar'] = $admin['avatar'];
            $_SESSION['login_time'] = time();

            // 记住我功能
            if ($remember) {
                $token = Utils::generateRandomString(64);
                setcookie('admin_remember_token', $token, time() + (86400 * 30), '/'); // 30天
                
                // 这里可以将token存储到数据库中，实现更安全的记住我功能
            }

            Utils::log("管理员 {$username} 登录成功", 'INFO', 'admin_login.log');
            return true;

        } catch (Exception $e) {
            Utils::log("管理员 {$username} 登录失败: " . $e->getMessage(), 'WARNING', 'admin_login.log');
            throw $e;
        }
    }

    /**
     * 检查是否已登录
     */
    public function isLoggedIn() {
        if (!isset($_SESSION['admin_id'])) {
            return false;
        }

        // 检查会话超时
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > SESSION_TIMEOUT) {
            $this->logout();
            return false;
        }

        // 更新最后活动时间
        $_SESSION['login_time'] = time();
        return true;
    }

    /**
     * 获取当前登录的管理员信息
     */
    public function getCurrentAdmin() {
        if (!$this->isLoggedIn()) {
            return null;
        }

        return [
            'id' => $_SESSION['admin_id'],
            'username' => $_SESSION['admin_username'],
            'real_name' => $_SESSION['admin_real_name'],
            'role' => $_SESSION['admin_role'],
            'email' => $_SESSION['admin_email'],
            'avatar' => $_SESSION['admin_avatar']
        ];
    }

    /**
     * 检查权限
     */
    public function hasPermission($permission) {
        $admin = $this->getCurrentAdmin();
        if (!$admin) {
            return false;
        }

        $role = $admin['role'];
        
        // 超级管理员拥有所有权限
        if ($role === 'super_admin') {
            return true;
        }

        // 定义权限映射
        $permissions = [
            'admin' => [
                'view_dashboard',
                'manage_books',
                'manage_orders',
                'manage_users',
                'view_reports'
            ],
            'editor' => [
                'view_dashboard',
                'manage_books'
            ]
        ];

        return isset($permissions[$role]) && in_array($permission, $permissions[$role]);
    }

    /**
     * 要求登录
     */
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            Utils::redirect('login.php', '请先登录', 'warning');
        }
    }

    /**
     * 要求权限
     */
    public function requirePermission($permission) {
        $this->requireLogin();
        
        if (!$this->hasPermission($permission)) {
            Utils::redirect('index.php', '您没有执行此操作的权限', 'error');
        }
    }

    /**
     * 管理员登出
     */
    public function logout() {
        $username = $_SESSION['admin_username'] ?? 'unknown';
        
        // 清除会话
        session_unset();
        session_destroy();
        
        // 清除记住我cookie
        if (isset($_COOKIE['admin_remember_token'])) {
            setcookie('admin_remember_token', '', time() - 3600, '/');
        }

        Utils::log("管理员 {$username} 退出登录", 'INFO', 'admin_login.log');
    }

    /**
     * 修改密码
     */
    public function changePassword($oldPassword, $newPassword) {
        $admin = $this->getCurrentAdmin();
        if (!$admin) {
            throw new Exception('请先登录');
        }

        // 获取当前密码哈希
        $current = $this->db->fetchOne(
            "SELECT password FROM admins WHERE id = ?",
            [$admin['id']]
        );

        if (!Utils::verifyPassword($oldPassword, $current['password'])) {
            throw new Exception('原密码错误');
        }

        // 更新密码
        $hashedPassword = Utils::hashPassword($newPassword);
        $this->db->update(
            'admins',
            ['password' => $hashedPassword],
            'id = ?',
            [$admin['id']]
        );

        Utils::log("管理员 {$admin['username']} 修改密码", 'INFO', 'admin_security.log');
        return true;
    }

    /**
     * 更新个人资料
     */
    public function updateProfile($data) {
        $admin = $this->getCurrentAdmin();
        if (!$admin) {
            throw new Exception('请先登录');
        }

        $allowedFields = ['real_name', 'email', 'avatar'];
        $updateData = [];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        if (empty($updateData)) {
            throw new Exception('没有需要更新的数据');
        }

        // 验证邮箱格式
        if (isset($updateData['email']) && !Utils::validateEmail($updateData['email'])) {
            throw new Exception('邮箱格式不正确');
        }

        // 检查邮箱是否已存在
        if (isset($updateData['email'])) {
            $existing = $this->db->fetchOne(
                "SELECT id FROM admins WHERE email = ? AND id != ?",
                [$updateData['email'], $admin['id']]
            );
            if ($existing) {
                throw new Exception('该邮箱已被其他管理员使用');
            }
        }

        $this->db->update('admins', $updateData, 'id = ?', [$admin['id']]);

        // 更新会话信息
        foreach ($updateData as $key => $value) {
            $_SESSION['admin_' . $key] = $value;
        }

        Utils::log("管理员 {$admin['username']} 更新个人资料", 'INFO', 'admin_profile.log');
        return true;
    }
}
?>