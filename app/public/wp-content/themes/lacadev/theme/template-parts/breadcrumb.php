<?php
/**
 * Shared Editorial Breadcrumb Partial.
 *
 * Renders Laca SEO breadcrumbs aligned inside `.ed-wrap`.
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$bc_html = function_exists('laca_seo_get_breadcrumbs')
    ? trim((string) laca_seo_get_breadcrumbs())
    : '';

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
