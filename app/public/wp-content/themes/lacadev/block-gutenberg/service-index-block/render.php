<?php
/**
 * Editorial Service Index Block Render Template.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$title = !empty($attributes['title'])
    ? (string) $attributes['title']
    : __('Dịch vụ chính', 'laca');

$link_text = isset($attributes['linkText']) ? trim((string) $attributes['linkText']) : '';

$link_url = !empty($attributes['linkUrl'])
    ? (string) $attributes['linkUrl']
    : home_url('/dich-vu/');

$items = !empty($attributes['items']) && is_array($attributes['items'])
    ? $attributes['items']
    : [
        [
            'title'       => __('Tối ưu SEO', 'laca'),
            'description' => __('Cấu trúc kỹ thuật, schema dữ liệu có cấu trúc và tối ưu nội dung bền vững.', 'laca'),
            'tags'        => __('Technical SEO, Schema, Core Web Vitals', 'laca'),
            'url'         => home_url('/dich-vu/#seo'),
        ],
        [
            'title'       => __('Website WordPress', 'laca'),
            'description' => __('Thiết kế & lập trình theme chuẩn hiệu năng, nhẹ, dễ quản trị và mở rộng lâu dài.', 'laca'),
            'tags'        => __('Custom Theme, Gutenberg, Tốc độ', 'laca'),
            'url'         => home_url('/dich-vu/#wp'),
        ],
        [
            'title'       => __('Thiết kế thương hiệu', 'laca'),
            'description' => __('Hệ thống nhận diện tối giản, nhất quán từ logo, chữ viết tới giao diện số.', 'laca'),
            'tags'        => __('Logo, Visual System, Brand Guide', 'laca'),
            'url'         => home_url('/dich-vu/#design'),
        ],
    ];

$classes = ['ed-section', 'block-service-index'];
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}
if (!empty($attributes['align'])) {
    $classes[] = 'align' . sanitize_key((string) $attributes['align']);
}

$anchor_attr = !empty($attributes['anchor'])
    ? ' id="' . esc_attr(sanitize_title((string) $attributes['anchor'])) . '"'
    : '';
?>

<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <div class="service-index__head">
            <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
            <?php if ($link_text !== '') : ?>
                <a class="ed-link" href="<?php echo esc_url($link_url); ?>">
                    <?php echo esc_html($link_text); ?>
                </a>
            <?php endif; ?>
        </div>

        <div class="service-index__list">
            <?php foreach ($items as $item) :
                if (!is_array($item)) {
                    continue;
                }
                $item_title = trim((string) ($item['title'] ?? ''));
                $item_desc  = trim((string) ($item['description'] ?? ''));
                $item_url   = !empty($item['url']) ? (string) $item['url'] : $link_url;
                $raw_tags   = (string) ($item['tags'] ?? '');
                $tags       = array_values(array_filter(array_map('trim', explode(',', $raw_tags)), static fn($t) => $t !== ''));

                if ($item_title === '' && $item_desc === '') {
                    continue;
                }
            ?>
                <a class="service-index__row" href="<?php echo esc_url($item_url); ?>">
                    <h3 class="service-index__name"><?php echo esc_html($item_title); ?></h3>
                    <div class="service-index__detail">
                        <?php if ($item_desc !== '') : ?>
                            <p class="service-index__desc"><?php echo esc_html($item_desc); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($tags)) : ?>
                            <div class="service-index__tags">
                                <?php foreach ($tags as $tag) : ?>
                                    <span class="service-index__tag"><?php echo esc_html($tag); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <span class="service-index__arrow" aria-hidden="true">↗</span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
