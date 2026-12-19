<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_db_available()) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'code' => 'DB_UNAVAILABLE', 'error' => 'Cơ sở dữ liệu chưa sẵn sàng.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '', true);
$orderCode = trim((string) ($payload['order_code'] ?? ''));

if (!preg_match('/^DSCD-\d{6}-[A-Z0-9]{4}$/', $orderCode)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Mã đơn hàng không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = db()->prepare(
        "UPDATE orders
         SET payment_status = 'customer_reported_paid',
             customer_reported_paid_at = NOW()
         WHERE order_code = :code
           AND payment_method = 'vietqr'
           AND payment_status = 'unpaid'"
    );
    $stmt->execute(['code' => $orderCode]);

    $order = db_find_order_by_code($orderCode);
    if (!$order) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Không tìm thấy đơn hàng.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok'    => true,
        'order' => $order,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Không thể cập nhật trạng thái thanh toán.'], JSON_UNESCAPED_UNICODE);
}
