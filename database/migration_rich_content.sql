-- Nâng cột nội dung cấu hình lên MEDIUMTEXT để chứa nội dung trang tĩnh
-- (Giới thiệu / Chính sách) soạn bằng trình soạn thảo giàu trong Admin.
-- An toàn với dữ liệu cũ: ALTER ... MODIFY không làm mất dữ liệu.
-- Chạy 1 lần trên DB hiện tại (phpMyAdmin > SQL hoặc mysql CLI):
ALTER TABLE `store_settings` MODIFY `setting_value` MEDIUMTEXT DEFAULT NULL;
