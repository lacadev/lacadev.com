<?php
/**
 * Now Block Render Template (HUB-IDEAS-38 E1).
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$raw_items = !empty($attributes['items']) && is_array($attributes['items']) ? $attributes['items'] : [];
$items     = [];
foreach ($raw_items as $it) {
    if (!is_array($it)) {
        continue;
    }
    $label   = trim((string) ($it['label'] ?? ''));
    $content = trim((string) ($it['content'] ?? ''));
    $url     = !empty($it['url']) ? esc_url_raw((string) $it['url']) : '';
    if ($label === '' && $content === '') {
        continue;
    }
    $items[] = ['label' => $label, 'content' => $content, 'url' => $url];
}

if (empty($items)) {
    return;
}

$surface = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true)
    ? (string) $attributes['surface']
    : 'default';
$eyebrow = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title   = isset($attributes['title']) ? trim((string) $attributes['title']) : '';

$post_id  = (int) get_the_ID();
$mod_date = $post_id > 0
    ? get_the_modified_date(function_exists('laca_ed_date_format') ? laca_ed_date_format() : 'd/m/Y', $post_id)
    : date_i18n('d/m/Y');

$classes = ['ed-section', 'block-now'];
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
?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <div class="now-ed__wrap">
            <?php if ($eyebrow !== '' || $title !== '') : ?>
                <div class="now-ed__head">
                    <?php if ($eyebrow !== '') : ?>
                        <p class="ed-eyebrow now-ed__eyebrow"><?php echo esc_html($eyebrow); ?></p>
                    <?php endif; ?>
                    <?php if ($title !== '') : ?>
                        <h2 class="ed-h2 now-ed__title"><?php echo esc_html($title); ?></h2>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <p class="ed-meta now-ed__updated">
                <?php
                /* translators: %s: last modified date */
                echo esc_html(sprintf(__('Cập nhật lần cuối: %s', 'laca'), (string) $mod_date));
                ?>
            </p>

            <dl class="now-ed__list">
                <?php foreach ($items as $it) : ?>
                    <div class="now-ed__row">
                        <dt class="ed-eyebrow now-ed__label"><?php echo esc_html($it['label']); ?></dt>
                        <dd class="now-ed__content">
                            <p><?php echo esc_html($it['content']); ?></p>
                            <?php if ($it['url'] !== '') : ?>
                                <a class="ed-link now-ed__link" href="<?php echo esc_url($it['url']); ?>">
                                    <?php esc_html_e('Xem thêm →', 'laca'); ?>
                                </a>
                            <?php endif; ?>
                        </dd>
                    </div>
                <?php endforeach; ?>
            </dl>

            <p class="ed-caption now-ed__explain">
                <?php esc_html_e('Trang /now là nơi ghi lại ngắn gọn những việc mình đang ưu tiên ở thời điểm hiện tại — giống lời hỏi thăm nhanh với người quen lâu ngày gặp lại.', 'laca'); ?>
            </p>
        </div>
    </div>
</section>
