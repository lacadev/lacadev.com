<?php

/**
 * Theme footer partial.
 *
 * Supports two Theme Options styles (`footer_style`: 'editorial' | 'classic'):
 * - 'editorial': dark ink band, 4 columns (Brand | Điểm dừng | Ping tôi | Gặp tôi tại).
 * - 'classic': light editorial paper surface, 3 columns (Ping tôi | Điểm dừng | Gặp tôi tại), no brand column.
 *
 * Empty columns are omitted automatically in both styles.
 *
 * @link    https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$raw_footer_style = function_exists('laca_theme_option')
    ? (string) laca_theme_option('footer_style', 'editorial')
    : 'editorial';
$footer_style = in_array($raw_footer_style, ['editorial', 'classic'], true)
    ? $raw_footer_style
    : 'editorial';

$contact_url = function_exists('laca_ed_contact_url') ? laca_ed_contact_url() : '';
$logo_data   = function_exists('laca_ed_logo_data') ? laca_ed_logo_data() : ['light_url' => '', 'dark_url' => '', 'width' => 130, 'height' => 44];
$site_name   = get_bloginfo('name');
$site_desc   = trim((string) get_bloginfo('description'));
if ($site_desc === '') {
    $site_desc = __('Thiết kế & lập trình WordPress tinh gọn, tối ưu SEO — cùng ghi chép nghề và nhật ký hành trình.', 'laca');
}

// Pre-compute column data so empty columns are omitted in both footer styles
$footer_menu_html = '';
if (has_nav_menu('footer-menu')) {
    $menu_markup = wp_nav_menu([
        'menu'           => 'footer-menu',
        'theme_location' => 'footer-menu',
        'container'      => false,
        'fallback_cb'    => false,
        'menu_class'     => 'footer-links',
        'echo'           => false,
    ]);
    $footer_menu_html = is_string($menu_markup) ? trim($menu_markup) : '';
}

$phone = trim((string) getOption('phone_number'));
$email = trim((string) getOption('email'));
$has_contact_col = ($phone !== '' || $email !== '' || $contact_url !== '');

$social_defs = [
    'facebook'  => 'Facebook',
    'linkedin'  => 'LinkedIn',
    'instagram' => 'Instagram',
    'tiktok'    => 'TikTok',
    'youtube'   => 'YouTube',
];
$active_socials = [];
foreach ($social_defs as $social_key => $social_label) {
    $social_url = trim((string) getOption($social_key));
    if ($social_url !== '') {
        $active_socials[] = [
            'url'   => $social_url,
            'label' => $social_label,
        ];
    }
}

$render_col = static function (string $key) use (
    $logo_data,
    $site_name,
    $site_desc,
    $footer_menu_html,
    $phone,
    $email,
    $contact_url,
    $has_contact_col,
    $active_socials
): string {
    if ($key === 'brand') {
        ob_start();
        ?>
        <div class="footer-col footer-col--brand">
            <a href="<?php echo esc_url(home_url('/')); ?>" class="footer-brand__link" aria-label="<?php echo esc_attr($site_name); ?>">
                <?php if (!empty($logo_data['dark_url'])) : ?>
                    <img
                        src="<?php echo esc_url($logo_data['dark_url']); ?>"
                        class="footer-brand__logo"
                        width="<?php echo esc_attr((string) $logo_data['width']); ?>"
                        height="<?php echo esc_attr((string) $logo_data['height']); ?>"
                        loading="lazy"
                        decoding="async"
                        alt="<?php echo esc_attr($site_name); ?>"
                    >
                <?php else : ?>
                    <span class="footer-brand__name"><?php echo esc_html($site_name); ?></span>
                <?php endif; ?>
            </a>
            <p class="footer-brand__desc"><?php echo esc_html($site_desc); ?></p>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    if ($key === 'nav') {
        if ($footer_menu_html === '') {
            return '';
        }
        ob_start();
        ?>
        <div class="footer-col footer-col--nav">
            <h2 class="footer-title"><?php esc_html_e('Điểm dừng', 'laca'); ?></h2>
            <nav class="footer-nav" aria-label="<?php esc_attr_e('Menu chân trang', 'laca'); ?>">
                <?php echo $footer_menu_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- output from wp_nav_menu ?>
            </nav>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    if ($key === 'contact') {
        if (!$has_contact_col) {
            return '';
        }
        ob_start();
        ?>
        <div class="footer-col footer-col--contact">
            <h2 class="footer-title"><?php esc_html_e('Ping tôi', 'laca'); ?></h2>
            <div class="footer-content">
                <?php if ($phone !== '') : ?>
                    <p><a href="tel:<?php echo esc_attr(str_replace(['.', ' '], '', $phone)); ?>"><?php echo esc_html($phone); ?></a></p>
                <?php endif; ?>
                <?php if ($email !== '') : ?>
                    <p><a href="mailto:<?php echo esc_attr($email); ?>"><?php echo esc_html($email); ?></a></p>
                <?php endif; ?>
                <?php if ($contact_url !== '') : ?>
                    <p><a href="<?php echo esc_url($contact_url); ?>"><?php esc_html_e('Gửi yêu cầu dự án', 'laca'); ?></a></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    if ($key === 'socials') {
        if (empty($active_socials)) {
            return '';
        }
        ob_start();
        ?>
        <div class="footer-col footer-col--socials">
            <h2 class="footer-title"><?php esc_html_e('Gặp tôi tại', 'laca'); ?></h2>
            <div class="footer-socials">
                <?php foreach ($active_socials as $social_item) : ?>
                    <a href="<?php echo esc_url($social_item['url']); ?>" target="_blank" rel="nofollow noopener" class="social-link"><?php echo esc_html($social_item['label']); ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    return '';
};

$column_order = $footer_style === 'classic'
    ? ['contact', 'nav', 'socials']
    : ['brand', 'nav', 'contact', 'socials'];

$rendered_cols = [];
foreach ($column_order as $col_key) {
    $col_html = trim($render_col($col_key));
    if ($col_html !== '') {
        $rendered_cols[] = $col_html;
    }
}

$privacy_policy_url = getOption('privacy_policy_url');
if (!$privacy_policy_url) {
    $privacy_policy_url = get_privacy_policy_url();
}

$terms_of_use_url = getOption('terms_of_use_url');
if (!$terms_of_use_url) {
    $terms_page = get_page_by_path('terms-of-use');
    if (!$terms_page) {
        $terms_page = get_page_by_path('dieu-khoan-su-dung');
    }
    if ($terms_page instanceof WP_Post) {
        $terms_of_use_url = get_permalink($terms_page->ID);
    }
}
?>

        </main>

<!-- footer -->
<footer class="site-footer site-footer--<?php echo esc_attr($footer_style); ?>">
    <div class="ed-wrap">
        <?php if ($contact_url !== '') : ?>
            <div class="footer-cta">
                <p class="cta-label"><?php esc_html_e('HÃY CÙNG NHAU LA CÀ VÀ', 'laca'); ?></p>
                <a href="<?php echo esc_url($contact_url); ?>" class="cta-main-link"><?php esc_html_e('viết nên hành trình mới', 'laca'); ?></a>
            </div>
        <?php endif; ?>

        <?php if (!empty($rendered_cols)) : ?>
            <div class="footer-grid">
                <?php
                foreach ($rendered_cols as $col_markup) {
                    echo $col_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside $render_col
                }
                ?>
            </div>
        <?php endif; ?>

        <div class="footer-bottom">
            <div class="footer-copyright">
                &copy; <?php echo esc_html(date_i18n('Y')); ?> <?php echo esc_html($site_name); ?>. <?php esc_html_e('Bảo lưu mọi quyền.', 'laca'); ?>
            </div>
            <?php if ($privacy_policy_url || $terms_of_use_url) : ?>
                <div class="footer-legal">
                    <?php if ($privacy_policy_url) : ?>
                        <a href="<?php echo esc_url($privacy_policy_url); ?>"><?php esc_html_e('Chính sách bảo mật', 'laca'); ?></a>
                    <?php endif; ?>
                    <?php if ($terms_of_use_url) : ?>
                        <a href="<?php echo esc_url($terms_of_use_url); ?>"><?php esc_html_e('Điều khoản sử dụng', 'laca'); ?></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</footer>
<!-- footer end -->

</div>
<!-- container-wrapper end -->

<?php wp_footer(); ?>
</body>

</html>
