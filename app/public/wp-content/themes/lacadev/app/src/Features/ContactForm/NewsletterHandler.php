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
    private const FORM_NAME      = 'Newsletter';
    private const RATE_LIMIT_MAX = 5;
    private const RATE_LIMIT_TTL = HOUR_IN_SECONDS;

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

        try {
            ContactFormTable::install();
            $form = $this->ensureNewsletterForm();
            if ($form === null || empty($form['id'])) {
                wp_send_json_error(
                    __('Không thể lưu đăng ký lúc này. Vui lòng thử lại sau.', 'laca'),
                    500
                );
            }

            $formId = (int) $form['id'];

            if ($this->emailAlreadyExists($formId, $email)) {
                wp_send_json_success(
                    __('Email này đã được đăng ký trước đó. Cảm ơn bạn!', 'laca')
                );
            }

            $userAgent = isset($_SERVER['HTTP_USER_AGENT']) && is_scalar($_SERVER['HTTP_USER_AGENT'])
                ? sanitize_text_field(wp_unslash((string) $_SERVER['HTTP_USER_AGENT']))
                : '';

            $data = [
                'email'    => $email,
                'source'   => $source,
                'page_url' => $pageUrl,
            ];

            $submissionId = ContactFormTable::insertSubmission($formId, $data, $ip, $userAgent);
            if ($submissionId <= 0) {
                wp_send_json_error(
                    __('Không thể lưu đăng ký lúc này. Vui lòng thử lại sau.', 'laca'),
                    500
                );
            }

            $fields = json_decode((string) ($form['fields'] ?? '[]'), true) ?: [];
            do_action('laca_contact_form_submitted', $form, $fields, $data, $submissionId, false);
        } catch (\Throwable $e) {
            error_log('[NewsletterHandler] ' . $e->getMessage());
            wp_send_json_error(
                __('Không thể lưu đăng ký lúc này. Vui lòng thử lại sau.', 'laca'),
                500
            );
        }

        wp_send_json_success(
            __('Đã ghi nhận email của bạn. Cảm ơn bạn đã đăng ký!', 'laca')
        );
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
