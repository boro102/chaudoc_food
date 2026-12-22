<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Đọc store_settings từ MySQL (nếu DB chưa sẵn sàng sẽ fallback về config/app.php).
 */
function db_store_settings(): array
{
    $defaults = require __DIR__ . '/../config/app.php';
    try {
        $rows = db()->query('SELECT setting_key, setting_value FROM store_settings')->fetchAll();
        foreach ($rows as $row) {
            $k = (string) $row['setting_key'];
            $v = $row['setting_value'];
            if ($v === null) {
                continue;
            }
            if (in_array($k, ['shipping_fee_default', 'free_shipping_threshold'], true)) {
                $defaults[$k] = (int) $v;
            } else {
                $defaults[$k] = (string) $v;
            }
        }
        // Giá trị rỗng trong DB là chủ ý của Admin (vd: xóa trắng tài khoản
        // ngân hàng) nên phải ghi đè mặc định, không rơi ngược về giá trị mẫu.
        // hotline_tel cũng suy ra từ hotline hiện tại, rỗng thì rỗng theo.
        $defaults['hotline_tel'] = preg_replace('/\D+/', '', (string) ($defaults['hotline'] ?? '')) ?: '';
    } catch (Throwable $e) {
        // Fallback giữ giao diện cấu hình mặc định
    }
    return $defaults;
}

/**
 * Lấy danh mục từ MySQL.
 */
function db_get_categories(bool $onlyActive = true): array
{
    $sql = 'SELECT id, name, slug, description, image_url, sort_order, is_active FROM categories';
    if ($onlyActive) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    return db()->query($sql)->fetchAll();
}

/**
 * Lấy ảnh và biến thể theo danh sách product_id để tránh N+1 query.
 */
function db_hydrate_products(array $products): array
{
    if (empty($products)) {
        return [];
    }

    $ids = array_values(array_unique(array_map(static fn(array $p): int => (int) $p['id'], $products)));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    // Categories map
    $cats = [];
    foreach (db_get_categories(false) as $c) {
        $cats[(int) $c['id']] = $c;
    }

    // Images
    $imgStmt = db()->prepare(
        "SELECT id, product_id, image_url, alt_text, is_primary, sort_order
         FROM product_images
         WHERE product_id IN ($placeholders)
         ORDER BY is_primary DESC, sort_order ASC, id ASC"
    );
    $imgStmt->execute($ids);
    $imagesByProduct = [];
    foreach ($imgStmt->fetchAll() as $img) {
        $imagesByProduct[(int) $img['product_id']][] = $img;
    }

    // Variants
    $varStmt = db()->prepare(
        "SELECT id, product_id, sku, label, weight_grams, price, compare_at_price, stock_qty, sort_order, is_active
         FROM product_variants
         WHERE product_id IN ($placeholders) AND is_active = 1
         ORDER BY sort_order ASC, price ASC, id ASC"
    );
    $varStmt->execute($ids);
    $variantsByProduct = [];
    foreach ($varStmt->fetchAll() as $v) {
        $variantsByProduct[(int) $v['product_id']][] = $v;
    }

    $result = [];
    foreach ($products as $product) {
        $pid = (int) $product['id'];
        $images = $imagesByProduct[$pid] ?? [];
        $variants = $variantsByProduct[$pid] ?? [];
        $prices = array_map(static fn(array $v): int => (int) $v['price'], $variants);
        $minPrice = $prices ? min($prices) : 0;
        $maxPrice = $prices ? max($prices) : 0;
        $comparePrices = array_values(array_filter(
            array_map(static fn(array $v): ?int => $v['compare_at_price'] !== null ? (int) $v['compare_at_price'] : null, $variants),
            static fn(?int $val): bool => $val !== null && $val > 0
        ));

        $product['category'] = $cats[(int) $product['category_id']] ?? null;
        $product['images'] = $images;
        $product['primary_image'] = $images[0]['image_url'] ?? '/uploads/products/mam-ca-linh.svg';
        $product['variants'] = $variants;
        $product['min_price'] = $minPrice;
        $product['max_price'] = $maxPrice;
        $product['has_discount'] = !empty($comparePrices) && min($comparePrices) > $minPrice;
        $product['compare_at_min'] = $product['has_discount'] ? min($comparePrices) : null;
        $product['total_stock'] = array_sum(array_map(static fn(array $v): int => (int) $v['stock_qty'], $variants));
        $product['variant_summary'] = implode(' / ', array_column($variants, 'label'));

        $result[] = $product;
    }

    return $result;
}

/**
 * Lấy toàn bộ sản phẩm đang hoạt động từ MySQL.
 */
function db_get_products(): array
{
    $stmt = db()->query(
        'SELECT id, category_id, name, slug, short_description, description,
                origin, storage_instructions, shelf_life,
                is_featured, is_bestseller, is_active, sort_order
         FROM products
         WHERE is_active = 1
         ORDER BY sort_order ASC, id ASC'
    );
    return db_hydrate_products($stmt->fetchAll());
}

/**
 * Lấy 1 sản phẩm theo slug từ MySQL.
 */
function db_find_product_by_slug(string $slug): ?array
{
    $stmt = db()->prepare(
        'SELECT id, category_id, name, slug, short_description, description,
                origin, storage_instructions, shelf_life,
                is_featured, is_bestseller, is_active, sort_order
         FROM products
         WHERE slug = :slug AND is_active = 1
         LIMIT 1'
    );
    $stmt->execute(['slug' => $slug]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $hydrated = db_hydrate_products([$row]);
    return $hydrated[0] ?? null;
}

/**
 * Lấy chi tiết đơn hàng + order_items từ MySQL theo order_code.
 */
function db_find_order_by_code(string $orderCode): ?array
{
    $stmt = db()->prepare('SELECT * FROM orders WHERE order_code = :code LIMIT 1');
    $stmt->execute(['code' => trim($orderCode)]);
    $order = $stmt->fetch();
    if (!$order) {
        return null;
    }

    $itemsStmt = db()->prepare(
        'SELECT id, order_id, product_id, variant_id, product_name, variant_label, sku, unit_price, quantity, line_total
         FROM order_items
         WHERE order_id = :order_id
         ORDER BY id ASC'
    );
    $itemsStmt->execute(['order_id' => (int) $order['id']]);
    $order['items'] = $itemsStmt->fetchAll();

    return $order;
}

/**
 * Sinh mã đơn duy nhất dạng DSCD-YYMMDD-XXXX.
 */
function generate_unique_order_code(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $datePart = date('ymd');
    $checkStmt = db()->prepare('SELECT 1 FROM orders WHERE order_code = :code LIMIT 1');

    for ($attempt = 0; $attempt < 15; $attempt++) {
        $suffix = '';
        for ($i = 0; $i < 4; $i++) {
            $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $code = "DSCD-{$datePart}-{$suffix}";
        $checkStmt->execute(['code' => $code]);
        if (!$checkStmt->fetchColumn()) {
            return $code;
        }
    }

    return 'DSCD-' . $datePart . '-' . strtoupper(bin2hex(random_bytes(2)));
}

/**
 * Slug tiếng Việt an toàn.
 */
function make_slug(string $text): string
{
    $map = [
        'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
        'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
        'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
        'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
        'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
        'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
    ];
    $s = mb_strtolower(trim($text), 'UTF-8');
    $s = strtr($s, $map);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    return trim($s, '-') ?: 'san-pham-' . time();
}

/**
 * Nhãn tiếng Việt cho trạng thái đơn hàng & thanh toán.
 */
function order_status_labels(): array
{
    return [
        'pending'   => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'packing'   => 'Đang đóng gói',
        'shipping'  => 'Đang giao hàng',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ];
}

function payment_status_labels(): array
{
    return [
        'unpaid'                 => 'Chưa thanh toán',
        'customer_reported_paid' => 'Khách báo đã CK',
        'paid'                   => 'Đã nhận tiền',
        'refunded'               => 'Đã hoàn tiền',
    ];
}
