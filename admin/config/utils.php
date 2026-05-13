<?php
/**
 * 通用工具类
 * BookMart 后台管理系统
 */

class Utils {
    
    /**
     * 生成CSRF令牌
     */
    public static function generateCSRFToken() {
        if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }

    /**
     * 验证CSRF令牌
     */
    public static function validateCSRFToken($token) {
        return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
    }

    /**
     * 生成随机字符串
     */
    public static function generateRandomString($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }

    /**
     * 安全的密码哈希
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * 验证密码
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * 生成唯一的订单号
     */
    public static function generateOrderNo() {
        return 'BM' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    /**
     * 格式化金额
     */
    public static function formatMoney($amount, $currency = '¥') {
        return $currency . number_format($amount, 2);
    }

    /**
     * 格式化日期时间
     */
    public static function formatDateTime($datetime, $format = 'Y-m-d H:i:s') {
        if (is_string($datetime)) {
            $datetime = new DateTime($datetime);
        }
        return $datetime ? $datetime->format($format) : '';
    }

    /**
     * 转换文件大小格式
     */
    public static function formatFileSize($size) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $factor = floor((strlen($size) - 1) / 3);
        return sprintf("%.2f", $size / pow(1024, $factor)) . ' ' . $units[$factor];
    }

    /**
     * 清理HTML标签
     */
    public static function cleanHtml($string) {
        return htmlspecialchars(strip_tags($string), ENT_QUOTES, 'UTF-8');
    }

    /**
     * 生成分页HTML
     */
    public static function generatePagination($pagination, $baseUrl) {
        $html = '<nav aria-label="分页导航"><ul class="pagination justify-content-center">';
        
        // 上一页
        if ($pagination['has_prev']) {
            $prevPage = $pagination['current_page'] - 1;
            $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '&page=' . $prevPage . '">上一页</a></li>';
        } else {
            $html .= '<li class="page-item disabled"><span class="page-link">上一页</span></li>';
        }

        // 页码
        $start = max(1, $pagination['current_page'] - 2);
        $end = min($pagination['total_pages'], $pagination['current_page'] + 2);

        if ($start > 1) {
            $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '&page=1">1</a></li>';
            if ($start > 2) {
                $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
        }

        for ($i = $start; $i <= $end; $i++) {
            if ($i == $pagination['current_page']) {
                $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
            } else {
                $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '&page=' . $i . '">' . $i . '</a></li>';
            }
        }

        if ($end < $pagination['total_pages']) {
            if ($end < $pagination['total_pages'] - 1) {
                $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
            }
            $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '&page=' . $pagination['total_pages'] . '">' . $pagination['total_pages'] . '</a></li>';
        }

        // 下一页
        if ($pagination['has_next']) {
            $nextPage = $pagination['current_page'] + 1;
            $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '&page=' . $nextPage . '">下一页</a></li>';
        } else {
            $html .= '<li class="page-item disabled"><span class="page-link">下一页</span></li>';
        }

        $html .= '</ul></nav>';
        return $html;
    }

    /**
     * 文件上传处理
     */
    public static function uploadFile($file, $uploadDir = 'uploads/', $allowedTypes = null) {
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('文件上传失败');
        }

        $allowedTypes = $allowedTypes ?: ALLOWED_IMAGE_TYPES;
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($fileExtension, $allowedTypes)) {
            throw new Exception('不支持的文件类型');
        }

        if ($file['size'] > MAX_FILE_SIZE) {
            throw new Exception('文件大小超过限制');
        }

        $fileName = uniqid() . '.' . $fileExtension;
        $uploadPath = $uploadDir . $fileName;

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            throw new Exception('文件保存失败');
        }

        return $uploadPath;
    }

    /**
     * 记录日志
     */
    public static function log($message, $level = 'INFO', $file = 'system.log') {
        $logDir = LOG_PATH;
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }

        $logFile = $logDir . date('Y-m-d') . '-' . $file;
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;

        file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    }

    /**
     * 发送JSON响应
     */
    public static function jsonResponse($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * 重定向
     */
    public static function redirect($url, $message = null, $type = 'success') {
        if ($message) {
            $_SESSION['flash_message'] = $message;
            $_SESSION['flash_type'] = $type;
        }
        header('Location: ' . $url);
        exit;
    }

    /**
     * 获取并清除闪存消息
     */
    public static function getFlashMessage() {
        $message = $_SESSION['flash_message'] ?? null;
        $type = $_SESSION['flash_type'] ?? 'info';
        
        unset($_SESSION['flash_message'], $_SESSION['flash_type']);
        
        return $message ? ['message' => $message, 'type' => $type] : null;
    }

    /**
     * 验证邮箱格式
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * 验证手机号格式
     */
    public static function validatePhone($phone) {
        return preg_match('/^1[3-9]\d{9}$/', $phone);
    }

    /**
     * 截取字符串
     */
    public static function truncate($string, $length = 100, $suffix = '...') {
        if (mb_strlen($string) <= $length) {
            return $string;
        }
        return mb_substr($string, 0, $length) . $suffix;
    }
}
?>