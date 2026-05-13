-- BookMart 书籍商城数据库初始化脚本
-- 创建数据库
CREATE DATABASE IF NOT EXISTS bookmart CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bookmart;

-- 删除现有表（如果存在）
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS admins;
SET FOREIGN_KEY_CHECKS = 1;

-- 管理员表
CREATE TABLE admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    real_name VARCHAR(50) NOT NULL,
    role ENUM('super_admin', 'admin', 'editor') DEFAULT 'admin',
    avatar VARCHAR(255) DEFAULT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_login DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 用户表
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    real_name VARCHAR(50) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    gender ENUM('male', 'female', 'other') DEFAULT NULL,
    birthday DATE DEFAULT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    registration_ip VARCHAR(45) DEFAULT NULL,
    last_login DATETIME NULL,
    login_count INT DEFAULT 0,
    status ENUM('active', 'inactive', 'banned') DEFAULT 'active',
    email_verified BOOLEAN DEFAULT FALSE,
    email_token VARCHAR(100) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 图书分类表
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    description TEXT DEFAULT NULL,
    icon VARCHAR(100) DEFAULT NULL,
    sort_order INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 图书表
CREATE TABLE books (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    isbn VARCHAR(20) UNIQUE DEFAULT NULL,
    author VARCHAR(100) NOT NULL,
    publisher VARCHAR(100) DEFAULT NULL,
    category_id INT NOT NULL,
    description TEXT DEFAULT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL,
    original_price DECIMAL(10,2) DEFAULT NULL,
    stock INT DEFAULT 0,
    sales_count INT DEFAULT 0,
    view_count INT DEFAULT 0,
    rating DECIMAL(3,1) DEFAULT 0.0,
    rating_count INT DEFAULT 0,
    publication_date DATE DEFAULT NULL,
    page_count INT DEFAULT NULL,
    language VARCHAR(20) DEFAULT 'zh-CN',
    weight DECIMAL(6,2) DEFAULT NULL COMMENT '重量(kg)',
    status ENUM('active', 'inactive', 'out_of_stock') DEFAULT 'active',
    is_featured BOOLEAN DEFAULT FALSE,
    is_hot BOOLEAN DEFAULT FALSE,
    is_new BOOLEAN DEFAULT FALSE,
    seo_title VARCHAR(200) DEFAULT NULL,
    seo_description TEXT DEFAULT NULL,
    seo_keywords VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
    INDEX idx_category (category_id),
    INDEX idx_title (title),
    INDEX idx_author (author),
    INDEX idx_price (price),
    INDEX idx_status (status),
    INDEX idx_featured (is_featured),
    INDEX idx_hot (is_hot),
    INDEX idx_new (is_new)
);

-- 购物车表
CREATE TABLE cart_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_book (user_id, book_id)
);

-- 订单表
CREATE TABLE orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_no VARCHAR(32) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    shipping_fee DECIMAL(10,2) DEFAULT 0.00,
    final_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('alipay', 'wechat', 'union_pay', 'cod') DEFAULT NULL,
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
    order_status ENUM('pending', 'confirmed', 'processing', 'shipped', 'delivered', 'completed', 'cancelled') DEFAULT 'pending',
    shipping_name VARCHAR(50) NOT NULL,
    shipping_phone VARCHAR(20) NOT NULL,
    shipping_address TEXT NOT NULL,
    shipping_company VARCHAR(50) DEFAULT NULL,
    tracking_number VARCHAR(100) DEFAULT NULL,
    remark TEXT DEFAULT NULL,
    admin_remark TEXT DEFAULT NULL,
    confirmed_at DATETIME NULL,
    shipped_at DATETIME NULL,
    delivered_at DATETIME NULL,
    cancelled_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_order_no (order_no),
    INDEX idx_user_id (user_id),
    INDEX idx_payment_status (payment_status),
    INDEX idx_order_status (order_status),
    INDEX idx_created_at (created_at)
);

-- 订单商品表
CREATE TABLE order_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    book_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(100) NOT NULL,
    cover_image VARCHAR(255) DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE RESTRICT
);

-- 插入初始数据

-- 插入管理员账户（密码：admin123）
INSERT INTO admins (username, password, email, real_name, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@bookmart.com', '系统管理员', 'super_admin'),
('editor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'editor@bookmart.com', '内容编辑', 'editor');

-- 插入图书分类
INSERT INTO categories (name, description, icon, sort_order) VALUES
('文学', '包含小说、散文、诗歌等文学作品', 'fas fa-feather-alt', 1),
('计算机', '编程、算法、数据结构等技术类图书', 'fas fa-laptop-code', 2),
('教育', '教材、教辅、学习指导等教育类图书', 'fas fa-graduation-cap', 3),
('科学', '自然科学、数学、物理等科学类图书', 'fas fa-microscope', 4),
('经济', '经济学、管理学、金融等商业类图书', 'fas fa-chart-line', 5),
('艺术', '绘画、音乐、设计等艺术类图书', 'fas fa-palette', 6),
('体育', '运动、健身、体育理论等体育类图书', 'fas fa-dumbbell', 7),
('儿童', '儿童文学、教育启蒙等儿童类图书', 'fas fa-baby', 8);

-- 插入示例图书数据
INSERT INTO books (title, isbn, author, publisher, category_id, description, cover_image, price, original_price, stock, rating, rating_count, publication_date, page_count, is_featured, is_hot) VALUES
('深度学习', '9787115485564', 'Ian Goodfellow', '人民邮电出版社', 2, '深度学习领域的经典教材，由深度学习三巨头之一Ian Goodfellow等人撰写。', 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?w=300&h=400&fit=crop', 89.00, 118.00, 50, 4.8, 128, '2017-08-01', 784, TRUE, TRUE),
('算法导论（第三版）', '9787111407010', 'Thomas H. Cormen', '机械工业出版社', 2, '计算机科学领域的经典教材，全面介绍了算法设计与分析的理论基础。', 'https://images.unsplash.com/photo-1481627834876-b7833e8f5570?w=300&h=400&fit=crop', 128.00, NULL, 30, 4.7, 95, '2013-01-01', 1312, TRUE, FALSE),
('Python编程从入门到实践', '9787115428028', 'Eric Matthes', '人民邮电出版社', 2, '适合初学者的Python编程教程，通过实际项目学习Python编程。', 'https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=300&h=400&fit=crop', 69.00, 89.00, 80, 4.9, 203, '2016-07-01', 459, FALSE, TRUE),
('设计模式：可复用面向对象软件的基础', '9787111211297', 'Gang of Four', '机械工业出版社', 2, '软件设计模式的经典之作，面向对象设计的必读书籍。', 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=300&h=400&fit=crop', 79.00, NULL, 25, 4.6, 76, '2007-09-01', 254, FALSE, FALSE),
('JavaScript高级程序设计', '9787115275790', 'Nicholas C. Zakas', '人民邮电出版社', 2, 'JavaScript开发者的权威指南，深入解析JavaScript核心技术。', 'https://images.unsplash.com/photo-1532012197267-da84d127e765?w=300&h=400&fit=crop', 99.00, NULL, 45, 4.8, 156, '2012-03-01', 730, TRUE, FALSE),
('数据库系统概念（第七版）', '9787111606390', 'Abraham Silberschatz', '机械工业出版社', 2, '数据库系统的经典教材，全面介绍数据库理论与实践。', 'https://images.unsplash.com/photo-1589998059171-988d887df646?w=300&h=400&fit=crop', 119.00, NULL, 35, 4.5, 89, '2018-10-01', 838, FALSE, FALSE);

-- 插入示例用户数据（密码：123456）
INSERT INTO users (username, email, password, real_name, phone, status, email_verified) VALUES
('testuser1', 'user1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '张三', '13800138001', 'active', TRUE),
('testuser2', 'user2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '李四', '13800138002', 'active', TRUE),
('testuser3', 'user3@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '王五', '13800138003', 'active', FALSE);

-- 插入示例订单数据
INSERT INTO orders (order_no, user_id, total_amount, final_amount, payment_method, payment_status, order_status, shipping_name, shipping_phone, shipping_address) VALUES
('BM202401150001', 1, 158.00, 158.00, 'alipay', 'paid', 'shipped', '张三', '13800138001', '北京市朝阳区xxx街道xxx号'),
('BM202401150002', 2, 89.00, 89.00, 'wechat', 'paid', 'delivered', '李四', '13800138002', '上海市浦东新区xxx路xxx号'),
('BM202401150003', 1, 197.00, 197.00, 'alipay', 'pending', 'pending', '张三', '13800138001', '北京市朝阳区xxx街道xxx号');

-- 插入订单商品数据
INSERT INTO order_items (order_id, book_id, title, author, price, quantity, subtotal) VALUES
(1, 1, '深度学习', 'Ian Goodfellow', 89.00, 1, 89.00),
(1, 4, '设计模式：可复用面向对象软件的基础', 'Gang of Four', 79.00, 1, 79.00),
(2, 1, '深度学习', 'Ian Goodfellow', 89.00, 1, 89.00),
(3, 2, '算法导论（第三版）', 'Thomas H. Cormen', 128.00, 1, 128.00),
(3, 3, 'Python编程从入门到实践', 'Eric Matthes', 69.00, 1, 69.00);

-- 创建视图
CREATE VIEW order_summary AS
SELECT 
    o.id,
    o.order_no,
    u.username,
    u.real_name,
    o.total_amount,
    o.final_amount,
    o.payment_status,
    o.order_status,
    o.created_at,
    COUNT(oi.id) as item_count
FROM orders o
JOIN users u ON o.user_id = u.id
LEFT JOIN order_items oi ON o.id = oi.order_id
GROUP BY o.id;

-- 创建索引优化
CREATE INDEX idx_books_search ON books(title, author, publisher);
CREATE INDEX idx_orders_date_status ON orders(created_at, order_status);
CREATE INDEX idx_users_status ON users(status, created_at);

-- 创建存储过程：更新图书销量
DELIMITER //
CREATE PROCEDURE UpdateBookSales(IN book_id INT, IN quantity INT)
BEGIN
    UPDATE books 
    SET sales_count = sales_count + quantity 
    WHERE id = book_id;
END //
DELIMITER ;

-- 创建触发器：订单状态变更时更新时间戳
DELIMITER //
CREATE TRIGGER update_order_timestamps
BEFORE UPDATE ON orders
FOR EACH ROW
BEGIN
    IF NEW.order_status = 'confirmed' AND OLD.order_status != 'confirmed' THEN
        SET NEW.confirmed_at = NOW();
    END IF;
    
    IF NEW.order_status = 'shipped' AND OLD.order_status != 'shipped' THEN
        SET NEW.shipped_at = NOW();
    END IF;
    
    IF NEW.order_status = 'delivered' AND OLD.order_status != 'delivered' THEN
        SET NEW.delivered_at = NOW();
    END IF;
    
    IF NEW.order_status = 'cancelled' AND OLD.order_status != 'cancelled' THEN
        SET NEW.cancelled_at = NOW();
    END IF;
END //
DELIMITER ;

-- 设置数据库完成标志
SELECT 'BookMart数据库初始化完成!' as status;