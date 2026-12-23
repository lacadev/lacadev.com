<?php
/**
 * Editorial Tip Box Block Render Template.
 *
 * `<aside>` with `--ed-tip-bg`, `border-radius: rem(20)`.
 * Empty `content` renders nothing on frontend.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$body = isset($attributes['content']) ? trim((string) $attributes['content']) : '';
if ($body === '') {
    return;
}

$title = !empty($attributes['title'])
    ? (string) $attributes['title']
    : __('Lưu ý nhỏ', 'laca');

$classes = ['block-tip-box'];
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}

$anchor_attr = !empty($attributes['anchor'])
    ? ' id="' . esc_attr(sanitize_title((string) $attributes['anchor'])) . '"'
    : '';
$is_list = stripos($body, '<li') !== false;
?>

<aside<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <h3 class="tip-box__title"><?php echo esc_html($title); ?></h3>
    <?php if ($is_list) : ?>
        <ul class="tip-box__content">
            <?php echo wp_kses_post($body); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via wp_kses_post ?>
        </ul>
    <?php else : ?>
        <div class="tip-box__content tip-box__content--prose">
            <?php echo wp_kses_post($body); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized via wp_kses_post ?>
        </div>
    <?php endif; ?>
</aside>
