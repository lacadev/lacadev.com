<?php

namespace App\PostTypes;

use Carbon_Fields\Container\Container;
use Carbon_Fields\Field;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Custom Post Type: Snippet (`/snippets/`) + Taxonomy `snippet_tag` (HUB-IDEAS-38 B2).
 */
class Snippet extends \App\Abstracts\AbstractPostType
{
    public function __construct()
    {
        $this->showThumbnailOnList = false;
        $this->supports            = [
            'title',
            'editor',
            'excerpt',
        ];

        $this->menuIcon         = 'dashicons-editor-code';
        $this->post_type        = 'snippet';
        $this->singularName     = _x('Snippet', 'tên số ít snippet', 'laca');
        $this->pluralName       = __('Snippets', 'laca');
        $this->titlePlaceHolder = __('Tên đoạn mã snippet…', 'laca');
        $this->slug             = 'snippets';
        parent::__construct();

        add_action('init', [$this, 'registerSnippetTaxonomy'], 11);
        add_filter('pll_get_post_types', [$this, 'enablePolylangPostType'], 10, 2);
        add_filter('pll_get_taxonomies', [$this, 'enablePolylangTaxonomy'], 10, 2);
        add_action('pre_get_posts', [$this, 'filterArchiveQuery']);
    }

    public function registerSnippetTaxonomy(): void
    {
        register_taxonomy('snippet_tag', [$this->post_type], [
            'labels'            => [
                'name'          => __('Thẻ snippet', 'laca'),
                'singular_name' => __('Thẻ snippet', 'laca'),
                'all_items'     => __('Tất cả thẻ snippet', 'laca'),
                'add_new_item'  => __('Thêm thẻ snippet', 'laca'),
                'edit_item'     => __('Sửa thẻ snippet', 'laca'),
                'menu_name'     => __('Thẻ snippet', 'laca'),
            ],
            'public'            => true,
            'hierarchical'      => false,
            'show_ui'           => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'rewrite'           => [
                'slug'       => 'snippet-tag',
                'with_front' => false,
            ],
        ]);
    }

    /**
     * @param array<string, string> $postTypes
     * @return array<string, string>
     */
    public function enablePolylangPostType(array $postTypes, bool $isSettings = false): array
    {
        $postTypes[$this->post_type] = $this->post_type;
        return $postTypes;
    }

    /**
     * @param array<string, string> $taxonomies
     * @return array<string, string>
     */
    public function enablePolylangTaxonomy(array $taxonomies, bool $isSettings = false): array
    {
        $taxonomies['snippet_tag'] = 'snippet_tag';
        return $taxonomies;
    }

    public function filterArchiveQuery(\WP_Query $query): void
    {
        if (is_admin() || !$query->is_main_query() || !$query->is_post_type_archive($this->post_type)) {
            return;
        }

        $tag = isset($_GET['snippet_tag']) ? sanitize_title((string) wp_unslash($_GET['snippet_tag'])) : '';
        if ($tag !== '') {
            $query->set('tax_query', [
                [
                    'taxonomy' => 'snippet_tag',
                    'field'    => 'slug',
                    'terms'    => $tag,
                ],
            ]);
        }

        $q = isset($_GET['q']) ? sanitize_text_field((string) wp_unslash($_GET['q'])) : '';
        if ($q !== '') {
            $query->set('s', $q);
        }
    }

    public function metaFields()
    {
        Container::make('post_meta', __('Thông tin Snippet', 'laca'))
            ->where('post_type', '=', $this->post_type)
            ->add_fields([
                Field::make('text', 'snippet_language', __('Ngôn ngữ lập trình', 'laca'))
                    ->set_default_value('PHP')
                    ->set_width(50)
                    ->set_attribute('placeholder', 'PHP / JavaScript / CSS'),
                Field::make('text', 'snippet_runtime', __('Môi trường áp dụng', 'laca'))
                    ->set_default_value('WordPress')
                    ->set_width(50)
                    ->set_attribute('placeholder', 'WordPress / WooCommerce'),
            ]);
    }
}
