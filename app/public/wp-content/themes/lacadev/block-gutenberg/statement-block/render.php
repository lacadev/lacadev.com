<?php
/**
 * Statement Block Render Template.
 */
$title      = !empty($attributes['title']) ? $attributes['title'] : '';
$subtitle   = !empty($attributes['subtitle']) ? $attributes['subtitle'] : '';
$title_font = isset($attributes['titleFont']) ? sanitize_key((string) $attributes['titleFont']) : '';

$font_stack  = ($title_font !== '' && function_exists('laca_display_font_stack')) ? laca_display_font_stack($title_font) : '';
$font_weight = ($font_stack !== '' && function_exists('laca_display_font_weight')) ? laca_display_font_weight($title_font) : 0;
$font_thin   = ($font_stack !== '' && function_exists('laca_display_font_is_thin')) ? laca_display_font_is_thin($title_font) : false;

$fallback_css = ($font_stack !== '' && function_exists('laca_display_font_inline_fallback'))
    ? laca_display_font_inline_fallback([$title_font])
    : '';

$class_name = 'block-statement';
if (!empty($attributes['className'])) {
    $class_name .= ' ' . $attributes['className'];
}

$title_classes = ['statement-title'];
$title_style   = '';
if ($font_stack !== '') {
    $title_classes[] = 'has-laca-font';
    if ($font_thin) {
        $title_classes[] = 'has-laca-font--thin';
    }
    $title_style = sprintf(' style="--laca-font:%s;--laca-font-weight:%d;"', esc_attr($font_stack), $font_weight);
}
?>

<?php echo $fallback_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted font-face style ?>
<section class="<?php echo esc_attr($class_name); ?>">
    <div class="container">
        <?php if ($subtitle) : ?>
            <p class="statement-subtitle"><?php echo esc_html($subtitle); ?></p>
        <?php endif; ?>

        <?php if ($title) : ?>
            <h2 class="<?php echo esc_attr(implode(' ', $title_classes)); ?>"<?php echo $title_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo wp_kses_post($title); ?></h2>
        <?php endif; ?>
    </div>
</section>
