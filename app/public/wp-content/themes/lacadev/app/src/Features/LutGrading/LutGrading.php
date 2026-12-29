<?php

namespace App\Features\LutGrading;

use WP_Post;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Bootstrap for in-Media-Library 3D LUT color grading (lacadev theme only).
 */
class LutGrading
{
    public const META_HISTORY   = '_laca_lut_applied';
    public const META_VERSION   = '_laca_lut_ver';
    private const SCRIPT_HANDLE = 'laca-lut-grading';
    private const STYLE_HANDLE  = 'laca-lut-grading';

    private static bool $booted = false;

    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        $instance = new self();
        $instance->register();
    }

    public function register(): void
    {
        if (is_admin()) {
            (new LutSettingsPage())->register();
            add_action('wp_enqueue_media', [$this, 'enqueueMediaAssets']);
            add_action('admin_enqueue_scripts', [$this, 'enqueueAttachmentEditAssets']);
            add_action('attachment_submitbox_misc_actions', [$this, 'renderEditScreenButton']);
        }

        (new LutRestController())->register();

        // Cache-busting query `?v={_laca_lut_ver}` (priority 30: runs after MediaOffload priority 20)
        add_filter('wp_get_attachment_url', [$this, 'filterAttachmentUrl'], 30, 2);
        add_filter('wp_get_attachment_image_src', [$this, 'filterImageSrc'], 30, 2);
        add_filter('wp_calculate_image_srcset', [$this, 'filterSrcset'], 30, 5);
    }

    /**
     * Enqueue LUT grading modal JS/CSS whenever the WordPress Media Library is loaded.
     */
    public function enqueueMediaAssets(): void
    {
        if (!current_user_can('upload_files')) {
            return;
        }
        $this->doEnqueueAssets();
    }

    /**
     * Also enqueue on single attachment edit screen (`post.php?post=ID&action=edit`) and `laca-lut-library`.
     */
    public function enqueueAttachmentEditAssets(string $hookSuffix): void
    {
        if (str_ends_with($hookSuffix, '_page_' . LutSettingsPage::PAGE_SLUG)) {
            $this->enqueueStyleOnly();
            return;
        }

        if ($hookSuffix !== 'post.php' || !current_user_can('upload_files')) {
            return;
        }

        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if ($screen && $screen->post_type === 'attachment') {
            $this->doEnqueueAssets();
        }
    }

    private function enqueueStyleOnly(): void
    {
        $themeRootDir = dirname(get_stylesheet_directory());
        $themeRootUri = dirname(get_stylesheet_directory_uri());
        $cssFile      = $themeRootDir . '/dist/styles/lut-grading.css';
        if (is_file($cssFile)) {
            wp_enqueue_style(
                self::STYLE_HANDLE,
                $themeRootUri . '/dist/styles/lut-grading.css',
                [],
                (string) filemtime($cssFile)
            );
        }
    }

    private function doEnqueueAssets(): void
    {
        $this->enqueueStyleOnly();

        if (wp_script_is(self::SCRIPT_HANDLE, 'enqueued')) {
            return;
        }

        $themeRootDir = dirname(get_stylesheet_directory());
        $themeRootUri = dirname(get_stylesheet_directory_uri());
        $jsFile       = $themeRootDir . '/dist/lut-grading.js';
        if (!is_file($jsFile)) {
            return;
        }

        $deps = (doing_action('wp_enqueue_media') || wp_script_is('media-views', 'enqueued'))
            ? ['media-views']
            : [];

        wp_enqueue_script(
            self::SCRIPT_HANDLE,
            $themeRootUri . '/dist/lut-grading.js',
            $deps,
            (string) filemtime($jsFile),
            true
        );

        wp_localize_script(
            self::SCRIPT_HANDLE,
            'lacaLutGrading',
            [
                'restBase'        => untrailingslashit(rest_url(LutRestController::REST_NAMESPACE)),
                'nonce'           => wp_create_nonce('wp_rest'),
                'mediaOffloadUrl' => admin_url('admin.php?page=laca-media-offload'),
                'lutLibraryUrl'   => admin_url('admin.php?page=' . LutSettingsPage::PAGE_SLUG),
                'allowedMimes'    => ['image/jpeg', 'image/png', 'image/webp'],
                'i18n'            => [
                    'openButton'         => __('Chỉnh màu (LUT)', 'laca'),
                    'dialogLabel'        => __('Chỉnh màu ảnh (LUT & lớp phủ)', 'laca'),
                    'close'              => __('Đóng', 'laca'),
                    'nonePreset'         => __('Không', 'laca'),
                    'lutSection'         => __('Bộ lọc màu (LUT)', 'laca'),
                    'intensityLabel'     => __('Cường độ', 'laca'),
                    'grainSection'       => __('Hạt phim tự sinh', 'laca'),
                    'grainAmountLabel'   => __('Hạt phim', 'laca'),
                    'grainSizeLabel'     => __('Cỡ hạt', 'laca'),
                    'grainReseed'        => __('Đổi mẫu hạt', 'laca'),
                    'overlaySection'     => __('Lớp phủ texture', 'laca'),
                    'overlayBlendLabel'  => __('Chế độ hoà trộn', 'laca'),
                    'overlayOpacityLabel' => __('Độ mờ', 'laca'),
                    'overlayFlipH'       => __('Lật ngang', 'laca'),
                    'overlayFlipV'       => __('Lật dọc', 'laca'),
                    'overlayRotateLabel' => __('Xoay', 'laca'),
                    'overlayHint'        => __('Lớp phủ nền đen (lọt sáng, bụi trắng trên nền đen) nên chọn chế độ Screen.', 'laca'),
                    'overlayEmptyHint'   => __('Chưa có lớp phủ nào trong thư viện. Tải thêm tại trang Thư viện LUT & lớp phủ.', 'laca'),
                    'resetButton'        => __('Đặt lại', 'laca'),
                    'blendModes'         => [
                        'screen'     => __('Screen (sáng — nền đen)', 'laca'),
                        'multiply'   => __('Multiply (tối — nền trắng)', 'laca'),
                        'overlay'    => __('Overlay', 'laca'),
                        'soft_light' => __('Soft light', 'laca'),
                        'lighten'    => __('Lighten', 'laca'),
                        'darken'     => __('Darken', 'laca'),
                    ],
                    'splitHint'          => __('Kéo thanh chia để so sánh · Giữ phím \\ để xem ảnh gốc', 'laca'),
                    'beforeLabel'        => __('Trước', 'laca'),
                    'afterLabel'         => __('Sau', 'laca'),
                    'overwriteNotice'    => __('Ảnh sẽ bị ghi đè, không hoàn tác được.', 'laca'),
                    'applyButton'        => __('Áp dụng & ghi đè', 'laca'),
                    'confirmTitle'       => __('Xác nhận ghi đè ảnh gốc?', 'laca'),
                    'confirmMessage'     => __('Ảnh gốc và các cỡ ảnh thu nhỏ sẽ được ghi đè bằng bản đã chỉnh màu và không thể khôi phục.', 'laca'),
                    'confirmProceed'     => __('Đồng ý ghi đè', 'laca'),
                    'cancel'             => __('Huỷ', 'laca'),
                    'loadingLuts'        => __('Đang tải danh sách LUT…', 'laca'),
                    'loadingImage'       => __('Đang tải ảnh…', 'laca'),
                    'loadingOverlay'     => __('Đang tải lớp phủ…', 'laca'),
                    'renderingLut'       => __('Đang áp LUT…', 'laca'),
                    'applying'           => __('Đang xuất và ghi đè ảnh…', 'laca'),
                    'selectEffectFirst'  => __('Hãy chọn LUT, bật hạt phim hoặc chọn lớp phủ trước khi áp dụng.', 'laca'),
                    'loadLutsError'      => __('Không tải được danh sách LUT.', 'laca'),
                    'loadOverlaysError'  => __('Không tải được danh sách lớp phủ.', 'laca'),
                    'loadOverlayImgErr'  => __('Không tải được ảnh lớp phủ đã chọn.', 'laca'),
                    'loadLutFileError'   => __('Không tải hoặc đọc được tệp LUT (.cube).', 'laca'),
                    'loadImageError'     => __('Không tải được ảnh để xem trước.', 'laca'),
                    'corsError'          => __('Trình duyệt chặn đọc pixel do thiếu cấu hình CORS trên domain ảnh. Hãy cấu hình CORS Policy cho bucket R2 theo hướng dẫn tại trang Media Offload.', 'laca'),
                    'corsLinkText'       => __('Mở trang Media Offload', 'laca'),
                    'maxTexError'        => __('Ảnh vượt quá giới hạn kích thước texture của GPU trên máy này.', 'laca'),
                    'applyError'         => __('Ghi đè ảnh thất bại. Vui lòng thử lại.', 'laca'),
                    'manageLuts'         => __('Quản lý thư viện LUT & lớp phủ', 'laca'),
                    'fallbackCpuNote'    => __('Đang xử lý bằng CPU (trình duyệt không bật WebGL2).', 'laca'),
                ],
            ]
        );
    }

    /**
     * Render "Chỉnh màu (LUT)" button inside the attachment edit screen publish box (`post.php?post=ID&action=edit`).
     */
    public function renderEditScreenButton(): void
    {
        global $post;
        if (!$post instanceof WP_Post || $post->post_type !== 'attachment') {
            return;
        }
        $mime = (string) get_post_mime_type($post->ID);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return;
        }
        if (!current_user_can('upload_files') || !current_user_can('edit_post', $post->ID)) {
            return;
        }

        $url = (string) wp_get_attachment_url($post->ID);
        if ($url === '') {
            return;
        }
        ?>
        <div class="misc-pub-section laca-lut-edit-action">
            <button
                type="button"
                class="button button-secondary laca-lut-open-btn"
                data-attachment-id="<?php echo esc_attr((string) $post->ID); ?>"
                data-attachment-url="<?php echo esc_url($url); ?>"
                data-attachment-mime="<?php echo esc_attr($mime); ?>"
                data-attachment-title="<?php echo esc_attr(get_the_title($post)); ?>"
            >
                <?php esc_html_e('Chỉnh màu (LUT)', 'laca'); ?>
            </button>
        </div>
        <?php
    }

    private static function getVersion(int $attachmentId): int
    {
        if ($attachmentId <= 0) {
            return 0;
        }
        $ver = get_post_meta($attachmentId, self::META_VERSION, true);
        return is_numeric($ver) ? max(0, (int) $ver) : 0;
    }

    private static function appendVersion(string $url, int $attachmentId): string
    {
        if ($url === '') {
            return $url;
        }
        $ver = self::getVersion($attachmentId);
        if ($ver <= 0) {
            return $url;
        }
        return (string) add_query_arg('v', (string) $ver, $url);
    }

    public function filterAttachmentUrl(string $url, int $attachmentId): string
    {
        return self::appendVersion($url, $attachmentId);
    }

    /**
     * @param array{0: string, 1: int, 2: int, 3: bool}|false $image
     * @param int|string                                      $attachmentId
     * @return array{0: string, 1: int, 2: int, 3: bool}|false
     */
    public function filterImageSrc($image, $attachmentId)
    {
        if (!is_array($image) || empty($image[0]) || !is_string($image[0])) {
            return $image;
        }
        $image[0] = self::appendVersion($image[0], (int) $attachmentId);
        return $image;
    }

    /**
     * @param array<int, array{url: string, descriptor: string, value: int}>|false $sources
     * @param array<int, int>                                                      $sizeArray
     * @param string                                                               $imageSrc
     * @param array<string, mixed>                                                 $imageMeta
     * @param int                                                                  $attachmentId
     * @return array<int, array{url: string, descriptor: string, value: int}>|false
     */
    public function filterSrcset($sources, $sizeArray, $imageSrc, $imageMeta, $attachmentId)
    {
        if (!is_array($sources)) {
            return $sources;
        }
        $ver = self::getVersion((int) $attachmentId);
        if ($ver <= 0) {
            return $sources;
        }
        foreach ($sources as $key => $source) {
            if (is_array($source) && !empty($source['url']) && is_string($source['url'])) {
                $sources[$key]['url'] = (string) add_query_arg('v', (string) $ver, $source['url']);
            }
        }
        return $sources;
    }
}
