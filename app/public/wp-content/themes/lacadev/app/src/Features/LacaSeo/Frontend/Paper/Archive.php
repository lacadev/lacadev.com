<?php

namespace App\Features\LacaSeo\Frontend\Paper;

use App\Features\LacaSeo\Core\Settings;

defined('ABSPATH') || exit;

class Archive implements IPaper
{
    private function getQueriedPostType(): string
    {
        $pt = get_query_var('post_type');
        if (is_array($pt)) {
            return (string) reset($pt);
        }
        if (is_string($pt) && $pt !== '') {
            return $pt;
        }
        return 'post';
    }

    public function title(): string
    {
        $pt = $this->getQueriedPostType();
        return Paper::get_from_options("pt_{$pt}_archive_title", [], '%pt_plural% %page% %sep% %sitename%');
    }

    public function description(): string
    {
        $pt = $this->getQueriedPostType();
        $opt = Paper::get_from_options("pt_{$pt}_archive_description", [], '');
        if ($opt !== '') {
            return $opt;
        }

        $pto = get_post_type_object($pt);
        if ($pto && !empty($pto->description)) {
            $desc = wp_strip_all_tags((string) $pto->description);
            if ($desc !== '' && !is_admin()) {
                // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- dynamic registered CPT description
                $translated = translate($desc, 'laca');
                if ($translated !== '') {
                    $desc = $translated;
                }
            }
            return $desc;
        }

        return '';
    }

    public function robots(): array
    {
        $pt = $this->getQueriedPostType();
        $robots = [];

        if (Settings::get("titles.pt_{$pt}_custom_robots", 'off') === 'on') {
            $robots = Paper::robots_combine((array) Settings::get("titles.pt_{$pt}_robots", []));
        }

        // Empty archive safeguard: 0 posts -> noindex, follow (prevents empty EN archive thin content)
        if (isset($GLOBALS['wp_query']->found_posts) && (int) $GLOBALS['wp_query']->found_posts === 0) {
            $robots['index']  = 'noindex';
            $robots['follow'] = 'follow';
        }

        if (is_paged() && Settings::get('titles.noindex_archive_subpages', 'off') === 'on') {
            $robots['index'] = 'noindex';
        }

        return $robots;
    }

    public function advanced_robots(): array
    {
        $pt = $this->getQueriedPostType();
        if (Settings::get("titles.pt_{$pt}_custom_robots", 'off') === 'on') {
            return Paper::advanced_robots_combine((array) Settings::get("titles.pt_{$pt}_advanced_robots", []));
        }
        return [];
    }

    public function canonical(): array
    {
        $pt = $this->getQueriedPostType();
        $link = get_post_type_archive_link($pt);
        return [
            'canonical'         => !empty($link) ? $link : home_url(),
            'canonical_unpaged' => !empty($link) ? $link : home_url(),
        ];
    }

    public function keywords(): string
    {
        return '';
    }
}
