<?php
/**
 * App Layout: layouts/app.php
 *
 * Editorial archive template for core `category` taxonomy (Ghi chép nghề & Hành trình).
 * Leaves `theme/archive.php` untouched for non-blog archives.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

get_template_part('template-parts/editorial-journal-archive');
