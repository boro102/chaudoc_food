<?php
declare(strict_types=1);

/**
 * Cấu hình chung cửa hàng — Giai đoạn 1 (Storefront UI + Mock Data).
 * Các giá trị này khớp 1:1 với bảng `store_settings` trong database/schema_and_seed.sql.
 */
return [
    'store_name'              => 'Đặc Sản Châu Đốc',
    'store_tagline'           => 'Đặc sản chính gốc Châu Đốc — An Giang',
    'hotline'                 => '0900 123 456',
    'hotline_tel'             => '0900123456',
    'zalo_phone'              => '0900123456',
    'email'                   => 'cskh@dacsanchaudoc.local',
    'store_address'           => 'Chợ Châu Đốc, TP. Châu Đốc, An Giang',
    'opening_hours'           => '07:00 – 20:00 (Thứ 2 – Chủ nhật)',
    'hero_image'              => '',
    'shipping_fee_default'    => 30000,
    'free_shipping_threshold' => 500000,
    // VietQR: cố ý để trống, chỉ nhập tài khoản thật trong Admin > Cài đặt.
    // DB mất kết nối hoặc Admin xóa trắng thì hệ thống ở trạng thái
    // "chưa cấu hình chuyển khoản", không hiện tài khoản mẫu.
    'vietqr_bank_name'        => '',
    'vietqr_bank_bin'         => '',
    'vietqr_account_no'       => '',
    'vietqr_account_name'     => '',
    // Nội dung trang Giới thiệu / Chính sách (Admin > Cài đặt).
    // Để trống = dùng nội dung mặc định trong about.php / policy.php.
    'about_content'           => '',
    'policy_content'          => '',
];
