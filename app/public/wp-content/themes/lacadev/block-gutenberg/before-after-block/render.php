<?php
/**
 * Before / After Comparison Block Render Template (HUB-IDEAS-38 A3).
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$before_id  = !empty($attributes['beforeImageId']) ? absint($attributes['beforeImageId']) : 0;
$before_url = !empty($attributes['beforeImageUrl']) ? esc_url_raw((string) $attributes['beforeImageUrl']) : '';
$after_id   = !empty($attributes['afterImageId']) ? absint($attributes['afterImageId']) : 0;
$after_url  = !empty($attributes['afterImageUrl']) ? esc_url_raw((string) $attributes['afterImageUrl']) : '';

if ($before_id > 0 && $before_url === '') {
    $before_url = (string) wp_get_attachment_image_url($before_id, 'large');
}
if ($after_id > 0 && $after_url === '') {
    $after_url = (string) wp_get_attachment_image_url($after_id, 'large');
}

if ($before_url === '' || $after_url === '') {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chọn đủ 2 ảnh Trước và Sau trong thanh cài đặt bên phải.', 'laca') . '</div>';
    }
    return;
}

$surface = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true)
    ? (string) $attributes['surface']
    : 'default';

$eyebrow      = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title        = isset($attributes['title']) ? trim((string) $attributes['title']) : '';
$before_label = !empty($attributes['beforeLabel']) ? trim((string) $attributes['beforeLabel']) : __('Trước', 'laca');
$after_label  = !empty($attributes['afterLabel']) ? trim((string) $attributes['afterLabel']) : __('Sau', 'laca');

$raw_metrics = !empty($attributes['metrics']) && is_array($attributes['metrics']) ? $attributes['metrics'] : [];
$metrics     = [];
foreach ($raw_metrics as $m) {
    if (!is_array($m)) {
        continue;
    }
    $name = trim((string) ($m['name'] ?? ''));
    $b    = trim((string) ($m['before'] ?? ''));
    $a    = trim((string) ($m['after'] ?? ''));
    $u    = trim((string) ($m['unit'] ?? ''));
    if ($name === '' && $b === '' && $a === '') {
        continue;
    }
    $metrics[] = ['name' => $name, 'before' => $b, 'after' => $a, 'unit' => $u];
}

$render_img = static function (int $id, string $url, string $alt, string $cls): string {
    if ($id > 0 && function_exists('getResponsiveImage')) {
        return getResponsiveImage($id, 'large', [
            'class'    => $cls,
            'alt'      => $alt,
            'loading'  => 'lazy',
            'decoding' => 'async',
        ]);
    }
    return '<img class="' . esc_attr($cls) . '" src="' . esc_url($url) . '" alt="' . esc_attr($alt) . '" loading="lazy" decoding="async" />';
};

$classes = ['ed-section', 'block-before-after'];
if ($surface === 'alt') {
    $classes[] = 'ed-section--alt';
} elseif ($surface === 'ink') {
    $classes[] = 'ed-section--ink';
}
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}
if (!empty($attributes['align'])) {
    $classes[] = 'align' . sanitize_key((string) $attributes['align']);
}

$anchor_attr = !empty($attributes['anchor'])
    ? ' id="' . esc_attr(sanitize_title((string) $attributes['anchor'])) . '"'
    : '';

/* translators: 1: before percentage, 2: before label, 3: after label */
$valuetext_tpl = __('Đang hiện %1$d%% %2$s / %3$s', 'laca');
?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <?php if ($eyebrow !== '' || $title !== '') : ?>
            <div class="before-after__head">
                <?php if ($eyebrow !== '') : ?>
                    <p class="ed-eyebrow before-after__eyebrow"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>
                <?php if ($title !== '') : ?>
                    <h2 class="ed-h2 before-after__title"><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div
            class="before-after__stage"
            style="--ba-pos: 50%;"
            data-before-after
            data-before-label="<?php echo esc_attr($before_label); ?>"
            data-after-label="<?php echo esc_attr($after_label); ?>"
            data-valuetext-tpl="<?php echo esc_attr($valuetext_tpl); ?>"
        >
            <?php echo $render_img($after_id, $after_url, $after_label, 'before-after__img before-after__img--after'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <div class="before-after__clip">
                <?php echo $render_img($before_id, $before_url, $before_label, 'before-after__img before-after__img--before'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </div>

            <span class="before-after__tag before-after__tag--before" aria-hidden="true"><?php echo esc_html($before_label); ?></span>
            <span class="before-after__tag before-after__tag--after" aria-hidden="true"><?php echo esc_html($after_label); ?></span>

            <div class="before-after__divider" aria-hidden="true">
                <span class="before-after__handle">⇄</span>
            </div>

            <input
                type="range"
                min="0"
                max="100"
                value="50"
                class="before-after__range"
                aria-label="<?php esc_attr_e('Kéo để so sánh ảnh trước và sau', 'laca'); ?>"
                aria-valuetext="<?php echo esc_attr(sprintf($valuetext_tpl, 50, $before_label, $after_label)); ?>"
                data-ba-range
            />
        </div>

        <?php if (!empty($metrics)) : ?>
            <dl class="before-after__metrics">
                <?php foreach ($metrics as $m) : ?>
                    <div class="before-after__metric">
                        <dt class="before-after__metric-name"><?php echo esc_html($m['name']); ?></dt>
                        <dd class="before-after__metric-val">
                            <span class="before-after__metric-before"><?php echo esc_html($m['before']); ?></span>
                            <span class="before-after__metric-arrow" aria-hidden="true"> → </span>
                            <strong class="before-after__metric-after"><?php echo esc_html($m['after'] . $m['unit']); ?></strong>
                        </dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        <?php endif; ?>
    </div>
</section>
