-- ============================================================================
-- Đặc Sản Châu Đốc — An Giang (MVP)
-- Database Schema & Seed Data
-- Tương thích: MySQL 8.x / MariaDB 10.4+ (XAMPP & cPanel Shared Hosting)
-- Charset: utf8mb4 / utf8mb4_unicode_ci
--
-- Lưu ý khi import trên cPanel / phpMyAdmin:
--   Chọn sẵn database cần dùng trước khi import.
--   (Nếu chạy cục bộ trên XAMPP muốn tự tạo DB, bỏ comment 2 dòng dưới.)
-- ============================================================================

-- CREATE DATABASE IF NOT EXISTS `chaudoc_food` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `chaudoc_food`;

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- Xóa bảng cũ theo thứ tự phụ thuộc (phục vụ reset môi trường dev)
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `product_images`;
DROP TABLE IF EXISTS `product_variants`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `admins`;
DROP TABLE IF EXISTS `store_settings`;
DROP TABLE IF EXISTS `hero_slides`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Bảng quản trị viên (admins)
-- ----------------------------------------------------------------------------
CREATE TABLE `admins` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(60) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(160) DEFAULT NULL,
    `role` ENUM('owner', 'staff') NOT NULL DEFAULT 'owner',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_login_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Bảng cấu hình cửa hàng (store_settings)
-- ----------------------------------------------------------------------------
CREATE TABLE `store_settings` (
    `setting_key` VARCHAR(80) NOT NULL,
    `setting_value` MEDIUMTEXT DEFAULT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2.1 Bảng ảnh slide banner hero trang chủ (hero_slides)
-- Quản lý tại Admin > Banner. Chưa có slide đang hiển thị thì trang chủ
-- dùng ảnh hero đơn trong store_settings.hero_image.
-- ----------------------------------------------------------------------------
CREATE TABLE `hero_slides` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `image_url` VARCHAR(255) NOT NULL,
    `alt_text` VARCHAR(255) DEFAULT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_hero_slides_active_sort` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Bảng danh mục sản phẩm (categories)
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(140) NOT NULL,
    `description` VARCHAR(500) DEFAULT NULL,
    `image_url` VARCHAR(255) DEFAULT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_slug` (`slug`),
    KEY `idx_categories_active_sort` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Bảng sản phẩm (products)
-- ----------------------------------------------------------------------------
CREATE TABLE `products` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` INT UNSIGNED NOT NULL,
    `name` VARCHAR(180) NOT NULL,
    `slug` VARCHAR(200) NOT NULL,
    `short_description` VARCHAR(400) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `origin` VARCHAR(160) NOT NULL DEFAULT 'Châu Đốc, An Giang',
    `storage_instructions` VARCHAR(500) DEFAULT NULL,
    `shelf_life` VARCHAR(160) DEFAULT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `is_bestseller` TINYINT(1) NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_products_slug` (`slug`),
    KEY `idx_products_category` (`category_id`),
    KEY `idx_products_active_flags` (`is_active`, `is_featured`, `is_bestseller`),
    FULLTEXT KEY `ft_products_search` (`name`, `short_description`),
    CONSTRAINT `fk_products_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Bảng ảnh sản phẩm (product_images)
-- ----------------------------------------------------------------------------
CREATE TABLE `product_images` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id` INT UNSIGNED NOT NULL,
    `image_url` VARCHAR(255) NOT NULL,
    `alt_text` VARCHAR(255) DEFAULT NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_product_images_product` (`product_id`, `is_primary`, `sort_order`),
    CONSTRAINT `fk_product_images_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Bảng biến thể / quy cách trọng lượng (product_variants)
-- ----------------------------------------------------------------------------
CREATE TABLE `product_variants` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id` INT UNSIGNED NOT NULL,
    `sku` VARCHAR(60) NOT NULL,
    `label` VARCHAR(80) NOT NULL,
    `weight_grams` INT UNSIGNED NOT NULL DEFAULT 500,
    `price` INT UNSIGNED NOT NULL,
    `compare_at_price` INT UNSIGNED DEFAULT NULL,
    `stock_qty` INT NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_product_variants_sku` (`sku`),
    KEY `idx_product_variants_product` (`product_id`, `is_active`, `sort_order`),
    CONSTRAINT `fk_product_variants_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Bảng đơn hàng (orders) — Guest Checkout
-- ----------------------------------------------------------------------------
CREATE TABLE `orders` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_code` VARCHAR(32) NOT NULL,
    `customer_name` VARCHAR(120) NOT NULL,
    `customer_phone` VARCHAR(20) NOT NULL,
    `province` VARCHAR(100) NOT NULL,
    `district` VARCHAR(100) NOT NULL,
    `ward` VARCHAR(100) NOT NULL,
    `address_detail` VARCHAR(255) NOT NULL,
    `note` VARCHAR(500) DEFAULT NULL,
    `payment_method` ENUM('cod', 'vietqr') NOT NULL DEFAULT 'cod',
    `payment_status` ENUM('unpaid', 'customer_reported_paid', 'paid', 'refunded') NOT NULL DEFAULT 'unpaid',
    `order_status` ENUM('pending', 'confirmed', 'packing', 'shipping', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `subtotal` INT UNSIGNED NOT NULL,
    `shipping_fee` INT UNSIGNED NOT NULL DEFAULT 30000,
    `total_amount` INT UNSIGNED NOT NULL,
    `transfer_content` VARCHAR(80) DEFAULT NULL,
    `admin_note` VARCHAR(500) DEFAULT NULL,
    `customer_reported_paid_at` DATETIME DEFAULT NULL,
    `paid_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_order_code` (`order_code`),
    KEY `idx_orders_status` (`order_status`, `payment_status`, `created_at`),
    KEY `idx_orders_phone` (`customer_phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Bảng chi tiết sản phẩm trong đơn (order_items)
-- Snapshot tên, quy cách và đơn giá tại thời điểm đặt hàng
-- ----------------------------------------------------------------------------
CREATE TABLE `order_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` BIGINT UNSIGNED NOT NULL,
    `product_id` INT UNSIGNED DEFAULT NULL,
    `variant_id` INT UNSIGNED DEFAULT NULL,
    `product_name` VARCHAR(180) NOT NULL,
    `variant_label` VARCHAR(80) NOT NULL,
    `sku` VARCHAR(60) DEFAULT NULL,
    `unit_price` INT UNSIGNED NOT NULL,
    `quantity` INT UNSIGNED NOT NULL,
    `line_total` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_order_items_order` (`order_id`),
    CONSTRAINT `fk_order_items_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_order_items_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT `fk_order_items_variant`
        FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA
-- ============================================================================

-- Cấu hình cửa hàng mặc định
INSERT INTO `store_settings` (`setting_key`, `setting_value`, `description`) VALUES
('store_name', 'Đặc Sản Châu Đốc', 'Tên hiển thị cửa hàng'),
('store_tagline', 'Đặc sản chính gốc Châu Đốc — An Giang', 'Khẩu hiệu thương hiệu'),
('hotline', '0900 123 456', 'Số điện thoại hotline đặt hàng'),
('zalo_phone', '0900123456', 'Số Zalo liên hệ (chỉ chữ số)'),
('store_address', 'Chợ Châu Đốc, TP. Châu Đốc, An Giang', 'Địa chỉ cửa hàng'),
('hero_image', '', 'Ảnh hero trang chủ tải lên trong admin (để trống dùng ảnh mặc định)'),
('shipping_fee_default', '30000', 'Phí giao hàng mặc định (VNĐ)'),
('free_shipping_threshold', '500000', 'Mức tối thiểu để miễn phí vận chuyển (VNĐ)'),
('vietqr_bank_name', '', 'Ngân hàng nhận chuyển khoản VietQR (nhập tài khoản thật trong Admin)'),
('vietqr_bank_bin', '', 'Mã BIN ngân hàng (vd: 970436)'),
('vietqr_account_no', '', 'Số tài khoản nhận chuyển khoản (nhập tài khoản thật trong Admin)'),
('vietqr_account_name', '', 'Tên chủ tài khoản không dấu'),
('about_content', '', 'Nội dung trang Giới thiệu (trống = mặc định)'),
('policy_content', '', 'Nội dung trang Chính sách (trống = mặc định)');

-- 4 danh mục nổi bật
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image_url`, `sort_order`, `is_active`) VALUES
(1, 'Mắm Châu Đốc', 'mam-chau-doc', 'Mắm cá linh, cá sặc, mắm thái ủ truyền thống đậm đà hương vị miền Tây.', '/uploads/categories/mam-chau-doc.svg', 1, 1),
(2, 'Khô & Lạp xưởng', 'kho-lap-xuong', 'Khô cá lóc đồng và tung lò mò phơi nắng tự nhiên, hút chân không sạch sẽ.', '/uploads/categories/kho-lap-xuong.svg', 2, 1),
(3, 'Đường & Thốt nốt', 'duong-thot-not', 'Đường thốt nốt nguyên chất vùng Bảy Núi thơm dịu, ngọt thanh tự nhiên.', '/uploads/categories/duong-thot-not.svg', 3, 1),
(4, 'Combo quà biếu', 'combo-qua-bieu', 'Các phần quà đặc sản Châu Đốc đóng gói chỉnh chu, thích hợp biếu tặng.', '/uploads/categories/combo-qua-bieu.svg', 4, 1);

-- 6 sản phẩm đặc sản chính gốc Châu Đốc — An Giang
INSERT INTO `products` (
    `id`, `category_id`, `name`, `slug`, `short_description`, `description`,
    `origin`, `storage_instructions`, `shelf_life`,
    `is_featured`, `is_bestseller`, `is_active`, `sort_order`
) VALUES
(
    1, 1,
    'Mắm cá linh Châu Đốc',
    'mam-ca-linh-chau-doc',
    'Mắm cá linh nguyên con ủ thính rang thơm, chuẩn vị nấu lẩu mắm và mắm kho miền Tây.',
    'Mắm cá linh Châu Đốc được làm từ cá linh non mùa nước nổi, ủ kỹ cùng muối hạt, thính gạo rang và đường thốt nốt theo công thức gia truyền. Nước mắm sánh thơm, thịt cá mềm ngọt, rất hợp nấu lẩu mắm, mắm kho quẹt hoặc chưng thịt.',
    'Châu Đốc, An Giang',
    'Đậy kín nắp sau khi dùng, bảo quản nơi khô ráo thoáng mát hoặc ngăn mát tủ lạnh để giữ màu và mùi thơm lâu hơn.',
    '12 tháng kể từ ngày sản xuất',
    1, 1, 1, 1
),
(
    2, 1,
    'Mắm cá sặc Châu Đốc',
    'mam-ca-sac-chau-doc',
    'Mắm cá sặc thịt dày, thơm nồng đặc trưng, chuyên dùng nấu lẩu mắm và bún mắm.',
    'Chọn lọc từ những con cá sặc đồng chắc thịt, ủ chín tự nhiên nhiều tháng liền giúp mắm có vị mặn ngọt hài hòa, hậu béo dịu. Khi nấu lẩu mắm hay bún mắm cho nước dùng trong, thơm nức đặc trưng vùng Châu Đốc.',
    'Châu Đốc, An Giang',
    'Bảo quản nơi thoáng mát, tránh ánh nắng trực tiếp; nên để ngăn mát tủ lạnh sau khi mở hũ.',
    '12 tháng kể từ ngày sản xuất',
    1, 1, 1, 2
),
(
    3, 1,
    'Mắm thái Châu Đốc',
    'mam-thai-chau-doc',
    'Mắm thái trộn đu đủ bào sợi giòn sần sật, ăn liền cùng cơm nóng hoặc bún thịt luộc.',
    'Mắm thái Châu Đốc nổi tiếng với sự kết hợp giữa mắm cá lóc xé sợi, đu đủ xanh bào mỏng phơi héo giòn, thính gạo, tỏi ớt và đường thốt nốt. Mở nắp là dùng được ngay, rất hợp ăn kèm cơm trắng, bánh tráng cuốn thịt luộc.',
    'Châu Đốc, An Giang',
    'Luôn bảo quản trong ngăn mát tủ lạnh sau khi nhận hàng, dùng đũa sạch khi lấy mắm.',
    '6 tháng trong ngăn mát tủ lạnh',
    1, 1, 1, 3
),
(
    4, 2,
    'Khô cá lóc đồng An Giang',
    'kho-ca-loc-dong-an-giang',
    'Khô cá lóc đồng 3 nắng vừa ăn, ít mặn, chiên hoặc nướng than đều thơm ngọt.',
    'Cá lóc đồng tươi sống được làm sạch, ướp nhẹ muối, tiêu, ớt hiểm vừa khẩu vị rồi phơi đúng 3 nắng miền Tây. Thành phẩm đóng túi hút chân không sạch sẽ, giữ trọn độ dai ngọt tự nhiên, thích hợp làm món nhắm hoặc quà biếu.',
    'Châu Đốc, An Giang',
    'Để ngăn mát dùng trong 1 tháng hoặc ngăn đông tủ lạnh bảo quản được đến 6 tháng.',
    '6 tháng (ngăn đông tủ lạnh)',
    1, 1, 1, 4
),
(
    5, 3,
    'Đường thốt nốt nguyên chất Bảy Núi',
    'duong-thot-not-nguyen-chat-bay-nui',
    'Đường thốt nốt dạng viên/hũ nấu từ mật hoa thốt nốt tươi, thơm dịu và không pha tạp.',
    'Thu hoạch từ vùng Bảy Núi An Giang, mật hoa thốt nốt được thắng thủ công trên lửa nhỏ đến khi sánh vàng, có hương thơm caramel nhẹ rất đặc trưng. Phù hợp nấu chè, kho cá thịt, pha nước giải khát hoặc làm bánh truyền thống.',
    'Bảy Núi, Châu Đốc, An Giang',
    'Đậy kín nắp, để nơi khô ráo thoáng mát, tránh ẩm và ánh nắng trực tiếp.',
    '12 tháng kể từ ngày sản xuất',
    1, 0, 1, 5
),
(
    6, 2,
    'Tung lò mò (Lạp xưởng bò An Giang)',
    'tung-lo-mo-lap-xuong-bo-an-giang',
    'Lạp xưởng bò đặc sản Châu Đốc ướp gia vị truyền thống, chua nhẹ thơm béo hấp dẫn.',
    'Tung lò mò được làm từ thịt bò tươi kết hợp mỡ bò theo tỷ lệ hài hòa, ướp tiêu, tỏi, cơm nguội lên men tự nhiên và các gia vị đặc trưng vùng An Giang. Chiên áp chảo hoặc nướng than chấm tương ớt, ăn kèm rau sống và đồ chua.',
    'Châu Đốc, An Giang',
    'Hút chân không bảo quản ngăn mát 7–10 ngày hoặc ngăn đông đến 3 tháng.',
    '3 tháng (ngăn đông tủ lạnh)',
    1, 1, 1, 6
);

-- Ảnh sản phẩm (mỗi sản phẩm có 1 ảnh chính + 1 ảnh phụ để test gallery)
INSERT INTO `product_images` (`id`, `product_id`, `image_url`, `alt_text`, `is_primary`, `sort_order`) VALUES
(1, 1, '/uploads/products/mam-ca-linh.svg', 'Mắm cá linh Châu Đốc hũ truyền thống', 1, 1),
(2, 1, '/uploads/products/mam-ca-linh-detail.svg', 'Cận cảnh mắm cá linh Châu Đốc nguyên con', 0, 2),
(3, 2, '/uploads/products/mam-ca-sac.svg', 'Mắm cá sặc Châu Đốc thịt dày thơm ngon', 1, 1),
(4, 2, '/uploads/products/mam-ca-sac-detail.svg', 'Quy cách đóng gói mắm cá sặc Châu Đốc', 0, 2),
(5, 3, '/uploads/products/mam-thai.svg', 'Mắm thái Châu Đốc đu đủ giòn ăn liền', 1, 1),
(6, 3, '/uploads/products/mam-thai-detail.svg', 'Mắm thái Châu Đốc trộn gia vị chuẩn vị', 0, 2),
(7, 4, '/uploads/products/kho-ca-loc.svg', 'Khô cá lóc đồng An Giang hút chân không', 1, 1),
(8, 4, '/uploads/products/kho-ca-loc-detail.svg', 'Khô cá lóc đồng phơi 3 nắng tự nhiên', 0, 2),
(9, 5, '/uploads/products/duong-thot-not.svg', 'Đường thốt nốt nguyên chất Bảy Núi', 1, 1),
(10, 5, '/uploads/products/duong-thot-not-detail.svg', 'Cận cảnh đường thốt nốt vàng óng tự nhiên', 0, 2),
(11, 6, '/uploads/products/tung-lo-mo.svg', 'Tung lò mò lạp xưởng bò An Giang', 1, 1),
(12, 6, '/uploads/products/tung-lo-mo-detail.svg', 'Lạp xưởng bò tung lò mò hút chân không', 0, 2);

-- 12 biến thể (500g / 1kg) cho 6 sản phẩm
INSERT INTO `product_variants` (
    `id`, `product_id`, `sku`, `label`, `weight_grams`, `price`, `compare_at_price`, `stock_qty`, `sort_order`, `is_active`
) VALUES
-- Mắm cá linh Châu Đốc (85.000đ / 160.000đ)
(1, 1, 'MCL-500G', '500g', 500, 85000, 95000, 45, 1, 1),
(2, 1, 'MCL-1KG',  '1kg',  1000, 160000, 180000, 30, 2, 1),
-- Mắm cá sặc Châu Đốc (95.000đ / 180.000đ)
(3, 2, 'MCS-500G', '500g', 500, 95000, 105000, 40, 1, 1),
(4, 2, 'MCS-1KG',  '1kg',  1000, 180000, 200000, 25, 2, 1),
-- Mắm thái Châu Đốc (110.000đ / 210.000đ)
(5, 3, 'MTH-500G', '500g', 500, 110000, NULL, 35, 1, 1),
(6, 3, 'MTH-1KG',  '1kg',  1000, 210000, 230000, 20, 2, 1),
-- Khô cá lóc đồng An Giang (145.000đ / 280.000đ)
(7, 4, 'KCL-500G', '500g', 500, 145000, 160000, 50, 1, 1),
(8, 4, 'KCL-1KG',  '1kg',  1000, 280000, 310000, 28, 2, 1),
-- Đường thốt nốt nguyên chất Bảy Núi (45.000đ / 85.000đ)
(9, 5, 'DTN-500G', '500g', 500, 45000, NULL, 60, 1, 1),
(10, 5, 'DTN-1KG', '1kg',  1000, 85000, 95000, 40, 2, 1),
-- Tung lò mò (Lạp xưởng bò An Giang) (165.000đ / 320.000đ)
(11, 6, 'TLM-500G', '500g', 500, 165000, 180000, 32, 1, 1),
(12, 6, 'TLM-1KG',  '1kg',  1000, 320000, 350000, 18, 2, 1);

-- Tài khoản Admin mẫu (chưa gắn mật khẩu thật — đổi bằng password_hash() khi làm Giai đoạn 2)
-- Lưu ý: giá trị dưới đây là placeholder bị vô hiệu hóa đăng nhập cho đến khi chạy script tạo mật khẩu Admin.
INSERT INTO `admins` (`id`, `username`, `password_hash`, `full_name`, `email`, `role`, `is_active`) VALUES
(1, 'admin', '$2y$10$PLACEHOLDER_HASH_CHANGE_BEFORE_PRODUCTION_USE_000000', 'Quản trị viên Châu Đốc', 'admin@dacsanchaudoc.local', 'owner', 1);
