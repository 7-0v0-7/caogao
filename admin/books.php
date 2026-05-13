<?php
/**
 * 图书列表页面
 * BookMart 后台管理系统
 */

$pageTitle = '图书管理';
$breadcrumbs = [
    ['title' => '图书管理', 'url' => 'books.php'],
    ['title' => '图书列表']
];

require_once 'includes/header.php';

$auth->requirePermission('manage_books');

$db = Database::getInstance();

// 处理搜索和筛选
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$status = $_GET['status'] ?? '';
$sort = $_GET['sort'] ?? 'id';
$order = $_GET['order'] ?? 'DESC';
$page = max(1, intval($_GET['page'] ?? 1));
$pageSize = 15;

// 构建查询条件
$whereConditions = ['1=1'];
$params = [];

if ($search) {
    $whereConditions[] = "(title LIKE ? OR author LIKE ? OR isbn LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($category) {
    $whereConditions[] = "category_id = ?";
    $params[] = $category;
}

if ($status) {
    $whereConditions[] = "status = ?";
    $params[] = $status;
}

$whereClause = implode(' AND ', $whereConditions);

// 排序字段映射
$sortFields = [
    'id' => 'id',
    'title' => 'title',
    'author' => 'author',
    'price' => 'price',
    'stock' => 'stock',
    'sales' => 'sales_count',
    'created' => 'created_at'
];

$sortField = $sortFields[$sort] ?? 'id';
$orderDirection = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

// 查询图书数据
$sql = "SELECT b.*, c.name as category_name 
        FROM books b 
        LEFT JOIN categories c ON b.category_id = c.id 
        WHERE {$whereClause} 
        ORDER BY {$sortField} {$orderDirection}";

$result = $db->paginate($sql, $params, $page, $pageSize);
$books = $result['data'];
$pagination = $result['pagination'];

// 获取分类列表
$categories = $db->fetchAll("SELECT id, name FROM categories WHERE status = 'active' ORDER BY sort_order");

// 处理批量操作
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        if (!Utils::validateCSRFToken($_POST['csrf_token'] ?? '')) {
            throw new Exception('安全验证失败');
        }

        switch ($_POST['action']) {
            case 'batch_delete':
                $ids = $_POST['ids'] ?? [];
                if (!empty($ids)) {
                    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                    $db->query("UPDATE books SET status = 'inactive' WHERE id IN ({$placeholders})", $ids);
                    Utils::jsonResponse(['success' => true, 'message' => '已删除 ' . count($ids) . ' 本图书']);
                }
                break;

            case 'batch_active':
                $ids = $_POST['ids'] ?? [];
                if (!empty($ids)) {
                    $placeholders = str_repeat('?,', count($ids) - 1) . '?';
                    $db->query("UPDATE books SET status = 'active' WHERE id IN ({$placeholders})", $ids);
                    Utils::jsonResponse(['success' => true, 'message' => '已激活 ' . count($ids) . ' 本图书']);
                }
                break;

            case 'toggle_status':
                $bookId = $_POST['book_id'] ?? 0;
                $currentStatus = $_POST['current_status'] ?? '';
                $newStatus = $currentStatus === 'active' ? 'inactive' : 'active';
                
                $db->update('books', ['status' => $newStatus], 'id = ?', [$bookId]);
                Utils::jsonResponse(['success' => true, 'message' => '状态已更新']);
                break;
        }
    } catch (Exception $e) {
        Utils::jsonResponse(['success' => false, 'message' => $e->getMessage()]);
    }
}

$csrfToken = Utils::generateCSRFToken();
?>

<meta name="csrf-token" content="<?= $csrfToken ?>">

<div class="row mb-3">
    <div class="col-md-6">
        <a href="books_add.php" class="btn btn-primary">
            <i class="fas fa-plus mr-2"></i>添加图书
        </a>
        <a href="categories.php" class="btn btn-outline-secondary ml-2">
            <i class="fas fa-tags mr-2"></i>分类管理
        </a>
    </div>
    <div class="col-md-6 text-right">
        <button type="button" class="btn btn-info" data-toggle="modal" data-target="#importModal">
            <i class="fas fa-upload mr-2"></i>批量导入
        </button>
        <button type="button" class="btn btn-success" onclick="exportBooks()">
            <i class="fas fa-download mr-2"></i>导出数据
        </button>
    </div>
</div>

<!-- 搜索和筛选 -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <input type="text" class="form-control" name="search" value="<?= htmlspecialchars($search) ?>" 
                       placeholder="搜索标题、作者、ISBN...">
            </div>
            <div class="col-md-2">
                <select name="category" class="form-select">
                    <option value="">所有分类</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">所有状态</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>上架</option>
                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>下架</option>
                    <option value="out_of_stock" <?= $status === 'out_of_stock' ? 'selected' : '' ?>>缺货</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="sort" class="form-select">
                    <option value="id" <?= $sort === 'id' ? 'selected' : '' ?>>创建时间</option>
                    <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>标题</option>
                    <option value="price" <?= $sort === 'price' ? 'selected' : '' ?>>价格</option>
                    <option value="stock" <?= $sort === 'stock' ? 'selected' : '' ?>>库存</option>
                    <option value="sales" <?= $sort === 'sales' ? 'selected' : '' ?>>销量</option>
                </select>
            </div>
            <div class="col-md-1">
                <select name="order" class="form-select">
                    <option value="DESC" <?= $order === 'DESC' ? 'selected' : '' ?>>降序</option>
                    <option value="ASC" <?= $order === 'ASC' ? 'selected' : '' ?>>升序</option>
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
        已选择 <span class="selected-count">0</span> 本图书
        <div class="float-right">
            <button type="button" class="btn btn-sm btn-success btn-batch-active" data-url="books.php">
                <i class="fas fa-check mr-1"></i>批量上架
            </button>
            <button type="button" class="btn btn-sm btn-danger btn-batch-delete" data-url="books.php">
                <i class="fas fa-trash mr-1"></i>批量删除
            </button>
        </div>
    </div>
</div>

<!-- 图书列表 -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-book mr-2"></i>
            图书列表 (共 <?= number_format($pagination['total_records']) ?> 本)
        </h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped" id="booksTable">
                <thead>
                    <tr>
                        <th style="width: 40px;">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="selectAll">
                                <label class="form-check-label" for="selectAll"></label>
                            </div>
                        </th>
                        <th style="width: 80px;">封面</th>
                        <th>图书信息</th>
                        <th style="width: 100px;">分类</th>
                        <th style="width: 100px;">价格</th>
                        <th style="width: 80px;">库存</th>
                        <th style="width: 80px;">销量</th>
                        <th style="width: 100px;">状态</th>
                        <th style="width: 150px;">操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($books as $book): ?>
                    <tr>
                        <td>
                            <div class="form-check">
                                <input class="form-check-input item-checkbox" type="checkbox" value="<?= $book['id'] ?>">
                            </div>
                        </td>
                        <td>
                            <img src="<?= htmlspecialchars($book['cover_image']) ?>" 
                                 alt="<?= htmlspecialchars($book['title']) ?>"
                                 class="img-thumbnail" style="width: 60px; height: 80px; object-fit: cover;">
                        </td>
                        <td>
                            <div>
                                <strong><?= htmlspecialchars($book['title']) ?></strong>
                                <?php if ($book['isbn']): ?>
                                    <br><small class="text-muted">ISBN: <?= htmlspecialchars($book['isbn']) ?></small>
                                <?php endif; ?>
                                <br><small class="text-muted">作者: <?= htmlspecialchars($book['author']) ?></small>
                                <?php if ($book['publisher']): ?>
                                    <br><small class="text-muted">出版社: <?= htmlspecialchars($book['publisher']) ?></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-secondary"><?= htmlspecialchars($book['category_name']) ?></span>
                        </td>
                        <td>
                            <div>
                                <strong class="text-primary"><?= Utils::formatMoney($book['price']) ?></strong>
                                <?php if ($book['original_price'] && $book['original_price'] > $book['price']): ?>
                                    <br><small class="text-muted"><del><?= Utils::formatMoney($book['original_price']) ?></del></small>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <span class="<?= $book['stock'] < 10 ? 'text-danger' : 'text-success' ?>">
                                <?= number_format($book['stock']) ?>
                            </span>
                        </td>
                        <td><?= number_format($book['sales_count']) ?></td>
                        <td>
                            <div class="form-check form-switch">
                                <input class="form-check-input status-toggle" type="checkbox" 
                                       <?= $book['status'] === 'active' ? 'checked' : '' ?>
                                       data-url="books.php" 
                                       data-book-id="<?= $book['id'] ?>"
                                       data-status="<?= $book['status'] ?>">
                            </div>
                            <?php
                            $statusMap = [
                                'active' => ['上架', 'success'],
                                'inactive' => ['下架', 'secondary'],
                                'out_of_stock' => ['缺货', 'warning']
                            ];
                            $statusInfo = $statusMap[$book['status']] ?? ['未知', 'dark'];
                            ?>
                            <small class="text-<?= $statusInfo[1] ?>"><?= $statusInfo[0] ?></small>
                        </td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="books_edit.php?id=<?= $book['id'] ?>" class="btn btn-sm btn-outline-primary" title="编辑">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="books_detail.php?id=<?= $book['id'] ?>" class="btn btn-sm btn-outline-info" title="详情">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-danger btn-delete" 
                                        data-url="books_delete.php?id=<?= $book['id'] ?>" title="删除">
                                    <i class="fas fa-trash"></i>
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
        $baseUrl = "books.php?search=" . urlencode($search) . "&category={$category}&status={$status}&sort={$sort}&order={$order}";
        echo Utils::generatePagination($pagination, $baseUrl);
        ?>
    </div>
    <?php endif; ?>
</div>

<!-- 批量导入模态框 -->
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">批量导入图书</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="books_import.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    
                    <div class="mb-3">
                        <label for="import_file" class="form-label">选择Excel文件</label>
                        <input type="file" class="form-control" id="import_file" name="import_file" 
                               accept=".xlsx,.xls,.csv" required>
                        <small class="form-text text-muted">
                            支持 Excel (.xlsx, .xls) 和 CSV 格式文件
                        </small>
                    </div>
                    
                    <div class="alert alert-info">
                        <h6>导入说明：</h6>
                        <ul class="mb-0">
                            <li>Excel文件第一行应为列标题</li>
                            <li>必需字段：标题、作者、价格、分类ID</li>
                            <li>可选字段：ISBN、出版社、描述、库存等</li>
                            <li><a href="books_template.php">下载模板文件</a></li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                    <button type="submit" class="btn btn-primary">开始导入</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$additionalJS = "
<script>
// 导出图书数据
function exportBooks() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', '1');
    window.location.href = 'books_export.php?' + params.toString();
}

// 状态切换
$(document).on('change', '.status-toggle', function() {
    const checkbox = $(this);
    const bookId = checkbox.data('book-id');
    const currentStatus = checkbox.data('status');
    
    $.ajax({
        url: 'books.php',
        method: 'POST',
        data: {
            action: 'toggle_status',
            book_id: bookId,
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

// 批量激活
$(document).on('click', '.btn-batch-active', function() {
    const selected = $('.item-checkbox:checked');
    if (selected.length === 0) {
        showAlert('warning', '请选择要激活的图书');
        return;
    }

    if (confirm('确定要激活选中的 ' + selected.length + ' 本图书吗？')) {
        const ids = selected.map(function() {
            return $(this).val();
        }).get();

        $.ajax({
            url: 'books.php',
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
</script>
";

require_once 'includes/footer.php';
?>