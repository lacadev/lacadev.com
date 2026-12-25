<?php
/**
 * Shared Notebook Search Form (Progressive Enhancement: works without JS + ARIA Combobox AJAX).
 *
 * Supports two scopes:
 * - Single notebook (`root_term` WP_Term): `data-root="<term_id>"`, non-JS hidden `cat=<term_id>`.
 * - All notebooks (`root => 'all'`): `data-root="all"`, non-JS searches all `post` articles (no `cat`).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$root_term    = isset($args['root_term']) && $args['root_term'] instanceof \WP_Term ? $args['root_term'] : null;
$is_all_scope = isset($args['root']) && (string) $args['root'] === 'all';
$post_type    = !empty($args['post_type']) ? sanitize_key((string) $args['post_type']) : 'post';

if (!$is_all_scope && !$root_term instanceof \WP_Term) {
    return;
}

$scope_label = !empty($args['scope_label'])
    ? trim((string) $args['scope_label'])
    : ($root_term instanceof \WP_Term ? (string) $root_term->name : __('Blog', 'laca'));

$data_root = $is_all_scope ? 'all' : (string) $root_term->term_id;

$search_id  = wp_unique_id('ed-ns-input-');
$listbox_id = wp_unique_id('ed-ns-list-');

$action_url   = function_exists('pll_home_url') ? (string) pll_home_url() : home_url('/');
$current_lang = function_exists('pll_current_language') ? (string) pll_current_language('slug') : '';
$endpoint_url = rest_url('laca/v1/notebook-search');

/* translators: %s: notebook or blog title (e.g. Blog, Ghi chép nghề, Hành trình) */
$placeholder = sprintf(__('Tìm trong %s…', 'laca'), $scope_label);
/* translators: %s: notebook or blog title */
$input_label = sprintf(__('Tìm kiếm trong %s', 'laca'), $scope_label);
?>

<div class="ed-archive-toolbar__search ed-notebook-search">
    <form
        role="search"
        method="get"
        class="ed-archive-search ed-notebook-search__form"
        action="<?php echo esc_url($action_url); ?>"
        data-notebook-search
        data-endpoint="<?php echo esc_url($endpoint_url); ?>"
        data-root="<?php echo esc_attr($data_root); ?>"
        data-lang="<?php echo esc_attr($current_lang); ?>"
        data-loading-text="<?php esc_attr_e('Đang tìm…', 'laca'); ?>"
        data-empty-text="<?php /* translators: %s: search keyword */ esc_attr_e('Không tìm thấy bài nào khớp “%s”.', 'laca'); ?>"
        data-error-text="<?php esc_attr_e('Không tải được gợi ý — nhấn Enter để tìm toàn trang.', 'laca'); ?>"
        data-more-text="<?php /* translators: %s: search keyword */ esc_attr_e('Xem tất cả kết quả cho “%s”', 'laca'); ?>"
        data-results-count-text="<?php /* translators: %d: number of matching articles */ esc_attr_e('Tìm thấy %d kết quả gợi ý.', 'laca'); ?>"
    >
        <label class="screen-reader-text" for="<?php echo esc_attr($search_id); ?>">
            <?php echo esc_html($input_label); ?>
        </label>
        <input
            type="search"
            id="<?php echo esc_attr($search_id); ?>"
            name="s"
            class="ed-archive-search__input ed-notebook-search__input"
            placeholder="<?php echo esc_attr($placeholder); ?>"
            value="<?php echo esc_attr(get_search_query()); ?>"
            autocomplete="off"
            role="combobox"
            aria-autocomplete="list"
            aria-expanded="false"
            aria-controls="<?php echo esc_attr($listbox_id); ?>"
        />
        <input type="hidden" name="post_type" value="<?php echo esc_attr($post_type); ?>" />
        <?php if (!$is_all_scope && $root_term instanceof \WP_Term) : ?>
            <input type="hidden" name="cat" value="<?php echo esc_attr((string) $root_term->term_id); ?>" />
        <?php endif; ?>
        <button type="submit" class="ed-archive-search__submit" aria-label="<?php echo esc_attr($input_label); ?>">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </button>

        <div class="ed-notebook-search__panel" data-ns-panel hidden>
            <div class="ed-notebook-search__status ed-caption" data-ns-status hidden></div>
            <ul
                id="<?php echo esc_attr($listbox_id); ?>"
                role="listbox"
                class="ed-notebook-search__list"
                aria-label="<?php esc_attr_e('Gợi ý tìm kiếm', 'laca'); ?>"
                data-ns-list
            ></ul>
            <a class="ed-notebook-search__more" href="#" data-ns-more hidden></a>
        </div>

        <div class="screen-reader-text" aria-live="polite" data-ns-live></div>
    </form>
</div>
