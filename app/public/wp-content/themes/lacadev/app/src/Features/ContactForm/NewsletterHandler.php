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
    public const FORM_OPTION_KEY = 'laca_newsletter_form_id';
    public const NONCE_ACTION    = 'laca_newsletter_subscribe';
    private const FORM_NAME               = 'Newsletter';
    private const RATE_LIMIT_MAX          = 5;
    private const RATE_LIMIT_TTL          = HOUR_IN_SECONDS;
    private const LEAD_MAGNET_SENT_TTL    = DAY_IN_SECONDS;
    private const LEAD_MAGNET_CAP_MAX     = 3;
    private const LEAD_MAGNET_CAP_TTL     = DAY_IN_SECONDS;
    private const LEAD_MAGNET_GLOBAL_MAX  = 50;
    private const LEAD_MAGNET_GLOBAL_TTL  = HOUR_IN_SECONDS;

    public function init(): void
    {
        add_action('wp_ajax_laca_newsletter_subscribe', [$this, 'handleSubscribe']);
        add_action('wp_ajax_nopriv_laca_newsletter_subscribe', [$this, 'handleSubscribe']);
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
                $switched = false;
                if (
                    $targetLocale !== ''
                    && $targetLocale !== determine_locale()
                    && function_exists('switch_to_locale')
                ) {
                    $switched = (bool) switch_to_locale($targetLocale);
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
                $successMsg = __('Đã gửi link tải về email của bạn.', 'laca');

                if ($switched && function_exists('restore_previous_locale')) {
                    restore_previous_locale();
                }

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

                if ($globalCapped) {
                    error_log(
                        sprintf(
                            '[NewsletterHandler] global lead_magnet cap reached (%d/h) for "%s" (recipient hash %s)',
                            self::LEAD_MAGNET_GLOBAL_MAX,
                            $leadMagnet['key'],
                            $recipientHash
                        )
                    );
                }

                if (!$alreadySent && !$recipientCapped && !$globalCapped) {
                    $sent = wp_mail($email, $subject, $body);
                    if ($sent) {
                        set_transient($sentKey, 1, self::LEAD_MAGNET_SENT_TTL);
                        $capState['count'] = (int) $capState['count'] + 1;
                        set_transient($capKey, $capState, max(1, (int) $capState['expires'] - $now));
                        $globalState['count'] = (int) $globalState['count'] + 1;
                        set_transient($globalKey, $globalState, max(1, (int) $globalState['expires'] - $now));
                    } else {
                        error_log(
                            sprintf(
                                '[NewsletterHandler] wp_mail failed for lead_magnet "%s" (recipient hash %s)',
                                $leadMagnet['key'],
                                $recipientHash
                            )
                        );
                    }
                }

                // Never include the file URL in the AJAX response; keep response identical when throttled.
                wp_send_json_success($successMsg);
            }
        }

        // Same status and message for both new and already-subscribed emails (prevents email enumeration).
        wp_send_json_success(
            __('Đã ghi nhận email của bạn. Cảm ơn bạn đã đăng ký!', 'laca')
        );
    }

    /**
     * Whitelist requested locale against active Polylang locales and core theme locales.
     */
    private function resolveWhitelistedLocale(string $rawLang): string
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
        $allowed = array_values(array_unique($allowed));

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
