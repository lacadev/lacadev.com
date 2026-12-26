<?php
/**
 * Floating Contact + AI Chatbot Slot + Integrated Back-to-Top Stack
 *
 * Rendered once inside footer before `wp_footer()`.
 * Controlled by Theme Option `floating_contact_enabled` (default: enabled).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

// Default to enabled when option has never been saved yet.
$raw_enabled = function_exists('laca_theme_option')
    ? laca_theme_option('floating_contact_enabled', null)
    : (function_exists('carbon_get_theme_option') ? carbon_get_theme_option('floating_contact_enabled') : null);
$floating_enabled = $raw_enabled === null || $raw_enabled === '' ? true : !empty($raw_enabled);

$phone       = trim((string) getOption('phone_number'));
$phone_href  = $phone !== '' ? (string) preg_replace('/[^0-9+]/', '', $phone) : '';
$zalo        = trim((string) getOption('zalo'));
$zalo_url    = '';
if ($zalo !== '') {
    if (preg_match('#^https?://#i', $zalo)) {
        $zalo_url = $zalo;
    } else {
        $zalo_digits = (string) preg_replace('/\D/', '', $zalo);
        if ($zalo_digits !== '') {
            $zalo_url = 'https://zalo.me/' . $zalo_digits;
        }
    }
}
$messenger     = trim((string) getOption('messenger'));
$messenger_url = $messenger !== '' && preg_match('#^https?://#i', $messenger) ? $messenger : '';
$contact_url   = function_exists('laca_ed_contact_url') ? trim((string) laca_ed_contact_url()) : '';

$items = [];
if ($floating_enabled) {
    if ($phone_href !== '') {
        $items[] = [
            'key'      => 'phone',
            'label'    => __('Gọi điện', 'laca'),
            'href'     => 'tel:' . $phone_href,
            'external' => false,
        ];
    }
    if ($zalo_url !== '') {
        $items[] = [
            'key'      => 'zalo',
            'label'    => __('Nhắn Zalo', 'laca'),
            'href'     => $zalo_url,
            'external' => true,
        ];
    }
    if ($messenger_url !== '') {
        $items[] = [
            'key'      => 'messenger',
            'label'    => __('Nhắn Messenger', 'laca'),
            'href'     => $messenger_url,
            'external' => true,
        ];
    }
    if ($contact_url !== '') {
        $items[] = [
            'key'      => 'contact',
            'label'    => __('Gửi yêu cầu', 'laca'),
            'href'     => $contact_url,
            'external' => false,
        ];
    }
}
?>
<div class="laca-floating-stack" id="laca-floating-stack">
    <button
        type="button"
        id="laca-back-top"
        class="laca-float-btn laca-float-btn--top"
        aria-label="<?php esc_attr_e('Lên đầu trang', 'laca'); ?>"
        title="<?php esc_attr_e('Lên đầu trang', 'laca'); ?>"
    >
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
            <polyline points="18 15 12 9 6 15" />
        </svg>
    </button>

    <div class="laca-floating-stack__slot" id="laca-chatbot-slot"></div>

    <?php if (!empty($items)) : ?>
        <div class="laca-floating-contact" id="laca-floating-contact">
            <ul
                class="laca-floating-contact__list"
                id="laca-floating-contact-list"
                aria-label="<?php esc_attr_e('Kênh liên hệ nhanh', 'laca'); ?>"
                hidden
            >
                <?php foreach ($items as $item) : ?>
                    <li class="laca-floating-contact__item">
                        <a
                            href="<?php echo esc_url($item['href']); ?>"
                            class="laca-float-btn laca-floating-contact__link laca-floating-contact__link--<?php echo esc_attr($item['key']); ?>"
                            aria-label="<?php echo esc_attr($item['label']); ?>"
                            <?php if ($item['external']) : ?>
                                target="_blank" rel="noopener nofollow"
                            <?php endif; ?>
                        >
                            <span class="laca-floating-contact__tooltip" aria-hidden="true"><?php echo esc_html($item['label']); ?></span>
                            <?php if ($item['key'] === 'phone') : ?>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z" />
                                </svg>
                            <?php elseif ($item['key'] === 'zalo') : ?>
                                <span class="laca-floating-contact__badge" aria-hidden="true">Z</span>
                            <?php elseif ($item['key'] === 'messenger') : ?>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                    <path d="M12 2C6.48 2 2 6.03 2 11c0 2.87 1.49 5.42 3.82 7.08V22l3.48-1.91c.85.24 1.76.37 2.7.37 5.52 0 10-4.03 10-9S17.52 2 12 2z" />
                                    <polyline points="8 13 11 10 13 12 16 9" />
                                </svg>
                            <?php else : ?>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                    <rect x="2" y="4" width="20" height="16" rx="2" />
                                    <polyline points="22 6 12 13 2 6" />
                                </svg>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <button
                type="button"
                id="laca-floating-contact-toggle"
                class="laca-float-btn laca-floating-contact__toggle"
                aria-expanded="false"
                aria-controls="laca-floating-contact-list"
                aria-label="<?php esc_attr_e('Mở kênh liên hệ nhanh', 'laca'); ?>"
                data-label-open="<?php esc_attr_e('Mở kênh liên hệ nhanh', 'laca'); ?>"
                data-label-close="<?php esc_attr_e('Đóng kênh liên hệ nhanh', 'laca'); ?>"
            >
                <span class="laca-floating-contact__icon laca-floating-contact__icon--open" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                        <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" />
                    </svg>
                </span>
                <span class="laca-floating-contact__icon laca-floating-contact__icon--close" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                        <line x1="18" y1="6" x2="6" y2="18" />
                        <line x1="6" y1="6" x2="18" y2="18" />
                    </svg>
                </span>
            </button>
        </div>
    <?php endif; ?>
</div>
