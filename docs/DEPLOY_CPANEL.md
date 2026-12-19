# Hướng dẫn triển khai lên cPanel Shared Hosting

## 1. Yêu cầu hosting
- **PHP:** `8.1` hoặc `8.2+` (bật extension: `pdo_mysql`, `mbstring`, `fileinfo`).
- **MySQL / MariaDB:** MySQL `8.x` hoặc MariaDB `10.4+`.
- **HTTPS (SSL):** Khuyến nghị bật AutoSSL / Let's Encrypt trên cPanel (cookie phiên Admin sẽ tự động bật cờ `Secure`).

## 2. Tạo database & import dữ liệu
1. Đăng nhập **cPanel → MySQL® Databases**:
   - Tạo database mới (ví dụ: `username_chaudoc`).
   - Tạo user MySQL + mật khẩu mạnh.
   - Gán user vào database với quyền **ALL PRIVILEGES**.
2. Mở **cPanel → phpMyAdmin**:
   - Chọn database vừa tạo ở cột trái.
   - Chọn tab **Import** → chọn file `database/schema_and_seed.sql` → bấm **Go**.

## 3. Upload mã nguồn
- Upload toàn bộ thư mục dự án vào `public_html/` (hoặc thư mục con nếu muốn).
- Đảm bảo các file `.htaccess` đã được upload (bật *Show Hidden Files* trong File Manager).
- Kiểm tra quyền ghi cho `uploads/products/` (`0755` hoặc `0775`).

## 4. Cấu hình kết nối DB (`config/local.php`)
Sao chép `config/local.example.php` thành `config/local.php` (file này không đưa lên Git) và điền thông tin DB thật:

```php
<?php
return [
    'host'    => 'localhost',
    'port'    => 3306,
    'dbname'  => 'username_chaudoc',
    'user'    => 'username_dbuser',
    'pass'    => 'MAT_KHAU_DB_MANH',
    'charset' => 'utf8mb4',
];
```

## 5. Đặt mật khẩu Admin mạnh
Qua **cPanel → Terminal** (hoặc SSH):
```bash
php scripts/set_admin_password.php admin "MatKhauAdminManh@2026"
```

> Sau khi đặt mật khẩu xong, có thể xóa hoặc giữ nguyên thư mục `scripts/` (đã có `scripts/.htaccess` chặn truy cập web và kiểm tra `PHP_SAPI === 'cli'`).

## 6. Hoàn tất cấu hình cửa hàng
Đăng nhập `/admin/login.php` → vào mục **Cài đặt** (`/admin/settings.php`) để cập nhật:
- Số Hotline / Zalo thật.
- Địa chỉ cửa hàng.
- Phí giao hàng mặc định & ngưỡng miễn phí vận chuyển.
- Thông tin ngân hàng / số tài khoản / chủ tài khoản nhận chuyển khoản **VietQR**.

## 7. Checklist kiểm thử sau khi triển khai
- [ ] Trang chủ tải nhanh, không lỗi `404` ảnh/CSS/JS.
- [ ] Chọn biến thể `500g` / `1kg` ở trang chi tiết sản phẩm đổi giá đúng.
- [ ] Đặt 1 đơn **COD** và 1 đơn **VietQR**, kiểm tra đơn xuất hiện trong `/admin/orders.php`.
- [ ] Khách bấm **"Tôi đã chuyển khoản"** → trạng thái đơn đổi thành `Khách báo đã CK`.
- [ ] Admin xác nhận nhận tiền thủ công và cập nhật trạng thái đơn.
- [ ] Truy cập thử `/config/database.php`, `/includes/db.php`, `/database/schema_and_seed.sql` đều bị chặn (`403`).
