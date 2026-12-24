<?php

/**
 * Theme footer partial.
 *
 * Supports two Theme Options styles (`footer_style`: 'editorial' | 'classic'):
 * - 'editorial' (default, Lix style): `--ed-paper` surface, 2px `--ed-rule` top border,
 *   4 columns (Brand & Contact | Dịch vụ | Viết | Kết nối).
 * - 'classic' (NMH style): centered single row of links + socials + copyright on `--ed-paper`,
 *   1px `--ed-line` top border.
 *
 * Empty columns are omitted automatically in both styles; CTA invite is hidden when the page
 * already renders `lacadev/cta-band-block`.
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

// Parse footer-menu items so we can render both the 4-column editorial split (Dịch vụ | Viết)
// and the centered single-row classic variant without hardcoding URLs.
$footer_menu_html = '';
$service_links    = [];
$writing_links    = [];

$menu_locations = get_nav_menu_locations();
if (!empty($menu_locations['footer-menu'])) {
    $raw_items = wp_get_nav_menu_items((int) $menu_locations['footer-menu']);
    if (is_array($raw_items)) {
        foreach ($raw_items as $menu_item) {
            if (!isset($menu_item->title, $menu_item->url)) {
                continue;
            }
            $entry = [
                'title' => (string) $menu_item->title,
                'url'   => (string) $menu_item->url,
            ];
            $obj_type = isset($menu_item->object) ? (string) $menu_item->object : '';
            $is_writing = in_array($obj_type, ['category', 'blog_cat', 'post_tag'], true)
                || strpos($entry['url'], '/category/') !== false
                || strpos($entry['url'], '/blog/') !== false;
            if ($is_writing) {
                $writing_links[] = $entry;
            } else {
                $service_links[] = $entry;
            }
        }
    }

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

$render_editorial_cols = static function () use (
    $logo_data,
    $site_name,
    $site_desc,
    $phone,
    $email,
    $contact_url,
    $service_links,
    $writing_links,
    $active_socials
): array {
    $cols = [];

    // Col 1: Brand + Contact
    ob_start();
    ?>
    <div class="footer-col footer-col--brand">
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
        <?php if ($phone !== '' || $email !== '' || $contact_url !== '') : ?>
            <div class="footer-content footer-brand__contact">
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
        <?php endif; ?>
    </div>
    <?php
    $cols[] = (string) ob_get_clean();

    // Col 2: Dịch vụ
    if (!empty($service_links)) {
        ob_start();
        ?>
        <div class="footer-col footer-col--services">
            <h2 class="footer-title"><?php esc_html_e('Dịch vụ', 'laca'); ?></h2>
            <nav class="footer-nav" aria-label="<?php esc_attr_e('Liên kết dịch vụ', 'laca'); ?>">
                <ul class="footer-links">
                    <?php foreach ($service_links as $item) : ?>
                        <li><a href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['title']); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>
        <?php
        $cols[] = (string) ob_get_clean();
    }

    // Col 3: Viết
    if (!empty($writing_links)) {
        ob_start();
        ?>
        <div class="footer-col footer-col--writing">
            <h2 class="footer-title"><?php esc_html_e('Viết', 'laca'); ?></h2>
            <nav class="footer-nav" aria-label="<?php esc_attr_e('Liên kết bài viết', 'laca'); ?>">
                <ul class="footer-links">
                    <?php foreach ($writing_links as $item) : ?>
                        <li><a href="<?php echo esc_url($item['url']); ?>"><?php echo esc_html($item['title']); ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        </div>
        <?php
        $cols[] = (string) ob_get_clean();
    }

    // Col 4: Kết nối
    if (!empty($active_socials)) {
        ob_start();
        ?>
        <div class="footer-col footer-col--socials">
            <h2 class="footer-title"><?php esc_html_e('Kết nối', 'laca'); ?></h2>
            <div class="footer-socials">
                <?php foreach ($active_socials as $social_item) : ?>
                    <a href="<?php echo esc_url($social_item['url']); ?>" target="_blank" rel="nofollow noopener" class="social-link"><?php echo esc_html($social_item['label']); ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        $cols[] = (string) ob_get_clean();
    }

    return $cols;
};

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

$hide_footer_cta = is_singular() && has_block('lacadev/cta-band-block', (int) get_queried_object_id());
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

            <?php
            $editorial_cols = $render_editorial_cols();
            if (!empty($editorial_cols)) :
            ?>
                <div class="footer-grid">
                    <?php
                    foreach ($editorial_cols as $col_markup) {
                        echo $col_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside $render_editorial_cols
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

<?php wp_footer(); ?>
</body>

</html>
