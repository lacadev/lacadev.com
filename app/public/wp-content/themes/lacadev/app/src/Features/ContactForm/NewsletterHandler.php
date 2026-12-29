<?php

namespace App\Features\ContactForm;

use App\Databases\ContactFormTable;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * NewsletterHandler
 *
 * Shared AJAX handler for `theme/template-parts/newsletter-form.php`
 * (used by `shop-teaser-block` and `newsletter-block`).
 *
 * Saves leads into the existing `ContactFormTable` central lead store
 * with `source` (e.g. `newsletter`, `shop-teaser`) and fires `laca_contact_form_submitted`.
 */
class NewsletterHandler
{
    public const FORM_OPTION_KEY          = 'laca_newsletter_form_id';
    public const NONCE_ACTION             = 'laca_newsletter_subscribe';
    public const DEFERRED_SEND_HOOK       = 'laca_lead_magnet_deferred_send';
    private const FORM_NAME               = 'Newsletter';
    private const RATE_LIMIT_MAX          = 5;
    private const RATE_LIMIT_TTL          = HOUR_IN_SECONDS;
    private const LEAD_MAGNET_SENT_TTL    = DAY_IN_SECONDS;
    private const LEAD_MAGNET_CAP_MAX     = 3;
    private const LEAD_MAGNET_CAP_TTL     = DAY_IN_SECONDS;
    private const LEAD_MAGNET_GLOBAL_MAX  = 50;
    private const LEAD_MAGNET_GLOBAL_TTL  = HOUR_IN_SECONDS;
    private const QUEUE_COUNT_OPTION      = 'laca_lm_queue_count';
    private const QUEUE_MAX               = 200;
    private const QUEUE_TTL               = 2 * HOUR_IN_SECONDS;
    private const DEFERRED_MAX_ATTEMPTS   = 3;

    public function init(): void
    {
        add_action('wp_ajax_laca_newsletter_subscribe', [$this, 'handleSubscribe']);
        add_action('wp_ajax_nopriv_laca_newsletter_subscribe', [$this, 'handleSubscribe']);
        add_action(self::DEFERRED_SEND_HOOK, [$this, 'handleDeferredSend'], 10, 4);
    }

    public function handleSubscribe(): void
    {
        if (!check_ajax_referer(self::NONCE_ACTION, 'nonce', false)) {
            wp_send_json_error(
                __('Phiên làm việc đã hết hạn, vui lòng tải lại trang và thử lại.', 'laca'),
                403
            );
        }

        // Honeypot: bot fills hidden `website` input → pretend success without saving.
        $honeypot = isset($_POST['website']) && is_scalar($_POST['website'])
            ? trim((string) wp_unslash($_POST['website']))
            : '';
        if ($honeypot !== '') {
            wp_send_json_success(
                __('Đã ghi nhận email của bạn. Cảm ơn bạn đã quan tâm!', 'laca')
            );
        }

        // Rate limit by IP: max 5 requests / hour.
        $ip    = ContactFormAjaxHandler::getClientIp();
        $rlKey = 'laca_nl_rl_' . substr(hash('sha256', $ip !== '' ? $ip : 'unknown'), 0, 32);
        $now   = time();
        $state = get_transient($rlKey);

        if (!is_array($state) || empty($state['expires']) || (int) $state['expires'] <= $now) {
            $state = [
                'count'   => 0,
                'expires' => $now + self::RATE_LIMIT_TTL,
            ];
        }

        if ((int) $state['count'] >= self::RATE_LIMIT_MAX) {
            wp_send_json_error(
                __('Bạn đã gửi quá nhiều yêu cầu. Vui lòng thử lại sau ít phút.', 'laca'),
                429
            );
        }

        $state['count'] = (int) $state['count'] + 1;
        set_transient($rlKey, $state, max(1, (int) $state['expires'] - $now));

        $rawEmail = isset($_POST['email']) && is_scalar($_POST['email'])
            ? trim((string) wp_unslash($_POST['email']))
            : '';
        $email = strtolower(sanitize_email($rawEmail));

        if ($email === '' || !is_email($email)) {
            wp_send_json_error(
                __('Vui lòng nhập địa chỉ email hợp lệ.', 'laca'),
                422
            );
        }

        $source = isset($_POST['source']) && is_scalar($_POST['source'])
            ? sanitize_key((string) wp_unslash($_POST['source']))
            : 'newsletter';
        if ($source === '') {
            $source = 'newsletter';
        }

        $pageUrl = isset($_POST['page_url']) && is_scalar($_POST['page_url'])
            ? esc_url_raw((string) wp_unslash($_POST['page_url']))
            : '';

        // Strictly validate lead_magnet key against Theme Options (never accept URLs/IDs from client).
        $rawLeadMagnet = isset($_POST['lead_magnet']) && is_scalar($_POST['lead_magnet'])
            ? trim((string) wp_unslash($_POST['lead_magnet']))
            : '';
        $leadMagnet = ($rawLeadMagnet !== '' && function_exists('laca_find_lead_magnet'))
            ? laca_find_lead_magnet($rawLeadMagnet)
            : null;

        // Whitelist target locale for email & response copy.
        $rawLang = isset($_POST['lang']) && is_scalar($_POST['lang'])
            ? trim((string) wp_unslash($_POST['lang']))
            : '';
        $targetLocale = $this->resolveWhitelistedLocale($rawLang);

        $saveFailed = false;

        try {
            ContactFormTable::install();
            $form = $this->ensureNewsletterForm();
            if ($form === null || empty($form['id'])) {
                $saveFailed = true;
            } else {
                $formId = (int) $form['id'];

                if (!$this->emailAlreadyExists($formId, $email)) {
                    $userAgent = isset($_SERVER['HTTP_USER_AGENT']) && is_scalar($_SERVER['HTTP_USER_AGENT'])
                        ? sanitize_text_field(wp_unslash((string) $_SERVER['HTTP_USER_AGENT']))
                        : '';

                    $data = [
                        'email'    => $email,
                        'source'   => $source,
                        'page_url' => $pageUrl,
                    ];
                    if ($leadMagnet !== null) {
                        $data['lead_magnet'] = $leadMagnet['key'];
                    }

                    $submissionId = ContactFormTable::insertSubmission($formId, $data, $ip, $userAgent);
                    if ($submissionId <= 0) {
                        $saveFailed = true;
                    } else {
                        $fields = json_decode((string) ($form['fields'] ?? '[]'), true) ?: [];
                        do_action('laca_contact_form_submitted', $form, $fields, $data, $submissionId, false);
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log('[NewsletterHandler] ' . $e->getMessage());
            $saveFailed = true;
        }

        if ($saveFailed) {
            wp_send_json_error(
                __('Không thể lưu đăng ký lúc này. Vui lòng thử lại sau.', 'laca'),
                500
            );
        }

        if ($leadMagnet !== null) {
            $fileUrl = !empty($leadMagnet['file_id'])
                ? (string) wp_get_attachment_url((int) $leadMagnet['file_id'])
                : '';

            if ($fileUrl !== '') {
                $successMsg    = $this->getLocalizedLeadMagnetSuccessMessage($targetLocale);
                $recipientHash = substr(wp_hash($email), 0, 12);
                $emailNorm     = strtolower($email);
                $sentKey       = 'laca_lm_sent_' . md5($emailNorm . '|' . $leadMagnet['key']);
                $capKey        = 'laca_lm_cap_' . md5($emailNorm);
                $globalKey     = 'laca_lm_global';

                $alreadySent = (get_transient($sentKey) !== false);

                $capState = get_transient($capKey);
                if (!is_array($capState) || empty($capState['expires']) || (int) $capState['expires'] <= $now) {
                    $capState = [
                        'count'   => 0,
                        'expires' => $now + self::LEAD_MAGNET_CAP_TTL,
                    ];
                }
                $recipientCapped = ((int) $capState['count'] >= self::LEAD_MAGNET_CAP_MAX);

                $globalState = get_transient($globalKey);
                if (!is_array($globalState) || empty($globalState['expires']) || (int) $globalState['expires'] <= $now) {
                    $globalState = [
                        'count'   => 0,
                        'expires' => $now + self::LEAD_MAGNET_GLOBAL_TTL,
                    ];
                }
                $globalCapped = ((int) $globalState['count'] >= self::LEAD_MAGNET_GLOBAL_MAX);

                if (!$alreadySent && !$recipientCapped && !$globalCapped) {
                    $mail = $this->buildLeadMagnetMail($leadMagnet, $fileUrl, $targetLocale);
                    $sent = wp_mail($email, $mail['subject'], $mail['body']);
                    if ($sent) {
                        $this->markLeadMagnetSent($email, $leadMagnet['key']);
                    } else {
                        error_log(
                            sprintf(
                                '[NewsletterHandler] wp_mail failed for lead_magnet "%s" (recipient hash %s)',
                                $leadMagnet['key'],
                                $recipientHash
                            )
                        );
                    }
                } elseif ($globalCapped && !$alreadySent && !$recipientCapped) {
                    $this->enqueueDeferredSend(
                        $email,
                        $leadMagnet['key'],
                        $targetLocale,
                        1,
                        (int) $globalState['expires']
                    );
                }

                // Never include the file URL in the AJAX response; keep response identical when throttled/queued.
                wp_send_json_success($successMsg);
            }
        }

        // Same status and message for both new and already-subscribed emails (prevents email enumeration).
        wp_send_json_success(
            __('Đã ghi nhận email của bạn. Cảm ơn bạn đã đăng ký!', 'laca')
        );
    }

    /**
     * WP-Cron worker for deferred lead magnet delivery when the hourly global cap was reached.
     *
     * @param mixed $email   Recipient email address.
     * @param mixed $key     Lead magnet key.
     * @param mixed $locale  Whitelisted locale slug.
     * @param mixed $attempt Delivery attempt number (1..3).
     */
    public function handleDeferredSend($email, $key, $locale, $attempt): void
    {
        $queueCount = max(0, (int) get_option(self::QUEUE_COUNT_OPTION, 0));
        update_option(self::QUEUE_COUNT_OPTION, max(0, $queueCount - 1), false);

        $emailStr  = is_scalar($email) ? strtolower(sanitize_email(trim((string) $email))) : '';
        $keyStr    = is_scalar($key) ? trim((string) $key) : '';
        $localeStr = is_scalar($locale) ? trim((string) $locale) : '';
        $attemptNo = is_numeric($attempt) ? absint($attempt) : 0;

        $recipientHash = substr(wp_hash($emailStr !== '' ? $emailStr : 'invalid'), 0, 12);
        $queuedKey     = ($emailStr !== '' && $keyStr !== '')
            ? 'laca_lm_queued_' . md5($emailStr . '|' . $keyStr)
            : '';
        $requeued      = false;

        try {
            if (
                $emailStr === ''
                || !is_email($emailStr)
                || $keyStr === ''
                || !function_exists('laca_find_lead_magnet')
                || $localeStr === ''
                || !in_array($localeStr, $this->getAllowedLocales(), true)
                || $attemptNo < 1
                || $attemptNo > self::DEFERRED_MAX_ATTEMPTS
            ) {
                error_log(
                    sprintf(
                        '[NewsletterHandler] deferred send dropped: invalid args (recipient hash %s)',
                        $recipientHash
                    )
                );
                return;
            }

            $leadMagnet = laca_find_lead_magnet($keyStr);
            if ($leadMagnet === null) {
                error_log(
                    sprintf(
                        '[NewsletterHandler] deferred send dropped: unknown lead_magnet (recipient hash %s)',
                        $recipientHash
                    )
                );
                return;
            }

            $fileUrl = !empty($leadMagnet['file_id'])
                ? (string) wp_get_attachment_url((int) $leadMagnet['file_id'])
                : '';
            if ($fileUrl === '') {
                return;
            }

            $now     = time();
            $sentKey = 'laca_lm_sent_' . md5($emailStr . '|' . $leadMagnet['key']);
            if (get_transient($sentKey) !== false) {
                return;
            }

            $capKey   = 'laca_lm_cap_' . md5($emailStr);
            $capState = get_transient($capKey);
            if (
                is_array($capState)
                && !empty($capState['expires'])
                && (int) $capState['expires'] > $now
                && (int) ($capState['count'] ?? 0) >= self::LEAD_MAGNET_CAP_MAX
            ) {
                return;
            }

            $globalState = get_transient('laca_lm_global');
            if (!is_array($globalState) || empty($globalState['expires']) || (int) $globalState['expires'] <= $now) {
                $globalState = [
                    'count'   => 0,
                    'expires' => $now + self::LEAD_MAGNET_GLOBAL_TTL,
                ];
            }

            if ((int) $globalState['count'] >= self::LEAD_MAGNET_GLOBAL_MAX) {
                if ($attemptNo < self::DEFERRED_MAX_ATTEMPTS) {
                    if ($queuedKey !== '') {
                        delete_transient($queuedKey);
                    }
                    $requeued = $this->enqueueDeferredSend(
                        $emailStr,
                        $leadMagnet['key'],
                        $localeStr,
                        $attemptNo + 1,
                        (int) $globalState['expires']
                    );
                } else {
                    error_log(
                        sprintf(
                            '[NewsletterHandler] deferred send dropped after %d attempts: global cap still full for "%s" (recipient hash %s)',
                            $attemptNo,
                            $leadMagnet['key'],
                            $recipientHash
                        )
                    );
                }
                return;
            }

            $mail = $this->buildLeadMagnetMail($leadMagnet, $fileUrl, $localeStr);
            $sent = wp_mail($emailStr, $mail['subject'], $mail['body']);
            if ($sent) {
                $this->markLeadMagnetSent($emailStr, $leadMagnet['key']);
            } else {
                error_log(
                    sprintf(
                        '[NewsletterHandler] deferred wp_mail failed for lead_magnet "%s" (recipient hash %s)',
                        $leadMagnet['key'],
                        $recipientHash
                    )
                );
            }
        } finally {
            if (!$requeued && $queuedKey !== '') {
                delete_transient($queuedKey);
            }
        }
    }

    /**
     * Build localized subject and plain-text body for a lead magnet email.
     *
     * @param array{key: string, title: string, file_id: int} $leadMagnet Validated lead magnet.
     * @param string                                          $fileUrl    Attachment download URL.
     * @param string                                          $locale     Whitelisted locale slug.
     * @return array{subject: string, body: string}
     */
    private function buildLeadMagnetMail(array $leadMagnet, string $fileUrl, string $locale): array
    {
        $switched = false;
        if (
            $locale !== ''
            && $locale !== determine_locale()
            && function_exists('switch_to_locale')
        ) {
            $switched = (bool) switch_to_locale($locale);
        }

        $siteName = wp_specialchars_decode((string) get_bloginfo('name'), ENT_QUOTES);
        /* translators: 1: lead magnet title, 2: site name */
        $subject = sprintf(__('Quà tặng của bạn: %1$s — %2$s', 'laca'), $leadMagnet['title'], $siteName);
        $body    = implode("\n\n", [
            __('Chào bạn,', 'laca'),
            sprintf(
                /* translators: %s: lead magnet title */
                __('Cảm ơn bạn đã đăng ký nhận bài. Dưới đây là liên kết tải "%s":', 'laca'),
                $leadMagnet['title']
            ),
            esc_url_raw($fileUrl),
            sprintf(
                /* translators: %s: site name */
                __('Thân mến, %s', 'laca'),
                $siteName
            ),
        ]);

        if ($switched && function_exists('restore_previous_locale')) {
            restore_previous_locale();
        }

        return [
            'subject' => $subject,
            'body'    => $body,
        ];
    }

    /**
     * Return localized AJAX success copy for lead magnet delivery.
     */
    private function getLocalizedLeadMagnetSuccessMessage(string $locale): string
    {
        $switched = false;
        if (
            $locale !== ''
            && $locale !== determine_locale()
            && function_exists('switch_to_locale')
        ) {
            $switched = (bool) switch_to_locale($locale);
        }

        $msg = __('Đã gửi link tải về email của bạn.', 'laca');

        if ($switched && function_exists('restore_previous_locale')) {
            restore_previous_locale();
        }

        return $msg;
    }

    /**
     * Record successful lead magnet delivery across recipient cooldown, 24h cap, and hourly global cap.
     */
    private function markLeadMagnetSent(string $email, string $key): void
    {
        $now       = time();
        $emailNorm = strtolower($email);
        $sentKey   = 'laca_lm_sent_' . md5($emailNorm . '|' . $key);
        $capKey    = 'laca_lm_cap_' . md5($emailNorm);
        $globalKey = 'laca_lm_global';

        set_transient($sentKey, 1, self::LEAD_MAGNET_SENT_TTL);

        $capState = get_transient($capKey);
        if (!is_array($capState) || empty($capState['expires']) || (int) $capState['expires'] <= $now) {
            $capState = [
                'count'   => 0,
                'expires' => $now + self::LEAD_MAGNET_CAP_TTL,
            ];
        }
        $capState['count'] = (int) $capState['count'] + 1;
        set_transient($capKey, $capState, max(1, (int) $capState['expires'] - $now));

        $globalState = get_transient($globalKey);
        if (!is_array($globalState) || empty($globalState['expires']) || (int) $globalState['expires'] <= $now) {
            $globalState = [
                'count'   => 0,
                'expires' => $now + self::LEAD_MAGNET_GLOBAL_TTL,
            ];
        }
        $globalState['count'] = (int) $globalState['count'] + 1;
        set_transient($globalKey, $globalState, max(1, (int) $globalState['expires'] - $now));
    }

    /**
     * Schedule a single deferred delivery event when the global hourly cap is full.
     */
    private function enqueueDeferredSend(
        string $email,
        string $key,
        string $locale,
        int $attempt,
        int $globalExpires
    ): bool {
        $emailNorm     = strtolower($email);
        $recipientHash = substr(wp_hash($emailNorm), 0, 12);
        $queuedKey     = 'laca_lm_queued_' . md5($emailNorm . '|' . $key);

        if (get_transient($queuedKey) !== false) {
            return false;
        }

        $queueCount = max(0, (int) get_option(self::QUEUE_COUNT_OPTION, 0));
        if ($queueCount >= self::QUEUE_MAX) {
            error_log(
                sprintf(
                    '[NewsletterHandler] lead_magnet queue full (%d/%d) for "%s" (recipient hash %s)',
                    $queueCount,
                    self::QUEUE_MAX,
                    $key,
                    $recipientHash
                )
            );
            return false;
        }

        $scheduleAt = max(time(), $globalExpires) + wp_rand(30, 300);
        $scheduled  = wp_schedule_single_event(
            $scheduleAt,
            self::DEFERRED_SEND_HOOK,
            [$emailNorm, $key, $locale, $attempt]
        );

        if ($scheduled === false) {
            return false;
        }

        set_transient($queuedKey, 1, self::QUEUE_TTL);
        update_option(self::QUEUE_COUNT_OPTION, $queueCount + 1, false);
        return true;
    }

    /**
     * Return whitelisted locale strings supported by this site.
     *
     * @return string[]
     */
    private function getAllowedLocales(): array
    {
        $allowed = ['vi', 'vi_VN', 'en_US'];
        if (function_exists('pll_languages_list')) {
            $pllLocales = pll_languages_list(['fields' => 'locale']);
            if (is_array($pllLocales)) {
                foreach ($pllLocales as $loc) {
                    if (is_string($loc) && $loc !== '') {
                        $allowed[] = $loc;
                    }
                }
            }
        }
        return array_values(array_unique($allowed));
    }

    /**
     * Whitelist requested locale against active Polylang locales and core theme locales.
     */
    private function resolveWhitelistedLocale(string $rawLang): string
    {
        $allowed = $this->getAllowedLocales();
        if ($rawLang !== '' && in_array($rawLang, $allowed, true)) {
            return $rawLang;
        }

        return determine_locale();
    }

    /**
     * Check whether this email is already stored under the newsletter form.
     */
    private function emailAlreadyExists(int $formId, string $email): bool
    {
        global $wpdb;
        $table = ContactFormTable::getSubmissionsTable();
        $like  = '%' . $wpdb->esc_like($email) . '%';

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $rows = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT data FROM {$table} WHERE form_id = %d AND data LIKE %s LIMIT 20",
                $formId,
                $like
            )
        );

        foreach ((array) $rows as $json) {
            $decoded = json_decode((string) $json, true);
            if (is_array($decoded) && strtolower((string) ($decoded['email'] ?? '')) === $email) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ensure the dedicated "Newsletter" lead form exists in ContactFormTable (created once).
     */
    private function ensureNewsletterForm(): ?array
    {
        $savedId = (int) get_option(self::FORM_OPTION_KEY, 0);
        if ($savedId > 0) {
            $existing = ContactFormTable::getForm($savedId);
            if ($existing !== null) {
                return $existing;
            }
        }

        global $wpdb;
        $formsTable = ContactFormTable::getFormsTable();
        $formName   = self::FORM_NAME;
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $found = $wpdb->get_row(
            $wpdb->prepare("SELECT id FROM {$formsTable} WHERE name = %s ORDER BY id ASC LIMIT 1", $formName),
            ARRAY_A
        );
        if ($found && !empty($found['id'])) {
            $id = (int) $found['id'];
            update_option(self::FORM_OPTION_KEY, $id, false);
            return ContactFormTable::getForm($id);
        }

        $payload = [
            'name'                   => $formName,
            'fields'                 => [
                ['type' => 'email', 'name' => 'email',    'label' => __('Email', 'laca'),  'required' => true],
                ['type' => 'text',  'name' => 'source',   'label' => __('Nguồn', 'laca'),  'required' => false],
                ['type' => 'text',  'name' => 'page_url', 'label' => __('Trang', 'laca'),  'required' => false],
            ],
            'notify_email'           => '',
            'email_admin_subject'    => __('Đăng ký nhận tin mới [$email]', 'laca'),
            'email_admin_body'       => '$all_fields',
            'email_customer_subject' => '',
            'email_customer_body'    => '',
            'is_active'              => 1,
        ];

        $newId = ContactFormTable::insertForm($payload);
        if ($newId <= 0) {
            ContactFormTable::install(true);
            $newId = ContactFormTable::insertForm($payload);
        }

        if ($newId > 0) {
            update_option(self::FORM_OPTION_KEY, $newId, false);
            return ContactFormTable::getForm($newId);
        }

        return null;
    }
}
