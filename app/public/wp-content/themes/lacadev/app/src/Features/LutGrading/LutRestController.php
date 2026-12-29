<?php

namespace App\Features\LutGrading;

use App\Features\MediaOffload\MediaOffload;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * REST endpoints for listing LUT presets, overlay textures, and overwriting an attachment
 * with its graded image (LUT + procedural film grain + overlay texture).
 */
class LutRestController
{
    public const REST_NAMESPACE  = 'laca/v1';
    public const MAX_IMAGE_BYTES = 26214400; // 25 MB
    private const LOCK_PREFIX    = 'laca_lut_lock_';
    private const ALLOWED_MIMES  = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
        register_rest_route(
            self::REST_NAMESPACE,
            '/luts',
            [
                'methods'             => 'GET',
                'callback'            => [$this, 'getLuts'],
                'permission_callback' => static function (): bool {
                    return current_user_can('upload_files');
                },
            ]
        );

        register_rest_route(
            self::REST_NAMESPACE,
            '/overlays',
            [
                'methods'             => 'GET',
                'callback'            => [$this, 'getOverlays'],
                'permission_callback' => static function (): bool {
                    return current_user_can('upload_files');
                },
            ]
        );

        register_rest_route(
            self::REST_NAMESPACE,
            '/media/(?P<id>\d+)/lut',
            [
                'methods'             => 'POST',
                'callback'            => [$this, 'applyLut'],
                'permission_callback' => static function (WP_REST_Request $request): bool {
                    $id = (int) $request->get_param('id');
                    return $id > 0
                        && current_user_can('upload_files')
                        && current_user_can('edit_post', $id);
                },
                'args'                => [
                    'id' => [
                        'validate_callback' => static function ($param): bool {
                            return is_numeric($param) && (int) $param > 0;
                        },
                    ],
                ],
            ]
        );
    }

    /**
     * GET laca/v1/luts
     */
    public function getLuts(): WP_REST_Response
    {
        return new WP_REST_Response(LutLibrary::getPublicList(), 200);
    }

    /**
     * GET laca/v1/overlays
     */
    public function getOverlays(): WP_REST_Response
    {
        return new WP_REST_Response(OverlayLibrary::getPublicList(), 200);
    }

    /**
     * POST laca/v1/media/(?P<id>\d+)/lut
     *
     * @return WP_REST_Response|WP_Error
     */
    public function applyLut(WP_REST_Request $request)
    {
        $id           = (int) $request->get_param('id');
        $rawLutId     = $request->get_param('lut_id');
        $lutId        = is_scalar($rawLutId) ? sanitize_text_field((string) $rawLutId) : 'none';
        if ($lutId === '') {
            $lutId = 'none';
        }
        $rawIntensity = $request->get_param('intensity');
        $intensity    = is_numeric($rawIntensity) ? (int) round((float) $rawIntensity) : 100;

        $rawOverlayId = $request->get_param('overlay_id');
        $overlayId    = is_scalar($rawOverlayId) ? sanitize_key((string) $rawOverlayId) : '';

        $rawBlend     = $request->get_param('overlay_blend');
        $overlayBlend = is_scalar($rawBlend) ? sanitize_key((string) $rawBlend) : '';

        $rawOpacity     = $request->get_param('overlay_opacity');
        $overlayOpacity = is_numeric($rawOpacity) ? (int) round((float) $rawOpacity) : ($overlayId !== '' ? 70 : 0);

        $rawGrain = $request->get_param('grain');
        $grain    = is_numeric($rawGrain) ? (int) round((float) $rawGrain) : 0;

        $files = $request->get_file_params();
        if (empty($files['file']) || !is_array($files['file'])) {
            return new WP_Error('lut_missing_file', __('Thiếu tệp ảnh kết quả gửi lên.', 'laca'), ['status' => 400]);
        }

        $upload  = $files['file'];
        $errCode = isset($upload['error']) ? (int) $upload['error'] : UPLOAD_ERR_NO_FILE;
        $tmpPath = isset($upload['tmp_name']) && is_string($upload['tmp_name']) ? $upload['tmp_name'] : '';
        $size    = isset($upload['size']) ? (int) $upload['size'] : 0;

        if ($errCode !== UPLOAD_ERR_OK || $tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return new WP_Error('lut_invalid_upload', __('Tệp ảnh tải lên không hợp lệ.', 'laca'), ['status' => 400]);
        }

        if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
            return new WP_Error('lut_file_too_large', __('Ảnh kết quả vượt quá giới hạn 25 MB.', 'laca'), ['status' => 400]);
        }

        $clientName = isset($upload['name']) && is_string($upload['name']) ? basename($upload['name']) : '';

        return $this->applyGradedFile(
            $id,
            $tmpPath,
            $clientName,
            $lutId,
            $intensity,
            $overlayId,
            $overlayBlend,
            $overlayOpacity,
            $grain
        );
    }

    /**
     * Validate and overwrite an attachment with a graded image file on disk.
     *
     * @return WP_REST_Response|WP_Error
     */
    private function applyGradedFile(
        int $id,
        string $tmpPath,
        string $clientName,
        string $lutId,
        int $intensity,
        string $overlayId = '',
        string $overlayBlend = '',
        int $overlayOpacity = 0,
        int $grain = 0
    ) {
        $post = get_post($id);
        if (!$post instanceof \WP_Post || $post->post_type !== 'attachment' || !wp_attachment_is_image($id)) {
            return new WP_Error('lut_not_image', __('Tệp đính kèm không tồn tại hoặc không phải ảnh.', 'laca'), ['status' => 404]);
        }

        $origMime = (string) get_post_mime_type($id);
        if (!isset(self::ALLOWED_MIMES[$origMime])) {
            return new WP_Error('lut_unsupported_mime', __('Chỉ hỗ trợ chỉnh màu LUT cho ảnh JPEG, PNG và WebP.', 'laca'), ['status' => 400]);
        }

        $lut = null;
        if ($lutId !== '' && $lutId !== 'none') {
            $lut = LutLibrary::findById($lutId);
            if ($lut === null) {
                return new WP_Error('lut_not_found', __('LUT được chọn không tồn tại trong thư viện.', 'laca'), ['status' => 400]);
            }
        }

        if ($intensity < 0 || $intensity > 100) {
            return new WP_Error('lut_invalid_intensity', __('Cường độ LUT phải từ 0 đến 100.', 'laca'), ['status' => 400]);
        }

        $overlay = null;
        if ($overlayId !== '') {
            $overlay = OverlayLibrary::findById($overlayId);
            if ($overlay === null) {
                return new WP_Error('overlay_not_found', __('Lớp phủ được chọn không tồn tại trong thư viện.', 'laca'), ['status' => 400]);
            }
        }

        if ($overlayBlend !== '' && !in_array($overlayBlend, OverlayLibrary::ALLOWED_BLENDS, true)) {
            return new WP_Error('overlay_invalid_blend', __('Chế độ hoà trộn lớp phủ không hợp lệ.', 'laca'), ['status' => 400]);
        }

        if ($overlayOpacity < 0 || $overlayOpacity > 100) {
            return new WP_Error('overlay_invalid_opacity', __('Độ mờ lớp phủ phải từ 0 đến 100.', 'laca'), ['status' => 400]);
        }

        if ($grain < 0 || $grain > 100) {
            return new WP_Error('lut_invalid_grain', __('Cường độ hạt phim phải từ 0 đến 100.', 'laca'), ['status' => 400]);
        }

        $hasLutEffect     = ($lut !== null && $intensity > 0);
        $hasOverlayEffect = ($overlay !== null && $overlayOpacity > 0);
        $hasGrainEffect   = ($grain > 0);

        if (!$hasLutEffect && !$hasOverlayEffect && !$hasGrainEffect) {
            return new WP_Error('lut_no_effect', __('Chưa chọn hiệu ứng nào.', 'laca'), ['status' => 400]);
        }

        if (!is_file($tmpPath) || !is_readable($tmpPath)) {
            return new WP_Error('lut_invalid_upload', __('Tệp ảnh tải lên không hợp lệ.', 'laca'), ['status' => 400]);
        }

        $fileSize = (int) filesize($tmpPath);
        if ($fileSize <= 0 || $fileSize > self::MAX_IMAGE_BYTES) {
            return new WP_Error('lut_file_too_large', __('Ảnh kết quả vượt quá giới hạn 25 MB.', 'laca'), ['status' => 400]);
        }

        // Verify real mime via both getimagesize and wp_check_filetype_and_ext
        $imgInfo = @getimagesize($tmpPath);
        if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1]) || empty($imgInfo['mime'])) {
            return new WP_Error('lut_not_valid_image', __('Tệp gửi lên không phải ảnh hợp lệ.', 'laca'), ['status' => 400]);
        }

        $realMime  = (string) $imgInfo['mime'];
        $checkName = $clientName !== '' ? basename($clientName) : ('graded.' . self::ALLOWED_MIMES[$origMime]);
        $checked   = wp_check_filetype_and_ext($tmpPath, $checkName, [
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png'          => 'image/png',
            'webp'         => 'image/webp',
        ]);
        $checkedType = is_array($checked) && !empty($checked['type']) ? (string) $checked['type'] : '';

        if ($realMime !== $origMime || $checkedType !== $origMime) {
            return new WP_Error(
                'lut_mime_mismatch',
                __('Định dạng ảnh gửi lên không khớp với định dạng gốc của tệp đính kèm.', 'laca'),
                ['status' => 400]
            );
        }

        $attachedFile = get_attached_file($id);
        if (!is_string($attachedFile) || $attachedFile === '') {
            return new WP_Error('lut_missing_path', __('Không xác định được đường dẫn tệp ảnh gốc.', 'laca'), ['status' => 500]);
        }

        // Compare uploaded dimensions against active attachment file dimensions
        $expectedW = 0;
        $expectedH = 0;
        if (is_file($attachedFile)) {
            $origInfo = @getimagesize($attachedFile);
            if (is_array($origInfo) && !empty($origInfo[0]) && !empty($origInfo[1])) {
                $expectedW = (int) $origInfo[0];
                $expectedH = (int) $origInfo[1];
            }
        }
        $oldMeta = wp_get_attachment_metadata($id);
        if (($expectedW === 0 || $expectedH === 0) && is_array($oldMeta)) {
            $expectedW = isset($oldMeta['width']) ? (int) $oldMeta['width'] : 0;
            $expectedH = isset($oldMeta['height']) ? (int) $oldMeta['height'] : 0;
        }

        if ($expectedW <= 0 || $expectedH <= 0 || (int) $imgInfo[0] !== $expectedW || (int) $imgInfo[1] !== $expectedH) {
            return new WP_Error(
                'lut_dimensions_mismatch',
                __('Kích thước ảnh gửi lên không khớp với kích thước của ảnh gốc đang dùng.', 'laca'),
                ['status' => 400]
            );
        }

        // Fail early before touching disk if attachment is offloaded on R2 while Media Offload is inactive/unconfigured
        $isOffloaded = false;
        if (class_exists(MediaOffload::class)) {
            $offloadMeta = get_post_meta($id, MediaOffload::META_KEY, true);
            if (is_array($offloadMeta) && !empty($offloadMeta['files'])) {
                $isOffloaded = true;
                if (!MediaOffload::isActive()) {
                    return new WP_Error(
                        'lut_offload_inactive',
                        __('Ảnh này đang nằm trên Cloudflare R2 nhưng Media Offload đang tắt hoặc thiếu khoá kết nối. Hãy bật lại Media Offload (hoặc kéo ảnh về hosting) rồi chỉnh màu.', 'laca'),
                        ['status' => 409]
                    );
                }
            }
        }

        // Concurrency lock (60s)
        $lockKey = self::LOCK_PREFIX . $id;
        if (get_transient($lockKey) !== false) {
            return new WP_Error(
                'lut_in_progress',
                __('Ảnh này đang được xử lý chỉnh màu ở một yêu cầu khác. Vui lòng thử lại sau ít giây.', 'laca'),
                ['status' => 409]
            );
        }
        set_transient($lockKey, time(), 60);

        $disableBigThreshold = static function (): bool {
            return false;
        };

        try {
            $dir = dirname($attachedFile);
            if (!is_dir($dir) && !wp_mkdir_p($dir)) {
                return new WP_Error('lut_dir_unwritable', __('Không tạo được thư mục chứa ảnh trên máy chủ.', 'laca'), ['status' => 500]);
            }

            // Write atomically via temp file in the same directory then rename
            $tmpTarget = $dir . '/.laca-lut-' . strtolower(wp_generate_password(10, false, false)) . '.tmp';
            if (!@copy($tmpPath, $tmpTarget)) {
                return new WP_Error('lut_write_failed', __('Không thể ghi tệp ảnh tạm trên máy chủ.', 'laca'), ['status' => 500]);
            }
            @chmod($tmpTarget, 0644);

            if (!@rename($tmpTarget, $attachedFile)) {
                @unlink($tmpTarget);
                return new WP_Error('lut_overwrite_failed', __('Không thể ghi đè tệp ảnh gốc trên máy chủ.', 'laca'), ['status' => 500]);
            }

            // Remove old intermediate sizes and pre-scale original_image (avoid leaving ungraded copies)
            $realDir      = realpath($dir);
            $realAttached = realpath($attachedFile);
            if (is_array($oldMeta) && $realDir !== false) {
                if (!empty($oldMeta['sizes']) && is_array($oldMeta['sizes'])) {
                    foreach ($oldMeta['sizes'] as $sizeData) {
                        if (!is_array($sizeData) || empty($sizeData['file']) || !is_string($sizeData['file'])) {
                            continue;
                        }
                        $candidate = realpath($dir . '/' . basename($sizeData['file']));
                        if (
                            $candidate !== false
                            && $candidate !== $realAttached
                            && str_starts_with($candidate, $realDir . DIRECTORY_SEPARATOR)
                            && is_file($candidate)
                        ) {
                            @unlink($candidate);
                        }
                    }
                }
                if (!empty($oldMeta['original_image']) && is_string($oldMeta['original_image'])) {
                    $origCandidate = realpath($dir . '/' . basename($oldMeta['original_image']));
                    if (
                        $origCandidate !== false
                        && $origCandidate !== $realAttached
                        && str_starts_with($origCandidate, $realDir . DIRECTORY_SEPARATOR)
                        && is_file($origCandidate)
                    ) {
                        @unlink($origCandidate);
                    }
                }
            }

            if (!function_exists('wp_create_image_subsizes')) {
                require_once ABSPATH . 'wp-admin/includes/image.php';
            }

            add_filter('big_image_size_threshold', $disableBigThreshold, 999);
            try {
                $newMeta = wp_create_image_subsizes($attachedFile, $id);
            } finally {
                remove_filter('big_image_size_threshold', $disableBigThreshold, 999);
            }

            if (is_array($newMeta) && $newMeta !== []) {
                unset($newMeta['original_image']);
                update_post_meta($id, '_wp_attachment_metadata', $newMeta);
            } else {
                $newMeta = wp_get_attachment_metadata($id);
            }

            // Record history (max 10 items) and cache-busting version
            $history = get_post_meta($id, LutGrading::META_HISTORY, true);
            if (!is_array($history)) {
                $history = [];
            }
            $effectiveBlend = $overlay !== null
                ? ($overlayBlend !== '' ? $overlayBlend : (string) $overlay['blend_default'])
                : '';

            array_unshift($history, [
                'lut_id'          => $lut !== null ? (string) $lut['id'] : 'none',
                'name'            => $lut !== null ? (string) $lut['name'] : '',
                'intensity'       => $lut !== null ? $intensity : 0,
                'overlay_id'      => $overlay !== null ? (string) $overlay['id'] : '',
                'overlay_name'    => $overlay !== null ? (string) $overlay['name'] : '',
                'overlay_blend'   => $effectiveBlend,
                'overlay_opacity' => $overlay !== null ? $overlayOpacity : 0,
                'grain'           => $grain,
                'user_id'         => get_current_user_id(),
                'time'            => time(),
            ]);
            update_post_meta($id, LutGrading::META_HISTORY, array_slice($history, 0, 10));

            $ver = time();
            update_post_meta($id, LutGrading::META_VERSION, $ver);

            // Re-upload ONCE to Cloudflare R2 if this attachment is already offloaded
            if ($isOffloaded && class_exists(MediaOffload::class)) {
                $offloadRes = MediaOffload::offloadAttachment($id, is_array($newMeta) ? $newMeta : null, true);
                if (empty($offloadRes['ok'])) {
                    $reason = isset($offloadRes['reason']) ? (string) $offloadRes['reason'] : 'unknown';
                    error_log('[laca-lut] R2 re-offload failed for attachment #' . $id . ' (reason=' . $reason . ')');
                    return new WP_Error(
                        'lut_r2_sync_failed',
                        __('Ảnh trên máy chủ đã được ghi đè, nhưng đồng bộ lại lên Cloudflare R2 thất bại. Hãy kiểm tra kết nối R2 hoặc đẩy lại tệp.', 'laca'),
                        ['status' => 502]
                    );
                }
            }

            $sizesResponse = [];
            if (is_array($newMeta) && !empty($newMeta['sizes']) && is_array($newMeta['sizes'])) {
                foreach (array_keys($newMeta['sizes']) as $sizeName) {
                    $src = wp_get_attachment_image_src($id, (string) $sizeName);
                    if (is_array($src)) {
                        $sizesResponse[(string) $sizeName] = [
                            'url'    => (string) $src[0],
                            'width'  => (int) $src[1],
                            'height' => (int) $src[2],
                        ];
                    }
                }
            }

            return new WP_REST_Response(
                [
                    'success' => true,
                    'url'     => (string) wp_get_attachment_url($id),
                    'sizes'   => $sizesResponse,
                    'version' => $ver,
                ],
                200
            );
        } finally {
            delete_transient($lockKey);
        }
    }
}
