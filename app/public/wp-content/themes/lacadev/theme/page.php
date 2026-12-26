<?php
/**
 * App Layout: layouts/app.php
 *
 * This is the template that is used for displaying all pages by default.
 *
 * @link https://codex.wordpress.org/Template_Hierarchy
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$page_id         = (int) get_queried_object_id();
$has_about_intro = false;
if ($page_id > 0 && has_block('lacadev/about-split-block', $page_id)) {
    foreach (parse_blocks((string) get_post_field('post_content', $page_id)) as $block) {
        if (($block['blockName'] ?? '') === 'lacadev/about-split-block' && !empty($block['attrs']['asIntro'])) {
            $has_about_intro = true;
            break;
        }
    }
}
$has_editorial_intro = $page_id > 0 && (
    has_block('lacadev/page-intro-block', $page_id)
    || has_block('lacadev/hero-editorial-block', $page_id)
    || has_block('lacadev/profile-hero-block', $page_id)
    || $has_about_intro
);

if (!is_front_page() && is_page() && !$has_editorial_intro) :
    get_template_part('template-parts/breadcrumb');
endif;

if (is_front_page() || $has_editorial_intro) :
    the_content();
else :
    get_template_part('template-parts/page-hero');
    ?>
    <div class="wrapper-content ed-page-body">
        <div class="ed-wrap">
            <?php the_content(); ?>
        </div>
    </div>
    <?php
endif;
