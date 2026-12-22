<?php
declare(strict_types=1);

/**
 * Nội dung giàu (rich content) cho trang Giới thiệu / Chính sách.
 *
 * - Admin soạn thảo bằng trình soạn thảo trực quan, lưu HTML đã lọc vào
 *   store_settings.about_content / policy_content.
 * - sanitize_rich_html(): lọc XSS bằng DOMDocument theo allowlist nghiêm ngặt.
 * - render_rich_content(): tương thích ngược nội dung Markdown rút gọn cũ,
 *   thay biến động {{store_name}}... và shortcode icon {{icon:truck}}.
 *
 * Yêu cầu: includes/helpers.php đã được nạp trước (e(), format_price(),
 * app_config(), asset_url()).
 */

/** Bản đồ icon SVG whitelist (nét mảnh, viewBox 24x24, stroke currentColor). */
function rich_icon_map(): array
{
    return [
        'truck'          => '<rect x="1" y="6" width="13" height="10" rx="1"/><path d="M14 10h4l3 3v3h-7z"/><circle cx="6" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
        'shield-check'   => '<path d="M12 3l7 3v5c0 5-3.5 8-7 10-3.5-2-7-5-7-10V6z"/><path d="M9 12l2 2 4-4"/>',
        'map-pin'        => '<path d="M12 21s-7-5.5-7-11a7 7 0 0 1 14 0c0 5.5-7 11-7 11z"/><circle cx="12" cy="10" r="3"/>',
        'phone'          => '<path d="M5 4h4l2 5-2.5 1.5a12 12 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'clock'          => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'package'        => '<path d="M12 3l9 5v8l-9 5-9-5V8z"/><path d="M3 8l9 5 9-5"/><path d="M12 13v8"/>',
        'leaf'           => '<path d="M5 19C5 10 12 4 20 4c0 9-5 15-13 15"/><path d="M5 19c3-6 7-10 11-12"/>',
        'award'          => '<circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 21l5-2.5L17 21l-1.5-7"/>',
        'gift'           => '<rect x="3" y="8" width="18" height="4"/><path d="M5 12v9h14v-9"/><path d="M12 8v13"/><path d="M12 8a3 3 0 1 1 3-3c0 2-3 3-3 3z"/><path d="M12 8a3 3 0 1 0-3-3c0 2 3 3 3 3z"/>',
        'check-circle'   => '<circle cx="12" cy="12" r="9"/><path d="M8.5 12.5l2.5 2.5 4.5-5"/>',
        'info'           => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><circle cx="12" cy="8" r="0.5" fill="currentColor"/>',
        'alert-triangle' => '<path d="M12 4L2.5 20h19z"/><path d="M12 10v4"/><circle cx="12" cy="17" r="0.5" fill="currentColor"/>',
        'credit-card'    => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
        'qr-code'        => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3z"/><path d="M21 14v.01M14 21v.01M18 18h3v3h-3z"/>',
        'refresh-cw'     => '<path d="M20 12a8 8 0 1 1-2.3-5.6"/><path d="M20 3v5h-5"/>',
        'heart'          => '<path d="M12 20.5S4 15 4 9.5A4.5 4.5 0 0 1 12 7a4.5 4.5 0 0 1 8 2.5c0 5.5-8 11-8 11z"/>',
        'star'           => '<path d="M12 3.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.5 9.7l5.9-.9z"/>',
        'store'          => '<path d="M4 10v10h16V10"/><path d="M3 6l1.5-3h15L21 6c0 2-1.5 3.5-3.5 3.5S14 8 12 8s-3.5 1.5-5.5 1.5S3 8 3 6z"/><path d="M9.5 20v-6h5v6"/>',
        'message-circle' => '<path d="M21 12a8 8 0 0 1-8 8H4l2-3a8 8 0 1 1 15-5z"/>',
        'sparkles'       => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z"/>',
    ];
}

function rich_icon_svg(string $name, string $colorClass = ''): string
{
    $map = rich_icon_map();
    if (!isset($map[$name])) {
        return '';
    }
    $allowedColors = ['text-brand', 'text-accent', 'text-muted', 'text-gold'];
    $class = 'rich-icon' . (in_array($colorClass, $allowedColors, true) ? ' ' . $colorClass : '');
    return '<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . $map[$name] . '</svg>';
}

/** Class được giữ lại khi lọc HTML (whitelist theo tiền tố). */
function rich_allowed_class(string $class): bool
{
    foreach (['rich-', 'callout-', 'text-', 'bg-'] as $prefix) {
        if (str_starts_with($class, $prefix) && preg_match('/^[a-z0-9-]+$/', $class)) {
            return true;
        }
    }
    return false;
}

function rich_is_safe_url(string $url): bool
{
    $url = trim($url);
    if ($url === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
        return false;
    }
    if (preg_match('#^(https?://|tel:|mailto:)#i', $url)) {
        return true;
    }
    // Đường dẫn nội bộ tương đối: không bắt đầu bằng // và không có scheme lạ.
    return !str_starts_with($url, '//') && !preg_match('/^[a-z][a-z0-9+.-]*:/i', $url);
}

/**
 * Chuẩn hóa src ảnh: ảnh nội bộ uploads/pages/... lưu dạng tương đối,
 * khi hiển thị mới gắn asset_url() để đúng cả subfolder lẫn root domain.
 * Trả về '' nếu src không hợp lệ.
 */
function rich_normalize_image_src(string $src, bool $forDisplay): string
{
    $src = trim($src);
    if (preg_match('#(?:^|/)(uploads/pages/[A-Za-z0-9._-]+\.(?:jpg|jpeg|png|webp))$#i', $src, $m)) {
        return $forDisplay ? asset_url($m[1]) : $m[1];
    }
    if (preg_match('#^https://#i', $src) && rich_is_safe_url($src)) {
        return $src;
    }
    return '';
}

/**
 * Lọc XSS HTML giàu bằng DOMDocument theo allowlist.
 * $forDisplay=true: src ảnh nội bộ được gắn asset_url() để hiển thị;
 * false: lưu dạng tương đối uploads/pages/... vào DB.
 */
function sanitize_rich_html(string $html, bool $forDisplay = false): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }
    $allowedTags = ['p', 'br', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i', 'u', 's',
        'blockquote', 'ul', 'ol', 'li', 'hr', 'a', 'figure', 'img', 'figcaption',
        'div', 'span', 'table', 'thead', 'tbody', 'tr', 'th', 'td'];
    $dropWithChildren = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math',
        'form', 'input', 'button', 'link', 'meta', 'title', 'head', 'noscript', 'template'];

    $doc = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $doc->loadHTML(
        '<?xml encoding="UTF-8"><div id="rich-root">' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
    );
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $root = $doc->getElementById('rich-root');
    if ($root === null) {
        return '';
    }

    $clean = function (DOMNode $node) use (&$clean, $allowedTags, $dropWithChildren, $forDisplay): void {
        foreach (iterator_to_array($node->childNodes ?? []) as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);
                continue;
            }
            if ($child->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }
            $tag = strtolower($child->nodeName);
            if (in_array($tag, $dropWithChildren, true)) {
                $node->removeChild($child);
                continue;
            }
            $clean($child);
            if (!in_array($tag, $allowedTags, true)) {
                // Thẻ lạ: bỏ vỏ, giữ nội dung con đã lọc.
                while ($child->firstChild !== null) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }
            // Lọc thuộc tính theo từng thẻ.
            $keep = [];
            if ($child->hasAttributes()) {
                foreach (iterator_to_array($child->attributes) as $attr) {
                    $name = strtolower($attr->nodeName);
                    $value = $attr->nodeValue;
                    if ($name === 'class') {
                        $classes = array_filter(preg_split('/\s+/', trim($value)) ?: [], 'rich_allowed_class');
                        if ($classes !== []) {
                            $keep['class'] = implode(' ', $classes);
                        }
                    } elseif ($tag === 'a' && $name === 'href' && rich_is_safe_url($value)) {
                        $keep['href'] = trim($value);
                    } elseif ($tag === 'a' && $name === 'target' && in_array($value, ['_blank', '_self'], true)) {
                        $keep['target'] = $value;
                    } elseif ($tag === 'img' && $name === 'src') {
                        $src = rich_normalize_image_src($value, $forDisplay);
                        if ($src !== '') {
                            $keep['src'] = $src;
                        }
                    } elseif ($tag === 'img' && $name === 'alt') {
                        $keep['alt'] = $value;
                    } elseif ($tag === 'img' && in_array($name, ['width', 'height'], true) && preg_match('/^\d{1,4}$/', $value)) {
                        $keep[$name] = $value;
                    }
                }
            }
            while ($child->hasAttributes()) {
                $child->removeAttribute($child->attributes->item(0)->nodeName);
            }
            foreach ($keep as $name => $value) {
                $child->setAttribute($name, $value);
            }
            if ($tag === 'a' && ($keep['target'] ?? '') === '_blank') {
                $child->setAttribute('rel', 'noopener noreferrer');
            }
            if ($tag === 'img') {
                if (!isset($keep['src'])) {
                    $node->removeChild($child);
                    continue;
                }
                $child->setAttribute('loading', 'lazy');
                if (!isset($keep['alt'])) {
                    $child->setAttribute('alt', '');
                }
            }
        }
    };
    $clean($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    $out = trim($out);
    // Nội dung trống (chỉ thẻ rỗng) -> '' để trang dùng nội dung mặc định.
    if (trim(strip_tags($out)) === '' && !preg_match('/<(img|hr|table)\b/i', $out)) {
        return '';
    }
    return $out;
}

/** Chuyển nội dung Markdown rút gọn cũ (##, -, **chữ**) sang HTML. */
function rich_legacy_markdown_to_html(string $text): string
{
    $inline = static function (string $line): string {
        $escaped = e($line);
        return preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $escaped) ?? $escaped;
    };
    $html = [];
    foreach (preg_split('/\R{2,}/u', trim($text)) ?: [] as $block) {
        $lines = array_values(array_filter(
            array_map('trim', preg_split('/\R/u', $block) ?: []),
            static fn(string $l): bool => $l !== ''
        ));
        if ($lines === []) {
            continue;
        }
        if (str_starts_with($lines[0], '### ')) {
            $html[] = '<h3>' . $inline(substr($lines[0], 4)) . '</h3>';
            $lines = array_slice($lines, 1);
        } elseif (str_starts_with($lines[0], '## ')) {
            $html[] = '<h2>' . $inline(substr($lines[0], 3)) . '</h2>';
            $lines = array_slice($lines, 1);
        }
        if ($lines === []) {
            continue;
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

function rich_is_legacy_text(string $raw): bool
{
    return !preg_match('/<\s*(p|h2|h3|h4|ul|ol|li|div|figure|table|blockquote|strong|em|a|img|br|hr)\b/i', $raw);
}

/**
 * HTML đưa vào trình soạn thảo: đã lọc, ảnh hiển thị đúng đường dẫn,
 * nhưng giữ nguyên {{biến}} và {{icon:...}} dạng chữ để Admin sửa tiếp.
 */
function rich_content_to_editor_html(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    $html = rich_is_legacy_text($raw) ? rich_legacy_markdown_to_html($raw) : $raw;
    return sanitize_rich_html($html, true);
}

/**
 * Hiển thị nội dung trang tĩnh ngoài storefront.
 * Rỗng -> trả '' để about.php/policy.php dùng nội dung mặc định trong code.
 */
function render_rich_content(string $raw, array $cfg): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    $html = rich_is_legacy_text($raw) ? rich_legacy_markdown_to_html($raw) : $raw;
    $html = sanitize_rich_html($html, true);
    $html = strtr($html, [
        '{{store_name}}'              => e((string) ($cfg['store_name'] ?? '')),
        '{{hotline}}'                 => e((string) ($cfg['hotline'] ?? '')),
        '{{shipping_fee}}'            => e(format_price($cfg['shipping_fee_default'] ?? 0)),
        '{{free_shipping_threshold}}' => e(format_price($cfg['free_shipping_threshold'] ?? 0)),
    ]);
    $html = preg_replace_callback(
        '/\{\{icon:([a-z0-9-]+)(?::([a-z-]+))?\}\}/',
        static fn(array $m): string => rich_icon_svg($m[1], $m[2] ?? ''),
        $html
    ) ?? $html;
    return $html;
}
