<?php
/**
 * App Layout: layouts/app.php
 *
 * Snippets Archive Template (`/snippets/` — HUB-IDEAS-38 B2).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wp_query;

$archive_url = (string) get_post_type_archive_link('snippet');
$active_tag  = isset($_GET['snippet_tag']) ? sanitize_title((string) wp_unslash($_GET['snippet_tag'])) : '';
$search_q    = isset($_GET['q']) ? sanitize_text_field((string) wp_unslash($_GET['q'])) : '';
$paged       = max(1, (int) get_query_var('paged'));

$tags = get_terms([
    'taxonomy'   => 'snippet_tag',
    'hide_empty' => false,
]);
if (!is_array($tags)) {
    $tags = [];
}

$bc_html = function_exists('laca_seo_get_breadcrumbs') ? trim((string) laca_seo_get_breadcrumbs()) : '';
?>
<div class="ed-snippets-archive">
    <header class="ed-snippets-archive__hero">
        <div class="ed-wrap">
            <?php if ($bc_html !== '') : ?>
                <div class="ed-snippets-archive__bc ed-meta"><?php echo wp_kses_post($bc_html); ?></div>
            <?php endif; ?>
            <p class="ed-eyebrow"><?php esc_html_e('Kho đoạn mã ngắn', 'laca'); ?></p>
            <h1 class="ed-h1"><?php esc_html_e('Snippets', 'laca'); ?></h1>
            <p class="ed-lead ed-snippets-archive__lead"><?php esc_html_e('Các đoạn mã nhỏ dùng hằng ngày cho WordPress, WooCommerce, bảo mật và hiệu năng — sao chép dùng ngay.', 'laca'); ?></p>
        </div>
    </header>

    <section class="ed-archive-toolbar">
        <div class="ed-wrap">
            <div class="ed-archive-toolbar__inner">
                <nav class="ed-archive-toolbar__chips" aria-label="<?php esc_attr_e('Lọc snippet theo thẻ', 'laca'); ?>">
                    <a
                        class="ed-chip<?php echo $active_tag === '' ? ' is-active' : ''; ?>"
                        href="<?php echo esc_url($archive_url); ?>"
                        <?php echo $active_tag === '' ? 'aria-current="page"' : ''; ?>
                    >
                        <?php esc_html_e('Tất cả', 'laca'); ?>
                    </a>
                    <?php foreach ($tags as $tag) :
                        if (!$tag instanceof \WP_Term) {
                            continue;
                        }
                        $is_active = ($active_tag === $tag->slug);
                        $href      = add_query_arg('snippet_tag', $tag->slug, $archive_url);
                    ?>
                        <a
                            class="ed-chip<?php echo $is_active ? ' is-active' : ''; ?>"
                            href="<?php echo esc_url($href); ?>"
                            <?php echo $is_active ? 'aria-current="page"' : ''; ?>
                        >
                            <?php echo esc_html($tag->name); ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <form class="ed-snippets-search" method="get" action="<?php echo esc_url($archive_url); ?>" role="search">
                    <?php if ($active_tag !== '') : ?>
                        <input type="hidden" name="snippet_tag" value="<?php echo esc_attr($active_tag); ?>" />
                    <?php endif; ?>
                    <label class="screen-reader-text" for="laca-snippet-q"><?php esc_html_e('Tìm snippet', 'laca'); ?></label>
                    <input
                        id="laca-snippet-q"
                        type="search"
                        name="q"
                        class="ed-snippets-search__input"
                        value="<?php echo esc_attr($search_q); ?>"
                        placeholder="<?php esc_attr_e('Tìm nhanh đoạn mã…', 'laca'); ?>"
                    />
                    <button type="submit" class="ed-btn ed-btn--secondary ed-snippets-search__btn"><?php esc_html_e('Tìm', 'laca'); ?></button>
                </form>
            </div>
        </div>
    </section>

    <section class="ed-section ed-snippets-archive__body">
        <div class="ed-wrap">
            <?php if (have_posts()) :
                update_post_caches($GLOBALS['wp_query']->posts, 'snippet', true, true);
                update_object_term_cache(wp_list_pluck($GLOBALS['wp_query']->posts, 'ID'), 'snippet');
            ?>
                <div class="ed-snippets-grid">
                    <?php while (have_posts()) :
                        the_post();
                        $sid   = (int) get_the_ID();
                        $stags = get_the_terms($sid, 'snippet_tag');
                        $lang  = trim((string) get_post_meta($sid, '_snippet_language', true));
                        $desc  = trim(wp_strip_all_tags((string) get_the_excerpt($sid)));
                    ?>
                        <article class="ed-snippet-card">
                            <div class="ed-snippet-card__meta ed-meta">
                                <?php if (is_array($stags) && !empty($stags)) : ?>
                                    <span><?php echo esc_html($stags[0]->name); ?></span>
                                <?php endif; ?>
                                <?php if ($lang !== '') : ?>
                                    <?php if (is_array($stags) && !empty($stags)) : ?><span aria-hidden="true"> · </span><?php endif; ?>
                                    <span><?php echo esc_html($lang); ?></span>
                                <?php endif; ?>
                            </div>
                            <h2 class="ed-h3 ed-snippet-card__title">
                                <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                            </h2>
                            <?php if ($desc !== '') : ?>
                                <p class="ed-snippet-card__desc"><?php echo esc_html(wp_trim_words($desc, 22, '…')); ?></p>
                            <?php endif; ?>
                        </article>
                    <?php endwhile;
                    wp_reset_postdata(); ?>
                </div>

                <?php if (function_exists('laca_ed_pagination')) : ?>
                    <?php echo laca_ed_pagination($wp_query, $paged); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php endif; ?>
            <?php else : ?>
                <p class="ed-caption"><?php esc_html_e('Không tìm thấy snippet phù hợp.', 'laca'); ?></p>
            <?php endif; ?>
        </div>
    </section>
</div>
