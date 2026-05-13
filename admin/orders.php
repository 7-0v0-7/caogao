<?php
/**
 * 订单管理页面
 * BookMart 后台管理系统
 */

$pageTitle = '订单管理';
$breadcrumbs = [
    ['title' => '订单管理', 'url' => 'orders.php'],
    ['title' => '订单列表']
];

require_once 'includes/header.php';

$auth->requirePermission('manage_orders');

$db = Database::getInstance();

// 处理搜索和筛选
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$paymentStatus = $_GET['payment_status'] ?? '';
$dateRange = $_GET['date_range'] ?? '';
$sort = $_GET['sort'] ?? 'created_at';
$order = $_GET['order'] ?? 'DESC';
$page = max(1, intval($_GET['page'] ?? 1));
$pageSize = 20;

// 构建查询条件
$whereConditions = ['1=1'];
$params = [];

if ($search) {
    $whereConditions[] = "(o.order_no LIKE ? OR u.real_name LIKE ? OR u.email LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($status) {
    $whereConditions[] = "o.order_status = ?";
    $params[] = $status;
}

if ($paymentStatus) {
    $whereConditions[] = "o.payment_status = ?";
    $params[] = $paymentStatus;
}

if ($dateRange) {
    switch ($dateRange) {
        case 'today':
            $whereConditions[] = "DATE(o.created_at) = CURDATE()";
            break;
        case 'week':
            $whereConditions[] = "o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $whereConditions[] = "o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
    }
}

$whereClause = implode(' AND ', $whereConditions);

// 排序字段映射
$sortFields = [
    'created_at' => 'o.created_at',
    'order_no' => 'o.order_no',
    'final_amount' => 'o.final_amount',
    'customer' => 'u.real_name'
];

$sortField = $sortFields[$sort] ?? 'o.created_at';
$orderDirection = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

// 查询订单数据
$sql = "SELECT o.*, u.real_name, u.email, u.phone,
               COUNT(oi.id) as item_count
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE {$whereClause} 
        GROUP BY o.id
        ORDER BY {$sortField} {$orderDirection}";

$result = $db->paginate($sql, $params, $page, $pageSize);
$orders = $result['data'];
$pagination = $result['pagination'];

// 统计数据
$todayOrderCount = $db->count('orders', 'DATE(created_at) = CURDATE()');
$pendingOrderCount = $db->count('orders', 'order_status = ?', ['pending']);
$todaySales = $db->fetchOne(
    "SELECT COALESCE(SUM(final_amount), 0) as total FROM orders WHERE DATE(created_at) = CURDATE() AND payment_status = 'paid'"
)['total'];

// 处理订单操作
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        if (!Utils::validateCSRFToken($_POST['csrf_token'] ?? '')) {
            throw new Exception('安全验证失败');
        }

        switch ($_POST['action']) {
            case 'update_status':
                $orderId = intval($_POST['order_id'] ?? 0);
                $newStatus = $_POST['new_status'] ?? '';
                $adminRemark = trim($_POST['admin_remark'] ?? '');

                $validStatuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'completed', 'cancelled'];
                if (!in_array($newStatus, $validStatuses)) {
                    throw new Exception('无效的订单状态');
                }

                $updateData = ['order_status' => $newStatus];
                if ($adminRemark) {
                    $updateData['admin_remark'] = $adminRemark;
                }

                $db->update('orders', $updateData, 'id = ?', [$orderId]);
                
                Utils::log("管理员 {$currentAdmin['username']} 更新订单 {$orderId} 状态为: {$newStatus}", 'INFO', 'admin_orders.log');
                Utils::jsonResponse(['success' => true, 'message' => '订单状态已更新']);
                break;

            case 'batch_export':
                $ids = $_POST['ids'] ?? [];
                if (!empty($ids)) {
                    // 这里可以实现批量导出功能
                    Utils::jsonResponse(['success' => true, 'message' => '导出功能开发中']);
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
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="ml-3">
                    <div class="h4 mb-0"><?= number_format($todayOrderCount) ?></div>
                    <div class="text-muted">今日订单</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon" style="background: linear-gradient(135deg, #ffc107, #fd7e14);">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="ml-3">
                    <div class="h4 mb-0"><?= number_format($pendingOrderCount) ?></div>
                    <div class="text-muted">待处理</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon" style="background: linear-gradient(135deg, #28a745, #20c997);">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="ml-3">
                    <div class="h4 mb-0"><?= Utils::formatMoney($todaySales) ?></div>
                    <div class="text-muted">今日销售额</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon" style="background: linear-gradient(135deg, #17a2b8, #6f42c1);">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="ml-3">
                    <div class="h4 mb-0"><?= number_format($pagination['total_records']) ?></div>
                    <div class="text-muted">订单总数</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 搜索和筛选 -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" 
                       placeholder="搜索订单号、客户姓名、邮箱...">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">所有状态</option>
                    <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>待处理</option>
                    <option value="confirmed" <?= $status === 'confirmed' ? 'selected' : '' ?>>已确认</option>
                    <option value="processing" <?= $status === 'processing' ? 'selected' : '' ?>>处理中</option>
                    <option value="shipped" <?= $status === 'shipped' ? 'selected' : '' ?>>已发货</option>
                    <option value="delivered" <?= $status === 'delivered' ? 'selected' : '' ?>>已送达</option>
                    <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>已完成</option>
                    <option value="cancelled" <?= $status === 'cancelled' ? 'selected' : '' ?>>已取消</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="payment_status" class="form-select">
                    <option value="">支付状态</option>
                    <option value="pending" <?= $paymentStatus === 'pending' ? 'selected' : '' ?>>待支付</option>
                    <option value="paid" <?= $paymentStatus === 'paid' ? 'selected' : '' ?>>已支付</option>
                    <option value="failed" <?= $paymentStatus === 'failed' ? 'selected' : '' ?>>支付失败</option>
                    <option value="refunded" <?= $paymentStatus === 'refunded' ? 'selected' : '' ?>>已退款</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="date_range" class="form-select">
                    <option value="">时间范围</option>
                    <option value="today" <?= $dateRange === 'today' ? 'selected' : '' ?>>今天</option>
                    <option value="week" <?= $dateRange === 'week' ? 'selected' : '' ?>>最近7天</option>
                    <option value="month" <?= $dateRange === 'month' ? 'selected' : '' ?>>最近30天</option>
                </select>
            </div>
            <div class="col-md-1">
                <select name="sort" class="form-select">
                    <option value="created_at" <?= $sort === 'created_at' ? 'selected' : '' ?>>时间</option>
                    <option value="final_amount" <?= $sort === 'final_amount' ? 'selected' : '' ?>>金额</option>
                    <option value="customer" <?= $sort === 'customer' ? 'selected' : '' ?>>客户</option>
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
        已选择 <span class="selected-count">0</span> 个订单
        <div class="float-right">
            <button type="button" class="btn btn-sm btn-success" onclick="batchExport()">
                <i class="fas fa-download mr-1"></i>批量导出
            </button>
        </div>
    </div>
</div>

<!-- 订单列表 -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-list mr-2"></i>
            订单列表 (共 <?= number_format($pagination['total_records']) ?> 个)
        </h3>
        <div class="card-tools">
            <button type="button" class="btn btn-success btn-sm" onclick="exportAllOrders()">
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
                        <th>订单号</th>
                        <th>客户信息</th>
                        <th>商品数量</th>
                        <th>订单金额</th>
                        <th>支付状态</th>
                        <th>订单状态</th>
                        <th>下单时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>
                            <div class="form-check">
                                <input class="form-check-input item-checkbox" type="checkbox" value="<?= $order['id'] ?>">
                            </div>
                        </td>
                        <td>
                            <a href="orders_detail.php?id=<?= $order['id'] ?>" class="text-primary font-weight-bold">
                                <?= htmlspecialchars($order['order_no']) ?>
                            </a>
                        </td>
                        <td>
                            <div>
                                <strong><?= htmlspecialchars($order['real_name']) ?></strong>
                                <br><small class="text-muted"><?= htmlspecialchars($order['email']) ?></small>
                                <?php if ($order['phone']): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars($order['phone']) ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-info"><?= number_format($order['item_count']) ?> 件</span>
                        </td>
                        <td>
                            <div>
                                <strong class="text-primary"><?= Utils::formatMoney($order['final_amount']) ?></strong>
                                <?php if ($order['total_amount'] != $order['final_amount']): ?>
                                    <br><small class="text-muted">原价: <?= Utils::formatMoney($order['total_amount']) ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php
                            $paymentStatusMap = [
                                'pending' => ['待支付', 'warning'],
                                'paid' => ['已支付', 'success'],
                                'failed' => ['支付失败', 'danger'],
                                'refunded' => ['已退款', 'info']
                            ];
                            $paymentInfo = $paymentStatusMap[$order['payment_status']] ?? ['未知', 'dark'];
                            ?>
                            <span class="badge badge-<?= $paymentInfo[1] ?>"><?= $paymentInfo[0] ?></span>
                        </td>
                        <td>
                            <?php
                            $orderStatusMap = [
                                'pending' => ['待处理', 'warning'],
                                'confirmed' => ['已确认', 'info'],
                                'processing' => ['处理中', 'primary'],
                                'shipped' => ['已发货', 'success'],
                                'delivered' => ['已送达', 'success'],
                                'completed' => ['已完成', 'secondary'],
                                'cancelled' => ['已取消', 'danger']
                            ];
                            $orderInfo = $orderStatusMap[$order['order_status']] ?? ['未知', 'dark'];
                            ?>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-<?= $orderInfo[1] ?> dropdown-toggle" 
                                        type="button" data-bs-toggle="dropdown">
                                    <?= $orderInfo[0] ?>
                                </button>
                                <ul class="dropdown-menu">
                                    <?php foreach ($orderStatusMap as $status => $info): ?>
                                        <?php if ($status !== $order['order_status']): ?>
                                            <li>
                                                <a class="dropdown-item status-change" href="#" 
                                                   data-order-id="<?= $order['id'] ?>" 
                                                   data-status="<?= $status ?>">
                                                    <?= $info[0] ?>
                                                </a>
                                            </li>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </td>
                        <td>
                            <?= Utils::formatDateTime($order['created_at'], 'm-d H:i') ?>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="orders_detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary" title="详情">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="orders_edit.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-info" title="编辑">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-success" 
                                        onclick="printOrder(<?= $order['id'] ?>)" title="打印">
                                    <i class="fas fa-print"></i>
                                </button>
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
        $baseUrl = "orders.php?search=" . urlencode($search) . "&status={$status}&payment_status={$paymentStatus}&date_range={$dateRange}&sort={$sort}&order={$order}";
        echo Utils::generatePagination($pagination, $baseUrl);
        ?>
    </div>
    <?php endif; ?>
</div>

<!-- 状态更新模态框 -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">更新订单状态</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="statusForm">
                <div class="modal-body">
                    <input type="hidden" id="modal_order_id" name="order_id">
                    <input type="hidden" id="modal_new_status" name="new_status">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    
                    <div class="mb-3">
                        <label for="admin_remark" class="form-label">管理员备注</label>
                        <textarea class="form-control" id="admin_remark" name="admin_remark" rows="3" 
                                  placeholder="请输入状态更新说明（可选）"></textarea>
                    </div>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle mr-2"></i>
                        确定要将订单状态更改为 <strong id="status_text"></strong> 吗？
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                    <button type="submit" class="btn btn-primary">确认更新</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$additionalJS = "
<script>
// 状态更改
$(document).on('click', '.status-change', function(e) {
    e.preventDefault();
    
    const orderId = $(this).data('order-id');
    const newStatus = $(this).data('status');
    const statusText = $(this).text();
    
    $('#modal_order_id').val(orderId);
    $('#modal_new_status').val(newStatus);
    $('#status_text').text(statusText);
    
    $('#statusModal').modal('show');
});

// 状态更新表单提交
$('#statusForm').on('submit', function(e) {
    e.preventDefault();
    
    $.ajax({
        url: 'orders.php',
        method: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                showAlert('success', response.message);
                $('#statusModal').modal('hide');
                location.reload();
            } else {
                showAlert('error', response.message);
            }
        },
        error: function() {
            showAlert('error', '网络错误，请稍后重试');
        }
    });
});

// 批量导出
function batchExport() {
    const selected = $('.item-checkbox:checked');
    if (selected.length === 0) {
        showAlert('warning', '请选择要导出的订单');
        return;
    }

    const ids = selected.map(function() {
        return $(this).val();
    }).get();

    // 创建表单进行导出
    const form = $('<form method=\"POST\" action=\"orders_export.php\">')
        .append($('<input type=\"hidden\" name=\"action\" value=\"batch_export\">'))
        .append($('<input type=\"hidden\" name=\"csrf_token\" value=\"" . $csrfToken . "\">'))
        .append($('<input type=\"hidden\" name=\"ids\" value=\"' + ids.join(',') + '\">'));
    
    $('body').append(form);
    form.submit();
    form.remove();
}

// 导出全部订单
function exportAllOrders() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', '1');
    window.location.href = 'orders_export.php?' + params.toString();
}

// 打印订单
function printOrder(orderId) {
    window.open('orders_print.php?id=' + orderId, '_blank', 'width=800,height=600');
}
</script>
";

require_once 'includes/footer.php';
?>