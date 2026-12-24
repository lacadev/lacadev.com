<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Theme header partial.
 *
 * @link    https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package WPEmergeTheme
 */
?>

<!DOCTYPE html>
<html <?php language_attributes(); ?> data-theme="light">

<head>
	<meta http-equiv="Content-Type" content="<?php bloginfo('html_type'); ?>; charset=<?php bloginfo('charset'); ?>" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0">
	<link rel="profile" href="http://gmpg.org/xfn/11" />
	<link rel="pingback" href="<?php bloginfo('pingback_url'); ?>" />
	<?php wp_head(); ?>

	<link rel="apple-touch-icon" sizes="57x57" href="<?php theAsset('favicon/apple-icon-57x57.png'); ?>">
	<link rel="apple-touch-icon" sizes="60x60" href="<?php theAsset('favicon/apple-icon-60x60.png'); ?>">
	<link rel="apple-touch-icon" sizes="72x72" href="<?php theAsset('favicon/apple-icon-72x72.png'); ?>">
	<link rel="apple-touch-icon" sizes="76x76" href="<?php theAsset('favicon/apple-icon-76x76.png'); ?>">
	<link rel="apple-touch-icon" sizes="114x114" href="<?php theAsset('favicon/apple-icon-114x114.png'); ?>">
	<link rel="apple-touch-icon" sizes="120x120" href="<?php theAsset('favicon/apple-icon-120x120.png'); ?>">
	<link rel="apple-touch-icon" sizes="144x144" href="<?php theAsset('favicon/apple-icon-144x144.png'); ?>">
	<link rel="apple-touch-icon" sizes="152x152" href="<?php theAsset('favicon/apple-icon-152x152.png'); ?>">
	<link rel="apple-touch-icon" sizes="180x180" href="<?php theAsset('favicon/apple-icon-180x180.png'); ?>">
	<link rel="icon" type="image/png" sizes="192x192" href="<?php theAsset('favicon/android-icon-192x192.png'); ?>">
	<link rel="icon" type="image/png" sizes="32x32" href="<?php theAsset('favicon/favicon-32x32.png'); ?>">
	<link rel="icon" type="image/png" sizes="96x96" href="<?php theAsset('favicon/favicon-96x96.png'); ?>">
	<link rel="icon" type="image/png" sizes="16x16" href="<?php theAsset('favicon/favicon-16x16.png'); ?>">
	<link rel="manifest" href="<?php theAsset('favicon/manifest.json'); ?>">
	<meta name="msapplication-TileColor" content="#ffffff">
	<meta name="msapplication-TileImage" content="<?php theAsset('favicon/ms-icon-144x144.png'); ?>">
    <meta name="theme-color" content="#ffffff">
    <?php
    $critical_css_path = lacaDistDir('styles/critical.css');
    if (file_exists($critical_css_path)) {
        echo '<style id="critical-css">' . file_get_contents($critical_css_path) . '</style>';
    }
    $laca_colors = laca_theme_colors();
    ?>
    <style>
        :root {
            /* Theme colors */
            --primary-color: <?php echo esc_html($laca_colors['primary']); ?>;
            --secondary-color: <?php echo esc_html($laca_colors['secondary']); ?>;
            --bg-color: <?php echo esc_html($laca_colors['bg']); ?>;

            --primary-color-dark: <?php echo esc_html($laca_colors['primary_dark']); ?>;
            --secondary-color-dark: <?php echo esc_html($laca_colors['secondary_dark']); ?>;
            --bg-color-dark: <?php echo esc_html($laca_colors['bg_dark']); ?>;
        }

        html[data-theme="dark"] {
            --primary-color: <?php echo esc_html($laca_colors['primary_dark']); ?>;
            --secondary-color: <?php echo esc_html($laca_colors['secondary_dark']); ?>;
            --bg-color: <?php echo esc_html($laca_colors['bg_dark']); ?>;

            --primary-color-dark: <?php echo esc_html($laca_colors['primary']); ?>;
            --secondary-color-dark: <?php echo esc_html($laca_colors['secondary']); ?>;
            --bg-color-dark: <?php echo esc_html($laca_colors['bg']); ?>;
        }

        html:not([data-theme="dark"]) .header__logo-img--dark,
        html[data-theme="dark"] .header__logo-img--light {
            display: none;
        }
    </style>
</head>

<body <?php body_class(); ?>>
    <?php
    app_shim_wp_body_open();
    ?>

    <div class="page-loader">
        <div class="text-loader">
            <div class="right">
                <h4 class="randoms">MINIMAL</h4>
                <h2 class="randoms">LA CÀ DEV</h2>
                <h4 class="randoms">WORDPRESS</h4>
                <h4 class="randoms">BLOG</h4>
                <h4 class="randoms">TRAVELLING</h4>
            </div>
            <div class="left">
                <h4 class="randoms">WORDPRESS</h4>
                <h2 class="randoms">LA CÀ DEV</h2>
                <h4 class="randoms">CLEAN</h4>
                <h4 class="randoms">BLOG</h4>
                <h4 class="randoms">TRAVELLING</h4>
            </div>
        </div>
    </div>

    <!-- Custom Mouse Cursor -->
    <div class="mouse-cursor cursor-outer"></div>
    <div class="mouse-cursor cursor-inner">
        <svg class="cursor-arrow" width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M7 17L17 7M17 7H7M17 7V17" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </div>

	<!-- Skip to content link for accessibility -->
	<a class="skip-link screen-reader-text" href="#main_content">
		<?php esc_html_e('Bỏ qua đến nội dung chính', 'laca'); ?>
	</a>

	<?php
	$has_editorial_h1 = false;
	if (is_front_page() && is_page() && function_exists('has_block')) {
		$front_id = get_queried_object_id();
		$has_editorial_h1 = $front_id > 0 && (
			has_block('lacadev/hero-editorial-block', $front_id) ||
			has_block('lacadev/page-intro-block', $front_id)
		);
	}
	if ((is_home() || is_front_page()) && !$has_editorial_h1) :
		echo '<h1 class="site-name screen-reader-text">' . esc_html(get_bloginfo('name')) . '</h1>';
	endif;
	?>

	<div class="wrapper">
        <?php if (!is_404()) :
            $logo_data   = function_exists('laca_ed_logo_data') ? laca_ed_logo_data() : ['light_url' => '', 'dark_url' => '', 'width' => 130, 'height' => 44];
            $contact_url = function_exists('laca_ed_contact_url') ? laca_ed_contact_url() : '';
            $site_name   = get_bloginfo('name');
        ?>
		<header class="header" id="header">
			<div class="ed-wrap">
                <div class="header__inner">
                    <!-- Logo -->
                    <div class="header__logo">
                        <a href="<?php echo esc_url(home_url('/')); ?>" class="header__logo-link" aria-label="<?php echo esc_attr($site_name); ?>">
                            <?php if (!empty($logo_data['light_url'])) : ?>
                                <img
                                    src="<?php echo esc_url($logo_data['light_url']); ?>"
                                    class="header__logo-img header__logo-img--light"
                                    width="<?php echo esc_attr((string) $logo_data['width']); ?>"
                                    height="<?php echo esc_attr((string) $logo_data['height']); ?>"
                                    loading="lazy"
                                    decoding="async"
                                    alt="<?php echo esc_attr($site_name); ?>"
                                >
                            <?php endif; ?>
                            <?php if (!empty($logo_data['dark_url'])) : ?>
                                <img
                                    src="<?php echo esc_url($logo_data['dark_url']); ?>"
                                    class="header__logo-img header__logo-img--dark"
                                    width="<?php echo esc_attr((string) $logo_data['width']); ?>"
                                    height="<?php echo esc_attr((string) $logo_data['height']); ?>"
                                    loading="lazy"
                                    decoding="async"
                                    alt="<?php echo esc_attr($site_name); ?>"
                                >
                            <?php endif; ?>
                        </a>
                    </div>

                    <!-- Main menu -->
                    <div class="header__menu-desktop">
                        <?php
                        echo '<nav class="header__nav" aria-label="' . esc_attr__('Menu chính', 'laca') . '">';
                            wp_nav_menu([
                                'theme_location' => 'main-menu',
                                'menu_class'     => 'header__menu-list',
                                'container'      => false,
                                'fallback_cb'    => false,
                                'items_wrap'     => '<ul class="%2$s">%3$s</ul>',
                                'walker'         => new Laca_Menu_Walker(),
                            ]);
                        echo '</nav>';
                        ?>
                    </div>

                    <div class="header__actions">
                        <!-- multi language -->
                        <?php theLanguageSwitcher(); ?>

                        <!-- dark mode -->
                        <div id="darkmode" class="header__darkmode">
                            <label class="header__darkmode-toggle">
                                <input class="header__darkmode-input" type="checkbox"
                                    aria-label="<?php esc_attr_e('Chuyển chế độ tối/sáng', 'laca'); ?>"
                                    role="switch"
                                    aria-checked="false"/>
                                <span class="header__darkmode-icon header__darkmode-icon--moon" aria-hidden="true">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="square" stroke-linejoin="miter" focusable="false">
                                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                                    </svg>
                                </span>
                                <span class="header__darkmode-icon header__darkmode-icon--sun" aria-hidden="true">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="square" stroke-linejoin="miter" focusable="false">
                                        <circle cx="12" cy="12" r="4"></circle>
                                        <line x1="12" y1="2" x2="12" y2="5"></line>
                                        <line x1="12" y1="19" x2="12" y2="22"></line>
                                        <line x1="4.93" y1="4.93" x2="7.05" y2="7.05"></line>
                                        <line x1="16.95" y1="16.95" x2="19.07" y2="19.07"></line>
                                        <line x1="2" y1="12" x2="5" y2="12"></line>
                                        <line x1="19" y1="12" x2="22" y2="12"></line>
                                        <line x1="4.93" y1="19.07" x2="7.05" y2="16.95"></line>
                                        <line x1="16.95" y1="7.05" x2="19.07" y2="4.93"></line>
                                    </svg>
                                </span>
                            </label>
                        </div>

                        <!-- WooCommerce Cart Icon (hidden on coming-soon for logged-out visitors) -->
                        <?php
                        if (function_exists('laca_ed_header_cart_markup')) {
                            echo laca_ed_header_cart_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside helper
                        }
                        ?>

                        <!-- Editorial primary CTA -->
                        <?php if ($contact_url !== '') : ?>
                            <a href="<?php echo esc_url($contact_url); ?>" class="header__cta ed-btn ed-btn--secondary ed-btn--sm">
                                <?php esc_html_e('Bắt đầu dự án', 'laca'); ?>
                            </a>
                        <?php endif; ?>

                        <!-- Mobile menu trigger -->
                        <div class="header__menu-mobile">
                            <button
                                type="button"
                                class="header__hamburger"
                                id="btn-hamburger"
                                aria-expanded="false"
                                aria-controls="header-mobile-menu"
                                aria-label="<?php esc_attr_e('Mở menu điều hướng', 'laca'); ?>"
                                data-label-open="<?php esc_attr_e('Mở menu điều hướng', 'laca'); ?>"
                                data-label-close="<?php esc_attr_e('Đóng menu điều hướng', 'laca'); ?>"
                            >
                                <span class="header__hamburger-icon" aria-hidden="true">
                                    <span></span>
                                    <span></span>
                                    <span></span>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
			</div>

            <!-- Mobile Overlay Menu -->
            <div class="header__overlay" id="header-mobile-menu" aria-hidden="true">
                <div class="header__overlay-bg" aria-hidden="true"></div>
                <div class="header__overlay-inner">
                    <div class="ed-wrap">
                        <?php theLanguageSwitcher(); ?>
                        <div class="header__overlay-label"><?php esc_html_e('ĐIỀU HƯỚNG', 'laca'); ?></div>
                        <?php
                        echo '<nav class="header__overlay-nav" aria-label="' . esc_attr__('Menu di động', 'laca') . '">';
                            wp_nav_menu([
                                'theme_location' => 'main-menu',
                                'menu_class'     => 'header__overlay-menu-list',
                                'container'      => false,
                                'fallback_cb'    => false,
                                'items_wrap'     => '<ul class="%2$s">%3$s</ul>',
                                'walker'         => new Laca_Menu_Walker(),
                            ]);
                        echo '</nav>';
                        ?>

                        <?php if ($contact_url !== '') : ?>
                            <div class="header__overlay-cta">
                                <a href="<?php echo esc_url($contact_url); ?>" class="ed-btn ed-btn--dark">
                                    <?php esc_html_e('Bắt đầu dự án', 'laca'); ?>
                                </a>
                            </div>
                        <?php endif; ?>

                        <div class="header__overlay-footer">
                            <?php
                            $overlay_socials = [
                                'facebook'  => 'Facebook',
                                'instagram' => 'Instagram',
                                'linkedin'  => 'LinkedIn',
                                'youtube'   => 'YouTube',
                            ];
                            $overlay_social_links = [];
                            foreach ($overlay_socials as $social_key => $social_label) {
                                $social_url = getOption($social_key);
                                if (!$social_url) {
                                    continue;
                                }
                                $overlay_social_links[] = [
                                    'url'   => $social_url,
                                    'label' => $social_label,
                                ];
                            }
                            ?>
                            <?php if (!empty($overlay_social_links)) : ?>
                                <div class="header__overlay-socials">
                                    <?php foreach ($overlay_social_links as $social_item) : ?>
                                        <a href="<?php echo esc_url($social_item['url']); ?>" target="_blank" rel="nofollow noopener" class="header__overlay-social-link">
                                            <?php echo esc_html($social_item['label']); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
		</header>
        <?php endif; ?>

        <main id="main_content" tabindex="-1">
