<?php
/**
 * Editorial Newsletter Block Render Template.
 *
 * Uses shared `theme/template-parts/newsletter-form.php` partial.
 * Skeleton fields: `title`, `buttonText`. Optional: `description`, `note`.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$title = !empty($attributes['title'])
    ? (string) $attributes['title']
    : __('Nhận bài viết mới qua email', 'laca');

$description = isset($attributes['description']) ? trim((string) $attributes['description']) : '';

$button_text = !empty($attributes['buttonText'])
    ? (string) $attributes['buttonText']
    : __('Đăng ký', 'laca');

$note        = isset($attributes['note']) ? trim((string) $attributes['note']) : '';
$surface     = isset($attributes['surface']) && $attributes['surface'] === 'default' ? 'default' : 'alt';
$magnet_raw  = isset($attributes['leadMagnet']) ? (string) $attributes['leadMagnet'] : '';
$lead_magnet = ($magnet_raw !== '' && function_exists('laca_find_lead_magnet'))
    ? laca_find_lead_magnet($magnet_raw)
    : null;

$classes = ['ed-section', 'block-newsletter'];
if ($surface === 'alt') {
    $classes[] = 'ed-section--alt';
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
        <div class="newsletter-ed__grid">
            <div class="newsletter-ed__content">
                <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
                <?php if ($description !== '') : ?>
                    <p class="newsletter-ed__desc"><?php echo esc_html($description); ?></p>
                <?php endif; ?>
            </div>

            <div class="newsletter-ed__form">
                <?php
                get_template_part('template-parts/newsletter-form', null, [
                    'button_text'       => $button_text,
                    'note'              => $note,
                    'source'            => 'newsletter',
                    'lead_magnet'       => $lead_magnet ? $lead_magnet['key'] : '',
                    'lead_magnet_title' => $lead_magnet ? $lead_magnet['title'] : '',
                ]);
                ?>
            </div>
        </div>
    </div>
</section>
