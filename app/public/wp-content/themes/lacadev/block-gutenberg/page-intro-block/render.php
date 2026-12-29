<?php
/**
 * Editorial Page Intro Block Render Template.
 *
 * Variants:
 * - 'default': breadcrumb + H1 (+ optional italic) + optional lead + static anchor chips.
 * - 'journal-tabs': breadcrumb + 2 large notebook tabs + optional lead.
 *   - Root term (`title` matches active tab label): active tab is H1 (not link).
 *   - Sub-category (`title` differs from active tab label): active tab is `<a aria-current="true">`
 *     and a screen-reader H1 prints `sprintf('%1$s — %2$s', $title, $active_label)`.
 *   - Outside both notebooks (no active tab): prints H1 from `$title`.
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$variant         = isset($attributes['variant']) && $attributes['variant'] === 'journal-tabs' ? 'journal-tabs' : 'default';
$show_breadcrumb = !isset($attributes['showBreadcrumb']) || (bool) $attributes['showBreadcrumb'];

if (!empty($attributes['title'])) {
    $title = (string) $attributes['title'];
} elseif (is_singular()) {
    $title = (string) get_the_title();
} elseif (is_category() || is_tax() || is_tag()) {
    $title = (string) single_term_title('', false);
} else {
    $title = wp_strip_all_tags((string) get_the_archive_title());
}
$title = trim($title);

$title_italic = isset($attributes['titleItalic']) ? trim((string) $attributes['titleItalic']) : '';
$title_font   = isset($attributes['titleFont']) ? sanitize_key((string) $attributes['titleFont']) : '';
$lead         = isset($attributes['lead']) ? trim((string) $attributes['lead']) : '';

$font_stack  = ($title_font !== '' && function_exists('laca_display_font_stack')) ? laca_display_font_stack($title_font) : '';
$font_weight = ($font_stack !== '' && function_exists('laca_display_font_weight')) ? laca_display_font_weight($title_font) : 0;
$font_thin   = ($font_stack !== '' && function_exists('laca_display_font_is_thin')) ? laca_display_font_is_thin($title_font) : false;

$fallback_css = ($font_stack !== '' && function_exists('laca_display_font_inline_fallback'))
    ? laca_display_font_inline_fallback([$title_font])
    : '';

$title_classes = ['page-intro__title'];
$title_style   = '';
if ($font_stack !== '') {
    $title_classes[] = 'has-laca-font';
    if ($font_thin) {
        $title_classes[] = 'has-laca-font--thin';
    }
    $title_style = sprintf(' style="--laca-font:%s;--laca-font-weight:%d;"', esc_attr($font_stack), $font_weight);
}

$anchors = !empty($attributes['anchors']) && is_array($attributes['anchors']) ? $attributes['anchors'] : [];
$tabs    = !empty($attributes['tabs']) && is_array($attributes['tabs']) ? $attributes['tabs'] : [];

$valid_anchors = [];
foreach ($anchors as $item) {
    if (!is_array($item)) {
        continue;
    }
    $label = trim((string) ($item['label'] ?? ''));
    $href  = trim((string) ($item['href'] ?? ''));
    if ($label !== '' && $href !== '') {
        $valid_anchors[] = [
            'label' => $label,
            'href'  => $href,
        ];
    }
}

$valid_tabs       = [];
$has_active_tab   = false;
$active_tab_label = '';
foreach ($tabs as $tab) {
    if (!is_array($tab)) {
        continue;
    }
    $label  = trim((string) ($tab['label'] ?? ''));
    $href   = trim((string) ($tab['href'] ?? ''));
    $active = !empty($tab['active']) && !$has_active_tab;
    if ($label !== '') {
        if ($active) {
            $has_active_tab   = true;
            $active_tab_label = $label;
        }
        $valid_tabs[] = [
            'label'  => $label,
            'href'   => $href !== '' ? $href : '#',
            'active' => $active,
        ];
    }
}

// Sub-category view: active notebook tab differs from current term title.
$is_sub_term_view = $has_active_tab
    && $title !== ''
    && (function_exists('mb_strtolower')
        ? mb_strtolower($title, 'UTF-8') !== mb_strtolower($active_tab_label, 'UTF-8')
        : strtolower($title) !== strtolower($active_tab_label));

$classes = ['ed-section', 'block-page-intro', 'block-page-intro--' . $variant];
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

<?php echo $fallback_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted font-face style ?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <?php if ($show_breadcrumb) :
            $bc_html = function_exists('laca_seo_get_breadcrumbs') ? trim((string) laca_seo_get_breadcrumbs()) : '';
            if ($bc_html !== '') :
        ?>
                <div class="page-intro__breadcrumb ed-meta">
                    <?php echo wp_kses_post($bc_html); ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($variant === 'journal-tabs' && !empty($valid_tabs)) : ?>
            <?php if ($is_sub_term_view) : ?>
                <h1 class="screen-reader-text" tabindex="-1">
                    <?php
                    /* translators: 1: sub-category name, 2: notebook name */
                    echo esc_html(sprintf(__('%1$s — %2$s', 'laca'), $title, $active_tab_label));
                    ?>
                </h1>
            <?php elseif (!$has_active_tab && $title !== '') : ?>
                <h1 class="<?php echo esc_attr(implode(' ', $title_classes)); ?>"<?php echo $title_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> tabindex="-1">
                    <span class="page-intro__title-main"><?php echo esc_html($title); ?></span>
                </h1>
            <?php endif; ?>

            <nav class="page-intro__tabs" aria-label="<?php esc_attr_e('Chuyển cuốn sổ ghi chép', 'laca'); ?>">
                <?php foreach ($valid_tabs as $tab) : ?>
                    <?php if ($tab['active'] && !$is_sub_term_view) : ?>
                        <h1 class="page-intro__tab page-intro__tab--active" tabindex="-1"><?php echo esc_html($tab['label']); ?></h1>
                    <?php elseif ($tab['active'] && $is_sub_term_view) : ?>
                        <a class="page-intro__tab page-intro__tab--active" href="<?php echo esc_url($tab['href']); ?>" aria-current="true" data-ed-nav="tab">
                            <?php echo esc_html($tab['label']); ?>
                        </a>
                    <?php else : ?>
                        <a class="page-intro__tab" href="<?php echo esc_url($tab['href']); ?>" data-ed-nav="tab">
                            <?php echo esc_html($tab['label']); ?>
                        </a>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        <?php elseif ($title !== '') : ?>
            <h1 class="<?php echo esc_attr(implode(' ', $title_classes)); ?>"<?php echo $title_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> tabindex="-1">
                <span class="page-intro__title-main"><?php echo esc_html($title); ?></span>
                <?php if ($title_italic !== '') : ?>
                    <em class="page-intro__title-italic"><?php echo esc_html($title_italic); ?></em>
                <?php endif; ?>
            </h1>
        <?php endif; ?>

        <?php if ($lead !== '') : ?>
            <p class="page-intro__lead"><?php echo wp_kses_post($lead); ?></p>
        <?php endif; ?>
    </div>

    <?php if ($variant === 'default' && !empty($valid_anchors)) : ?>
        <div class="page-intro__anchors-bar">
            <div class="ed-wrap">
                <nav class="page-intro__anchors" aria-label="<?php esc_attr_e('Mục lục nhanh', 'laca'); ?>">
                    <?php foreach ($valid_anchors as $item) : ?>
                        <a class="ed-chip" href="<?php echo esc_url($item['href']); ?>">
                            <?php echo esc_html($item['label']); ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
        </div>
    <?php endif; ?>
</section>
