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
    echo json_encode([
        'ok'    => false,
        'code'  => 'DB_UNAVAILABLE',
        'error' => 'Cơ sở dữ liệu MySQL chưa sẵn sàng. Vui lòng import database/schema_and_seed.sql.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '', true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Dữ liệu JSON không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$name = trim((string) ($payload['customer_name'] ?? ''));
$phone = preg_replace('/[\s.-]+/', '', trim((string) ($payload['customer_phone'] ?? ''))) ?? '';
$province = trim((string) ($payload['province'] ?? ''));
$district = trim((string) ($payload['district'] ?? ''));
$ward = trim((string) ($payload['ward'] ?? ''));
$address = trim((string) ($payload['address_detail'] ?? ''));
$note = trim((string) ($payload['note'] ?? ''));
$paymentMethod = ($payload['payment_method'] ?? 'cod') === 'vietqr' ? 'vietqr' : 'cod';
$rawItems = $payload['items'] ?? [];

if (mb_strlen($name, 'UTF-8') < 2) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Vui lòng nhập họ và tên người nhận.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!preg_match('/^(0|\+84)(3|5|7|8|9)\d{8}$/', $phone)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Số điện thoại Việt Nam không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($province === '' || $district === '' || $ward === '' || mb_strlen($address, 'UTF-8') < 5) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Vui lòng nhập đầy đủ địa chỉ giao hàng.'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!is_array($rawItems) || empty($rawItems)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Giỏ hàng đang trống.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Gộp số lượng theo variant_id để tránh trùng dòng
$requestedQty = [];
foreach ($rawItems as $row) {
    if (!is_array($row)) {
        continue;
    }
    $variantId = (int) ($row['variant_id'] ?? 0);
    $qty = (int) ($row['quantity'] ?? 0);
    if ($variantId <= 0 || $qty <= 0 || $qty > 99) {
        continue;
    }
    $requestedQty[$variantId] = min(99, ($requestedQty[$variantId] ?? 0) + $qty);
}

if (empty($requestedQty)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Không có sản phẩm hợp lệ trong đơn hàng.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$pdo = db();
$cfg = app_config();

try {
    $pdo->beginTransaction();

    $selectVar = $pdo->prepare(
        'SELECT v.id, v.product_id, v.sku, v.label, v.price, v.stock_qty, v.is_active AS variant_active,
                p.name AS product_name, p.is_active AS product_active
         FROM product_variants v
         INNER JOIN products p ON p.id = v.product_id
         WHERE v.id = :id
         FOR UPDATE'
    );

    $updateStock = $pdo->prepare(
        'UPDATE product_variants
         SET stock_qty = stock_qty - :qty
         WHERE id = :id AND stock_qty >= :qty_check'
    );

    $orderItems = [];
    $subtotal = 0;

    foreach ($requestedQty as $variantId => $qty) {
        $selectVar->execute(['id' => $variantId]);
        $var = $selectVar->fetch();

        if (!$var || (int) $var['variant_active'] !== 1 || (int) $var['product_active'] !== 1) {
            throw new RuntimeException('Một sản phẩm trong giỏ hiện không còn kinh doanh.');
        }

        if ((int) $var['stock_qty'] < $qty) {
            throw new RuntimeException(sprintf(
                'Sản phẩm "%s (%s)" chỉ còn %d sản phẩm trong kho.',
                $var['product_name'],
                $var['label'],
                (int) $var['stock_qty']
            ));
        }

        $unitPrice = (int) $var['price'];
        $lineTotal = $unitPrice * $qty;
        $subtotal += $lineTotal;

        $updateStock->execute([
            'qty'       => $qty,
            'id'        => $variantId,
            'qty_check' => $qty,
        ]);

        if ($updateStock->rowCount() !== 1) {
            throw new RuntimeException('Không thể cập nhật tồn kho, vui lòng thử lại.');
        }

        $orderItems[] = [
            'product_id'    => (int) $var['product_id'],
            'variant_id'    => (int) $var['id'],
            'product_name'  => (string) $var['product_name'],
            'variant_label' => (string) $var['label'],
            'sku'           => (string) $var['sku'],
            'unit_price'    => $unitPrice,
            'quantity'      => $qty,
            'line_total'    => $lineTotal,
        ];
    }

    $shippingFee = ($subtotal >= (int) $cfg['free_shipping_threshold']) ? 0 : (int) $cfg['shipping_fee_default'];
    $totalAmount = $subtotal + $shippingFee;
    $orderCode = generate_unique_order_code();

    $insertOrder = $pdo->prepare(
        'INSERT INTO orders (
            order_code, customer_name, customer_phone,
            province, district, ward, address_detail, note,
            payment_method, payment_status, order_status,
            subtotal, shipping_fee, total_amount, transfer_content
        ) VALUES (
            :order_code, :customer_name, :customer_phone,
            :province, :district, :ward, :address_detail, :note,
            :payment_method, :payment_status, :order_status,
            :subtotal, :shipping_fee, :total_amount, :transfer_content
        )'
    );

    $insertOrder->execute([
        'order_code'       => $orderCode,
        'customer_name'    => $name,
        'customer_phone'   => $phone,
        'province'         => $province,
        'district'         => $district,
        'ward'             => $ward,
        'address_detail'   => $address,
        'note'             => $note !== '' ? $note : null,
        'payment_method'   => $paymentMethod,
        'payment_status'   => 'unpaid',
        'order_status'     => 'pending',
        'subtotal'         => $subtotal,
        'shipping_fee'     => $shippingFee,
        'total_amount'     => $totalAmount,
        'transfer_content' => $orderCode,
    ]);

    $orderId = (int) $pdo->lastInsertId();

    $insertItem = $pdo->prepare(
        'INSERT INTO order_items (
            order_id, product_id, variant_id, product_name, variant_label, sku, unit_price, quantity, line_total
        ) VALUES (
            :order_id, :product_id, :variant_id, :product_name, :variant_label, :sku, :unit_price, :quantity, :line_total
        )'
    );

    foreach ($orderItems as $item) {
        $insertItem->execute([
            'order_id'      => $orderId,
            'product_id'    => $item['product_id'],
            'variant_id'    => $item['variant_id'],
            'product_name'  => $item['product_name'],
            'variant_label' => $item['variant_label'],
            'sku'           => $item['sku'],
            'unit_price'    => $item['unit_price'],
            'quantity'      => $item['quantity'],
            'line_total'    => $item['line_total'],
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'ok'         => true,
        'order_code' => $orderCode,
        'order'      => db_find_order_by_code($orderCode),
    ], JSON_UNESCAPED_UNICODE);
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Không thể tạo đơn hàng lúc này. Vui lòng thử lại.'], JSON_UNESCAPED_UNICODE);
}
