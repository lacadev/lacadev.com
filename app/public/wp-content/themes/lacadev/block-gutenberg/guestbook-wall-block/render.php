<?php
/**
 * Editorial Guestbook Wall Block ("Sổ lưu bút") Render Template (HUB-HOME-58).
 *
 * Displays 3–9 latest approved notes from the Guestbook page (in the current Polylang language)
 * using the shared `laca_guestbook_render_note()` helper and loading ONLY the display fonts
 * used by the rendered notes. Includes a link to the Guestbook composer (`#gb-composer`),
 * with NO form embedded on the homepage.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_guestbook_find_page_id') || !function_exists('laca_guestbook_page_query') || !function_exists('laca_guestbook_render_note')) {
    return;
}

$surface = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true)
    ? (string) $attributes['surface']
    : 'default';

$eyebrow     = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title       = isset($attributes['title']) && trim((string) $attributes['title']) !== ''
    ? trim((string) $attributes['title'])
    : __('Sổ lưu bút', 'laca');
$lead        = isset($attributes['lead']) ? trim((string) $attributes['lead']) : '';
$count       = isset($attributes['count']) ? max(3, min(9, absint($attributes['count']))) : 6;
$button_text = isset($attributes['buttonText']) && trim((string) $attributes['buttonText']) !== ''
    ? trim((string) $attributes['buttonText'])
    : __('Viết vài dòng →', 'laca');

$gb_page_id = laca_guestbook_find_page_id();
$gb_post    = $gb_page_id > 0 ? get_post($gb_page_id) : null;
if (!$gb_post instanceof \WP_Post || $gb_post->post_status !== 'publish' || $gb_post->post_password !== '') {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Trang Sổ lưu bút chưa xuất bản hoặc đang đặt mật khẩu. Khối này sẽ tự ẩn ngoài trang.', 'laca') . '</div>';
    }
    return;
}

$wall       = laca_guestbook_page_query($gb_page_id, 1, $count);

$notes      = $wall['notes'];
$used_fonts = $wall['used_fonts'];

if ($gb_page_id <= 0 || empty($notes)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa có ghi chú đã duyệt nào ở trang Sổ lưu bút cho ngôn ngữ này. Khối sẽ tự ẩn ngoài trang.', 'laca') . '</div>';
    }
    return;
}

// Load ONLY the display/handwriting fonts actually used by the notes shown here
$font_fallback_css = (!empty($used_fonts) && function_exists('laca_display_font_inline_fallback'))
    ? laca_display_font_inline_fallback($used_fonts)
    : '';

$sig_styles_payload = function_exists('laca_guestbook_sig_styles_payload')
    ? laca_guestbook_sig_styles_payload()
    : [];

$gb_url = (string) get_permalink($gb_page_id);
$cta_url = $gb_url !== '' ? $gb_url . '#gb-composer' : '';

$classes = ['ed-section', 'block-guestbook-wall'];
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

<?php echo $font_fallback_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted @font-face style ?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <div class="ed-section-head">
            <div class="gb-wall__head-copy">
                <?php if ($eyebrow !== '') : ?>
                    <p class="ed-eyebrow gb-wall__eyebrow"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>
                <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
            </div>

            <?php if ($cta_url !== '' && $button_text !== '') : ?>
                <a class="ed-section-head__link" href="<?php echo esc_url($cta_url); ?>">
                    <?php echo esc_html($button_text); ?>
                </a>
            <?php endif; ?>
        </div>

        <?php if ($lead !== '') : ?>
            <p class="gb-wall__lead"><?php echo esc_html($lead); ?></p>
        <?php endif; ?>

        <div
            class="gb-wall__scroller"
            tabindex="0"
            role="region"
            aria-label="<?php echo esc_attr($title); ?>"
        >
            <div class="gb-wall__grid">
                <?php foreach ($notes as $note) :
                    if (!$note instanceof \WP_Comment) {
                        continue;
                    }
                    echo laca_guestbook_render_note($note, $sig_styles_payload); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside shared helper
                endforeach; ?>
            </div>
        </div>
    </div>
</section>
