<?php

namespace App\Features\LacaSeo\Frontend\Paper;

use App\Features\LacaSeo\Core\Settings;
use App\Features\LacaSeo\Core\Variables;

defined('ABSPATH') || exit;

class Blog implements IPaper
{
    private function getPostsPage(): ?\WP_Post
    {
        if (!is_home() || 'page' !== get_option('show_on_front')) {
            return null;
        }

        $postsPageId = (int) get_option('page_for_posts');
        if ($postsPageId <= 0) {
            return null;
        }

        if (function_exists('pll_get_post')) {
            $translatedId = (int) pll_get_post($postsPageId);
            if ($translatedId > 0) {
                $postsPageId = $translatedId;
            }
        }

        $post = get_post($postsPageId);
        return ($post instanceof \WP_Post) ? $post : null;
    }

    public function title(): string
    {
        $postsPage = $this->getPostsPage();
        if ($postsPage) {
            $meta = (string) get_post_meta($postsPage->ID, '_laca_seo_title', true);
            if ($meta !== '') {
                return Variables::replace($meta, $postsPage);
            }

            return Variables::replace('%title% %page% %sep% %sitename%', $postsPage);
        }

        return Paper::get_from_options('homepage_title', [], '%sitename% %page% %sep% %sitedesc%');
    }

    public function description(): string
    {
        $postsPage = $this->getPostsPage();
        if ($postsPage) {
            $meta = (string) get_post_meta($postsPage->ID, '_laca_seo_description', true);
            if ($meta !== '') {
                return Variables::replace($meta, $postsPage);
            }
            if (!empty($postsPage->post_excerpt) && !post_password_required($postsPage->ID)) {
                return wp_strip_all_tags($postsPage->post_excerpt);
            }
            return '';
        }

        return Paper::get_from_options('homepage_description', [], get_bloginfo('description'));
    }

    public function robots(): array
    {
        $robots = [];

        if (Settings::get('titles.homepage_custom_robots', 'off') === 'on') {
            $robots = Paper::robots_combine((array) Settings::get('titles.homepage_robots', []));
        }

        if (is_paged() && Settings::get('titles.noindex_paginated_pages', 'off') === 'on') {
            $robots['index'] = 'noindex';
        }

        return $robots;
    }

    public function advanced_robots(): array
    {
        if (Settings::get('titles.homepage_custom_robots', 'off') !== 'on') {
            return [];
        }

        return Paper::advanced_robots_combine((array) Settings::get('titles.homepage_advanced_robots', []));
    }

    public function canonical(): array
    {
        $canonical = home_url();
        $postsPage = $this->getPostsPage();
        if ($postsPage) {
            $override = (string) get_post_meta($postsPage->ID, '_laca_seo_canonical_url', true);
            $canonical = $override !== '' ? $override : (string) get_permalink($postsPage->ID);
        }

        return ['canonical' => $canonical];
    }

    public function keywords(): string
    {
        $postsPage = $this->getPostsPage();
        if ($postsPage) {
            return (string) get_post_meta($postsPage->ID, '_laca_seo_focus_keyword', true);
        }
        return '';
    }
}
