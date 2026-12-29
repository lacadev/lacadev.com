<?php

namespace App\Features\LutGrading;

use WP_Error;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Manages built-in and admin-uploaded 3D LUT (.cube) files for the lacadev theme.
 */
class LutLibrary
{
    public const OPTION_KEY     = 'laca_lut_library';
    public const UPLOAD_SUBDIR  = 'laca-luts';
    public const MAX_FILE_BYTES = 6291456; // 6 MB
    public const MIN_LUT_SIZE   = 2;
    public const MAX_LUT_SIZE   = 65;

    /**
     * Static cache of built-in LUT canonical SHA-1 hashes (`hash => name`).
     *
     * @var array<string, string>|null
     */
    private static ?array $builtinHashMap = null;

    /**
     * Built-in 3D LUT presets bundled in resources/luts/*.cube (size 33).
     *
     * @return array<int, array{id: string, name: string, file: string, size: int, source: string, url: string, path: string}>
     */
    public static function getBuiltins(): array
    {
        $themeRootDir = dirname(get_stylesheet_directory());
        $themeRootUri = dirname(get_stylesheet_directory_uri());

        $defs = [
            [
                'id'   => 'builtin_warm_film',
                'name' => __('Ấm phim', 'laca'),
                'file' => 'warm-film.cube',
            ],
            [
                'id'   => 'builtin_cool_clean',
                'name' => __('Lạnh trong', 'laca'),
                'file' => 'cool-clean.cube',
            ],
            [
                'id'   => 'builtin_teal_orange',
                'name' => __('Teal & Orange', 'laca'),
                'file' => 'teal-orange.cube',
            ],
            [
                'id'   => 'builtin_faded_matte',
                'name' => __('Phai màu', 'laca'),
                'file' => 'faded-matte.cube',
            ],
            [
                'id'   => 'builtin_bw_contrast',
                'name' => __('Đen trắng tương phản', 'laca'),
                'file' => 'bw-contrast.cube',
            ],
        ];

        $out = [];
        foreach ($defs as $def) {
            $path = $themeRootDir . '/resources/luts/' . $def['file'];
            if (!is_file($path)) {
                continue;
            }
            $out[] = [
                'id'     => $def['id'],
                'name'   => $def['name'],
                'file'   => $def['file'],
                'size'   => 33,
                'source' => 'builtin',
                'url'    => $themeRootUri . '/resources/luts/' . $def['file'],
                'path'   => $path,
            ];
        }

        return $out;
    }

    /**
     * Directory info for admin-uploaded LUT files (`wp-content/uploads/laca-luts`).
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
     * Ensure uploads/laca-luts/ exists with an empty index.php guard.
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
     * Admin-uploaded LUT list from option `laca_lut_library`.
     * Lazily backfills missing `hash` values for legacy entries and persists once.
     *
     * @return array<int, array{id: string, name: string, file: string, original_name: string, hash: string, size: int, source: string, url: string, path: string, created_by: int, created_at: int}>
     */
    public static function getUploaded(): array
    {
        $raw = get_option(self::OPTION_KEY, []);
        if (!is_array($raw)) {
            return [];
        }

        $storage    = self::getUploadStorage();
        $out        = [];
        $needsSave  = false;
        $updatedRaw = $raw;

        foreach ($raw as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $id       = isset($item['id']) && is_scalar($item['id']) ? sanitize_key((string) $item['id']) : '';
            $name     = isset($item['name']) && is_scalar($item['name']) ? sanitize_text_field((string) $item['name']) : '';
            $file     = isset($item['file']) && is_scalar($item['file']) ? basename((string) $item['file']) : '';
            $origName = isset($item['original_name']) && is_scalar($item['original_name'])
                ? mb_substr(trim(sanitize_text_field(basename((string) $item['original_name']))), 0, 120)
                : '';
            $hash     = isset($item['hash']) && is_scalar($item['hash']) ? strtolower(trim((string) $item['hash'])) : '';
            $size     = isset($item['size']) ? (int) $item['size'] : 0;

            if ($id === '' || $name === '' || $file === '' || !str_ends_with(strtolower($file), '.cube')) {
                continue;
            }
            $path = $storage['dir'] . '/' . $file;
            if (!is_file($path)) {
                continue;
            }

            // Lazy hash backfill for entries saved before deduplication existed
            if ($hash === '' || preg_match('/^[a-f0-9]{40}$/', $hash) !== 1) {
                $content = @file_get_contents($path);
                if (is_string($content)) {
                    $parsed = self::parseCube($content);
                    if (!is_wp_error($parsed)) {
                        $hash = self::computeCanonicalHash($parsed);
                        $updatedRaw[$idx]['hash'] = $hash;
                        $needsSave = true;
                    }
                }
            }

            $out[] = [
                'id'            => $id,
                'name'          => $name,
                'file'          => $file,
                'original_name' => $origName,
                'hash'          => $hash,
                'size'          => $size,
                'source'        => 'upload',
                'url'           => $storage['url'] . '/' . rawurlencode($file),
                'path'          => $path,
                'created_by'    => isset($item['created_by']) ? (int) $item['created_by'] : 0,
                'created_at'    => isset($item['created_at']) ? (int) $item['created_at'] : 0,
            ];
        }

        if ($needsSave) {
            update_option(self::OPTION_KEY, array_values($updatedRaw), false);
        }

        return $out;
    }

    /**
     * All available LUTs (built-in first, then uploaded).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getAll(): array
    {
        return array_merge(self::getBuiltins(), self::getUploaded());
    }

    /**
     * Public REST representation `[{id, name, url, size, source}]`.
     *
     * @return array<int, array{id: string, name: string, url: string, size: int, source: string}>
     */
    public static function getPublicList(): array
    {
        $items = [];
        foreach (self::getAll() as $lut) {
            $items[] = [
                'id'     => (string) $lut['id'],
                'name'   => (string) $lut['name'],
                'url'    => (string) $lut['url'],
                'size'   => (int) $lut['size'],
                'source' => (string) $lut['source'],
            ];
        }
        return $items;
    }

    /**
     * Find a LUT entry by ID.
     *
     * @return array<string, mixed>|null
     */
    public static function findById(string $id): ?array
    {
        $needle = trim($id);
        if ($needle === '') {
            return null;
        }
        foreach (self::getAll() as $lut) {
            if ((string) $lut['id'] === $needle) {
                return $lut;
            }
        }
        return null;
    }

    /**
     * Strictly parse and validate an Adobe .cube 3D LUT file.
     *
     * @return array{title: string, size: int, domain_min: array{0: float, 1: float, 2: float}, domain_max: array{0: float, 1: float, 2: float}, entries: array<int, array{0: float, 1: float, 2: float}>}|WP_Error
     */
    public static function parseCube(string $text)
    {
        if ($text === '') {
            return new WP_Error('lut_empty', __('Tệp LUT trống.', 'laca'));
        }
        if (strlen($text) > self::MAX_FILE_BYTES) {
            return new WP_Error('lut_too_large', __('Tệp LUT vượt quá giới hạn 6 MB.', 'laca'));
        }
        if (str_contains($text, "\0")) {
            return new WP_Error('lut_binary', __('Tệp LUT không hợp lệ (chứa dữ liệu nhị phân).', 'laca'));
        }

        // Strip UTF-8 BOM if present
        if (str_starts_with($text, "\xEF\xBB\xBF")) {
            $text = substr($text, 3);
        }

        $floatRx     = '[+-]?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?';
        $tripleRx    = '/^(' . $floatRx . ')\s+(' . $floatRx . ')\s+(' . $floatRx . ')$/';
        $domainMinRx = '/^DOMAIN_MIN\s+(' . $floatRx . ')\s+(' . $floatRx . ')\s+(' . $floatRx . ')$/i';
        $domainMaxRx = '/^DOMAIN_MAX\s+(' . $floatRx . ')\s+(' . $floatRx . ')\s+(' . $floatRx . ')$/i';

        $title     = '';
        $size      = 0;
        $domainMin = [0.0, 0.0, 0.0];
        $domainMax = [1.0, 1.0, 1.0];
        $entries   = [];

        $lines = preg_split('/\r\n|\r|\n/', $text);
        if (!is_array($lines)) {
            return new WP_Error('lut_parse_error', __('Không thể đọc nội dung tệp LUT.', 'laca'));
        }

        foreach ($lines as $idx => $rawLine) {
            $line = trim($rawLine);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (preg_match('/^LUT_1D_SIZE\b/i', $line) === 1) {
                return new WP_Error('lut_1d_unsupported', __('Chỉ hỗ trợ LUT 3D (không hỗ trợ LUT_1D_SIZE).', 'laca'));
            }

            if (preg_match('/^TITLE(?:\s+(.*))?$/i', $line, $m) === 1) {
                $rawTitle = isset($m[1]) ? trim($m[1]) : '';
                if (strlen($rawTitle) >= 2 && $rawTitle[0] === '"' && $rawTitle[strlen($rawTitle) - 1] === '"') {
                    $rawTitle = substr($rawTitle, 1, -1);
                }
                if (preg_match('/[\x00-\x1F\x7F<>]/', $rawTitle) === 1) {
                    return new WP_Error('lut_invalid_title', __('Dòng TITLE trong tệp LUT chứa ký tự không hợp lệ.', 'laca'));
                }
                $title = mb_substr(sanitize_text_field($rawTitle), 0, 120);
                continue;
            }

            if (preg_match('/^LUT_3D_SIZE\s+(\d+)$/i', $line, $m) === 1) {
                if ($size !== 0) {
                    return new WP_Error('lut_duplicate_size', __('Tệp LUT khai báo LUT_3D_SIZE nhiều hơn 1 lần.', 'laca'));
                }
                $n = (int) $m[1];
                if ($n < self::MIN_LUT_SIZE || $n > self::MAX_LUT_SIZE) {
                    return new WP_Error(
                        'lut_invalid_size',
                        sprintf(
                            /* translators: 1: minimum LUT size, 2: maximum LUT size */
                            __('Kích thước LUT_3D_SIZE phải nằm trong khoảng %1$d–%2$d.', 'laca'),
                            self::MIN_LUT_SIZE,
                            self::MAX_LUT_SIZE
                        )
                    );
                }
                $size = $n;
                continue;
            }

            if (preg_match($domainMinRx, $line, $m) === 1) {
                $vals = [(float) $m[1], (float) $m[2], (float) $m[3]];
                if (!is_finite($vals[0]) || !is_finite($vals[1]) || !is_finite($vals[2])) {
                    return new WP_Error('lut_invalid_domain', __('Giá trị DOMAIN_MIN không hợp lệ.', 'laca'));
                }
                $domainMin = $vals;
                continue;
            }

            if (preg_match($domainMaxRx, $line, $m) === 1) {
                $vals = [(float) $m[1], (float) $m[2], (float) $m[3]];
                if (!is_finite($vals[0]) || !is_finite($vals[1]) || !is_finite($vals[2])) {
                    return new WP_Error('lut_invalid_domain', __('Giá trị DOMAIN_MAX không hợp lệ.', 'laca'));
                }
                $domainMax = $vals;
                continue;
            }

            if (preg_match($tripleRx, $line, $m) === 1) {
                $r = (float) $m[1];
                $g = (float) $m[2];
                $b = (float) $m[3];
                if (!is_finite($r) || !is_finite($g) || !is_finite($b)) {
                    return new WP_Error('lut_invalid_number', __('Dữ liệu LUT chứa số không hợp lệ.', 'laca'));
                }
                $entries[] = [$r, $g, $b];
                if ($size > 0 && count($entries) > ($size * $size * $size)) {
                    return new WP_Error('lut_row_mismatch', __('Số dòng dữ liệu trong tệp LUT vượt quá kích thước n³.', 'laca'));
                }
                continue;
            }

            return new WP_Error(
                'lut_invalid_line',
                sprintf(
                    /* translators: %d: 1-based line number in .cube file */
                    __('Tệp LUT chứa dòng không hợp lệ tại dòng %d.', 'laca'),
                    $idx + 1
                )
            );
        }

        if ($size < self::MIN_LUT_SIZE || $size > self::MAX_LUT_SIZE) {
            return new WP_Error('lut_missing_size', __('Tệp LUT thiếu khai báo LUT_3D_SIZE hợp lệ.', 'laca'));
        }

        for ($c = 0; $c < 3; $c++) {
            if ($domainMax[$c] <= $domainMin[$c]) {
                return new WP_Error('lut_invalid_domain', __('DOMAIN_MAX phải lớn hơn DOMAIN_MIN.', 'laca'));
            }
        }

        $expected = $size * $size * $size;
        if (count($entries) !== $expected) {
            return new WP_Error(
                'lut_row_mismatch',
                sprintf(
                    /* translators: 1: actual row count, 2: expected row count */
                    __('Số dòng dữ liệu LUT không khớp (%1$d / %2$d).', 'laca'),
                    count($entries),
                    $expected
                )
            );
        }

        return [
            'title'      => $title,
            'size'       => $size,
            'domain_min' => $domainMin,
            'domain_max' => $domainMax,
            'entries'    => $entries,
        ];
    }

    /**
     * Build canonical data body (size + domain + float rows only, excluding comments and TITLE)
     * so identical LUTs with different titles/comments produce the same hash.
     *
     * @param array{title: string, size: int, domain_min: array{0: float, 1: float, 2: float}, domain_max: array{0: float, 1: float, 2: float}, entries: array<int, array{0: float, 1: float, 2: float}>} $parsed
     */
    public static function serializeCanonicalData(array $parsed): string
    {
        $lines = [
            'LUT_3D_SIZE ' . $parsed['size'],
            sprintf(
                'DOMAIN_MIN %.6F %.6F %.6F',
                $parsed['domain_min'][0],
                $parsed['domain_min'][1],
                $parsed['domain_min'][2]
            ),
            sprintf(
                'DOMAIN_MAX %.6F %.6F %.6F',
                $parsed['domain_max'][0],
                $parsed['domain_max'][1],
                $parsed['domain_max'][2]
            ),
        ];

        foreach ($parsed['entries'] as $rgb) {
            $lines[] = sprintf('%.6F %.6F %.6F', $rgb[0], $rgb[1], $rgb[2]);
        }

        return implode("\n", $lines) . "\n";
    }

    /**
     * Compute SHA-1 hash over canonical LUT data (ignoring TITLE and comments).
     *
     * @param array{title: string, size: int, domain_min: array{0: float, 1: float, 2: float}, domain_max: array{0: float, 1: float, 2: float}, entries: array<int, array{0: float, 1: float, 2: float}>} $parsed
     */
    public static function computeCanonicalHash(array $parsed): string
    {
        return sha1(self::serializeCanonicalData($parsed));
    }

    /**
     * Lazily compute & cache canonical hashes for the 5 built-in theme LUTs.
     *
     * @return array<string, string> hash => built-in display name
     */
    private static function getBuiltinHashMap(): array
    {
        if (self::$builtinHashMap !== null) {
            return self::$builtinHashMap;
        }

        $map = [];
        foreach (self::getBuiltins() as $lut) {
            $raw = @file_get_contents($lut['path']);
            if (!is_string($raw)) {
                continue;
            }
            $parsed = self::parseCube($raw);
            if (!is_wp_error($parsed)) {
                $map[self::computeCanonicalHash($parsed)] = $lut['name'];
            }
        }

        self::$builtinHashMap = $map;
        return $map;
    }

    /**
     * Find an existing LUT (built-in or uploaded) matching the given canonical hash.
     */
    public static function findDuplicateNameByHash(string $hash): ?string
    {
        if ($hash === '') {
            return null;
        }

        $builtinMap = self::getBuiltinHashMap();
        if (isset($builtinMap[$hash])) {
            return $builtinMap[$hash];
        }

        foreach (self::getUploaded() as $item) {
            if ($item['hash'] !== '' && hash_equals($item['hash'], $hash)) {
                return $item['name'];
            }
        }

        return null;
    }

    /**
     * Serialize validated parsed LUT back into a clean normalized .cube file.
     *
     * @param array{title: string, size: int, domain_min: array{0: float, 1: float, 2: float}, domain_max: array{0: float, 1: float, 2: float}, entries: array<int, array{0: float, 1: float, 2: float}>} $parsed
     */
    public static function serializeCube(array $parsed, string $displayName = ''): string
    {
        $title = $displayName !== '' ? $displayName : $parsed['title'];
        $title = str_replace(['"', "\r", "\n"], '', sanitize_text_field($title));

        $header = ['# Normalized by LacaDev LutLibrary'];
        if ($title !== '') {
            $header[] = 'TITLE "' . $title . '"';
        }

        return implode("\n", $header) . "\n" . self::serializeCanonicalData($parsed);
    }

    /**
     * Parse, deduplicate, normalize, persist an admin-uploaded .cube file and record it in `laca_lut_library`.
     *
     * @return array{id: string, name: string, file: string, original_name: string, hash: string, size: int, created_by: int, created_at: int}|WP_Error
     */
    public static function saveUploadedLut(string $displayName, string $rawContent, string $originalFilename, int $userId)
    {
        $parsed = self::parseCube($rawContent);
        if (is_wp_error($parsed)) {
            return $parsed;
        }

        $hash         = self::computeCanonicalHash($parsed);
        $existingName = self::findDuplicateNameByHash($hash);
        if ($existingName !== null) {
            return new WP_Error(
                'lut_duplicate',
                sprintf(
                    /* translators: %s: name of existing LUT in library */
                    __('Trùng dữ liệu với LUT "%s" đã có.', 'laca'),
                    $existingName
                ),
                ['existing_name' => $existingName]
            );
        }

        $cleanOrigFile = mb_substr(trim(sanitize_text_field(basename($originalFilename))), 0, 120);
        $cleanName     = mb_substr(trim(sanitize_text_field($displayName)), 0, 80);
        if ($cleanName === '') {
            $cleanName = $parsed['title'] !== '' ? $parsed['title'] : sanitize_text_field((string) pathinfo($cleanOrigFile, PATHINFO_FILENAME));
        }
        if ($cleanName === '') {
            $cleanName = __('LUT tuỳ chỉnh', 'laca');
        }

        if (!self::ensureUploadDir()) {
            return new WP_Error('lut_dir_error', __('Không tạo được thư mục lưu LUT trong uploads.', 'laca'));
        }

        $baseSlug = remove_accents((string) pathinfo($cleanOrigFile, PATHINFO_FILENAME));
        $baseSlug = trim((string) preg_replace('/[^a-zA-Z0-9_-]/', '-', $baseSlug), '-');
        if ($baseSlug === '') {
            $baseSlug = 'lut';
        }
        $baseSlug = substr(strtolower($baseSlug), 0, 48);

        $suffix   = strtolower(wp_generate_password(8, false, false));
        $filename = $baseSlug . '-' . $suffix . '.cube';
        $storage  = self::getUploadStorage();
        $destPath = $storage['dir'] . '/' . $filename;

        $normalized = self::serializeCube($parsed, $cleanName);
        if (file_put_contents($destPath, $normalized, LOCK_EX) === false) {
            return new WP_Error('lut_write_error', __('Không ghi được tệp LUT lên máy chủ.', 'laca'));
        }
        @chmod($destPath, 0644);

        $entry = [
            'id'            => 'u_' . strtolower(wp_generate_password(10, false, false)),
            'name'          => $cleanName,
            'file'          => $filename,
            'original_name' => $cleanOrigFile,
            'hash'          => $hash,
            'size'          => $parsed['size'],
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
     * Delete an admin-uploaded LUT (both file in uploads/laca-luts/ and option entry).
     */
    public static function deleteUploadedLut(string $id): bool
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
                $file  = isset($item['file']) && is_scalar($item['file']) ? basename((string) $item['file']) : '';
                if ($file !== '' && $realDir !== false) {
                    $target = realpath($storage['dir'] . '/' . $file);
                    if ($target !== false && str_starts_with($target, $realDir . DIRECTORY_SEPARATOR) && is_file($target)) {
                        @unlink($target);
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
