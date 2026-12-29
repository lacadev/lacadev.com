<?php

namespace App\Features\LutGrading;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Laca Admin -> Thư viện LUT & lớp phủ (`admin.php?page=laca-lut-library`).
 */
class LutSettingsPage
{
    public const PAGE_SLUG               = 'laca-lut-library';
    public const UPLOAD_ACTION           = 'laca_lut_upload';
    public const DELETE_ACTION           = 'laca_lut_delete';
    public const OVERLAY_UPLOAD_ACTION   = 'laca_overlay_upload';
    public const OVERLAY_UPDATE_ACTION   = 'laca_overlay_update';
    public const OVERLAY_DELETE_ACTION   = 'laca_overlay_delete';
    public const SOURCES_SAVE_ACTION     = 'laca_lut_sources_save';
    public const SOURCES_ADD_ACTION      = 'laca_lut_sources_add';
    public const SOURCES_DELETE_ACTION   = 'laca_lut_sources_delete';

    public const UPLOAD_NONCE            = 'laca_lut_upload';
    public const OVERLAY_UPLOAD_NONCE    = 'laca_overlay_upload';
    public const OVERLAY_UPDATE_NONCE    = 'laca_overlay_update';
    public const SOURCES_SAVE_NONCE      = 'laca_lut_sources_save';
    public const SOURCES_ADD_NONCE       = 'laca_lut_sources_add';

    public const MAX_FILES_PER_BATCH     = 30;
    public const MAX_BATCH_BYTES         = 62914560; // 60 MB (LUT batch)

    private const FEEDBACK_PREFIX        = 'laca_lut_fb_';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'registerMenu'], 30);
        add_action('admin_post_' . self::UPLOAD_ACTION, [$this, 'handleUpload']);
        add_action('admin_post_' . self::DELETE_ACTION, [$this, 'handleDelete']);
        add_action('admin_post_' . self::OVERLAY_UPLOAD_ACTION, [$this, 'handleOverlayUpload']);
        add_action('admin_post_' . self::OVERLAY_UPDATE_ACTION, [$this, 'handleOverlayUpdate']);
        add_action('admin_post_' . self::OVERLAY_DELETE_ACTION, [$this, 'handleOverlayDelete']);
        add_action('admin_post_' . self::SOURCES_SAVE_ACTION, [$this, 'handleSourcesSave']);
        add_action('admin_post_' . self::SOURCES_ADD_ACTION, [$this, 'handleSourcesAdd']);
        add_action('admin_post_' . self::SOURCES_DELETE_ACTION, [$this, 'handleSourcesDelete']);
    }

    public function registerMenu(): void
    {
        add_submenu_page(
            'laca-admin',
            __('Thư viện LUT & lớp phủ', 'laca'),
            __('Thư viện LUT & lớp phủ', 'laca'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'renderPage']
        );
    }

    /**
     * Normalize PHP's multi-file `$_FILES` structure into a list of file entries.
     *
     * @param array<string, mixed> $rawFiles
     * @param array<int, string>   $fieldKeys
     * @return array<int, array{name: string, tmp_name: string, error: int, size: int}>
     */
    public static function normalizeUploadedFiles(array $rawFiles, array $fieldKeys = ['laca_lut_files', 'laca_lut_file']): array
    {
        $bucket = null;
        foreach ($fieldKeys as $fk) {
            if (isset($rawFiles[$fk]) && is_array($rawFiles[$fk])) {
                $bucket = $rawFiles[$fk];
                break;
            }
        }

        if ($bucket === null || !isset($bucket['name'])) {
            return [];
        }

        $out = [];
        if (is_array($bucket['name'])) {
            $count = count($bucket['name']);
            for ($i = 0; $i < $count; $i++) {
                $err  = isset($bucket['error'][$i]) ? (int) $bucket['error'][$i] : UPLOAD_ERR_NO_FILE;
                $name = isset($bucket['name'][$i]) && is_scalar($bucket['name'][$i]) ? (string) $bucket['name'][$i] : '';
                if ($err === UPLOAD_ERR_NO_FILE && $name === '') {
                    continue;
                }
                $out[] = [
                    'name'     => $name,
                    'tmp_name' => isset($bucket['tmp_name'][$i]) && is_string($bucket['tmp_name'][$i]) ? $bucket['tmp_name'][$i] : '',
                    'error'    => $err,
                    'size'     => isset($bucket['size'][$i]) ? (int) $bucket['size'][$i] : 0,
                ];
            }
        } else {
            $err  = isset($bucket['error']) ? (int) $bucket['error'] : UPLOAD_ERR_NO_FILE;
            $name = is_scalar($bucket['name']) ? (string) $bucket['name'] : '';
            if (!($err === UPLOAD_ERR_NO_FILE && $name === '')) {
                $out[] = [
                    'name'     => $name,
                    'tmp_name' => isset($bucket['tmp_name']) && is_string($bucket['tmp_name']) ? $bucket['tmp_name'] : '',
                    'error'    => $err,
                    'size'     => isset($bucket['size']) ? (int) $bucket['size'] : 0,
                ];
            }
        }

        return $out;
    }

    /**
     * Process a normalized batch of uploaded `.cube` files independently.
     *
     * @param array<int, array{name: string, tmp_name: string, error: int, size: int}> $files
     * @return array{added: array<int, string>, duplicates: array<int, array{file: string, existing: string}>, errors: array<int, array{file: string, reason: string}>}
     */
    public static function processBatchUpload(array $files, string $displayName, int $userId, bool $requireUploadedFile = true): array
    {
        $added      = [];
        $duplicates = [];
        $errors     = [];

        $totalCount = count($files);
        if ($totalCount > self::MAX_FILES_PER_BATCH) {
            $excess   = $totalCount - self::MAX_FILES_PER_BATCH;
            $errors[] = [
                'file'   => __('Giới hạn số lượng', 'laca'),
                'reason' => sprintf(
                    /* translators: 1: max files per batch, 2: number of skipped excess files */
                    __('Tối đa %1$d tệp mỗi lần tải — đã bỏ qua %2$d tệp vượt giới hạn.', 'laca'),
                    self::MAX_FILES_PER_BATCH,
                    $excess
                ),
            ];
            $files = array_slice($files, 0, self::MAX_FILES_PER_BATCH);
        }

        $singleName   = (count($files) === 1 && $totalCount === 1) ? $displayName : '';
        $runningBytes = 0;

        foreach ($files as $file) {
            $origName = $file['name'] !== '' ? basename($file['name']) : 'lut.cube';
            $errCode  = $file['error'];
            $tmpName  = $file['tmp_name'];
            $size     = $file['size'];

            if ($errCode !== UPLOAD_ERR_OK) {
                $errors[] = [
                    'file'   => $origName,
                    'reason' => __('Tải tệp lên thất bại (lỗi máy chủ hoặc vượt giới hạn dung lượng PHP).', 'laca'),
                ];
                continue;
            }

            if ($tmpName === '' || ($requireUploadedFile && !is_uploaded_file($tmpName)) || !is_file($tmpName)) {
                $errors[] = [
                    'file'   => $origName,
                    'reason' => __('Tệp tải lên không hợp lệ.', 'laca'),
                ];
                continue;
            }

            if (strtolower((string) pathinfo($origName, PATHINFO_EXTENSION)) !== 'cube') {
                $errors[] = [
                    'file'   => $origName,
                    'reason' => __('Chỉ chấp nhận tệp có đuôi .cube.', 'laca'),
                ];
                continue;
            }

            if ($size <= 0) {
                $size = (int) filesize($tmpName);
            }

            if ($size <= 0 || $size > LutLibrary::MAX_FILE_BYTES) {
                $errors[] = [
                    'file'   => $origName,
                    'reason' => __('Tệp LUT phải nhỏ hơn hoặc bằng 6 MB.', 'laca'),
                ];
                continue;
            }

            if (($runningBytes + $size) > self::MAX_BATCH_BYTES) {
                $errors[] = [
                    'file'   => $origName,
                    'reason' => __('Vượt quá tổng dung lượng tối đa 60 MB cho một lần tải — tệp này không được xử lý.', 'laca'),
                ];
                continue;
            }
            $runningBytes += $size;

            $raw = file_get_contents($tmpName);
            if (!is_string($raw)) {
                $errors[] = [
                    'file'   => $origName,
                    'reason' => __('Không đọc được nội dung tệp LUT.', 'laca'),
                ];
                continue;
            }

            $saved = LutLibrary::saveUploadedLut($singleName, $raw, $origName, $userId);
            if (is_wp_error($saved)) {
                if ($saved->get_error_code() === 'lut_duplicate') {
                    $data         = $saved->get_error_data();
                    $existing     = is_array($data) && isset($data['existing_name']) ? (string) $data['existing_name'] : '';
                    $duplicates[] = [
                        'file'     => $origName,
                        'existing' => $existing,
                    ];
                } else {
                    $errors[] = [
                        'file'   => $origName,
                        'reason' => $saved->get_error_message(),
                    ];
                }
                continue;
            }

            $added[] = $saved['name'];
        }

        return [
            'added'      => $added,
            'duplicates' => $duplicates,
            'errors'     => $errors,
        ];
    }

    /**
     * Process a normalized batch of uploaded overlay texture images independently.
     *
     * @param array<int, array{name: string, tmp_name: string, error: int, size: int}> $files
     * @return array{added: array<int, string>, duplicates: array<int, array{file: string, existing: string}>, errors: array<int, array{file: string, reason: string}>}
     */
    public static function processOverlayBatchUpload(
        array $files,
        string $displayName,
        string $requestedType,
        int $userId,
        bool $requireUploadedFile = true
    ): array {
        $added      = [];
        $duplicates = [];
        $errors     = [];

        $totalCount = count($files);
        if ($totalCount > self::MAX_FILES_PER_BATCH) {
            $excess   = $totalCount - self::MAX_FILES_PER_BATCH;
            $errors[] = [
                'file'   => __('Giới hạn số lượng', 'laca'),
                'reason' => sprintf(
                    /* translators: 1: max files per batch, 2: number of skipped excess files */
                    __('Tối đa %1$d tệp mỗi lần tải — đã bỏ qua %2$d tệp vượt giới hạn.', 'laca'),
                    self::MAX_FILES_PER_BATCH,
                    $excess
                ),
            ];
            $files = array_slice($files, 0, self::MAX_FILES_PER_BATCH);
        }

        $singleName = (count($files) === 1 && $totalCount === 1) ? $displayName : '';

        foreach ($files as $file) {
            $origName = $file['name'] !== '' ? basename($file['name']) : 'overlay.png';
            $errCode  = $file['error'];
            $tmpName  = $file['tmp_name'];

            if ($errCode !== UPLOAD_ERR_OK) {
                $errors[] = [
                    'file'   => $origName,
                    'reason' => __('Tải tệp lên thất bại (lỗi máy chủ hoặc vượt giới hạn dung lượng PHP).', 'laca'),
                ];
                continue;
            }

            if ($tmpName === '' || ($requireUploadedFile && !is_uploaded_file($tmpName)) || !is_file($tmpName)) {
                $errors[] = [
                    'file'   => $origName,
                    'reason' => __('Tệp tải lên không hợp lệ.', 'laca'),
                ];
                continue;
            }

            $saved = OverlayLibrary::saveUploadedOverlay($tmpName, $origName, $singleName, $requestedType, $userId);
            if (is_wp_error($saved)) {
                if ($saved->get_error_code() === 'overlay_duplicate') {
                    $data         = $saved->get_error_data();
                    $existing     = is_array($data) && isset($data['existing_name']) ? (string) $data['existing_name'] : '';
                    $duplicates[] = [
                        'file'     => $origName,
                        'existing' => $existing,
                    ];
                } else {
                    $errors[] = [
                        'file'   => $origName,
                        'reason' => $saved->get_error_message(),
                    ];
                }
                continue;
            }

            $added[] = $saved['name'];
        }

        return [
            'added'      => $added,
            'duplicates' => $duplicates,
            'errors'     => $errors,
        ];
    }

    /**
     * Save batch summary feedback transient and redirect.
     *
     * @param array{added: array<int, string>, duplicates: array<int, array{file: string, existing: string}>, errors: array<int, array{file: string, reason: string}>} $result
     */
    private static function storeBatchFeedbackAndRedirect(int $userId, array $result, string $anchor = ''): void
    {
        $addedCount = count($result['added']);
        $dupCount   = count($result['duplicates']);
        $errCount   = count($result['errors']);

        $summary = sprintf(
            /* translators: 1: added count, 2: duplicate count, 3: error count */
            __('Đã thêm %1$d · Trùng %2$d · Lỗi %3$d', 'laca'),
            $addedCount,
            $dupCount,
            $errCount
        );

        $type = 'success';
        if ($addedCount === 0 && $errCount > 0) {
            $type = 'error';
        } elseif ($errCount > 0 || $dupCount > 0) {
            $type = 'warning';
        }

        set_transient(
            self::FEEDBACK_PREFIX . $userId,
            [
                'type'    => $type,
                'message' => $summary,
                'batch'   => $result,
            ],
            60
        );

        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG . $anchor));
        exit;
    }

    private static function checkPostMaxOverflow(int $userId, string $anchor = ''): void
    {
        $postMaxBytes  = wp_convert_hr_to_bytes((string) ini_get('post_max_size'));
        $contentLength = isset($_SERVER['CONTENT_LENGTH']) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
        if (empty($_POST) && empty($_FILES) && $postMaxBytes > 0 && $contentLength > $postMaxBytes) {
            set_transient(
                self::FEEDBACK_PREFIX . $userId,
                [
                    'type'    => 'error',
                    'message' => sprintf(
                        /* translators: %s: formatted PHP post_max_size limit */
                        __('Tổng dung lượng gửi lên vượt giới hạn post_max_size của máy chủ (%s). Hãy chia thành nhiều đợt nhỏ hơn.', 'laca'),
                        size_format($postMaxBytes)
                    ),
                ],
                60
            );
            wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG . $anchor));
            exit;
        }
    }

    /**
     * Handle POST `admin-post.php?action=laca_lut_upload` (single or multi-file).
     */
    public function handleUpload(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Bạn không có quyền thực hiện thao tác này.', 'laca'),
                esc_html__('Không có quyền', 'laca'),
                ['response' => 403]
            );
        }

        $userId = get_current_user_id();
        self::checkPostMaxOverflow($userId);

        check_admin_referer(self::UPLOAD_NONCE);

        $displayName = isset($_POST['laca_lut_name']) && is_scalar($_POST['laca_lut_name'])
            ? sanitize_text_field((string) wp_unslash($_POST['laca_lut_name']))
            : '';

        $files = self::normalizeUploadedFiles($_FILES, ['laca_lut_files', 'laca_lut_file']);
        if ($files === []) {
            set_transient(
                self::FEEDBACK_PREFIX . $userId,
                ['type' => 'error', 'message' => __('Vui lòng chọn ít nhất một tệp .cube để tải lên.', 'laca')],
                60
            );
            wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG));
            exit;
        }

        $result = self::processBatchUpload($files, $displayName, $userId, true);
        self::storeBatchFeedbackAndRedirect($userId, $result);
    }

    /**
     * Handle POST `admin-post.php?action=laca_lut_delete`.
     */
    public function handleDelete(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Bạn không có quyền thực hiện thao tác này.', 'laca'),
                esc_html__('Không có quyền', 'laca'),
                ['response' => 403]
            );
        }

        $id = isset($_POST['laca_lut_id']) && is_scalar($_POST['laca_lut_id'])
            ? sanitize_key((string) wp_unslash($_POST['laca_lut_id']))
            : '';

        check_admin_referer('laca_lut_delete_' . $id);

        $deleted = LutLibrary::deleteUploadedLut($id);
        set_transient(
            self::FEEDBACK_PREFIX . get_current_user_id(),
            [
                'type'    => $deleted ? 'success' : 'error',
                'message' => $deleted
                    ? __('Đã xoá LUT khỏi thư viện.', 'laca')
                    : __('Không tìm thấy LUT cần xoá.', 'laca'),
            ],
            60
        );

        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG));
        exit;
    }

    /**
     * Handle POST `admin-post.php?action=laca_overlay_upload` (multi-file JPEG/PNG/WebP).
     */
    public function handleOverlayUpload(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Bạn không có quyền thực hiện thao tác này.', 'laca'),
                esc_html__('Không có quyền', 'laca'),
                ['response' => 403]
            );
        }

        $userId = get_current_user_id();
        self::checkPostMaxOverflow($userId, '#laca-overlay-library');

        check_admin_referer(self::OVERLAY_UPLOAD_NONCE);

        $displayName = isset($_POST['laca_overlay_name']) && is_scalar($_POST['laca_overlay_name'])
            ? sanitize_text_field((string) wp_unslash($_POST['laca_overlay_name']))
            : '';
        $requestedType = isset($_POST['laca_overlay_type']) && is_scalar($_POST['laca_overlay_type'])
            ? sanitize_key((string) wp_unslash($_POST['laca_overlay_type']))
            : 'auto';

        $files = self::normalizeUploadedFiles($_FILES, ['laca_overlay_files', 'laca_overlay_file']);
        if ($files === []) {
            set_transient(
                self::FEEDBACK_PREFIX . $userId,
                ['type' => 'error', 'message' => __('Vui lòng chọn ít nhất một tệp ảnh lớp phủ (JPEG/PNG/WebP).', 'laca')],
                60
            );
            wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG . '#laca-overlay-library'));
            exit;
        }

        $result = self::processOverlayBatchUpload($files, $displayName, $requestedType, $userId, true);
        self::storeBatchFeedbackAndRedirect($userId, $result, '#laca-overlay-library');
    }

    /**
     * Handle POST `admin-post.php?action=laca_overlay_update` (update type & blend_default for overlays).
     */
    public function handleOverlayUpdate(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Bạn không có quyền thực hiện thao tác này.', 'laca'),
                esc_html__('Không có quyền', 'laca'),
                ['response' => 403]
            );
        }

        check_admin_referer(self::OVERLAY_UPDATE_NONCE);

        $rawTypes  = isset($_POST['laca_ov_type']) && is_array($_POST['laca_ov_type'])
            ? wp_unslash($_POST['laca_ov_type'])
            : [];
        $rawBlends = isset($_POST['laca_ov_blend']) && is_array($_POST['laca_ov_blend'])
            ? wp_unslash($_POST['laca_ov_blend'])
            : [];

        $updatedCount = 0;
        foreach ($rawTypes as $id => $typeVal) {
            $cleanId    = sanitize_key((string) $id);
            $cleanType  = is_scalar($typeVal) ? sanitize_key((string) $typeVal) : '';
            $cleanBlend = isset($rawBlends[$id]) && is_scalar($rawBlends[$id]) ? sanitize_key((string) $rawBlends[$id]) : '';
            if ($cleanId !== '' && OverlayLibrary::updateOverlayMeta($cleanId, $cleanType, $cleanBlend)) {
                $updatedCount++;
            }
        }

        set_transient(
            self::FEEDBACK_PREFIX . get_current_user_id(),
            [
                'type'    => 'success',
                'message' => $updatedCount > 0
                    ? __('Đã cập nhật cấu hình thư viện lớp phủ.', 'laca')
                    : __('Không có thay đổi lớp phủ nào được lưu.', 'laca'),
            ],
            60
        );

        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG . '#laca-overlay-library'));
        exit;
    }

    /**
     * Handle POST `admin-post.php?action=laca_overlay_delete`.
     */
    public function handleOverlayDelete(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Bạn không có quyền thực hiện thao tác này.', 'laca'),
                esc_html__('Không có quyền', 'laca'),
                ['response' => 403]
            );
        }

        $id = isset($_POST['laca_overlay_id']) && is_scalar($_POST['laca_overlay_id'])
            ? sanitize_key((string) wp_unslash($_POST['laca_overlay_id']))
            : '';

        check_admin_referer('laca_overlay_delete_' . $id);

        $deleted = OverlayLibrary::deleteUploadedOverlay($id);
        set_transient(
            self::FEEDBACK_PREFIX . get_current_user_id(),
            [
                'type'    => $deleted ? 'success' : 'error',
                'message' => $deleted
                    ? __('Đã xoá lớp phủ khỏi thư viện.', 'laca')
                    : __('Không tìm thấy lớp phủ cần xoá.', 'laca'),
            ],
            60
        );

        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG . '#laca-overlay-library'));
        exit;
    }

    /**
     * Handle POST `admin-post.php?action=laca_lut_sources_save` (LUT or Overlay sources group).
     */
    public function handleSourcesSave(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Bạn không có quyền thực hiện thao tác này.', 'laca'),
                esc_html__('Không có quyền', 'laca'),
                ['response' => 403]
            );
        }

        check_admin_referer(self::SOURCES_SAVE_NONCE);

        $group = isset($_POST['laca_lut_source_group']) && is_scalar($_POST['laca_lut_source_group'])
            ? LutSources::normalizeGroup((string) wp_unslash($_POST['laca_lut_source_group']))
            : LutSources::GROUP_LUT;

        $doneMap  = isset($_POST['laca_lut_source_done']) && is_array($_POST['laca_lut_source_done'])
            ? wp_unslash($_POST['laca_lut_source_done'])
            : [];
        $notesMap = isset($_POST['laca_lut_source_note']) && is_array($_POST['laca_lut_source_note'])
            ? wp_unslash($_POST['laca_lut_source_note'])
            : [];

        LutSources::saveStates($doneMap, $notesMap, get_current_user_id(), $group);

        $anchor = $group === LutSources::GROUP_OVERLAY ? '#laca-overlay-sources' : '#laca-lut-sources';
        set_transient(
            self::FEEDBACK_PREFIX . get_current_user_id(),
            [
                'type'    => 'success',
                'message' => $group === LutSources::GROUP_OVERLAY
                    ? __('Đã lưu danh sách nguồn lớp phủ và ghi chú.', 'laca')
                    : __('Đã lưu danh sách nguồn LUT và ghi chú.', 'laca'),
            ],
            60
        );

        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG . $anchor));
        exit;
    }

    /**
     * Handle POST `admin-post.php?action=laca_lut_sources_add`.
     */
    public function handleSourcesAdd(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Bạn không có quyền thực hiện thao tác này.', 'laca'),
                esc_html__('Không có quyền', 'laca'),
                ['response' => 403]
            );
        }

        check_admin_referer(self::SOURCES_ADD_NONCE);

        $group = isset($_POST['laca_lut_source_group']) && is_scalar($_POST['laca_lut_source_group'])
            ? LutSources::normalizeGroup((string) wp_unslash($_POST['laca_lut_source_group']))
            : LutSources::GROUP_LUT;
        $name = isset($_POST['laca_lut_source_name']) && is_scalar($_POST['laca_lut_source_name'])
            ? (string) wp_unslash($_POST['laca_lut_source_name'])
            : '';
        $url  = isset($_POST['laca_lut_source_url']) && is_scalar($_POST['laca_lut_source_url'])
            ? (string) wp_unslash($_POST['laca_lut_source_url'])
            : '';

        $res    = LutSources::addCustomSource($name, $url, $group);
        $anchor = $group === LutSources::GROUP_OVERLAY ? '#laca-overlay-sources' : '#laca-lut-sources';
        $fbKey  = self::FEEDBACK_PREFIX . get_current_user_id();

        if (is_wp_error($res)) {
            set_transient(
                $fbKey,
                [
                    'type'    => 'error',
                    'message' => $res->get_error_message(),
                ],
                60
            );
        } else {
            set_transient(
                $fbKey,
                [
                    'type'    => 'success',
                    'message' => sprintf(
                        /* translators: %s: newly added source name */
                        __('Đã thêm nguồn "%s".', 'laca'),
                        $res['name']
                    ),
                ],
                60
            );
        }

        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG . $anchor));
        exit;
    }

    /**
     * Handle POST `admin-post.php?action=laca_lut_sources_delete`.
     */
    public function handleSourcesDelete(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Bạn không có quyền thực hiện thao tác này.', 'laca'),
                esc_html__('Không có quyền', 'laca'),
                ['response' => 403]
            );
        }

        $id = isset($_POST['laca_lut_source_id']) && is_scalar($_POST['laca_lut_source_id'])
            ? sanitize_key((string) wp_unslash($_POST['laca_lut_source_id']))
            : '';
        $group = isset($_POST['laca_lut_source_group']) && is_scalar($_POST['laca_lut_source_group'])
            ? LutSources::normalizeGroup((string) wp_unslash($_POST['laca_lut_source_group']))
            : LutSources::GROUP_LUT;

        check_admin_referer('laca_lut_source_delete_' . $id);

        $deleted = LutSources::deleteCustomSource($id);
        $anchor  = $group === LutSources::GROUP_OVERLAY ? '#laca-overlay-sources' : '#laca-lut-sources';
        set_transient(
            self::FEEDBACK_PREFIX . get_current_user_id(),
            [
                'type'    => $deleted ? 'success' : 'error',
                'message' => $deleted
                    ? __('Đã xoá nguồn tự thêm.', 'laca')
                    : __('Không tìm thấy nguồn cần xoá.', 'laca'),
            ],
            60
        );

        wp_safe_redirect(admin_url('admin.php?page=' . self::PAGE_SLUG . $anchor));
        exit;
    }

    private static function formatUserDisplay(int $userId): string
    {
        if ($userId <= 0) {
            return '';
        }
        $user = get_userdata($userId);
        if (!$user instanceof \WP_User) {
            return '#' . $userId;
        }
        return $user->display_name !== '' ? $user->display_name : $user->user_login;
    }

    /**
     * Reusable checklist card for either LUT sources or Overlay sources.
     *
     * @param array<int, array{id: string, group: string, name: string, url: string, note_default: string, license_hint: string, warning: bool, is_custom: bool, done: bool, note: string, updated_at: int, updated_by: int}> $sources
     */
    private function renderSourcesCard(
        string $group,
        string $cardId,
        string $title,
        string $description,
        string $notePlaceholder,
        string $disclaimer,
        string $addNamePlaceholder,
        array $sources
    ): void {
        ?>
        <div class="laca-card laca-lut-sources" id="<?php echo esc_attr($cardId); ?>" data-source-group="<?php echo esc_attr($group); ?>">
            <div class="laca-card__header">
                <h2 class="laca-card__header-title"><?php echo esc_html($title); ?></h2>
                <p class="laca-card__header-description"><?php echo esc_html($description); ?></p>
            </div>
            <div class="laca-card__body">
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="laca-lut-sources__form">
                    <input type="hidden" name="action" value="<?php echo esc_attr(self::SOURCES_SAVE_ACTION); ?>" />
                    <input type="hidden" name="laca_lut_source_group" value="<?php echo esc_attr($group); ?>" />
                    <?php wp_nonce_field(self::SOURCES_SAVE_NONCE); ?>

                    <div class="laca-lut-sources__table-wrap">
                        <table class="widefat striped laca-lut-sources__table">
                            <thead>
                                <tr>
                                    <th class="laca-lut-sources__col-done"><?php esc_html_e('Đã tải', 'laca'); ?></th>
                                    <th class="laca-lut-sources__col-name"><?php esc_html_e('Nguồn & đường dẫn', 'laca'); ?></th>
                                    <th class="laca-lut-sources__col-desc"><?php esc_html_e('Mô tả & giấy phép', 'laca'); ?></th>
                                    <th class="laca-lut-sources__col-note"><?php esc_html_e('Ghi chú', 'laca'); ?></th>
                                    <th class="laca-lut-sources__col-act"><?php esc_html_e('Thao tác', 'laca'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($sources as $src) : ?>
                                    <?php
                                    $sid      = $src['id'];
                                    $isDone   = $src['done'];
                                    $isWarn   = $src['warning'];
                                    $isCustom = $src['is_custom'];
                                    $updAt    = $src['updated_at'];
                                    $updBy    = self::formatUserDisplay($src['updated_by']);
                                    ?>
                                    <tr class="laca-lut-sources__row<?php echo $isDone ? ' is-done' : ''; ?>">
                                        <td class="laca-lut-sources__col-done">
                                            <label class="laca-lut-sources__check-label">
                                                <input
                                                    type="checkbox"
                                                    name="laca_lut_source_done[<?php echo esc_attr($sid); ?>]"
                                                    value="1"
                                                    <?php checked($isDone); ?>
                                                />
                                                <span class="screen-reader-text">
                                                    <?php
                                                    echo esc_html(
                                                        sprintf(
                                                            /* translators: %s: source name */
                                                            __('Đánh dấu đã tải từ %s', 'laca'),
                                                            $src['name']
                                                        )
                                                    );
                                                    ?>
                                                </span>
                                            </label>
                                        </td>
                                        <td class="laca-lut-sources__col-name">
                                            <div class="laca-lut-sources__title-row">
                                                <strong><?php echo esc_html($src['name']); ?></strong>
                                                <?php if ($isDone) : ?>
                                                    <span class="laca-lut-badge laca-lut-badge--done"><?php esc_html_e('Đã tải', 'laca'); ?></span>
                                                <?php endif; ?>
                                                <?php if ($isWarn) : ?>
                                                    <span class="laca-lut-badge laca-lut-badge--warn"><?php esc_html_e('Không hợp ảnh thường', 'laca'); ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <a
                                                href="<?php echo esc_url($src['url']); ?>"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="laca-lut-sources__url"
                                            ><?php echo esc_html($src['url']); ?></a>
                                        </td>
                                        <td class="laca-lut-sources__col-desc">
                                            <p class="laca-lut-sources__desc"><?php echo esc_html($src['note_default']); ?></p>
                                            <p class="laca-lut-sources__license"><?php echo esc_html($src['license_hint']); ?></p>
                                        </td>
                                        <td class="laca-lut-sources__col-note">
                                            <textarea
                                                name="laca_lut_source_note[<?php echo esc_attr($sid); ?>]"
                                                rows="2"
                                                maxlength="<?php echo esc_attr((string) LutSources::MAX_NOTE_LENGTH); ?>"
                                                class="laca-lut-sources__textarea"
                                                placeholder="<?php echo esc_attr($notePlaceholder); ?>"
                                            ><?php echo esc_textarea($src['note']); ?></textarea>
                                            <?php if ($updAt > 0) : ?>
                                                <div class="laca-lut-sources__meta">
                                                    <?php
                                                    echo esc_html(
                                                        sprintf(
                                                            /* translators: 1: formatted date, 2: user display name */
                                                            __('Cập nhật: %1$s bởi %2$s', 'laca'),
                                                            wp_date(get_option('date_format') . ' ' . get_option('time_format'), $updAt),
                                                            $updBy !== '' ? $updBy : __('Quản trị viên', 'laca')
                                                        )
                                                    );
                                                    ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="laca-lut-sources__col-act">
                                            <?php if ($isCustom) : ?>
                                                <button
                                                    type="submit"
                                                    form="laca-lut-src-del-<?php echo esc_attr($sid); ?>"
                                                    class="button button-small button-link-delete"
                                                >
                                                    <?php esc_html_e('Xoá', 'laca'); ?>
                                                </button>
                                            <?php else : ?>
                                                <span class="description">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="laca-lut-sources__footer">
                        <button type="submit" class="button button-primary">
                            <?php esc_html_e('Lưu danh sách nguồn', 'laca'); ?>
                        </button>
                        <p class="description laca-lut-sources__disclaimer"><?php echo esc_html($disclaimer); ?></p>
                    </div>
                </form>

                <?php foreach ($sources as $src) : ?>
                    <?php if ($src['is_custom']) : ?>
                        <form
                            id="laca-lut-src-del-<?php echo esc_attr($src['id']); ?>"
                            method="post"
                            action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                            class="laca-lut-sources__delete-form"
                        >
                            <input type="hidden" name="action" value="<?php echo esc_attr(self::SOURCES_DELETE_ACTION); ?>" />
                            <input type="hidden" name="laca_lut_source_id" value="<?php echo esc_attr($src['id']); ?>" />
                            <input type="hidden" name="laca_lut_source_group" value="<?php echo esc_attr($group); ?>" />
                            <?php wp_nonce_field('laca_lut_source_delete_' . $src['id']); ?>
                        </form>
                    <?php endif; ?>
                <?php endforeach; ?>

                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="laca-lut-sources__add">
                    <input type="hidden" name="action" value="<?php echo esc_attr(self::SOURCES_ADD_ACTION); ?>" />
                    <input type="hidden" name="laca_lut_source_group" value="<?php echo esc_attr($group); ?>" />
                    <?php wp_nonce_field(self::SOURCES_ADD_NONCE); ?>
                    <h3 class="laca-lut-sources__add-title"><?php esc_html_e('Thêm nguồn tự nhập', 'laca'); ?></h3>
                    <div class="laca-lut-sources__add-row">
                        <label class="laca-lut-sources__add-field">
                            <span><?php esc_html_e('Tên nguồn', 'laca'); ?></span>
                            <input
                                type="text"
                                name="laca_lut_source_name"
                                maxlength="100"
                                required
                                placeholder="<?php echo esc_attr($addNamePlaceholder); ?>"
                            />
                        </label>
                        <label class="laca-lut-sources__add-field laca-lut-sources__add-field--url">
                            <span><?php esc_html_e('Đường dẫn (URL)', 'laca'); ?></span>
                            <input
                                type="url"
                                name="laca_lut_source_url"
                                required
                                placeholder="https://example.com/"
                            />
                        </label>
                        <button type="submit" class="button button-secondary">
                            <?php esc_html_e('Thêm nguồn', 'laca'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
        <?php
    }

    public function renderPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Bạn không có quyền truy cập trang này.', 'laca'));
        }

        $fbKey    = self::FEEDBACK_PREFIX . get_current_user_id();
        $feedback = get_transient($fbKey);
        if (is_array($feedback)) {
            delete_transient($fbKey);
        } else {
            $feedback = null;
        }

        $luts            = LutLibrary::getAll();
        $overlays        = OverlayLibrary::getAll();
        $overlayTypes    = OverlayLibrary::getTypeLabels();
        $blendLabels     = OverlayLibrary::getBlendLabels();
        $lutSources      = LutSources::getAllWithState(LutSources::GROUP_LUT);
        $overlaySources  = LutSources::getAllWithState(LutSources::GROUP_OVERLAY);
        $maxUploadBytes  = wp_max_upload_size();
        $phpMaxFileCount = max(1, (int) ini_get('max_file_uploads'));
        $effectiveMaxCnt = min(self::MAX_FILES_PER_BATCH, $phpMaxFileCount);
        $postMaxRaw      = (string) ini_get('post_max_size');
        ?>
        <div class="wrap laca-lut-page">
            <h1><?php esc_html_e('Thư viện LUT & lớp phủ', 'laca'); ?></h1>
            <p class="description">
                <?php esc_html_e('Quản lý các tệp LUT 3D (.cube) và lớp phủ texture (hạt phim, bụi/xước, lọt sáng) dùng trong cửa sổ Chỉnh màu của Thư viện Media.', 'laca'); ?>
            </p>

            <?php if (is_array($feedback) && !empty($feedback['message'])) : ?>
                <?php
                $fbType     = (string) ($feedback['type'] ?? 'success');
                $alertClass = match ($fbType) {
                    'error'   => 'laca-alert--error notice notice-error',
                    'warning' => 'laca-alert--warning notice notice-warning',
                    default   => 'laca-alert--success notice notice-success',
                };
                $batch = isset($feedback['batch']) && is_array($feedback['batch']) ? $feedback['batch'] : null;
                ?>
                <div class="laca-alert <?php echo esc_attr($alertClass); ?> inline" role="<?php echo $fbType === 'error' ? 'alert' : 'status'; ?>">
                    <div class="laca-alert__content">
                        <p><strong><?php echo esc_html((string) $feedback['message']); ?></strong></p>
                        <?php if ($batch !== null) : ?>
                            <?php
                            $addedList = is_array($batch['added'] ?? null) ? $batch['added'] : [];
                            $dupList   = is_array($batch['duplicates'] ?? null) ? $batch['duplicates'] : [];
                            $errList   = is_array($batch['errors'] ?? null) ? $batch['errors'] : [];
                            ?>
                            <?php if ($addedList !== [] || $dupList !== [] || $errList !== []) : ?>
                                <details class="laca-lut-feedback-details">
                                    <summary><?php esc_html_e('Xem chi tiết kết quả tải lên', 'laca'); ?></summary>
                                    <ul>
                                        <?php foreach ($addedList as $itemName) : ?>
                                            <li>
                                                <?php
                                                echo esc_html(
                                                    sprintf(
                                                        /* translators: %s: added item name */
                                                        __('Đã thêm: %s', 'laca'),
                                                        (string) $itemName
                                                    )
                                                );
                                                ?>
                                            </li>
                                        <?php endforeach; ?>
                                        <?php foreach ($dupList as $dup) : ?>
                                            <li>
                                                <?php
                                                echo esc_html(
                                                    sprintf(
                                                        /* translators: 1: uploaded filename, 2: existing item name */
                                                        __('Bỏ qua vì trùng (%1$s → đã có "%2$s")', 'laca'),
                                                        (string) ($dup['file'] ?? ''),
                                                        (string) ($dup['existing'] ?? '')
                                                    )
                                                );
                                                ?>
                                            </li>
                                        <?php endforeach; ?>
                                        <?php foreach ($errList as $err) : ?>
                                            <li>
                                                <?php
                                                echo esc_html(
                                                    sprintf(
                                                        /* translators: 1: uploaded filename, 2: error reason */
                                                        __('Lỗi (%1$s): %2$s', 'laca'),
                                                        (string) ($err['file'] ?? ''),
                                                        (string) ($err['reason'] ?? '')
                                                    )
                                                );
                                                ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </details>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Hàng 1: Thư viện LUT -->
            <div class="laca-lut-page__grid">
                <div class="laca-card">
                    <div class="laca-card__header">
                        <h2 class="laca-card__header-title"><?php esc_html_e('Danh sách LUT hiện có', 'laca'); ?></h2>
                        <p class="laca-card__header-description">
                            <?php esc_html_e('Mở bất kỳ ảnh JPEG, PNG hoặc WebP nào trong Thư viện Media rồi bấm "Chỉnh màu (LUT)" để xem trước và áp màu.', 'laca'); ?>
                        </p>
                    </div>
                    <div class="laca-card__body">
                        <div class="laca-lut-page__table-wrap">
                            <table class="widefat striped">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e('Tên LUT', 'laca'); ?></th>
                                        <th><?php esc_html_e('Kích thước lưới', 'laca'); ?></th>
                                        <th><?php esc_html_e('Nguồn', 'laca'); ?></th>
                                        <th><?php esc_html_e('Thao tác', 'laca'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($luts as $lut) : ?>
                                        <?php
                                        $isUpload = ($lut['source'] ?? '') === 'upload';
                                        $lutId    = (string) ($lut['id'] ?? '');
                                        $lutSize  = (int) ($lut['size'] ?? 0);
                                        $origName = isset($lut['original_name']) && is_string($lut['original_name']) ? $lut['original_name'] : '';
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo esc_html((string) ($lut['name'] ?? '')); ?></strong>
                                                <?php if (!empty($lut['file'])) : ?>
                                                    <br /><code><?php echo esc_html((string) $lut['file']); ?></code>
                                                <?php endif; ?>
                                                <?php if ($isUpload && $origName !== '') : ?>
                                                    <div class="laca-lut-page__orig-name">
                                                        <?php
                                                        echo esc_html(
                                                            sprintf(
                                                                /* translators: %s: original uploaded filename */
                                                                __('Tệp gốc: %s', 'laca'),
                                                                $origName
                                                            )
                                                        );
                                                        ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo esc_html($lutSize > 0 ? sprintf('%1$d×%1$d×%1$d', $lutSize) : '—'); ?></td>
                                            <td>
                                                <?php
                                                echo $isUpload
                                                    ? esc_html__('Tải lên', 'laca')
                                                    : esc_html__('Có sẵn (theme)', 'laca');
                                                ?>
                                            </td>
                                            <td>
                                                <?php if ($isUpload) : ?>
                                                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="laca-lut-delete-form">
                                                        <input type="hidden" name="action" value="<?php echo esc_attr(self::DELETE_ACTION); ?>" />
                                                        <input type="hidden" name="laca_lut_id" value="<?php echo esc_attr($lutId); ?>" />
                                                        <?php wp_nonce_field('laca_lut_delete_' . $lutId); ?>
                                                        <button type="submit" class="button button-small button-link-delete">
                                                            <?php esc_html_e('Xoá', 'laca'); ?>
                                                        </button>
                                                    </form>
                                                <?php else : ?>
                                                    <span class="description">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="laca-card">
                    <div class="laca-card__header">
                        <h2 class="laca-card__header-title"><?php esc_html_e('Tải lên tệp LUT (.cube)', 'laca'); ?></h2>
                        <p class="laca-card__header-description">
                            <?php esc_html_e('Hỗ trợ chọn nhiều tệp Adobe .cube 3D cùng lúc (lưới 2–65, mỗi tệp ≤ 6 MB). Tệp trùng dữ liệu sẽ tự động bỏ qua.', 'laca'); ?>
                        </p>
                    </div>
                    <div class="laca-card__body">
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data" class="laca-lut-upload-form">
                            <input type="hidden" name="action" value="<?php echo esc_attr(self::UPLOAD_ACTION); ?>" />
                            <?php wp_nonce_field(self::UPLOAD_NONCE); ?>

                            <table class="form-table" role="presentation">
                                <tbody>
                                    <tr>
                                        <th scope="row">
                                            <label for="laca-lut-name"><?php esc_html_e('Tên hiển thị', 'laca'); ?></label>
                                        </th>
                                        <td>
                                            <input
                                                type="text"
                                                id="laca-lut-name"
                                                name="laca_lut_name"
                                                class="regular-text"
                                                maxlength="80"
                                                placeholder="<?php esc_attr_e('vd: Hoàng hôn Đà Lạt', 'laca'); ?>"
                                            />
                                            <p class="description">
                                                <?php esc_html_e('Chỉ áp dụng khi chọn đúng 1 tệp; khi chọn nhiều tệp sẽ tự lấy dòng TITLE trong tệp hoặc tên tệp.', 'laca'); ?>
                                            </p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="laca-lut-file"><?php esc_html_e('Chọn một hoặc nhiều tệp .cube', 'laca'); ?></label>
                                        </th>
                                        <td>
                                            <input
                                                type="file"
                                                id="laca-lut-file"
                                                name="laca_lut_files[]"
                                                accept=".cube"
                                                multiple
                                                required
                                            />
                                            <p class="description">
                                                <?php
                                                echo esc_html(
                                                    sprintf(
                                                        /* translators: 1: max files per batch, 2: max upload size per file, 3: PHP max_file_uploads, 4: PHP post_max_size */
                                                        __('Tối đa %1$d tệp/lần (tổng ≤ 60 MB). Giới hạn máy chủ hiện tại: mỗi tệp %2$s · max_file_uploads = %3$d · post_max_size = %4$s.', 'laca'),
                                                        $effectiveMaxCnt,
                                                        size_format($maxUploadBytes),
                                                        $phpMaxFileCount,
                                                        $postMaxRaw !== '' ? $postMaxRaw : '—'
                                                    )
                                                );
                                                ?>
                                            </p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <p class="laca-lut-page__actions">
                                <button type="submit" class="button button-primary">
                                    <?php esc_html_e('Tải lên LUT', 'laca'); ?>
                                </button>
                            </p>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Hàng 2: Thư viện lớp phủ (Overlay texture) -->
            <div class="laca-lut-page__grid" id="laca-overlay-library">
                <div class="laca-card">
                    <div class="laca-card__header">
                        <h2 class="laca-card__header-title"><?php esc_html_e('Thư viện lớp phủ (Overlay texture)', 'laca'); ?></h2>
                        <p class="laca-card__header-description">
                            <?php esc_html_e('Hạt phim tự sinh có sẵn trực tiếp trong cửa sổ chỉnh màu. Tải thêm ảnh texture (hạt, bụi/xước, lọt sáng) vào đây để dùng khi chỉnh ảnh.', 'laca'); ?>
                        </p>
                    </div>
                    <div class="laca-card__body">
                        <?php if ($overlays === []) : ?>
                            <p class="description">
                                <?php esc_html_e('Chưa có lớp phủ nào được tải lên. Hãy chọn tệp JPEG, PNG hoặc WebP ở khung bên cạnh (hoặc tải từ danh sách nguồn miễn phí bên dưới).', 'laca'); ?>
                            </p>
                        <?php else : ?>
                            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="laca-overlay-update-form">
                                <input type="hidden" name="action" value="<?php echo esc_attr(self::OVERLAY_UPDATE_ACTION); ?>" />
                                <?php wp_nonce_field(self::OVERLAY_UPDATE_NONCE); ?>

                                <div class="laca-lut-page__table-wrap">
                                    <table class="widefat striped laca-overlay-table">
                                        <thead>
                                            <tr>
                                                <th class="laca-overlay-table__col-thumb"><?php esc_html_e('Ảnh', 'laca'); ?></th>
                                                <th><?php esc_html_e('Tên & kích thước', 'laca'); ?></th>
                                                <th><?php esc_html_e('Loại', 'laca'); ?></th>
                                                <th><?php esc_html_e('Hoà trộn mặc định', 'laca'); ?></th>
                                                <th><?php esc_html_e('Thao tác', 'laca'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($overlays as $ov) : ?>
                                                <?php $ovId = $ov['id']; ?>
                                                <tr>
                                                    <td class="laca-overlay-table__col-thumb">
                                                        <img
                                                            src="<?php echo esc_url($ov['thumb_url']); ?>"
                                                            alt=""
                                                            class="laca-overlay-table__thumb"
                                                            loading="lazy"
                                                        />
                                                    </td>
                                                    <td>
                                                        <strong><?php echo esc_html($ov['name']); ?></strong>
                                                        <div class="laca-lut-page__orig-name">
                                                            <?php
                                                            echo esc_html(
                                                                sprintf('%d×%d px', $ov['width'], $ov['height'])
                                                            );
                                                            ?>
                                                            <?php if ($ov['original_name'] !== '') : ?>
                                                                ·
                                                                <?php
                                                                echo esc_html(
                                                                    sprintf(
                                                                        /* translators: %s: original uploaded filename */
                                                                        __('Tệp gốc: %s', 'laca'),
                                                                        $ov['original_name']
                                                                    )
                                                                );
                                                                ?>
                                                            <?php endif; ?>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <select name="laca_ov_type[<?php echo esc_attr($ovId); ?>]" class="laca-overlay-table__select">
                                                            <?php foreach ($overlayTypes as $tk => $tl) : ?>
                                                                <option value="<?php echo esc_attr($tk); ?>" <?php selected($ov['type'], $tk); ?>>
                                                                    <?php echo esc_html($tl); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <select name="laca_ov_blend[<?php echo esc_attr($ovId); ?>]" class="laca-overlay-table__select">
                                                            <?php foreach ($blendLabels as $bk => $bl) : ?>
                                                                <option value="<?php echo esc_attr($bk); ?>" <?php selected($ov['blend_default'], $bk); ?>>
                                                                    <?php echo esc_html($bl); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <button
                                                            type="submit"
                                                            form="laca-ov-del-<?php echo esc_attr($ovId); ?>"
                                                            class="button button-small button-link-delete"
                                                        >
                                                            <?php esc_html_e('Xoá', 'laca'); ?>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>

                                <p class="laca-lut-page__actions">
                                    <button type="submit" class="button button-secondary">
                                        <?php esc_html_e('Lưu thay đổi lớp phủ', 'laca'); ?>
                                    </button>
                                </p>
                            </form>

                            <?php foreach ($overlays as $ov) : ?>
                                <form
                                    id="laca-ov-del-<?php echo esc_attr($ov['id']); ?>"
                                    method="post"
                                    action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                                    class="laca-lut-sources__delete-form"
                                >
                                    <input type="hidden" name="action" value="<?php echo esc_attr(self::OVERLAY_DELETE_ACTION); ?>" />
                                    <input type="hidden" name="laca_overlay_id" value="<?php echo esc_attr($ov['id']); ?>" />
                                    <?php wp_nonce_field('laca_overlay_delete_' . $ov['id']); ?>
                                </form>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="laca-card">
                    <div class="laca-card__header">
                        <h2 class="laca-card__header-title"><?php esc_html_e('Tải lên lớp phủ (JPEG / PNG / WebP)', 'laca'); ?></h2>
                        <p class="laca-card__header-description">
                            <?php esc_html_e('Hỗ trợ tải nhiều ảnh lớp phủ cùng lúc (256–8000 px, mỗi tệp ≤ 15 MB). Ảnh được xử lý lại (≤ 4000 px) và tạo ảnh thu nhỏ tự động.', 'laca'); ?>
                        </p>
                    </div>
                    <div class="laca-card__body">
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data" class="laca-overlay-upload-form">
                            <input type="hidden" name="action" value="<?php echo esc_attr(self::OVERLAY_UPLOAD_ACTION); ?>" />
                            <?php wp_nonce_field(self::OVERLAY_UPLOAD_NONCE); ?>

                            <table class="form-table" role="presentation">
                                <tbody>
                                    <tr>
                                        <th scope="row">
                                            <label for="laca-overlay-name"><?php esc_html_e('Tên hiển thị', 'laca'); ?></label>
                                        </th>
                                        <td>
                                            <input
                                                type="text"
                                                id="laca-overlay-name"
                                                name="laca_overlay_name"
                                                class="regular-text"
                                                maxlength="80"
                                                placeholder="<?php esc_attr_e('vd: Light Leak 35mm Ấm', 'laca'); ?>"
                                            />
                                            <p class="description">
                                                <?php esc_html_e('Chỉ áp dụng khi chọn đúng 1 tệp; khi chọn nhiều tệp sẽ tự lấy theo tên tệp.', 'laca'); ?>
                                            </p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="laca-overlay-type"><?php esc_html_e('Loại lớp phủ', 'laca'); ?></label>
                                        </th>
                                        <td>
                                            <select id="laca-overlay-type" name="laca_overlay_type" class="regular-text">
                                                <option value="auto"><?php esc_html_e('Tự nhận theo tên tệp', 'laca'); ?></option>
                                                <?php foreach ($overlayTypes as $tk => $tl) : ?>
                                                    <option value="<?php echo esc_attr($tk); ?>"><?php echo esc_html($tl); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <p class="description">
                                                <?php esc_html_e('Tự nhận: tên chứa leak/light → Lọt sáng; dust/scratch → Bụi/xước; grain/noise → Hạt phim.', 'laca'); ?>
                                            </p>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <label for="laca-overlay-file"><?php esc_html_e('Chọn một hoặc nhiều ảnh lớp phủ', 'laca'); ?></label>
                                        </th>
                                        <td>
                                            <input
                                                type="file"
                                                id="laca-overlay-file"
                                                name="laca_overlay_files[]"
                                                accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
                                                multiple
                                                required
                                            />
                                            <p class="description">
                                                <?php
                                                echo esc_html(
                                                    sprintf(
                                                        /* translators: 1: max files per batch, 2: max upload size per file, 3: PHP max_file_uploads, 4: PHP post_max_size */
                                                        __('Tối đa %1$d tệp/lần (mỗi tệp ≤ 15 MB). Giới hạn máy chủ hiện tại: mỗi tệp %2$s · max_file_uploads = %3$d · post_max_size = %4$s.', 'laca'),
                                                        $effectiveMaxCnt,
                                                        size_format($maxUploadBytes),
                                                        $phpMaxFileCount,
                                                        $postMaxRaw !== '' ? $postMaxRaw : '—'
                                                    )
                                                );
                                                ?>
                                            </p>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>

                            <p class="laca-lut-page__actions">
                                <button type="submit" class="button button-primary">
                                    <?php esc_html_e('Tải lên lớp phủ', 'laca'); ?>
                                </button>
                            </p>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Hàng 3: Nguồn LUT miễn phí -->
            <?php
            $this->renderSourcesCard(
                LutSources::GROUP_LUT,
                'laca-lut-sources',
                __('Nguồn LUT miễn phí', 'laca'),
                __('Theo dõi các nguồn LUT đã tải về và ghi chú gói/màu bạn đã lấy để tránh tải trùng.', 'laca'),
                __('vd: đã tải gói Cinematic, Moody', 'laca'),
                __('Giấy phép ghi theo mô tả của nguồn, hãy tự kiểm tra trên trang trước khi dùng.', 'laca'),
                __('vd: FreshLUTs', 'laca'),
                $lutSources
            );
            ?>

            <!-- Hàng 4: Nguồn lớp phủ miễn phí -->
            <?php
            $this->renderSourcesCard(
                LutSources::GROUP_OVERLAY,
                'laca-overlay-sources',
                __('Nguồn lớp phủ miễn phí', 'laca'),
                __('Theo dõi các bộ texture hạt phim, bụi/xước và lọt sáng đã tải về cùng ghi chú sử dụng.', 'laca'),
                __('vd: đã tải 30 Film Dust, chọn 5 tệp sạch nhất', 'laca'),
                __('Giấy phép theo mô tả của nguồn, tự kiểm tra trước khi dùng; nhiều gói chỉ cho dùng, không cho phát hành lại.', 'laca'),
                __('vd: TextureLabs', 'laca'),
                $overlaySources
            );
            ?>

            <!-- Hàng 5: Lưu ý -->
            <div class="laca-card laca-lut-page__notes">
                <div class="laca-card__header">
                    <h2 class="laca-card__header-title"><?php esc_html_e('Lưu ý khi chọn & sử dụng LUT & lớp phủ', 'laca'); ?></h2>
                </div>
                <div class="laca-card__body">
                    <ul>
                        <li>
                            <?php esc_html_e('Chỉ dùng LUT dành cho ảnh thường (Rec.709 / sRGB). Không dùng LUT dành cho footage log/flat (S-Log, C-Log, V-Log…) vì sẽ làm ảnh cháy sáng hoặc bệt tương phản.', 'laca'); ?>
                        </li>
                        <li>
                            <?php esc_html_e('Với lớp phủ nền đen (lọt sáng, bụi trắng trên nền đen), dùng chế độ hoà trộn Screen; với bụi/vết xước tối trên nền trắng, dùng Multiply.', 'laca'); ?>
                        </li>
                        <li>
                            <?php esc_html_e('Tự kiểm tra giấy phép trước khi tải về: giấy phép CC0 dùng thoải mái, CC BY cần ghi công tác giả, còn các gói "free" thương mại thường cấm đóng gói/phát hành lại.', 'laca'); ?>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <?php
    }
}
