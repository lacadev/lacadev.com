<?php
/**
 * Unified Editorial Page Header for standard pages and archives without `page-intro-block`.
 *
 * Renders left-aligned Oswald uppercase H1 inside `.ed-wrap` with a 1px bottom border.
 *
 * @package LacaDev
 */

if (!defined('ABSPATH')) {
    exit;
}

$title   = '';
$excerpt = '';

if (is_archive()) {
    if (is_post_type_archive()) {
        $title = post_type_archive_title('', false);
    } elseif (is_category()) {
        $title = single_cat_title('', false);
    } elseif (is_tag()) {
        $title = single_tag_title('', false);
    } else {
        $title = get_the_archive_title();
    }
    $excerpt = get_the_archive_description();
} elseif (is_home()) {
    $title         = single_post_title('', false);
    $posts_page_id = get_option('page_for_posts');
    if ($posts_page_id) {
        $excerpt = get_the_excerpt($posts_page_id);
    }
} else {
    $title = get_the_title();
    if (has_excerpt()) {
        $excerpt = get_the_excerpt();
    }
}

if (is_post_type_archive('service')) {
    $service_title = getOption('service_page_title');
    $service_desc  = getOption('service_page_description');
    if ($service_title) {
        $title = $service_title;
    }
    if ($service_desc) {
        $excerpt = $service_desc;
    }
}

if (is_post_type_archive('project')) {
    $project_title = getOption('project_page_title');
    $project_desc  = getOption('project_page_description');
    if ($project_title) {
        $title = $project_title;
    }
    if ($project_desc) {
        $excerpt = $project_desc;
    }
}
?>

<header class="page-hero ed-page-hero">
    <div class="ed-wrap">
        <div class="hero-content">
            <h1 class="page-title ed-h1"><?php echo esc_html(wp_strip_all_tags((string) $title)); ?></h1>
            <?php if ($excerpt) : ?>
                <div class="page-excerpt">
                    <?php echo wp_kses_post($excerpt); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>
