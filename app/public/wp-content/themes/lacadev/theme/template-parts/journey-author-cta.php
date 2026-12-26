<?php
/**
 * Journey Post Compact Author Cross-Link CTA (HUB-32).
 *
 * Rendered ONLY at the bottom of Journey (`hanh-trinh`) posts when enabled
 * in Theme Options (`journey_author_cta_enabled`, default: enabled).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$raw_enabled = function_exists('laca_theme_option')
    ? laca_theme_option('journey_author_cta_enabled', null)
    : (function_exists('carbon_get_theme_option') ? carbon_get_theme_option('journey_author_cta_enabled') : null);
$cta_enabled = $raw_enabled === null || $raw_enabled === '' ? true : !empty($raw_enabled);
if (!$cta_enabled) {
    return;
}

$services_url = (string) get_post_type_archive_link('service');
if ($services_url === '') {
    $services_url = home_url('/services/');
}

$about_url = '';
$about_page = get_page_by_path('gioi-thieu');
if (!$about_page instanceof \WP_Post) {
    $about_page = get_page_by_path('about');
}
if ($about_page instanceof \WP_Post) {
    $target_about_id = (int) $about_page->ID;
    if (function_exists('pll_get_post') && function_exists('pll_current_language')) {
        $lang = (string) pll_current_language();
        $tr   = $lang !== '' ? (int) pll_get_post($target_about_id, $lang) : 0;
        if ($tr > 0) {
            $target_about_id = $tr;
        }
    }
    $about_url = (string) get_permalink($target_about_id);
}

$author_id  = (int) get_post_field('post_author', get_the_ID());
$avatar_url = '';
if ($author_id > 0 && get_option('show_avatars')) {
    $avatar_data = get_avatar_data($author_id, ['size' => 40, 'default' => '404']);
    $raw_url     = isset($avatar_data['url']) ? (string) $avatar_data['url'] : '';
    if (!empty($avatar_data['found_avatar']) && $raw_url !== '' && !preg_match('#(^|\.)gravatar\.com/#i', $raw_url)) {
        $avatar_url = $raw_url;
    }
}

$services_link = sprintf(
    '<a class="ed-journey-author-cta__link" href="%1$s">%2$s</a>',
    esc_url($services_url),
    esc_html__('xem dịch vụ', 'laca')
);

if ($about_url !== '') {
    $about_link = sprintf(
        '<a class="ed-journey-author-cta__link" href="%1$s">%2$s</a>',
        esc_url($about_url),
        esc_html__('giới thiệu', 'laca')
    );
    $cta_html = sprintf(
        /* translators: 1: link to services page, 2: link to about page */
        __('Người viết những dòng này làm web — %1$s / %2$s', 'laca'),
        $services_link,
        $about_link
    );
} else {
    $cta_html = sprintf(
        /* translators: %s: link to services page */
        __('Người viết những dòng này làm web — %s', 'laca'),
        $services_link
    );
}
?>
<aside class="ed-journey-author-cta" aria-label="<?php esc_attr_e('Về tác giả', 'laca'); ?>">
    <?php if ($avatar_url !== '') : ?>
        <span class="ed-journey-author-cta__avatar" aria-hidden="true">
            <img
                class="ed-journey-author-cta__avatar-img"
                src="<?php echo esc_url($avatar_url); ?>"
                alt=""
                width="36"
                height="36"
                loading="lazy"
                decoding="async"
            />
        </span>
    <?php endif; ?>
    <p class="ed-journey-author-cta__text">
        <?php echo wp_kses($cta_html, ['a' => ['href' => [], 'class' => []]]); ?>
    </p>
</aside>
