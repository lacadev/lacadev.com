<?php
/**
 * Mini Journey Layout C ("Poster ảnh" — `poster`) for `journal-split-block` right column.
 *
 * Reuses `laca_journey_nav_terms`, `laca_journey_poster_strips`, and `laca_ed_post_card(..., 'journey-poster')`.
 * Renders a compact forest-green band (`--ed-j-forest-band`) with `<h4>` display title + up to 3 vertical strips
 * (falls back to 1 horizontal banner when fewer than 3 images), followed by `journey-poster` cards with circular km stamps.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$term     = ($args['term'] ?? null) instanceof \WP_Term ? $args['term'] : null;
$posts    = is_array($args['posts'] ?? null) ? array_values($args['posts']) : [];
$taxonomy = !empty($args['taxonomy']) ? sanitize_key((string) $args['taxonomy']) : 'category';

if (empty($posts)) {
    return;
}

$nav_terms = ($term instanceof \WP_Term && function_exists('laca_journey_nav_terms'))
    ? laca_journey_nav_terms($term)
    : [];

$all_strips = ($term instanceof \WP_Term && function_exists('laca_journey_poster_strips'))
    ? laca_journey_poster_strips($term, $posts, $nav_terms)
    : [];

$strips      = array_slice($all_strips, 0, 3);
$use_strips  = count($strips) >= 3;
$single_item = (!$use_strips && !empty($strips)) ? $strips[0] : null;
$band_title  = $term instanceof \WP_Term ? $term->name : __('Hành trình', 'laca');
?>

<div class="ed-jp-mini__band">
    <?php if ($use_strips) : ?>
        <div class="ed-jp-strips" style="--ed-jp-strip-cols: <?php echo esc_attr((string) count($strips)); ?>;">
            <?php foreach ($strips as $s_idx => $strip) :
                $img_attr = [
                    'alt'             => '',
                    'data-decorative' => '1',
                    'loading'         => 'lazy',
                    'decoding'        => 'async',
                ];
                $img_html = function_exists('getResponsiveImage')
                    ? getResponsiveImage((int) $strip['img_id'], 'mobile', $img_attr)
                    : wp_get_attachment_image((int) $strip['img_id'], 'medium', false, $img_attr);
                $offset_cls = ($s_idx % 2 === 1) ? ' is-offset' : '';
                $strip_url  = trim((string) ($strip['url'] ?? ''));
                ?>
                <?php if ($strip_url !== '') : ?>
                    <a class="ed-jp-strips__item<?php echo esc_attr($offset_cls); ?>" href="<?php echo esc_url($strip_url); ?>">
                        <span class="ed-media ed-jp-strips__media">
                            <?php echo $img_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage ?>
                        </span>
                        <?php if (!empty($strip['label'])) : ?>
                            <span class="ed-jp-strips__label"><?php echo esc_html((string) $strip['label']); ?></span>
                        <?php endif; ?>
                    </a>
                <?php else : ?>
                    <div class="ed-jp-strips__item<?php echo esc_attr($offset_cls); ?>">
                        <span class="ed-media ed-jp-strips__media">
                            <?php echo $img_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage ?>
                        </span>
                        <?php if (!empty($strip['label'])) : ?>
                            <span class="ed-jp-strips__label"><?php echo esc_html((string) $strip['label']); ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
    <?php elseif (is_array($single_item) && !empty($single_item['img_id'])) :
        $banner_attr = [
            'alt'             => '',
            'data-decorative' => '1',
            'loading'         => 'lazy',
            'decoding'        => 'async',
        ];
        $banner_img = function_exists('getResponsiveImage')
            ? getResponsiveImage((int) $single_item['img_id'], 'tablet', $banner_attr)
            : wp_get_attachment_image((int) $single_item['img_id'], 'medium_large', false, $banner_attr);
        ?>
        <div class="ed-jp-hero__banner">
            <div class="ed-media ed-jp-hero__banner-media">
                <?php echo $banner_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage ?>
            </div>
            <?php if (!empty($single_item['label'])) : ?>
                <span class="ed-jp-strips__label"><?php echo esc_html((string) $single_item['label']); ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <h4 class="ed-jp-mini__title"><?php echo esc_html($band_title); ?></h4>
</div>

<div class="ed-jp-grid">
    <?php foreach ($posts as $idx => $post_obj) :
        if (!$post_obj instanceof \WP_Post) {
            continue;
        }
        echo laca_ed_post_card((int) $post_obj->ID, 'journey-poster', [
            'heading_tag' => 'h4',
            'taxonomy'    => $taxonomy,
            'slot'        => $idx === 0 ? 'hero' : 'half',
            'image_size'  => $idx === 0 ? 'tablet' : 'mobile',
        ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper
    endforeach; ?>
</div>
