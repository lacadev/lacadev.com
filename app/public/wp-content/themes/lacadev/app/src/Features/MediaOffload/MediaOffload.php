<?php

namespace App\Features\MediaOffload;

use App\Helpers\Crypto;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Media Offload module for Cloudflare R2 + Custom Domain CDN.
 *
 * Core invariant: each attachment records its own storage location in post meta `_laca_offload`.
 * Attachments with `_laca_offload` are served from CDN; all others stay on local hosting.
 * When credentials are missing, module is disabled, or R2 fails, the site operates normally on hosting.
 */
class MediaOffload
{
    public const OPTION_KEY                   = 'laca_media_offload';
    public const CREDENTIALS_OPTION_KEY       = 'laca_media_offload_secret_keys';
    public const USAGE_OPTION_KEY             = 'laca_media_offload_usage';
    public const ORPHANS_OPTION_KEY           = 'laca_media_offload_orphans';
    public const META_KEY                     = '_laca_offload';
    public const QUOTA_ALERT_TRANSIENT        = 'laca_media_offload_quota_notified';
    public const VIDEO_NOTICE_TRANSIENT       = 'laca_media_offload_large_video_notice';
    public const LOCAL_DELETED_CNT_TRANSIENT  = 'laca_media_offload_local_deleted_cnt';
    public const URL_ID_TRANSIENT_PREFIX      = 'laca_mo_u_';
    public const ORPHAN_CRON_HOOK             = 'laca_media_offload_cleanup_orphans';
    public const MAX_DIRECT_VIDEO_BYTES       = 52428800; // 50 MB
    public const URL_CACHE_TTL                = 604800;   // 7 days

    /**
     * Map constant names to option keys inside `laca_media_offload_secret_keys`.
     *
     * @var array<string, string>
     */
    private const CREDENTIAL_MAP = [
        'LACA_R2_ACCOUNT_ID'        => 'account_id',
        'LACA_R2_ACCESS_KEY_ID'     => 'access_key_id',
        'LACA_R2_SECRET_ACCESS_KEY' => 'secret_access_key',
        'LACA_R2_BUCKET'            => 'bucket',
        'LACA_R2_PUBLIC_URL'        => 'public_url',
    ];

    private static bool $booted = false;

    /**
     * Required R2 credential constant names (constants take priority over encrypted admin option).
     *
     * @return array<int, string>
     */
    public static function requiredConstants(): array
    {
        return array_keys(self::CREDENTIAL_MAP);
    }

    /**
     * Read a wp-config.php / mu-plugin constant safely without triggering PHPStan warnings.
     */
    private static function readConstRaw(string $name): string
    {
        return defined($name) ? trim((string) constant($name)) : '';
    }

    /**
     * Read raw credential array stored in `laca_media_offload_secret_keys` (autoload = no).
     *
     * @return array<string, string>
     */
    private static function readStoredCredentials(): array
    {
        $saved = get_option(self::CREDENTIALS_OPTION_KEY, []);
        if (!is_array($saved)) {
            return [];
        }
        $out = [];
        foreach (self::CREDENTIAL_MAP as $optKey) {
            if (isset($saved[$optKey]) && is_scalar($saved[$optKey])) {
                $out[$optKey] = trim((string) $saved[$optKey]);
            }
        }
        return $out;
    }

    /**
     * Resolve a credential value: PHP constant first, encrypted/saved admin option second.
     * Secret Access Key is decrypted via `Crypto::decryptTagged()`; null/failure is treated as missing.
     */
    private static function readCredential(string $name): string
    {
        $fromConst = self::readConstRaw($name);
        if ($fromConst !== '') {
            return $fromConst;
        }

        $optKey = self::CREDENTIAL_MAP[$name] ?? '';
        if ($optKey === '') {
            return '';
        }

        $stored = self::readStoredCredentials();
        $raw    = $stored[$optKey] ?? '';
        if ($raw === '') {
            return '';
        }

        if ($name === 'LACA_R2_SECRET_ACCESS_KEY') {
            $decrypted = Crypto::decryptTagged($raw);
            return ($decrypted !== null && trim($decrypted) !== '') ? trim($decrypted) : '';
        }

        return $raw;
    }

    /**
     * Return credential source for a given constant name: `'constant' | 'admin' | 'missing'`.
     */
    public static function credentialSource(string $name): string
    {
        if (self::readConstRaw($name) !== '') {
            return 'constant';
        }
        if (self::readCredential($name) !== '') {
            return 'admin';
        }
        return 'missing';
    }

    /**
     * True when an admin-saved Secret Access Key exists in DB but failed AEAD decryption
     * (e.g. AUTH_KEY / SECURE_AUTH_SALT / LACA_CRYPTO_KEY changed) and no constant overrides it.
     */
    public static function secretDecryptFailed(): bool
    {
        if (self::readConstRaw('LACA_R2_SECRET_ACCESS_KEY') !== '') {
            return false;
        }
        $stored = self::readStoredCredentials();
        $raw    = $stored['secret_access_key'] ?? '';
        if ($raw === '') {
            return false;
        }
        $decrypted = Crypto::decryptTagged($raw);
        return $decrypted === null || trim($decrypted) === '';
    }

    /**
     * Return ONLY the last 4 characters of a credential for masked admin placeholders.
     */
    public static function getCredentialLast4(string $name): string
    {
        $val = self::readCredential($name);
        if ($val === '' || strlen($val) < 4) {
            return '';
        }
        return substr($val, -4);
    }

    /**
     * Return safe display value for non-secret fields (`ACCOUNT_ID`, `BUCKET`, `PUBLIC_URL`).
     * Never returns `ACCESS_KEY_ID` or `SECRET_ACCESS_KEY`.
     */
    public static function getNonSecretCredential(string $name): string
    {
        if (!in_array($name, ['LACA_R2_ACCOUNT_ID', 'LACA_R2_BUCKET', 'LACA_R2_PUBLIC_URL'], true)) {
            return '';
        }
        return self::readCredential($name);
    }

    /**
     * Whether any value is currently saved in the admin credentials option.
     */
    public static function hasStoredAdminCredentials(): bool
    {
        foreach (self::readStoredCredentials() as $v) {
            if ($v !== '') {
                return true;
            }
        }
        return false;
    }

    /**
     * List credential names not yet available from either constants or admin settings.
     * Kept as `getMissingConstants()` for backward compatibility.
     *
     * @return array<int, string>
     */
    public static function getMissingConstants(): array
    {
        $missing = [];
        foreach (self::requiredConstants() as $name) {
            if (self::readCredential($name) === '') {
                $missing[] = $name;
            }
        }
        return $missing;
    }

    /**
     * Whether all 5 R2 credentials are available and LACA_R2_PUBLIC_URL is a valid HTTP(S) URL.
     */
    public static function hasCredentials(): bool
    {
        if (!empty(self::getMissingConstants())) {
            return false;
        }
        $pub = self::getPublicUrl();
        return $pub !== '' && (str_starts_with($pub, 'https://') || str_starts_with($pub, 'http://'));
    }

    public static function getPublicUrl(): string
    {
        $raw = rtrim(self::readCredential('LACA_R2_PUBLIC_URL'), '/');
        if ($raw === '' || filter_var($raw, FILTER_VALIDATE_URL) === false) {
            return '';
        }
        return $raw;
    }

    public static function getCdnOrigin(): string
    {
        $pub = self::getPublicUrl();
        if ($pub === '') {
            return '';
        }
        $scheme = wp_parse_url($pub, PHP_URL_SCHEME);
        $host   = wp_parse_url($pub, PHP_URL_HOST);
        $port   = wp_parse_url($pub, PHP_URL_PORT);
        if (!is_string($scheme) || !is_string($host) || $scheme === '' || $host === '') {
            return '';
        }
        return $scheme . '://' . $host . ($port ? ':' . (int) $port : '');
    }

    public static function getBucket(): string
    {
        return self::readCredential('LACA_R2_BUCKET');
    }

    public static function getDefaultPrefix(): string
    {
        $host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
        $slug = sanitize_title($host);
        return $slug !== '' ? $slug : 'site';
    }

    /**
     * @return array{enabled: bool, prefix: string, types: array{image: bool, video: bool, document: bool}, delete_local: bool, quota_gb: float, on_quota: string}
     */
    public static function getDefaults(): array
    {
        return [
            'enabled'      => false,
            'prefix'       => self::getDefaultPrefix(),
            'types'        => [
                'image'    => true,
                'video'    => true,
                'document' => false,
            ],
            'delete_local' => false,
            'quota_gb'     => 9.5,
            'on_quota'     => 'local',
        ];
    }

    /**
     * @return array{enabled: bool, prefix: string, types: array{image: bool, video: bool, document: bool}, delete_local: bool, quota_gb: float, on_quota: string}
     */
    public static function getSettings(): array
    {
        $defaults = self::getDefaults();
        $saved    = get_option(self::OPTION_KEY, []);
        if (!is_array($saved)) {
            $saved = [];
        }
        $types = isset($saved['types']) && is_array($saved['types']) ? $saved['types'] : [];

        $prefix = isset($saved['prefix']) ? self::sanitizePrefix((string) $saved['prefix']) : $defaults['prefix'];
        if ($prefix === '') {
            $prefix = $defaults['prefix'];
        }

        $quotaGb = isset($saved['quota_gb']) ? (float) $saved['quota_gb'] : $defaults['quota_gb'];
        if ($quotaGb <= 0.0) {
            $quotaGb = $defaults['quota_gb'];
        }

        $onQuota = isset($saved['on_quota']) && in_array($saved['on_quota'], ['local', 'continue'], true)
            ? (string) $saved['on_quota']
            : 'local';

        return [
            'enabled'      => !empty($saved['enabled']),
            'prefix'       => $prefix,
            'types'        => [
                'image'    => array_key_exists('image', $types) ? (bool) $types['image'] : true,
                'video'    => array_key_exists('video', $types) ? (bool) $types['video'] : true,
                'document' => array_key_exists('document', $types) ? (bool) $types['document'] : false,
            ],
            'delete_local' => !empty($saved['delete_local']),
            'quota_gb'     => $quotaGb,
            'on_quota'     => $onQuota,
        ];
    }

    public static function sanitizePrefix(string $raw): string
    {
        $clean = strtolower(trim($raw));
        $clean = str_replace('\\', '/', $clean);
        $clean = (string) preg_replace('#[^a-z0-9/_-]#', '-', $clean);
        $clean = (string) preg_replace('#/+#', '/', $clean);
        return trim($clean, '/');
    }

    /**
     * Module is active ONLY when all 5 wp-config constants exist AND `enabled` is true.
     */
    public static function isActive(): bool
    {
        return self::hasCredentials() && !empty(self::getSettings()['enabled']);
    }

    public static function createClient(): ?R2Client
    {
        if (!self::hasCredentials()) {
            return null;
        }
        return new R2Client(
            self::readCredential('LACA_R2_ACCOUNT_ID'),
            self::readCredential('LACA_R2_ACCESS_KEY_ID'),
            self::readCredential('LACA_R2_SECRET_ACCESS_KEY'),
            self::readCredential('LACA_R2_BUCKET')
        );
    }

    public static function getUsageBytes(): int
    {
        return max(0, (int) get_option(self::USAGE_OPTION_KEY, 0));
    }

    public static function getQuotaBytes(): int
    {
        $settings = self::getSettings();
        return (int) round($settings['quota_gb'] * 1024 * 1024 * 1024);
    }

    public static function adjustUsageBytes(int $delta): int
    {
        $next = max(0, self::getUsageBytes() + $delta);
        update_option(self::USAGE_OPTION_KEY, $next, false);
        return $next;
    }

    /**
     * Recalculate total offloaded bytes across all `_laca_offload` post meta rows in batches.
     */
    public static function recalculateUsageBytes(): int
    {
        global $wpdb;

        $total  = 0;
        $offset = 0;
        $limit  = 200;

        while (true) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
            $rows = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s ORDER BY meta_id ASC LIMIT %d OFFSET %d",
                    self::META_KEY,
                    $limit,
                    $offset
                )
            );
            if (empty($rows)) {
                break;
            }
            foreach ($rows as $raw) {
                $meta = maybe_unserialize($raw);
                if (is_array($meta) && isset($meta['files']) && is_array($meta['files'])) {
                    foreach ($meta['files'] as $bytes) {
                        $total += max(0, (int) $bytes);
                    }
                }
            }
            if (count($rows) < $limit) {
                break;
            }
            $offset += $limit;
        }

        update_option(self::USAGE_OPTION_KEY, $total, false);
        delete_transient(self::LOCAL_DELETED_CNT_TRANSIENT);
        return $total;
    }

    /**
     * Fast aggregate counts of offloaded, local-only, and local-deleted attachments.
     *
     * @return array{offloaded: int, local: int, local_deleted: int, total: int}
     */
    public static function getAttachmentCounts(): array
    {
        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $total = (int) $wpdb->get_var(
            "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status = 'inherit'"
        );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $offloaded = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT pm.post_id) FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_type = 'attachment'",
                self::META_KEY
            )
        );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $localDeleted = (int) $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(DISTINCT pm.post_id) FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND pm.meta_value LIKE %s AND p.post_type = 'attachment'",
                self::META_KEY,
                '%"local_deleted";b:1%'
            )
        );

        return [
            'total'         => $total,
            'offloaded'     => $offloaded,
            'local'         => max(0, $total - $offloaded),
            'local_deleted' => $localDeleted,
        ];
    }

    public static function countLocalDeletedAttachments(): int
    {
        return self::getAttachmentCounts()['local_deleted'];
    }

    /**
     * Cached count of attachments that only exist on R2 (1-hour transient for admin warning checks).
     */
    public static function getLocalDeletedCountCached(): int
    {
        $cached = get_transient(self::LOCAL_DELETED_CNT_TRANSIENT);
        if ($cached !== false) {
            return max(0, (int) $cached);
        }
        $count = self::countLocalDeletedAttachments();
        set_transient(self::LOCAL_DELETED_CNT_TRANSIENT, $count, HOUR_IN_SECONDS);
        return $count;
    }

    /**
     * Check whether a MIME type is enabled in the `types` setting.
     */
    public static function isMimeAllowed(string $mime, ?array $settings = null): bool
    {
        $cfg   = $settings ?? self::getSettings();
        $types = $cfg['types'];
        $mime  = strtolower(trim($mime));

        if ($mime === '') {
            return false;
        }
        if (str_starts_with($mime, 'image/')) {
            return !empty($types['image']);
        }
        if (in_array($mime, ['video/mp4', 'video/webm'], true)) {
            return !empty($types['video']);
        }
        if ($mime === 'application/pdf') {
            return !empty($types['document']);
        }
        return false;
    }

    /**
     * Boot hooks safely (idempotent).
     */
    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;

        $instance = new self();

        if (is_admin()) {
            (new OffloadSettingsPage())->register();
            add_action('admin_notices', [$instance, 'renderAdminNotices']);
        }

        (new OffloadBatch())->register();
        add_action(self::ORPHAN_CRON_HOOK, [self::class, 'processOrphanDeletions']);

        // Do NOT attach offload/URL/CSP hooks when credentials are missing or module is disabled.
        if (!self::isActive()) {
            return;
        }

        $instance->registerRuntimeHooks();
    }

    /**
     * Register runtime offload, URL rewrite, image-edit restore & CSP hooks.
     */
    public function registerRuntimeHooks(): void
    {
        // Priority 20: MUST run AFTER WebP conversion in theme/setup/image-optimization.php (priority 10).
        add_filter('wp_generate_attachment_metadata', [$this, 'onGenerateMetadata'], 20, 2);
        add_filter('wp_update_attachment_metadata', [$this, 'onUpdateMetadata'], 20, 2);
        add_action('delete_attachment', [$this, 'onDeleteAttachment'], 10, 1);

        // Auto-restore primary file from CDN on demand when editing/cropping a `local_deleted` attachment.
        add_filter('load_image_to_edit_path', [$this, 'filterLoadImageToEditPath'], 10, 3);
        add_filter('get_attached_file', [$this, 'filterGetAttachedFileForEdit'], 10, 2);

        // URL rewrite filters (only affect attachments with `_laca_offload` meta).
        add_filter('wp_get_attachment_url', [$this, 'filterAttachmentUrl'], 20, 2);
        add_filter('wp_get_attachment_image_src', [$this, 'filterAttachmentImageSrc'], 20, 4);
        add_filter('wp_calculate_image_srcset', [$this, 'filterImageSrcset'], 20, 5);
        add_filter('wp_get_attachment_thumb_url', [$this, 'filterAttachmentThumbUrl'], 20, 2);
        add_filter('wp_prepare_attachment_for_js', [$this, 'filterPrepareAttachmentForJs'], 20, 3);

        // Content URL rewrite: `the_content` + `widget_block_content` (NO `render_block` to avoid double scanning).
        add_filter('the_content', [$this, 'filterContentUrls'], 20);
        add_filter('widget_block_content', [$this, 'filterContentUrls'], 20);

        // Allow CDN origin in CSP media-src (and img-src if tightened later).
        add_filter('laca_csp_media_src', [$this, 'filterCspSources'], 20);
        add_filter('laca_csp_img_src', [$this, 'filterCspSources'], 20);
    }

    /**
     * @param array<int, string> $sources
     * @return array<int, string>
     */
    public function filterCspSources(array $sources): array
    {
        $origin = self::getCdnOrigin();
        if ($origin !== '' && !in_array($origin, $sources, true)) {
            $sources[] = $origin;
        }
        return $sources;
    }

    /**
     * Hook: load_image_to_edit_path — auto-download primary image from CDN if `local_deleted` so crop/rotate works.
     *
     * @param string|false $filepath
     * @param int          $attachmentId
     * @param string|int[] $size
     * @return string|false
     */
    public function filterLoadImageToEditPath($filepath, int $attachmentId, $size)
    {
        if (is_string($filepath) && $filepath !== '' && is_file($filepath)) {
            return $filepath;
        }
        $localPath = (string) get_attached_file($attachmentId);
        if ($localPath !== '' && self::ensureLocalPrimaryFile($attachmentId, $localPath) && is_file($localPath)) {
            return $localPath;
        }
        return $filepath;
    }

    /**
     * Hook: get_attached_file — auto-restore primary file ONLY during active image-edit / crop AJAX,
     * thumbnail regeneration REST/AJAX, or WP-CLI `wp media regenerate` (other CLI commands such as
     * `wp post delete` or `wp laca-media push` do NOT pull files unless the filter
     * `laca_media_offload_restore_on_get_attached_file` explicitly returns true).
     * Never executes network calls during normal frontend requests.
     *
     * @param string|false $file
     * @return string|false
     */
    public function filterGetAttachedFileForEdit($file, int $attachmentId)
    {
        if (!is_string($file) || $file === '' || is_file($file)) {
            return $file;
        }

        $isRegenRest = defined('REST_REQUEST') && \REST_REQUEST
            && isset($_SERVER['REQUEST_URI'])
            && is_string($_SERVER['REQUEST_URI'])
            && stripos($_SERVER['REQUEST_URI'], 'regenerate') !== false;

        $isEditContext = doing_action('wp_ajax_image-editor')
            || doing_action('wp_ajax_crop-image')
            || doing_action('wp_ajax_imgedit-preview')
            || doing_action('wp_ajax_regeneratethumbnail')
            || $isRegenRest
            || self::isWpCliMediaRegenerate()
            || (bool) apply_filters('laca_media_offload_restore_on_get_attached_file', false, $attachmentId, $file);

        if (!$isEditContext) {
            return $file;
        }

        self::ensureLocalPrimaryFile($attachmentId, $file);
        return $file;
    }

    /**
     * Check whether the current WP-CLI invocation is specifically `wp media regenerate`.
     */
    private static function isWpCliMediaRegenerate(): bool
    {
        if (!defined('WP_CLI') || !\WP_CLI || !class_exists('\WP_CLI')) {
            return false;
        }
        $callable = ['\WP_CLI', 'get_runner'];
        if (!is_callable($callable)) {
            return false;
        }
        try {
            $runner = call_user_func($callable);
            $args   = (is_object($runner) && isset($runner->arguments) && is_array($runner->arguments))
                ? $runner->arguments
                : [];
            return ($args[0] ?? '') === 'media' && ($args[1] ?? '') === 'regenerate';
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Ensure a single local file (usually the primary attachment image) exists on disk by pulling it safely from CDN.
     */
    public static function ensureLocalPrimaryFile(int $attachmentId, string $targetAbsPath = ''): bool
    {
        if ($attachmentId <= 0) {
            return false;
        }
        $meta = get_post_meta($attachmentId, self::META_KEY, true);
        if (!is_array($meta) || empty($meta['files']) || !is_array($meta['files'])) {
            return false;
        }

        $uploadDir = wp_get_upload_dir();
        $baseDir   = rtrim(str_replace('\\', '/', (string) ($uploadDir['basedir'] ?? '')), '/');
        if ($baseDir === '') {
            return false;
        }

        $relPath = '';
        if ($targetAbsPath !== '') {
            $normTarget = str_replace('\\', '/', $targetAbsPath);
            if (str_starts_with($normTarget, $baseDir . '/')) {
                $candidate = ltrim(substr($normTarget, strlen($baseDir) + 1), '/');
                if (isset($meta['files'][$candidate])) {
                    $relPath = $candidate;
                }
            }
        }
        if ($relPath === '') {
            $firstKey = array_key_first($meta['files']);
            $relPath  = is_string($firstKey) ? $firstKey : '';
        }
        if ($relPath === '' || !self::isSafeRelativePath($relPath)) {
            return false;
        }

        $expectedSize = max(0, (int) ($meta['files'][$relPath] ?? 0));
        $prefix       = isset($meta['prefix']) ? self::sanitizePrefix((string) $meta['prefix']) : '';

        $res = self::downloadFileFromCdn($attachmentId, $relPath, $expectedSize, $prefix, $baseDir);
        return $res['ok'];
    }

    /**
     * Download one offloaded file strictly from `LACA_R2_PUBLIC_URL` into uploads basedir with size check & atomic rename.
     *
     * @return array{ok: bool, reason: string, restored: bool, code: int}
     */
    private static function downloadFileFromCdn(
        int $attachmentId,
        string $relPath,
        int $expectedSize,
        string $prefix,
        string $baseDir
    ): array {
        if (!self::isSafeRelativePath($relPath)) {
            return ['ok' => false, 'reason' => 'unsafe_path', 'restored' => false, 'code' => 0];
        }

        $absPath = $baseDir . '/' . $relPath;
        if (is_file($absPath) && ($expectedSize === 0 || (int) filesize($absPath) === $expectedSize)) {
            return ['ok' => true, 'reason' => 'already_local', 'restored' => false, 'code' => 200];
        }

        $publicUrl = self::getPublicUrl();
        if ($publicUrl === '') {
            return ['ok' => false, 'reason' => 'no_public_url', 'restored' => false, 'code' => 0];
        }

        $key       = ($prefix !== '' ? $prefix . '/' : '') . $relPath;
        $remoteUrl = $publicUrl . '/' . R2Client::encodeObjectKey($key);
        if (!str_starts_with($remoteUrl, $publicUrl . '/')) {
            return ['ok' => false, 'reason' => 'invalid_remote_url', 'restored' => false, 'code' => 0];
        }

        $resp = wp_remote_get($remoteUrl, [
            'timeout'     => R2Client::REQUEST_TIMEOUT,
            'redirection' => 2,
            'sslverify'   => true,
        ]);
        if (is_wp_error($resp)) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log(sprintf('[laca-media-offload] pull failed attachment=%d error=%s', $attachmentId, $resp->get_error_code()));
            return ['ok' => false, 'reason' => 'download_failed', 'restored' => false, 'code' => 0];
        }

        $code = (int) wp_remote_retrieve_response_code($resp);
        $body = (string) wp_remote_retrieve_body($resp);
        if ($code !== 200 || ($expectedSize > 0 && strlen($body) !== $expectedSize)) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log(sprintf('[laca-media-offload] pull size/http mismatch attachment=%d http=%d', $attachmentId, $code));
            return ['ok' => false, 'reason' => 'verify_failed', 'restored' => false, 'code' => $code];
        }

        $dir = dirname($absPath);
        if (!is_dir($dir) && !wp_mkdir_p($dir)) {
            return ['ok' => false, 'reason' => 'mkdir_failed', 'restored' => false, 'code' => 0];
        }

        $tmpPath = $absPath . '.laca-pull.tmp';
        if (file_put_contents($tmpPath, $body) === false || !rename($tmpPath, $absPath)) {
            // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
            @unlink($tmpPath);
            return ['ok' => false, 'reason' => 'write_failed', 'restored' => false, 'code' => 0];
        }

        return ['ok' => true, 'reason' => 'restored', 'restored' => true, 'code' => 200];
    }

    /**
     * Hook: wp_generate_attachment_metadata (priority 20 — after WebP conversion at priority 10).
     * Also handles regeneration when an attachment already has `_laca_offload` meta.
     *
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    public function onGenerateMetadata($metadata, int $attachmentId)
    {
        if (!self::isActive() || !is_array($metadata)) {
            return $metadata;
        }
        $existing = get_post_meta($attachmentId, self::META_KEY, true);
        $isUpdate = is_array($existing) && !empty($existing['files']);
        self::offloadAttachment($attachmentId, $metadata, $isUpdate);
        return $metadata;
    }

    /**
     * Hook: wp_update_attachment_metadata (priority 20 — media crop/rotate adds new files).
     * Skips intermediate calls made inside wp_create_image_subsizes()/wp_generate_attachment_metadata()
     * so restored primary files are not deleted before all subsizes finish generating;
     * onGenerateMetadata() will run once generation finishes.
     *
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>
     */
    public function onUpdateMetadata($metadata, int $attachmentId)
    {
        if (!self::isActive() || !is_array($metadata)) {
            return $metadata;
        }
        $existing = get_post_meta($attachmentId, self::META_KEY, true);
        if (!is_array($existing)) {
            return $metadata;
        }
        // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 12);
        foreach ($trace as $frame) {
            $fn = $frame['function'] ?? '';
            if ($fn === 'wp_create_image_subsizes' || $fn === 'wp_generate_attachment_metadata') {
                return $metadata;
            }
        }
        self::offloadAttachment($attachmentId, $metadata, true);
        return $metadata;
    }

    /**
     * Hook: delete_attachment — remove all offloaded keys from R2; queue failures in orphans option.
     */
    public function onDeleteAttachment(int $attachmentId): void
    {
        $meta = get_post_meta($attachmentId, self::META_KEY, true);
        if (!is_array($meta) || empty($meta['files']) || !is_array($meta['files'])) {
            return;
        }

        self::clearUrlTransientsForFiles(array_keys($meta['files']));

        $client = self::createClient();
        $prefix = isset($meta['prefix']) ? trim((string) $meta['prefix'], '/') : self::getSettings()['prefix'];
        $bytes  = 0;
        $failed = [];

        foreach ($meta['files'] as $relPath => $size) {
            $bytes += max(0, (int) $size);
            $rel    = ltrim(str_replace('\\', '/', (string) $relPath), '/');
            if ($rel === '') {
                continue;
            }
            $key = ($prefix !== '' ? $prefix . '/' : '') . $rel;
            if (!$client instanceof R2Client) {
                $failed[] = $key;
                continue;
            }
            $res = $client->deleteObject($key);
            if (!$res['ok']) {
                $failed[] = $key;
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log(sprintf('[laca-media-offload] delete failed attachment=%d http=%d', $attachmentId, $res['code']));
            }
        }

        if ($bytes > 0) {
            self::adjustUsageBytes(-$bytes);
        }
        delete_transient(self::LOCAL_DELETED_CNT_TRANSIENT);

        if (!empty($failed)) {
            self::enqueueOrphans($failed);
        }
    }

    /**
     * Offload an attachment (main file + all generated sizes + original_image) to Cloudflare R2.
     *
     * @param array<string, mixed>|null $metadata
     * @return array{ok: bool, reason: string, uploaded_files: int, uploaded_bytes: int, code: int}
     */
    public static function offloadAttachment(int $attachmentId, ?array $metadata = null, bool $isUpdate = false): array
    {
        if (!self::isActive()) {
            return ['ok' => false, 'reason' => 'inactive', 'uploaded_files' => 0, 'uploaded_bytes' => 0, 'code' => 0];
        }

        $post = get_post($attachmentId);
        if (!$post instanceof \WP_Post || $post->post_type !== 'attachment') {
            return ['ok' => false, 'reason' => 'not_attachment', 'uploaded_files' => 0, 'uploaded_bytes' => 0, 'code' => 0];
        }

        $settings = self::getSettings();
        $mime     = (string) get_post_mime_type($attachmentId);
        if (!self::isMimeAllowed($mime, $settings)) {
            return ['ok' => false, 'reason' => 'mime_skipped', 'uploaded_files' => 0, 'uploaded_bytes' => 0, 'code' => 0];
        }

        $existing = get_post_meta($attachmentId, self::META_KEY, true);
        if (!$isUpdate && is_array($existing) && !empty($existing['files'])) {
            return ['ok' => true, 'reason' => 'already_offloaded', 'uploaded_files' => 0, 'uploaded_bytes' => 0, 'code' => 200];
        }

        $client = self::createClient();
        if (!$client instanceof R2Client) {
            return ['ok' => false, 'reason' => 'no_credentials', 'uploaded_files' => 0, 'uploaded_bytes' => 0, 'code' => 0];
        }

        if ($metadata === null) {
            $fetched  = wp_get_attachment_metadata($attachmentId);
            $metadata = is_array($fetched) ? $fetched : [];
        }

        $uploadDir = wp_get_upload_dir();
        $baseDir   = rtrim(str_replace('\\', '/', (string) ($uploadDir['basedir'] ?? '')), '/');
        if ($baseDir === '') {
            return ['ok' => false, 'reason' => 'no_upload_dir', 'uploaded_files' => 0, 'uploaded_bytes' => 0, 'code' => 0];
        }

        $candidates = self::collectRelativeFiles($attachmentId, $metadata, $baseDir);
        if (empty($candidates)) {
            return ['ok' => false, 'reason' => 'no_files', 'uploaded_files' => 0, 'uploaded_bytes' => 0, 'code' => 0];
        }

        $existingFiles = ($isUpdate && is_array($existing) && isset($existing['files']) && is_array($existing['files']))
            ? $existing['files']
            : [];

        $toUpload      = [];
        $newTotalBytes = 0;

        foreach ($candidates as $relPath => $fileMime) {
            $absPath = $baseDir . '/' . $relPath;
            if (!is_file($absPath) || !is_readable($absPath)) {
                continue;
            }
            $size = (int) filesize($absPath);

            // On update (crop/rotate/regenerate): skip only if file is already recorded with same byte size.
            if ($isUpdate && isset($existingFiles[$relPath]) && (int) $existingFiles[$relPath] === $size) {
                continue;
            }

            // Videos > 50MB: keep on hosting and show admin hint to use YouTube (per plan section 2).
            if (str_starts_with($fileMime, 'video/') && $size > self::MAX_DIRECT_VIDEO_BYTES) {
                set_transient(self::VIDEO_NOTICE_TRANSIENT, $attachmentId, DAY_IN_SECONDS);
                return ['ok' => false, 'reason' => 'video_too_large', 'uploaded_files' => 0, 'uploaded_bytes' => 0, 'code' => 0];
            }

            $toUpload[$relPath] = [
                'abs'  => $absPath,
                'mime' => $fileMime,
                'size' => $size,
            ];
            $newTotalBytes += $size;
        }

        $prefix = ($isUpdate && is_array($existing) && !empty($existing['prefix']))
            ? self::sanitizePrefix((string) $existing['prefix'])
            : $settings['prefix'];

        if (empty($toUpload)) {
            // Even when no bytes changed (e.g. thumbnail regeneration after temp CDN restore),
            // clean up any restored local files if delete_local is enabled and HEAD matches.
            if ($isUpdate && !empty($settings['delete_local']) && !empty($existingFiles)) {
                $allVerifiedAndDeleted = true;
                foreach ($existingFiles as $relPath => $expectedBytes) {
                    $abs = $baseDir . '/' . $relPath;
                    if (!is_file($abs)) {
                        continue;
                    }
                    $key  = ($prefix !== '' ? $prefix . '/' : '') . $relPath;
                    $head = $client->headObject($key);
                    if ($head['ok'] && $head['code'] === 200 && $head['size'] === (int) $expectedBytes) {
                        // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
                        if (!@unlink($abs)) {
                            $allVerifiedAndDeleted = false;
                        }
                    } else {
                        $allVerifiedAndDeleted = false;
                    }
                }
                if ($allVerifiedAndDeleted && is_array($existing) && empty($existing['local_deleted'])) {
                    $existing['local_deleted'] = true;
                    update_post_meta($attachmentId, self::META_KEY, $existing);
                    delete_transient(self::LOCAL_DELETED_CNT_TRANSIENT);
                }
            }
            return ['ok' => true, 'reason' => 'nothing_new', 'uploaded_files' => 0, 'uploaded_bytes' => 0, 'code' => 200];
        }

        // Enforce quota limit when on_quota = 'local'
        $quotaBytes = self::getQuotaBytes();
        $usageBytes = self::getUsageBytes();
        if ($settings['on_quota'] === 'local' && ($usageBytes + $newTotalBytes) > $quotaBytes) {
            self::triggerQuotaAlert($usageBytes, $quotaBytes);
            return ['ok' => false, 'reason' => 'quota_exceeded', 'uploaded_files' => 0, 'uploaded_bytes' => 0, 'code' => 0];
        }

        $uploadedFiles = [];
        $usageDelta    = 0;

        foreach ($toUpload as $relPath => $info) {
            $key = ($prefix !== '' ? $prefix . '/' : '') . $relPath;
            $res = $client->putObject($key, $info['abs'], $info['mime']);
            if (!$res['ok']) {
                // Short log ONLY: attachment ID + HTTP code (NEVER log headers or signature).
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log(sprintf('[laca-media-offload] upload failed attachment=%d http=%d', $attachmentId, $res['code']));
                return [
                    'ok'             => false,
                    'reason'         => 'http_error',
                    'uploaded_files' => 0,
                    'uploaded_bytes' => 0,
                    'code'           => $res['code'],
                ];
            }
            $prevSize                = isset($existingFiles[$relPath]) ? max(0, (int) $existingFiles[$relPath]) : 0;
            $uploadedFiles[$relPath] = $info['size'];
            $usageDelta             += ($info['size'] - $prevSize);
        }

        // Optional local deletion: ONLY after HEAD returns 200 and exact byte size match.
        $allFiles     = array_merge($existingFiles, $uploadedFiles);
        $localDeleted = ($isUpdate && is_array($existing) && !empty($existing['local_deleted']));

        if (!empty($settings['delete_local'])) {
            $allVerifiedAndDeleted = true;
            foreach ($allFiles as $relPath => $expectedBytes) {
                $abs = $baseDir . '/' . $relPath;
                if (!is_file($abs)) {
                    continue;
                }
                $key  = ($prefix !== '' ? $prefix . '/' : '') . $relPath;
                $head = $client->headObject($key);
                if ($head['ok'] && $head['code'] === 200 && $head['size'] === (int) $expectedBytes) {
                    // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
                    if (!@unlink($abs)) {
                        $allVerifiedAndDeleted = false;
                    }
                } else {
                    $allVerifiedAndDeleted = false;
                    // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                    error_log(sprintf('[laca-media-offload] verify-before-delete failed attachment=%d http=%d', $attachmentId, $head['code']));
                }
            }
            $localDeleted = $allVerifiedAndDeleted;
        }

        $meta = [
            'provider'      => 'r2',
            'bucket'        => self::getBucket(),
            'prefix'        => $prefix,
            'files'         => $allFiles,
            'local_deleted' => $localDeleted,
            'at'            => time(),
        ];

        update_post_meta($attachmentId, self::META_KEY, $meta);
        if ($usageDelta !== 0) {
            self::adjustUsageBytes($usageDelta);
        }
        delete_transient(self::LOCAL_DELETED_CNT_TRANSIENT);
        self::clearUrlTransientsForFiles(array_keys($allFiles));

        return [
            'ok'             => true,
            'reason'         => 'uploaded',
            'uploaded_files' => count($uploadedFiles),
            'uploaded_bytes' => max(0, $usageDelta),
            'code'           => 200,
        ];
    }

    /**
     * Pull an offloaded attachment back to local hosting, verify every file's byte size,
     * THEN delete its objects from Cloudflare R2 (queueing any failed DELETEs in orphans),
     * decrement usage counter, and remove `_laca_offload` meta.
     *
     * @return array{ok: bool, reason: string, restored_files: int, deleted_r2: int, orphaned_r2: int, code: int}
     */
    public static function pullAttachment(int $attachmentId): array
    {
        $meta = get_post_meta($attachmentId, self::META_KEY, true);
        if (!is_array($meta) || empty($meta['files']) || !is_array($meta['files'])) {
            return ['ok' => true, 'reason' => 'not_offloaded', 'restored_files' => 0, 'deleted_r2' => 0, 'orphaned_r2' => 0, 'code' => 200];
        }

        $uploadDir = wp_get_upload_dir();
        $baseDir   = rtrim(str_replace('\\', '/', (string) ($uploadDir['basedir'] ?? '')), '/');
        if ($baseDir === '') {
            return ['ok' => false, 'reason' => 'no_upload_dir', 'restored_files' => 0, 'deleted_r2' => 0, 'orphaned_r2' => 0, 'code' => 0];
        }

        $prefix     = isset($meta['prefix']) ? self::sanitizePrefix((string) $meta['prefix']) : '';
        $restored   = 0;
        $totalBytes = 0;

        // Step 1: Ensure EVERY file is present locally with exact expected byte size BEFORE deleting anything on R2.
        foreach ($meta['files'] as $relPath => $expectedBytes) {
            $rel          = (string) $relPath;
            $expectedSize = max(0, (int) $expectedBytes);
            $totalBytes  += $expectedSize;

            $dl = self::downloadFileFromCdn($attachmentId, $rel, $expectedSize, $prefix, $baseDir);
            if (!$dl['ok']) {
                return [
                    'ok'             => false,
                    'reason'         => $dl['reason'],
                    'restored_files' => $restored,
                    'deleted_r2'     => 0,
                    'orphaned_r2'    => 0,
                    'code'           => $dl['code'],
                ];
            }
            if ($dl['restored']) {
                $restored++;
            }
        }

        // Step 2: Every file is verified locally -> delete each key on R2; queue failures in orphans.
        $client     = self::createClient();
        $deletedR2  = 0;
        $failedKeys = [];

        foreach (array_keys($meta['files']) as $relPath) {
            $rel = ltrim(str_replace('\\', '/', (string) $relPath), '/');
            if ($rel === '') {
                continue;
            }
            $key = ($prefix !== '' ? $prefix . '/' : '') . $rel;
            if (!$client instanceof R2Client) {
                $failedKeys[] = $key;
                continue;
            }
            $del = $client->deleteObject($key);
            if ($del['ok']) {
                $deletedR2++;
            } else {
                $failedKeys[] = $key;
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log(sprintf('[laca-media-offload] pull r2 delete failed attachment=%d http=%d', $attachmentId, $del['code']));
            }
        }

        if (!empty($failedKeys)) {
            self::enqueueOrphans($failedKeys);
        }

        // Step 3: Subtract usage, remove meta, invalidate caches.
        if ($totalBytes > 0) {
            self::adjustUsageBytes(-$totalBytes);
        }
        delete_post_meta($attachmentId, self::META_KEY);
        delete_transient(self::LOCAL_DELETED_CNT_TRANSIENT);
        self::clearUrlTransientsForFiles(array_keys($meta['files']));

        return [
            'ok'             => true,
            'reason'         => 'pulled',
            'restored_files' => $restored,
            'deleted_r2'     => $deletedR2,
            'orphaned_r2'    => count($failedKeys),
            'code'           => 200,
        ];
    }

    /**
     * Validate a relative uploads path: forbid traversal (`..`), absolute paths, drive letters, and NUL bytes.
     */
    public static function isSafeRelativePath(string $relPath): bool
    {
        if ($relPath === '' || str_contains($relPath, "\0")) {
            return false;
        }
        $norm = str_replace('\\', '/', $relPath);
        if (str_starts_with($norm, '/') || preg_match('/^[a-zA-Z]:/', $norm)) {
            return false;
        }
        foreach (explode('/', $norm) as $seg) {
            if ($seg === '..' || $seg === '.') {
                return false;
            }
        }
        return true;
    }

    /**
     * Collect main file + intermediate sizes + original_image relative to uploads basedir.
     *
     * @param array<string, mixed> $metadata
     * @return array<string, string> Map of relative_path => mime_type
     */
    private static function collectRelativeFiles(int $attachmentId, array $metadata, string $baseDir): array
    {
        $files   = [];
        $primary = '';

        if (!empty($metadata['file']) && is_string($metadata['file'])) {
            $primary = ltrim(str_replace('\\', '/', $metadata['file']), '/');
        } else {
            $attached = (string) get_attached_file($attachmentId);
            $normAbs  = str_replace('\\', '/', $attached);
            if ($attached !== '' && str_starts_with($normAbs, $baseDir . '/')) {
                $primary = ltrim(substr($normAbs, strlen($baseDir) + 1), '/');
            }
        }

        if ($primary === '' || !self::isSafeRelativePath($primary)) {
            return [];
        }

        $mainMime        = (string) get_post_mime_type($attachmentId);
        $files[$primary] = $mainMime !== '' ? $mainMime : 'application/octet-stream';

        $subDir = dirname($primary);
        $subDir = ($subDir === '.' || $subDir === '/') ? '' : trim($subDir, '/');

        if (isset($metadata['sizes']) && is_array($metadata['sizes'])) {
            foreach ($metadata['sizes'] as $sizeData) {
                if (!is_array($sizeData) || empty($sizeData['file'])) {
                    continue;
                }
                $fname = basename((string) $sizeData['file']);
                $rel   = ($subDir !== '' ? $subDir . '/' : '') . $fname;
                if (self::isSafeRelativePath($rel)) {
                    $sizeMime    = !empty($sizeData['mime-type']) ? (string) $sizeData['mime-type'] : $files[$primary];
                    $files[$rel] = $sizeMime;
                }
            }
        }

        if (!empty($metadata['original_image']) && is_string($metadata['original_image'])) {
            $origName = basename($metadata['original_image']);
            $origRel  = ($subDir !== '' ? $subDir . '/' : '') . $origName;
            if (self::isSafeRelativePath($origRel) && !isset($files[$origRel])) {
                $ft               = wp_check_filetype($origName);
                $files[$origRel] = !empty($ft['type']) ? (string) $ft['type'] : $files[$primary];
            }
        }

        return $files;
    }

    /**
     * Clear persistent URL -> attachment ID transients for a list of relative uploads paths.
     *
     * @param array<int, string> $relPaths
     */
    private static function clearUrlTransientsForFiles(array $relPaths): void
    {
        $uploadDir = wp_get_upload_dir();
        $baseUrl   = rtrim((string) ($uploadDir['baseurl'] ?? ''), '/');
        if ($baseUrl === '') {
            return;
        }
        foreach ($relPaths as $rel) {
            $clean = ltrim(str_replace('\\', '/', (string) $rel), '/');
            if ($clean !== '') {
                delete_transient(self::URL_ID_TRANSIENT_PREFIX . md5($baseUrl . '/' . $clean));
            }
        }
    }

    /**
     * Rewrite an uploads URL to CDN URL for an attachment that has `_laca_offload` meta.
     */
    public static function rewriteUrlForAttachment(string $url, int $attachmentId): string
    {
        if ($url === '' || $attachmentId <= 0 || !self::isActive()) {
            return $url;
        }

        $meta = get_post_meta($attachmentId, self::META_KEY, true);
        if (!is_array($meta) || empty($meta['files'])) {
            return $url;
        }

        $publicUrl = self::getPublicUrl();
        if ($publicUrl === '') {
            return $url;
        }

        $uploadDir = wp_get_upload_dir();
        $baseUrl   = rtrim((string) ($uploadDir['baseurl'] ?? ''), '/');
        if ($baseUrl === '' || !str_starts_with($url, $baseUrl . '/')) {
            return $url;
        }

        $prefix  = isset($meta['prefix']) ? self::sanitizePrefix((string) $meta['prefix']) : self::getSettings()['prefix'];
        $cdnBase = $publicUrl . ($prefix !== '' ? '/' . $prefix : '');

        return $cdnBase . substr($url, strlen($baseUrl));
    }

    public function filterAttachmentUrl(string $url, int $postId): string
    {
        return self::rewriteUrlForAttachment($url, $postId);
    }

    /**
     * @param array<int, mixed>|false $image
     * @return array<int, mixed>|false
     */
    public function filterAttachmentImageSrc($image, int $attachmentId, $size, bool $icon)
    {
        if (is_array($image) && isset($image[0]) && is_string($image[0])) {
            $image[0] = self::rewriteUrlForAttachment($image[0], $attachmentId);
        }
        return $image;
    }

    /**
     * @param array<int, array<string, mixed>> $sources
     * @return array<int, array<string, mixed>>
     */
    public function filterImageSrcset($sources, $sizeArray, $imageSrc, $imageMeta, int $attachmentId)
    {
        if (!is_array($sources) || $attachmentId <= 0) {
            return $sources;
        }
        $meta = get_post_meta($attachmentId, self::META_KEY, true);
        if (!is_array($meta) || empty($meta['files'])) {
            return $sources;
        }
        foreach ($sources as $width => $source) {
            if (is_array($source) && isset($source['url']) && is_string($source['url'])) {
                $sources[$width]['url'] = self::rewriteUrlForAttachment($source['url'], $attachmentId);
            }
        }
        return $sources;
    }

    /**
     * @param string|false $url
     * @return string|false
     */
    public function filterAttachmentThumbUrl($url, int $postId)
    {
        if (is_string($url) && $url !== '') {
            return self::rewriteUrlForAttachment($url, $postId);
        }
        return $url;
    }

    /**
     * @param array<string, mixed>       $response
     * @param \WP_Post                   $attachment
     * @param array<string, mixed>|false $meta
     * @return array<string, mixed>
     */
    public function filterPrepareAttachmentForJs(array $response, $attachment, $meta): array
    {
        $attachmentId = ($attachment instanceof \WP_Post) ? (int) $attachment->ID : (int) ($response['id'] ?? 0);
        if ($attachmentId <= 0) {
            return $response;
        }
        $offload = get_post_meta($attachmentId, self::META_KEY, true);
        if (!is_array($offload) || empty($offload['files'])) {
            return $response;
        }

        if (!empty($response['url']) && is_string($response['url'])) {
            $response['url'] = self::rewriteUrlForAttachment($response['url'], $attachmentId);
        }
        if (!empty($response['originalImageURL']) && is_string($response['originalImageURL'])) {
            $response['originalImageURL'] = self::rewriteUrlForAttachment($response['originalImageURL'], $attachmentId);
        }
        if (!empty($response['sizes']) && is_array($response['sizes'])) {
            foreach ($response['sizes'] as $sizeKey => $sizeData) {
                if (is_array($sizeData) && !empty($sizeData['url']) && is_string($sizeData['url'])) {
                    $response['sizes'][$sizeKey]['url'] = self::rewriteUrlForAttachment($sizeData['url'], $attachmentId);
                }
            }
        }
        return $response;
    }

    /**
     * Rewrite upload URLs embedded in post_content / widget_block_content at render time (never mutates DB).
     *
     * Fast paths:
     * 1. Early exit if module inactive or no offloaded media exists (`usage <= 0`).
     * 2. Extract attachment ID directly from `class="wp-image-{ID}"` or `data-id="{ID}"` (0 DB URL lookups).
     * 3. For remaining URLs without an inline ID, look up via persistent 7-day transient `laca_mo_u_{md5}`
     *    (caches both positive IDs and 0 for not-found).
     */
    public function filterContentUrls(string $content): string
    {
        if ($content === '' || !self::isActive() || self::getUsageBytes() <= 0) {
            return $content;
        }

        $uploadDir = wp_get_upload_dir();
        $baseUrl   = rtrim((string) ($uploadDir['baseurl'] ?? ''), '/');
        if ($baseUrl === '' || !str_contains($content, $baseUrl . '/')) {
            return $content;
        }

        $quotedBase = preg_quote($baseUrl, '#');
        $urlPattern = '#' . $quotedBase . '/[^\s"\'<>),]+#';

        // Pass 1: Rewrite URLs inside tags carrying `wp-image-{ID}` or `data-id="{ID}"` without calling attachment_url_to_postid().
        $content = (string) preg_replace_callback(
            '/<(?:img|source|video|figure|a)\b[^>]*>/i',
            static function (array $tagMatch) use ($baseUrl, $urlPattern): string {
                $tag = $tagMatch[0];
                if (!str_contains($tag, $baseUrl . '/')) {
                    return $tag;
                }
                $attachmentId = 0;
                if (preg_match('/\bwp-image-(\d+)\b/', $tag, $idMatch)) {
                    $attachmentId = (int) $idMatch[1];
                } elseif (preg_match('/\bdata-id=["\'](\d+)["\']/', $tag, $idMatch)) {
                    $attachmentId = (int) $idMatch[1];
                }
                if ($attachmentId <= 0) {
                    return $tag;
                }

                return (string) preg_replace_callback(
                    $urlPattern,
                    static fn (array $um): string => self::rewriteUrlForAttachment($um[0], $attachmentId),
                    $tag
                );
            },
            $content
        );

        // If Pass 1 already rewrote every uploads URL, skip Pass 2 completely.
        if (!str_contains($content, $baseUrl . '/')) {
            return $content;
        }

        // Pass 2: Remaining upload URLs without inline ID — resolve via persistent 7-day URL -> ID transient.
        if (!preg_match_all($urlPattern, $content, $matches) || empty($matches[0])) {
            return $content;
        }

        $replacements = [];
        foreach (array_unique($matches[0]) as $foundUrl) {
            $attachmentId = self::resolveUrlToAttachmentId($foundUrl);
            if ($attachmentId > 0) {
                $rewritten = self::rewriteUrlForAttachment($foundUrl, $attachmentId);
                if ($rewritten !== '' && $rewritten !== $foundUrl) {
                    $replacements[$foundUrl] = $rewritten;
                }
            }
        }

        if (empty($replacements)) {
            return $content;
        }

        return strtr($content, $replacements);
    }

    /**
     * Resolve an uploads URL to an attachment ID with a persistent 7-day transient cache
     * (caches both found IDs and 0 for not-found so repeat views execute 0 meta_value queries).
     */
    private static function resolveUrlToAttachmentId(string $url): int
    {
        $transientKey = self::URL_ID_TRANSIENT_PREFIX . md5($url);
        $cached       = get_transient($transientKey);
        if ($cached !== false) {
            return max(0, (int) $cached);
        }

        $attachmentId = (int) attachment_url_to_postid($url);
        if ($attachmentId <= 0) {
            // Handle intermediate size filenames like `photo-768x512.webp` -> `photo.webp`
            $stripped = (string) preg_replace('/-\d+x\d+(?=\.[^.\/]+$)/', '', $url);
            if ($stripped !== $url) {
                $attachmentId = (int) attachment_url_to_postid($stripped);
            }
        }

        set_transient($transientKey, $attachmentId, self::URL_CACHE_TTL);
        return $attachmentId;
    }

    /**
     * Trigger quota warning (admin notice + 1 email gated by 7-day transient).
     */
    private static function triggerQuotaAlert(int $usageBytes, int $quotaBytes): void
    {
        if (get_transient(self::QUOTA_ALERT_TRANSIENT)) {
            return;
        }
        set_transient(self::QUOTA_ALERT_TRANSIENT, [
            'usage' => $usageBytes,
            'quota' => $quotaBytes,
            'at'    => time(),
        ], 7 * DAY_IN_SECONDS);

        $adminEmail = (string) get_option('admin_email');
        if ($adminEmail !== '' && is_email($adminEmail)) {
            $siteName = wp_specialchars_decode((string) get_option('blogname'), ENT_QUOTES);
            /* translators: %s: site name */
            $subject = sprintf(__('[%s] Media Offload R2 đã chạm ngưỡng hạn mức', 'laca'), $siteName);
            /* translators: 1: used GB, 2: quota GB, 3: settings URL */
            $body = sprintf(
                __("Dung lượng Media Offload trên Cloudflare R2 hiện là %1\$s GB / ngưỡng %2\$s GB.\n\nCác file mới tải lên đang tự động lưu trên hosting để tránh phát sinh phí vượt 10GB miễn phí của R2 (\$0.015/GB/tháng). Ảnh cũ trên R2 vẫn hiển thị bình thường.\n\nXem cài đặt: %3\$s", 'laca'),
                number_format($usageBytes / 1073741824, 2),
                number_format($quotaBytes / 1073741824, 2),
                admin_url('admin.php?page=laca-media-offload')
            );
            // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
            @wp_mail($adminEmail, $subject, $body);
        }
    }

    /**
     * Render admin notices for missing-credentials-with-deleted-locals, quota reached, and oversized video hint.
     */
    public function renderAdminNotices(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        // Critical warning: R2 credentials missing while attachments only exist on R2 (images broken!)
        if (!self::hasCredentials()) {
            $onlyOnR2 = self::getLocalDeletedCountCached();
            if ($onlyOnR2 > 0) {
                $settingsUrl = admin_url('admin.php?page=' . OffloadSettingsPage::PAGE_SLUG);
                echo '<div class="notice notice-error"><p>';
                printf(
                    /* translators: 1: number of attachments only on R2, 2: settings link open tag, 3: settings link close tag */
                    esc_html(
                        _n(
                            '%1$d tệp chỉ còn trên R2 nhưng thiếu thông tin kết nối R2 — ảnh đang bị vỡ. %2$sNhập ở trang Media Offload hoặc khai báo hằng số%3$s.',
                            '%1$d tệp chỉ còn trên R2 nhưng thiếu thông tin kết nối R2 — ảnh đang bị vỡ. %2$sNhập ở trang Media Offload hoặc khai báo hằng số%3$s.',
                            $onlyOnR2,
                            'laca'
                        )
                    ),
                    $onlyOnR2,
                    '<a href="' . esc_url($settingsUrl) . '">',
                    '</a>'
                );
                echo '</p></div>';
            }
        }

        $quotaAlert = get_transient(self::QUOTA_ALERT_TRANSIENT);
        if (is_array($quotaAlert) && self::isActive() && self::getSettings()['on_quota'] === 'local') {
            $settingsUrl = admin_url('admin.php?page=' . OffloadSettingsPage::PAGE_SLUG);
            echo '<div class="notice notice-warning"><p>';
            printf(
                /* translators: 1: used GB, 2: quota GB, 3: link open tag, 4: link close tag */
                esc_html__('Media Offload R2 đã chạm ngưỡng hạn mức (%1$s GB / %2$s GB). File mới đang được lưu trên hosting để tránh phát sinh phí. %3$sMở cài đặt Media Offload%4$s.', 'laca'),
                esc_html(number_format(self::getUsageBytes() / 1073741824, 2)),
                esc_html(number_format(self::getQuotaBytes() / 1073741824, 2)),
                '<a href="' . esc_url($settingsUrl) . '">',
                '</a>'
            );
            echo '</p></div>';
        }

        $largeVideoId = (int) get_transient(self::VIDEO_NOTICE_TRANSIENT);
        if ($largeVideoId > 0) {
            delete_transient(self::VIDEO_NOTICE_TRANSIENT);
            echo '<div class="notice notice-info is-dismissible"><p>';
            echo esc_html__('Video lớn hơn 50MB không tự động đẩy lên R2 (nên đăng YouTube và nhúng youtube-nocookie). File vẫn được lưu an toàn trên hosting.', 'laca');
            echo '</p></div>';
        }
    }

    /**
     * Queue failed R2 deletion keys for daily cron retry.
     *
     * @param array<int, string> $keys
     */
    private static function enqueueOrphans(array $keys): void
    {
        $existing = get_option(self::ORPHANS_OPTION_KEY, []);
        if (!is_array($existing)) {
            $existing = [];
        }
        $merged = array_values(array_unique(array_merge($existing, $keys)));
        update_option(self::ORPHANS_OPTION_KEY, $merged, false);

        if (!wp_next_scheduled(self::ORPHAN_CRON_HOOK)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::ORPHAN_CRON_HOOK);
        }
    }

    /**
     * Cron callback: retry deleting orphaned R2 keys.
     */
    public static function processOrphanDeletions(): void
    {
        $orphans = get_option(self::ORPHANS_OPTION_KEY, []);
        if (!is_array($orphans) || empty($orphans)) {
            return;
        }

        $client = self::createClient();
        if (!$client instanceof R2Client) {
            return;
        }

        $remaining = [];
        foreach (array_slice($orphans, 0, 50) as $key) {
            $res = $client->deleteObject((string) $key);
            if (!$res['ok']) {
                $remaining[] = (string) $key;
            }
        }
        if (count($orphans) > 50) {
            $remaining = array_merge($remaining, array_slice($orphans, 50));
        }

        if (empty($remaining)) {
            delete_option(self::ORPHANS_OPTION_KEY);
        } else {
            update_option(self::ORPHANS_OPTION_KEY, array_values(array_unique($remaining)), false);
        }
    }
}
