<?php
/**
 * 用户管理页面
 * BookMart 后台管理系统
 */

$pageTitle = '用户管理';
$breadcrumbs = [
    ['title' => '用户管理']
];

require_once 'includes/header.php';

$auth->requirePermission('manage_users');

$db = Database::getInstance();

// 处理搜索和筛选
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$dateRange = $_GET['date_range'] ?? '';
$sort = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'DESC';
$page = max(1, intval($_GET['page'] ?? 1));
$pageSize = 20;

// 构建查询条件
$whereConditions = ['1=1'];
$params = [];

if ($search) {
    $whereConditions[] = "(username LIKE ? OR real_name LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($status) {
    $whereConditions[] = "status = ?";
    $params[] = $status;
}

if ($dateRange) {
    switch ($dateRange) {
        case 'today':
            $whereConditions[] = "DATE(created_at) = CURDATE()";
            break;
        case 'week':
            $whereConditions[] = "created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $whereConditions[] = "created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
    }
}

$whereClause = implode(' AND ', $whereConditions);

// 排序字段映射
$sortFields = [
    'created_at' => 'created_at',
    'username' => 'username',
    'real_name' => 'real_name',
    'email' => 'email',
    'login_count' => 'login_count',
    'last_login' => 'last_login'
];

$sortField = $sortFields[$sort] ?? 'created_at';
$orderDirection = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

// 查询用户数据
$sql = "SELECT u.*, 
               (SELECT COUNT(*) FROM orders WHERE user_id = u.id) as order_count,
               (SELECT COALESCE(SUM(final_amount), 0) FROM orders WHERE user_id = u.id AND payment_status = 'paid') as total_spent
        FROM users u 
        WHERE {$whereClause} 
        ORDER BY {$sortField} {$orderDirection}";

$result = $db->paginate($sql, $params, $page, $pageSize);
$users = $result['data'];
$pagination = $result['pagination'];

// 统计数据
$totalUsers = $db->count('users');
$activeUsers = $db->count('users', 'status = ?', ['active']);
$todayRegistrations = $db->count('users', 'DATE(created_at) = CURDATE()');
$weeklyActive = $db->count('users', 'last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY)');

// 处理用户操作
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        if (!Utils::validateCSRFToken($_POST['csrf_token'] ?? '')) {
            throw new Exception('安全验证失败');
        }

        switch ($_POST['action']) {
            case 'toggle_status':
                $userId = intval($_POST['user_id'] ?? 0);
                $currentStatus = $_POST['current_status'] ?? '';
                $newStatus = $currentStatus === 'active' ? 'inactive' : 'active';
                
                $db->update('users', ['status' => $newStatus], 'id = ?', [$userId]);
                Utils::log("管理员 {$currentAdmin['username']} 更改用户 {$userId} 状态为: {$newStatus}", 'INFO', 'admin_users.log');
                Utils::jsonResponse(['success' => true, 'message' => '用户状态已更新']);
                break;

            case 'reset_password':
                $userId = intval($_POST['user_id'] ?? 0);
                $newPassword = '123456'; // 默认密码
                $hashedPassword = Utils::hashPassword($newPassword);
                
                $db->update('users', ['password' => $hashedPassword], 'id = ?', [$userId]);
                Utils::log("管理员 {$currentAdmin['username']} 重置用户 {$userId} 密码", 'INFO', 'admin_users.log');
                Utils::jsonResponse(['success' => true, 'message' => '密码已重置为: 123456']);
                break;

            case 'batch_active':
                $ids = $_POST['ids'] ?? [];
                if (!empty($ids)) {
                    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                    $db->query("UPDATE users SET status = 'active' WHERE id IN ({$placeholders})", $ids);
                    Utils::jsonResponse(['success' => true, 'message' => '已激活 ' . count($ids) . ' 个用户']);
                }
                break;

            case 'batch_inactive':
                $ids = $_POST['ids'] ?? [];
                if (!empty($ids)) {
                    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                    $db->query("UPDATE users SET status = 'inactive' WHERE id IN ({$placeholders})", $ids);
                    Utils::jsonResponse(['success' => true, 'message' => '已禁用 ' . count($ids) . ' 个用户']);
                }
                break;
        }
    } catch (Exception $e) {
        Utils::jsonResponse(['success' => false, 'message' => $e->getMessage()]);
    }
}

$csrfToken = Utils::generateCSRFToken();
?>

<meta name="csrf-token" content="<?= $csrfToken ?>">

<!-- 统计卡片 -->
<div class="row mb-4">
    <div class="col-lg-3 col-md-6">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="ml-3">
                    <div class="h4 mb-0"><?= number_format($totalUsers) ?></div>
                    <div class="text-muted">用户总数</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon" style="background: linear-gradient(135deg, #28a745, #20c997);">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="ml-3">
                    <div class="h4 mb-0"><?= number_format($activeUsers) ?></div>
                    <div class="text-muted">活跃用户</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon" style="background: linear-gradient(135deg, #ffc107, #fd7e14);">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="ml-3">
                    <div class="h4 mb-0"><?= number_format($todayRegistrations) ?></div>
                    <div class="text-muted">今日注册</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon" style="background: linear-gradient(135deg, #17a2b8, #6f42c1);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="ml-3">
                    <div class="h4 mb-0"><?= number_format($weeklyActive) ?></div>
                    <div class="text-muted">7天活跃</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 搜索和筛选 -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" 
                       placeholder="搜索用户名、姓名、邮箱、手机号...">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">所有状态</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>正常</option>
                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>禁用</option>
                    <option value="banned" <?= $status === 'banned' ? 'selected' : '' ?>>封禁</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="date_range" class="form-select">
                    <option value="">注册时间</option>
                    <option value="today" <?= $dateRange === 'today' ? 'selected' : '' ?>>今天</option>
                    <option value="week" <?= $dateRange === 'week' ? 'selected' : '' ?>>最近7天</option>
                    <option value="month" <?= $dateRange === 'month' ? 'selected' : '' ?>>最近30天</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="sort" class="form-select">
                    <option value="created_at" <?= $sort === 'created_at' ? 'selected' : '' ?>>注册时间</option>
                    <option value="last_login" <?= $sort === 'last_login' ? 'selected' : '' ?>>最后登录</option>
                    <option value="login_count" <?= $sort === 'login_count' ? 'selected' : '' ?>>登录次数</option>
                    <option value="username" <?= $sort === 'username' ? 'selected' : '' ?>>用户名</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="fas fa-search mr-1"></i>搜索
                </button>
            </div>
        </form>
    </div>
</div>

<!-- 批量操作 -->
<div class="batch-actions" style="display: none;">
    <div class="alert alert-info">
        已选择 <span class="selected-count">0</span> 个用户
        <div class="float-right">
            <button type="button" class="btn btn-sm btn-success btn-batch-active" data-url="users.php">
                <i class="fas fa-check mr-1"></i>批量激活
            </button>
            <button type="button" class="btn btn-sm btn-warning btn-batch-inactive" data-url="users.php">
                <i class="fas fa-ban mr-1"></i>批量禁用
            </button>
            <button type="button" class="btn btn-sm btn-info" onclick="batchExport()">
                <i class="fas fa-download mr-1"></i>批量导出
            </button>
        </div>
    </div>
</div>

<!-- 用户列表 -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-list mr-2"></i>
            用户列表 (共 <?= number_format($pagination['total_records']) ?> 个)
        </h3>
        <div class="card-tools">
            <button type="button" class="btn btn-success btn-sm" onclick="exportAllUsers()">
                <i class="fas fa-download mr-1"></i>导出全部
            </button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th style="width: 40px;">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="selectAll">
                                <label class="form-check-label" for="selectAll"></label>
                            </div>
                        </th>
                        <th style="width: 60px;">头像</th>
                        <th>用户信息</th>
                        <th>联系方式</th>
                        <th>消费统计</th>
                        <th>登录信息</th>
                        <th>状态</th>
                        <th>注册时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <div class="form-check">
                                <input class="form-check-input item-checkbox" type="checkbox" value="<?= $user['id'] ?>">
                            </div>
                        </td>
                        <td>
                            <img src="<?= $user['avatar'] ?: 'https://ui-avatars.com/api/?name=' . urlencode($user['real_name'] ?: $user['username']) . '&background=667eea&color=fff' ?>" 
                                 alt="Avatar" class="img-circle" style="width: 40px; height: 40px;">
                        </td>
                        <td>
                            <div>
                                <strong><?= htmlspecialchars($user['username']) ?></strong>
                                <?php if ($user['real_name']): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($user['real_name']) ?></small>
                                <?php endif; ?>
                                <br><small class="text-muted">ID: <?= $user['id'] ?></small>
                            </div>
                        </td>
                        <td>
                            <div>
                                <i class="fas fa-envelope mr-1"></i><?= htmlspecialchars($user['email']) ?>
                                <?php if (!$user['email_verified']): ?>
                                    <span class="badge badge-warning badge-sm ml-1">未验证</span>
                                <?php endif; ?>
                                <?php if ($user['phone']): ?>
                                    <br><i class="fas fa-phone mr-1"></i><?= htmlspecialchars($user['phone']) ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div>
                                <strong class="text-success"><?= Utils::formatMoney($user['total_spent']) ?></strong>
                                <br><small class="text-muted"><?= number_format($user['order_count']) ?> 个订单</small>
                            </div>
                        </td>
                        <td>
                            <div>
                                <span class="badge badge-info"><?= number_format($user['login_count']) ?> 次</span>
                                <?php if ($user['last_login']): ?>
                                    <br><small class="text-muted"><?= Utils::formatDateTime($user['last_login'], 'm-d H:i') ?></small>
                                <?php else: ?>
                                    <br><small class="text-muted">从未登录</small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div class="form-check form-switch">
                                <input class="form-check-input status-toggle" type="checkbox" 
                                       <?= $user['status'] === 'active' ? 'checked' : '' ?>
                                       data-url="users.php" 
                                       data-user-id="<?= $user['id'] ?>"
                                       data-status="<?= $user['status'] ?>">
                            </div>
                            <?php
                            $statusMap = [
                                'active' => ['正常', 'success'],
                                'inactive' => ['禁用', 'secondary'],
                                'banned' => ['封禁', 'danger']
                            ];
                            $statusInfo = $statusMap[$user['status']] ?? ['未知', 'dark'];
                            ?>
                            <small class="text-<?= $statusInfo[1] ?>"><?= $statusInfo[0] ?></small>
                        </td>
                        <td>
                            <?= Utils::formatDateTime($user['created_at'], 'Y-m-d') ?>
                        </td>
                        <td>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-primary dropdown-toggle" 
                                        type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-cog"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a class="dropdown-item" href="users_detail.php?id=<?= $user['id'] ?>">
                                            <i class="fas fa-eye mr-2"></i>查看详情
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="users_edit.php?id=<?= $user['id'] ?>">
                                            <i class="fas fa-edit mr-2"></i>编辑资料
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="orders.php?search=<?= urlencode($user['email']) ?>">
                                            <i class="fas fa-shopping-cart mr-2"></i>查看订单
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <a class="dropdown-item reset-password" href="#" 
                                           data-user-id="<?= $user['id'] ?>" data-username="<?= htmlspecialchars($user['username']) ?>">
                                            <i class="fas fa-key mr-2"></i>重置密码
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item text-warning" href="#" 
                                           onclick="sendNotification(<?= $user['id'] ?>)">
                                            <i class="fas fa-bell mr-2"></i>发送通知
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php if ($pagination['total_pages'] > 1): ?>
    <div class="card-footer">
        <?php
        $baseUrl = "users.php?search=" . urlencode($search) . "&status={$status}&date_range={$dateRange}&sort={$sort}&order={$order}";
        echo Utils::generatePagination($pagination, $baseUrl);
        ?>
    </div>
    <?php endif; ?>
</div>

<!-- 重置密码确认模态框 -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">重置用户密码</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle mr-2"></i>
                    确定要重置用户 <strong id="reset_username"></strong> 的密码吗？
                </div>
                <p class="text-muted">密码将被重置为默认密码：<code>123456</code></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                <button type="button" class="btn btn-warning" id="confirmResetPassword">确认重置</button>
            </div>
        </div>
    </div>
</div>

<?php
$additionalJS = "
<script>
// 状态切换
$(document).on('change', '.status-toggle', function() {
    const checkbox = $(this);
    const userId = checkbox.data('user-id');
    const currentStatus = checkbox.data('status');
    
    $.ajax({
        url: 'users.php',
        method: 'POST',
        data: {
            action: 'toggle_status',
            user_id: userId,
            current_status: currentStatus,
            csrf_token: $('meta[name=\"csrf-token\"]').attr('content')
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                location.reload();
            } else {
                showAlert('error', response.message);
                checkbox.prop('checked', !checkbox.prop('checked'));
            }
        },
        error: function() {
            showAlert('error', '操作失败');
            checkbox.prop('checked', !checkbox.prop('checked'));
        }
    });
});

// 重置密码
let currentResetUserId = null;

$(document).on('click', '.reset-password', function(e) {
    e.preventDefault();
    
    currentResetUserId = $(this).data('user-id');
    const username = $(this).data('username');
    
    $('#reset_username').text(username);
    $('#resetPasswordModal').modal('show');
});

$('#confirmResetPassword').on('click', function() {
    if (!currentResetUserId) return;
    
    $.ajax({
        url: 'users.php',
        method: 'POST',
        data: {
            action: 'reset_password',
            user_id: currentResetUserId,
            csrf_token: $('meta[name=\"csrf-token\"]').attr('content')
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showAlert('success', response.message);
                $('#resetPasswordModal').modal('hide');
            } else {
                showAlert('error', response.message);
            }
        },
        error: function() {
            showAlert('error', '网络错误，请稍后重试');
        },
        complete: function() {
            currentResetUserId = null;
        }
    });
});

// 批量激活
$(document).on('click', '.btn-batch-active', function() {
    const selected = $('.item-checkbox:checked');
    if (selected.length === 0) {
        showAlert('warning', '请选择要激活的用户');
        return;
    }

    if (confirm('确定要激活选中的 ' + selected.length + ' 个用户吗？')) {
        const ids = selected.map(function() {
            return $(this).val();
        }).get();

        $.ajax({
            url: 'users.php',
            method: 'POST',
            data: {
                action: 'batch_active',
                ids: ids,
                csrf_token: $('meta[name=\"csrf-token\"]').attr('content')
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showAlert('success', response.message);
                    location.reload();
                } else {
                    showAlert('error', response.message);
                }
            },
            error: function() {
                showAlert('error', '网络错误，请稍后重试');
            }
        });
    }
});

// 批量禁用
$(document).on('click', '.btn-batch-inactive', function() {
    const selected = $('.item-checkbox:checked');
    if (selected.length === 0) {
        showAlert('warning', '请选择要禁用的用户');
        return;
    }

    if (confirm('确定要禁用选中的 ' + selected.length + ' 个用户吗？')) {
        const ids = selected.map(function() {
            return $(this).val();
        }).get();

        $.ajax({
            url: 'users.php',
            method: 'POST',
            data: {
                action: 'batch_inactive',
                ids: ids,
                csrf_token: $('meta[name=\"csrf-token\"]').attr('content')
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showAlert('success', response.message);
                    location.reload();
                } else {
                    showAlert('error', response.message);
                }
            },
            error: function() {
                showAlert('error', '网络错误，请稍后重试');
            }
        });
    }
});

// 批量导出
function batchExport() {
    const selected = $('.item-checkbox:checked');
    if (selected.length === 0) {
        showAlert('warning', '请选择要导出的用户');
        return;
    }

    const ids = selected.map(function() {
        return $(this).val();
    }).get();

    // 创建表单进行导出
    const form = $('<form method=\"POST\" action=\"users_export.php\">')
        .append($('<input type=\"hidden\" name=\"action\" value=\"batch_export\">'))
        .append($('<input type=\"hidden\" name=\"csrf_token\" value=\"" . $csrfToken . "\">'))
        .append($('<input type=\"hidden\" name=\"ids\" value=\"' + ids.join(',') + '\">'));
    
    $('body').append(form);
    form.submit();
    form.remove();
}

// 导出全部用户
function exportAllUsers() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', '1');
    window.location.href = 'users_export.php?' + params.toString();
}

// 发送通知
function sendNotification(userId) {
    // 这里可以实现发送通知功能
    showAlert('info', '通知功能开发中...');
}
</script>
";

require_once 'includes/footer.php';
?>