<?php
/**
 * App Layout: layouts/app.php
 *
 * Editorial archive template for `blog_cat` taxonomy (ready if CPT `blog` is enabled later).
 * Reuses the shared `editorial-journal-archive` partial.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

get_template_part('template-parts/editorial-journal-archive');
