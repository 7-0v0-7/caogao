<?php
/**
 * 系统安装检查
 * BookMart 后台管理系统
 */

// 错误显示
error_reporting(E_ALL);
ini_set('display_errors', 1);

function checkRequirement($name, $required, $current, $status) {
    $class = $status ? 'success' : 'danger';
    $icon = $status ? 'check' : 'times';
    echo "<tr class='table-{$class}'>";
    echo "<td><i class='fas fa-{$icon}'></i> {$name}</td>";
    echo "<td>{$required}</td>";
    echo "<td>{$current}</td>";
    echo "<td>" . ($status ? '通过' : '不通过') . "</td>";
    echo "</tr>";
    return $status;
}

$allPassed = true;
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookMart 系统安装检查</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .install-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
        }
    </style>
</head>
<body>
    <div class="install-header">
        <div class="container">
            <div class="row">
                <div class="col-md-12 text-center">
                    <h1><i class="fas fa-book mr-3"></i>BookMart 系统安装检查</h1>
                    <p class="lead">检查系统环境是否满足运行要求</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-10 mx-auto">
                
                <!-- PHP 环境检查 -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fab fa-php mr-2"></i>PHP 环境检查</h5>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>检查项目</th>
                                    <th>要求</th>
                                    <th>当前</th>
                                    <th>状态</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $phpVersion = PHP_VERSION;
                                $phpVersionOk = version_compare($phpVersion, '7.4.0', '>=');
                                $allPassed &= checkRequirement('PHP 版本', '>= 7.4.0', $phpVersion, $phpVersionOk);

                                $pdoLoaded = extension_loaded('pdo');
                                $allPassed &= checkRequirement('PDO 扩展', '已安装', $pdoLoaded ? '已安装' : '未安装', $pdoLoaded);

                                $pdoMysqlLoaded = extension_loaded('pdo_mysql');
                                $allPassed &= checkRequirement('PDO MySQL 扩展', '已安装', $pdoMysqlLoaded ? '已安装' : '未安装', $pdoMysqlLoaded);

                                $gdLoaded = extension_loaded('gd');
                                $allPassed &= checkRequirement('GD 扩展', '已安装', $gdLoaded ? '已安装' : '未安装', $gdLoaded);

                                $mbstringLoaded = extension_loaded('mbstring');
                                $allPassed &= checkRequirement('Mbstring 扩展', '已安装', $mbstringLoaded ? '已安装' : '未安装', $mbstringLoaded);

                                $fileinfoLoaded = extension_loaded('fileinfo');
                                $allPassed &= checkRequirement('Fileinfo 扩展', '已安装', $fileinfoLoaded ? '已安装' : '未安装', $fileinfoLoaded);
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 目录权限检查 -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-folder mr-2"></i>目录权限检查</h5>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>目录</th>
                                    <th>要求</th>
                                    <th>当前</th>
                                    <th>状态</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                // 检查上传目录
                                $uploadDir = __DIR__ . '/admin/uploads/';
                                if (!is_dir($uploadDir)) {
                                    @mkdir($uploadDir, 0755, true);
                                }
                                $uploadWritable = is_writable($uploadDir);
                                $allPassed &= checkRequirement('/admin/uploads/', '可写', $uploadWritable ? '可写' : '不可写', $uploadWritable);

                                // 检查日志目录
                                $logDir = __DIR__ . '/admin/logs/';
                                if (!is_dir($logDir)) {
                                    @mkdir($logDir, 0755, true);
                                }
                                $logWritable = is_writable($logDir);
                                $allPassed &= checkRequirement('/admin/logs/', '可写', $logWritable ? '可写' : '不可写', $logWritable);

                                // 检查配置文件
                                $configFile = __DIR__ . '/admin/config/config.php';
                                $configExists = file_exists($configFile);
                                $allPassed &= checkRequirement('/admin/config/config.php', '存在', $configExists ? '存在' : '不存在', $configExists);
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 数据库连接检查 -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-database mr-2"></i>数据库连接检查</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($configExists): ?>
                            <?php
                            require_once __DIR__ . '/admin/config/config.php';
                            require_once __DIR__ . '/admin/config/database.php';
                            
                            try {
                                $db = Database::getInstance();
                                $connection = $db->connect();
                                
                                // 检查数据库是否存在表
                                $tables = $db->fetchAll("SHOW TABLES");
                                $hasBooks = false;
                                $hasUsers = false;
                                $hasOrders = false;
                                
                                foreach ($tables as $table) {
                                    $tableName = array_values($table)[0];
                                    if ($tableName === 'books') $hasBooks = true;
                                    if ($tableName === 'users') $hasUsers = true;
                                    if ($tableName === 'orders') $hasOrders = true;
                                }
                                
                                echo '<div class="alert alert-success">';
                                echo '<i class="fas fa-check-circle mr-2"></i>数据库连接成功！';
                                echo '<br>数据库: ' . DB_NAME;
                                echo '<br>表数量: ' . count($tables);
                                echo '</div>';
                                
                                if ($hasBooks && $hasUsers && $hasOrders) {
                                    echo '<div class="alert alert-info">';
                                    echo '<i class="fas fa-info-circle mr-2"></i>检测到主要数据表已存在，系统可能已经安装。';
                                    echo '</div>';
                                }
                                
                            } catch (Exception $e) {
                                echo '<div class="alert alert-danger">';
                                echo '<i class="fas fa-exclamation-triangle mr-2"></i>数据库连接失败: ' . htmlspecialchars($e->getMessage());
                                echo '</div>';
                                $allPassed = false;
                            }
                            ?>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle mr-2"></i>
                                配置文件不存在，请先配置数据库连接信息。
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 安装状态 -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-flag-checkered mr-2"></i>安装状态</h5>
                    </div>
                    <div class="card-body text-center">
                        <?php if ($allPassed): ?>
                            <div class="alert alert-success">
                                <h4><i class="fas fa-check-circle mr-2"></i>恭喜！系统环境检查通过</h4>
                                <p>您的服务器环境满足 BookMart 的运行要求。</p>
                                <hr>
                                <a href="admin/login.php" class="btn btn-primary btn-lg">
                                    <i class="fas fa-arrow-right mr-2"></i>前往后台登录
                                </a>
                            </div>
                            
                            <div class="row mt-4">
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-body text-center">
                                            <h6>默认管理员账户</h6>
                                            <p class="mb-1"><strong>用户名:</strong> admin</p>
                                            <p><strong>密码:</strong> admin123</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card">
                                        <div class="card-body text-center">
                                            <h6>安全提醒</h6>
                                            <p class="text-muted">请在首次登录后立即修改默认密码！</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-danger">
                                <h4><i class="fas fa-exclamation-triangle mr-2"></i>系统环境检查未通过</h4>
                                <p>请根据上述检查结果修复环境问题后重新检查。</p>
                                <hr>
                                <button onclick="location.reload()" class="btn btn-warning">
                                    <i class="fas fa-redo mr-2"></i>重新检查
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 帮助信息 -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-question-circle mr-2"></i>常见问题</h5>
                    </div>
                    <div class="card-body">
                        <div class="accordion" id="helpAccordion">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help1">
                                        如何配置数据库连接？
                                    </button>
                                </h2>
                                <div id="help1" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                    <div class="accordion-body">
                                        编辑 <code>/admin/config/config.php</code> 文件，修改以下配置：
                                        <pre><code>define('DB_HOST', 'localhost');    // 数据库主机
define('DB_NAME', 'bookmart');     // 数据库名称  
define('DB_USER', 'root');         // 数据库用户名
define('DB_PASS', '');             // 数据库密码</code></pre>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help2">
                                        如何初始化数据库？
                                    </button>
                                </h2>
                                <div id="help2" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                    <div class="accordion-body">
                                        执行以下 SQL 命令：
                                        <pre><code>mysql -u root -p bookmart < admin/database/bookmart.sql</code></pre>
                                        或者使用 phpMyAdmin 导入 <code>admin/database/bookmart.sql</code> 文件。
                                    </div>
                                </div>
                            </div>

                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#help3">
                                        目录权限问题怎么解决？
                                    </button>
                                </h2>
                                <div id="help3" class="accordion-collapse collapse" data-bs-parent="#helpAccordion">
                                    <div class="accordion-body">
                                        在服务器上执行以下命令设置目录权限：
                                        <pre><code>chmod 755 admin/uploads/
chmod 755 admin/logs/</code></pre>
                                        确保 Web 服务器用户（如 www-data）有权限写入这些目录。
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <footer class="mt-5 py-4 bg-light text-center">
        <p class="text-muted">&copy; 2024 BookMart. Powered by PHP & MySQL.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>