<?php
/**
 * Mini Journey Layout B ("Dọc đất nước" — `regions`) for `journal-split-block` right column.
 *
 * Reuses `laca_journey_nav_terms`, `laca_journey_term_cover`, and `laca_ed_post_card(..., 'journey-tile')`.
 * Direct child regions only (up to 4); if the term has no children, skips the region list and renders only the card grid.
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

$region_items = [];
if ($term instanceof \WP_Term && function_exists('laca_journey_nav_terms')) {
    $nav_terms = laca_journey_nav_terms($term);
    foreach ($nav_terms as $item) {
        $child_term = $item['term'] ?? null;
        if ($child_term instanceof \WP_Term && (int) $child_term->parent === (int) $term->term_id) {
            $region_items[] = $item;
        }
        if (count($region_items) >= 4) {
            break;
        }
    }
}
?>

<?php if (!empty($region_items)) : ?>
    <ol class="ed-jr-regions">
        <?php foreach ($region_items as $item) :
            $item_term  = $item['term'];
            $item_count = (int) ($item['count'] ?? 0);
            /* translators: %d: number of journey articles in a region */
            $count_text = sprintf(_n('%d bài', '%d bài', $item_count, 'laca'), $item_count);
            $cover_html = function_exists('laca_journey_term_cover')
                ? laca_journey_term_cover($item_term, 'mobile', ['loading' => 'lazy', 'decoding' => 'async'])
                : '';
            ?>
            <li class="ed-jr-regions__item">
                <span class="ed-jr-regions__dot" aria-hidden="true"></span>
                <a class="ed-jr-regions__link" href="<?php echo esc_url((string) $item['url']); ?>">
                    <span class="ed-jr-regions__thumb ed-media<?php echo $cover_html === '' ? ' ed-media--empty' : ''; ?>">
                        <?php if ($cover_html !== '') : ?>
                            <?php echo $cover_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in getResponsiveImage ?>
                        <?php else : ?>
                            <span><?php echo esc_html(mb_substr((string) $item['name'], 0, 1)); ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="ed-jr-regions__body">
                        <span class="ed-jr-regions__name"><?php echo esc_html((string) $item['name']); ?></span>
                        <span class="ed-jr-regions__meta"><?php echo esc_html($count_text); ?></span>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<div class="ed-jr-grid">
    <?php foreach ($posts as $post_obj) :
        if (!$post_obj instanceof \WP_Post) {
            continue;
        }
        echo laca_ed_post_card((int) $post_obj->ID, 'journey-tile', [
            'heading_tag' => 'h4',
            'taxonomy'    => $taxonomy,
            'image_size'  => 'mobile',
        ]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper
    endforeach; ?>
</div>
