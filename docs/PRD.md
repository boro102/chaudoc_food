# PRD — Châu Đốc Food (MVP)

## Mục tiêu

Khách có thể tìm sản phẩm, chọn đúng biến thể hoặc trọng lượng và đặt hàng. Quản trị viên có thể cập nhật sản phẩm và xử lý đơn.

## Màn hình bắt buộc

Luồng mua hàng: Trang chủ → Danh mục / Tìm kiếm → Chi tiết sản phẩm → Giỏ hàng → Đặt hàng. Sau khi khách đặt, quản trị viên xử lý đơn trong Admin.

1. **Trang chủ:** Hiển thị banner, danh mục nổi bật và sản phẩm bán chạy.
2. **Danh mục / Tìm kiếm:** Hiển thị sản phẩm theo danh mục hoặc từ khóa; mở được trang chi tiết từ kết quả.
3. **Chi tiết sản phẩm:** Hiển thị thông tin và giá; cho phép chọn biến thể hoặc trọng lượng nếu có trước khi thêm vào giỏ.
4. **Giỏ hàng:** Hiển thị sản phẩm, biến thể đã chọn, số lượng và tổng tiền; cho phép đổi số lượng hoặc xóa sản phẩm.
5. **Đặt hàng:** Nhập thông tin người nhận và địa chỉ giao hàng; chọn COD (thanh toán khi nhận hàng) hoặc chuyển khoản QR. Nếu chọn QR, hiển thị mã QR và nội dung chuyển khoản; Admin xác nhận đã nhận tiền thủ công. Hiển thị mã đơn sau khi đặt thành công.
6. **Admin — Quản lý sản phẩm & đơn hàng:** Chỉ quản trị viên được truy cập. Cho phép thêm, sửa, ẩn sản phẩm và cập nhật biến thể, trọng lượng, giá; xem chi tiết đơn và cập nhật trạng thái đơn hàng, thanh toán.

## Gác lại cho giai đoạn sau

- Tích điểm.
- Mã giảm giá phức tạp.
- Đa ngôn ngữ.
- Tích hợp API vận chuyển tự động.

## Stack cố định

**PHP + MySQL.** Kiểm thử cục bộ bằng XAMPP và triển khai trên hosting cPanel/shared hosting hỗ trợ PHP và MySQL. Dùng stack này cho cả phần khách hàng lẫn Admin; Agent không tự đổi stack trong quá trình triển khai MVP.
