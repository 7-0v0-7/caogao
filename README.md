# BookMart 后台管理系统安装指南

## 项目介绍

BookMart 是一个现代化的书籍电商网站后台管理系统，使用 PHP + MySQL 开发，具有以下特性：

- 🎨 **现代化界面设计** - 基于 Bootstrap 5 和 AdminLTE 3 的现代化 UI
- 📚 **完整的图书管理** - 图书增删改查、分类管理、库存管理
- 🛒 **订单管理系统** - 订单状态跟踪、支付管理、发货管理
- 👥 **用户管理系统** - 用户信息管理、权限控制、行为统计
- 📊 **数据统计分析** - 销售报表、用户行为分析、实时数据监控
- 🔐 **安全认证系统** - 管理员登录、权限控制、CSRF 防护
- 📱 **响应式设计** - 支持桌面端和移动端访问

## 系统要求

- **PHP 版本**: 7.4 或更高版本
- **MySQL 版本**: 5.7 或更高版本
- **Web 服务器**: Apache/Nginx
- **PHP 扩展**: PDO, PDO_MySQL, GD, mbstring, fileinfo

## 快速安装

### 1. 下载项目文件

将所有项目文件上传到您的 Web 服务器目录中。

### 2. 配置数据库

1. 创建 MySQL 数据库：
```sql
CREATE DATABASE bookmart CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. 导入数据库结构：
```bash
mysql -u root -p bookmart < admin/database/bookmart.sql
```

### 3. 配置数据库连接

编辑 `admin/config/config.php` 文件，修改数据库连接信息：

```php
// 数据库连接配置
define('DB_HOST', 'localhost');    // 数据库主机
define('DB_NAME', 'bookmart');     // 数据库名称
define('DB_USER', 'root');         // 数据库用户名
define('DB_PASS', '');             // 数据库密码
```

### 4. 设置文件权限

确保以下目录具有写入权限：
```bash
chmod 755 admin/uploads/
chmod 755 admin/logs/
```

### 5. 配置 Web 服务器

#### Apache 配置
确保启用了 `mod_rewrite` 模块，并在网站根目录创建 `.htaccess` 文件：

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

#### Nginx 配置
在 Nginx 配置文件中添加：

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ~ \.php$ {
    fastcgi_pass 127.0.0.1:9000;
    fastcgi_index index.php;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    include fastcgi_params;
}
```

## 使用说明

### 1. 访问后台管理系统

在浏览器中访问：`http://你的域名/admin/`

### 2. 管理员登录

默认管理员账户：
- **用户名**: admin
- **密码**: admin123

### 3. 主要功能模块

#### 仪表板
- 实时数据统计
- 销售趋势图表
- 待处理任务提醒
- 快捷操作入口

#### 图书管理
- **图书列表**: 查看、搜索、筛选图书
- **添加图书**: 添加新图书信息
- **编辑图书**: 修改图书详细信息
- **分类管理**: 管理图书分类
- **库存管理**: 监控和管理库存

#### 订单管理
- **订单列表**: 查看所有订单
- **订单详情**: 查看订单详细信息
- **状态管理**: 更新订单状态
- **发货管理**: 处理订单发货
- **退款管理**: 处理退款申请

#### 用户管理
- **用户列表**: 查看所有用户
- **用户详情**: 查看用户详细信息
- **权限管理**: 控制用户权限
- **行为分析**: 分析用户行为数据

## 目录结构

```
BookMart/
├── admin/                      # 后台管理系统
│   ├── config/                 # 配置文件
│   │   ├── config.php          # 主配置文件
│   │   ├── database.php        # 数据库连接类
│   │   └── utils.php           # 工具类
│   ├── includes/               # 公共文件
│   │   ├── header.php          # 页面头部
│   │   ├── footer.php          # 页面底部
│   │   └── auth.php            # 认证类
│   ├── database/               # 数据库文件
│   │   └── bookmart.sql        # 数据库初始化脚本
│   ├── uploads/                # 上传文件目录
│   ├── logs/                   # 日志目录
│   ├── login.php               # 登录页面
│   ├── index.php               # 仪表板
│   ├── books.php               # 图书管理
│   ├── books_add.php           # 添加图书
│   ├── orders.php              # 订单管理
│   ├── users.php               # 用户管理
│   └── logout.php              # 退出登录
├── index.html                  # 前台首页
├── products.html               # 产品页面
├── cart.html                   # 购物车页面
└── README.md                   # 安装说明
```

## 数据库表结构

### 主要数据表

- **admins**: 管理员表
- **users**: 用户表
- **categories**: 图书分类表
- **books**: 图书表
- **orders**: 订单表
- **order_items**: 订单商品表
- **cart_items**: 购物车表

### 数据关系

```
users (用户) 1:N orders (订单)
orders (订单) 1:N order_items (订单商品)
books (图书) 1:N order_items (订单商品)
categories (分类) 1:N books (图书)
users (用户) 1:N cart_items (购物车)
```

## 功能特性

### 🔐 安全特性
- CSRF 防护
- SQL 注入防护
- XSS 攻击防护
- 密码加密存储
- 会话安全管理

### 📊 数据统计
- 实时销售数据
- 用户行为分析
- 图书销售排行
- 收入趋势分析

### 🎨 界面特性
- 响应式设计
- 现代化 UI
- 友好的用户体验
- 支持暗色主题（可扩展）

### 🔧 技术特性
- MVC 架构模式
- PDO 数据库操作
- 分页功能
- 文件上传
- 日志记录
- 批量操作

## 开发说明

### 添加新功能

1. **创建数据表**：在 `bookmart.sql` 中添加表结构
2. **创建页面**：参考现有页面结构创建新页面
3. **添加导航**：在 `header.php` 中添加导航链接
4. **权限控制**：在 `auth.php` 中定义新权限

### 自定义配置

可以在 `config.php` 中修改以下配置：

```php
// 分页配置
define('DEFAULT_PAGE_SIZE', 10);    // 默认每页显示条数

// 文件上传配置
define('MAX_FILE_SIZE', 5 * 1024 * 1024);  // 最大文件大小

// 会话配置
define('SESSION_TIMEOUT', 3600);    // 会话超时时间
```

## 常见问题

### Q: 无法访问后台页面？
A: 检查 Web 服务器配置和 PHP 版本，确保满足系统要求。

### Q: 数据库连接失败？
A: 检查 `config.php` 中的数据库配置信息是否正确。

### Q: 图片上传失败？
A: 检查 `uploads` 目录权限，确保 Web 服务器有写入权限。

### Q: 忘记管理员密码？
A: 可以直接在数据库中修改 `admins` 表的密码字段（使用 PHP 的 `password_hash()` 加密）。

## 支持与维护

- 定期备份数据库
- 监控系统日志
- 及时更新依赖库
- 定期检查安全设置

## 开源协议

本项目采用 MIT 开源协议，您可以自由使用、修改和分发。

---

**技术支持**: 如有问题，请查看日志文件或联系技术人员。
**更新日志**: 请查看项目的 CHANGELOG.md 文件。