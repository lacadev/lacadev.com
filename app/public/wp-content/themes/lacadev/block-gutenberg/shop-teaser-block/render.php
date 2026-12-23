<?php
/**
 * Editorial Shop Teaser Block Render Template (Minimal Monochrome — No Pill Badge).
 *
 * Uses shared `theme/template-parts/newsletter-form.php` partial.
 * Switches to a "Vào cửa hàng" link when WooCommerce is active AND `shopUrl` is non-empty.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$badge = isset($attributes['badge']) ? trim((string) $attributes['badge']) : '';

$title = !empty($attributes['title'])
    ? (string) $attributes['title']
    : __('Góc cửa hàng nhỏ của La Cà Dev', 'laca');

$description = isset($attributes['description']) ? trim((string) $attributes['description']) : '';

$button_text = !empty($attributes['buttonText'])
    ? (string) $attributes['buttonText']
    : __('Nhận thông báo', 'laca');

$note = isset($attributes['note']) ? trim((string) $attributes['note']) : '';

$shop_url     = !empty($attributes['shopUrl']) ? trim((string) $attributes['shopUrl']) : '';
$is_shop_live = class_exists('WooCommerce') && $shop_url !== '';

$classes = ['ed-section', 'ed-section--alt', 'block-shop-teaser'];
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
        <div class="shop-teaser__grid">
            <div class="shop-teaser__content">
                <?php if ($badge !== '') : ?>
                    <p class="shop-teaser__badge ed-meta"><?php echo esc_html($badge); ?></p>
                <?php endif; ?>

                <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>

                <?php if ($description !== '') : ?>
                    <p class="shop-teaser__desc"><?php echo esc_html($description); ?></p>
                <?php endif; ?>
            </div>

            <div class="shop-teaser__action">
                <?php if ($is_shop_live) : ?>
                    <a class="ed-link" href="<?php echo esc_url($shop_url); ?>">
                        <?php esc_html_e('Vào cửa hàng', 'laca'); ?>
                    </a>
                <?php else : ?>
                    <?php
                    get_template_part('template-parts/newsletter-form', null, [
                        'button_text' => $button_text,
                        'note'        => $note,
                        'source'      => 'shop-teaser',
                    ]);
                    ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
