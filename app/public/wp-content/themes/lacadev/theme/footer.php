<?php

/**
 * Theme footer partial.
 *
 * Supports two Theme Options styles (`footer_style`: 'editorial' | 'classic'):
 * - 'editorial' (default): `--ed-paper` surface, 2px `--ed-rule` top border, optional CTA band,
 *   compact single-row brand (logo + slogan) and contact (inline contact links + social icons).
 * - 'classic' (NMH style): centered single row of `footer-menu` links + socials + copyright on `--ed-paper`,
 *   1px `--ed-line` top border.
 *
 * CTA invite is hidden automatically when the page already renders `lacadev/cta-band-block`.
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
$raw_footer_style = (string) apply_filters('laca_footer_style', $raw_footer_style);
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

$footer_menu_html = '';
if ($footer_style === 'classic') {
    $menu_locations = get_nav_menu_locations();
    if (!empty($menu_locations['footer-menu'])) {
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
}

$phone = trim((string) getOption('phone_number'));
$email = trim((string) getOption('email'));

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
            'key'   => $social_key,
            'url'   => $social_url,
            'label' => $social_label,
        ];
    }
}

$laca_footer_util_lang  = function_exists('pll_current_language') ? (string) pll_current_language() : 'vi';
$laca_resolve_published = static function (string $vi_slug, string $en_slug) use ($laca_footer_util_lang): string {
    $base = get_page_by_path($vi_slug);
    if ($base instanceof \WP_Post && function_exists('pll_get_post')) {
        $tr_id = (int) pll_get_post((int) $base->ID, $laca_footer_util_lang);
        if ($tr_id > 0) {
            $tr_post = get_post($tr_id);
            if ($tr_post instanceof \WP_Post && $tr_post->post_status === 'publish') {
                return (string) get_permalink($tr_id);
            }
            return '';
        }
    }
    $p = get_page_by_path($laca_footer_util_lang === 'en' ? $en_slug : $vi_slug);
    if (!$p instanceof \WP_Post) {
        $p = $base;
    }
    return ($p instanceof \WP_Post && $p->post_status === 'publish')
        ? (string) get_permalink((int) $p->ID)
        : '';
};

$privacy_policy_url = trim((string) getOption('privacy_policy_url'));
if ($privacy_policy_url === '') {
    $privacy_policy_url = $laca_resolve_published('chinh-sach-bao-mat', 'privacy-policy');
    if ($privacy_policy_url === '') {
        $wp_privacy_id = (int) get_option('wp_page_for_privacy_policy');
        if ($wp_privacy_id > 0) {
            if (function_exists('pll_get_post')) {
                $wp_privacy_id = (int) pll_get_post($wp_privacy_id, $laca_footer_util_lang);
            }
            $wp_privacy_post = $wp_privacy_id > 0 ? get_post($wp_privacy_id) : null;
            if ($wp_privacy_post instanceof \WP_Post && $wp_privacy_post->post_status === 'publish') {
                $privacy_policy_url = (string) get_permalink($wp_privacy_id);
            }
        }
    }
}

$terms_of_use_url = trim((string) getOption('terms_of_use_url'));
if ($terms_of_use_url === '') {
    $terms_of_use_url = $laca_resolve_published('dieu-khoan-su-dung', 'terms-of-use');
}

$hide_footer_cta        = is_post_type_archive('service')
    || is_page_template('page_templates/template-contact.php')
    || (is_singular() && has_block('lacadev/cta-band-block', (int) get_queried_object_id()));
$hide_footer_newsletter = is_singular() && has_block('lacadev/newsletter-block', (int) get_queried_object_id());
?>

        </main>

<!-- footer -->
<footer class="site-footer site-footer--<?php echo esc_attr($footer_style); ?>">
    <div class="ed-wrap">
        <?php if ($footer_style === 'editorial') : ?>
            <?php if ($contact_url !== '' && !$hide_footer_cta) : ?>
                <div class="footer-cta">
                    <p class="cta-label"><?php esc_html_e('Có dự án cần làm?', 'laca'); ?></p>
                    <a href="<?php echo esc_url($contact_url); ?>" class="cta-main-link"><?php esc_html_e('Cùng nhau viết nên hành trình mới', 'laca'); ?></a>
                </div>
            <?php endif; ?>

            <?php if (!$hide_footer_newsletter) : ?>
                <div class="footer-newsletter">
                    <div class="footer-newsletter__copy">
                        <p class="footer-newsletter__title"><?php esc_html_e('Nhận bài viết mới qua email', 'laca'); ?></p>
                        <p class="footer-newsletter__caption"><?php esc_html_e('Mỗi tháng 1–2 bài, huỷ bất cứ lúc nào.', 'laca'); ?></p>
                    </div>
                    <div class="footer-newsletter__form">
                        <?php
                        get_template_part('template-parts/newsletter-form', null, [
                            'source' => 'footer',
                        ]);
                        ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="footer-main">
                <div class="footer-brand">
                    <a href="<?php echo esc_url(home_url('/')); ?>" class="footer-brand__link" aria-label="<?php echo esc_attr($site_name); ?>">
                        <?php if (!empty($logo_data['light_url'])) : ?>
                            <img
                                src="<?php echo esc_url($logo_data['light_url']); ?>"
                                class="footer-brand__logo footer-brand__logo--light"
                                width="<?php echo esc_attr((string) $logo_data['width']); ?>"
                                height="<?php echo esc_attr((string) $logo_data['height']); ?>"
                                loading="lazy"
                                decoding="async"
                                alt="<?php echo esc_attr($site_name); ?>"
                            >
                        <?php endif; ?>
                        <?php if (!empty($logo_data['dark_url'])) : ?>
                            <img
                                src="<?php echo esc_url($logo_data['dark_url']); ?>"
                                class="footer-brand__logo footer-brand__logo--dark"
                                width="<?php echo esc_attr((string) $logo_data['width']); ?>"
                                height="<?php echo esc_attr((string) $logo_data['height']); ?>"
                                loading="lazy"
                                decoding="async"
                                alt="<?php echo esc_attr($site_name); ?>"
                            >
                        <?php endif; ?>
                        <?php if (empty($logo_data['light_url']) && empty($logo_data['dark_url'])) : ?>
                            <span class="footer-brand__name"><?php echo esc_html($site_name); ?></span>
                        <?php endif; ?>
                    </a>
                    <p class="footer-brand__desc"><?php echo esc_html($site_desc); ?></p>
                </div>

                <?php if ($phone !== '' || $email !== '' || $contact_url !== '' || !empty($active_socials)) : ?>
                    <div class="footer-contact">
                        <?php if ($phone !== '' || $email !== '' || $contact_url !== '') : ?>
                            <ul class="footer-contact__links">
                                <?php if ($phone !== '') : ?>
                                    <li>
                                        <a href="tel:<?php echo esc_attr(str_replace(['.', ' '], '', $phone)); ?>">
                                            <?php echo esc_html($phone); ?>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <?php if ($email !== '') : ?>
                                    <li>
                                        <a href="mailto:<?php echo esc_attr($email); ?>">
                                            <?php echo esc_html($email); ?>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <?php if ($contact_url !== '') : ?>
                                    <li>
                                        <a href="<?php echo esc_url($contact_url); ?>">
                                            <?php esc_html_e('Gửi yêu cầu dự án', 'laca'); ?>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        <?php endif; ?>

                        <?php if (!empty($active_socials)) : ?>
                            <div class="footer-social">
                                <?php foreach ($active_socials as $social_item) :
                                    $icon_svg = function_exists('laca_ed_social_icon') ? laca_ed_social_icon($social_item['key']) : '';
                                    /* translators: 1: social network name, 2: site name */
                                    $social_aria = sprintf(__('%1$s của %2$s', 'laca'), $social_item['label'], $site_name);
                                    ?>
                                    <a
                                        href="<?php echo esc_url($social_item['url']); ?>"
                                        target="_blank"
                                        rel="noopener nofollow"
                                        class="footer-social__link"
                                        aria-label="<?php echo esc_attr($social_aria); ?>"
                                    >
                                        <?php echo $icon_svg !== '' ? $icon_svg : esc_html($social_item['label']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted static SVG ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php
            $laca_resolve_util = static function (string $vi_slug, string $en_slug) use ($laca_footer_util_lang): string {
                $base = get_page_by_path($vi_slug);
                if ($base instanceof \WP_Post && function_exists('pll_get_post')) {
                    $tr_id = (int) pll_get_post((int) $base->ID, $laca_footer_util_lang);
                    if ($tr_id > 0) {
                        return (string) get_permalink($tr_id);
                    }
                }
                $p = get_page_by_path($laca_footer_util_lang === 'en' ? $en_slug : $vi_slug);
                if (!$p instanceof \WP_Post) {
                    $p = $base;
                }
                return $p instanceof \WP_Post
                    ? (string) get_permalink((int) $p->ID)
                    : home_url('/' . ($laca_footer_util_lang === 'en' ? 'en/' . $en_slug : $vi_slug) . '/');
            };
            ?>
            <div class="footer-bottom">
                <nav class="footer-utility-links ed-caption" aria-label="<?php esc_attr_e('Liên kết khám phá', 'laca'); ?>">
                    <a href="<?php echo esc_url($laca_resolve_util('cong-cu', 'tools')); ?>"><?php esc_html_e('Công cụ', 'laca'); ?></a>
                    <span aria-hidden="true"> · </span>
                    <a href="<?php echo esc_url($laca_resolve_util('now', 'now')); ?>"><?php esc_html_e('/now', 'laca'); ?></a>
                    <span aria-hidden="true"> · </span>
                    <a href="<?php echo esc_url($laca_resolve_util('uses', 'uses')); ?>"><?php esc_html_e('/uses', 'laca'); ?></a>
                    <span aria-hidden="true"> · </span>
                    <a href="<?php echo esc_url($laca_resolve_util('so-luu-but', 'guestbook')); ?>"><?php esc_html_e('Sổ lưu bút', 'laca'); ?></a>
                </nav>
                <?php if ($privacy_policy_url || $terms_of_use_url) : ?>
                    <div class="footer-legal ed-caption">
                        <?php if ($privacy_policy_url) : ?>
                            <a href="<?php echo esc_url($privacy_policy_url); ?>"><?php esc_html_e('Chính sách bảo mật', 'laca'); ?></a>
                        <?php endif; ?>
                        <?php if ($terms_of_use_url) : ?>
                            <a href="<?php echo esc_url($terms_of_use_url); ?>"><?php esc_html_e('Điều khoản sử dụng', 'laca'); ?></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else : ?>
            <div class="footer-classic">
                <?php if ($footer_menu_html !== '') : ?>
                    <nav class="footer-classic__nav" aria-label="<?php esc_attr_e('Menu chân trang', 'laca'); ?>">
                        <?php echo $footer_menu_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- output from wp_nav_menu ?>
                    </nav>
                <?php endif; ?>

                <?php if (!empty($active_socials)) : ?>
                    <div class="footer-classic__socials">
                        <?php foreach ($active_socials as $social_item) : ?>
                            <a href="<?php echo esc_url($social_item['url']); ?>" target="_blank" rel="nofollow noopener" class="social-link"><?php echo esc_html($social_item['label']); ?></a>
                        <?php endforeach; ?>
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
        <?php endif; ?>
    </div>
</footer>
<!-- footer end -->

</div>
<!-- container-wrapper end -->

<?php get_template_part('template-parts/cart-drawer'); ?>
<?php get_template_part('template-parts/floating-contact'); ?>

<?php wp_footer(); ?>
