<?php

namespace App\Features\QuoteCalculator;

use App\Databases\ContactFormTable;
use App\Features\ContactForm\ContactFormAjaxHandler;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * QuoteCalculatorHandler — Lưu yêu cầu báo giá nhanh vào Contact Form builder (HUB-IDEAS-38 A2).
 *
 * AJAX action: `laca_quote_calc_submit` (nonce: `laca_quote_calc_nonce`, rate-limit 5/h/IP).
 */
class QuoteCalculatorHandler
{
    public const FORM_OPTION_KEY = 'laca_quote_calc_form_id';
    public const NONCE_ACTION    = 'laca_quote_calc_nonce';
    private const FORM_NAME      = 'Yêu cầu báo giá';
    private const RATE_LIMIT_MAX = 5;
    private const RATE_LIMIT_TTL = HOUR_IN_SECONDS;

    public function init(): void
    {
        add_action('wp_ajax_laca_quote_calc_submit', [$this, 'handleSubmit']);
        add_action('wp_ajax_nopriv_laca_quote_calc_submit', [$this, 'handleSubmit']);
    }

    public function handleSubmit(): void
    {
        if (!check_ajax_referer(self::NONCE_ACTION, 'nonce', false)) {
            wp_send_json_error(
                __('Phiên làm việc đã hết hạn, vui lòng tải lại trang và thử lại.', 'laca'),
                403
            );
        }

        // Honeypot
        $hp = isset($_POST['website']) && is_scalar($_POST['website'])
            ? trim((string) wp_unslash($_POST['website']))
            : '';
        if ($hp !== '') {
            wp_send_json_success(['message' => __('Đã ghi nhận yêu cầu báo giá. Mình sẽ liên hệ lại sớm!', 'laca')]);
        }

        $ip    = ContactFormAjaxHandler::getClientIp();
        $rlKey = 'laca_qc_rl_' . substr(hash('sha256', $ip !== '' ? $ip : 'unknown'), 0, 24);
        $now   = time();
        $state = get_transient($rlKey);
        if (!is_array($state) || empty($state['expires']) || (int) $state['expires'] <= $now) {
            $state = ['count' => 0, 'expires' => $now + self::RATE_LIMIT_TTL];
        }
        if ((int) $state['count'] >= self::RATE_LIMIT_MAX) {
            wp_send_json_error(__('Bạn đã gửi quá nhiều yêu cầu trong giờ này. Vui lòng thử lại sau.', 'laca'), 429);
        }
        $state['count'] = (int) $state['count'] + 1;
        set_transient($rlKey, $state, max(1, (int) $state['expires'] - $now));

        $name     = sanitize_text_field((string) wp_unslash($_POST['name'] ?? ''));
        $contact  = sanitize_text_field((string) wp_unslash($_POST['contact'] ?? ''));
        $email    = sanitize_email((string) wp_unslash($_POST['email'] ?? ''));
        $project  = sanitize_text_field((string) wp_unslash($_POST['project_type'] ?? ''));
        $estimate = sanitize_text_field((string) wp_unslash($_POST['estimate'] ?? ''));
        $summary  = sanitize_textarea_field((string) wp_unslash($_POST['summary'] ?? ''));
        $pageUrl  = esc_url_raw((string) wp_unslash($_POST['page_url'] ?? ''));

        if ($name === '' || ($contact === '' && !is_email($email))) {
            wp_send_json_error(__('Vui lòng nhập tên cùng số điện thoại/Zalo hoặc email để mình liên hệ.', 'laca'), 422);
        }

        $result = $this->saveSubmission([
            'name'         => $name,
            'contact'      => $contact,
            'email'        => $email,
            'project_type' => $project,
            'estimate'     => $estimate,
            'summary'      => $summary,
            'page_url'     => $pageUrl,
        ]);

        if ($result <= 0) {
            wp_send_json_error(__('Không thể lưu yêu cầu lúc này. Vui lòng thử lại sau.', 'laca'), 500);
        }

        wp_send_json_success([
            'submission_id' => $result,
            'message'       => __('Đã nhận cấu hình dự án. Mình sẽ gửi báo giá chi tiết trong 24 giờ.', 'laca'),
        ]);
    }

    /**
     * Save quote request into the central ContactFormTable lead store.
     *
     * @param array<string, string> $data
     */
    public function saveSubmission(array $data): int
    {
        try {
            ContactFormTable::install();
            $form = $this->ensureQuoteForm();
            if ($form === null || empty($form['id'])) {
                return 0;
            }
            $formId    = (int) $form['id'];
            $ip        = ContactFormAjaxHandler::getClientIp();
            $userAgent = isset($_SERVER['HTTP_USER_AGENT']) && is_scalar($_SERVER['HTTP_USER_AGENT'])
                ? sanitize_text_field(wp_unslash((string) $_SERVER['HTTP_USER_AGENT']))
                : '';

            $submissionId = ContactFormTable::insertSubmission($formId, $data, $ip, $userAgent);
            if ($submissionId > 0) {
                $fields = json_decode((string) ($form['fields'] ?? '[]'), true) ?: [];
                do_action('laca_contact_form_submitted', $form, $fields, $data, $submissionId, false);
            }
            return $submissionId;
        } catch (\Throwable $e) {
            error_log('[QuoteCalculatorHandler] ' . $e->getMessage());
            return 0;
        }
    }

    public function ensureQuoteForm(): ?array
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
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $found = $wpdb->get_row(
            $wpdb->prepare("SELECT id FROM {$formsTable} WHERE name = %s ORDER BY id ASC LIMIT 1", self::FORM_NAME),
            ARRAY_A
        );
        if ($found && !empty($found['id'])) {
            $id = (int) $found['id'];
            update_option(self::FORM_OPTION_KEY, $id, false);
            return ContactFormTable::getForm($id);
        }

        $payload = [
            'name'                   => self::FORM_NAME,
            'fields'                 => [
                ['type' => 'text',     'name' => 'name',         'label' => __('Họ và tên', 'laca'),         'required' => true],
                ['type' => 'text',     'name' => 'contact',      'label' => __('SĐT / Zalo', 'laca'),        'required' => false],
                ['type' => 'email',    'name' => 'email',        'label' => __('Email', 'laca'),             'required' => false],
                ['type' => 'text',     'name' => 'project_type', 'label' => __('Loại dự án', 'laca'),        'required' => false],
                ['type' => 'text',     'name' => 'estimate',     'label' => __('Khoảng giá ước tính', 'laca'), 'required' => false],
                ['type' => 'textarea', 'name' => 'summary',      'label' => __('Chi tiết cấu hình', 'laca'), 'required' => false],
                ['type' => 'text',     'name' => 'page_url',     'label' => __('Trang nguồn', 'laca'),       'required' => false],
            ],
            'notify_email'           => '',
            'email_admin_subject'    => __('Yêu cầu báo giá mới [$name — $estimate]', 'laca'),
            'email_admin_body'       => '$all_fields',
            'email_customer_subject' => '',
            'email_customer_body'    => '',
            'is_active'              => 1,
        ];

        $newId = ContactFormTable::insertForm($payload);
        if ($newId > 0) {
            update_option(self::FORM_OPTION_KEY, $newId, false);
            return ContactFormTable::getForm($newId);
        }

        return null;
    }
}
