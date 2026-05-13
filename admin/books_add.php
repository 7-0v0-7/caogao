<?php
/**
 * 添加图书页面
 * BookMart 后台管理系统
 */

$pageTitle = '添加图书';
$breadcrumbs = [
    ['title' => '图书管理', 'url' => 'books.php'],
    ['title' => '添加图书']
];

require_once 'includes/header.php';

$auth->requirePermission('manage_books');

$db = Database::getInstance();

// 获取分类列表
$categories = $db->fetchAll("SELECT id, name FROM categories WHERE status = 'active' ORDER BY sort_order");

$errors = [];
$formData = [];

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // 验证CSRF令牌
        if (!Utils::validateCSRFToken($_POST['csrf_token'] ?? '')) {
            throw new Exception('安全验证失败，请重新提交');
        }

        // 获取表单数据
        $formData = [
            'title' => trim($_POST['title'] ?? ''),
            'isbn' => trim($_POST['isbn'] ?? ''),
            'author' => trim($_POST['author'] ?? ''),
            'publisher' => trim($_POST['publisher'] ?? ''),
            'category_id' => intval($_POST['category_id'] ?? 0),
            'description' => trim($_POST['description'] ?? ''),
            'price' => floatval($_POST['price'] ?? 0),
            'original_price' => floatval($_POST['original_price'] ?? 0),
            'stock' => intval($_POST['stock'] ?? 0),
            'publication_date' => $_POST['publication_date'] ?? null,
            'page_count' => intval($_POST['page_count'] ?? 0),
            'language' => $_POST['language'] ?? 'zh-CN',
            'weight' => floatval($_POST['weight'] ?? 0),
            'status' => $_POST['status'] ?? 'active',
            'is_featured' => isset($_POST['is_featured']),
            'is_hot' => isset($_POST['is_hot']),
            'is_new' => isset($_POST['is_new']),
            'seo_title' => trim($_POST['seo_title'] ?? ''),
            'seo_description' => trim($_POST['seo_description'] ?? ''),
            'seo_keywords' => trim($_POST['seo_keywords'] ?? '')
        ];

        // 数据验证
        if (empty($formData['title'])) {
            $errors['title'] = '图书标题不能为空';
        }

        if (empty($formData['author'])) {
            $errors['author'] = '作者不能为空';
        }

        if ($formData['category_id'] <= 0) {
            $errors['category_id'] = '请选择图书分类';
        }

        if ($formData['price'] <= 0) {
            $errors['price'] = '图书价格必须大于0';
        }

        if ($formData['stock'] < 0) {
            $errors['stock'] = '库存数量不能为负数';
        }

        // 验证ISBN是否已存在
        if (!empty($formData['isbn'])) {
            $existingBook = $db->fetchOne(
                "SELECT id FROM books WHERE isbn = ?",
                [$formData['isbn']]
            );
            if ($existingBook) {
                $errors['isbn'] = 'ISBN号已存在';
            }
        }

        // 处理封面图片上传
        $coverImage = '';
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            try {
                $coverImage = Utils::uploadFile($_FILES['cover_image'], 'uploads/books/');
            } catch (Exception $e) {
                $errors['cover_image'] = $e->getMessage();
            }
        }

        if (empty($errors)) {
            // 准备插入数据
            $insertData = $formData;
            $insertData['cover_image'] = $coverImage;
            
            // 如果没有设置原价，则使用售价
            if ($insertData['original_price'] <= 0) {
                $insertData['original_price'] = $insertData['price'];
            }

            // 如果出版日期为空，设置为null
            if (empty($insertData['publication_date'])) {
                $insertData['publication_date'] = null;
            }

            // 插入数据库
            $bookId = $db->insert('books', $insertData);

            Utils::log("管理员 {$currentAdmin['username']} 添加图书: {$formData['title']} (ID: {$bookId})", 'INFO', 'admin_books.log');
            Utils::redirect('books.php', '图书添加成功！', 'success');
        }

    } catch (Exception $e) {
        $errors['general'] = $e->getMessage();
    }
}

$csrfToken = Utils::generateCSRFToken();
?>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-plus mr-2"></i>
                    添加新图书
                </h3>
            </div>
            <form action="" method="POST" enctype="multipart/form-data" novalidate>
                <div class="card-body">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

                    <?php if (isset($errors['general'])): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            <?= htmlspecialchars($errors['general']) ?>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <!-- 基本信息 -->
                        <div class="col-md-12">
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-info-circle mr-2"></i>基本信息
                            </h5>
                        </div>

                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="title" class="form-label">图书标题 <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" 
                                       id="title" name="title" value="<?= htmlspecialchars($formData['title'] ?? '') ?>" required>
                                <?php if (isset($errors['title'])): ?>
                                    <div class="invalid-feedback"><?= $errors['title'] ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="isbn" class="form-label">ISBN</label>
                                <input type="text" class="form-control <?= isset($errors['isbn']) ? 'is-invalid' : '' ?>" 
                                       id="isbn" name="isbn" value="<?= htmlspecialchars($formData['isbn'] ?? '') ?>">
                                <?php if (isset($errors['isbn'])): ?>
                                    <div class="invalid-feedback"><?= $errors['isbn'] ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="author" class="form-label">作者 <span class="text-danger">*</span></label>
                                <input type="text" class="form-control <?= isset($errors['author']) ? 'is-invalid' : '' ?>" 
                                       id="author" name="author" value="<?= htmlspecialchars($formData['author'] ?? '') ?>" required>
                                <?php if (isset($errors['author'])): ?>
                                    <div class="invalid-feedback"><?= $errors['author'] ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="publisher" class="form-label">出版社</label>
                                <input type="text" class="form-control" id="publisher" name="publisher" 
                                       value="<?= htmlspecialchars($formData['publisher'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="category_id" class="form-label">分类 <span class="text-danger">*</span></label>
                                <select class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" 
                                        id="category_id" name="category_id" required>
                                    <option value="">请选择分类</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= $category['id'] ?>" 
                                                <?= ($formData['category_id'] ?? 0) == $category['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($category['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['category_id'])): ?>
                                    <div class="invalid-feedback"><?= $errors['category_id'] ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="language" class="form-label">语言</label>
                                <select class="form-select" id="language" name="language">
                                    <option value="zh-CN" <?= ($formData['language'] ?? 'zh-CN') === 'zh-CN' ? 'selected' : '' ?>>中文</option>
                                    <option value="en" <?= ($formData['language'] ?? '') === 'en' ? 'selected' : '' ?>>英文</option>
                                    <option value="other" <?= ($formData['language'] ?? '') === 'other' ? 'selected' : '' ?>>其他</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="description" class="form-label">图书描述</label>
                                <textarea class="form-control" id="description" name="description" rows="4"><?= htmlspecialchars($formData['description'] ?? '') ?></textarea>
                            </div>
                        </div>

                        <!-- 价格和库存 -->
                        <div class="col-md-12 mt-4">
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-dollar-sign mr-2"></i>价格与库存
                            </h5>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="price" class="form-label">售价 <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">¥</span>
                                    <input type="number" class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>" 
                                           id="price" name="price" step="0.01" min="0" 
                                           value="<?= $formData['price'] ?? '' ?>" required>
                                </div>
                                <?php if (isset($errors['price'])): ?>
                                    <div class="invalid-feedback"><?= $errors['price'] ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="original_price" class="form-label">原价</label>
                                <div class="input-group">
                                    <span class="input-group-text">¥</span>
                                    <input type="number" class="form-control" id="original_price" name="original_price" 
                                           step="0.01" min="0" value="<?= $formData['original_price'] ?? '' ?>">
                                </div>
                                <small class="form-text text-muted">不填写则与售价相同</small>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="stock" class="form-label">库存数量 <span class="text-danger">*</span></label>
                                <input type="number" class="form-control <?= isset($errors['stock']) ? 'is-invalid' : '' ?>" 
                                       id="stock" name="stock" min="0" value="<?= $formData['stock'] ?? 0 ?>" required>
                                <?php if (isset($errors['stock'])): ?>
                                    <div class="invalid-feedback"><?= $errors['stock'] ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="status" class="form-label">状态</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="active" <?= ($formData['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>上架</option>
                                    <option value="inactive" <?= ($formData['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>下架</option>
                                    <option value="out_of_stock" <?= ($formData['status'] ?? '') === 'out_of_stock' ? 'selected' : '' ?>>缺货</option>
                                </select>
                            </div>
                        </div>

                        <!-- 出版信息 -->
                        <div class="col-md-12 mt-4">
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-calendar mr-2"></i>出版信息
                            </h5>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="publication_date" class="form-label">出版日期</label>
                                <input type="date" class="form-control" id="publication_date" name="publication_date" 
                                       value="<?= $formData['publication_date'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="page_count" class="form-label">页数</label>
                                <input type="number" class="form-control" id="page_count" name="page_count" 
                                       min="0" value="<?= $formData['page_count'] ?? '' ?>">
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="weight" class="form-label">重量 (kg)</label>
                                <input type="number" class="form-control" id="weight" name="weight" 
                                       step="0.01" min="0" value="<?= $formData['weight'] ?? '' ?>">
                            </div>
                        </div>

                        <!-- 特殊标识 -->
                        <div class="col-md-12 mt-4">
                            <h5 class="text-primary mb-3">
                                <i class="fas fa-star mr-2"></i>特殊标识
                            </h5>
                        </div>

                        <div class="col-md-12">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" 
                                       <?= ($formData['is_featured'] ?? false) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_featured">推荐图书</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" id="is_hot" name="is_hot" 
                                       <?= ($formData['is_hot'] ?? false) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_hot">热销图书</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" id="is_new" name="is_new" 
                                       <?= ($formData['is_new'] ?? false) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="is_new">新品图书</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save mr-2"></i>保存图书
                    </button>
                    <a href="books.php" class="btn btn-secondary ml-2">
                        <i class="fas fa-times mr-2"></i>取消
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- 右侧面板 -->
    <div class="col-lg-4">
        <!-- 封面图片 -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-image mr-2"></i>封面图片
                </h3>
            </div>
            <div class="card-body text-center">
                <div class="form-group">
                    <label for="cover_image" class="form-label">选择封面图片</label>
                    <input type="file" class="form-control <?= isset($errors['cover_image']) ? 'is-invalid' : '' ?>" 
                           id="cover_image" name="cover_image" accept="image/*">
                    <?php if (isset($errors['cover_image'])): ?>
                        <div class="invalid-feedback"><?= $errors['cover_image'] ?></div>
                    <?php endif; ?>
                    <small class="form-text text-muted">
                        支持 JPG、PNG、GIF 格式，建议尺寸 300x400px
                    </small>
                </div>
                <div class="mt-3">
                    <img id="imagePreview" src="#" alt="图片预览" 
                         style="max-width: 200px; max-height: 250px; display: none;" class="img-thumbnail">
                </div>
            </div>
        </div>

        <!-- SEO设置 -->
        <div class="card mt-3">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-search mr-2"></i>SEO设置
                </h3>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label for="seo_title" class="form-label">SEO标题</label>
                    <input type="text" class="form-control" id="seo_title" name="seo_title" 
                           value="<?= htmlspecialchars($formData['seo_title'] ?? '') ?>">
                    <small class="form-text text-muted">不填写则使用图书标题</small>
                </div>
                <div class="form-group">
                    <label for="seo_description" class="form-label">SEO描述</label>
                    <textarea class="form-control" id="seo_description" name="seo_description" rows="3"><?= htmlspecialchars($formData['seo_description'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="seo_keywords" class="form-label">SEO关键词</label>
                    <input type="text" class="form-control" id="seo_keywords" name="seo_keywords" 
                           value="<?= htmlspecialchars($formData['seo_keywords'] ?? '') ?>" 
                           placeholder="用逗号分隔多个关键词">
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$additionalJS = "
<script>
// 图片预览
document.getElementById('cover_image').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('imagePreview');
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

// 表单验证
document.querySelector('form').addEventListener('submit', function(e) {
    let isValid = true;
    
    // 清除之前的错误样式
    document.querySelectorAll('.is-invalid').forEach(el => {
        el.classList.remove('is-invalid');
    });
    
    // 验证必填字段
    const requiredFields = ['title', 'author', 'category_id', 'price', 'stock'];
    requiredFields.forEach(fieldName => {
        const field = document.querySelector(`[name=\"${fieldName}\"]`);
        if (!field.value.trim()) {
            field.classList.add('is-invalid');
            isValid = false;
        }
    });
    
    // 验证价格
    const price = parseFloat(document.querySelector('[name=\"price\"]').value);
    if (price <= 0) {
        document.querySelector('[name=\"price\"]').classList.add('is-invalid');
        isValid = false;
    }
    
    // 验证库存
    const stock = parseInt(document.querySelector('[name=\"stock\"]').value);
    if (stock < 0) {
        document.querySelector('[name=\"stock\"]').classList.add('is-invalid');
        isValid = false;
    }
    
    if (!isValid) {
        e.preventDefault();
        showAlert('error', '请检查表单中的错误项');
    }
});
</script>
";

require_once 'includes/footer.php';
?>