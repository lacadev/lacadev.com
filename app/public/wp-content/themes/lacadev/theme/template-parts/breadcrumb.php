<?php
/**
 * Shared Editorial Breadcrumb Partial.
 *
 * Renders Be Vietnam Pro 12px muted breadcrumb separated by `/`, aligned inside `.ed-wrap`.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$bc_html = '';
if (function_exists('laca_seo_get_breadcrumbs')) {
    $bc_html = trim((string) laca_seo_get_breadcrumbs(['separator' => '/']));
} elseif (function_exists('rank_math_get_breadcrumbs')) {
    $bc_html = trim((string) rank_math_get_breadcrumbs(['separator' => '/']));
}

if ($bc_html === '') {
    $current_title = function_exists('getPageTitle') ? trim((string) getPageTitle()) : trim((string) get_the_title());
    if ($current_title !== '') {
        $bc_html = '<nav aria-label="' . esc_attr__('Đường dẫn trang', 'laca') . '" class="laca-seo-breadcrumb"><p>'
            . '<a href="' . esc_url(home_url('/')) . '">' . esc_html__('Trang chủ', 'laca') . '</a>'
            . '<span class="separator" aria-hidden="true"> / </span>'
            . '<span class="last" aria-current="page">' . esc_html($current_title) . '</span>'
            . '</p></nav>';
    }
}

if ($bc_html === '') {
    return;
}
?>
<div class="breadcumb ed-breadcrumb-bar">
	<div class="ed-wrap">
		<div class="ed-breadcrumb ed-meta">
			<?php echo wp_kses_post($bc_html); ?>
		</div>
	</div>
</div>
