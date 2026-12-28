<?php
/**
 * Gutenberg Blocks Registration
 * 
 * Register ReactJS-based Gutenberg blocks
 * 
 * @package LacaDev
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('lacadev_normalize_block_name')) {
    /**
     * Normalize Gutenberg block name (namespace/block-name).
     */
    function lacadev_normalize_block_name($block_name)
    {
        $block_name = strtolower(trim((string) $block_name));
        return preg_replace('/[^a-z0-9_\-\/]/', '', $block_name);
    }
}

if (!function_exists('lacadev_read_block_metadata')) {
    /**
     * Parse block.json metadata.
     */
    function lacadev_read_block_metadata($block_json_path)
    {
        if (!file_exists($block_json_path)) {
            return [];
        }

        if (function_exists('wp_json_file_decode')) {
            $decoded = wp_json_file_decode($block_json_path, ['associative' => true]);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        $content = file_get_contents($block_json_path);
        if ($content === false || $content === '') {
            return [];
        }

        if (strncmp($content, "\xEF\xBB\xBF", 3) === 0) {
            $content = substr($content, 3);
        }

        $decoded = json_decode($content, true);
        return is_array($decoded) ? $decoded : [];
    }
}

if (!function_exists('lacadev_scan_block_relative_paths')) {
    /**
     * Quét 1 thư mục block-gutenberg, trả về relative path của từng block tìm được.
     *
     * @return string[]
     */
    function lacadev_scan_block_relative_paths(string $rootDir): array
    {
        if (!is_dir($rootDir)) {
            return [];
        }

        $relative_paths = [];
        $entries = scandir($rootDir);

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $entry_path = "{$rootDir}/{$entry}";
            if (!is_dir($entry_path)) {
                continue;
            }

            if (file_exists("{$entry_path}/block.json")) {
                $relative_paths[] = $entry;
                continue;
            }

            $sub_entries = scandir($entry_path);
            if (!is_array($sub_entries)) {
                continue;
            }

            foreach ($sub_entries as $sub_entry) {
                if ($sub_entry === '.' || $sub_entry === '..') {
                    continue;
                }

                $sub_entry_path = "{$entry_path}/{$sub_entry}";
                if (is_dir($sub_entry_path) && file_exists("{$sub_entry_path}/block.json")) {
                    $relative_paths[] = "{$entry}/{$sub_entry}";
                }
            }
        }

        return $relative_paths;
    }
}

if (!function_exists('lacadev_get_translatable_block_attrs')) {
    /**
     * Quét toàn bộ block.json để lấy map block_name => danh sách attribute có "translatable": true.
     *
     * @return array<string, string[]>
     */
    function lacadev_get_translatable_block_attrs(): array
    {
        static $map = null;
        if ($map !== null) {
            return $map;
        }

        $map = [];
        $roots = [];
        if (defined('APP_DIR')) {
            $roots[] = trailingslashit(APP_DIR) . 'block-gutenberg';
        }
        $childRoot = dirname(get_stylesheet_directory()) . '/block-gutenberg';
        if (!in_array($childRoot, $roots, true)) {
            $roots[] = $childRoot;
        }

        foreach ($roots as $root) {
            if (!is_dir($root)) {
                continue;
            }
            foreach (lacadev_scan_block_relative_paths($root) as $relPath) {
                $blockJson = "{$root}/{$relPath}/block.json";
                if (!file_exists($blockJson)) {
                    continue;
                }
                $metadata = lacadev_read_block_metadata($blockJson);
                $name = isset($metadata['name']) ? lacadev_normalize_block_name($metadata['name']) : '';
                if ($name === '' || empty($metadata['attributes']) || !is_array($metadata['attributes'])) {
                    continue;
                }
                $keys = [];
                foreach ($metadata['attributes'] as $attrKey => $attrDef) {
                    if (is_array($attrDef) && !empty($attrDef['translatable'])) {
                        $keys[] = $attrKey;
                    }
                }
                if ($keys) {
                    $map[$name] = $keys;
                }
            }
        }

        return $map;
    }
}

/**
 * Register Gutenberg blocks scripts and styles
 */
function lacadev_register_gutenberg_blocks_assets() {
    // Theme root is one level above `theme/` folder (see APP_DIR constant in `theme/functions.php`)
    if (!defined('APP_DIR')) {
        return;
    }

    // Legacy/global bundle (only used for blocks that don't have their own build folder)
    $asset_file = trailingslashit(APP_DIR) . 'dist/gutenberg/index.asset.php';
    
    if (!file_exists($asset_file)) {
        return;
    }
    
    $asset = require $asset_file;
    
    // URL root of theme (one level above `theme/`)
    $theme_root_uri = dirname(get_stylesheet_directory_uri());
    
    // Register block editor script
    wp_register_script(
        'lacadev-gutenberg-blocks',
        $theme_root_uri . '/dist/gutenberg/index.js',
        $asset['dependencies'],
        $asset['version'],
        false
    );
}
add_action('init', 'lacadev_register_gutenberg_blocks_assets', 5);

/**
 * Register all custom blocks
 */
function lacadev_register_custom_blocks() {
    // First, register assets
    lacadev_register_gutenberg_blocks_assets();
    
    // Get all block directories - use file path, not URL
    if (!defined('APP_DIR')) {
        return;
    }

    $blocks_dir = trailingslashit(APP_DIR) . 'block-gutenberg';
    $theme_root_uri = dirname(get_stylesheet_directory_uri());
    
    if (!is_dir($blocks_dir)) {
        return;
    }
    
    $blocks = scandir($blocks_dir);
    $registered_count = 0;
    
    foreach ($blocks as $block) {
        // Skip . and .. and index.js
        if ($block === '.' || $block === '..' || $block === 'index.js' || $block === 'debug.js') {
            continue;
        }
        
        $block_json = $blocks_dir . '/' . $block . '/block.json';
        
        if (file_exists($block_json)) {
            // Check if block has render.php for dynamic rendering
            $render_php = $blocks_dir . '/' . $block . '/render.php';
            
            // Check if block has a specific build folder (self-contained block)
            $has_individual_build = is_dir($blocks_dir . '/' . $block . '/build');
            
            $block_args = [];
            
            if ($has_individual_build) {
                $asset_file = $blocks_dir . '/' . $block . '/build/index.asset.php';
                $asset = [
                    'dependencies' => [],
                    'version' => null,
                ];

                if (file_exists($asset_file)) {
                    $asset = require $asset_file;
                }

                $editor_script_handle = 'lacadev-block-' . $block . '-editor';
                $editor_style_handle = 'lacadev-block-' . $block . '-editor';
                $style_handle = 'lacadev-block-' . $block;

                wp_register_script(
                    $editor_script_handle,
                    $theme_root_uri . '/block-gutenberg/' . $block . '/build/index.js',
                    $asset['dependencies'] ?? [],
                    $asset['version'] ?? null,
                    true
                );

                wp_register_style(
                    $editor_style_handle,
                    $theme_root_uri . '/block-gutenberg/' . $block . '/build/index.css',
                    [],
                    $asset['version'] ?? null
                );

                wp_register_style(
                    $style_handle,
                    $theme_root_uri . '/block-gutenberg/' . $block . '/build/style-index.css',
                    [],
                    $asset['version'] ?? null
                );

                $block_args['editor_script'] = $editor_script_handle;
                $block_args['editor_style'] = $editor_style_handle;
                $block_args['style'] = $style_handle;

                $view_js = $blocks_dir . '/' . $block . '/build/view.js';
                if (file_exists($view_js)) {
                    $view_asset_file = $blocks_dir . '/' . $block . '/build/view.asset.php';
                    $view_asset = file_exists($view_asset_file) ? require $view_asset_file : ['dependencies' => [], 'version' => null];
                    $view_script_handle = 'lacadev-block-' . $block . '-view';
                    wp_register_script(
                        $view_script_handle,
                        $theme_root_uri . '/block-gutenberg/' . $block . '/build/view.js',
                        $view_asset['dependencies'] ?? [],
                        $view_asset['version'] ?? null,
                        true
                    );
                    $block_args['view_script'] = $view_script_handle;
                }
            } else {
                // Backward compatibility for blocks that haven't been refactored
                $block_args['editor_script'] = 'lacadev-gutenberg-blocks';
            }
            
            // Add render callback if render.php exists
            if (file_exists($render_php)) {
                $block_args['render_callback'] = function($attributes, $content) use ($render_php) {
                    ob_start();
                    require $render_php;
                    return ob_get_clean();
                };
            }
            
            $result = register_block_type_from_metadata($block_json, $block_args);
            
            if ($result) {
                $registered_count++;
            }
        }
    }
    
}
add_action('init', 'lacadev_register_custom_blocks', 10);

/**
 * Register custom block category
 */
function lacadev_register_block_category($categories, $post) {
    $default_category = [
        'slug'  => 'lacadev-blocks',
        'title' => __('La Cà Blocks', 'laca'),
        'icon'  => 'admin-customizer',
    ];

    /**
     * Allow each project to override block category config.
     *
     * Example:
     * add_filter('lacadev_block_category_config', function ($config) {
     *     $config['title'] = __('PĐN Blocks', 'laca');
     *     return $config;
     * });
     */
    $category = apply_filters('lacadev_block_category_config', $default_category, $post);

    if (!is_array($category)) {
        $category = $default_category;
    }

    $category = wp_parse_args($category, $default_category);

    return array_merge(
        [
            $category,
        ],
        $categories
    );
}
add_filter('block_categories_all', 'lacadev_register_block_category', 10, 2);

/**
 * Register backward compatibility aliases for rank-math/* blocks when Rank Math is not active.
 */
function lacadev_register_rank_math_block_aliases(): void
{
    $registry = \WP_Block_Type_Registry::get_instance();

    // 1. FAQ block
    if (!$registry->is_registered('rank-math/faq-block')) {
        register_block_type('rank-math/faq-block', [
            'render_callback' => function ($attributes) {
                $file = trailingslashit(APP_DIR) . 'block-gutenberg/block-seo-faq/render.php';
                if (file_exists($file)) {
                    ob_start();
                    require $file;
                    return ob_get_clean();
                }
                return '';
            },
        ]);
    }

    // 2. HowTo block
    if (!$registry->is_registered('rank-math/howto-block')) {
        register_block_type('rank-math/howto-block', [
            'render_callback' => function ($attributes) {
                $file = trailingslashit(APP_DIR) . 'block-gutenberg/block-seo-howto/render.php';
                if (file_exists($file)) {
                    ob_start();
                    require $file;
                    return ob_get_clean();
                }
                return '';
            },
        ]);
    }

    // 3. TOC block
    if (!$registry->is_registered('rank-math/toc-block')) {
        register_block_type('rank-math/toc-block', [
            'render_callback' => function ($attributes) {
                $file = trailingslashit(APP_DIR) . 'block-gutenberg/block-seo-toc/render.php';
                if (file_exists($file)) {
                    ob_start();
                    require $file;
                    return ob_get_clean();
                }
                return '';
            },
        ]);
    }
}
add_action('init', 'lacadev_register_rank_math_block_aliases', 20);
