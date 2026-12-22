<?php
declare(strict_types=1);

require_once __DIR__ . '/repository.php';

/**
 * Kiểm tra kết nối MySQL có sẵn sàng chưa (cache trong 1 request).
 */
function is_db_available(): bool
{
    static $available = null;
    if ($available !== null) {
        return $available;
    }
    try {
        db()->query('SELECT 1 FROM categories LIMIT 1');
        $available = true;
    } catch (Throwable $e) {
        $available = false;
    }
    return $available;
}

/**
 * Escape HTML an toàn chống XSS.
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Hiển thị nội dung trang tĩnh (Giới thiệu / Chính sách) nhập từ Admin.
 * Định dạng đơn giản, an toàn (mọi HTML người nhập đều bị escape):
 *   - Dòng trống ngăn cách đoạn văn
 *   - Dòng bắt đầu bằng "## " là tiêu đề mục
 *   - Dòng bắt đầu bằng "- " là gạch đầu dòng
 *   - **chữ** là in đậm
 * Biến thay thế lấy từ app_config(): {{store_name}}, {{hotline}},
 * {{shipping_fee}}, {{free_shipping_threshold}}.
 */
function render_static_content(string $text): string
{
    $cfg = app_config();
    $text = strtr($text, [
        '{{store_name}}'              => (string) $cfg['store_name'],
        '{{hotline}}'                 => (string) $cfg['hotline'],
        '{{shipping_fee}}'            => format_price($cfg['shipping_fee_default']),
        '{{free_shipping_threshold}}' => format_price($cfg['free_shipping_threshold']),
    ]);

    $inline = static function (string $line): string {
        $escaped = e($line);
        return preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $escaped) ?? $escaped;
    };

    $html = [];
    foreach (preg_split('/\R{2,}/u', trim($text)) ?: [] as $block) {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $block) ?: []), static fn(string $l): bool => $l !== ''));
        if ($lines === []) {
            continue;
        }
        if (str_starts_with($lines[0], '## ')) {
            $html[] = '<h2>' . $inline(substr($lines[0], 3)) . '</h2>';
            $lines = array_slice($lines, 1);
            if ($lines === []) {
                continue;
            }
        }
        $isList = true;
        foreach ($lines as $line) {
            if (!str_starts_with($line, '- ')) {
                $isList = false;
                break;
            }
        }
        if ($isList) {
            $items = array_map(static fn(string $l): string => '<li>' . $inline(substr($l, 2)) . '</li>', $lines);
            $html[] = '<ul>' . implode('', $items) . '</ul>';
        } else {
            $html[] = '<p>' . implode('<br>', array_map($inline, $lines)) . '</p>';
        }
    }
    return implode("\n", $html);
}

/**
 * Định dạng tiền tệ chuẩn Việt Nam: 85.000đ
 */
function format_price(int|float|null $amount): string
{
    return number_format((float) ($amount ?? 0), 0, ',', '.') . 'đ';
}

/**
 * Tính base path linh hoạt cho XAMPP (/chaudoc_food) hoặc php -S localhost:8000 ('').
 */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = rtrim(dirname($scriptName), '/');
    if (str_ends_with($dir, '/admin')) {
        $dir = substr($dir, 0, -6);
    } elseif (str_ends_with($dir, '/api')) {
        $dir = substr($dir, 0, -4);
    }
    $dir = rtrim($dir, '/');
    $base = ($dir === '' || $dir === '.') ? '' : $dir;
    return $base;
}

/**
 * Tạo URL nội bộ an toàn theo base path.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    $base = base_path();
    if ($clean === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $clean;
}

/**
 * URL cho file tĩnh local (CSS/JS/ảnh) kèm ?v=<thời gian sửa file> để
 * trình duyệt tự tải bản mới sau mỗi lần cập nhật source, tránh dính
 * cache CSS/JS cũ (ví dụ markup slider mới nhưng CSS vẫn là bản cũ).
 * File không tồn tại hoặc đường dẫn ngoài (http...) thì giữ nguyên URL.
 */
function asset_url(string $path): string
{
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $clean = ltrim($path, '/');
    $url = url($clean);
    if (str_contains($clean, '?')) {
        return $url;
    }
    $file = dirname(__DIR__) . '/' . $clean;
    if (is_file($file)) {
        $version = filemtime($file);
        if ($version !== false) {
            $url .= '?v=' . $version;
        }
    }
    return $url;
}

/**
 * Đường dẫn ảnh hero đã tải lên trong admin (rỗng nếu đang dùng ảnh mặc định).
 * Chỉ chấp nhận file nằm trong /uploads/hero/ để tránh giá trị lạ trong DB.
 */
function hero_image_path(): string
{
    $path = trim((string) (app_config()['hero_image'] ?? ''));
    if ($path === '' || !preg_match('#^/uploads/hero/[A-Za-z0-9._-]+$#', $path)) {
        return '';
    }
    return is_file(dirname(__DIR__) . $path) ? $path : '';
}

/**
 * URL ảnh hero trang chủ: ưu tiên ảnh tải lên trong admin,
 * chưa có hoặc file đã bị xóa thì dùng ảnh mặc định đi kèm source.
 */
function hero_image_url(): string
{
    $path = hero_image_path();
    return asset_url($path !== '' ? ltrim($path, '/') : 'assets/images/hero-banner.svg');
}

/**
 * Danh sách ảnh slide banner đang hiển thị (quản lý tại Admin > Banner).
 * Trả về mảng rỗng nếu chưa có slide, bảng chưa được tạo hoặc DB chưa sẵn sàng;
 * khi đó trang chủ tự dùng ảnh hero đơn hero_image_url().
 */
function get_hero_slides(): array
{
    if (!is_db_available()) {
        return [];
    }
    try {
        $rows = db()->query(
            'SELECT id, image_url, alt_text FROM hero_slides
             WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
        )->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
    $slides = [];
    foreach ($rows as $row) {
        $path = trim((string) ($row['image_url'] ?? ''));
        if (!preg_match('#^/uploads/hero/[A-Za-z0-9._-]+$#', $path)) {
            continue;
        }
        if (!is_file(dirname(__DIR__) . $path)) {
            continue;
        }
        $slides[] = [
            'id' => (int) $row['id'],
            'image_url' => $path,
            'url' => asset_url(ltrim($path, '/')),
            'alt_text' => trim((string) ($row['alt_text'] ?? '')) ?: (app_config()['store_name'] . ' — ' . app_config()['store_tagline']),
        ];
    }
    return $slides;
}

/**
 * Lấy mảng config cửa hàng (ưu tiên `store_settings` trong MySQL).
 */
function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $config = is_db_available() ? db_store_settings() : require __DIR__ . '/../config/app.php';
    }
    return $config;
}

/**
 * Fallback mock data nếu chưa import schema_and_seed.sql vào MySQL.
 */
function mock_data(): array
{
    static $data = null;
    if ($data === null) {
        $data = require __DIR__ . '/../data/mock_data.php';
    }
    return $data;
}

/**
 * Lấy danh sách danh mục đang hoạt động (ưu tiên MySQL).
 */
function get_categories(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    if (is_db_available()) {
        $cache = db_get_categories(true);
        return $cache;
    }

    $categories = array_filter(
        mock_data()['categories'],
        static fn(array $c): bool => (int) $c['is_active'] === 1
    );
    usort($categories, static fn(array $a, array $b): int => (int) $a['sort_order'] <=> (int) $b['sort_order']);
    $cache = array_values($categories);
    return $cache;
}

function find_category_by_id(int $id): ?array
{
    foreach (get_categories() as $category) {
        if ((int) $category['id'] === $id) {
            return $category;
        }
    }
    return null;
}

function find_category_by_slug(string $slug): ?array
{
    foreach (get_categories() as $category) {
        if ($category['slug'] === $slug) {
            return $category;
        }
    }
    return null;
}

/**
 * Hydrate mock product (chỉ dùng khi DB chưa sẵn sàng).
 */
function hydrate_product(array $product): array
{
    $data = mock_data();
    $productId = (int) $product['id'];

    $images = array_values(array_filter(
        $data['product_images'],
        static fn(array $img): bool => (int) $img['product_id'] === $productId
    ));
    usort($images, static function (array $a, array $b): int {
        if ((int) $a['is_primary'] !== (int) $b['is_primary']) {
            return (int) $b['is_primary'] <=> (int) $a['is_primary'];
        }
        return (int) $a['sort_order'] <=> (int) $b['sort_order'];
    });

    $variants = array_values(array_filter(
        $data['product_variants'],
        static fn(array $v): bool => (int) $v['product_id'] === $productId && (int) $v['is_active'] === 1
    ));
    usort($variants, static fn(array $a, array $b): int => (int) $a['sort_order'] <=> (int) $b['sort_order']);

    $prices = array_column($variants, 'price');
    $minPrice = $prices ? min($prices) : 0;
    $maxPrice = $prices ? max($prices) : 0;
    $comparePrices = array_values(array_filter(
        array_column($variants, 'compare_at_price'),
        static fn($val): bool => $val !== null && (int) $val > 0
    ));
    $totalStock = array_sum(array_map(static fn(array $v): int => (int) $v['stock_qty'], $variants));

    $product['category'] = find_category_by_id((int) $product['category_id']);
    $product['images'] = $images;
    $product['primary_image'] = $images[0]['image_url'] ?? '/uploads/products/mam-ca-linh.svg';
    $product['variants'] = $variants;
    $product['min_price'] = (int) $minPrice;
    $product['max_price'] = (int) $maxPrice;
    $product['has_discount'] = !empty($comparePrices) && min($comparePrices) > $minPrice;
    $product['compare_at_min'] = $product['has_discount'] ? (int) min($comparePrices) : null;
    $product['total_stock'] = $totalStock;
    $product['variant_summary'] = implode(' / ', array_column($variants, 'label'));

    return $product;
}

/**
 * Lấy tất cả sản phẩm đang hoạt động (ưu tiên MySQL).
 */
function get_products(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    if (is_db_available()) {
        $cache = db_get_products();
        return $cache;
    }

    $products = array_filter(
        mock_data()['products'],
        static fn(array $p): bool => (int) $p['is_active'] === 1
    );
    usort($products, static fn(array $a, array $b): int => (int) $a['sort_order'] <=> (int) $b['sort_order']);
    $cache = array_values(array_map('hydrate_product', $products));
    return $cache;
}

function find_product_by_slug(string $slug): ?array
{
    if (is_db_available()) {
        return db_find_product_by_slug($slug);
    }

    foreach (get_products() as $product) {
        if ($product['slug'] === $slug) {
            return $product;
        }
    }
    return null;
}

function count_products_by_category(int $categoryId): int
{
    $count = 0;
    foreach (get_products() as $product) {
        if ((int) $product['category_id'] === $categoryId) {
            $count++;
        }
    }
    return $count;
}

function normalize_search_text(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $map = [
        'à' => 'a', 'á' => 'a', 'ạ' => 'a', 'ả' => 'a', 'ã' => 'a',
        'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ậ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a',
        'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ặ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a',
        'è' => 'e', 'é' => 'e', 'ẹ' => 'e', 'ẻ' => 'e', 'ẽ' => 'e',
        'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ệ' => 'e', 'ể' => 'e', 'ễ' => 'e',
        'ì' => 'i', 'í' => 'i', 'ị' => 'i', 'ỉ' => 'i', 'ĩ' => 'i',
        'ò' => 'o', 'ó' => 'o', 'ọ' => 'o', 'ỏ' => 'o', 'õ' => 'o',
        'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ộ' => 'o', 'ổ' => 'o', 'ỗ' => 'o',
        'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ợ' => 'o', 'ở' => 'o', 'ỡ' => 'o',
        'ù' => 'u', 'ú' => 'u', 'ụ' => 'u', 'ủ' => 'u', 'ũ' => 'u',
        'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ự' => 'u', 'ử' => 'u', 'ữ' => 'u',
        'ỳ' => 'y', 'ý' => 'y', 'ỵ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y',
        'đ' => 'd',
    ];
    return strtr($text, $map);
}

function query_products(?string $categorySlug = null, ?string $keyword = null, string $sort = 'featured'): array
{
    $items = get_products();

    if ($categorySlug !== null && $categorySlug !== '') {
        $items = array_values(array_filter(
            $items,
            static fn(array $p): bool => ($p['category']['slug'] ?? '') === $categorySlug
        ));
    }

    if ($keyword !== null && trim($keyword) !== '') {
        $needle = normalize_search_text($keyword);
        $items = array_values(array_filter(
            $items,
            static function (array $p) use ($needle): bool {
                $haystack = normalize_search_text(
                    $p['name'] . ' ' . ($p['short_description'] ?? '') . ' ' . ($p['category']['name'] ?? '')
                );
                return str_contains($haystack, $needle);
            }
        ));
    }

    usort($items, static function (array $a, array $b) use ($sort): int {
        return match ($sort) {
            'bestseller' => ((int) $b['is_bestseller'] <=> (int) $a['is_bestseller']) ?: ((int) $a['sort_order'] <=> (int) $b['sort_order']),
            'price_asc'  => ($a['min_price'] <=> $b['min_price']) ?: ((int) $a['sort_order'] <=> (int) $b['sort_order']),
            'price_desc' => ($b['min_price'] <=> $a['min_price']) ?: ((int) $a['sort_order'] <=> (int) $b['sort_order']),
            default      => ((int) $b['is_featured'] <=> (int) $a['is_featured']) ?: ((int) $a['sort_order'] <=> (int) $b['sort_order']),
        };
    });

    return $items;
}

function calculate_shipping_fee(int $subtotal): int
{
    $config = app_config();
    if ($subtotal <= 0 || $subtotal >= (int) $config['free_shipping_threshold']) {
        return 0;
    }
    return (int) $config['shipping_fee_default'];
}

function zalo_link(string $message = ''): string
{
    $phone = app_config()['zalo_phone'];
    $base = 'https://zalo.me/' . rawurlencode($phone);
    if ($message === '') {
        return $base;
    }
    return $base . '?text=' . rawurlencode($message);
}
