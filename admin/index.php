<?php
/**
 * 后台管理系统首页 - 仪表板
 * BookMart 后台管理系统
 */

$pageTitle = '仪表板';
$breadcrumbs = [
    ['title' => '仪表板']
];

require_once 'includes/header.php';

// 获取统计数据
$db = Database::getInstance();

// 今日统计
$todayStart = date('Y-m-d 00:00:00');
$todayEnd = date('Y-m-d 23:59:59');

$stats = [
    'total_books' => $db->count('books', 'status = ?', ['active']),
    'total_orders' => $db->count('orders'),
    'total_users' => $db->count('users', 'status = ?', ['active']),
    'today_orders' => $db->count('orders', 'created_at BETWEEN ? AND ?', [$todayStart, $todayEnd])
];

// 今日销售额
$todaySales = $db->fetchOne(
    "SELECT COALESCE(SUM(final_amount), 0) as total FROM orders WHERE created_at BETWEEN ? AND ? AND payment_status = 'paid'",
    [$todayStart, $todayEnd]
);
$stats['today_sales'] = $todaySales['total'] ?? 0;

// 本月销售额
$monthStart = date('Y-m-01 00:00:00');
$monthSales = $db->fetchOne(
    "SELECT COALESCE(SUM(final_amount), 0) as total FROM orders WHERE created_at >= ? AND payment_status = 'paid'",
    [$monthStart]
);
$stats['month_sales'] = $monthSales['total'] ?? 0;

// 最近订单
$recentOrders = $db->fetchAll(
    "SELECT o.id, o.order_no, u.real_name, o.final_amount, o.order_status, o.created_at 
     FROM orders o 
     JOIN users u ON o.user_id = u.id 
     ORDER BY o.created_at DESC 
     LIMIT 10"
);

// 热销图书
$hotBooks = $db->fetchAll(
    "SELECT id, title, author, sales_count, price, cover_image 
     FROM books 
     WHERE status = 'active' 
     ORDER BY sales_count DESC 
     LIMIT 8"
);

// 最近7天销售趋势
$salesTrend = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $dayStart = $date . ' 00:00:00';
    $dayEnd = $date . ' 23:59:59';
    
    $daySales = $db->fetchOne(
        "SELECT COALESCE(SUM(final_amount), 0) as total, COUNT(*) as orders 
         FROM orders 
         WHERE created_at BETWEEN ? AND ? AND payment_status = 'paid'",
        [$dayStart, $dayEnd]
    );
    
    $salesTrend[] = [
        'date' => $date,
        'sales' => $daySales['total'] ?? 0,
        'orders' => $daySales['orders'] ?? 0
    ];
}

// 订单状态统计
$orderStatusStats = $db->fetchAll(
    "SELECT order_status, COUNT(*) as count 
     FROM orders 
     GROUP BY order_status"
);
?>

<div class="row">
    <!-- 统计卡片 -->
    <div class="col-lg-3 col-6">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                    <i class="fas fa-book"></i>
                </div>
                <div class="ml-3">
                    <div class="h4 mb-0"><?= number_format($stats['total_books']) ?></div>
                    <div class="text-muted">图书总数</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-6">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon" style="background: linear-gradient(135deg, #28a745, #20c997);">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="ml-3">
                    <div class="h4 mb-0"><?= number_format($stats['total_orders']) ?></div>
                    <div class="text-muted">订单总数</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-6">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon" style="background: linear-gradient(135deg, #17a2b8, #6f42c1);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="ml-3">
                    <div class="h4 mb-0"><?= number_format($stats['total_users']) ?></div>
                    <div class="text-muted">用户总数</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-3 col-6">
        <div class="stats-card">
            <div class="d-flex align-items-center">
                <div class="stats-icon" style="background: linear-gradient(135deg, #fd7e14, #e83e8c);">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="ml-3">
                    <div class="h4 mb-0"><?= Utils::formatMoney($stats['today_sales']) ?></div>
                    <div class="text-muted">今日销售额</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <!-- 销售趋势图表 -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-chart-area mr-2"></i>
                    最近7天销售趋势
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-card-widget="collapse">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            <div class="card-body">
                <canvas id="salesChart" height="100"></canvas>
            </div>
        </div>
    </div>

    <!-- 订单状态分布 -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-pie-chart mr-2"></i>
                    订单状态分布
                </h3>
            </div>
            <div class="card-body">
                <canvas id="orderStatusChart" height="150"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <!-- 最近订单 -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-shopping-cart mr-2"></i>
                    最近订单
                </h3>
                <div class="card-tools">
                    <a href="orders.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-eye mr-1"></i>查看全部
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>订单号</th>
                                <th>客户</th>
                                <th>金额</th>
                                <th>状态</th>
                                <th>时间</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td>
                                    <a href="orders_detail.php?id=<?= $order['id'] ?>" class="text-primary">
                                        <?= htmlspecialchars($order['order_no']) ?>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($order['real_name']) ?></td>
                                <td><?= Utils::formatMoney($order['final_amount']) ?></td>
                                <td>
                                    <?php
                                    $statusMap = [
                                        'pending' => ['警告', 'warning'],
                                        'confirmed' => ['已确认', 'info'],
                                        'processing' => ['处理中', 'primary'],
                                        'shipped' => ['已发货', 'success'],
                                        'delivered' => ['已送达', 'success'],
                                        'completed' => ['已完成', 'secondary'],
                                        'cancelled' => ['已取消', 'danger']
                                    ];
                                    $status = $statusMap[$order['order_status']] ?? ['未知', 'dark'];
                                    ?>
                                    <span class="badge badge-<?= $status[1] ?>"><?= $status[0] ?></span>
                                </td>
                                <td><?= Utils::formatDateTime($order['created_at'], 'm-d H:i') ?></td>
                                <td>
                                    <a href="orders_detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- 快捷操作 -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-bolt mr-2"></i>
                    快捷操作
                </h3>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="books_add.php" class="btn btn-primary">
                        <i class="fas fa-plus mr-2"></i>添加图书
                    </a>
                    <a href="orders_pending.php" class="btn btn-warning">
                        <i class="fas fa-clock mr-2"></i>待处理订单 
                        <span class="badge badge-light"><?= $stats['today_orders'] ?></span>
                    </a>
                    <a href="users.php" class="btn btn-info">
                        <i class="fas fa-users mr-2"></i>用户管理
                    </a>
                    <a href="reports_sales.php" class="btn btn-success">
                        <i class="fas fa-chart-bar mr-2"></i>销售报表
                    </a>
                </div>
            </div>
        </div>

        <!-- 系统信息 -->
        <div class="card mt-3">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-info-circle mr-2"></i>
                    系统信息
                </h3>
            </div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr>
                        <td>PHP版本</td>
                        <td><?= phpversion() ?></td>
                    </tr>
                    <tr>
                        <td>系统版本</td>
                        <td><?= APP_VERSION ?></td>
                    </tr>
                    <tr>
                        <td>服务器时间</td>
                        <td><?= date('Y-m-d H:i:s') ?></td>
                    </tr>
                    <tr>
                        <td>本月销售额</td>
                        <td><?= Utils::formatMoney($stats['month_sales']) ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- 热销图书 -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-fire mr-2"></i>
                    热销图书
                </h3>
                <div class="card-tools">
                    <a href="books.php?sort=sales" class="btn btn-primary btn-sm">
                        <i class="fas fa-eye mr-1"></i>查看更多
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <?php foreach ($hotBooks as $book): ?>
                    <div class="col-lg-3 col-md-4 col-6">
                        <div class="card h-100">
                            <img src="<?= htmlspecialchars($book['cover_image']) ?>" 
                                 class="card-img-top" alt="<?= htmlspecialchars($book['title']) ?>"
                                 style="height: 200px; object-fit: cover;">
                            <div class="card-body p-3">
                                <h6 class="card-title"><?= Utils::truncate($book['title'], 30) ?></h6>
                                <p class="card-text text-muted small"><?= htmlspecialchars($book['author']) ?></p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="text-primary font-weight-bold"><?= Utils::formatMoney($book['price']) ?></span>
                                    <small class="text-muted">销量: <?= number_format($book['sales_count']) ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// 准备图表数据
$chartData = [
    'sales' => array_column($salesTrend, 'sales'),
    'orders' => array_column($salesTrend, 'orders'),
    'labels' => array_map(function($item) {
        return date('m/d', strtotime($item['date']));
    }, $salesTrend)
];

$orderStatusData = [];
$orderStatusLabels = [];
foreach ($orderStatusStats as $stat) {
    $orderStatusLabels[] = $statusMap[$stat['order_status']][0] ?? $stat['order_status'];
    $orderStatusData[] = $stat['count'];
}

$additionalJS = "
<script src='https://cdn.jsdelivr.net/npm/chart.js'></script>
<script>
// 销售趋势图表
const salesCtx = document.getElementById('salesChart').getContext('2d');
new Chart(salesCtx, {
    type: 'line',
    data: {
        labels: " . json_encode($chartData['labels']) . ",
        datasets: [{
            label: '销售额',
            data: " . json_encode($chartData['sales']) . ",
            borderColor: '#667eea',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            tension: 0.4,
            fill: true
        }, {
            label: '订单数',
            data: " . json_encode($chartData['orders']) . ",
            borderColor: '#28a745',
            backgroundColor: 'rgba(40, 167, 69, 0.1)',
            tension: 0.4,
            fill: true,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                position: 'left'
            },
            y1: {
                type: 'linear',
                display: true,
                position: 'right',
                beginAtZero: true,
                grid: {
                    drawOnChartArea: false,
                }
            }
        },
        plugins: {
            legend: {
                position: 'top'
            }
        }
    }
});

// 订单状态分布图表
const orderStatusCtx = document.getElementById('orderStatusChart').getContext('2d');
new Chart(orderStatusCtx, {
    type: 'doughnut',
    data: {
        labels: " . json_encode($orderStatusLabels) . ",
        datasets: [{
            data: " . json_encode($orderStatusData) . ",
            backgroundColor: [
                '#667eea',
                '#28a745',
                '#17a2b8',
                '#ffc107',
                '#dc3545',
                '#6f42c1',
                '#fd7e14'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>
";

require_once 'includes/footer.php';
?>