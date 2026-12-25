<?php
/**
 * Shared Notebook Archive Topbar (Breadcrumb left + 3 Notebook Tabs right).
 *
 * Used identically by Blog hub (`home.php`), `Ghi chép nghề` (craft), `Hành trình` (journey),
 * and post tag/author/date archives (`archive.php`). Supports optional `current_term` (`null`
 * for Blog / author / date pages with explicit `title`).
 *
 * @package WPEmergeTheme
 */

if (!defined('ABSPATH')) {
    exit;
}

$current_term = isset($args['current_term']) && $args['current_term'] instanceof \WP_Term ? $args['current_term'] : null;
$title        = isset($args['title']) ? trim((string) $args['title']) : ($current_term instanceof \WP_Term ? (string) $current_term->name : '');
$tabs         = isset($args['tabs']) && is_array($args['tabs']) ? $args['tabs'] : [];
$is_root      = !empty($args['is_root']);

if (!$current_term instanceof \WP_Term && $title === '' && empty($tabs)) {
    return;
}

$bc_html = function_exists('laca_seo_get_breadcrumbs') ? trim((string) laca_seo_get_breadcrumbs()) : '';
$home    = function_exists('pll_home_url') ? (string) pll_home_url() : home_url('/');
?>

<div class="ed-notebook-topbar">
    <div class="ed-wrap">
        <div class="ed-notebook-topbar__inner">
            <?php if ($bc_html !== '') : ?>
                <div class="ed-notebook-topbar__breadcrumb ed-meta">
                    <?php echo wp_kses_post($bc_html); ?>
                </div>
            <?php elseif ($title !== '') : ?>
                <nav class="ed-notebook-topbar__breadcrumb ed-meta" aria-label="<?php esc_attr_e('Đường dẫn trang', 'laca'); ?>">
                    <a href="<?php echo esc_url($home); ?>"><?php esc_html_e('Trang chủ', 'laca'); ?></a>
                    <span class="ed-notebook-topbar__bc-sep" aria-hidden="true">/</span>
                    <span aria-current="page"><?php echo esc_html($title); ?></span>
                </nav>
            <?php endif; ?>

            <?php if (!empty($tabs)) : ?>
                <nav class="ed-notebook-topbar__tabs" aria-label="<?php esc_attr_e('Chuyển cuốn sổ ghi chép', 'laca'); ?>">
                    <?php foreach ($tabs as $tab) :
                        $tab_label  = (string) ($tab['label'] ?? '');
                        $tab_href   = (string) ($tab['href'] ?? '');
                        $tab_active = !empty($tab['active']);
                        if ($tab_label === '' || $tab_href === '') {
                            continue;
                        }
                        ?>
                        <?php if ($tab_active && $is_root) : ?>
                            <span class="ed-notebook-topbar__tab is-active" aria-current="page">
                                <?php echo esc_html($tab_label); ?>
                            </span>
                        <?php elseif ($tab_active) : ?>
                            <a
                                class="ed-notebook-topbar__tab is-active"
                                href="<?php echo esc_url($tab_href); ?>"
                                aria-current="true"
                                data-ed-nav="tab"
                            >
                                <?php echo esc_html($tab_label); ?>
                            </a>
                        <?php else : ?>
                            <a
                                class="ed-notebook-topbar__tab"
                                href="<?php echo esc_url($tab_href); ?>"
                                data-ed-nav="tab"
                            >
                                <?php echo esc_html($tab_label); ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>
