<?php

namespace App\Features\SePay;

/**
 * Trang quản trị Laca Admin → SePay.
 *
 * Secret và API token được mã hoá qua SecretVault trước khi lưu và KHÔNG bao giờ in lại ra HTML.
 */
final class AdminPage
{
    public const MENU_SLUG = 'laca-sepay';
    private const PARENT_SLUG = 'laca-admin';
    private const CAP = 'manage_options';
    private const ACTION = 'laca_sepay_save';
    private const ACTION_RECONCILE = 'laca_sepay_reconcile_now';
    private const NOTICE_KEY = 'laca_sepay_notice_';

    private TransactionStore $store;
    private Reconciler $reconciler;

    public function __construct(TransactionStore $store, Reconciler $reconciler)
    {
        $this->store = $store;
        $this->reconciler = $reconciler;
    }

    public function register(): void
    {
        add_action('admin_menu', [$this, 'registerMenu'], 20);
        add_action('admin_post_' . self::ACTION, [$this, 'handleSave']);
        add_action('admin_post_' . self::ACTION_RECONCILE, [$this, 'handleReconcileNow']);
    }

    public function handleReconcileNow(): void
    {
        if (!current_user_can(self::CAP)) {
            wp_die(esc_html__('Bạn không có quyền thực hiện thao tác này.', 'laca'), '', ['response' => 403]);
        }

        check_admin_referer(self::ACTION_RECONCILE);

        $result = $this->reconciler->run();
        $noticeType = !empty($result['ok']) ? 'success' : 'error';

        set_transient(
            self::NOTICE_KEY . get_current_user_id(),
            [[$noticeType, (string) ($result['message'] ?? '')]],
            MINUTE_IN_SECONDS
        );
        wp_safe_redirect(add_query_arg('page', self::MENU_SLUG, admin_url('admin.php')));
        exit;
    }

    public function registerMenu(): void
    {
        if (!current_user_can(self::CAP)) {
            return;
        }

        add_submenu_page(
            self::PARENT_SLUG,
            __('SePay', 'laca'),
            __('SePay', 'laca'),
            self::CAP,
            self::MENU_SLUG,
            [$this, 'renderPage']
        );
    }

    public function handleSave(): void
    {
        if (!current_user_can(self::CAP)) {
            wp_die(esc_html__('Bạn không có quyền thực hiện thao tác này.', 'laca'), '', ['response' => 403]);
        }

        check_admin_referer(self::ACTION);

        $notices = [];
        $current = Settings::all();
        $banks = Settings::banks();

        $bank = sanitize_text_field(wp_unslash($_POST['bank'] ?? ''));
        if ($bank !== '' && !isset($banks[$bank])) {
            $notices[] = ['error', __('Ngân hàng được chọn không hợp lệ.', 'laca')];
        } else {
            $current['bank'] = $bank;
        }

        $current['account_number'] = Settings::sanitizeAccount(sanitize_text_field(wp_unslash($_POST['account_number'] ?? '')));
        $current['account_holder'] = Settings::sanitizeHolder(wp_unslash($_POST['account_holder'] ?? ''));
        $current['va_number'] = Settings::sanitizeAccount(sanitize_text_field(wp_unslash($_POST['va_number'] ?? '')));

        $authMode = sanitize_key(wp_unslash($_POST['auth_mode'] ?? Settings::AUTH_HMAC));
        $current['auth_mode'] = in_array($authMode, [Settings::AUTH_HMAC, Settings::AUTH_APIKEY], true)
            ? $authMode
            : Settings::AUTH_HMAC;

        $orderPrefixRaw = strtoupper(sanitize_text_field(wp_unslash($_POST['order_prefix'] ?? '')));
        $projectPrefixRaw = strtoupper(sanitize_text_field(wp_unslash($_POST['project_prefix'] ?? '')));

        if (!Settings::isValidPrefix($orderPrefixRaw)) {
            $notices[] = ['error', __('Tiền tố đơn hàng phải gồm 2–5 chữ cái in hoa không dấu (A–Z).', 'laca')];
        } else {
            $current['order_prefix'] = $orderPrefixRaw;
        }

        if (!Settings::isValidPrefix($projectPrefixRaw)) {
            $notices[] = ['error', __('Tiền tố dự án phải gồm 2–5 chữ cái in hoa không dấu (A–Z).', 'laca')];
        } elseif ($projectPrefixRaw === $current['order_prefix']) {
            $notices[] = ['error', __('Tiền tố dự án phải khác tiền tố đơn hàng.', 'laca')];
        } else {
            $current['project_prefix'] = $projectPrefixRaw;
        }

        $current['test_mode'] = !empty($_POST['test_mode']);

        // Webhook Secret: để trống = giữ nguyên; bắt buộc ≥ 32 ký tự không khoảng trắng; không lưu nếu SecretVault không khả dụng.
        if (!empty($_POST['remove_webhook_secret'])) {
            $current['webhook_secret_enc'] = '';
            $notices[] = ['warning', __('Đã xoá Webhook Secret.', 'laca')];
        } else {
            $newSecret = trim((string) wp_unslash($_POST['webhook_secret'] ?? ''));
            if ($newSecret !== '') {
                if (strlen($newSecret) < 32 || preg_match('/\s/', $newSecret)) {
                    $notices[] = ['error', __('Webhook Secret phải có tối thiểu 32 ký tự và không chứa khoảng trắng. Chưa lưu secret.', 'laca')];
                } elseif (!SecretVault::isAvailable()) {
                    $notices[] = ['error', __('Không thể mã hoá Webhook Secret vì thiếu AUTH_KEY/SECURE_AUTH_KEY hợp lệ hoặc thiếu OpenSSL. Chưa lưu secret.', 'laca')];
                } else {
                    $enc = SecretVault::encrypt($newSecret, Settings::CTX_WEBHOOK);
                    if ($enc !== null) {
                        $current['webhook_secret_enc'] = $enc;
                        $notices[] = ['success', __('Đã lưu (mã hoá) Webhook Secret mới.', 'laca')];
                    } else {
                        $notices[] = ['error', __('Mã hoá Webhook Secret thất bại.', 'laca')];
                    }
                }
            }
        }

        // API Token (chuẩn bị cho đối soát API v2 ở Đợt 2): để trống = giữ nguyên.
        if (!empty($_POST['remove_api_token'])) {
            $current['api_token_enc'] = '';
            $notices[] = ['warning', __('Đã xoá API Token.', 'laca')];
        } else {
            $newToken = trim((string) wp_unslash($_POST['api_token'] ?? ''));
            if ($newToken !== '') {
                if (!SecretVault::isAvailable()) {
                    $notices[] = ['error', __('Không thể mã hoá API Token vì thiếu AUTH_KEY/SECURE_AUTH_KEY hợp lệ hoặc thiếu OpenSSL. Chưa lưu token.', 'laca')];
                } else {
                    $enc = SecretVault::encrypt($newToken, Settings::CTX_API_TOKEN);
                    if ($enc !== null) {
                        $current['api_token_enc'] = $enc;
                        $notices[] = ['success', __('Đã lưu (mã hoá) API Token mới.', 'laca')];
                    } else {
                        $notices[] = ['error', __('Mã hoá API Token thất bại.', 'laca')];
                    }
                }
            }
        }

        Settings::save($current);

        if (Settings::getApiToken() !== null) {
            if (!wp_next_scheduled(SePay::CRON_RECONCILE)) {
                wp_schedule_event(time() + HOUR_IN_SECONDS, 'hourly', SePay::CRON_RECONCILE);
            }
        } else {
            wp_clear_scheduled_hook(SePay::CRON_RECONCILE);
        }

        if ($notices === []) {
            $notices[] = ['success', __('Đã lưu cài đặt SePay.', 'laca')];
        }

        set_transient(self::NOTICE_KEY . get_current_user_id(), $notices, MINUTE_IN_SECONDS);
        wp_safe_redirect(add_query_arg('page', self::MENU_SLUG, admin_url('admin.php')));
        exit;
    }

    public function renderPage(): void
    {
        if (!current_user_can(self::CAP)) {
            wp_die(esc_html__('Bạn không có quyền truy cập trang này.', 'laca'), '', ['response' => 403]);
        }

        $settings = Settings::all();
        $banks = Settings::banks();
        $vaultOk = SecretVault::isAvailable();
        $webhookSecretState = Settings::getWebhookSecretState();
        $apiTokenState = Settings::getApiTokenState();
        $webhookUrl = rest_url(WebhookController::NAMESPACE . WebhookController::ROUTE);
        $lastTest = $this->store->getLastTest();
        $lastReconcile = Reconciler::getLastResult();
        $hasApiToken = Settings::getApiToken() !== null;
        $transactions = $this->store->recent(30);

        $notices = get_transient(self::NOTICE_KEY . get_current_user_id()) ?: [];
        delete_transient(self::NOTICE_KEY . get_current_user_id());

        $statusLabels = [
            'received'       => __('Đã nhận', 'laca'),
            'matched'        => __('Đã khớp', 'laca'),
            'unmatched'      => __('Chưa khớp', 'laca'),
            'underpaid'      => __('Chuyển thiếu', 'laca'),
            'duplicate_paid' => __('Trùng (đã trả)', 'laca'),
            'duplicate_ref'  => __('Trùng mã tham chiếu', 'laca'),
            'needs_review'   => __('Cần kiểm tra', 'laca'),
            'retry'          => __('Chờ thử lại', 'laca'),
            'paid_cancelled' => __('Đơn đã huỷ', 'laca'),
            'other_account'  => __('Tài khoản khác', 'laca'),
            'ignored_out'    => __('Bỏ qua (tiền ra)', 'laca'),
            'test'           => __('Thử nghiệm', 'laca'),
            'error'          => __('Lỗi xử lý', 'laca'),
        ];
        ?>
        <div class="wrap laca-sepay-admin">
            <h1>
                <?php esc_html_e('SePay — Chuyển khoản VietQR & Webhook', 'laca'); ?>
                <?php if (Settings::isTestMode()) : ?>
                    <span class="laca-sepay-badge laca-sepay-badge--warn" style="display:inline-block;margin-left:8px;padding:2px 8px;font-size:12px;vertical-align:middle;background:#fdf1e7;border:1px solid #b85a16;color:#b85a16;">
                        <?php esc_html_e('Đang thử nghiệm', 'laca'); ?>
                    </span>
                <?php endif; ?>
            </h1>

            <p class="description">
                <?php esc_html_e('Cấu hình tài khoản nhận chuyển khoản VietQR và webhook xác nhận tự động từ SePay.', 'laca'); ?>
                <?php if (class_exists('WC_Payment_Gateway')) : ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=wc-settings&tab=checkout&section=' . Settings::GATEWAY_ID)); ?>">
                        <?php esc_html_e('Mở cài đặt cổng trong WooCommerce', 'laca'); ?>
                    </a>
                <?php endif; ?>
            </p>

            <?php foreach ((array) $notices as $notice) : ?>
                <div class="notice notice-<?php echo esc_attr($notice[0]); ?> is-dismissible">
                    <p><?php echo esc_html($notice[1]); ?></p>
                </div>
            <?php endforeach; ?>

            <?php if (!$vaultOk) : ?>
                <div class="notice notice-error">
                    <p><?php esc_html_e('Không thể mã hoá secret: wp-config.php thiếu AUTH_KEY/SECURE_AUTH_KEY hợp lệ hoặc PHP thiếu OpenSSL. Không thể lưu Webhook Secret và API Token cho tới khi khắc phục.', 'laca'); ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" autocomplete="off">
                <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION); ?>">
                <?php wp_nonce_field(self::ACTION); ?>

                <h2><?php esc_html_e('Tài khoản ngân hàng nhận tiền', 'laca'); ?></h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="laca-sepay-bank"><?php esc_html_e('Ngân hàng', 'laca'); ?></label></th>
                        <td>
                            <select id="laca-sepay-bank" name="bank" class="regular-text">
                                <option value=""><?php esc_html_e('— Chọn ngân hàng —', 'laca'); ?></option>
                                <?php foreach ($banks as $shortName => $label) : ?>
                                    <option value="<?php echo esc_attr($shortName); ?>" <?php selected((string) $settings['bank'], $shortName); ?>>
                                        <?php echo esc_html($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">
                                <?php esc_html_e('Lưu ý VietinBank cá nhân: nội dung chuyển khoản sẽ tự thêm tiền tố SEVQR theo yêu cầu SePay.', 'laca'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="laca-sepay-account"><?php esc_html_e('Số tài khoản', 'laca'); ?></label></th>
                        <td>
                            <input type="text" id="laca-sepay-account" name="account_number" class="regular-text code"
                                value="<?php echo esc_attr((string) $settings['account_number']); ?>"
                                pattern="[0-9A-Za-z]*" autocomplete="off">
                            <p class="description"><?php esc_html_e('Chỉ gồm chữ số hoặc chữ cái, không chứa dấu cách.', 'laca'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="laca-sepay-holder"><?php esc_html_e('Chủ tài khoản', 'laca'); ?></label></th>
                        <td>
                            <input type="text" id="laca-sepay-holder" name="account_holder" class="regular-text"
                                value="<?php echo esc_attr((string) $settings['account_holder']); ?>"
                                placeholder="<?php esc_attr_e('VD: NGUYEN VAN A', 'laca'); ?>">
                            <p class="description"><?php esc_html_e('Tự động chuyển sang chữ IN HOA không dấu khi lưu.', 'laca'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="laca-sepay-va"><?php esc_html_e('Số tài khoản ảo (VA)', 'laca'); ?></label></th>
                        <td>
                            <input type="text" id="laca-sepay-va" name="va_number" class="regular-text code"
                                value="<?php echo esc_attr((string) $settings['va_number']); ?>"
                                pattern="[0-9A-Za-z]*" autocomplete="off">
                            <p class="description">
                                <?php esc_html_e('Tuỳ chọn. Nếu điền, mã VietQR sẽ dùng số VA này làm tài khoản nhận. Bắt buộc với tài khoản cá nhân BIDV, OCB, MSB, KienLongBank.', 'laca'); ?>
                            </p>
                        </td>
                    </tr>
                </table>

                <h2><?php esc_html_e('Xác thực webhook & Tiền tố mã', 'laca'); ?></h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php esc_html_e('Kiểu xác thực webhook', 'laca'); ?></th>
                        <td>
                            <fieldset>
                                <legend class="screen-reader-text"><?php esc_html_e('Kiểu xác thực webhook', 'laca'); ?></legend>
                                <label style="display:block;margin-bottom:6px;">
                                    <input type="radio" name="auth_mode" value="<?php echo esc_attr(Settings::AUTH_HMAC); ?>" <?php checked(Settings::getAuthMode(), Settings::AUTH_HMAC); ?>>
                                    <strong><?php esc_html_e('HMAC-SHA256 (khuyến nghị)', 'laca'); ?></strong>
                                    — <?php esc_html_e('kiểm tra chữ ký X-SePay-Signature và timestamp ±5 phút.', 'laca'); ?>
                                </label>
                                <label style="display:block;">
                                    <input type="radio" name="auth_mode" value="<?php echo esc_attr(Settings::AUTH_APIKEY); ?>" <?php checked(Settings::getAuthMode(), Settings::AUTH_APIKEY); ?>>
                                    <strong><?php esc_html_e('API Key (dự phòng)', 'laca'); ?></strong>
                                    — <?php esc_html_e('kiểm tra header Authorization: Apikey <key>.', 'laca'); ?>
                                </label>
                            </fieldset>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="laca-sepay-secret"><?php esc_html_e('Webhook Secret / API Key', 'laca'); ?></label></th>
                        <td>
                            <?php echo $this->renderSecretStatus($webhookSecretState); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper ?>
                            <input type="password" id="laca-sepay-secret" name="webhook_secret" value=""
                                class="regular-text code" autocomplete="new-password" spellcheck="false"
                                data-1p-ignore data-lpignore="true"
                                <?php disabled(!$vaultOk); ?>
                                placeholder="<?php echo esc_attr($webhookSecretState['state'] === 'empty' ? __('Nhập secret từ my.sepay.vn…', 'laca') : __('Nhập để thay', 'laca')); ?>">
                            <?php if ($webhookSecretState['state'] !== 'empty') : ?>
                                <label style="display:block;margin-top:6px;">
                                    <input type="checkbox" name="remove_webhook_secret" value="1">
                                    <?php esc_html_e('Xoá secret đã lưu', 'laca'); ?>
                                </label>
                            <?php endif; ?>
                            <p class="description"><?php esc_html_e('Dán Secret Key do SePay tạo (tối thiểu 32 ký tự, không chứa khoảng trắng). Được mã hoá AES-256-GCM trước khi lưu và không bao giờ hiển thị lại. Để trống nếu giữ nguyên.', 'laca'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="laca-sepay-api-token"><?php esc_html_e('API Token (tuỳ chọn — đối soát)', 'laca'); ?></label></th>
                        <td>
                            <?php echo $this->renderSecretStatus($apiTokenState); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper ?>
                            <input type="password" id="laca-sepay-api-token" name="api_token" value=""
                                class="regular-text code" autocomplete="new-password" spellcheck="false"
                                data-1p-ignore data-lpignore="true"
                                <?php disabled(!$vaultOk); ?>
                                placeholder="<?php echo esc_attr($apiTokenState['state'] === 'empty' ? __('Dán Bearer token (dùng cho đối soát tự động)…', 'laca') : __('Nhập để thay', 'laca')); ?>">
                            <?php if ($apiTokenState['state'] !== 'empty') : ?>
                                <label style="display:block;margin-top:6px;">
                                    <input type="checkbox" name="remove_api_token" value="1">
                                    <?php esc_html_e('Xoá API Token đã lưu', 'laca'); ?>
                                </label>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="laca-sepay-order-prefix"><?php esc_html_e('Tiền tố đơn hàng', 'laca'); ?></label></th>
                        <td>
                            <input type="text" id="laca-sepay-order-prefix" name="order_prefix" class="small-text code"
                                value="<?php echo esc_attr((string) $settings['order_prefix']); ?>"
                                maxlength="5" pattern="[A-Za-z]{2,5}">
                            <p class="description"><?php esc_html_e('Mặc định DH (2–5 chữ cái A–Z). Ví dụ đơn 123 → DH123.', 'laca'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="laca-sepay-project-prefix"><?php esc_html_e('Tiền tố dự án', 'laca'); ?></label></th>
                        <td>
                            <input type="text" id="laca-sepay-project-prefix" name="project_prefix" class="small-text code"
                                value="<?php echo esc_attr((string) $settings['project_prefix']); ?>"
                                maxlength="5" pattern="[A-Za-z]{2,5}">
                            <p class="description"><?php esc_html_e('Mặc định DA (2–5 chữ cái A–Z, phải khác tiền tố đơn hàng).', 'laca'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Chế độ thử nghiệm', 'laca'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="test_mode" value="1" <?php checked((bool) $settings['test_mode']); ?>>
                                <?php esc_html_e('Đánh dấu đang thử nghiệm (hiển thị nhãn nhắc ở trang quản trị)', 'laca'); ?>
                            </label>
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Lưu cài đặt', 'laca')); ?>
            </form>

            <hr>

            <h2><?php esc_html_e('Cấu hình trên my.sepay.vn', 'laca'); ?></h2>
            <ol>
                <li>
                    <strong><?php esc_html_e('URL webhook:', 'laca'); ?></strong><br>
                    <input type="text" id="laca-sepay-webhook-url" class="large-text code" readonly
                        value="<?php echo esc_attr($webhookUrl); ?>"
                        aria-label="<?php esc_attr_e('URL webhook SePay', 'laca'); ?>"
                        style="max-width:560px;margin-top:4px;">
                    <button type="button" class="button" id="laca-sepay-copy-url"
                        data-copy-target="laca-sepay-webhook-url"
                        data-copied-text="<?php esc_attr_e('Đã chép', 'laca'); ?>"
                        data-default-text="<?php esc_attr_e('Sao chép', 'laca'); ?>"
                        style="margin-top:4px;">
                        <?php esc_html_e('Sao chép', 'laca'); ?>
                    </button>
                </li>
                <li><?php esc_html_e('Chọn kiểu xác thực HMAC-SHA256 và dán Secret Key vào ô "Webhook Secret / API Key" ở trên.', 'laca'); ?></li>
                <li><?php esc_html_e('Bật tuỳ chọn "Tự động gửi lại khi server trả lỗi".', 'laca'); ?></li>
                <li>
                    <?php
                    echo esc_html(
                        sprintf(
                            /* translators: 1: order prefix, 2: project prefix */
                            __('Cấu trúc mã thanh toán: thêm tiền tố %1$s (và %2$s) để trường code được SePay tách tự động.', 'laca'),
                            Settings::getOrderPrefix(),
                            Settings::getProjectPrefix()
                        )
                    );
                    ?>
                </li>
            </ol>

            <h3><?php esc_html_e('Lần gửi thử gần nhất', 'laca'); ?></h3>
            <?php if ($lastTest !== null) : ?>
                <p>
                    <?php
                    echo esc_html(
                        sprintf(
                            /* translators: 1: datetime, 2: gateway name, 3: formatted amount, 4: content */
                            __('Nhận lúc %1$s — Ngân hàng: %2$s — Số tiền: %3$sđ — Nội dung: %4$s', 'laca'),
                            (string) ($lastTest['time'] ?? ''),
                            (string) ($lastTest['gateway'] ?? '—'),
                            number_format_i18n((int) ($lastTest['amount'] ?? 0)),
                            (string) ($lastTest['content'] ?? '—')
                        )
                    );
                    ?>
                </p>
            <?php else : ?>
                <p class="description"><?php esc_html_e('Chưa ghi nhận lần bấm "Gửi thử" (id = 0) nào từ SePay.', 'laca'); ?></p>
            <?php endif; ?>

            <hr>

            <h2><?php esc_html_e('Đối soát giao dịch (API v2)', 'laca'); ?></h2>
            <p class="description">
                <?php esc_html_e('Khi có API Token, hệ thống tự đối soát 48 giờ gần nhất mỗi giờ một lần để bù các giao dịch bị sót webhook.', 'laca'); ?>
            </p>
            <?php if ($lastReconcile !== null) : ?>
                <p>
                    <strong>
                        <?php echo !empty($lastReconcile['ok']) ? esc_html__('Thành công', 'laca') : esc_html__('Thất bại', 'laca'); ?>
                    </strong>
                    — <?php echo esc_html((string) ($lastReconcile['time'] ?? '')); ?>:
                    <?php echo esc_html((string) ($lastReconcile['message'] ?? '')); ?>
                </p>
            <?php else : ?>
                <p class="description"><?php esc_html_e('Chưa chạy đối soát lần nào.', 'laca'); ?></p>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top:8px;">
                <input type="hidden" name="action" value="<?php echo esc_attr(self::ACTION_RECONCILE); ?>">
                <?php wp_nonce_field(self::ACTION_RECONCILE); ?>
                <button type="submit" class="button" <?php disabled(!$hasApiToken); ?>>
                    <?php esc_html_e('Đối soát ngay', 'laca'); ?>
                </button>
                <?php if (!$hasApiToken) : ?>
                    <span class="description" style="margin-left:8px;"><?php esc_html_e('Nhập và lưu API Token ở trên để bật đối soát.', 'laca'); ?></span>
                <?php endif; ?>
            </form>

            <hr>

            <h2><?php esc_html_e('Giao dịch gần đây', 'laca'); ?></h2>
            <?php if ($transactions === []) : ?>
                <p class="description"><?php esc_html_e('Chưa có giao dịch nào được ghi nhận.', 'laca'); ?></p>
            <?php else : ?>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th scope="col"><?php esc_html_e('Thời gian', 'laca'); ?></th>
                            <th scope="col"><?php esc_html_e('Số tiền', 'laca'); ?></th>
                            <th scope="col"><?php esc_html_e('Nội dung', 'laca'); ?></th>
                            <th scope="col"><?php esc_html_e('Mã', 'laca'); ?></th>
                            <th scope="col"><?php esc_html_e('Trạng thái', 'laca'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $row) :
                            $txTime = (string) ($row['transaction_date'] ?: ($row['created_at'] ?? ''));
                            $txAmount = (int) ($row['amount'] ?? 0);
                            $txContent = (string) ($row['content'] ?? '');
                            $txCode = (string) ($row['code'] ?? '');
                            $txStatus = (string) ($row['status'] ?? 'received');
                            $txStatusText = $statusLabels[$txStatus] ?? $txStatus;
                            $objectType = (string) ($row['object_type'] ?? '');
                            $objectId = (int) ($row['object_id'] ?? 0);
                            $objectLink = $this->resolveObjectLink($objectType, $objectId);
                            ?>
                            <tr>
                                <td><?php echo esc_html($txTime); ?></td>
                                <td>
                                    <?php
                                    /* translators: %s: formatted VND amount */
                                    echo esc_html(sprintf(__('%sđ', 'laca'), number_format_i18n($txAmount)));
                                    ?>
                                </td>
                                <td><?php echo esc_html($txContent !== '' ? $txContent : '—'); ?></td>
                                <td><code><?php echo esc_html($txCode !== '' ? $txCode : '—'); ?></code></td>
                                <td>
                                    <span><?php echo esc_html($txStatusText); ?></span>
                                    <?php if ($objectLink !== null) : ?>
                                        — <a href="<?php echo esc_url($objectLink['url']); ?>"><?php echo esc_html($objectLink['label']); ?></a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <script>
        (function () {
            var btn = document.getElementById('laca-sepay-copy-url');
            if (!btn) { return; }
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.getAttribute('data-copy-target'));
                if (!input) { return; }
                var val = input.value;
                var done = function () {
                    var copied = btn.getAttribute('data-copied-text') || '';
                    var def = btn.getAttribute('data-default-text') || '';
                    btn.textContent = copied;
                    setTimeout(function () { btn.textContent = def; }, 1800);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(val).then(done).catch(function () {
                        input.select();
                        document.execCommand('copy');
                        done();
                    });
                } else {
                    input.select();
                    document.execCommand('copy');
                    done();
                }
            });
        })();
        </script>
        <?php
    }

    /**
     * @param array{state:string,last4:string} $state
     */
    private function renderSecretStatus(array $state): string
    {
        if ($state['state'] === 'ok') {
            $text = $state['last4'] !== ''
                /* translators: %s: last 4 characters of stored secret */
                ? sprintf(__('Đã lưu (••••%s)', 'laca'), $state['last4'])
                : __('Đã lưu', 'laca');

            return '<p style="margin:0 0 6px;"><strong>' . esc_html($text) . '</strong></p>';
        }

        if ($state['state'] === 'broken') {
            return '<p style="margin:0 0 6px;color:#b32d2e;"><strong>'
                . esc_html__('Không giải mã được (salt trong wp-config đã đổi?) — hãy nhập lại.', 'laca')
                . '</strong></p>';
        }

        return '<p style="margin:0 0 6px;color:#767676;">' . esc_html__('Chưa cấu hình', 'laca') . '</p>';
    }

    /**
     * @return array{url:string,label:string}|null
     */
    private function resolveObjectLink(string $objectType, int $objectId): ?array
    {
        if ($objectId <= 0) {
            return null;
        }

        if ($objectType === 'order' && function_exists('wc_get_order')) {
            $order = wc_get_order($objectId);
            if ($order instanceof \WC_Order) {
                return [
                    'url'   => (string) $order->get_edit_order_url(),
                    /* translators: %d: WooCommerce order ID */
                    'label' => sprintf(__('Đơn #%d', 'laca'), $objectId),
                ];
            }
        }

        if ($objectType === 'project') {
            $editUrl = get_edit_post_link($objectId, 'raw');
            if (is_string($editUrl) && $editUrl !== '') {
                return [
                    'url'   => $editUrl,
                    /* translators: %d: project post ID */
                    'label' => sprintf(__('Dự án #%d', 'laca'), $objectId),
                ];
            }
        }

        return null;
    }
}
