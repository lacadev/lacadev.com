<?php

namespace App\Features\LutGrading;

use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Manages admin-uploaded overlay textures (film grain, dust/scratches, light leaks)
 * stored in `uploads/laca-overlays/` and tracked in option `laca_overlay_library` (autoload = no).
 * Every uploaded image is strictly validated and re-encoded via `wp_get_image_editor()` to strip metadata/payloads.
 */
class OverlayLibrary
{
    public const OPTION_KEY         = 'laca_overlay_library';
    public const UPLOAD_SUBDIR      = 'laca-overlays';
    public const MAX_FILE_BYTES     = 15728640; // 15 MB
    public const MIN_EDGE_PX        = 256;
    public const MAX_UPLOAD_EDGE_PX = 8000;
    public const MAX_STORED_EDGE_PX = 4000;
    public const THUMB_EDGE_PX      = 240;

    public const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public const ALLOWED_TYPES = [
        'grain',
        'dust',
        'light_leak',
        'other',
    ];

    public const ALLOWED_BLENDS = [
        'screen',
        'multiply',
        'overlay',
        'soft_light',
        'lighten',
        'darken',
    ];

    /**
     * Translatable labels for overlay categories.
     *
     * @return array<string, string>
     */
    public static function getTypeLabels(): array
    {
        return [
            'grain'      => __('Hạt phim', 'laca'),
            'dust'       => __('Bụi / xước', 'laca'),
            'light_leak' => __('Lọt sáng (Light leak)', 'laca'),
            'other'      => __('Khác', 'laca'),
        ];
    }

    /**
     * Translatable labels for blend modes.
     *
     * @return array<string, string>
     */
    public static function getBlendLabels(): array
    {
        return [
            'screen'     => __('Screen (sáng — nền đen)', 'laca'),
            'multiply'   => __('Multiply (tối — nền trắng)', 'laca'),
            'overlay'    => __('Overlay', 'laca'),
            'soft_light' => __('Soft light', 'laca'),
            'lighten'    => __('Lighten', 'laca'),
            'darken'     => __('Darken', 'laca'),
        ];
    }

    /**
     * Storage paths for uploaded overlays (`uploads/laca-overlays/`).
     *
     * @return array{dir: string, url: string}
     */
    public static function getUploadStorage(): array
    {
        $upload  = wp_upload_dir();
        $baseDir = rtrim((string) ($upload['basedir'] ?? ''), '/\\');
        $baseUrl = rtrim((string) ($upload['baseurl'] ?? ''), '/');

        return [
            'dir' => $baseDir . '/' . self::UPLOAD_SUBDIR,
            'url' => $baseUrl . '/' . self::UPLOAD_SUBDIR,
        ];
    }

    /**
     * Ensure `uploads/laca-overlays/` exists with an `index.php` directory guard.
     */
    public static function ensureUploadDir(): bool
    {
        $storage = self::getUploadStorage();
        $dir     = $storage['dir'];
        if (!is_dir($dir) && !wp_mkdir_p($dir)) {
            return false;
        }
        $indexFile = $dir . '/index.php';
        if (!is_file($indexFile)) {
            @file_put_contents($indexFile, "<?php\n// Silence is golden.\n");
        }
        return true;
    }

    /**
     * Guess overlay category from original filename.
     */
    public static function detectTypeFromFilename(string $filename): string
    {
        $lower = strtolower(basename($filename));
        if (str_contains($lower, 'leak') || str_contains($lower, 'light')) {
            return 'light_leak';
        }
        if (str_contains($lower, 'dust') || str_contains($lower, 'scratch')) {
            return 'dust';
        }
        if (str_contains($lower, 'grain') || str_contains($lower, 'noise')) {
            return 'grain';
        }
        return 'other';
    }

    /**
     * Compute average perceived luminance (0..1) of a small image (thumbnail) via GD.
     */
    public static function computeAverageLuminance(string $imagePath): float
    {
        if (!is_file($imagePath) || !function_exists('imagecreatefromstring')) {
            return 0.25;
        }
        $bytes = @file_get_contents($imagePath);
        if (!is_string($bytes) || $bytes === '') {
            return 0.25;
        }
        $im = @imagecreatefromstring($bytes);
        if ($im === false) {
            return 0.25;
        }

        $w = imagesx($im);
        $h = imagesy($im);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($im);
            return 0.25;
        }

        // Sample up to ~32x32 grid for fast, accurate average luminance
        $stepX = max(1, (int) floor($w / 32));
        $stepY = max(1, (int) floor($h / 32));
        $sum   = 0.0;
        $count = 0;

        for ($y = 0; $y < $h; $y += $stepY) {
            for ($x = 0; $x < $w; $x += $stepX) {
                $rgb = imagecolorat($im, $x, $y);
                if ($rgb === false) {
                    continue;
                }
                $r = (($rgb >> 16) & 0xFF) / 255.0;
                $g = (($rgb >> 8) & 0xFF) / 255.0;
                $b = ($rgb & 0xFF) / 255.0;
                $sum += (0.2126 * $r) + (0.7152 * $g) + (0.0722 * $b);
                $count++;
            }
        }
        imagedestroy($im);

        return $count > 0 ? ($sum / $count) : 0.25;
    }

    /**
     * Pick default blend mode based on overlay category and thumbnail average brightness.
     */
    public static function suggestBlendDefault(string $type, float $avgLuminance): string
    {
        if ($type === 'light_leak' || $type === 'grain') {
            return 'screen';
        }
        return $avgLuminance < 0.5 ? 'screen' : 'multiply';
    }

    /**
     * Read all valid uploaded overlays from `laca_overlay_library`.
     *
     * @return array<int, array{id: string, name: string, file: string, thumb_file: string, original_name: string, type: string, blend_default: string, width: int, height: int, hash: string, stored_hash: string, url: string, thumb_url: string, path: string, created_by: int, created_at: int}>
     */
    public static function getAll(): array
    {
        $raw = get_option(self::OPTION_KEY, []);
        if (!is_array($raw)) {
            return [];
        }

        $storage = self::getUploadStorage();
        $out     = [];

        foreach ($raw as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id        = isset($item['id']) && is_scalar($item['id']) ? sanitize_key((string) $item['id']) : '';
            $name      = isset($item['name']) && is_scalar($item['name']) ? sanitize_text_field((string) $item['name']) : '';
            $file      = isset($item['file']) && is_scalar($item['file']) ? basename((string) $item['file']) : '';
            $thumbFile = isset($item['thumb_file']) && is_scalar($item['thumb_file']) ? basename((string) $item['thumb_file']) : '';
            $origName  = isset($item['original_name']) && is_scalar($item['original_name'])
                ? mb_substr(trim(sanitize_text_field(basename((string) $item['original_name']))), 0, 120)
                : '';
            $type      = isset($item['type']) && is_scalar($item['type']) ? sanitize_key((string) $item['type']) : 'other';
            if (!in_array($type, self::ALLOWED_TYPES, true)) {
                $type = 'other';
            }
            $blend = isset($item['blend_default']) && is_scalar($item['blend_default']) ? sanitize_key((string) $item['blend_default']) : 'screen';
            if (!in_array($blend, self::ALLOWED_BLENDS, true)) {
                $blend = 'screen';
            }
            $width      = isset($item['width']) ? (int) $item['width'] : 0;
            $height     = isset($item['height']) ? (int) $item['height'] : 0;
            $hash       = isset($item['hash']) && is_scalar($item['hash']) ? strtolower(trim((string) $item['hash'])) : '';
            $storedHash = isset($item['stored_hash']) && is_scalar($item['stored_hash']) ? strtolower(trim((string) $item['stored_hash'])) : '';

            if ($id === '' || $name === '' || $file === '') {
                continue;
            }
            $path = $storage['dir'] . '/' . $file;
            if (!is_file($path)) {
                continue;
            }

            $thumbPath = $thumbFile !== '' ? ($storage['dir'] . '/' . $thumbFile) : '';
            $thumbUrl  = ($thumbPath !== '' && is_file($thumbPath))
                ? ($storage['url'] . '/' . rawurlencode($thumbFile))
                : ($storage['url'] . '/' . rawurlencode($file));

            $out[] = [
                'id'            => $id,
                'name'          => $name,
                'file'          => $file,
                'thumb_file'    => $thumbFile,
                'original_name' => $origName,
                'type'          => $type,
                'blend_default' => $blend,
                'width'         => $width,
                'height'        => $height,
                'hash'          => $hash,
                'stored_hash'   => $storedHash,
                'url'           => $storage['url'] . '/' . rawurlencode($file),
                'thumb_url'     => $thumbUrl,
                'path'          => $path,
                'created_by'    => isset($item['created_by']) ? (int) $item['created_by'] : 0,
                'created_at'    => isset($item['created_at']) ? (int) $item['created_at'] : 0,
            ];
        }

        return $out;
    }

    /**
     * Public REST representation `[{id, name, type, url, thumb_url, blend_default, width, height}]`.
     *
     * @return array<int, array{id: string, name: string, type: string, url: string, thumb_url: string, blend_default: string, width: int, height: int}>
     */
    public static function getPublicList(): array
    {
        $items = [];
        foreach (self::getAll() as $ov) {
            $items[] = [
                'id'            => $ov['id'],
                'name'          => $ov['name'],
                'type'          => $ov['type'],
                'url'           => $ov['url'],
                'thumb_url'     => $ov['thumb_url'],
                'blend_default' => $ov['blend_default'],
                'width'         => $ov['width'],
                'height'        => $ov['height'],
            ];
        }
        return $items;
    }

    /**
     * Find an overlay entry by ID.
     *
     * @return array<string, mixed>|null
     */
    public static function findById(string $id): ?array
    {
        $needle = sanitize_key($id);
        if ($needle === '') {
            return null;
        }
        foreach (self::getAll() as $ov) {
            if ($ov['id'] === $needle) {
                return $ov;
            }
        }
        return null;
    }

    /**
     * Check whether an overlay matching the given SHA-1 hash already exists.
     */
    public static function findDuplicateNameByHash(string $hash): ?string
    {
        $needle = strtolower(trim($hash));
        if ($needle === '') {
            return null;
        }
        foreach (self::getAll() as $ov) {
            if ($ov['hash'] !== '' && hash_equals($ov['hash'], $needle)) {
                return $ov['name'];
            }
            if ($ov['stored_hash'] !== '' && hash_equals($ov['stored_hash'], $needle)) {
                return $ov['name'];
            }
        }
        return null;
    }

    /**
     * Validate, deduplicate, re-encode via `wp_get_image_editor()`, generate 240px thumbnail,
     * and store metadata in `laca_overlay_library` (`autoload = no`).
     *
     * @return array{id: string, name: string, file: string, thumb_file: string, original_name: string, type: string, blend_default: string, width: int, height: int, hash: string, stored_hash: string, created_by: int, created_at: int}|WP_Error
     */
    public static function saveUploadedOverlay(
        string $tmpPath,
        string $originalFilename,
        string $displayName,
        string $requestedType,
        int $userId
    ) {
        if (!is_file($tmpPath) || !is_readable($tmpPath)) {
            return new WP_Error('overlay_invalid_file', __('Tệp tải lên không hợp lệ.', 'laca'));
        }

        $fileSize = (int) filesize($tmpPath);
        if ($fileSize <= 0 || $fileSize > self::MAX_FILE_BYTES) {
            return new WP_Error('overlay_too_large', __('Tệp lớp phủ phải nhỏ hơn hoặc bằng 15 MB.', 'laca'));
        }

        $cleanOrigFile = mb_substr(trim(sanitize_text_field(basename($originalFilename))), 0, 120);
        $extLower      = strtolower((string) pathinfo($cleanOrigFile, PATHINFO_EXTENSION));
        if (!in_array($extLower, ['jpg', 'jpeg', 'jpe', 'png', 'webp'], true)) {
            return new WP_Error('overlay_bad_ext', __('Chỉ chấp nhận tệp ảnh JPEG, PNG hoặc WebP.', 'laca'));
        }

        // Strict verification: real MIME via both wp_check_filetype_and_ext() and getimagesize()
        $checked = wp_check_filetype_and_ext($tmpPath, $cleanOrigFile, [
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png'          => 'image/png',
            'webp'         => 'image/webp',
        ]);
        $checkedType = is_array($checked) && !empty($checked['type']) ? (string) $checked['type'] : '';

        $imgInfo = @getimagesize($tmpPath);
        if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1]) || empty($imgInfo['mime'])) {
            return new WP_Error('overlay_not_image', __('Tệp không phải ảnh hợp lệ (JPEG/PNG/WebP).', 'laca'));
        }

        $realMime = (string) $imgInfo['mime'];
        if (!isset(self::ALLOWED_MIMES[$realMime]) || $checkedType !== $realMime) {
            return new WP_Error('overlay_mime_mismatch', __('Định dạng ảnh thực tế không khớp với đuôi tệp hoặc không được hỗ trợ.', 'laca'));
        }

        $srcW = (int) $imgInfo[0];
        $srcH = (int) $imgInfo[1];
        if (
            $srcW < self::MIN_EDGE_PX || $srcH < self::MIN_EDGE_PX
            || $srcW > self::MAX_UPLOAD_EDGE_PX || $srcH > self::MAX_UPLOAD_EDGE_PX
        ) {
            return new WP_Error(
                'overlay_bad_dimensions',
                sprintf(
                    /* translators: 1: min edge pixels, 2: max edge pixels */
                    __('Kích thước ảnh lớp phủ phải từ %1$dpx đến %2$dpx mỗi cạnh.', 'laca'),
                    self::MIN_EDGE_PX,
                    self::MAX_UPLOAD_EDGE_PX
                )
            );
        }

        // Duplicate check using SHA-1 of original upload bytes before re-encoding
        $uploadHash = sha1_file($tmpPath);
        if (!is_string($uploadHash) || $uploadHash === '') {
            return new WP_Error('overlay_hash_error', __('Không đọc được mã kiểm tra tệp ảnh.', 'laca'));
        }
        $existingName = self::findDuplicateNameByHash($uploadHash);
        if ($existingName !== null) {
            return new WP_Error(
                'overlay_duplicate',
                sprintf(
                    /* translators: %s: name of existing overlay in library */
                    __('Trùng dữ liệu với lớp phủ "%s" đã có.', 'laca'),
                    $existingName
                ),
                ['existing_name' => $existingName]
            );
        }

        if (!self::ensureUploadDir()) {
            return new WP_Error('overlay_dir_error', __('Không tạo được thư mục lưu lớp phủ trong uploads.', 'laca'));
        }

        // Re-encode via wp_get_image_editor() so raw upload is never stored directly (strips EXIF/payloads)
        if (!function_exists('wp_get_image_editor')) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
        }
        $editor = wp_get_image_editor($tmpPath);
        if (is_wp_error($editor)) {
            return new WP_Error('overlay_editor_error', __('Không thể mở và xử lý lại tệp ảnh lớp phủ.', 'laca'));
        }

        if ($srcW > self::MAX_STORED_EDGE_PX || $srcH > self::MAX_STORED_EDGE_PX) {
            $resized = $editor->resize(self::MAX_STORED_EDGE_PX, self::MAX_STORED_EDGE_PX, false);
            if (is_wp_error($resized)) {
                return new WP_Error('overlay_resize_error', __('Không thể thu nhỏ ảnh lớp phủ về giới hạn 4000px.', 'laca'));
            }
        }

        if ($realMime === 'image/jpeg' || $realMime === 'image/webp') {
            $editor->set_quality(90);
        }

        $baseSlug = remove_accents((string) pathinfo($cleanOrigFile, PATHINFO_FILENAME));
        $baseSlug = trim((string) preg_replace('/[^a-zA-Z0-9_-]/', '-', $baseSlug), '-');
        if ($baseSlug === '') {
            $baseSlug = 'overlay';
        }
        $baseSlug = substr(strtolower($baseSlug), 0, 44);

        $suffix    = strtolower(wp_generate_password(8, false, false));
        $extOut    = self::ALLOWED_MIMES[$realMime];
        $storage   = self::getUploadStorage();
        $fileBase  = $baseSlug . '-' . $suffix;
        $filename  = $fileBase . '.' . $extOut;
        $destPath  = $storage['dir'] . '/' . $filename;
        $thumbName = $fileBase . '-thumb.' . $extOut;
        $thumbPath = $storage['dir'] . '/' . $thumbName;

        $savedMain = $editor->save($destPath, $realMime);
        if (is_wp_error($savedMain) || !is_array($savedMain) || empty($savedMain['path']) || !is_file((string) $savedMain['path'])) {
            return new WP_Error('overlay_save_error', __('Không thể lưu tệp lớp phủ đã xử lý lên máy chủ.', 'laca'));
        }
        $actualMainPath = (string) $savedMain['path'];
        $actualFilename = basename($actualMainPath);
        @chmod($actualMainPath, 0644);

        $storedHash = sha1_file($actualMainPath);
        if (!is_string($storedHash)) {
            $storedHash = '';
        }

        if ($storedHash !== '') {
            $dupStored = self::findDuplicateNameByHash($storedHash);
            if ($dupStored !== null) {
                @unlink($actualMainPath);
                return new WP_Error(
                    'overlay_duplicate',
                    sprintf(
                        /* translators: %s: name of existing overlay in library */
                        __('Trùng dữ liệu với lớp phủ "%s" đã có.', 'laca'),
                        $dupStored
                    ),
                    ['existing_name' => $dupStored]
                );
            }
        }

        $finalW = isset($savedMain['width']) ? (int) $savedMain['width'] : $srcW;
        $finalH = isset($savedMain['height']) ? (int) $savedMain['height'] : $srcH;

        // Generate 240px thumbnail for admin table & modal picker grid
        $actualThumbFile = '';
        $thumbEditor     = wp_get_image_editor($actualMainPath);
        if (!is_wp_error($thumbEditor)) {
            $thumbEditor->resize(self::THUMB_EDGE_PX, self::THUMB_EDGE_PX, false);
            if ($realMime === 'image/jpeg' || $realMime === 'image/webp') {
                $thumbEditor->set_quality(85);
            }
            $savedThumb = $thumbEditor->save($thumbPath, $realMime);
            if (!is_wp_error($savedThumb) && is_array($savedThumb) && !empty($savedThumb['path']) && is_file((string) $savedThumb['path'])) {
                $actualThumbFile = basename((string) $savedThumb['path']);
                @chmod((string) $savedThumb['path'], 0644);
            }
        }

        $lumaSourcePath = $actualThumbFile !== '' ? ($storage['dir'] . '/' . $actualThumbFile) : $actualMainPath;
        $avgLuminance   = self::computeAverageLuminance($lumaSourcePath);

        $type = in_array($requestedType, self::ALLOWED_TYPES, true)
            ? $requestedType
            : self::detectTypeFromFilename($cleanOrigFile);
        $blendDefault = self::suggestBlendDefault($type, $avgLuminance);

        $cleanName = mb_substr(trim(sanitize_text_field($displayName)), 0, 80);
        if ($cleanName === '') {
            $cleanName = sanitize_text_field((string) pathinfo($cleanOrigFile, PATHINFO_FILENAME));
        }
        if ($cleanName === '') {
            $cleanName = __('Lớp phủ tuỳ chỉnh', 'laca');
        }

        $entry = [
            'id'            => 'ov_' . strtolower(wp_generate_password(10, false, false)),
            'name'          => $cleanName,
            'file'          => $actualFilename,
            'thumb_file'    => $actualThumbFile,
            'original_name' => $cleanOrigFile,
            'type'          => $type,
            'blend_default' => $blendDefault,
            'width'         => $finalW,
            'height'        => $finalH,
            'hash'          => $uploadHash,
            'stored_hash'   => $storedHash,
            'created_by'    => $userId,
            'created_at'    => time(),
        ];

        $list = get_option(self::OPTION_KEY, []);
        if (!is_array($list)) {
            $list = [];
        }
        $list[] = $entry;
        update_option(self::OPTION_KEY, array_values($list), false);

        return $entry;
    }

    /**
     * Update category (`type`) and default blend mode (`blend_default`) for an existing overlay.
     */
    public static function updateOverlayMeta(string $id, string $type, string $blendDefault): bool
    {
        $needle = sanitize_key($id);
        if (
            $needle === ''
            || !in_array($type, self::ALLOWED_TYPES, true)
            || !in_array($blendDefault, self::ALLOWED_BLENDS, true)
        ) {
            return false;
        }

        $list = get_option(self::OPTION_KEY, []);
        if (!is_array($list)) {
            return false;
        }

        $updated = false;
        foreach ($list as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $itemId = isset($item['id']) && is_scalar($item['id']) ? sanitize_key((string) $item['id']) : '';
            if ($itemId === $needle) {
                $list[$idx]['type']          = $type;
                $list[$idx]['blend_default'] = $blendDefault;
                $updated                     = true;
                break;
            }
        }

        if ($updated) {
            update_option(self::OPTION_KEY, array_values($list), false);
        }

        return $updated;
    }

    /**
     * Delete an uploaded overlay (main file + thumbnail + option entry).
     */
    public static function deleteUploadedOverlay(string $id): bool
    {
        $needle = sanitize_key($id);
        if ($needle === '') {
            return false;
        }

        $list = get_option(self::OPTION_KEY, []);
        if (!is_array($list)) {
            return false;
        }

        $storage = self::getUploadStorage();
        $realDir = realpath($storage['dir']);
        $found   = false;
        $next    = [];

        foreach ($list as $item) {
            if (!is_array($item)) {
                continue;
            }
            $itemId = isset($item['id']) && is_scalar($item['id']) ? sanitize_key((string) $item['id']) : '';
            if ($itemId === $needle) {
                $found = true;
                if ($realDir !== false) {
                    foreach (['file', 'thumb_file'] as $fileKey) {
                        $fn = isset($item[$fileKey]) && is_scalar($item[$fileKey]) ? basename((string) $item[$fileKey]) : '';
                        if ($fn === '') {
                            continue;
                        }
                        $target = realpath($storage['dir'] . '/' . $fn);
                        if ($target !== false && str_starts_with($target, $realDir . DIRECTORY_SEPARATOR) && is_file($target)) {
                            @unlink($target);
                        }
                    }
                }
                continue;
            }
            $next[] = $item;
        }

        if (!$found) {
            return false;
        }

        if ($next === []) {
            delete_option(self::OPTION_KEY);
        } else {
            update_option(self::OPTION_KEY, array_values($next), false);
        }

        return true;
    }
}
