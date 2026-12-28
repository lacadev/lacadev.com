<?php

namespace App\Features\MediaOffload;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Laca Admin -> Media Offload settings page (`admin.php?page=laca-media-offload`).
 *
 * Only non-secret settings live in option `laca_media_offload`.
 * R2 credentials live exclusively in wp-config.php constants and are NEVER rendered or saved to DB.
 */
class OffloadSettingsPage
{
    public const PAGE_SLUG      = 'laca-media-offload';
    public const SETTINGS_GROUP = 'laca_media_offload_group';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'registerMenu'], 30);
        add_action('admin_init', [$this, 'registerSetting']);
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

        // Cannot enable without wp-config.php credentials
        if ($enabled && !MediaOffload::hasCredentials()) {
            $enabled = false;
            add_settings_error(
                MediaOffload::OPTION_KEY,
                'missing_credentials',
                __('Chưa thể bật Media Offload vì thiếu hằng số LACA_R2_* trong wp-config.php.', 'laca'),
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

    public function renderPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Bạn không có quyền truy cập trang này.', 'laca'));
        }

        $settings      = MediaOffload::getSettings();
        $hasCreds      = MediaOffload::hasCredentials();
        $missingConsts = MediaOffload::getMissingConstants();
        $usageBytes    = MediaOffload::getUsageBytes();
        $quotaBytes    = MediaOffload::getQuotaBytes();
        $counts        = MediaOffload::getAttachmentCounts();
        $usagePct      = $quotaBytes > 0 ? min(100, round(($usageBytes / $quotaBytes) * 100, 1)) : 0;
        $nonce         = wp_create_nonce(OffloadBatch::NONCE_ACTION);
        $guideRel      = 'doc/MEDIA-OFFLOAD-R2-GUIDE.md';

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

            <?php if (!$hasCreds) : ?>
                <div class="notice notice-warning inline">
                    <p>
                        <strong><?php esc_html_e('Chưa cấu hình:', 'laca'); ?></strong>
                        <?php esc_html_e('Thiếu hằng số kết nối R2 trong tệp wp-config.php. Khóa bí mật chỉ khai báo bằng hằng số PHP, không lưu trong cơ sở dữ liệu.', 'laca'); ?>
                    </p>
                    <p>
                        <?php esc_html_e('Các hằng số còn thiếu:', 'laca'); ?>
                        <code><?php echo esc_html(implode(', ', $missingConsts)); ?></code>
                    </p>
                    <p>
                        <?php
                        printf(
                            /* translators: %s: guide file path */
                            esc_html__('Xem hướng dẫn cài đặt từng bước tại tệp %s trong thư mục theme.', 'laca'),
                            '<code>' . esc_html($guideRel) . '</code>'
                        );
                        ?>
                    </p>
                </div>
            <?php else : ?>
                <div class="card laca-offload-card" style="max-width: 920px; margin-top: 16px;">
                    <h2><?php esc_html_e('Trạng thái kết nối & Dung lượng', 'laca'); ?></h2>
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
                    <p>
                        <button type="button" class="button button-secondary" id="laca-offload-test">
                            <?php esc_html_e('Kiểm tra kết nối', 'laca'); ?>
                        </button>
                        <span id="laca-offload-test-result" style="margin-left: 10px;"></span>
                    </p>
                </div>
            <?php endif; ?>

            <form method="post" action="options.php" style="max-width: 920px; margin-top: 20px;">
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

                <?php submit_button(__('Lưu cài đặt', 'laca')); ?>
            </form>

            <?php if ($hasCreds) : ?>
                <div class="card laca-offload-card" style="max-width: 920px; margin-top: 20px;">
                    <h2><?php esc_html_e('Đồng bộ theo lô (20 tệp / lượt)', 'laca'); ?></h2>
                    <p class="description">
                        <?php esc_html_e('Với thư viện lớn, nên dùng WP-CLI: wp laca-media status | push | pull | verify.', 'laca'); ?>
                    </p>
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
            <?php endif; ?>
        </div>

        <script>
        (function () {
            const cfg = <?php echo wp_json_encode($jsConfig); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
            if (!cfg || !cfg.ajaxUrl) return;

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
