<?php
/**
 * App Layout: layouts/app.php
 *
 * Delegates author archives to the unified editorial `archive.php` shell.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

require __DIR__ . '/archive.php';
