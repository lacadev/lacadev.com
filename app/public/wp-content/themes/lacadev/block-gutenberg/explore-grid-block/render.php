<?php
/**
 * Editorial Explore Grid Block ("Góc nhỏ trên site") Render Template (HUB-HOME-58).
 *
 * Resolves each configured `pageId` through Polylang (`pll_get_post`) for the current language;
 * drops any item whose page is missing, untranslated, or not published.
 * Renders a 1px border-ruled 3- or 4-column grid of single-link cells with label,
 * optional small badge, 1-line description, and arrow.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$surface = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true)
    ? (string) $attributes['surface']
    : 'default';

$eyebrow   = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title     = isset($attributes['title']) && trim((string) $attributes['title']) !== ''
    ? trim((string) $attributes['title'])
    : __('Góc nhỏ trên site', 'laca');
$columns   = isset($attributes['columns']) && (int) $attributes['columns'] === 3 ? 3 : 4;
$raw_items = !empty($attributes['items']) && is_array($attributes['items']) ? $attributes['items'] : [];

$curr_lang = function_exists('pll_current_language') ? (string) pll_current_language() : '';

$resolved_items = [];
foreach ($raw_items as $entry) {
    if (!is_array($entry)) {
        continue;
    }
    $raw_pid = absint($entry['pageId'] ?? 0);
    if ($raw_pid <= 0) {
        continue;
    }

    $target_pid = $raw_pid;
    if ($curr_lang !== '' && function_exists('pll_get_post')) {
        $tr_id = (int) pll_get_post($raw_pid, $curr_lang);
        if ($tr_id > 0) {
            $target_pid = $tr_id;
        } else {
            $orig_lang = function_exists('pll_get_post_language') ? (string) pll_get_post_language($raw_pid) : '';
            if ($orig_lang !== '' && $orig_lang !== $curr_lang) {
                continue;
            }
        }
    }

    $page = get_post($target_pid);
    if (!$page instanceof \WP_Post || $page->post_status !== 'publish') {
        continue;
    }

    $url = (string) get_permalink($page);
    if ($url === '') {
        continue;
    }

    $label = isset($entry['label']) && trim((string) $entry['label']) !== ''
        ? trim((string) $entry['label'])
        : trim((string) get_the_title($page));

    $desc = isset($entry['desc']) && trim((string) $entry['desc']) !== ''
        ? trim((string) $entry['desc'])
        : trim(wp_trim_words(wp_strip_all_tags((string) get_the_excerpt($page)), 18, '…'));

    $badge = isset($entry['badge']) ? trim((string) $entry['badge']) : '';

    if ($label === '') {
        continue;
    }

    $resolved_items[] = [
        'url'   => $url,
        'label' => $label,
        'desc'  => $desc,
        'badge' => $badge,
    ];
}

if (empty($resolved_items)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Chưa chọn trang hợp lệ nào cho Góc nhỏ. Hãy thêm mục trong thanh cài đặt bên phải — khối sẽ tự ẩn ngoài trang khi rỗng.', 'laca') . '</div>';
    }
    return;
}

$classes = ['ed-section', 'block-explore-grid'];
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
        <div class="ed-section-head">
            <div class="explore-grid__head-copy">
                <?php if ($eyebrow !== '') : ?>
                    <p class="ed-eyebrow explore-grid__eyebrow"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>
                <h2 class="ed-h2"><?php echo esc_html($title); ?></h2>
            </div>
        </div>

        <ul class="explore-grid__list explore-grid__list--cols-<?php echo esc_attr((string) $columns); ?>">
            <?php foreach ($resolved_items as $cell) : ?>
                <li class="explore-grid__item">
                    <a class="explore-grid__link" href="<?php echo esc_url($cell['url']); ?>">
                        <span class="explore-grid__head">
                            <span class="explore-grid__title-wrap">
                                <span class="explore-grid__label"><?php echo esc_html($cell['label']); ?></span>
                                <?php if ($cell['badge'] !== '') : ?>
                                    <span class="explore-grid__badge"><?php echo esc_html($cell['badge']); ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="explore-grid__arrow" aria-hidden="true">→</span>
                        </span>
                        <?php if ($cell['desc'] !== '') : ?>
                            <span class="explore-grid__desc"><?php echo esc_html($cell['desc']); ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
