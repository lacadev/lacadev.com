<?php

namespace App\Features\MediaOffload;

use App\Helpers\Crypto;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Laca Admin -> Media Offload settings page (`admin.php?page=laca-media-offload`).
 *
 * - Non-secret settings live in option `laca_media_offload`.
 * - Optional admin-entered credentials live in `laca_media_offload_secret_keys` (autoload = no)
 *   with `secret_access_key` AEAD-encrypted via `App\Helpers\Crypto::encryptTagged()`.
 * - PHP constants (`LACA_R2_*` in wp-config.php / mu-plugin) always take priority over admin values.
 */
class OffloadSettingsPage
{
    public const PAGE_SLUG          = 'laca-media-offload';
    public const SETTINGS_GROUP     = 'laca_media_offload_group';
    public const CREDENTIALS_ACTION = 'laca_r2_save_credentials';
    public const CREDENTIALS_NONCE  = 'laca_r2_credentials';
    private const FEEDBACK_PREFIX   = 'laca_r2_cred_fb_';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'registerMenu'], 30);
        add_action('admin_init', [$this, 'registerSetting']);
        add_action('admin_post_' . self::CREDENTIALS_ACTION, [$this, 'handleSaveCredentials']);
    }

    public function registerMenu(): void
    {
        add_submenu_page(
            'laca-admin',
            __('Media Offload (Cloudflare R2)', 'laca'),
            __('Media Offload', 'laca'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'renderPage']
        );
    }

    public function registerSetting(): void
    {
        register_setting(
            self::SETTINGS_GROUP,
            MediaOffload::OPTION_KEY,
            [
                'type'              => 'array',
                'sanitize_callback' => [$this, 'sanitizeSettings'],
                'default'           => MediaOffload::getDefaults(),
            ]
        );
    }

    /**
     * Handle separate credential form POST (`admin-post.php?action=laca_r2_save_credentials`).
     */
    public function handleSaveCredentials(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(
                esc_html__('Bạn không có quyền thực hiện thao tác này.', 'laca'),
                esc_html__('Không có quyền', 'laca'),
                ['response' => 403]
            );
        }

        check_admin_referer(self::CREDENTIALS_NONCE);

        $userId = get_current_user_id();
        $fbKey  = self::FEEDBACK_PREFIX . $userId;

        if (!empty($_POST['laca_r2_clear_credentials'])) {
            delete_option(MediaOffload::CREDENTIALS_OPTION_KEY);
            set_transient($fbKey, ['cleared' => true, 'errors' => []], 60);
            wp_safe_redirect(add_query_arg('r2_saved', '1', admin_url('admin.php?page=' . self::PAGE_SLUG)));
            exit;
        }

        $prev = get_option(MediaOffload::CREDENTIALS_OPTION_KEY, []);
        if (!is_array($prev)) {
            $prev = [];
        }
        $next   = [
            'account_id'        => isset($prev['account_id']) && is_scalar($prev['account_id']) ? trim((string) $prev['account_id']) : '',
            'access_key_id'     => isset($prev['access_key_id']) && is_scalar($prev['access_key_id']) ? trim((string) $prev['access_key_id']) : '',
            'secret_access_key' => isset($prev['secret_access_key']) && is_scalar($prev['secret_access_key']) ? trim((string) $prev['secret_access_key']) : '',
            'bucket'            => isset($prev['bucket']) && is_scalar($prev['bucket']) ? trim((string) $prev['bucket']) : '',
            'public_url'        => isset($prev['public_url']) && is_scalar($prev['public_url']) ? trim((string) $prev['public_url']) : '',
        ];
        $errors = [];

        // 1. Account ID: 32 lowercase hex chars
        if (MediaOffload::credentialSource('LACA_R2_ACCOUNT_ID') !== 'constant' && array_key_exists('laca_r2_account_id', $_POST)) {
            $origAccount = is_scalar($_POST['laca_r2_account_id'])
                ? trim((string) wp_unslash($_POST['laca_r2_account_id']))
                : '';
            $rawAccount  = sanitize_text_field($origAccount);
            if ($origAccount === '') {
                $next['account_id'] = '';
            } elseif ($rawAccount === $origAccount && preg_match('/^[a-f0-9]{32}$/', $rawAccount) === 1) {
                $next['account_id'] = $rawAccount;
            } else {
                $errors['account_id'] = __('Account ID không hợp lệ: cần đúng 32 ký tự thập lục phân chữ thường (a–f, 0–9).', 'laca');
            }
        }

        // 2. Access Key ID: 20-64 alphanumeric chars (empty keeps saved value)
        if (MediaOffload::credentialSource('LACA_R2_ACCESS_KEY_ID') !== 'constant' && array_key_exists('laca_r2_access_key_id', $_POST)) {
            $origAccess = is_scalar($_POST['laca_r2_access_key_id'])
                ? trim((string) wp_unslash($_POST['laca_r2_access_key_id']))
                : '';
            $rawAccess  = sanitize_text_field($origAccess);
            if ($origAccess !== '') {
                if ($rawAccess === $origAccess && preg_match('/^[A-Za-z0-9]{20,64}$/', $rawAccess) === 1) {
                    $next['access_key_id'] = $rawAccess;
                } else {
                    $errors['access_key_id'] = __('Access Key ID không hợp lệ: chỉ gồm 20–64 ký tự chữ và số.', 'laca');
                }
            }
        }

        // 3. Secret Access Key (write-only): 32-128 alphanumeric chars, encrypted with Crypto::encryptTagged()
        if (MediaOffload::credentialSource('LACA_R2_SECRET_ACCESS_KEY') !== 'constant' && array_key_exists('laca_r2_secret_access_key', $_POST)) {
            $rawSecret = is_scalar($_POST['laca_r2_secret_access_key'])
                ? trim((string) wp_unslash($_POST['laca_r2_secret_access_key']))
                : '';
            if ($rawSecret !== '') {
                if (preg_match('/^[A-Za-z0-9]{32,128}$/', $rawSecret) !== 1) {
                    $errors['secret_access_key'] = __('Secret Access Key không hợp lệ: chỉ gồm 32–128 ký tự chữ và số.', 'laca');
                } else {
                    $encrypted = Crypto::encryptTagged($rawSecret);
                    if ($encrypted === '') {
                        $errors['secret_access_key'] = __('Không thể mã hoá Secret Access Key (kiểm tra AUTH_KEY hoặc LACA_CRYPTO_KEY trong wp-config.php).', 'laca');
                    } else {
                        $next['secret_access_key'] = $encrypted;
                    }
                }
            }
        }

        // 4. Bucket: 3-63 lowercase alphanumeric & hyphens, start/end alphanumeric
        if (MediaOffload::credentialSource('LACA_R2_BUCKET') !== 'constant' && array_key_exists('laca_r2_bucket', $_POST)) {
            $origBucket = is_scalar($_POST['laca_r2_bucket'])
                ? trim((string) wp_unslash($_POST['laca_r2_bucket']))
                : '';
            $rawBucket  = sanitize_text_field($origBucket);
            if ($origBucket === '') {
                $next['bucket'] = '';
            } elseif ($rawBucket === $origBucket && preg_match('/^[a-z0-9][a-z0-9-]{1,61}[a-z0-9]$/', $rawBucket) === 1) {
                $next['bucket'] = $rawBucket;
            } else {
                $errors['bucket'] = __('Tên Bucket không hợp lệ: dài 3–63 ký tự, chỉ dùng chữ thường, số và dấu gạch ngang (-).', 'laca');
            }
        }

        // 5. Public URL: strictly https://<host>, no path/query/fragment, no trailing slash
        if (MediaOffload::credentialSource('LACA_R2_PUBLIC_URL') !== 'constant' && array_key_exists('laca_r2_public_url', $_POST)) {
            $rawUrl = is_scalar($_POST['laca_r2_public_url'])
                ? trim((string) wp_unslash($_POST['laca_r2_public_url']))
                : '';
            if ($rawUrl === '') {
                $next['public_url'] = '';
            } else {
                $sanitizedUrl = rtrim(esc_url_raw($rawUrl, ['https']), '/');
                $parts        = wp_parse_url($sanitizedUrl);
                $scheme       = is_array($parts) && isset($parts['scheme']) ? strtolower((string) $parts['scheme']) : '';
                $host         = is_array($parts) && isset($parts['host']) ? (string) $parts['host'] : '';
                $path         = is_array($parts) && isset($parts['path']) ? (string) $parts['path'] : '';
                $query        = is_array($parts) && isset($parts['query']) ? (string) $parts['query'] : '';
                $fragment     = is_array($parts) && isset($parts['fragment']) ? (string) $parts['fragment'] : '';

                $validHttps = str_starts_with(strtolower($rawUrl), 'https://')
                    && $sanitizedUrl !== ''
                    && filter_var($sanitizedUrl, FILTER_VALIDATE_URL) !== false
                    && $scheme === 'https'
                    && $host !== ''
                    && ($path === '' || $path === '/')
                    && $query === ''
                    && $fragment === '';

                if ($validHttps) {
                    $next['public_url'] = $sanitizedUrl;
                } else {
                    $errors['public_url'] = __('Public URL không hợp lệ: bắt buộc bắt đầu bằng https://, chỉ chứa tên miền và không kèm đường dẫn hay tham số.', 'laca');
                }
            }
        }

        $hasAny = false;
        foreach ($next as $v) {
            if ($v !== '') {
                $hasAny = true;
                break;
            }
        }
        if ($hasAny) {
            update_option(MediaOffload::CREDENTIALS_OPTION_KEY, $next, false);
        } elseif (!empty($prev)) {
            delete_option(MediaOffload::CREDENTIALS_OPTION_KEY);
        }

        set_transient($fbKey, ['cleared' => false, 'errors' => $errors], 60);
        wp_safe_redirect(
            add_query_arg('r2_saved', empty($errors) ? '1' : '0', admin_url('admin.php?page=' . self::PAGE_SLUG))
        );
        exit;
    }

    /**
     * Sanitize settings and block disabling while attachments have deleted local copies.
     *
     * @param mixed $raw
     * @return array{enabled: bool, prefix: string, types: array{image: bool, video: bool, document: bool}, delete_local: bool, quota_gb: float, on_quota: string}
     */
    public function sanitizeSettings($raw): array
    {
        $prev     = MediaOffload::getSettings();
        $defaults = MediaOffload::getDefaults();
        $input    = is_array($raw) ? $raw : [];

        $enabled = !empty($input['enabled']);

        // Cannot enable without valid R2 credentials
        if ($enabled && !MediaOffload::hasCredentials()) {
            $enabled = false;
            add_settings_error(
                MediaOffload::OPTION_KEY,
                'missing_credentials',
                __('Chưa thể bật Media Offload vì thiếu thông tin kết nối R2. Hãy nhập ở khối "Kết nối Cloudflare R2" phía trên hoặc khai báo hằng số.', 'laca'),
                'error'
            );
        }

        // Block disabling while any offloaded attachment no longer has a local copy on hosting
        if ($prev['enabled'] && !$enabled) {
            $deletedCount = MediaOffload::countLocalDeletedAttachments();
            if ($deletedCount > 0) {
                $enabled = true;
                add_settings_error(
                    MediaOffload::OPTION_KEY,
                    'local_deleted_block_disable',
                    sprintf(
                        /* translators: %d: number of attachments without local copy on hosting */
                        _n(
                            'Không thể tắt Media Offload vì còn %d tệp đã xoá bản trên hosting. Hãy chạy "Kéo file về hosting" trước khi tắt.',
                            'Không thể tắt Media Offload vì còn %d tệp đã xoá bản trên hosting. Hãy chạy "Kéo file về hosting" trước khi tắt.',
                            $deletedCount,
                            'laca'
                        ),
                        $deletedCount
                    ),
                    'error'
                );
            }
        }

        $prefix = isset($input['prefix']) ? MediaOffload::sanitizePrefix((string) $input['prefix']) : $defaults['prefix'];
        if ($prefix === '') {
            $prefix = $defaults['prefix'];
        }

        $rawTypes = isset($input['types']) && is_array($input['types']) ? $input['types'] : [];
        $types    = [
            'image'    => !empty($rawTypes['image']),
            'video'    => !empty($rawTypes['video']),
            'document' => !empty($rawTypes['document']),
        ];

        $deleteLocal = !empty($input['delete_local']);

        $quotaGb = isset($input['quota_gb']) ? (float) $input['quota_gb'] : $defaults['quota_gb'];
        $quotaGb = max(0.1, min(10000.0, round($quotaGb, 2)));

        $onQuota = isset($input['on_quota']) && in_array($input['on_quota'], ['local', 'continue'], true)
            ? (string) $input['on_quota']
            : 'local';

        // Clear cached quota alert if quota was raised or mode switched to continue
        if ($onQuota === 'continue' || $quotaGb > $prev['quota_gb']) {
            delete_transient(MediaOffload::QUOTA_ALERT_TRANSIENT);
        }

        return [
            'enabled'      => $enabled,
            'prefix'       => $prefix,
            'types'        => $types,
            'delete_local' => $deleteLocal,
            'quota_gb'     => $quotaGb,
            'on_quota'     => $onQuota,
        ];
    }

    /**
     * Build origin (`scheme://host[:port]`) for a URL.
     */
    private static function extractOrigin(string $url): string
    {
        $scheme = wp_parse_url($url, PHP_URL_SCHEME);
        $host   = wp_parse_url($url, PHP_URL_HOST);
        $port   = wp_parse_url($url, PHP_URL_PORT);
        if (!is_string($scheme) || !is_string($host) || $scheme === '' || $host === '') {
            return '';
        }
        return $scheme . '://' . $host . ($port ? ':' . (int) $port : '');
    }

    /**
     * Build a clickable full-URL anchor (`target="_blank" rel="noopener noreferrer"`) with verbatim URL text.
     */
    private static function fullLink(string $url): string
    {
        return sprintf(
            '<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
            esc_url($url),
            esc_html($url)
        );
    }

    public function renderPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Bạn không có quyền truy cập trang này.', 'laca'));
        }

        $settings         = MediaOffload::getSettings();
        $hasCreds         = MediaOffload::hasCredentials();
        $missingConsts    = MediaOffload::getMissingConstants();
        $decryptFailed    = MediaOffload::secretDecryptFailed();
        $hasStoredAdmin   = MediaOffload::hasStoredAdminCredentials();
        $usageBytes       = MediaOffload::getUsageBytes();
        $quotaBytes       = MediaOffload::getQuotaBytes();
        $counts           = MediaOffload::getAttachmentCounts();
        $usagePct         = $quotaBytes > 0 ? min(100, round(($usageBytes / $quotaBytes) * 100, 1)) : 0;
        $nonce            = wp_create_nonce(OffloadBatch::NONCE_ACTION);
        $guideRel         = 'doc/MEDIA-OFFLOAD-R2-GUIDE.md';
        $pageUrl          = admin_url('admin.php?page=' . self::PAGE_SLUG);

        $fbKey    = self::FEEDBACK_PREFIX . get_current_user_id();
        $feedback = get_transient($fbKey);
        if (is_array($feedback)) {
            delete_transient($fbKey);
        } else {
            $feedback = null;
        }
        $credErrors  = is_array($feedback) && !empty($feedback['errors']) && is_array($feedback['errors']) ? $feedback['errors'] : [];
        $credCleared = is_array($feedback) && !empty($feedback['cleared']);
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $credSavedFlag = isset($_GET['r2_saved']) && sanitize_key((string) wp_unslash($_GET['r2_saved'])) === '1';

        $srcAccount = MediaOffload::credentialSource('LACA_R2_ACCOUNT_ID');
        $srcAccess  = MediaOffload::credentialSource('LACA_R2_ACCESS_KEY_ID');
        $srcSecret  = MediaOffload::credentialSource('LACA_R2_SECRET_ACCESS_KEY');
        $srcBucket  = MediaOffload::credentialSource('LACA_R2_BUCKET');
        $srcPubUrl  = MediaOffload::credentialSource('LACA_R2_PUBLIC_URL');

        $valAccount   = MediaOffload::getNonSecretCredential('LACA_R2_ACCOUNT_ID');
        $valBucket    = MediaOffload::getNonSecretCredential('LACA_R2_BUCKET');
        $valPubUrl    = MediaOffload::getNonSecretCredential('LACA_R2_PUBLIC_URL');
        $last4Access  = MediaOffload::getCredentialLast4('LACA_R2_ACCESS_KEY_ID');
        $last4Secret  = MediaOffload::getCredentialLast4('LACA_R2_SECRET_ACCESS_KEY');

        $constNote = __('Đang dùng giá trị khai báo trong wp-config.php / mu-plugin', 'laca');

        $siteHost = (string) wp_parse_url(home_url(), PHP_URL_HOST);
        if ($siteHost === '') {
            $siteHost = 'example.com';
        }
        $mediaSubdomain = 'media.' . $siteHost;
        $mediaHttpsUrl  = 'https://' . $mediaSubdomain;

        $homeOrigin  = self::extractOrigin(home_url());
        $adminOrigin = self::extractOrigin(admin_url());
        $corsOrigins = array_values(array_unique(array_filter([$homeOrigin, $adminOrigin])));
        if (empty($corsOrigins)) {
            $corsOrigins = [untrailingslashit(home_url())];
        }
        $corsJson = (string) wp_json_encode(
            [
                [
                    'AllowedOrigins' => $corsOrigins,
                    'AllowedMethods' => ['GET', 'HEAD'],
                    'AllowedHeaders' => ['*'],
                    'ExposeHeaders'  => ['ETag', 'Content-Length', 'Content-Type'],
                    'MaxAgeSeconds'  => 86400,
                ],
            ],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
        );

        $jsConfig = [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => $nonce,
            'i18n'    => [
                'testing'          => __('Đang kiểm tra kết nối (PUT → HEAD → DELETE)…', 'laca'),
                'recalculating'    => __('Đang tính lại dung lượng…', 'laca'),
                'pushing'          => __('Đang đẩy file cũ lên R2…', 'laca'),
                'pulling'          => __('Đang kéo file về hosting…', 'laca'),
                'stopping'         => __('Đang dừng sau lô hiện tại…', 'laca'),
                'stopped'          => __('Đã dừng.', 'laca'),
                'quotaReached'     => __('Đã chạm hạn mức dung lượng, dừng đẩy thêm file mới.', 'laca'),
                'pushDone'         => __('Hoàn tất đẩy file cũ lên R2.', 'laca'),
                'pullDone'         => __('Hoàn tất kéo file về hosting.', 'laca'),
                'requestError'     => __('Lỗi kết nối khi gửi yêu cầu AJAX.', 'laca'),
                'copied'           => __('Đã sao chép', 'laca'),
                'copy'             => __('Sao chép', 'laca'),
                'confirmPull'      => __('Kéo file về hosting sẽ tải lại các bản đã xoá, xác minh đủ kích thước rồi xoá bản trên R2 và gỡ meta offload. Tiếp tục?', 'laca'),
                /* translators: 1: processed count, 2: succeeded count, 3: skipped count, 4: failed count */
                'pushProgress'     => __('Đã xử lý: %1$d (thành công: %2$d, bỏ qua: %3$d, lỗi: %4$d)', 'laca'),
                /* translators: 1: processed count, 2: succeeded count, 3: restored files, 4: failed count */
                'pullProgress'     => __('Đã xử lý: %1$d (thành công: %2$d, tải lại: %3$d tệp, lỗi: %4$d)', 'laca'),
            ],
        ];
        ?>
        <div class="wrap laca-offload-wrap">
            <h1><?php esc_html_e('Media Offload — Cloudflare R2 & CDN', 'laca'); ?></h1>
            <p class="description">
                <?php esc_html_e('Tự động đẩy ảnh/video lên Cloudflare R2 và phục vụ qua domain CDN. Mỗi tệp tự ghi nhận vị trí lưu trong meta _laca_offload nên bật/tắt hoặc đầy hạn mức không làm hỏng ảnh cũ.', 'laca'); ?>
            </p>

            <?php settings_errors(MediaOffload::OPTION_KEY); ?>

            <?php if ($decryptFailed) : ?>
                <div class="laca-alert laca-alert--error notice notice-error inline" role="alert">
                    <div class="laca-alert__content">
                        <p>
                            <strong><?php esc_html_e('Không giải mã được Secret Access Key (có thể salt trong wp-config.php đã đổi). Hãy nhập lại.', 'laca'); ?></strong>
                        </p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($credErrors)) : ?>
                <div class="laca-alert laca-alert--error notice notice-error inline" role="alert">
                    <div class="laca-alert__content">
                        <p><strong><?php esc_html_e('Một số ô thông tin kết nối R2 chưa hợp lệ nên chưa được lưu:', 'laca'); ?></strong></p>
                        <ul style="list-style: disc; margin: 6px 0 0 18px;">
                            <?php foreach ($credErrors as $errMsg) : ?>
                                <li><?php echo esc_html((string) $errMsg); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            <?php elseif ($credSavedFlag) : ?>
                <div class="laca-alert laca-alert--success notice notice-success inline" role="status">
                    <div class="laca-alert__content">
                        <p>
                            <?php
                            echo esc_html(
                                $credCleared
                                    ? __('Đã xoá thông tin kết nối Cloudflare R2 đã lưu trong quản trị.', 'laca')
                                    : __('Đã lưu thông tin kết nối Cloudflare R2.', 'laca')
                            );
                            ?>
                        </p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!$hasCreds) : ?>
                <div class="laca-alert laca-alert--warning notice notice-warning inline" role="alert">
                    <div class="laca-alert__content">
                        <p>
                            <?php
                            printf(
                                /* translators: %s: comma-separated list of missing R2 credential names */
                                esc_html__('Thiếu thông tin kết nối R2: %s — nhập ở trang Media Offload hoặc khai báo hằng số.', 'laca'),
                                '<code>' . esc_html(implode(', ', $missingConsts)) . '</code>'
                            );
                            ?>
                        </p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($hasCreds) : ?>
                <div class="laca-card laca-r2-status">
                    <div class="laca-card__header">
                        <h2 class="laca-card__header-title"><?php esc_html_e('Trạng thái kết nối & Dung lượng', 'laca'); ?></h2>
                    </div>
                    <div class="laca-card__body">
                        <table class="widefat striped" style="margin-bottom: 14px;">
                            <tbody>
                                <tr>
                                    <th style="width: 240px;"><?php esc_html_e('Trạng thái module', 'laca'); ?></th>
                                    <td>
                                        <?php if (MediaOffload::isActive()) : ?>
                                            <span style="color:#007017;font-weight:600;"><?php esc_html_e('Đang bật (hoạt động)', 'laca'); ?></span>
                                        <?php else : ?>
                                            <span style="color:#646970;font-weight:600;"><?php esc_html_e('Đang tắt (dùng URL hosting)', 'laca'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e('Bucket R2', 'laca'); ?></th>
                                    <td><code><?php echo esc_html(MediaOffload::getBucket()); ?></code></td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e('Domain CDN công khai', 'laca'); ?></th>
                                    <td><code><?php echo esc_html(MediaOffload::getPublicUrl()); ?></code></td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e('Dung lượng đã dùng / Hạn mức', 'laca'); ?></th>
                                    <td>
                                        <span id="laca-offload-usage-text">
                                            <?php
                                            echo esc_html(
                                                size_format($usageBytes, 2) . ' / ' . number_format_i18n($settings['quota_gb'], 2) . ' GB (' . $usagePct . '%)'
                                            );
                                            ?>
                                        </span>
                                        <button type="button" class="button button-small" id="laca-offload-recalc" style="margin-left: 8px;">
                                            <?php esc_html_e('Tính lại', 'laca'); ?>
                                        </button>
                                        <div style="margin-top:6px;background:#e2e4e7;height:8px;border-radius:4px;max-width:360px;overflow:hidden;">
                                            <div id="laca-offload-usage-bar" style="height:100%;background:<?php echo $usagePct >= 90 ? '#d63638' : '#2271b1'; ?>;width:<?php echo esc_attr((string) $usagePct); ?>%;"></div>
                                        </div>
                                        <p class="description" style="margin-top:6px;">
                                            <?php esc_html_e('Lưu ý: Cloudflare R2 không tự chặn ở mức miễn phí 10GB (vượt mức tính $0,015/GB/tháng). Ngưỡng mặc định 9,5GB giúp tự chuyển về hosting trước khi phát sinh phí.', 'laca'); ?>
                                        </p>
                                    </td>
                                </tr>
                                <tr>
                                    <th><?php esc_html_e('Số lượng tệp Media', 'laca'); ?></th>
                                    <td id="laca-offload-counts">
                                        <?php
                                        printf(
                                            /* translators: 1: offloaded count, 2: local count, 3: local-deleted count */
                                            esc_html__('Đang ở R2: %1$d · Đang ở hosting: %2$d · Đã xoá bản hosting: %3$d', 'laca'),
                                            (int) $counts['offloaded'],
                                            (int) $counts['local'],
                                            (int) $counts['local_deleted']
                                        );
                                        ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <div class="laca-r2-grid">
                <div class="laca-card laca-r2-credentials">
                    <div class="laca-card__header">
                        <h2 class="laca-card__header-title"><?php esc_html_e('Kết nối Cloudflare R2', 'laca'); ?></h2>
                        <p class="laca-card__header-description">
                            <?php esc_html_e('Secret Access Key được mã hoá AEAD (libsodium) khi lưu và không bao giờ in lại. Hằng số khai báo trong wp-config.php / mu-plugin luôn được ưu tiên hơn.', 'laca'); ?>
                        </p>
                    </div>
                    <div class="laca-card__body">
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" autocomplete="off">
                            <input type="hidden" name="action" value="<?php echo esc_attr(self::CREDENTIALS_ACTION); ?>" />
                            <?php wp_nonce_field(self::CREDENTIALS_NONCE); ?>

                            <table class="form-table" role="presentation">
                                <tr>
                                    <th scope="row">
                                        <label for="laca-r2-account-id"><?php esc_html_e('Account ID', 'laca'); ?></label>
                                    </th>
                                    <td>
                                        <input
                                            type="text"
                                            id="laca-r2-account-id"
                                            name="laca_r2_account_id"
                                            class="regular-text"
                                            value="<?php echo $srcAccount === 'constant' ? '' : esc_attr($valAccount); ?>"
                                            placeholder="<?php echo $srcAccount === 'constant' ? esc_attr($valAccount) : esc_attr__('32 ký tự hex (a–f, 0–9)', 'laca'); ?>"
                                            <?php disabled($srcAccount === 'constant'); ?>
                                        />
                                        <?php if ($srcAccount === 'constant') : ?>
                                            <p class="description">
                                                <?php echo esc_html($constNote); ?>
                                                <?php if ($valAccount !== '') : ?>
                                                    — <code><?php echo esc_html($valAccount); ?></code>
                                                <?php endif; ?>
                                            </p>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">
                                        <label for="laca-r2-access-key-id"><?php esc_html_e('Access Key ID', 'laca'); ?></label>
                                    </th>
                                    <td>
                                        <?php
                                        if ($srcAccess === 'constant') {
                                            /* translators: %s: last 4 characters of Access Key ID */
                                            $accessPh = $last4Access !== '' ? sprintf(__('•••••••• (4 ký tự cuối: %s)', 'laca'), $last4Access) : '••••••••';
                                        } elseif ($srcAccess === 'admin' && $last4Access !== '') {
                                            /* translators: %s: last 4 characters of saved Access Key ID */
                                            $accessPh = sprintf(__('•••••••• (đã lưu, 4 ký tự cuối: %s)', 'laca'), $last4Access);
                                        } else {
                                            $accessPh = __('20–64 ký tự chữ và số', 'laca');
                                        }
                                        ?>
                                        <input
                                            type="text"
                                            id="laca-r2-access-key-id"
                                            name="laca_r2_access_key_id"
                                            class="regular-text"
                                            value=""
                                            autocomplete="off"
                                            placeholder="<?php echo esc_attr($accessPh); ?>"
                                            <?php disabled($srcAccess === 'constant'); ?>
                                        />
                                        <?php if ($srcAccess === 'constant') : ?>
                                            <p class="description"><?php echo esc_html($constNote); ?></p>
                                        <?php elseif ($srcAccess === 'admin') : ?>
                                            <p class="description"><?php esc_html_e('Để trống nếu muốn giữ nguyên Access Key ID đã lưu.', 'laca'); ?></p>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">
                                        <label for="laca-r2-secret-access-key"><?php esc_html_e('Secret Access Key', 'laca'); ?></label>
                                    </th>
                                    <td>
                                        <?php
                                        if ($srcSecret === 'constant') {
                                            $secretPh = '••••••••';
                                        } elseif ($srcSecret === 'admin' && $last4Secret !== '') {
                                            /* translators: %s: last 4 characters of decrypted Secret Access Key */
                                            $secretPh = sprintf(__('•••••••• (đã lưu, 4 ký tự cuối: %s)', 'laca'), $last4Secret);
                                        } else {
                                            $secretPh = __('32–128 ký tự chữ và số', 'laca');
                                        }
                                        ?>
                                        <input
                                            type="password"
                                            id="laca-r2-secret-access-key"
                                            name="laca_r2_secret_access_key"
                                            class="regular-text"
                                            autocomplete="new-password"
                                            placeholder="<?php echo esc_attr($secretPh); ?>"
                                            <?php disabled($srcSecret === 'constant'); ?>
                                        />
                                        <?php if ($srcSecret === 'constant') : ?>
                                            <p class="description"><?php echo esc_html($constNote); ?></p>
                                        <?php else : ?>
                                            <p class="description"><?php esc_html_e('Chỉ ghi: không bao giờ hiển thị lại sau khi lưu. Để trống khi lưu để giữ nguyên khoá hiện có.', 'laca'); ?></p>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">
                                        <label for="laca-r2-bucket"><?php esc_html_e('Bucket', 'laca'); ?></label>
                                    </th>
                                    <td>
                                        <input
                                            type="text"
                                            id="laca-r2-bucket"
                                            name="laca_r2_bucket"
                                            class="regular-text"
                                            value="<?php echo $srcBucket === 'constant' ? '' : esc_attr($valBucket); ?>"
                                            placeholder="<?php echo $srcBucket === 'constant' ? esc_attr($valBucket) : esc_attr__('vd: ten-site-media', 'laca'); ?>"
                                            <?php disabled($srcBucket === 'constant'); ?>
                                        />
                                        <?php if ($srcBucket === 'constant') : ?>
                                            <p class="description">
                                                <?php echo esc_html($constNote); ?>
                                                <?php if ($valBucket !== '') : ?>
                                                    — <code><?php echo esc_html($valBucket); ?></code>
                                                <?php endif; ?>
                                            </p>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">
                                        <label for="laca-r2-public-url"><?php esc_html_e('Public URL', 'laca'); ?></label>
                                    </th>
                                    <td>
                                        <input
                                            type="url"
                                            id="laca-r2-public-url"
                                            name="laca_r2_public_url"
                                            class="regular-text"
                                            value="<?php echo $srcPubUrl === 'constant' ? '' : esc_attr($valPubUrl); ?>"
                                            placeholder="<?php echo $srcPubUrl === 'constant' ? esc_attr($valPubUrl) : esc_attr($mediaHttpsUrl); ?>"
                                            <?php disabled($srcPubUrl === 'constant'); ?>
                                        />
                                        <?php if ($srcPubUrl === 'constant') : ?>
                                            <p class="description">
                                                <?php echo esc_html($constNote); ?>
                                                <?php if ($valPubUrl !== '') : ?>
                                                    — <code><?php echo esc_html($valPubUrl); ?></code>
                                                <?php endif; ?>
                                            </p>
                                        <?php else : ?>
                                            <p class="description">
                                                <?php
                                                printf(
                                                    /* translators: %s: suggested HTTPS media subdomain URL */
                                                    esc_html__('Bắt buộc dùng https://, chỉ tên miền (không kèm đường dẫn hay dấu / cuối), vd: %s', 'laca'),
                                                    '<code>' . esc_html($mediaHttpsUrl) . '</code>'
                                                );
                                                ?>
                                            </p>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <?php if ($hasStoredAdmin) : ?>
                                    <tr>
                                        <th scope="row"><?php esc_html_e('Xoá khoá đã lưu', 'laca'); ?></th>
                                        <td>
                                            <label>
                                                <input type="checkbox" name="laca_r2_clear_credentials" value="1" />
                                                <?php esc_html_e('Xoá toàn bộ thông tin kết nối R2 đang lưu trong quản trị (không ảnh hưởng hằng số trong wp-config.php)', 'laca'); ?>
                                            </label>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </table>

                            <p class="laca-r2-actions">
                                <button type="submit" class="button button-primary">
                                    <?php esc_html_e('Lưu thông tin kết nối', 'laca'); ?>
                                </button>
                                <?php if ($hasCreds) : ?>
                                    <button type="button" class="button button-secondary" id="laca-offload-test">
                                        <?php esc_html_e('Kiểm tra kết nối', 'laca'); ?>
                                    </button>
                                    <span id="laca-offload-test-result"></span>
                                <?php endif; ?>
                            </p>
                        </form>
                    </div>
                </div>

                <div class="laca-card laca-r2-settings">
                    <div class="laca-card__header">
                        <h2 class="laca-card__header-title"><?php esc_html_e('Cài đặt Offload', 'laca'); ?></h2>
                        <p class="laca-card__header-description">
                            <?php esc_html_e('Bật/tắt, thư mục gốc, loại tệp và cách xử lý khi chạm hạn mức.', 'laca'); ?>
                        </p>
                    </div>
                    <div class="laca-card__body">
                        <form method="post" action="options.php">
                            <?php settings_fields(self::SETTINGS_GROUP); ?>

                            <table class="form-table" role="presentation">
                                <tr>
                                    <th scope="row"><?php esc_html_e('Bật Media Offload', 'laca'); ?></th>
                                    <td>
                                        <label>
                                            <input type="checkbox"
                                                name="<?php echo esc_attr(MediaOffload::OPTION_KEY); ?>[enabled]"
                                                value="1"
                                                <?php checked($settings['enabled']); ?>
                                                <?php disabled(!$hasCreds); ?>
                                            />
                                            <?php esc_html_e('Đẩy tệp mới lên Cloudflare R2 và phục vụ qua CDN', 'laca'); ?>
                                        </label>
                                        <?php if ($counts['local_deleted'] > 0) : ?>
                                            <p class="description">
                                                <?php esc_html_e('Đang có tệp đã xoá bản trên hosting — cần chạy "Kéo file về hosting" trước khi tắt module.', 'laca'); ?>
                                            </p>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">
                                        <label for="laca-offload-prefix"><?php esc_html_e('Thư mục gốc trong bucket (prefix)', 'laca'); ?></label>
                                    </th>
                                    <td>
                                        <input type="text"
                                            id="laca-offload-prefix"
                                            class="regular-text"
                                            name="<?php echo esc_attr(MediaOffload::OPTION_KEY); ?>[prefix]"
                                            value="<?php echo esc_attr($settings['prefix']); ?>"
                                        />
                                        <p class="description">
                                            <?php esc_html_e('Mặc định theo tên miền site để nhiều website có thể dùng chung một bucket R2 mà không ghi đè tệp của nhau.', 'laca'); ?>
                                        </p>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Loại tệp đẩy lên R2', 'laca'); ?></th>
                                    <td>
                                        <fieldset>
                                            <label style="display:block;margin-bottom:6px;">
                                                <input type="checkbox"
                                                    name="<?php echo esc_attr(MediaOffload::OPTION_KEY); ?>[types][image]"
                                                    value="1"
                                                    <?php checked(!empty($settings['types']['image'])); ?>
                                                />
                                                <?php esc_html_e('Ảnh (WebP, JPG, PNG, GIF và SVG đã qua SvgUploadGuard)', 'laca'); ?>
                                            </label>
                                            <label style="display:block;margin-bottom:6px;">
                                                <input type="checkbox"
                                                    name="<?php echo esc_attr(MediaOffload::OPTION_KEY); ?>[types][video]"
                                                    value="1"
                                                    <?php checked(!empty($settings['types']['video'])); ?>
                                                />
                                                <?php esc_html_e('Video ngắn (MP4, WebM ≤ 50MB; video lớn hơn nên dùng YouTube)', 'laca'); ?>
                                            </label>
                                            <label style="display:block;">
                                                <input type="checkbox"
                                                    name="<?php echo esc_attr(MediaOffload::OPTION_KEY); ?>[types][document]"
                                                    value="1"
                                                    <?php checked(!empty($settings['types']['document'])); ?>
                                                />
                                                <?php esc_html_e('Tài liệu (PDF)', 'laca'); ?>
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Xoá bản trên hosting', 'laca'); ?></th>
                                    <td>
                                        <label>
                                            <input type="checkbox"
                                                name="<?php echo esc_attr(MediaOffload::OPTION_KEY); ?>[delete_local]"
                                                value="1"
                                                <?php checked($settings['delete_local']); ?>
                                            />
                                            <?php esc_html_e('Xoá tệp trên hosting sau khi HEAD xác minh đúng kích thước trên R2', 'laca'); ?>
                                        </label>
                                        <p class="description">
                                            <?php esc_html_e('Khuyên chỉ bật sau khi đã kiểm tra kết nối, chạy wp laca-media verify và có bản sao lưu.', 'laca'); ?>
                                        </p>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row">
                                        <label for="laca-offload-quota"><?php esc_html_e('Ngưỡng hạn mức (GB)', 'laca'); ?></label>
                                    </th>
                                    <td>
                                        <input type="number"
                                            id="laca-offload-quota"
                                            step="0.1"
                                            min="0.1"
                                            max="10000"
                                            class="small-text"
                                            name="<?php echo esc_attr(MediaOffload::OPTION_KEY); ?>[quota_gb]"
                                            value="<?php echo esc_attr((string) $settings['quota_gb']); ?>"
                                        />
                                        <span>GB</span>
                                    </td>
                                </tr>

                                <tr>
                                    <th scope="row"><?php esc_html_e('Khi chạm hạn mức', 'laca'); ?></th>
                                    <td>
                                        <fieldset>
                                            <label style="display:block;margin-bottom:6px;">
                                                <input type="radio"
                                                    name="<?php echo esc_attr(MediaOffload::OPTION_KEY); ?>[on_quota]"
                                                    value="local"
                                                    <?php checked($settings['on_quota'], 'local'); ?>
                                                />
                                                <?php esc_html_e('Lưu tệp mới ở hosting (mặc định, tránh phát sinh phí R2)', 'laca'); ?>
                                            </label>
                                            <label style="display:block;">
                                                <input type="radio"
                                                    name="<?php echo esc_attr(MediaOffload::OPTION_KEY); ?>[on_quota]"
                                                    value="continue"
                                                    <?php checked($settings['on_quota'], 'continue'); ?>
                                                />
                                                <?php esc_html_e('Tiếp tục đẩy lên R2 (chấp nhận trả phí phần vượt 10GB)', 'laca'); ?>
                                            </label>
                                        </fieldset>
                                    </td>
                                </tr>
                            </table>

                            <p class="laca-r2-actions">
                                <?php submit_button(__('Lưu cài đặt', 'laca'), 'primary', 'submit', false); ?>
                            </p>
                        </form>
                    </div>
                </div>
            </div>

            <?php if ($hasCreds) : ?>
                <div class="laca-card laca-r2-batch">
                    <div class="laca-card__header">
                        <h2 class="laca-card__header-title"><?php esc_html_e('Đồng bộ theo lô (20 tệp / lượt)', 'laca'); ?></h2>
                        <p class="laca-card__header-description">
                            <?php esc_html_e('Với thư viện lớn, nên dùng WP-CLI: wp laca-media status | push | pull | verify.', 'laca'); ?>
                        </p>
                    </div>
                    <div class="laca-card__body">
                        <p style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                            <button type="button" class="button button-primary" id="laca-offload-push" <?php disabled(!MediaOffload::isActive()); ?>>
                                <?php esc_html_e('Đẩy file cũ lên R2', 'laca'); ?>
                            </button>
                            <button type="button" class="button button-secondary" id="laca-offload-pull">
                                <?php esc_html_e('Kéo file về hosting & xoá bản trên R2', 'laca'); ?>
                            </button>
                            <button type="button" class="button" id="laca-offload-stop" hidden>
                                <?php esc_html_e('Dừng', 'laca'); ?>
                            </button>
                        </p>
                        <div id="laca-offload-progress-wrap" hidden style="margin-top:12px;">
                            <div style="background:#e2e4e7;height:10px;border-radius:5px;max-width:480px;overflow:hidden;">
                                <div id="laca-offload-progress-bar" style="height:100%;background:#2271b1;width:0%;transition:width .2s;"></div>
                            </div>
                            <p id="laca-offload-progress-text" style="margin:6px 0 0;"></p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <details class="laca-card laca-r2-guide" <?php echo !$hasCreds ? 'open' : ''; ?>>
                <summary class="laca-card__header laca-r2-guide__summary">
                    <?php esc_html_e('Hướng dẫn kết nối Cloudflare R2 từng bước', 'laca'); ?>
                </summary>
                <div class="laca-card__body laca-r2-guide__body">
                    <ol class="laca-r2-guide__steps">
                        <li>
                            <strong><?php esc_html_e('Tạo tài khoản Cloudflare', 'laca'); ?></strong><br />
                            <?php
                            printf(
                                /* translators: %s: full Cloudflare sign-up URL link */
                                esc_html__('Đăng ký tài khoản miễn phí tại: %s', 'laca'),
                                self::fullLink('https://dash.cloudflare.com/sign-up') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fullLink
                            );
                            ?>
                        </li>
                        <li>
                            <strong><?php esc_html_e('Đưa tên miền về Cloudflare', 'laca'); ?></strong><br />
                            <?php
                            printf(
                                /* translators: %s: full Cloudflare add-site documentation URL link */
                                esc_html__('Thêm tên miền của bạn vào Cloudflare và đổi nameserver theo hướng dẫn: %s', 'laca'),
                                self::fullLink('https://developers.cloudflare.com/fundamentals/manage-domains/add-site/') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            );
                            ?>
                        </li>
                        <li>
                            <strong><?php esc_html_e('Bật dịch vụ R2', 'laca'); ?></strong><br />
                            <?php
                            printf(
                                /* translators: 1: full Cloudflare R2 overview URL link, 2: full Cloudflare R2 pricing URL link */
                                esc_html__('Cloudflare có thể yêu cầu gắn thẻ thanh toán kể cả khi dùng hoàn toàn trong gói miễn phí (10 GB lưu trữ, 1 triệu Class A, 10 triệu Class B mỗi tháng, không phí băng thông). Mở %1$s · Bảng giá: %2$s', 'laca'),
                                self::fullLink('https://dash.cloudflare.com/?to=/:account/r2/overview'), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                self::fullLink('https://developers.cloudflare.com/r2/pricing/') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            );
                            ?>
                        </li>
                        <li>
                            <strong><?php esc_html_e('Tạo bucket mới', 'laca'); ?></strong><br />
                            <?php
                            printf(
                                /* translators: %s: full Cloudflare create-bucket documentation URL link */
                                esc_html__('Đặt tên chữ thường (vd ten-site-media), chọn vị trí Asia-Pacific và Storage Class Standard. Tài liệu: %s — sau đó sao chép tên bucket vào ô Bucket ở form trên.', 'laca'),
                                self::fullLink('https://developers.cloudflare.com/r2/buckets/create-buckets/') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            );
                            ?>
                        </li>
                        <li>
                            <strong><?php esc_html_e('Gắn tên miền con làm CDN', 'laca'); ?></strong><br />
                            <?php
                            printf(
                                /* translators: 1: suggested subdomain like media.example.com, 2: full custom domains docs link, 3: full https URL like https://media.example.com */
                                esc_html__('Mở bucket → Settings → Custom Domains → Connect Domain, nhập %1$s (hướng dẫn: %2$s). Sau khi trạng thái chuyển Active, nhập %3$s vào ô Public URL.', 'laca'),
                                '<code>' . esc_html($mediaSubdomain) . '</code>',
                                self::fullLink('https://developers.cloudflare.com/r2/buckets/public-buckets/#custom-domains'), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                '<code>' . esc_html($mediaHttpsUrl) . '</code>'
                            );
                            ?>
                        </li>
                        <li>
                            <strong><?php esc_html_e('Lấy Account ID', 'laca'); ?></strong><br />
                            <?php
                            printf(
                                /* translators: %s: full Cloudflare R2 overview URL link */
                                esc_html__('Mở trang R2 Overview (%s), nhìn cột phải mục "Account details" và sao chép chuỗi Account ID (32 ký tự) vào ô Account ID.', 'laca'),
                                self::fullLink('https://dash.cloudflare.com/?to=/:account/r2/overview') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            );
                            ?>
                        </li>
                        <li>
                            <strong><?php esc_html_e('Tạo API Token cho R2', 'laca'); ?></strong><br />
                            <?php
                            printf(
                                /* translators: 1: full Cloudflare R2 API tokens dashboard link, 2: full R2 API tokens docs link */
                                esc_html__('Mở %1$s → Create API Token → chọn quyền Object Read & Write, giới hạn đúng bucket vừa tạo, TTL Forever → sao chép Access Key ID và Secret Access Key (Secret chỉ hiện 1 lần). Tài liệu: %2$s', 'laca'),
                                self::fullLink('https://dash.cloudflare.com/?to=/:account/r2/api-tokens'), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                                self::fullLink('https://developers.cloudflare.com/r2/api/tokens/') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            );
                            ?>
                        </li>
                        <li>
                            <strong><?php esc_html_e('Cấu hình CORS cho bucket', 'laca'); ?></strong><br />
                            <?php
                            printf(
                                /* translators: %s: full Cloudflare R2 CORS docs URL link */
                                esc_html__('Để trình chỉnh sửa ảnh/video hoạt động ổn định, mở bucket → Settings → CORS Policy (%s) và dán đoạn JSON mẫu dưới đây:', 'laca'),
                                self::fullLink('https://developers.cloudflare.com/r2/buckets/cors/') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            );
                            ?>
                            <div class="laca-r2-guide__code-box">
                                <pre id="laca-r2-cors-json" class="laca-r2-guide__pre"><?php echo esc_html($corsJson); ?></pre>
                                <button type="button" class="button button-small" id="laca-r2-copy-cors">
                                    <?php esc_html_e('Sao chép', 'laca'); ?>
                                </button>
                            </div>
                        </li>
                        <li>
                            <strong><?php esc_html_e('(Nên làm) Tạo Cache Rule cho tên miền media', 'laca'); ?></strong><br />
                            <?php
                            printf(
                                /* translators: %s: full Cloudflare Cache Rules docs URL link */
                                esc_html__('Đặt thời gian cache dài cho tên miền media tại Cloudflare Edge: %s', 'laca'),
                                self::fullLink('https://developers.cloudflare.com/cache/how-to/cache-rules/') // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                            );
                            ?>
                        </li>
                        <li>
                            <strong><?php esc_html_e('Lưu, kiểm tra kết nối và đẩy ảnh cũ', 'laca'); ?></strong><br />
                            <?php
                            printf(
                                /* translators: %s: guide markdown path */
                                esc_html__('Dán 5 giá trị vào form trên → bấm "Lưu thông tin kết nối" → bấm "Kiểm tra kết nối" → bật Media Offload ở phần cài đặt bên dưới → đẩy ảnh cũ bằng nút "Đẩy file cũ lên R2" hoặc lệnh wp laca-media push (xem thêm %s).', 'laca'),
                                '<code>' . esc_html($guideRel) . '</code>'
                            );
                            ?>
                        </li>
                    </ol>

                    <hr class="laca-r2-guide__divider" />

                    <h3 class="laca-r2-guide__alt-title"><?php esc_html_e('Cách khác (nâng cao): khai báo hằng số PHP', 'laca'); ?></h3>
                    <p>
                        <?php esc_html_e('Bạn có thể khai báo 5 hằng số dưới đây trong tệp wp-config.php hoặc wp-content/mu-plugins/laca-r2.php. Hằng số luôn được ưu tiên hơn giá trị nhập trong quản trị. Tuyệt đối KHÔNG commit tệp chứa khoá lên Git.', 'laca'); ?>
                    </p>
                    <pre class="laca-r2-guide__pre">define('LACA_R2_ACCOUNT_ID', '...');
define('LACA_R2_ACCESS_KEY_ID', '...');
define('LACA_R2_SECRET_ACCESS_KEY', '...');
define('LACA_R2_BUCKET', '...');
define('LACA_R2_PUBLIC_URL', '<?php echo esc_html($mediaHttpsUrl); ?>');</pre>

                    <p class="description laca-r2-guide__doc-note">
                        <?php
                        printf(
                            /* translators: 1: current admin page full URL, 2: guide file path inside theme */
                            esc_html__('Tài liệu đầy đủ: trang cài đặt %1$s · tệp hướng dẫn %2$s trong thư mục theme.', 'laca'),
                            '<code>' . esc_html($pageUrl) . '</code>',
                            '<code>' . esc_html($guideRel) . '</code>'
                        );
                        ?>
                    </p>
                </div>
            </details>
        </div>

        <script>
        (function () {
            const cfg = <?php echo wp_json_encode($jsConfig); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
            if (!cfg || !cfg.ajaxUrl) return;

            const copyCorsBtn = document.getElementById('laca-r2-copy-cors');
            const corsPre = document.getElementById('laca-r2-cors-json');
            if (copyCorsBtn && corsPre) {
                copyCorsBtn.addEventListener('click', () => {
                    const txt = corsPre.textContent || '';
                    const done = () => {
                        copyCorsBtn.textContent = cfg.i18n.copied;
                        setTimeout(() => { copyCorsBtn.textContent = cfg.i18n.copy; }, 1800);
                    };
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(txt).then(done).catch(() => {});
                    } else {
                        const ta = document.createElement('textarea');
                        ta.value = txt;
                        document.body.appendChild(ta);
                        ta.select();
                        document.execCommand('copy');
                        ta.remove();
                        done();
                    }
                });
            }

            const testBtn = document.getElementById('laca-offload-test');
            const testOut = document.getElementById('laca-offload-test-result');
            const recalcBtn = document.getElementById('laca-offload-recalc');
            const pushBtn = document.getElementById('laca-offload-push');
            const pullBtn = document.getElementById('laca-offload-pull');
            const stopBtn = document.getElementById('laca-offload-stop');
            const progWrap = document.getElementById('laca-offload-progress-wrap');
            const progBar = document.getElementById('laca-offload-progress-bar');
            const progText = document.getElementById('laca-offload-progress-text');
            const usageText = document.getElementById('laca-offload-usage-text');
            const usageBar = document.getElementById('laca-offload-usage-bar');
            const countsEl = document.getElementById('laca-offload-counts');

            let stopRequested = false;
            let running = false;

            const postAjax = (action, extra) => {
                const fd = new FormData();
                fd.append('action', action);
                fd.append('nonce', cfg.nonce);
                Object.keys(extra || {}).forEach((k) => fd.append(k, String(extra[k])));
                return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd })
                    .then((r) => r.json());
            };

            const fmtGb = (bytes) => (bytes / 1073741824).toFixed(2) + ' GB';
            const updateSummary = (d) => {
                if (!d) return;
                if (usageText && typeof d.usage_bytes === 'number' && typeof d.quota_bytes === 'number') {
                    const pct = d.quota_bytes > 0 ? Math.min(100, (d.usage_bytes / d.quota_bytes) * 100) : 0;
                    usageText.textContent = fmtGb(d.usage_bytes) + ' / ' + fmtGb(d.quota_bytes) + ' (' + pct.toFixed(1) + '%)';
                    if (usageBar) {
                        usageBar.style.width = pct.toFixed(1) + '%';
                        usageBar.style.background = pct >= 90 ? '#d63638' : '#2271b1';
                    }
                }
                if (countsEl && d.counts) {
                    countsEl.textContent = countsEl.textContent
                        .replace(/\d+/, String(d.counts.offloaded))
                        .replace(/(\d+)(?!.*\d+.*\d+)/, String(d.counts.local));
                }
            };

            if (testBtn && testOut) {
                testBtn.addEventListener('click', () => {
                    testBtn.disabled = true;
                    testOut.textContent = cfg.i18n.testing;
                    postAjax('laca_offload_test').then((res) => {
                        testOut.textContent = (res && res.data && res.data.message) || cfg.i18n.requestError;
                        testOut.style.color = res && res.success ? '#007017' : '#d63638';
                    }).catch(() => {
                        testOut.textContent = cfg.i18n.requestError;
                        testOut.style.color = '#d63638';
                    }).finally(() => {
                        testBtn.disabled = false;
                    });
                });
            }

            if (recalcBtn) {
                recalcBtn.addEventListener('click', () => {
                    recalcBtn.disabled = true;
                    postAjax('laca_offload_recalc_usage').then((res) => {
                        if (res && res.success && res.data) {
                            updateSummary(res.data);
                        }
                    }).finally(() => {
                        recalcBtn.disabled = false;
                    });
                });
            }

            const setBatchUi = (active) => {
                running = active;
                if (pushBtn) pushBtn.disabled = active;
                if (pullBtn) pullBtn.disabled = active;
                if (stopBtn) stopBtn.hidden = !active;
            };

            if (stopBtn) {
                stopBtn.addEventListener('click', () => {
                    stopRequested = true;
                    if (progText) progText.textContent = cfg.i18n.stopping;
                });
            }

            const runBatchLoop = (mode) => {
                if (running) return;
                if (mode === 'pull' && !window.confirm(cfg.i18n.confirmPull)) {
                    return;
                }
                stopRequested = false;
                setBatchUi(true);
                if (progWrap) progWrap.hidden = false;
                if (progBar) progBar.style.width = '10%';
                if (progText) progText.textContent = mode === 'push' ? cfg.i18n.pushing : cfg.i18n.pulling;

                const action = mode === 'push' ? 'laca_offload_batch_push' : 'laca_offload_batch_pull';
                const totals = { processed: 0, succeeded: 0, third: 0, failed: 0 };

                const step = (lastId) => {
                    if (stopRequested) {
                        if (progText) progText.textContent = cfg.i18n.stopped;
                        setBatchUi(false);
                        return;
                    }
                    postAjax(action, { last_id: lastId }).then((res) => {
                        if (!res || !res.success || !res.data) {
                            if (progText) progText.textContent = (res && res.data && res.data.message) || cfg.i18n.requestError;
                            setBatchUi(false);
                            return;
                        }
                        const d = res.data;
                        totals.processed += Number(d.processed || 0);
                        totals.succeeded += Number(d.succeeded || 0);
                        totals.third += Number(mode === 'push' ? (d.skipped || 0) : (d.restored_files || 0));
                        totals.failed += Number(d.failed || 0);
                        updateSummary(d);

                        const tpl = mode === 'push' ? cfg.i18n.pushProgress : cfg.i18n.pullProgress;
                        const summary = tpl
                            .replace('%1$d', String(totals.processed))
                            .replace('%2$d', String(totals.succeeded))
                            .replace('%3$d', String(totals.third))
                            .replace('%4$d', String(totals.failed));

                        if (d.done) {
                            if (progBar) progBar.style.width = '100%';
                            const tail = d.quota_reached
                                ? cfg.i18n.quotaReached
                                : (mode === 'push' ? cfg.i18n.pushDone : cfg.i18n.pullDone);
                            if (progText) progText.textContent = tail + ' ' + summary;
                            setBatchUi(false);
                        } else {
                            if (progBar) progBar.style.width = '60%';
                            if (progText) progText.textContent = summary;
                            step(Number(d.last_id || 0));
                        }
                    }).catch(() => {
                        if (progText) progText.textContent = cfg.i18n.requestError;
                        setBatchUi(false);
                    });
                };

                step(0);
            };

            if (pushBtn) pushBtn.addEventListener('click', () => runBatchLoop('push'));
            if (pullBtn) pullBtn.addEventListener('click', () => runBatchLoop('pull'));
        })();
        </script>
        <?php
    }
}
