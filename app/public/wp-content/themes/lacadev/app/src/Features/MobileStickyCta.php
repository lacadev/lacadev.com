<?php

namespace App\Features;

/**
 * MobileStickyCta
 *
 * Thanh CTA cố định ở bottom màn hình trên mobile.
 * Hiển thị 3 nút: Gọi ngay, Zalo, Nhận báo giá.
 *
 * Số điện thoại lấy từ Carbon Fields option: phone_number
 * Zalo lấy từ option: zalo
 * Nút "Báo giá" link đến Contact page hoặc custom URL.
 *
 * Ẩn khi user scroll lên (UX-friendly).
 * Chỉ hiển thị trên mobile (< 768px) qua CSS.
 */
class MobileStickyCta
{
    public function init(): void
    {
        add_action('wp_footer', [$this, 'render'], 20);
    }

    public function render(): void
    {
        if (is_admin()) {
            return;
        }

        // Tắt nếu admin đã chủ động bỏ chọn (mặc định bật)
        if (function_exists('carbon_get_theme_option')) {
            $enabled = carbon_get_theme_option('enable_mobile_sticky_cta');
            if ($enabled === false || $enabled === 'no' || $enabled === '0') {
                return;
            }
        }

        $phone   = $this->getOption('phone_number');
        $zalo    = $this->getOption('zalo');
        $contact = get_permalink(get_option('laca_cta_contact_page_id'));
        if (!$contact && function_exists('laca_ed_contact_url')) {
            $contact = laca_ed_contact_url();
        }
        if (!$contact) {
            $contact = home_url('/lien-he/');
        }

        // Nothing to show if no phone
        if (!$phone && !$zalo && !$contact) {
            return;
        }

        $phoneClean = preg_replace('/[^0-9+]/', '', $phone);
        ?>
        <div id="laca-sticky-cta" class="laca-sticky-cta" aria-label="<?php esc_attr_e('Liên hệ nhanh', 'laca'); ?>">
            <?php if ($phone): ?>
            <a href="tel:<?php echo esc_attr($phoneClean); ?>" class="laca-sticky-cta__btn laca-sticky-cta__btn--phone" aria-label="<?php esc_attr_e('Gọi ngay', 'laca'); ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.81 19.79 19.79 0 01.0 1.18 2 2 0 012 0h3a2 2 0 012 1.72 12.84 12.84 0 00.7 2.81 2 2 0 01-.45 2.11L6.09 7.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 14z"/>
                </svg>
                <span><?php esc_html_e('Gọi ngay', 'laca'); ?></span>
            </a>
            <?php endif; ?>

            <?php if ($zalo): ?>
            <a href="https://zalo.me/<?php echo esc_attr(preg_replace('/[^0-9]/', '', $zalo)); ?>" target="_blank" rel="noopener" class="laca-sticky-cta__btn laca-sticky-cta__btn--zalo" aria-label="<?php esc_attr_e('Chat Zalo', 'laca'); ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M12 2C6.477 2 2 6.477 2 12c0 2.19.71 4.22 1.92 5.88L2.5 21.5l3.74-1.38A9.97 9.97 0 0012 22c5.523 0 10-4.477 10-10S17.523 2 12 2zm-1.5 5h3v1.5h-3V7zm-2 3h7v1.5H9.75v3H8.5v-3H7V10zm5.25 4.5H9v-1.5h3.75v1.5z"/>
                </svg>
                <span><?php esc_html_e('Zalo', 'laca'); ?></span>
            </a>
            <?php endif; ?>

            <a href="<?php echo esc_url($contact); ?>" class="laca-sticky-cta__btn laca-sticky-cta__btn--quote">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
                </svg>
                <span><?php esc_html_e('Báo giá', 'laca'); ?></span>
            </a>
        </div>

        <style>
        .laca-sticky-cta {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 9990;
            background: var(--ed-paper, #FFFFFF);
            border-top: 1px solid var(--ed-line, #E9E9E9);
            padding: 8px 12px calc(8px + env(safe-area-inset-bottom, 0px));
            flex-direction: row;
            gap: 8px;
            transition: transform .2s ease;
        }
        @media (max-width: 768px) {
            .laca-sticky-cta { display: flex; }
            body { padding-bottom: 68px; }
        }
        .laca-sticky-cta.laca-sticky-cta--hidden { transform: translateY(100%); }
        .laca-sticky-cta__btn {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 44px;
            padding: 8px 10px;
            border-radius: 0;
            text-decoration: none;
            font-family: "Oswald", "Oswald Fallback", sans-serif;
            font-size: 13px;
            font-weight: 400;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            border: 1px solid var(--ed-ink, #121212);
            transition: background-color .15s ease, color .15s ease;
        }
        .laca-sticky-cta__btn:focus-visible {
            outline: 2px solid var(--ed-accent, #E8792B);
            outline-offset: 2px;
        }
        .laca-sticky-cta__btn--phone { background: var(--ed-ink, #121212); color: var(--ed-paper, #FFFFFF); }
        .laca-sticky-cta__btn--zalo  { background: var(--ed-paper, #FFFFFF); color: var(--ed-ink, #121212); }
        .laca-sticky-cta__btn--quote { background: var(--ed-paper, #FFFFFF); color: var(--ed-ink, #121212); }
        </style>

        <script>
        (function() {
            const bar = document.getElementById('laca-sticky-cta');
            if (!bar) return;
            let lastY = window.scrollY;
            window.addEventListener('scroll', function() {
                const y = window.scrollY;
                // Hide when scrolling up, show when scrolling down or at top
                if (y < lastY || y < 80) {
                    bar.classList.remove('laca-sticky-cta--hidden');
                } else {
                    bar.classList.add('laca-sticky-cta--hidden');
                }
                lastY = y;
            }, { passive: true });
        })();
        </script>
        <?php
    }

    private function getOption(string $key): string
    {
        if (function_exists('carbon_get_theme_option')) {
            return (string) carbon_get_theme_option($key);
        }
        return '';
    }
}
