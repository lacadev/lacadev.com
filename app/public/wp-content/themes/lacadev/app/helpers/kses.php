<?php
/**
 * Safe Static SVG Whitelist for wp_kses_post() (HUB-TRAVEL-41 N1).
 *
 * Allows theme blocks (photo-album-block wave SVG, journey-map-block, arrow icons in
 * blog/button/project/service/staggered-blog blocks) to preserve inline static SVG
 * when rendered through `theContent()` (`wp_kses_post()`), while strictly forbidding
 * scripting, event handlers (`on*`), `foreignObject`, `<style>`, SMIL animations
 * (`animate*`, `set`), and non-fragment `href`/`xlink:href` references on `<use>`/`<textPath>`.
 *
 * @package LacaDev
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_kses_allow_static_svg')) {
    /**
     * Extend `post` kses allowed HTML tags with a tightly scoped static SVG whitelist.
     *
     * @param array<string, array<string, bool>> $tags
     * @param string                             $context
     * @return array<string, array<string, bool>>
     */
    function laca_kses_allow_static_svg(array $tags, string $context): array
    {
        if ($context !== 'post') {
            return $tags;
        }

        $svg_tags = [
            'svg'      => [
                'xmlns'               => true,
                'xmlns:xlink'         => true,
                'viewbox'             => true,
                'width'               => true,
                'height'              => true,
                'preserveaspectratio' => true,
                'role'                => true,
                'aria-label'          => true,
                'aria-hidden'         => true,
                'focusable'           => true,
                'class'               => true,
                'fill'                => true,
                'stroke'              => true,
                'stroke-width'        => true,
                'stroke-linecap'      => true,
                'stroke-linejoin'     => true,
            ],
            'defs'     => [
                'class' => true,
            ],
            'g'        => [
                'id'              => true,
                'class'           => true,
                'transform'       => true,
                'fill'            => true,
                'stroke'          => true,
                'stroke-width'    => true,
                'stroke-linecap'  => true,
                'stroke-linejoin' => true,
                'opacity'         => true,
                'aria-hidden'     => true,
            ],
            'path'     => [
                'id'               => true,
                'd'                => true,
                'class'            => true,
                'fill'             => true,
                'fill-opacity'     => true,
                'stroke'           => true,
                'stroke-width'     => true,
                'stroke-linecap'   => true,
                'stroke-linejoin'  => true,
                'stroke-dasharray' => true,
                'stroke-opacity'   => true,
                'transform'        => true,
                'vector-effect'    => true,
                'tabindex'         => true,
                'role'             => true,
                'aria-label'       => true,
                'data-slug'        => true,
                'data-province'    => true,
            ],
            'circle'   => [
                'id'           => true,
                'cx'           => true,
                'cy'           => true,
                'r'            => true,
                'class'        => true,
                'fill'         => true,
                'stroke'       => true,
                'stroke-width' => true,
                'opacity'      => true,
                'aria-hidden'  => true,
            ],
            'ellipse'  => [
                'id'           => true,
                'cx'           => true,
                'cy'           => true,
                'rx'           => true,
                'ry'           => true,
                'class'        => true,
                'fill'         => true,
                'stroke'       => true,
                'stroke-width' => true,
                'opacity'      => true,
            ],
            'rect'     => [
                'id'           => true,
                'x'            => true,
                'y'            => true,
                'width'        => true,
                'height'       => true,
                'rx'           => true,
                'ry'           => true,
                'class'        => true,
                'fill'         => true,
                'stroke'       => true,
                'stroke-width' => true,
                'opacity'      => true,
            ],
            'line'     => [
                'id'                  => true,
                'x1'                  => true,
                'y1'                  => true,
                'x2'                  => true,
                'y2'                  => true,
                'class'               => true,
                'stroke'              => true,
                'stroke-width'        => true,
                'stroke-linecap'      => true,
                'stroke-dasharray'    => true,
                'opacity'             => true,
                'data-label-line-for' => true,
            ],
            'polyline' => [
                'id'              => true,
                'points'          => true,
                'class'           => true,
                'fill'            => true,
                'stroke'          => true,
                'stroke-width'    => true,
                'stroke-linecap'  => true,
                'stroke-linejoin' => true,
                'opacity'         => true,
            ],
            'polygon'  => [
                'id'              => true,
                'points'          => true,
                'class'           => true,
                'fill'            => true,
                'stroke'          => true,
                'stroke-width'    => true,
                'stroke-linejoin' => true,
                'opacity'         => true,
            ],
            'text'     => [
                'id'                => true,
                'class'             => true,
                'x'                 => true,
                'y'                 => true,
                'dx'                => true,
                'dy'                => true,
                'fill'              => true,
                'text-anchor'       => true,
                'dominant-baseline' => true,
                'font-size'         => true,
                'transform'         => true,
                'aria-hidden'       => true,
                'data-label-for'    => true,
            ],
            'tspan'    => [
                'x'           => true,
                'y'           => true,
                'dx'          => true,
                'dy'          => true,
                'class'       => true,
                'text-anchor' => true,
            ],
            'textpath' => [
                'href'        => true,
                'xlink:href'  => true,
                'startoffset' => true,
                'text-anchor' => true,
                'class'       => true,
            ],
            'title'    => [
                'id' => true,
            ],
            'use'      => [
                'href'       => true,
                'xlink:href' => true,
                'x'          => true,
                'y'          => true,
                'width'      => true,
                'height'     => true,
                'class'      => true,
            ],
        ];

        foreach ($svg_tags as $tag => $attrs) {
            $tags[$tag] = isset($tags[$tag]) && is_array($tags[$tag])
                ? array_merge($tags[$tag], $attrs)
                : $attrs;
        }

        return $tags;
    }
}
add_filter('wp_kses_allowed_html', 'laca_kses_allow_static_svg', 10, 2);

if (!function_exists('laca_kses_restrict_svg_fragment_href')) {
    /**
     * Restrict `href` / `xlink:href` on `<use>` and `<textPath>` strictly to internal `#id` fragments.
     * Blocks external SVG fetches (`https://...`), `data:`, and `javascript:` references before kses runs.
     *
     * @param string $content
     * @return string
     */
    function laca_kses_restrict_svg_fragment_href(string $content): string
    {
        if (stripos($content, '<use') === false && stripos($content, '<textpath') === false) {
            return $content;
        }

        $sanitized = preg_replace_callback(
            '/<(use|textpath)\b([^>]*)>/i',
            static function (array $matches): string {
                $tag   = $matches[1];
                $attrs = $matches[2];
                $clean = preg_replace_callback(
                    '/\s((?:xlink:)?href)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+))/i',
                    static function (array $am): string {
                        $attr_name = $am[1];
                        $val       = trim($am[2] !== '' ? $am[2] : ($am[3] !== '' ? $am[3] : ($am[4] ?? '')));
                        if (preg_match('/^#[A-Za-z_][A-Za-z0-9_.:-]*$/', $val) === 1) {
                            return ' ' . $attr_name . '="' . esc_attr($val) . '"';
                        }
                        return '';
                    },
                    $attrs
                );
                return '<' . $tag . ($clean ?? $attrs) . '>';
            },
            $content
        );

        return is_string($sanitized) ? $sanitized : $content;
    }
}
add_filter('pre_kses', 'laca_kses_restrict_svg_fragment_href', 10, 1);
