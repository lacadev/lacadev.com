<?php
/**
 * Journey Map Block Render Template (HUB-IDEAS-38 C1 + HUB-MAP-39 — 2-tab 34/63 provinces map).
 *
 * @param array  $attributes Block attributes.
 * @param string $content    Inner block content (unused).
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('laca_vn_provinces') || !function_exists('laca_journey_map_data')) {
    return;
}

$provinces_new = laca_vn_provinces();
$provinces_old = function_exists('laca_vn_provinces_old') ? laca_vn_provinces_old() : [];

$data        = laca_journey_map_data();
$by_prov_new = $data['by_province'];
$by_prov_old = $data['by_province_old'] ?? [];

$surface = isset($attributes['surface']) && in_array((string) $attributes['surface'], ['default', 'alt', 'ink'], true)
    ? (string) $attributes['surface']
    : 'default';
$eyebrow        = isset($attributes['eyebrow']) ? trim((string) $attributes['eyebrow']) : '';
$title          = isset($attributes['title']) ? trim((string) $attributes['title']) : '';
$lead           = isset($attributes['lead']) ? trim((string) $attributes['lead']) : '';
$callout_images = isset($attributes['calloutImages'])
    ? max(1, min(6, (int) $attributes['calloutImages']))
    : 3;
$show_old_map        = array_key_exists('showOldMap', $attributes) ? (bool) $attributes['showOldMap'] : true;
$default_map         = ($show_old_map && isset($attributes['defaultMap']) && (string) $attributes['defaultMap'] === 'old')
    ? 'old'
    : 'new';
$pinned_mode         = isset($attributes['pinnedMode']) && in_array((string) $attributes['pinnedMode'], ['auto', 'on', 'off'], true)
    ? (string) $attributes['pinnedMode']
    : 'auto';
$pinned_per_province = isset($attributes['pinnedPerProvince'])
    ? max(1, min(2, (int) $attributes['pinnedPerProvince']))
    : 1;
$pinned_max          = isset($attributes['pinnedMax'])
    ? max(4, min(16, (int) $attributes['pinnedMax']))
    : 12;
$show_pinned_toggle  = array_key_exists('showPinnedToggle', $attributes) ? (bool) $attributes['showPinnedToggle'] : true;
$pins_feature_usable = !($pinned_mode === 'off' && !$show_pinned_toggle);
$is_compact          = !empty($attributes['compact']);
$more_text           = isset($attributes['moreText']) ? trim((string) $attributes['moreText']) : '';
$more_url            = isset($attributes['moreUrl']) ? trim((string) $attributes['moreUrl']) : '';

$uid = function_exists('wp_unique_id') ? wp_unique_id('laca-jm-') : 'laca-jm-1';

// Projection constants matching resources/build/map/build-vn-map.py
$map_w = 600.0;
$lon0  = 102.1;
$lon1  = 115.4;
$lat1  = 23.45;
$cos_k = cos(deg2rad(15.8));
$sx    = $map_w / (($lon1 - $lon0) * $cos_k);

// Placeholder mark SVG URI for posts without a featured image
$theme_root_uri  = function_exists('lacaThemeRootUri')
    ? rtrim((string) lacaThemeRootUri(), '/')
    : rtrim(dirname(get_template_directory_uri()), '/');
$placeholder_url = $theme_root_uri . '/resources/images/placeholder/mark.svg';

/**
 * Build enhanced inline SVG + payload for a province map level (`new` = 34, `old` = 63).
 */
$build_level = static function (string $level, array $prov_list, array $by_prov_map, string $svg_aria) use ($lon0, $lat1, $cos_k, $sx, $placeholder_url, $callout_images, $pinned_per_province, $pinned_max, $pins_feature_usable): array {
    $is_old   = ($level === 'old');
    $prov_map = [];
    $anchors  = [];
    foreach ($prov_list as $p) {
        $px   = round(($p['lng'] - $lon0) * $cos_k * $sx, 1);
        $py   = round(($lat1 - $p['lat']) * $sx, 1);
        $side = in_array((string) ($p['callout_side'] ?? ''), ['left', 'right'], true)
            ? (string) $p['callout_side']
            : ($px < 175.0 ? 'left' : 'right');
        $prov_map[$p['slug']] = $p;
        $anchors[$p['slug']]  = [
            'pinX' => $px,
            'pinY' => $py,
            'side' => $side,
        ];
    }

    $svg_raw         = function_exists('laca_journey_map_svg_raw') ? laca_journey_map_svg_raw($level) : '';
    $map_h           = 715;
    $mainland_bboxes = [];
    $offshore_bboxes = [];
    $svg_final       = '';

    if ($svg_raw !== '') {
        if (preg_match('/viewBox="0 0 \d+ (\d+)"/', $svg_raw, $vbm)) {
            $map_h = (int) $vbm[1];
        }

        // 1. Enhance province fill paths inside <g class="fills"> and capture mainland + offshore bboxes for ALL provinces
        $fill_paths = [];
        if (preg_match('/<g class="fills">(.*?)<\/g>/s', $svg_raw, $fgm)) {
            if (preg_match_all('/<path\b[^>]*>/i', $fgm[1], $pm)) {
                foreach ($pm[0] as $tag) {
                    if (!preg_match('/data-province="([^"]+)"/', $tag, $sm)) {
                        continue;
                    }
                    $slug = sanitize_key($sm[1]);
                    $meta = $prov_map[$slug] ?? null;
                    if (!$meta) {
                        continue;
                    }

                    if (preg_match('/\bd="([^"]+)"/', $tag, $dm)) {
                        $min_x = 9999.0;
                        $min_y = 9999.0;
                        $max_x = -9999.0;
                        $max_y = -9999.0;
                        foreach (explode('M', $dm[1]) as $sub) {
                            $sub = trim($sub);
                            if ($sub === '') {
                                continue;
                            }
                            if (!preg_match_all('/(\d+(?:\.\d+)?)\s+(\d+(?:\.\d+)?)/', $sub, $pts, PREG_SET_ORDER)) {
                                continue;
                            }
                            $sub_min_x = 9999.0;
                            $sub_max_x = -9999.0;
                            $sub_min_y = 9999.0;
                            $sub_max_y = -9999.0;
                            foreach ($pts as $pt) {
                                $xv = (float) $pt[1];
                                $yv = (float) $pt[2];
                                if ($xv < $sub_min_x) {
                                    $sub_min_x = $xv;
                                }
                                if ($xv > $sub_max_x) {
                                    $sub_max_x = $xv;
                                }
                                if ($yv < $sub_min_y) {
                                    $sub_min_y = $yv;
                                }
                                if ($yv > $sub_max_y) {
                                    $sub_max_y = $yv;
                                }
                            }
                            // Separate distant offshore archipelagos (Hoàng Sa / Trường Sa sit at x > 360)
                            if ($sub_min_x > 360.0) {
                                $offshore_bboxes[] = [
                                    round($sub_min_x, 1),
                                    round($sub_min_y, 1),
                                    round($sub_max_x, 1),
                                    round($sub_max_y, 1),
                                ];
                                continue;
                            }
                            if ($sub_min_x < $min_x) {
                                $min_x = $sub_min_x;
                            }
                            if ($sub_max_x > $max_x) {
                                $max_x = $sub_max_x;
                            }
                            if ($sub_min_y < $min_y) {
                                $min_y = $sub_min_y;
                            }
                            if ($sub_max_y > $max_y) {
                                $max_y = $sub_max_y;
                            }
                        }
                        if ($min_x <= $max_x && $min_y <= $max_y) {
                            $mainland_bboxes[$slug] = [
                                round($min_x, 1),
                                round($min_y, 1),
                                round($max_x, 1),
                                round($max_y, 1),
                            ];
                        }
                    }

                    // Keep unique DOM IDs when both 34 and 63 SVGs exist on the same page
                    if ($is_old) {
                        $tag = (string) preg_replace('/\bid="p-([^"]+)"/', 'id="p-old-$1"', $tag, 1);
                    }

                    $count      = count($by_prov_map[$slug] ?? []);
                    $is_visited = $count > 0;
                    $cls        = 'prov' . ($is_visited ? ' is-visited' : '');
                    $extra      = sprintf(
                        ' class="%1$s" data-name="%2$s" data-count="%3$d"',
                        esc_attr($cls),
                        esc_attr($meta['name']),
                        $count
                    );
                    if ($is_visited) {
                        /* translators: 1: province name, 2: number of trip posts */
                        $aria   = sprintf(_n('%1$s: %2$d bài', '%1$s: %2$d bài', $count, 'laca'), $meta['name'], $count);
                        $extra .= sprintf(' tabindex="0" role="button" aria-label="%s"', esc_attr($aria));
                    }

                    $enhanced = preg_replace('/\s*\/?>$/', $extra . '/>', $tag, 1);
                    if (is_string($enhanced)) {
                        $fill_paths[] = $enhanced;
                    }
                }
            }
        }

        // 2. Enhance tiny-island polygon paths (< 2px bbox, real shapes with stroke emphasis)
        $tiny_paths = [];
        if (preg_match('/<g class="tiny-isles">(.*?)<\/g>/s', $svg_raw, $tgm)) {
            if (preg_match_all('/<path\b[^>]*>/i', $tgm[1], $tm)) {
                foreach ($tm[0] as $tag) {
                    $slug = '';
                    if (preg_match('/data-province="([^"]+)"/', $tag, $sm)) {
                        $slug = sanitize_key($sm[1]);
                    }
                    $is_visited = $slug !== '' && !empty($by_prov_map[$slug]);
                    if ($is_visited) {
                        $tag = str_replace('class="tiny-isle"', 'class="tiny-isle is-visited"', $tag);
                    }
                    $tiny_paths[] = $tag;
                }
            }
        }

        // 3. Extract unified outer + inter-province borders path
        $border_tag = '';
        if (preg_match('/<path class="borders"[^>]*>/i', $svg_raw, $bm)) {
            $border_tag = $bm[0];
        }

        // 4. Build province labels (+ non-crossing 1px leader lines for outside labels in 63-province map)
        $label_lines = [];
        $label_nodes = [];
        $major_slugs = ['ha-noi', 'tp-hcm'];
        foreach ($prov_list as $p) {
            $slug       = $p['slug'];
            $is_visited = !empty($by_prov_map[$slug]);
            $is_major   = in_array($slug, $major_slugs, true);
            $is_outside = $is_old && (($p['label'] ?? 'inside') === 'outside');
            $ax         = $anchors[$slug]['pinX'];
            $ay         = $anchors[$slug]['pinY'];
            $x          = round($ax + (int) ($p['dx'] ?? 0), 1);
            $y          = round($ay + (int) ($p['dy'] ?? 0), 1);
            $anchor     = in_array((string) ($p['anchor'] ?? 'middle'), ['start', 'middle', 'end'], true)
                ? (string) $p['anchor']
                : 'middle';

            $lbl_classes = ['vn-map__label'];
            if ($is_visited) {
                $lbl_classes[] = 'is-visited';
            }
            if ($is_major) {
                $lbl_classes[] = 'is-major';
            }
            if ($is_outside) {
                $lbl_classes[] = 'is-outside';
                $line_classes  = ['vn-map__label-line'];
                if ($is_visited) {
                    $line_classes[] = 'is-visited';
                }
                if ($is_major) {
                    $line_classes[] = 'is-major';
                }
                $x2 = ($anchor === 'start') ? round($x - 3.5, 1) : (($anchor === 'end') ? round($x + 3.5, 1) : $x);
                $y2 = round($y - 3.0, 1);
                $label_lines[] = sprintf(
                    '<line class="%1$s" data-label-line-for="%2$s" x1="%3$s" y1="%4$s" x2="%5$s" y2="%6$s"/>',
                    esc_attr(implode(' ', $line_classes)),
                    esc_attr($slug),
                    esc_attr((string) $ax),
                    esc_attr((string) $ay),
                    esc_attr((string) $x2),
                    esc_attr((string) $y2)
                );
            }

            $display_name = $slug === 'tp-hcm' ? __('TP. HCM', 'laca') : $p['name'];

            $label_nodes[] = sprintf(
                '<text class="%1$s" data-label-for="%2$s" x="%3$s" y="%4$s" text-anchor="%5$s">%6$s</text>',
                esc_attr(implode(' ', $lbl_classes)),
                esc_attr($slug),
                esc_attr((string) $x),
                esc_attr((string) $y),
                esc_attr($anchor),
                esc_html($display_name)
            );
        }

        $label_nodes[] = sprintf(
            '<text class="vn-map__archipelago" x="448" y="378" text-anchor="middle">%s</text>',
            esc_html__('Hoàng Sa', 'laca')
        );
        $label_nodes[] = sprintf(
            '<text class="vn-map__archipelago" x="544" y="668" text-anchor="middle">%s</text>',
            esc_html__('Trường Sa', 'laca')
        );

        $lines_group = !empty($label_lines)
            ? '<g class="vn-map__label-lines" aria-hidden="true">' . implode("\n", $label_lines) . '</g>'
            : '';

        // 5. Dynamic leader line + anchor dot (only visible while hover popup is open)
        $leader_layer = '<g class="vn-map__leader-layer" aria-hidden="true">'
            . '<path class="vn-map__leader" d="" data-jm-leader/>'
            . '<circle class="vn-map__leader-dot" cx="0" cy="0" r="2.8" hidden data-jm-leader-dot/>'
            . '</g>';

        $svg_cls   = $is_old ? 'vn-map__svg vn-map__svg--old' : 'vn-map__svg';
        $view_box  = '0 0 600 ' . $map_h;
        $svg_final = sprintf(
            '<svg class="%1$s" xmlns="http://www.w3.org/2000/svg" viewBox="%2$s" role="img" aria-label="%3$s">'
            . '<g class="fills">%4$s</g>'
            . '<g class="tiny-isles" aria-hidden="true">%5$s</g>'
            . '%6$s'
            . '%7$s'
            . '<g class="vn-map__labels" aria-hidden="true">%8$s</g>'
            . '%9$s'
            . '</svg>',
            esc_attr($svg_cls),
            esc_attr($view_box),
            esc_attr($svg_aria),
            implode("\n", $fill_paths),
            implode("\n", $tiny_paths),
            $border_tag,
            $lines_group,
            implode("\n", $label_nodes),
            $leader_layer
        );
    }

    // Build lightweight JSON payload (max $callout_images newest posts per province)
    $payload_provinces = [];
    foreach ($by_prov_map as $slug => $posts) {
        $photos = [];
        foreach ($posts as $item) {
            $has_img  = !empty($item['thumb_url']);
            $photos[] = [
                'url'           => $has_img ? $item['thumb_url'] : $placeholder_url,
                'srcset'        => $has_img ? ($item['thumb_srcset'] ?? '') : '',
                'alt'           => $item['thumb_alt'] ?? ($item['title'] ?? ''),
                'postUrl'       => (string) ($item['url'] ?? '#'),
                'postTitle'     => (string) ($item['title'] ?? ''),
                'isPlaceholder' => !$has_img,
            ];
            if (count($photos) >= $callout_images) {
                break;
            }
        }

        $ac = $anchors[$slug] ?? ['pinX' => 300.0, 'pinY' => 350.0, 'side' => 'right'];
        $payload_provinces[$slug] = [
            'name'   => $prov_map[$slug]['name'] ?? $slug,
            'count'  => count($posts),
            'pinX'   => $ac['pinX'],
            'pinY'   => $ac['pinY'],
            'side'   => $ac['side'],
            'bbox'   => $mainland_bboxes[$slug] ?? [$ac['pinX'] - 20.0, $ac['pinY'] - 20.0, $ac['pinX'] + 20.0, $ac['pinY'] + 20.0],
            'photos' => $photos,
            'posts'  => array_map(static fn (array $it): array => [
                'id'    => (int) ($it['id'] ?? 0),
                'title' => (string) ($it['title'] ?? ''),
                'url'   => (string) ($it['url'] ?? ''),
                'date'  => (string) ($it['date'] ?? ''),
            ], $posts),
        ];
    }

    // Ordered visited chip list matching province helper order
    $chips = [];
    foreach ($prov_list as $p) {
        $cnt = count($by_prov_map[$p['slug']] ?? []);
        if ($cnt > 0) {
            $chips[] = [
                'slug'  => $p['slug'],
                'name'  => $p['name'],
                'count' => $cnt,
            ];
        }
    }

    // Build pinned polaroid items (up to $pinned_per_province per province, max $pinned_max total,
    // prioritizing provinces with newer posts, skipping posts without featured image).
    $pinned = [];
    if ($pins_feature_usable && !empty($by_prov_map)) {
        $prov_buckets = [];
        foreach ($by_prov_map as $slug => $posts) {
            $valid_photos = [];
            foreach ($posts as $item) {
                if (empty($item['thumb_url'])) {
                    continue;
                }
                $valid_photos[] = [
                    'slug'   => (string) $slug,
                    'name'   => (string) ($prov_map[$slug]['name'] ?? $slug),
                    'count'  => count($posts),
                    'url'    => (string) $item['thumb_url'],
                    'srcset' => (string) ($item['thumb_srcset'] ?? ''),
                    'alt'    => (string) ($item['thumb_alt'] ?? ($item['title'] ?? '')),
                    'href'   => (string) ($item['url'] ?? '#'),
                    'title'  => (string) ($item['title'] ?? ''),
                ];
                if (count($valid_photos) >= $pinned_per_province) {
                    break;
                }
            }
            if (!empty($valid_photos)) {
                $prov_buckets[] = $valid_photos;
            }
        }

        // Round-robin pass (0..$pinned_per_province-1) so every visited province with photos gets represented first,
        // preserving newest-post-first ordering from laca_journey_map_data().
        for ($round = 0; $round < $pinned_per_province; $round++) {
            foreach ($prov_buckets as $bucket) {
                if (isset($bucket[$round])) {
                    $pinned[] = $bucket[$round];
                    if (count($pinned) >= $pinned_max) {
                        break 2;
                    }
                }
            }
        }
    }

    return [
        'svg'        => $svg_final,
        'map_h'      => $map_h,
        'provinces'  => $payload_provinces,
        'chips'      => $chips,
        'pinned'     => $pinned,
        'all_bboxes' => array_merge(array_values($mainland_bboxes), $offshore_bboxes),
    ];
};

$svg_aria_new = __('Bản đồ hành trình Việt Nam gồm 34 tỉnh, thành phố cùng Hoàng Sa và Trường Sa', 'laca');
$svg_aria_old = __('Bản đồ hành trình Việt Nam gồm 63 tỉnh, thành phố (trước 7/2025) cùng Hoàng Sa và Trường Sa', 'laca');

$built_new = $build_level('new', $provinces_new, $by_prov_new, $svg_aria_new);
$built_old = $show_old_map
    ? $build_level('old', $provinces_old, $by_prov_old, $svg_aria_old)
    : ['svg' => '', 'map_h' => 715, 'provinces' => [], 'chips' => [], 'pinned' => [], 'all_bboxes' => []];

$stat_new = $data['visited_count'] . '/' . $data['total_provinces'];
$stat_old = ((int) ($data['visited_count_old'] ?? 0)) . '/' . ((int) ($data['total_provinces_old'] ?? 63));
$initial_stat  = ($default_map === 'old') ? $stat_old : $stat_new;
$initial_chips = ($default_map === 'old') ? $built_old['chips'] : $built_new['chips'];

$json_payload = [
    'mapWidth'          => 600,
    'mapHeight'         => $built_new['map_h'],
    'calloutImages'     => $callout_images,
    'defaultMap'        => $default_map,
    'showOldMap'        => $show_old_map,
    'pinnedMode'        => $pinned_mode,
    'pinnedPerProvince' => $pinned_per_province,
    'pinnedMax'         => $pinned_max,
    'showPinnedToggle'  => $show_pinned_toggle,
    'stats'             => [
        'new' => $stat_new,
        'old' => $stat_old,
    ],
    'provinces'         => $built_new['provinces'],
    'provincesOld'      => $built_old['provinces'],
    'chipsNew'          => $built_new['chips'],
    'chipsOld'          => $built_old['chips'],
    'pinned'            => $built_new['pinned'],
    'pinnedOld'         => $built_old['pinned'],
    'allBboxesNew'      => $built_new['all_bboxes'],
    'allBboxesOld'      => $built_old['all_bboxes'],
    'placeholderUrl'    => $placeholder_url,
    'i18n'              => [
        'emptyPanel'      => __('Chọn một tỉnh/thành đã đi trên bản đồ hoặc trong danh sách để xem bài viết.', 'laca'),
        'noPosts'         => __('Chưa có bài viết nào cho tỉnh/thành này.', 'laca'),
        'showPins'        => __('Hiện ảnh', 'laca'),
        'hidePins'        => __('Ẩn ảnh', 'laca'),
        'pinsRegionLabel' => __('Ảnh ghim quanh bản đồ', 'laca'),
    ],
];

$classes = ['ed-section', 'block-journey-map'];
if ($is_compact) {
    $classes[] = 'block-journey-map--compact';
}
if ($surface === 'alt') {
    $classes[] = 'ed-section--alt';
} elseif ($surface === 'ink') {
    $classes[] = 'ed-section--ink';
}
if (!empty($attributes['className'])) {
    $classes[] = sanitize_text_field((string) $attributes['className']);
}
if (!empty($attributes['align'])) {
    $classes[] = 'align' . sanitize_key((string) $attributes['align']);
}

$anchor_attr = !empty($attributes['anchor'])
    ? ' id="' . esc_attr(sanitize_title((string) $attributes['anchor'])) . '"'
    : '';

$unresolved_old = ($show_old_map && current_user_can('edit_posts') && !empty($data['unresolved_old']) && is_array($data['unresolved_old']))
    ? $data['unresolved_old']
    : [];
?>
<section<?php echo $anchor_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    class="<?php echo esc_attr(implode(' ', $classes)); ?>"
    data-journey-map
    data-default-map="<?php echo esc_attr($default_map); ?>"
    data-callout-images="<?php echo esc_attr((string) $callout_images); ?>"
>
    <script type="application/json" class="journey-map__data"><?php echo wp_json_encode($json_payload); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON payload inside application/json script ?></script>

    <div class="ed-wrap">
        <?php if ($eyebrow !== '' || $title !== '' || $lead !== '' || ($more_text !== '' && $more_url !== '')) : ?>
            <div class="journey-map__head-row<?php echo ($more_text !== '' && $more_url !== '') ? ' ed-section-head' : ''; ?>">
                <div class="journey-map__head">
                    <?php if ($eyebrow !== '') : ?>
                        <p class="ed-eyebrow journey-map__eyebrow"><?php echo esc_html($eyebrow); ?></p>
                    <?php endif; ?>
                    <?php if ($title !== '') : ?>
                        <h2 class="ed-h2 journey-map__title"><?php echo esc_html($title); ?></h2>
                    <?php endif; ?>
                    <?php if ($lead !== '') : ?>
                        <p class="ed-lead journey-map__lead"><?php echo esc_html($lead); ?></p>
                    <?php endif; ?>
                </div>
                <?php if ($more_text !== '' && $more_url !== '') : ?>
                    <a class="ed-section-head__link" href="<?php echo esc_url($more_url); ?>">
                        <?php echo esc_html($more_text); ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <dl class="journey-map__stats">
            <div class="journey-map__stat">
                <dt class="journey-map__stat-label"><?php esc_html_e('tỉnh / thành đã đi', 'laca'); ?></dt>
                <dd class="journey-map__stat-val" data-jm-visited-stat>
                    <?php echo esc_html($initial_stat); ?>
                </dd>
            </div>
            <div class="journey-map__stat">
                <dt class="journey-map__stat-label"><?php esc_html_e('km đã đi', 'laca'); ?></dt>
                <dd class="journey-map__stat-val">
                    <?php echo esc_html(number_format_i18n((int) $data['total_km'])); ?>
                </dd>
            </div>
            <div class="journey-map__stat">
                <dt class="journey-map__stat-label"><?php esc_html_e('chuyến đi', 'laca'); ?></dt>
                <dd class="journey-map__stat-val"><?php echo esc_html(number_format_i18n((int) $data['total_trips'])); ?></dd>
            </div>
            <div class="journey-map__stat">
                <dt class="journey-map__stat-label"><?php esc_html_e('ngày trên đường', 'laca'); ?></dt>
                <dd class="journey-map__stat-val"><?php echo esc_html(number_format_i18n((int) $data['total_days'])); ?></dd>
            </div>
        </dl>

        <div class="journey-map__layout">
            <div class="journey-map__canvas" data-jm-canvas>
                <div class="journey-map__toolbar">
                    <div class="journey-map__toolbar-left">
                        <div class="journey-map__legend" aria-label="<?php esc_attr_e('Chú giải bản đồ', 'laca'); ?>">
                            <span class="journey-map__legend-item">
                                <span class="journey-map__swatch journey-map__swatch--visited" aria-hidden="true"></span>
                                <span><?php esc_html_e('Đã đi', 'laca'); ?></span>
                            </span>
                            <span class="journey-map__legend-item">
                                <span class="journey-map__swatch journey-map__swatch--unvisited" aria-hidden="true"></span>
                                <span><?php esc_html_e('Chưa đi', 'laca'); ?></span>
                            </span>
                        </div>

                        <?php if ($show_pinned_toggle && (!empty($built_new['pinned']) || !empty($built_old['pinned']))) : ?>
                            <button
                                type="button"
                                class="ed-chip journey-map__pins-toggle"
                                aria-pressed="<?php echo $pinned_mode === 'on' ? 'true' : 'false'; ?>"
                                data-jm-pins-toggle
                            >
                                <svg class="journey-map__pins-toggle-ico" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                    <rect x="1.5" y="2.5" width="13" height="11" rx="1" stroke="currentColor" stroke-width="1.3"/>
                                    <circle cx="5.5" cy="6.2" r="1.2" fill="currentColor"/>
                                    <path d="M2.5 11.5L6 8.3L8.8 10.7L11 8.8L13.5 11.5" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                <span data-jm-pins-toggle-label><?php echo $pinned_mode === 'on' ? esc_html__('Ẩn ảnh', 'laca') : esc_html__('Hiện ảnh', 'laca'); ?></span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <?php if ($show_old_map) : ?>
                        <div
                            class="journey-map__tabs"
                            role="tablist"
                            aria-label="<?php esc_attr_e('Chọn phiên bản bản đồ hành chính', 'laca'); ?>"
                        >
                            <button
                                type="button"
                                id="<?php echo esc_attr($uid . '-tab-new'); ?>"
                                class="ed-chip journey-map__tab<?php echo $default_map === 'new' ? ' is-active' : ''; ?>"
                                role="tab"
                                aria-selected="<?php echo $default_map === 'new' ? 'true' : 'false'; ?>"
                                aria-controls="<?php echo esc_attr($uid . '-panel-new'); ?>"
                                tabindex="<?php echo $default_map === 'new' ? '0' : '-1'; ?>"
                                data-jm-tab="new"
                            >
                                <span><?php esc_html_e('34 tỉnh, thành', 'laca'); ?></span>
                                <span class="journey-map__tab-sub"><?php esc_html_e('· từ 7/2025', 'laca'); ?></span>
                            </button>
                            <button
                                type="button"
                                id="<?php echo esc_attr($uid . '-tab-old'); ?>"
                                class="ed-chip journey-map__tab<?php echo $default_map === 'old' ? ' is-active' : ''; ?>"
                                role="tab"
                                aria-selected="<?php echo $default_map === 'old' ? 'true' : 'false'; ?>"
                                aria-controls="<?php echo esc_attr($uid . '-panel-old'); ?>"
                                tabindex="<?php echo $default_map === 'old' ? '0' : '-1'; ?>"
                                data-jm-tab="old"
                            >
                                <span><?php esc_html_e('63 tỉnh, thành', 'laca'); ?></span>
                                <span class="journey-map__tab-sub"><?php esc_html_e('· trước 7/2025', 'laca'); ?></span>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!$show_old_map) : ?>
                    <div class="journey-map__stage" data-jm-stage data-jm-panel-level="new" data-callout-id="<?php echo esc_attr($uid . '-callout-new'); ?>">
                        <?php echo $built_new['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local geoBoundaries SVG with escaped attributes ?>
                        <div
                            id="<?php echo esc_attr($uid . '-callout-new'); ?>"
                            class="journey-map__callout"
                            hidden
                            data-jm-callout
                        ></div>
                    </div>
                <?php else : ?>
                    <div
                        id="<?php echo esc_attr($uid . '-panel-new'); ?>"
                        class="journey-map__tabpanel"
                        role="tabpanel"
                        aria-labelledby="<?php echo esc_attr($uid . '-tab-new'); ?>"
                        data-jm-tabpanel="new"
                        <?php echo $default_map === 'new' ? '' : 'hidden'; ?>
                    >
                        <div class="journey-map__stage" data-jm-stage data-jm-panel-level="new" data-callout-id="<?php echo esc_attr($uid . '-callout-new'); ?>">
                            <?php if ($default_map === 'new') : ?>
                                <?php echo $built_new['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local geoBoundaries SVG with escaped attributes ?>
                            <?php else : ?>
                                <template data-jm-tpl="new"><?php echo $built_new['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local geoBoundaries SVG with escaped attributes ?></template>
                            <?php endif; ?>
                            <div
                                id="<?php echo esc_attr($uid . '-callout-new'); ?>"
                                class="journey-map__callout"
                                hidden
                                data-jm-callout
                            ></div>
                        </div>
                    </div>

                    <div
                        id="<?php echo esc_attr($uid . '-panel-old'); ?>"
                        class="journey-map__tabpanel"
                        role="tabpanel"
                        aria-labelledby="<?php echo esc_attr($uid . '-tab-old'); ?>"
                        data-jm-tabpanel="old"
                        <?php echo $default_map === 'old' ? '' : 'hidden'; ?>
                    >
                        <div class="journey-map__stage" data-jm-stage data-jm-panel-level="old" data-callout-id="<?php echo esc_attr($uid . '-callout-old'); ?>">
                            <?php if ($default_map === 'old') : ?>
                                <?php echo $built_old['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local geoBoundaries SVG with escaped attributes ?>
                            <?php else : ?>
                                <template data-jm-tpl="old"><?php echo $built_old['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- local geoBoundaries SVG with escaped attributes ?></template>
                            <?php endif; ?>
                            <div
                                id="<?php echo esc_attr($uid . '-callout-old'); ?>"
                                class="journey-map__callout"
                                hidden
                                data-jm-callout
                            ></div>
                        </div>

                        <?php if (!empty($unresolved_old)) :
                            $u_count = count($unresolved_old);
                            /* translators: %d: number of trip posts missing old 63-province metadata */
                            $u_label = sprintf(_n('%d bài chưa ghi tỉnh cũ', '%d bài chưa ghi tỉnh cũ', $u_count, 'laca'), $u_count);
                        ?>
                            <p class="ed-caption journey-map__editor-note">
                                <span><?php echo esc_html($u_label); ?>:</span>
                                <?php
                                $u_links = [];
                                foreach ($unresolved_old as $u_item) {
                                    $edit_url = get_edit_post_link((int) $u_item['id']);
                                    if ($edit_url) {
                                        $u_links[] = sprintf(
                                            '<a href="%1$s">%2$s</a>',
                                            esc_url($edit_url),
                                            esc_html((string) $u_item['title'])
                                        );
                                    } else {
                                        $u_links[] = esc_html((string) $u_item['title']);
                                    }
                                }
                                echo ' ' . implode(', ', $u_links); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each item escaped above
                                ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="journey-map__side">
                <div class="journey-map__panel" aria-live="polite" data-jm-panel>
                    <p class="ed-caption journey-map__panel-empty">
                        <?php esc_html_e('Chọn một tỉnh/thành đã đi trên bản đồ hoặc trong danh sách để xem bài viết.', 'laca'); ?>
                    </p>
                </div>

                <?php if (!$is_compact) : ?>
                    <div class="journey-map__list-wrap">
                        <h3 class="ed-h3 journey-map__list-title"><?php esc_html_e('Danh sách tỉnh / thành đã đi qua', 'laca'); ?></h3>
                        <ul class="journey-map__text-list" data-jm-chips>
                            <?php foreach ($initial_chips as $chip) : ?>
                                <li>
                                    <button
                                        type="button"
                                        class="journey-map__prov-btn"
                                        data-jm-select="<?php echo esc_attr($chip['slug']); ?>"
                                        data-name="<?php echo esc_attr($chip['name']); ?>"
                                        aria-pressed="false"
                                    >
                                        <span><?php echo esc_html($chip['name']); ?></span>
                                        <span class="ed-meta"><?php echo esc_html((string) $chip['count']); ?></span>
                                    </button>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
