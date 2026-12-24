<?php
/**
 * Journey Archive Part — Pagination (reuses `laca_ed_pagination`).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$query = isset($args['wp_query']) && $args['wp_query'] instanceof \WP_Query
    ? $args['wp_query']
    : ($GLOBALS['wp_query'] ?? null);
$paged = isset($args['paged']) ? max(1, (int) $args['paged']) : max(1, (int) get_query_var('paged'));

if (!$query instanceof \WP_Query || !function_exists('laca_ed_pagination')) {
    return;
}

$markup = laca_ed_pagination($query, $paged, __('Phân trang hành trình', 'laca'));
if ($markup !== '') {
    echo $markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in helper
}
