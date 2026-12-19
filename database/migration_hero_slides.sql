-- ============================================================================
-- Migration: bảng ảnh slide cho banner hero trang chủ
-- Chạy file này trong phpMyAdmin (chọn sẵn database chaudoc_food trước khi chạy)
-- nếu bạn không muốn để trang Admin > Banner tự tạo bảng khi mở lần đầu.
-- An toàn khi chạy lại nhiều lần.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `hero_slides` (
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
