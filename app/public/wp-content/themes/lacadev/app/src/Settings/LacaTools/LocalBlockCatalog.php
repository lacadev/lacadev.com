<?php

namespace App\Settings\LacaTools;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * LocalBlockCatalog
 *
 * Đọc danh mục Gutenberg block (opt-in qua `laca.catalog === true` trong `block.json`)
 * trực tiếp từ thư mục trên đĩa của Hub — thay thế cho nguồn remote `clients.lacadev.com`.
 *
 * Trả về định dạng JSON trùng 1-1 với `App\Settings\BlockCatalogProvider` (parent theme)
 * để site khách hàng và `BlockCatalogHub` / `BlockSyncSender` không cần đổi giao thức.
 */
class LocalBlockCatalog
{
    private const MAX_PREVIEW_BYTES = 524288; // 512 KB

    /**
     * Xác định danh sách thư mục nguồn chứa Gutenberg block theo thứ tự ưu tiên:
     * 1. Hằng `LACA_BLOCK_LIBRARY_DIR` (nếu khai báo và tồn tại).
     * 2. `WP_CONTENT_DIR . '/laca-block-library'` (bản build CI deploy lên production).
     * 3. Thư mục `block-gutenberg` của parent + child mẫu trong `themes/` (local dev).
     *
     * Toàn bộ kết quả đi qua filter `laca_block_library_dirs`.
     *
     * @return string[]
     */
    public function resolveSourceDirs(): array
    {
        $dirs = [];

        if (defined('LACA_BLOCK_LIBRARY_DIR') && is_string(LACA_BLOCK_LIBRARY_DIR) && LACA_BLOCK_LIBRARY_DIR !== '') {
            if (is_dir(LACA_BLOCK_LIBRARY_DIR)) {
                $dirs[] = rtrim(LACA_BLOCK_LIBRARY_DIR, '/\\');
            }
        }

        if (empty($dirs) && defined('WP_CONTENT_DIR')) {
            $prodLibrary = rtrim(WP_CONTENT_DIR, '/\\') . '/laca-block-library';
            if (is_dir($prodLibrary)) {
                $dirs[] = $prodLibrary;
            }
        }

        if (empty($dirs) && function_exists('get_theme_root')) {
            $themeRoot = rtrim((string) get_theme_root(), '/\\');
            $parentDir = $themeRoot . '/lacadev-client/block-gutenberg';
            $childDir  = $themeRoot . '/lacadev-client-child/block-gutenberg';

            if (is_dir($parentDir)) {
                $dirs[] = $parentDir;
            }
            if (is_dir($childDir) && $childDir !== $parentDir) {
                $dirs[] = $childDir;
            }
        }

        $filtered = apply_filters('laca_block_library_dirs', $dirs);
        if (!is_array($filtered)) {
            $filtered = $dirs;
        }

        $valid = [];
        foreach ($filtered as $dir) {
            if (is_string($dir) && $dir !== '' && is_dir($dir)) {
                $normalized = rtrim($dir, '/\\');
                if (!in_array($normalized, $valid, true)) {
                    $valid[] = $normalized;
                }
            }
        }

        return $valid;
    }

    public function hasLocalSource(): bool
    {
        return !empty($this->resolveSourceDirs());
    }

    /**
     * Liệt kê toàn bộ block có `laca.catalog === true` theo đúng định dạng của
     * `BlockCatalogProvider::listBlocks()` (`blocks` array).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listBlocks(): array
    {
        $blocks = [];

        // Quét theo thứ tự ưu tiên (parent trước, child sau) — trùng relPath thì thư mục sau ghi đè.
        foreach ($this->resolveSourceDirs() as $rootDir) {
            $relPaths = $this->scanRelativePaths($rootDir);
            foreach ($relPaths as $relPath) {
                $blockDir = $this->safeResolvePath($rootDir, $relPath);
                if ($blockDir === null) {
                    continue;
                }

                $blockJsonPath = "{$blockDir}/block.json";
                if (!is_file($blockJsonPath)) {
                    continue;
                }

                $data = json_decode((string) file_get_contents($blockJsonPath), true);
                if (!is_array($data)) {
                    continue;
                }

                // Chỉ đưa vào catalog các block opt-in rõ ràng `laca.catalog === true`.
                if (($data['laca']['catalog'] ?? false) !== true) {
                    continue;
                }

                $requires = (isset($data['laca']['requires']) && is_array($data['laca']['requires']))
                    ? $data['laca']['requires']
                    : [];

                $files       = [];
                $shaManifest = [];
                $this->encodeDirectoryFiles($blockDir, $blockDir, $files, $shaManifest);

                $leafName         = basename($relPath);
                $blocks[$relPath] = [
                    'name'        => $leafName,
                    'path'        => $relPath,
                    'title'       => (string) ($data['title'] ?? $leafName),
                    'description' => (string) ($data['description'] ?? ''),
                    'version'     => (string) ($data['version'] ?? '1.0.0'),
                    'requires'    => $requires,
                    'checksum'    => $this->computeChecksumFromFiles($files),
                    'preview'     => $this->encodePreview($blockDir),
                ];
            }
        }

        ksort($blocks);

        return array_values($blocks);
    }

    /**
     * Đọc toàn bộ file nguồn + manifest SHA-256 + requires của 1 block
     * theo đúng định dạng của `BlockCatalogProvider::getBlockFiles()`.
     *
     * @return array{
     *   block_name: string,
     *   version: string,
     *   requires: array<string, mixed>,
     *   checksum: string,
     *   files: array<string, string>,
     *   manifest: array{files: array<string, string>, requires: array<string, mixed>}
     * }|null
     */
    public function getBlockFiles(string $rawBlockName): ?array
    {
        $rawBlock = rawurldecode($rawBlockName);
        if (str_contains($rawBlock, '..') || str_starts_with($rawBlock, '/') || str_contains($rawBlock, "\0")) {
            return null;
        }

        $blockName = trim((string) preg_replace('/[^a-zA-Z0-9_\-\/]/', '', $rawBlock), '/');
        if ($blockName === '' || str_contains($blockName, '//') || substr_count($blockName, '/') > 1) {
            return null;
        }

        $blockDir = $this->findBlockDir($blockName);
        if ($blockDir === null) {
            return null;
        }

        $blockJsonPath = "{$blockDir}/block.json";
        $json          = is_file($blockJsonPath)
            ? json_decode((string) file_get_contents($blockJsonPath), true)
            : null;

        if (!is_array($json) || ($json['laca']['catalog'] ?? false) !== true) {
            return null;
        }

        $version  = (string) ($json['version'] ?? '1.0.0');
        $requires = (isset($json['laca']['requires']) && is_array($json['laca']['requires']))
            ? $json['laca']['requires']
            : [];

        $files       = [];
        $shaManifest = [];
        $this->encodeDirectoryFiles($blockDir, $blockDir, $files, $shaManifest);

        if (empty($files)) {
            return null;
        }

        return [
            'block_name' => $blockName,
            'version'    => $version,
            'requires'   => $requires,
            'checksum'   => $this->computeChecksumFromFiles($files),
            'files'      => $files,
            'manifest'   => [
                'files'    => $shaManifest,
                'requires' => $requires,
            ],
        ];
    }

    /**
     * @return string[]
     */
    private function scanRelativePaths(string $rootDir): array
    {
        if (!is_dir($rootDir)) {
            return [];
        }

        $paths   = [];
        $entries = @scandir($rootDir) ?: [];
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $entryPath = "{$rootDir}/{$entry}";
            if (!is_dir($entryPath)) {
                continue;
            }
            if (is_file("{$entryPath}/block.json")) {
                $paths[] = $entry;
                continue;
            }
            foreach ((@scandir($entryPath) ?: []) as $sub) {
                if ($sub === '.' || $sub === '..') {
                    continue;
                }
                if (is_dir("{$entryPath}/{$sub}") && is_file("{$entryPath}/{$sub}/block.json")) {
                    $paths[] = "{$entry}/{$sub}";
                }
            }
        }

        return $paths;
    }

    private function findBlockDir(string $blockName): ?string
    {
        // Đọc ngược để thư mục ưu tiên cao hơn (child) ghi đè parent khi trùng tên.
        foreach (array_reverse($this->resolveSourceDirs()) as $dir) {
            $resolved = $this->safeResolvePath($dir, $blockName);
            if ($resolved !== null && is_file("{$resolved}/block.json")) {
                return $resolved;
            }
        }

        return null;
    }

    private function safeResolvePath(string $rootDir, string $relPath): ?string
    {
        $realRoot = realpath($rootDir);
        if ($realRoot === false) {
            return null;
        }

        $realCandidate = realpath("{$realRoot}/{$relPath}");
        if ($realCandidate === false || !is_dir($realCandidate)) {
            return null;
        }

        $rootPrefix      = rtrim($realRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $candidatePrefix = rtrim($realCandidate, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (!str_starts_with($candidatePrefix, $rootPrefix)) {
            return null;
        }

        return $realCandidate;
    }

    private function encodePreview(string $blockDir): ?string
    {
        $previewPath = "{$blockDir}/preview.png";
        if (!is_file($previewPath)) {
            return null;
        }

        $size = @filesize($previewPath);
        if ($size === false || $size > self::MAX_PREVIEW_BYTES) {
            return null;
        }

        return base64_encode((string) file_get_contents($previewPath));
    }

    /**
     * Đệ quy đọc tất cả file hợp lệ của block (giữ `build/`, loại `*.map`, `node_modules`, `.git`, `.DS_Store`, `preview.png > 512KB`).
     *
     * @param array<string, string> $files
     * @param array<string, string> $shaManifest
     */
    private function encodeDirectoryFiles(string $baseDir, string $currentDir, array &$files, array &$shaManifest): void
    {
        $items = @scandir($currentDir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            if (in_array($item, ['node_modules', '.git', '.DS_Store'], true)) {
                continue;
            }

            $path         = "{$currentDir}/{$item}";
            $relativePath = ltrim(str_replace('\\', '/', substr($path, strlen($baseDir))), '/');

            if (is_dir($path)) {
                $this->encodeDirectoryFiles($baseDir, $path, $files, $shaManifest);
            } elseif (is_file($path)) {
                if (str_ends_with($item, '.map')) {
                    continue;
                }
                if ($relativePath === 'preview.png') {
                    $size = @filesize($path);
                    if ($size !== false && $size > self::MAX_PREVIEW_BYTES) {
                        continue;
                    }
                }
                $raw                        = (string) file_get_contents($path);
                $files[$relativePath]       = base64_encode($raw);
                $shaManifest[$relativePath] = hash('sha256', $raw);
            }
        }
    }

    /**
     * @param array<string, string> $files
     */
    private function computeChecksumFromFiles(array $files): string
    {
        $hashes = [];
        foreach ($files as $relativePath => $base64Content) {
            $content               = base64_decode($base64Content, true);
            $hashes[$relativePath] = $content !== false ? md5($content) : '';
        }
        ksort($hashes);

        return md5((string) wp_json_encode($hashes));
    }
}
