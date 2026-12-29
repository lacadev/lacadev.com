<?php

namespace App\Cli\Sync;

use App\Settings\LacaTools\Management\SiteConfig\ConfigRegistry;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * LocalSafe
 *
 * Đảm bảo database sau khi kéo từ production về môi trường local
 * được làm sạch, ngắt kết nối gửi ra ngoài, đổi URL an toàn và ẩn danh.
 */
class LocalSafe
{
    /**
     * Thực hiện toàn bộ quy trình làm sạch và an toàn cho local
     *
     * @param string $prodUrl URL production
     * @param string $localUrl URL local
     * @param bool $anonymize Có ẩn danh thông tin cá nhân hay không
     * @return array{success: bool, steps: array<string>, errors: array<string>}
     */
    public static function makeSafe(string $prodUrl, string $localUrl = '', bool $anonymize = false): array
    {
        $steps = [];
        $errors = [];

        self::flushOptionCaches();

        if (empty($localUrl)) {
            $localUrl = home_url();
        }

        $prodUrl = rtrim(trim($prodUrl), '/');
        $localUrl = rtrim(trim($localUrl), '/');

        // 1. Search & Replace URL
        if (!empty($prodUrl) && !empty($localUrl) && $prodUrl !== $localUrl) {
            $srResult = self::replaceUrls($prodUrl, $localUrl);
            self::flushOptionCaches();
            $steps[] = sprintf(__('Đã thay thế URL từ %s sang %s.', 'laca'), $prodUrl, $localUrl);
            if (!empty($srResult['output'])) {
                $steps[] = $srResult['output'];
            }
        }

        // 2. Ngắt kết nối hub và các key tracker danh tính
        self::neutralizeHubAndTracker();
        $steps[] = __('Đã vô hiệu hóa danh tính site và ngắt kết nối Hub/Tracker.', 'laca');

        // 3. Vô hiệu hóa Discord hub đẩy thông báo ra production
        self::neutralizeDiscordHub();
        $steps[] = __('Đã tắt chế độ cho phép gửi thông báo ngoài production trong Discord Hub.', 'laca');

        // 3b. Vô hiệu hóa cấu hình và cổng SePay trên bản local
        self::neutralizeSePay();
        $steps[] = __('Đã xoá secret SePay, dữ liệu thử nghiệm và tắt cổng thanh toán SePay.', 'laca');

        // 4. Kiểm tra và ngắt SMTP thật nếu cần
        self::neutralizeSmtp();
        $steps[] = __('Đã kiểm tra cấu hình gửi email (SMTP).', 'laca');

        // 4b. Tẩy khoá truy cập Cloudflare R2, tắt Media Offload và huỷ hàng đợi xoá trên R2
        if (self::neutralizeMediaOffload()) {
            $steps[] = __('Đã xoá khoá truy cập Cloudflare R2, tắt Media Offload và huỷ hàng đợi xoá tệp trên R2.', 'laca');
        } else {
            $errors[] = __('Không xoá được khoá truy cập Cloudflare R2 khỏi database local. Hãy xoá option laca_media_offload_secret_keys thủ công trước khi dùng site.', 'laca');
        }

        // 5. Tắt các plugin chỉ dành riêng cho production
        $deactivated = self::deactivateProductionPlugins();
        if (!empty($deactivated)) {
            $steps[] = sprintf(__('Đã tạm tắt các plugin production: %s', 'laca'), implode(', ', $deactivated));
        }

        // 6. Reset Cron, Transient, Rewrite và Cache
        self::resetRuntimeCaches();
        $steps[] = __('Đã xóa transient, flush rewrite rules và làm mới bộ đệm ThemeOptionsCache.', 'laca');

        // 7. Ghi nhận option laca_prod_url và laca_last_pull
        update_option('laca_prod_url', $prodUrl, false);

        // 8. Ẩn danh dữ liệu cá nhân nếu được yêu cầu
        if ($anonymize) {
            $anonResult = self::anonymizeData();
            $steps[] = sprintf(
                /* translators: 1: users count, 2: contacts count, 3: email logs count, 4: SePay transactions count */
                __('Đã ẩn danh dữ liệu: %1$d người dùng, %2$d đơn liên hệ, %3$d email log, %4$d giao dịch SePay.', 'laca'),
                $anonResult['users'],
                $anonResult['contacts'],
                $anonResult['emails'],
                $anonResult['sepay_tx']
            );
        }

        return [
            'success' => empty($errors),
            'steps'   => $steps,
            'errors'  => $errors,
        ];
    }

    /**
     * Xoá bộ đệm option runtime sau khi DB bị thay đổi bởi tiến trình con (import SQL, search-replace).
     *
     * WHY: DbPuller::importToLocal() và replaceUrls() chạy ở tiến trình con, nên cache runtime của
     * tiến trình PHP chính (alloptions, notoptions, option không autoload) vẫn giữ trạng thái DB local cũ;
     * nếu không xoá, các bước tẩy dùng get_option()/update_option() có thể đọc nhầm hoặc bỏ qua.
     */
    public static function flushOptionCaches(): void
    {
        wp_cache_flush();
        if (function_exists('wp_cache_flush_runtime')) {
            wp_cache_flush_runtime();
        }
    }

    /**
     * Chạy search-replace an toàn bằng WP-CLI nếu có, hoặc query trực tiếp
     */
    private static function replaceUrls(string $prodUrl, string $localUrl): array
    {
        // Các biến thể URL: http, https, escape JSON "\/"
        $variants = [
            [$prodUrl, $localUrl],
        ];

        // Biến thể http <-> https, có/không www, và dạng escape JSON "https:\/\/…" (dữ liệu block, JSON options)
        $hosts = [$prodUrl];
        $hosts[] = preg_match('~^https://~i', $prodUrl) ? preg_replace('~^https://~i', 'http://', $prodUrl) : preg_replace('~^http://~i', 'https://', $prodUrl);
        foreach ($hosts as $h) {
            $hosts[] = preg_match('~://www\.~i', $h) ? preg_replace('~://www\.~i', '://', $h) : preg_replace('~://~', '://www.', $h, 1);
        }
        foreach (array_unique($hosts) as $from) {
            if ($from !== $prodUrl) {
                $variants[] = [$from, $localUrl];
            }
        }
        foreach ($variants as [$from, $to]) {
            $variants[] = [str_replace('/', '\\/', $from), str_replace('/', '\\/', $to)];
        }

        $outputLog = [];

        foreach ($variants as [$from, $to]) {
            if (class_exists('\WP_CLI') && method_exists('\WP_CLI', 'runcommand')) {
                try {
                    $cmd = sprintf(
                        'search-replace %s %s --all-tables-with-prefix --precise --skip-columns=guid --quiet',
                        escapeshellarg($from),
                        escapeshellarg($to)
                    );
                    \WP_CLI::runcommand($cmd);
                } catch (\Throwable $e) {
                    $outputLog[] = $e->getMessage();
                }
            } else {
                // Fallback cập nhật home và siteurl
                update_option('home', $localUrl);
                update_option('siteurl', $localUrl);
            }
        }

        return ['output' => implode('; ', array_filter($outputLog))];
    }

    /**
     * Vô hiệu hóa toàn bộ key tracker, catalog, remote hub
     */
    public static function neutralizeHubAndTracker(): void
    {
        $optionsToDelete = [
            '_laca_project_id',
            '_laca_tracker_endpoint',
            '_laca_tracker_secret_key',
            '_laca_key_tracker',
            '_laca_key_catalog',
            '_laca_key_remote',
            'laca_project_id',
            'laca_tracker_endpoint',
            'laca_tracker_secret_key',
            'laca_key_tracker',
            'laca_key_catalog',
            'laca_key_remote',
            'laca_block_sync_key',
            'laca_block_sync_endpoint',
            'laca_theme_updater_url',
        ];

        foreach ($optionsToDelete as $opt) {
            delete_option($opt);
        }

        // Tẩy các options có tiền tố _laca_key_
        global $wpdb;
        $wpdb->query(
            "DELETE FROM {$wpdb->options} 
             WHERE option_name LIKE '\_laca\_key\_%' 
                OR option_name LIKE 'laca\_key\_%'"
        );
    }

    /**
     * Đặt allow_non_production = false trong laca_discord_hub
     */
    public static function neutralizeDiscordHub(): void
    {
        $hubSettings = get_option('laca_discord_hub', []);
        if (is_array($hubSettings)) {
            $hubSettings['allow_non_production'] = false;
            update_option('laca_discord_hub', $hubSettings);
        }
    }

    /**
     * Xoá secret/token SePay, dữ liệu kiểm thử/đối soát và tắt cổng thanh toán SePay trên local.
     */
    public static function neutralizeSePay(): void
    {
        $sepaySettings = get_option('laca_sepay_settings', []);
        if (is_array($sepaySettings) && $sepaySettings !== []) {
            $sepaySettings['webhook_secret_enc'] = '';
            $sepaySettings['api_token_enc'] = '';
            update_option('laca_sepay_settings', $sepaySettings, false);
        }

        delete_option('laca_sepay_last_test');
        delete_option('laca_sepay_last_reconcile');

        $gatewaySettings = get_option('woocommerce_laca_sepay_settings', []);
        if (is_array($gatewaySettings) && $gatewaySettings !== []) {
            $gatewaySettings['enabled'] = 'no';
            update_option('woocommerce_laca_sepay_settings', $gatewaySettings);
        }
    }

    /**
     * Ngắt kết nối SMTP nếu không phải local mailpit
     */
    public static function neutralizeSmtp(): void
    {
        // Option thật của theme là "_use_smtp" (ThemeSettings). DB production bật SMTP thật → mail từ local đi thẳng tới
        // mail server thật (không qua Mailpit) → khách thật nhận email. Luôn tắt sau khi kéo DB.
        if (get_option('_use_smtp') === 'yes') {
            update_option('_use_smtp', 'no');
        }
    }

    /**
     * Tẩy khoá truy cập Cloudflare R2, tắt Media Offload và huỷ hàng đợi xoá tệp trên R2.
     *
     * WHY: DB production kéo về local có thể chứa khoá R2 mã hoá; nếu local trùng salt / LACA_CRYPTO_KEY
     * thì site local sẽ đẩy/xoá tệp thật trên bucket production. Giữ lại account_id, bucket, public_url
     * (không bí mật) để ảnh đã offload vẫn hiển thị qua CDN mà không vỡ trên local.
     * Hằng số LACA_R2_* khai báo trong wp-config.php local không bị đụng — chủ site tự chịu trách nhiệm.
     */
    public static function neutralizeMediaOffload(): bool
    {
        // MediaOffload::CREDENTIALS_OPTION_KEY
        $creds = get_option('laca_media_offload_secret_keys', null);
        if (is_array($creds)) {
            unset($creds['access_key_id'], $creds['secret_access_key']);
            if ($creds === []) {
                delete_option('laca_media_offload_secret_keys');
            } else {
                update_option('laca_media_offload_secret_keys', $creds, false);
            }
        }

        // MediaOffload::OPTION_KEY
        $settings = get_option('laca_media_offload', null);
        if (is_array($settings)) {
            $settings['enabled'] = false;
            if (array_key_exists('delete_local', $settings)) {
                $settings['delete_local'] = false;
            }
            update_option('laca_media_offload', $settings);
        }

        // MediaOffload::ORPHAN_OPTION_KEY
        delete_option('laca_media_offload_orphans');

        // MediaOffload::ORPHAN_CRON_HOOK
        wp_clear_scheduled_hook('laca_media_offload_cleanup_orphans');

        return self::verifyMediaOffloadScrubbed();
    }

    /**
     * Xác minh trực tiếp từ DB rằng khoá bí mật R2 đã bị xoá và Media Offload đã tắt.
     * Nếu cache option bị cũ khiến bước get_option/update_option ở trên bỏ sót, thử tẩy trực tiếp qua $wpdb 1 lần.
     */
    public static function verifyMediaOffloadScrubbed(): bool
    {
        global $wpdb;

        $credsClean = true;
        $rawCreds = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
                'laca_media_offload_secret_keys'
            )
        );
        if ($rawCreds !== null) {
            $creds = maybe_unserialize($rawCreds);
            if (is_array($creds) && (!empty($creds['access_key_id']) || !empty($creds['secret_access_key']))) {
                unset($creds['access_key_id'], $creds['secret_access_key']);
                if ($creds === []) {
                    $wpdb->delete($wpdb->options, ['option_name' => 'laca_media_offload_secret_keys'], ['%s']);
                } else {
                    $wpdb->update(
                        $wpdb->options,
                        ['option_value' => maybe_serialize($creds)],
                        ['option_name' => 'laca_media_offload_secret_keys'],
                        ['%s'],
                        ['%s']
                    );
                }
                wp_cache_delete('laca_media_offload_secret_keys', 'options');
                wp_cache_delete('notoptions', 'options');

                $rawCredsRetry = $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
                        'laca_media_offload_secret_keys'
                    )
                );
                if ($rawCredsRetry !== null) {
                    $credsRetry = maybe_unserialize($rawCredsRetry);
                    if (is_array($credsRetry) && (!empty($credsRetry['access_key_id']) || !empty($credsRetry['secret_access_key']))) {
                        $credsClean = false;
                    }
                }
            }
        }

        $settingsClean = true;
        $rawSettings = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
                'laca_media_offload'
            )
        );
        if ($rawSettings !== null) {
            $settings = maybe_unserialize($rawSettings);
            if (is_array($settings) && (!empty($settings['enabled']) || !empty($settings['delete_local']))) {
                $settings['enabled'] = false;
                if (array_key_exists('delete_local', $settings)) {
                    $settings['delete_local'] = false;
                }
                $wpdb->update(
                    $wpdb->options,
                    ['option_value' => maybe_serialize($settings)],
                    ['option_name' => 'laca_media_offload'],
                    ['%s'],
                    ['%s']
                );
                wp_cache_delete('laca_media_offload', 'options');
                wp_cache_delete('alloptions', 'options');
                wp_cache_delete('notoptions', 'options');

                $rawSettingsRetry = $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
                        'laca_media_offload'
                    )
                );
                if ($rawSettingsRetry !== null) {
                    $settingsRetry = maybe_unserialize($rawSettingsRetry);
                    if (is_array($settingsRetry) && !empty($settingsRetry['enabled'])) {
                        $settingsClean = false;
                    }
                }
            }
        }

        return $credsClean && $settingsClean;
    }

    /**
     * Tắt các plugin chỉ dùng cho production
     */
    public static function deactivateProductionPlugins(): array
    {
        $cfg = SyncConfig::getLocal();
        $targetPlugins = $cfg['deactivate_plugins'] ?? [
            'litespeed-cache',
            'wp-rocket',
            'w3-total-cache',
            'wordfence',
            'updraftplus',
            'all-in-one-wp-migration',
        ];

        if (!function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $activePlugins = (array) get_option('active_plugins', []);
        $toDeactivate = [];

        foreach ($activePlugins as $pluginPath) {
            $slug = dirname($pluginPath);
            if ($slug === '.') {
                $slug = basename($pluginPath, '.php');
            }

            foreach ($targetPlugins as $target) {
                if ($slug === $target || str_contains($pluginPath, $target)) {
                    $toDeactivate[] = $pluginPath;
                    break;
                }
            }
        }

        if (!empty($toDeactivate) && function_exists('deactivate_plugins')) {
            deactivate_plugins($toDeactivate);
        }

        return $toDeactivate;
    }

    /**
     * Reset runtime caches, transient, rewrite rules
     */
    public static function resetRuntimeCaches(): void
    {
        global $wpdb;

        // Xóa transient
        $wpdb->query(
            "DELETE FROM {$wpdb->options} 
             WHERE option_name LIKE '\_transient\_%' 
                OR option_name LIKE '\_site\_transient\_%'"
        );

        // Hủy cron cũ
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name = 'cron'");

        // Flush rewrite
        flush_rewrite_rules(false);

        // Làm mới ThemeOptionsCache nếu class tồn tại
        if (class_exists('\App\Helpers\ThemeOptionsCache')) {
            \App\Helpers\ThemeOptionsCache::invalidate();
            \App\Helpers\ThemeOptionsCache::buildSnapshot();
        }

        // Xóa cache kiểm tra sức khỏe dung lượng và audit
        delete_option('laca_storage_health');
        delete_option('laca_security_audit_result');
    }

    /**
     * Ẩn danh dữ liệu người dùng và lịch sử/form
     */
    public static function anonymizeData(): array
    {
        global $wpdb;

        // 1. Ẩn danh user không phải admin
        $admins = get_users(['role' => 'administrator', 'fields' => 'ID']);
        $adminIds = array_map('intval', (array) $admins);

        $allUsers = $wpdb->get_col("SELECT ID FROM {$wpdb->users}");
        $anonCount = 0;

        foreach ($allUsers as $userId) {
            $uid = (int) $userId;
            if (in_array($uid, $adminIds, true)) {
                continue;
            }

            $fakeEmail = "user{$uid}@example.invalid";
            $wpdb->update(
                $wpdb->users,
                [
                    'user_email' => $fakeEmail,
                    'user_nicename' => "user{$uid}",
                    'display_name' => "User {$uid}",
                ],
                ['ID' => $uid]
            );

            // Xóa thông tin cá nhân trong usermeta (SĐT, địa chỉ, billing, shipping)
            $wpdb->query(
                $wpdb->prepare(
                    "DELETE FROM {$wpdb->usermeta} 
                     WHERE user_id = %d 
                       AND (meta_key LIKE 'billing\_%' 
                         OR meta_key LIKE 'shipping\_%' 
                         OR meta_key IN ('phone', 'phone_number', 'address', 'first_name', 'last_name'))",
                    $uid
                )
            );

            $anonCount++;
        }

        // 2. Ẩn danh các bản ghi liên hệ laca_contact_submissions
        $tableSubmissions = $wpdb->prefix . 'laca_contact_submissions';
        $contactCount = 0;
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $tableSubmissions)) === $tableSubmissions) {
            $contactCount = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$tableSubmissions}");
            if ($contactCount > 0) {
                $wpdb->query(
                    "UPDATE {$tableSubmissions} 
                     SET email = CONCAT('anonymous_', id, '@example.invalid'),
                         name = 'Anonymous User',
                         phone = '0000000000',
                         message = '[Đã ẩn danh dữ liệu cá nhân theo quy định bảo mật]' 
                     WHERE 1=1"
                );
            }
        }

        // 3. Ẩn danh email log laca_email_log
        $tableEmailLog = $wpdb->prefix . 'laca_email_log';
        $emailLogCount = 0;
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $tableEmailLog)) === $tableEmailLog) {
            $emailLogCount = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$tableEmailLog}");
            if ($emailLogCount > 0) {
                $wpdb->query(
                    "UPDATE {$tableEmailLog} 
                     SET recipient = CONCAT('anonymous_', id, '@example.invalid'),
                         subject = '[Ẩn danh]',
                         message = '[Nội dung email đã ẩn danh]' 
                     WHERE 1=1"
                );
            }
        }

        // 4. Ẩn danh bảng giao dịch SePay laca_sepay_tx (giữ amount, status, object_* để test giao diện)
        $tableSepay = $wpdb->prefix . 'laca_sepay_tx';
        $sepayTxCount = 0;
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $tableSepay)) === $tableSepay) {
            $sepayTxCount = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$tableSepay}");
            if ($sepayTxCount > 0) {
                $wpdb->query(
                    "UPDATE {$tableSepay}
                     SET raw = NULL,
                         content = CONCAT('anon-', id),
                         account_number = '',
                         reference_code = CONCAT('ref-', id)
                     WHERE 1=1"
                );
            }
        }

        return [
            'users'    => $anonCount,
            'contacts' => $contactCount,
            'emails'   => $emailLogCount,
            'sepay_tx' => $sepayTxCount,
        ];
    }
}

