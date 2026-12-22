<?php
declare(strict_types=1);

/**
 * AJAX nội bộ cho trình soạn thảo trang tĩnh (Admin > Cài đặt):
 *  - POST   : tải ảnh mới lên uploads/pages/ (jpg/png/webp, tối đa 3MB)
 *  - GET    : liệt kê ảnh đã có trong uploads/pages/ để chọn lại
 *  - DELETE : xóa một ảnh (kèm CSRF token)
 * Bắt buộc đăng nhập Admin; POST/DELETE bắt buộc CSRF.
 */

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');
if (!is_admin_logged_in()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Chưa đăng nhập Admin.'], JSON_UNESCAPED_UNICODE);
    exit;
}

const PAGE_IMAGE_MAX_BYTES = 3 * 1024 * 1024;
const PAGE_IMAGE_MIME_EXT = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

function page_image_dir(): string
{
    $dir = dirname(__DIR__) . '/uploads/pages';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

function page_image_json(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function page_image_payload(string $fileName): array
{
    return [
        'name' => $fileName,
        'path' => 'uploads/pages/' . $fileName,
        'url'  => asset_url('uploads/pages/' . $fileName),
    ];
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$dir = page_image_dir();

if ($method === 'GET') {
    $images = [];
    foreach (scandir($dir) ?: [] as $file) {
        if (preg_match('/^[A-Za-z0-9._-]+\.(?:jpg|jpeg|png|webp)$/i', $file) && is_file($dir . '/' . $file)) {
            $images[] = page_image_payload($file) + ['mtime' => (int) filemtime($dir . '/' . $file)];
        }
    }
    usort($images, static fn(array $a, array $b): int => $b['mtime'] <=> $a['mtime']);
    page_image_json(['ok' => true, 'images' => $images]);
}

if ($method === 'POST') {
    if (!verify_csrf()) {
        page_image_json(['ok' => false, 'error' => 'Phiên làm việc hết hạn (CSRF). Vui lòng tải lại trang.'], 403);
    }
    $file = $_FILES['image'] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        page_image_json(['ok' => false, 'error' => 'Chưa nhận được file ảnh.'], 422);
    }
    if ((int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > PAGE_IMAGE_MAX_BYTES) {
        page_image_json(['ok' => false, 'error' => 'Ảnh tối đa 3MB.'], 422);
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        page_image_json(['ok' => false, 'error' => 'File tải lên không hợp lệ.'], 422);
    }
    // Kiểm tra kiểu thật: finfo + getimagesize phải khớp nhau, chỉ jpg/png/webp.
    // SVG/PHP/file giả đuôi bị từ chối tuyệt đối.
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp) ?: '';
    $imageInfo = getimagesize($tmp);
    $imageMime = is_array($imageInfo) ? (string) ($imageInfo['mime'] ?? '') : '';
    if (!isset(PAGE_IMAGE_MIME_EXT[$mime]) || $imageMime !== $mime) {
        page_image_json(['ok' => false, 'error' => 'Chỉ chấp nhận ảnh JPG, PNG hoặc WebP thật.'], 422);
    }
    $fileName = 'page-' . date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.' . PAGE_IMAGE_MIME_EXT[$mime];
    if (!move_uploaded_file($tmp, $dir . '/' . $fileName)) {
        page_image_json(['ok' => false, 'error' => 'Không lưu được ảnh. Kiểm tra quyền ghi thư mục uploads/pages/.'], 500);
    }
    page_image_json(['ok' => true, 'image' => page_image_payload($fileName)]);
}

if ($method === 'DELETE') {
    $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!verify_csrf($token !== '' ? $token : null)) {
        page_image_json(['ok' => false, 'error' => 'Phiên làm việc hết hạn (CSRF). Vui lòng tải lại trang.'], 403);
    }
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw ?: '', true);
    $name = basename((string) (is_array($payload) ? ($payload['name'] ?? '') : ''));
    if ($name === '' || !preg_match('/^[A-Za-z0-9._-]+\.(?:jpg|jpeg|png|webp)$/i', $name)) {
        page_image_json(['ok' => false, 'error' => 'Tên ảnh không hợp lệ.'], 422);
    }
    $realDir = realpath($dir);
    $realFile = realpath($dir . '/' . $name);
    if ($realDir === false || $realFile === false || !str_starts_with($realFile, $realDir . DIRECTORY_SEPARATOR)) {
        page_image_json(['ok' => false, 'error' => 'Không tìm thấy ảnh.'], 404);
    }
    if (!unlink($realFile)) {
        page_image_json(['ok' => false, 'error' => 'Không xóa được ảnh.'], 500);
    }
    page_image_json(['ok' => true]);
}

page_image_json(['ok' => false, 'error' => 'Method Not Allowed'], 405);
