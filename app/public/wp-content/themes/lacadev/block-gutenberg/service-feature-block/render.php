<?php
/**
 * Editorial Service Feature Block Render Template.
 *
 * Skeleton field: `title`.
 * Optional fields (`eyebrow`, `description`, `fitFor`, `linkText`, `deliverables`) render only when non-empty.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$raw_anchor = !empty($attributes['anchorId'])
    ? (string) $attributes['anchorId']
    : (!empty($attributes['anchor']) ? (string) $attributes['anchor'] : '');
$anchor_slug = $raw_anchor !== '' ? sanitize_title($raw_anchor) : '';
$anchor_attr = $anchor_slug !== '' ? ' id="' . esc_attr($anchor_slug) . '"' : '';

$surface = isset($attributes['surface']) && $attributes['surface'] === 'alt' ? 'alt' : 'default';

$eyebrow     = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title       = !empty($attributes['title']) ? (string) $attributes['title'] : __('Dịch vụ', 'laca');
$description = isset($attributes['description']) ? trim((string) $attributes['description']) : '';
$fit_for     = isset($attributes['fitFor']) ? trim((string) $attributes['fitFor']) : '';
$link_text   = isset($attributes['linkText']) ? trim((string) $attributes['linkText']) : '';
$link_url    = !empty($attributes['linkUrl']) ? (string) $attributes['linkUrl'] : home_url('/lien-he/');

$raw_deliverables = !empty($attributes['deliverables']) && is_array($attributes['deliverables'])
    ? $attributes['deliverables']
    : [];
$deliverables = [];
foreach ($raw_deliverables as $entry) {
    $line = trim((string) $entry);
    if ($line !== '') {
        $deliverables[] = $line;
    }
}

$classes = ['ed-section', 'block-service-feature'];
if ($surface === 'alt') {
    $classes[] = 'ed-section--alt';
}
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}
if (!empty($attributes['align'])) {
    $classes[] = 'align' . sanitize_key((string) $attributes['align']);
}
?>

<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <div class="svc-feat__grid<?php echo empty($deliverables) ? ' svc-feat__grid--single' : ''; ?>">
            <div class="svc-feat__left">
                <?php if ($eyebrow !== '') : ?>
                    <p class="svc-feat__eyebrow ed-meta"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>

                <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>

                <?php if ($description !== '') : ?>
                    <p class="svc-feat__desc"><?php echo wp_kses_post($description); ?></p>
                <?php endif; ?>

                <?php if ($fit_for !== '') : ?>
                    <p class="svc-feat__fit">
                        <strong><?php esc_html_e('Phù hợp:', 'laca'); ?></strong>
                        <?php echo esc_html($fit_for); ?>
                    </p>
                <?php endif; ?>

                <?php if ($link_text !== '') : ?>
                    <div class="svc-feat__action">
                        <a class="ed-link" href="<?php echo esc_url($link_url); ?>">
                            <?php echo esc_html($link_text); ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($deliverables)) : ?>
                <div class="svc-feat__right">
                    <h3 class="svc-feat__box-title ed-meta"><?php esc_html_e('Bạn nhận được', 'laca'); ?></h3>
                    <ul class="svc-feat__list">
                        <?php foreach ($deliverables as $item) : ?>
                            <li class="svc-feat__item">
                                <span class="svc-feat__dot" aria-hidden="true"></span>
                                <span><?php echo esc_html($item); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
