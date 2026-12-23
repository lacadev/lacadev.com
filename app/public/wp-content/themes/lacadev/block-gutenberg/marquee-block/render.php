<?php
/**
 * Marquee Block Render Template.
 */
$brands = !empty($attributes['brands']) ? $attributes['brands'] : [];
if (empty($brands)) {
    return;
}

$extra_class  = !empty($attributes['className']) ? sanitize_text_field((string) $attributes['className']) : '';
$is_editorial = strpos($extra_class, 'is-style-editorial') !== false;
$wrapper_cls  = trim('block-marquee ' . $extra_class);
$sep_char     = $is_editorial ? '✦' : '•';
?>

<div class="<?php echo esc_attr($wrapper_cls); ?>">
    <div class="marquee-inner">
        <?php for ($i = 0; $i < 10; $i++) : ?>
            <?php foreach ($brands as $brand) : ?>
                <?php if (!empty($brand['url'])) : ?>
                    <a href="<?php echo esc_url($brand['url']); ?>" class="marquee-item" target="_blank" rel="noopener noreferrer">
                        <?php echo esc_html($brand['name']); ?>
                        <span class="marquee-sep" aria-hidden="true"><?php echo esc_html($sep_char); ?></span>
                    </a>
                <?php else : ?>
                    <span class="marquee-item">
                        <?php echo esc_html($brand['name']); ?>
                        <span class="marquee-sep" aria-hidden="true"><?php echo esc_html($sep_char); ?></span>
                    </span>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endfor; ?>
    </div>
</div>
