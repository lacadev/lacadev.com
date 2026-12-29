<?php
/**
 * Gear List / Uses Block Render Template (HUB-IDEAS-38 C4 & E2).
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

$raw_groups = !empty($attributes['groups']) && is_array($attributes['groups']) ? $attributes['groups'] : [];
$groups     = [];
foreach ($raw_groups as $g) {
    if (!is_array($g)) {
        continue;
    }
    $g_title = trim((string) ($g['title'] ?? ''));
    $g_items = [];
    foreach ((array) ($g['items'] ?? []) as $it) {
        if (!is_array($it)) {
            continue;
        }
        $name = trim((string) ($it['name'] ?? ''));
        if ($name === '') {
            continue;
        }
        $g_items[] = [
            'name'      => $name,
            'reason'    => trim((string) ($it['reason'] ?? '')),
            'url'       => !empty($it['url']) ? esc_url_raw((string) $it['url']) : '',
            'affiliate' => !empty($it['affiliate']),
            'imageId'   => !empty($it['imageId']) ? absint($it['imageId']) : 0,
            'imageUrl'  => !empty($it['imageUrl']) ? esc_url_raw((string) $it['imageUrl']) : '',
        ];
    }
    if (!empty($g_items)) {
        $groups[] = ['title' => $g_title, 'items' => $g_items];
    }
}

if (empty($groups)) {
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_posts')) {
        echo '<div class="ed-editor-notice">' . esc_html__('Thêm nhóm đồ dùng trong thanh cài đặt bên phải.', 'laca') . '</div>';
    }
    return;
}

$variant = isset($attributes['variant']) && in_array((string) $attributes['variant'], ['grid', 'list'], true)
    ? (string) $attributes['variant']
    : 'grid';
$surface = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true)
    ? (string) $attributes['surface']
    : 'default';
$eyebrow    = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title      = isset($attributes['title']) ? trim((string) $attributes['title']) : '';
$title_font = isset($attributes['titleFont']) ? sanitize_key((string) $attributes['titleFont']) : '';
$lead       = isset($attributes['lead']) ? trim((string) $attributes['lead']) : '';

$font_stack  = ($title_font !== '' && function_exists('laca_display_font_stack')) ? laca_display_font_stack($title_font) : '';
$font_weight = ($font_stack !== '' && function_exists('laca_display_font_weight')) ? laca_display_font_weight($title_font) : 0;
$font_thin   = ($font_stack !== '' && function_exists('laca_display_font_is_thin')) ? laca_display_font_is_thin($title_font) : false;

$fallback_css = ($font_stack !== '' && function_exists('laca_display_font_inline_fallback'))
    ? laca_display_font_inline_fallback([$title_font])
    : '';

$title_classes = ['ed-h2', 'gear-list__title'];
$title_style   = '';
if ($font_stack !== '') {
    $title_classes[] = 'has-laca-font';
    if ($font_thin) {
        $title_classes[] = 'has-laca-font--thin';
    }
    $title_style = sprintf(' style="--laca-font:%s;--laca-font-weight:%d;"', esc_attr($font_stack), $font_weight);
}

$classes = ['ed-section', 'block-gear-list', 'block-gear-list--' . $variant];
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
<?php echo $fallback_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted font-face style ?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="<?php echo esc_attr(implode(' ', $classes)); ?>">
    <div class="ed-wrap">
        <?php if ($eyebrow !== '' || $title !== '' || $lead !== '') : ?>
            <div class="gear-list__head">
                <?php if ($eyebrow !== '') : ?>
                    <p class="ed-eyebrow gear-list__eyebrow"><?php echo esc_html($eyebrow); ?></p>
                <?php endif; ?>
                <?php if ($title !== '') : ?>
                    <h2 class="<?php echo esc_attr(implode(' ', $title_classes)); ?>"<?php echo $title_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php echo esc_html($title); ?></h2>
                <?php endif; ?>
                <?php if ($lead !== '') : ?>
                    <p class="ed-lead gear-list__lead"><?php echo esc_html($lead); ?></p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="gear-list__groups">
            <?php foreach ($groups as $g) : ?>
                <div class="gear-list__group">
                    <?php if ($g['title'] !== '') : ?>
                        <div class="ed-section-head">
                            <h3 class="ed-h2 gear-list__group-title"><?php echo esc_html($g['title']); ?></h3>
                        </div>
                    <?php endif; ?>

                    <div class="gear-list__items gear-list__items--<?php echo esc_attr($variant); ?>">
                        <?php
                        $group_has_media = false;
                        if ($variant === 'grid') {
                            foreach ($g['items'] as $chk) {
                                if ($chk['imageId'] > 0 || $chk['imageUrl'] !== '') {
                                    $group_has_media = true;
                                    break;
                                }
                            }
                        }
                        foreach ($g['items'] as $it) :
                            $rel       = $it['affiliate'] ? 'sponsored nofollow noopener' : 'noopener noreferrer';
                            $media_img = '';
                            if ($variant === 'grid' && $group_has_media) {
                                if ($it['imageId'] > 0 && function_exists('getResponsiveImage')) {
                                    $media_img = trim((string) getResponsiveImage($it['imageId'], 'tablet', ['alt' => $it['name'], 'loading' => 'lazy', 'decoding' => 'async']));
                                } elseif ($it['imageUrl'] !== '') {
                                    $media_img = '<img src="' . esc_url($it['imageUrl']) . '" alt="' . esc_attr($it['name']) . '" loading="lazy" decoding="async" />';
                                }
                            }
                        ?>
                            <article class="gear-list__item">
                                <?php if ($variant === 'grid' && $group_has_media) : ?>
                                    <?php if ($media_img !== '') : ?>
                                        <div class="ed-media ed-media--4x3 gear-list__media">
                                            <?php echo $media_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                        </div>
                                    <?php else : ?>
                                        <div class="ed-media ed-media--empty ed-media--4x3 gear-list__media" aria-hidden="true"></div>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <div class="gear-list__body">
                                    <div class="gear-list__name-row">
                                        <h4 class="ed-h3 gear-list__name">
                                            <?php if ($it['url'] !== '') :
                                                $is_external = preg_match('#^https?://#i', $it['url']) && !str_starts_with($it['url'], home_url('/'));
                                            ?>
                                                <a href="<?php echo esc_url($it['url']); ?>"<?php echo $is_external ? ' target="_blank" rel="' . esc_attr($rel) . '"' : ''; ?>>
                                                    <?php echo esc_html($it['name']); ?>
                                                </a>
                                            <?php else : ?>
                                                <?php echo esc_html($it['name']); ?>
                                            <?php endif; ?>
                                        </h4>
                                        <?php if ($it['affiliate']) : ?>
                                            <span class="ed-meta gear-list__aff"><?php esc_html_e('Link tiếp thị', 'laca'); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($it['reason'] !== '') : ?>
                                        <p class="gear-list__reason"><?php echo esc_html($it['reason']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
